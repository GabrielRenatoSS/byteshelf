<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;

class UserController extends Controller
{
    private array $dominiosPermitidos = [
        'iffarroupilha.edu.br',
        'aluno.iffar.edu.br',
        'iffar.edu.br',
    ];

    private function superAdminCandidates(int $currentUserId)
    {
        return User::query()
            ->where('tipo', 1)
            ->where('bloqueio', false)
            ->where('is_super_admin', false)
            ->where('id', '!=', $currentUserId)
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
    }

    public function redirectToGoogle()
    {
        return Socialite::driver('google')
            ->with(['prompt' => 'select_account'])
            ->redirect();
    }

    public function handleGoogleCallback(Request $request)
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Exception $e) {
            return redirect()->route('login')->withErrors([
                'google' => 'Não foi possível autenticar com o Google.',
            ]);
        }

        $email = $googleUser->getEmail();
        $dominio = strtolower(substr(strrchr($email, '@'), 1));

        if (!in_array($dominio, $this->dominiosPermitidos, true)) {
            return redirect()->route('login')->withErrors([
                'google' => 'Use um e-mail institucional (@iffarroupilha.edu.br ou @aluno.iffar.edu.br).',
            ]);
        }

        $user = User::where('google_id', $googleUser->getId())
            ->orWhere('email', $email)
            ->first();

        if ($user) {
            if (!$user->google_id) {
                $user->google_id = $googleUser->getId();
                $user->save();
            }
        } else {
            $user = User::create([
                'name' => $googleUser->getName(),
                'email' => $email,
                'google_id' => $googleUser->getId(),
                'password' => Hash::make(Str::random(24)),
                'tipo' => 0,
                'matricula' => null,
                'cpf' => null,
                'bloqueio' => 0,
            ]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route(
            $user->precisaAceitarRegulamento()
                ? 'regulamento.show'
                : 'home'
        );
    }

    public function create()
    {
        return view('cadastro');
    }

    public function store(Request $request)
    {
        $dados = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8|max:255',
            'cpf' => 'required|string|max:255',
            'matricula' => 'required|string|max:255',
        ]);

        $dominio = strtolower(
            substr(strrchr($dados['email'], '@'), 1)
        );

        if (!in_array($dominio, $this->dominiosPermitidos, true)) {
            throw ValidationException::withMessages([
                'email' => 'Use um e-mail institucional.',
            ]);
        }

        $dados['password'] = Hash::make($dados['password']);

        User::create($dados + [
            'tipo' => 0,
            'bloqueio' => 0,
        ]);

        return redirect()->route('users.index')
            ->with('success', 'Usuário cadastrado com sucesso.');
    }

    public function index()
    {
        $users = User::when(
            request('q'),
            fn ($query, $q) => $query->where(
                fn ($query) => $query
                    ->where('name', 'like', '%'.$q.'%')
                    ->orWhere('email', 'like', '%'.$q.'%')
                    ->orWhere('matricula', 'like', '%'.$q.'%')
            )
        )
            ->when(
                request('ordem') === 'alphabetical',
                fn ($query) => $query->orderBy('name'),
                fn ($query) => $query
                    ->orderBy(
                        'created_at',
                        request('ordem') === 'oldest' ? 'asc' : 'desc'
                    )
                    ->orderBy(
                        'id',
                        request('ordem') === 'oldest' ? 'asc' : 'desc'
                    )
            )
            ->paginate(10)
            ->withQueryString();

        $users->getCollection()->transform(function ($user) {
            return [
                'id' => $user->id,
                'name' => $user->name,
                'cpf' => $user->cpf,
                'telefone' => $user->telefone,
                'tipo' => $user->tipo,
                'is_super_admin' => $user->isSuperAdmin(),
                'matricula' => $user->matricula,
                'email' => $user->email,
                'bloqueio' => $user->bloqueio,
                'dt_nasc' => $user->dt_nasc,
                'google_id' => $user->google_id,
                'created_at' => $user->created_at,
                'foto' => $user->foto
                    ? Storage::url($user->foto)
                    : null,
            ];
        });

        return view('usuarios', compact('users'));
    }

    public function show($id)
    {
        $user = User::findOrFail($id);

        $isOwnProfile = (int) auth()->id() === (int) $user->id;

        abort_unless(
            $isOwnProfile
            || auth()->user()->isAdmin()
            || $user->isAdmin(),
            403
        );

        $eligibleSuperAdmins = (
            $isOwnProfile && auth()->user()->isSuperAdmin()
        )
            ? $this->superAdminCandidates((int) $user->id)
            : collect();

        return view(
            $isOwnProfile ? 'users.profile' : 'visualizar_usuario',
            [
                'user' => $user,
                'is_own_profile' => $isOwnProfile,
                'editing' => false,
                'eligibleSuperAdmins' => $eligibleSuperAdmins,
            ]
        );
    }

    public function edit(string $id)
    {
        $authUser = auth()->user();

        if (
            (int) $authUser->id !== (int) $id
            && !$authUser->isAdmin()
        ) {
            abort(403, 'Acesso negado.');
        }

        $user = User::findOrFail($id);

        abort_if(
            $user->isSuperAdmin() && (int) $authUser->id !== (int) $user->id,
            403,
            'Não é permitido editar o Administrador Principal.'
        );

        $isOwnProfile = (int) $authUser->id === (int) $user->id;

        $eligibleSuperAdmins = (
            $isOwnProfile && $authUser->isSuperAdmin()
        )
            ? $this->superAdminCandidates((int) $user->id)
            : collect();

        return view('users.profile', [
            'user' => $user,
            'is_own_profile' => $isOwnProfile,
            'editing' => true,
            'eligibleSuperAdmins' => $eligibleSuperAdmins,
        ]);
    }

    public function update(Request $request, string $id)
    {
        $authUser = $request->user();

        abort_unless(
            (int) $authUser->id === (int) $id
            || $authUser->isAdmin(),
            403
        );

        $user = User::findOrFail($id);

        abort_if(
            $user->isSuperAdmin() && (int) $authUser->id !== (int) $user->id,
            403,
            'Não é permitido editar o Administrador Principal.'
        );

        // O nome definido no cadastro não pode ser alterado pelo perfil.
        $data = $request->validate([
            'cpf' => 'nullable|string|max:255',
            'dt_nasc' => 'nullable|date',
            'matricula' => 'nullable|string|max:255',
            'telefone' => 'nullable|string|max:255',
            'foto' => 'nullable|image|max:2048',
        ]);

        $data = array_filter($data, function ($value) {
            return !is_null($value);
        });

        if ($request->hasFile('foto')) {
            $path = $request->file('foto')
                ->store('fotos_usuarios', 'public');

            if ($user->foto) {
                Storage::disk('public')->delete($user->foto);
            }

            $data['foto'] = $path;
        }

        $user->update($data);

        return redirect()->route('users.show', $user->id)
            ->with('success', 'Dados atualizados com sucesso.');
    }

    /**
     * Altera o tipo de conta.
     * Exclusivo do superadministrador.
     */
    public function updateRole(Request $request, string $id)
    {
        abort_unless(
            $request->user()->isSuperAdmin(),
            403,
            'Somente o superadministrador pode alterar permissões.'
        );

        $validated = $request->validate([
            'tipo' => ['required', 'in:0,1'],
        ]);

        $user = User::findOrFail($id);

        abort_if(
            $user->isSuperAdmin(),
            403,
            'Não é possível alterar o tipo de conta do superadministrador por esta opção.'
        );

        abort_if(
            (int) $user->id === (int) $request->user()->id,
            403,
            'Utilize a transferência de superadministrador para alterar suas próprias permissões.'
        );

        $novoTipo = (int) $validated['tipo'];

        if ($novoTipo === 1 && $user->bloqueio) {
            return back()->withErrors([
                'role' => 'Desbloqueie o usuário antes de promovê-lo a administrador.',
            ]);
        }

        if ((int) $user->tipo === $novoTipo) {
            return redirect()->route('users.edit', $user->id)
                ->with('success', 'O tipo de conta já está configurado dessa forma.');
        }

        $user->tipo = $novoTipo;
        $user->save();

        $mensagem = $novoTipo === 1
            ? 'Usuário promovido a administrador com sucesso!'
            : 'Administrador alterado para usuário comum com sucesso!';

        return redirect()->route('users.edit', $user->id)
            ->with('success', $mensagem);
    }

    /**
     * Compatibilidade com o antigo botão de promoção.
     * Agora direciona para a tela de edição.
     */
    public function redirectToRoleEditor(Request $request, string $id)
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        $user = User::findOrFail($id);

        abort_if($user->isSuperAdmin(), 403);

        return redirect()->route('users.edit', $user->id)
            ->with('info', 'As permissões agora são gerenciadas na tela de edição do usuário.');
    }

    /**
     * Transfere a função de superadministrador.
     *
     * O novo responsável precisa ser um administrador ativo.
     * O antigo superadministrador continua como administrador.
     */
    public function transferSuperAdmin(Request $request): RedirectResponse
    {
        abort_unless(
            $request->user()->isSuperAdmin(),
            403,
            'Somente o superadministrador pode realizar esta transferência.'
        );

        $validated = $request->validate([
            'new_super_admin_id' => [
                'required',
                'integer',
                'exists:users,id',
            ],
        ]);

        $actorId = (int) $request->user()->id;
        $newSuperAdminId = (int) $validated['new_super_admin_id'];

        if ($actorId === $newSuperAdminId) {
            return back()->withErrors([
                'new_super_admin_id' => 'Selecione outro administrador.',
            ]);
        }

        DB::transaction(function () use (
            $actorId,
            $newSuperAdminId
        ) {
            $actor = User::query()
                ->lockForUpdate()
                ->findOrFail($actorId);

            abort_unless(
                $actor->isSuperAdmin(),
                403,
                'Sua permissão de superadministrador não está mais ativa.'
            );

            $successor = User::query()
                ->lockForUpdate()
                ->findOrFail($newSuperAdminId);

            if ($successor->bloqueio) {
                throw ValidationException::withMessages([
                    'new_super_admin_id' => 'O administrador escolhido está bloqueado.',
                ]);
            }

            if (!$successor->isAdmin() || $successor->isSuperAdmin()) {
                throw ValidationException::withMessages([
                    'new_super_admin_id' => 'Escolha um administrador ativo que ainda não seja superadministrador.',
                ]);
            }

            // Remove a função de qualquer responsável anterior.
            User::query()
                ->where('is_super_admin', true)
                ->update([
                    'is_super_admin' => false,
                ]);

            // Entrega a função ao novo responsável.
            $successor->forceFill([
                'tipo' => 1,
                'is_super_admin' => true,
            ])->save();
        });

        return redirect()->route('users.show', $actorId)
            ->with(
                'success',
                'Superadministrador transferido com sucesso! Você continua como administrador comum.'
            );
    }

    public function destroy(Request $request, $id)
    {
        $user = User::findOrFail($id);
        $authUser = $request->user();

        abort_if(
            $user->isSuperAdmin(),
            403,
            'O Administrador Principal não pode ser excluído.'
        );

        if (
            (int) $authUser->id === (int) $user->id
            || $authUser->isAdmin()
        ) {
            if ($user->pedidos()->where('ativo', 1)->exists()) {
                return back()->withErrors([
                    'user' => 'Encerre os pedidos ativos antes de excluir este usuário.',
                ]);
            }

            if ((int) $authUser->id === (int) $user->id) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                $user->delete();

                return redirect('/');
            }

            $user->delete();

            return back()->with('success', 'Usuário removido com sucesso.');
        }

        abort(403);
    }

    public function toggleBlock(Request $request, string $id)
    {
        abort_unless($request->user()->isAdmin(), 403);

        $user = User::findOrFail($id);

        abort_if(
            $user->isSuperAdmin(),
            403,
            'O Administrador Principal não pode ser bloqueado.'
        );

        if ((int) $user->tipo === 0) {
            if (!$user->bloqueio) {
                $user->bloqueio = 1;
                $mensagem = 'Usuário bloqueado com sucesso!';
            } else {
                $user->bloqueio = 0;
                $mensagem = 'Usuário desbloqueado com sucesso!';
            }

            $user->save();

            return back()->with('success', $mensagem);
        }

        return back()->withErrors([
            'erro' => 'Não é possível bloquear este tipo de usuário.',
        ]);
    }

    public function aceitarRegulamento(Request $request)
    {
        $user = $request->user();

        if (!$user->aceitou_regulamento) {
            $user->update([
                'aceitou_regulamento' => true,
                'regulamento_aceito_em' => now(),
            ]);
        }

        return redirect()->route('home')
            ->with('success', 'Regulamento aceito com sucesso!');
    }

    public function verContatoAdm()
    {
        $adms = User::where('tipo', 1)
            ->orderBy('name', 'asc')
            ->get()
            ->map(function ($adm) {
                return [
                    'id' => $adm->id,
                    'name' => $adm->name,
                    'email' => $adm->email,
                    'telefone' => $adm->telefone,
                    'foto' => $adm->foto
                        ? Storage::url($adm->foto)
                        : null,
                ];
            });

        return view('contato-adm', compact('adms'));
    }

    public function search(Request $request)
    {
        return redirect()->route('users.index', [
            'q' => $request->query('q', $request->query('search')),
        ]);
    }
}
