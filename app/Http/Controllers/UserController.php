<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
        $dominio = substr(strrchr($email, '@'), 1);

        if (! in_array($dominio, $this->dominiosPermitidos)) {
            return redirect()->route('login')->withErrors([
                'google' => 'Use um e-mail institucional (@iffarroupilha.edu.br ou @aluno.iffar.edu.br).',
            ]);
        }

        // Verifica se já existe usuário com esse google_id ou email
        $user = User::where('google_id', $googleUser->getId())
            ->orWhere('email', $email)
            ->first();

        if ($user) {
            if (! $user->google_id) {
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

    /**
     * Display a listing of the resource.
     */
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

        $dominio = strtolower(substr(strrchr($dados['email'], '@'), 1));

        if (! in_array($dominio, [
            'iffarroupilha.edu.br',
            'aluno.iffar.edu.br',
            'iffar.edu.br',
        ], true)) {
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

    /**
     * Display a listing of users.
     */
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

        // Mapeia os dados garantindo o retorno da foto ou da imagem padrão
        $users->getCollection()->transform(function ($user) {
            return [
                'id' => $user->id,
                'name' => $user->name,
                'cpf' => $user->cpf,
                'telefone' => $user->telefone,
                'tipo' => $user->tipo,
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

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $user = User::findOrFail($id);

        $isOwnProfile = auth()->id() === $user->id;

        abort_unless(
            $isOwnProfile
            || (int) auth()->user()->tipo === 1
            || (int) $user->tipo === 1,
            403
        );

        return view(
            $isOwnProfile ? 'users.profile' : 'visualizar_usuario',
            [
                'user' => $user,
                'is_own_profile' => $isOwnProfile,
                'editing' => false,
            ]
        );
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        if (auth()->id() != $id && (int) auth()->user()->tipo !== 1) {
            abort(403, 'Acesso negado');
        }

        $user = User::findOrFail($id);

        return view('users.profile', [
            'user' => $user,
            'is_own_profile' => auth()->id() === $user->id,
            'editing' => true,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        abort_unless(
            auth()->id() == $id || (int) auth()->user()->tipo === 1,
            403
        );

        $user = User::findOrFail($id);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'cpf' => 'nullable|string|max:255',
            'dt_nasc' => 'nullable|date',
            'matricula' => 'nullable|string|max:255',
            'telefone' => 'nullable|string|max:255',
            'foto' => 'nullable|image|max:2048',
        ]);

        $data = array_filter($data, function ($value) {
            return ! is_null($value);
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

        return redirect()->route('users.show', $user->id);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, $id)
    {
        $user = User::findOrFail($id);
        $authUser = auth()->user();

        if ($authUser->id === $user->id || $authUser->tipo === 1) {
            if ($user->pedidos()->where('ativo', 1)->exists()) {
                return back()->withErrors([
                    'user' => 'Encerre os pedidos ativos antes de excluir este usuário.',
                ]);
            }

            if ($authUser->id === $user->id) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                $user->delete();

                return redirect('/');
            }

            $user->delete();

            return back();
        }

        abort(403);
    }

    public function toggleBlock(Request $request, string $id)
    {
        $user = User::findOrFail($id);

        if ($user->tipo == 0) {
            if ($user->bloqueio == 0) {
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
        $user = auth()->user();

        if (! $user->aceitou_regulamento) {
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
