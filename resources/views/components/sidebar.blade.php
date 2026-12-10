@once
    @push('styles')
        <script>
            document.documentElement.classList.add('account-menu-enabled');
        </script>
    @endpush
@endonce

@php
    $usuario = auth()->user();

    $admin = $usuario && (
        $usuario->isAdmin() ||
        $usuario->isSuperAdmin()
    );

    $itens = $admin ? [

        ['perfil', 'fa-regular fa-user', 'Dados Pessoais'],
        ['pedidos.index', 'fa-solid fa-box-open', 'Pedidos'],
        ['notificacoes.index', 'fa-regular fa-bell', 'Notificações'],
        ['reservas', 'fa-regular fa-calendar-check', 'Minhas reservas'],
        ['users.index', 'fa-solid fa-users', 'Usuários'],
        ['regulamento.show', 'fa-regular fa-file-lines', 'Regulamento'],
        ['mensagens.form', 'fa-regular fa-envelope', 'Enviar mensagem'],

        // NOVA OPÇÃO: CONFIGURAÇÕES DE E-MAIL
        ['admin.gmail.index', 'fa-solid fa-gear', 'Configurações de e-mail'],

        ['propostas.index', 'fa-regular fa-heart', 'Doações'],
        ['relatorios.index', 'fa-solid fa-chart-line', 'Relatórios']

    ] : [

        ['perfil', 'fa-regular fa-user', 'Dados Pessoais'],
        ['pedidos.index', 'fa-solid fa-box-open', 'Meus pedidos'],
        ['notificacoes.index', 'fa-regular fa-bell', 'Notificações'],
        ['prazos.index', 'fa-regular fa-calendar', 'Prazos'],
        ['propostas.index', 'fa-regular fa-heart', 'Propor doação'],
        ['users.adms', 'fa-regular fa-comments', 'Contate-nos'],
        ['regulamento.show', 'fa-regular fa-file-lines', 'Regulamento']

    ];
@endphp

<aside class="sidebar account-sidebar">

    <h2 class="account-sidebar-greeting">
        Olá, {{ explode(' ', $usuario->name ?? '')[0] }}!
    </h2>

    <button
        class="account-menu-toggle"
        type="button"
        aria-controls="account-menu"
        aria-expanded="false"
    >
        <i class="fa-solid fa-bars" aria-hidden="true"></i>
        Menu
    </button>

    <nav
        id="account-menu"
        aria-label="Menu da conta"
        tabindex="0"
    >
        <ul id="menu-sidebar">

            @foreach($itens as [$rota, $icone, $label])

                <li @class([
                    'active' => $rota && (
                        request()->routeIs($rota) ||
                        ($rota === 'perfil' && request()->routeIs('users.show', 'users.edit')) ||
                        ($rota === 'propostas.index' && request()->routeIs('propostas.*'))
                    )
                ])>

                    @if($rota)

                        <a href="{{ route($rota) }}">

                            <i class="{{ $icone }}"></i>

                            <span class="account-menu-label">{{ $label }}</span>

                            @if(
                                $rota === 'notificacoes.index' &&
                                $usuario->unreadNotifications()->exists()
                            )
                                <span
                                    class="sidebar-notification-dot"
                                    data-unread-dot
                                >
                                    <span class="sr-only">
                                        Há mensagens não lidas
                                    </span>
                                </span>
                            @endif

                        </a>

                    @else

                        <i class="{{ $icone }}"></i>
                        <span class="account-menu-label">{{ $label }}</span>

                    @endif

                </li>

            @endforeach

        </ul>
    </nav>

</aside>

<x-edge-menu
    id="account-menu-drawer"
    target="account-menu"
    title="Menu da conta"
    :shortcut="false"
/>

