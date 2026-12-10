<?php

namespace App\Http\Controllers;

use App\Models\GmailConnection;
use App\Services\GmailApiService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class GmailOAuthController extends Controller
{
    public function __construct(
        private readonly GmailApiService $gmail
    ) {}

    /**
     * Página unificada de configurações de e-mail.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        abort_unless(
            $user && ($user->isAdmin() || $user->isSuperAdmin()),
            403
        );

        // Gmail individual do administrador.
        $connection = GmailConnection::query()
            ->where('user_id', $user->id)
            ->where('purpose', GmailConnection::PURPOSE_ADMIN)
            ->first();

        // Gmail de recuperação: exclusivo do superadministrador.
        $recoveryConnection = null;

        if ($user->isSuperAdmin()) {
            $recoveryConnection = GmailConnection::query()
                ->whereNull('user_id')
                ->where('purpose', GmailConnection::PURPOSE_RECOVERY)
                ->where('connection_key', 'recovery')
                ->first();
        }

        return view('admin.gmail.index', [
            'connection' => $connection,
            'recoveryConnection' => $recoveryConnection,
        ]);
    }

    /**
     * Tela antiga da conta fixa de recuperação.
     * Mantida para compatibilidade.
     */
    public function recoverySettings(Request $request): View
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $connection = GmailConnection::query()
            ->whereNull('user_id')
            ->where('purpose', GmailConnection::PURPOSE_RECOVERY)
            ->where('connection_key', 'recovery')
            ->first();

        return view('admin.gmail.recovery', compact('connection'));
    }

    /**
     * Inicia OAuth do Gmail individual.
     */
    public function adminConnect(Request $request): RedirectResponse
    {
        $user = $request->user();

        abort_unless(
            $user && ($user->isAdmin() || $user->isSuperAdmin()),
            403
        );

        return $this->beginOAuth(
            $request,
            GmailConnection::PURPOSE_ADMIN,
            $user->id
        );
    }

    /**
     * Inicia OAuth da conta institucional de recuperação.
     */
    public function recoveryConnect(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        return $this->beginOAuth(
            $request,
            GmailConnection::PURPOSE_RECOVERY,
            null
        );
    }

    /**
     * Prepara a autorização no Google.
     */
    private function beginOAuth(
        Request $request,
        string $purpose,
        ?int $userId
    ): RedirectResponse {
        $state = Str::random(64);

        $request->session()->put('gmail_oauth_pending', [
            'state' => $state,
            'purpose' => $purpose,
            'user_id' => $userId,
        ]);

        return redirect()->away(
            $this->gmail->authorizationUrl($state)
        );
    }

    /**
     * Retorno da autorização OAuth.
     */
    public function callback(Request $request): RedirectResponse
    {
        $pending = $request->session()->pull('gmail_oauth_pending');

        if (
            !is_array($pending) ||
            empty($pending['state']) ||
            !hash_equals(
                (string) $pending['state'],
                (string) $request->query('state', '')
            )
        ) {
            abort(419, 'Autorização Google inválida ou expirada.');
        }

        $purpose = $pending['purpose'] ?? null;

        if (!in_array($purpose, [
            GmailConnection::PURPOSE_ADMIN,
            GmailConnection::PURPOSE_RECOVERY,
        ], true)) {
            abort(403);
        }

        $recovery = $purpose === GmailConnection::PURPOSE_RECOVERY;

        // Todas as conexões retornam à página unificada.
        $redirectRoute = 'admin.gmail.index';

        $user = $request->user();

        if ($recovery) {

            // Somente o superadministrador pode conectar
            // a conta institucional de recuperação.
            abort_unless($user?->isSuperAdmin(), 403);

            $userId = null;

            $expectedEmail = strtolower(trim(
                config(
                    'services.gmail.recovery_email',
                    'byteshelf2026@gmail.com'
                )
            ));

        } else {

            // Administrador ou superadministrador pode
            // conectar somente sua própria conta.
            abort_unless(
                $user &&
                ($user->isAdmin() || $user->isSuperAdmin()) &&
                (int) ($pending['user_id'] ?? 0) === (int) $user->id,
                403
            );

            $userId = $user->id;

            $expectedEmail = strtolower(trim($user->email));
        }

        if ($request->filled('error')) {
            return redirect()
                ->route($redirectRoute)
                ->with('error', 'A autorização Google foi cancelada.');
        }

        $code = $request->query('code');

        if (!is_string($code) || $code === '') {
            return redirect()
                ->route($redirectRoute)
                ->withErrors([
                    'gmail' => 'O Google não retornou o código de autorização.'
                ]);
        }

        try {

            // Obtém a identidade e os tokens do Google.
            $identity = $this->gmail->exchangeAuthorizationCode($code);

            $email = strtolower(trim(
                (string) ($identity['email'] ?? '')
            ));

            // Confere se a conta autorizada é a permitida.
            if ($email !== $expectedEmail) {
                return redirect()
                    ->route($redirectRoute)
                    ->withErrors([
                        'gmail' => 'A conta Google autorizada não é a conta permitida.'
                    ]);
            }

            // Localiza a conexão existente.
            $query = GmailConnection::query()
                ->where('purpose', $purpose);

            if ($recovery) {
                $query->whereNull('user_id')
                    ->where('connection_key', 'recovery');
            } else {
                $query->where('user_id', $userId);
            }

            $connection = $query->first();

            // Preserva o Refresh Token anterior
            // caso o Google não forneça outro.
            $refreshToken = $identity['refresh_token']
                ?? $connection?->refresh_token;

            if (!$refreshToken) {
                return redirect()
                    ->route($redirectRoute)
                    ->withErrors([
                        'gmail' => 'O Google não forneceu um Refresh Token. Tente autorizar novamente.'
                    ]);
            }

            // Cria ou atualiza a conexão.
            $connection ??= new GmailConnection();

            $connection->fill([
                'user_id' => $userId,
                'purpose' => $purpose,

                'connection_key' => $recovery
                    ? 'recovery'
                    : 'admin:' . $userId,

                'email' => $email,
                'refresh_token' => $refreshToken,
                'connected_at' => now(),
            ]);

            $connection->save();

            return redirect()
                ->route($redirectRoute)
                ->with('success', 'Conta Gmail conectada com sucesso.');

        } catch (Throwable $exception) {

            report($exception);

            return redirect()
                ->route($redirectRoute)
                ->withErrors([
                    'gmail' => 'Não foi possível conectar o Gmail. Verifique as configurações e tente novamente.'
                ]);
        }
    }

    /**
     * Desconecta somente a conta do administrador autenticado.
     */
    public function adminDisconnect(Request $request): RedirectResponse
    {
        $user = $request->user();

        abort_unless(
            $user && ($user->isAdmin() || $user->isSuperAdmin()),
            403
        );

        GmailConnection::query()
            ->where('user_id', $user->id)
            ->where('purpose', GmailConnection::PURPOSE_ADMIN)
            ->delete();

        return redirect()
            ->route('admin.gmail.index')
            ->with('success', 'Conta Gmail desconectada.');
    }

    /**
     * Desconecta a conta institucional de recuperação.
     */
    public function recoveryDisconnect(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        GmailConnection::query()
            ->whereNull('user_id')
            ->where('purpose', GmailConnection::PURPOSE_RECOVERY)
            ->where('connection_key', 'recovery')
            ->delete();

        return redirect()
            ->route('admin.gmail.index')
            ->with('success', 'Conta de recuperação desconectada.');
    }
}
