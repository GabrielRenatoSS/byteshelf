<div class="user-heading">
    <div class="view-avatar">
        @if($user->foto)
            <img
                src="{{ Storage::url($user->foto) }}"
                alt="Foto de {{ $user->name }}"
                style="width:100%;height:100%;border-radius:50%;object-fit:cover"
            >
        @else
            <i class="fa-solid fa-user" aria-hidden="true"></i>
        @endif
    </div>

    <h1>{{ $user->name }}</h1>
</div>

<div class="user-fields">

    @foreach([
        'name' => 'NOME COMPLETO',
        'telefone' => 'TELEFONE',
        'dt_nasc' => 'DATA DE NASCIMENTO',
        'matricula' => 'MATRÍCULA',
        'cpf' => 'CPF',
        'email' => 'E-MAIL INSTITUCIONAL'
    ] as $campo => $label)

        @if(auth()->user()->isAdmin() || in_array($campo, ['name', 'email', 'telefone']))

            <p class="user-field {{ $campo === 'name' ? 'user-field--name' : ($campo === 'email' ? 'user-field--email' : '') }}">

                <strong>{{ $label }}:</strong>

                {{
                    $campo === 'dt_nasc' && $user->$campo
                        ? \Carbon\Carbon::parse($user->$campo)->format('d/m/Y')
                        : ($user->$campo ?: 'Não informado')
                }}

            </p>

        @endif

    @endforeach

    @if(auth()->user()->isAdmin())

        <p class="user-field">
            <strong>TIPO DE CONTA:</strong>

            @if($user->isSuperAdmin())
                <span style="color:#b8860b;font-weight:700;">
                    <i class="fa-solid fa-crown"></i>
                    Administrador Principal
                </span>

            @elseif($user->isAdmin())
                <span style="color:#198754;font-weight:700;">
                    <i class="fa-solid fa-user-shield"></i>
                    Administrador
                </span>

            @else
                Aluno
            @endif
        </p>

    @endif

</div>

@if(auth()->user()->isAdmin())

    <div class="view-tabs" aria-label="Informações do usuário">

        <button
            type="button"
            class="view-tab is-active"
            data-user-tab="details"
        >
            DADOS PESSOAIS
        </button>

        <button
            type="button"
            class="view-tab"
            data-user-tab="history"
        >
            HISTÓRICO DE PEDIDOS
        </button>

        @if(!$user->isSuperAdmin() || auth()->id() === $user->id)

            <a
                class="view-tab"
                href="{{ route('users.edit', $user) }}"
            >
                EDITAR
            </a>

        @endif

    </div>

    <div style="
        margin-top:24px;
        padding:20px;
        border:1px solid rgba(128,128,128,0.25);
        border-radius:12px;
    ">

        <h3 style="margin-bottom:12px;">
            <i class="fa-solid fa-user-shield"></i>
            Permissões administrativas
        </h3>

        @if(session('success'))
            <p style="color:#198754;margin-bottom:12px;">
                {{ session('success') }}
            </p>
        @endif

        @error('user')
            <p style="color:#dc3545;margin-bottom:12px;">
                {{ $message }}
            </p>
        @enderror

        @if($user->isSuperAdmin())

            <p style="color:#b8860b;font-weight:700;">
                <i class="fa-solid fa-crown"></i>
                Administrador Principal
            </p>

            <p style="margin-top:8px;">
                Esta conta possui proteção especial.
                Não pode ser bloqueada, excluída ou rebaixada
                por outros administradores.
            </p>

        @elseif($user->isAdmin())

            <p style="color:#198754;font-weight:700;">
                <i class="fa-solid fa-user-shield"></i>
                Administrador ativo
            </p>

            <p style="margin-top:8px;">
                Este usuário já possui permissões administrativas.
            </p>

        @elseif($user->bloqueio)

            <p>
                Desbloqueie este usuário antes de promovê-lo
                a administrador.
            </p>

        @elseif(!auth()->user()->bloqueio)

            <p style="margin-bottom:16px;">
                Conceda a este usuário acesso às funcionalidades
                administrativas do ByteShelf.
            </p>

            <form
                method="POST"
                action="{{ route('user.promover', $user->id) }}"
                onsubmit="return confirm('Tem certeza de que deseja tornar este usuário administrador? Ele terá acesso às funcionalidades administrativas do ByteShelf.');"
            >

                @csrf
                @method('PATCH')

                <button
                    type="submit"
                    class="view-tab"
                    style="
                        background:#198754;
                        color:#ffffff;
                        border:none;
                        border-radius:8px;
                        padding:12px 20px;
                        font-weight:600;
                        cursor:pointer;
                    "
                >
                    <i class="fa-solid fa-user-shield"></i>
                    PROMOVER A ADMINISTRADOR
                </button>

            </form>

        @endif

    </div>

@endif
