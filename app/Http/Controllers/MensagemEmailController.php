<?php

namespace App\Http\Controllers;

use App\Mail\MensagemUsuarioMail;
use App\Models\User;
use App\Services\GmailApiService;
use App\Services\Notificacoes;
use Illuminate\Http\Request;
use Throwable;

class MensagemEmailController extends Controller
{
    public function form()
    {
        return view('enviar-mensagem');
    }

    public function enviar(
        Request $request,
        GmailApiService $gmail
    ) {
        $validated = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
            'assunto' => ['required', 'string', 'max:255'],
            'mensagem' => ['required', 'string'],
        ]);

        $admin = $request->user();

        abort_unless($admin && $admin->isAdmin(), 403);

        $destinatario = User::where(
            'email',
            $validated['email']
        )->firstOrFail();

        // Busca o Gmail individual do administrador.
        $connection = $admin->gmailConnection()->first();

        if (!$connection) {
            return back()
                ->withErrors([
                    'gmail' => 'Conecte seu Gmail institucional antes de enviar mensagens.'
                ])
                ->withInput();
        }

        // Registra a notificação interna.
        app(Notificacoes::class)->registrar(
            $destinatario,
            $validated['assunto'],
            $validated['mensagem'],
            $admin,
            null,
            false
        );

        try {
            $mail = new MensagemUsuarioMail(
                $validated['assunto'],
                $validated['mensagem']
            );

            // Envia utilizando o Gmail conectado pelo administrador.
            $gmail->sendHtml(
                $connection,
                $destinatario->email,
                $validated['assunto'],
                $mail->render()
            );

        } catch (Throwable $exception) {
            report($exception);

            return back()
                ->withErrors([
                    'email' => 'A notificação foi salva, mas não foi possível entregar o e-mail. Verifique sua conexão Gmail.'
                ])
                ->withInput();
        }

        return back()->with(
            'status',
            'Mensagem enviada com sucesso!'
        );
    }
}
