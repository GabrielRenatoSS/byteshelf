<?php

namespace App\Http\Controllers;

use App\Mail\CodigoRecuperacaoMail;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Models\GmailConnection;
use App\Services\GmailApiService;
use Throwable;

class RecuperarSenhaController extends Controller
{
    private const DOMINIOS_PERMITIDOS = [
        'aluno.iffar.edu.br',
        'iffar.edu.br',
        'iffarroupilha.edu.br',
    ];

    private const TEMPO_EXPIRACAO_MINUTOS = 3;

    /**
     * Verifica se o e-mail pertence a um domínio institucional.
     */
    private function dominioValido(string $email): bool
    {
        $partes = explode('@', $email);

        if (count($partes) !== 2) {
            return false;
        }

        return in_array(
            strtolower($partes[1]),
            self::DOMINIOS_PERMITIDOS,
            true
        );
    }

    /**
     * Remove códigos anteriores do mesmo e-mail.
     */
    private function removerCodigos(string $email): void
    {
        DB::table('codigos_recuperacao')
            ->whereRaw('LOWER(email) = ?', [$email])
            ->delete();
    }

    /**
     * Tela inicial de recuperação.
     */
    public function create()
    {
        return view('recuperar_senha');
    }

    /**
     * Envia o código de recuperação pelo Gmail.
     */
    public function enviarCodigo(
        Request $request,
        GmailApiService $gmail
    ) {
        // Normaliza o endereço antes da validação.
        $email = strtolower(trim((string) $request->input('email')));

        $request->merge([
            'email' => $email,
        ]);

        $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'Informe seu e-mail institucional.',
            'email.email' => 'Informe um e-mail válido.',
        ]);

        if (!$this->dominioValido($email)) {
            return back()
                ->withErrors([
                    'email' => 'Use seu e-mail institucional (@aluno.iffar.edu.br, @iffar.edu.br ou @iffarroupilha.edu.br).'
                ])
                ->onlyInput('email');
        }

        // Localiza o usuário.
        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->first();

        if (!$user) {
            return back()
                ->withErrors([
                    'email' => 'E-mail não cadastrado.'
                ])
                ->onlyInput('email');
        }

        // Identifica a conta Gmail exclusiva para recuperação.
        $recoveryEmail = strtolower(
            trim(
                config(
                    'services.gmail.recovery_email',
                    'byteshelf2026@gmail.com'
                )
            )
        );

        $connection = GmailConnection::query()
            ->whereNull('user_id')
            ->where(
                'purpose',
                GmailConnection::PURPOSE_RECOVERY
            )
            ->whereRaw('LOWER(email) = ?', [$recoveryEmail])
            ->first();

        if (!$connection) {
            return back()
                ->withErrors([
                    'email' => 'O serviço de recuperação de senha ainda não está configurado.'
                ])
                ->onlyInput('email');
        }

        // Gera um código numérico de seis dígitos.
        $codigo = str_pad(
            (string) random_int(0, 999999),
            6,
            '0',
            STR_PAD_LEFT
        );

        // Remove códigos anteriores.
        $this->removerCodigos($email);

        // Registra o novo código.
        DB::table('codigos_recuperacao')->insert([
            'email' => $email,
            'codigo' => $codigo,
            'expira_em' => Carbon::now()->addMinutes(
                self::TEMPO_EXPIRACAO_MINUTOS
            ),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        try {
            $mail = new CodigoRecuperacaoMail($codigo);

            $gmail->sendHtml(
                $connection,
                $email,
                'Código de recuperação de senha - ByteShelf',
                $mail->render()
            );

        } catch (Throwable $exception) {

            // Registra o erro real nos logs.
            report($exception);

            // Remove o código que não pôde ser enviado.
            $this->removerCodigos($email);

            return back()
                ->withErrors([
                    'email' => 'Não foi possível enviar o código. Tente novamente mais tarde.'
                ])
                ->onlyInput('email');
        }

        // Salva o e-mail na sessão somente após o envio.
        $request->session()->put(
            'recuperacao_email',
            $email
        );

        $request->session()->forget(
            'recuperacao_codigo_validado'
        );

        return redirect()
            ->route('codigo.form')
            ->with(
                'status',
                'Código enviado para o seu e-mail institucional.'
            );
    }

    /**
     * Tela para informar o código recebido.
     */
    public function codigoForm(Request $request)
    {
        $email = $request->session()->get(
            'recuperacao_email'
        );

        if (!$email) {
            return redirect()->route('password.request');
        }

        return view('codigo_verificacao', [
            'email' => $email,
        ]);
    }

    /**
     * Verifica o código informado pelo usuário.
     */
    public function verificarCodigo(Request $request)
    {
        $request->validate([
            'codigo' => ['required', 'digits:6'],
        ], [
            'codigo.required' => 'Informe o código recebido por e-mail.',
            'codigo.digits' => 'O código precisa conter exatamente 6 números.',
        ]);

        $email = $request->session()->get(
            'recuperacao_email'
        );

        if (!$email) {
            return redirect()->route('password.request');
        }

        $codigo = (string) $request->input('codigo');

        $registro = DB::table('codigos_recuperacao')
            ->where('email', $email)
            ->where('codigo', $codigo)
            ->first();

        if (!$registro) {
            return back()
                ->withErrors([
                    'codigo' => 'Código inválido.'
                ]);
        }

        if (Carbon::parse($registro->expira_em)->isPast()) {

            $this->removerCodigos($email);

            $request->session()->forget(
                'recuperacao_codigo_validado'
            );

            return back()
                ->withErrors([
                    'codigo' => 'Código expirado. Reenvie o código.'
                ]);
        }

        // Autoriza a próxima etapa.
        $request->session()->put(
            'recuperacao_codigo_validado',
            $codigo
        );

        return redirect()->route('nova.senha.form');
    }

    /**
     * Tela para cadastrar a nova senha.
     */
    public function novaSenhaForm(Request $request)
    {
        $email = $request->session()->get(
            'recuperacao_email'
        );

        $codigo = $request->session()->get(
            'recuperacao_codigo_validado'
        );

        if (!$email || !$codigo) {
            return redirect()->route('password.request');
        }

        // Confere novamente se o código continua válido.
        $registro = DB::table('codigos_recuperacao')
            ->where('email', $email)
            ->where('codigo', $codigo)
            ->first();

        if (
            !$registro ||
            Carbon::parse($registro->expira_em)->isPast()
        ) {
            $this->removerCodigos($email);

            $request->session()->forget([
                'recuperacao_email',
                'recuperacao_codigo_validado',
            ]);

            return redirect()
                ->route('password.request')
                ->withErrors([
                    'email' => 'Código inválido ou expirado. Inicie a recuperação novamente.'
                ]);
        }

        return view('nova_senha');
    }

    /**
     * Salva a nova senha do usuário.
     */
    public function redefinirSenha(Request $request)
    {
        $request->validate([
            'password' => [
                'required',
                'min:8',
                'confirmed',
            ],
        ], [
            'password.required' => 'Informe a nova senha.',
            'password.min' => 'A senha precisa ter no mínimo 8 caracteres.',
            'password.confirmed' => 'A confirmação da senha não confere.',
        ]);

        $email = $request->session()->get(
            'recuperacao_email'
        );

        $codigo = $request->session()->get(
            'recuperacao_codigo_validado'
        );

        if (!$email || !$codigo) {
            return redirect()
                ->route('password.request')
                ->withErrors([
                    'email' => 'Inicie a recuperação de senha novamente.'
                ]);
        }

        // Confere novamente o código antes de alterar a senha.
        $registro = DB::table('codigos_recuperacao')
            ->where('email', $email)
            ->where('codigo', $codigo)
            ->first();

        if (
            !$registro ||
            Carbon::parse($registro->expira_em)->isPast()
        ) {
            $this->removerCodigos($email);

            $request->session()->forget([
                'recuperacao_email',
                'recuperacao_codigo_validado',
            ]);

            return redirect()
                ->route('password.request')
                ->withErrors([
                    'email' => 'Código inválido ou expirado. Inicie o processo novamente.'
                ]);
        }

        // Localiza novamente o usuário.
        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->first();

        if (!$user) {
            return redirect()
                ->route('password.request')
                ->withErrors([
                    'email' => 'Usuário não encontrado.'
                ]);
        }

        // Atualiza a senha.
        $user->password = Hash::make(
            $request->password
        );

        $user->save();

        // Invalida o código utilizado.
        $this->removerCodigos($email);

        // Limpa os dados da recuperação.
        $request->session()->forget([
            'recuperacao_email',
            'recuperacao_codigo_validado',
        ]);

        $request->session()->regenerate();

        return redirect('/')
            ->with(
                'status',
                'Senha redefinida com sucesso! Faça login com a nova senha.'
            );
    }
}
