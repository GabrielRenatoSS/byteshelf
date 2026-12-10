@extends('layouts.app')

@section('title', 'ByteShelf - Configurações de e-mail')
@section('body-class', '')

@push('styles')
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        /* =========================================
           CONFIGURAÇÕES DE E-MAIL - BYTESHELF
           Estilos exclusivos desta página.
           O layout compartilhado vem de layouts.app.
        ========================================= */

        :root {
            --email-blue: #1428d8;
            --email-blue-dark: #101fb0;
            --email-blue-light: #edf1ff;
            --email-border: #e5e9f3;
            --email-muted: #748094;
        }

        .email-settings-page {
            width: 100%;
            min-width: 0;
            max-width: 100%;
            padding-bottom: 45px;
            font-family: 'Montserrat', sans-serif;
            color: #171717;
            box-sizing: border-box;
        }

        .email-settings-page *,
        .email-settings-page *::before,
        .email-settings-page *::after {
            box-sizing: border-box;
        }

        .email-settings-page h1,
        .email-settings-page h2,
        .email-settings-page p,
        .email-settings-page button,
        .email-settings-page a {
            font-family: 'Montserrat', sans-serif;
        }

        /* CABEÇALHO DA PÁGINA */

        .email-page-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 30px;
            min-width: 0;
        }

        .email-eyebrow {
            display: block;
            color: var(--email-blue);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1.5px;
            margin-bottom: 8px;
        }

        .email-page-header h1 {
            margin: 0 0 8px;
            color: #111111;
            font-size: clamp(25px, 3vw, 34px);
            font-weight: 800;
            overflow-wrap: anywhere;
        }

        .email-page-header p {
            margin: 0;
            color: #687386;
            font-size: 14px;
            line-height: 1.6;
        }

        .email-header-icon {
            width: 66px;
            height: 66px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 18px;
            background: var(--email-blue-light);
            color: var(--email-blue);
            font-size: 27px;
        }

        /* ALERTAS */

        .email-alert {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 14px 17px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 13px;
            line-height: 1.5;
            overflow-wrap: anywhere;
        }

        .email-alert.success {
            background: #e8f8ef;
            border: 1px solid #c8efd7;
            color: #176b38;
        }

        .email-alert.error {
            background: #fff0f0;
            border: 1px solid #ffd6d6;
            color: #a12626;
        }

        .email-alert i {
            font-size: 17px;
            flex-shrink: 0;
        }

        /* ORGANIZAÇÃO DOS CARDS */

        .email-settings-grid {
            display: flex;
            flex-direction: column;
            gap: 22px;
            width: 100%;
            max-width: 1050px;
            min-width: 0;
        }

        /* CARD */

        .email-card {
            display: flex;
            flex-direction: column;
            width: 100%;
            min-width: 0;
            overflow: hidden;
            background: #ffffff;
            border: 1px solid var(--email-border);
            border-radius: 17px;
            box-shadow: 0 5px 20px rgba(20, 40, 216, 0.065);
            transition: box-shadow .2s ease;
        }

        .email-card:hover {
            box-shadow: 0 8px 25px rgba(20, 40, 216, 0.10);
        }

        /* CABEÇALHO DOS CARDS */

        .email-card-header {
            display: flex;
            align-items: center;
            gap: 17px;
            padding: 23px 27px;
            border-bottom: 1px solid #edf0f6;
            min-width: 0;
        }

        /* LOGO GMAIL */

        .email-service-icon {
            width: 66px;
            height: 66px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #edf1ff;
            border-radius: 15px;
        }

        .email-service-icon img {
            width: 43px;
            height: 43px;
            object-fit: contain;
        }

        /* TÍTULOS */

        .email-card-heading {
            flex: 1;
            min-width: 0;
        }

        .email-card-heading h2 {
            margin: 0 0 6px;
            color: #171717;
            font-size: 19px;
            font-weight: 800;
            overflow-wrap: anywhere;
        }

        .email-card-heading p {
            margin: 0;
            color: #788398;
            font-size: 12px;
            line-height: 1.5;
        }

        /* STATUS */

        .email-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 8px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
            flex-shrink: 0;
        }

        .email-badge span {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: currentColor;
        }

        .email-badge.connected {
            background: #e5f7ed;
            color: #16834b;
        }

        .email-badge.disconnected {
            background: #fff2e3;
            color: #c47719;
        }

        /* CORPO DOS CARDS */

        .email-card-body {
            flex: 1;
            padding: 25px 27px;
            min-width: 0;
        }

        /* CONTA CONECTADA */

        .email-account-box {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 17px;
            background: #f5f7fc;
            border: 1px solid #e6eaf4;
            border-radius: 12px;
            color: var(--email-blue);
            min-width: 0;
        }

        .email-account-box > i {
            flex-shrink: 0;
            font-size: 23px;
        }

        .email-account-box div {
            display: flex;
            flex-direction: column;
            gap: 5px;
            min-width: 0;
        }

        .email-account-box small {
            color: #788398;
            font-size: 11px;
        }

        .email-account-box strong {
            color: #17213a;
            font-size: 14px;
            font-weight: 700;
            overflow-wrap: anywhere;
            word-break: break-word;
        }

        /* DESCRIÇÃO */

        .email-description {
            margin: 18px 0 0;
            color: #657087;
            font-size: 13px;
            line-height: 1.7;
        }

        /* ESTADO SEM CONEXÃO */

        .email-empty-state {
            min-height: 155px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 20px 12px;
            text-align: center;
        }

        .email-empty-icon {
            width: 54px;
            height: 54px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 13px;
            border-radius: 50%;
            background: var(--email-blue-light);
            color: var(--email-blue);
            font-size: 21px;
        }

        .email-empty-state strong {
            color: #29364a;
            font-size: 14px;
            font-weight: 700;
        }

        .email-empty-state p {
            max-width: 440px;
            margin: 9px auto 0;
            color: #788398;
            font-size: 12px;
            line-height: 1.7;
        }

        .email-expected-account {
            display: block;
            margin-top: 13px;
            color: var(--email-blue);
            font-size: 12px;
            font-weight: 700;
            overflow-wrap: anywhere;
        }

        /* IDENTIFICAÇÃO DO SUPERADMIN */

        .email-admin-label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 9px 12px;
            margin-bottom: 20px;
            border-radius: 8px;
            background: #edf1ff;
            color: var(--email-blue);
            font-size: 11px;
            font-weight: 700;
            max-width: 100%;
        }

        /* RODAPÉ DOS CARDS */

        .email-card-footer {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            padding: 19px 27px;
            border-top: 1px solid #edf0f6;
            background: #fbfcff;
        }

        .email-card-footer form {
            display: inline-flex;
            margin: 0;
        }

        /* BOTÕES */

        .email-btn {
            min-height: 44px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            padding: 12px 19px;
            border: 1px solid transparent;
            border-radius: 9px;
            font-family: 'Montserrat', sans-serif;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            transition: background .2s ease, transform .2s ease;
        }

        .email-btn:hover {
            transform: translateY(-1px);
        }

        .email-btn.primary {
            background: var(--email-blue);
            color: #ffffff;
        }

        .email-btn.primary:hover {
            background: var(--email-blue-dark);
        }

        .email-btn.danger {
            background: #fff0f0;
            border-color: #ffdada;
            color: #c52f2f;
        }

        .email-btn.danger:hover {
            background: #ffe3e3;
        }

        /* SEGURANÇA */

        .email-security-note {
            display: flex;
            align-items: flex-start;
            gap: 13px;
            width: 100%;
            max-width: 1050px;
            margin-top: 24px;
            padding: 20px;
            border: 1px solid #e5e9f3;
            border-radius: 13px;
            background: #f5f7fc;
            min-width: 0;
        }

        .email-security-note > i {
            margin-top: 2px;
            color: var(--email-blue);
            font-size: 21px;
            flex-shrink: 0;
        }

        .email-security-note strong {
            color: #29364a;
            font-size: 13px;
        }

        .email-security-note p {
            margin: 6px 0 0;
            color: #788398;
            font-size: 12px;
            line-height: 1.7;
        }

        /* TABLETS */

        @media (max-width: 768px) {
            .email-settings-page {
                padding-bottom: 30px;
            }

            .email-page-header {
                gap: 12px;
                margin-bottom: 23px;
            }

            .email-page-header h1 {
                font-size: 25px;
            }

            .email-page-header p {
                font-size: 12px;
            }

            .email-header-icon {
                width: 52px;
                height: 52px;
                font-size: 21px;
            }

            .email-card-header {
                padding: 19px;
                gap: 12px;
            }

            .email-service-icon {
                width: 53px;
                height: 53px;
            }

            .email-service-icon img {
                width: 36px;
                height: 36px;
            }

            .email-card-heading h2 {
                font-size: 16px;
            }

            .email-card-body {
                padding: 20px;
            }

            .email-card-footer {
                padding: 17px 20px;
            }
        }

        /* CELULARES */

        @media (max-width: 480px) {
            .email-settings-page {
                width: 100%;
                min-width: 0;
            }

            .email-page-header {
                align-items: center;
                gap: 8px;
            }

            .email-page-header h1 {
                font-size: 21px;
                line-height: 1.25;
            }

            .email-page-header p {
                font-size: 11px;
            }

            .email-header-icon {
                width: 43px;
                height: 43px;
                font-size: 18px;
                border-radius: 50%;
            }

            .email-card-header {
                flex-wrap: wrap;
                padding: 16px;
            }

            .email-service-icon {
                width: 53px;
                height: 53px;
            }

            .email-card-heading {
                flex: 1 1 calc(100% - 70px);
            }

            .email-card-heading h2 {
                font-size: 15px;
            }

            .email-card-heading p {
                font-size: 11px;
            }

            .email-badge {
                margin-left: 65px;
            }

            .email-card-body {
                padding: 16px;
            }

            .email-card-footer {
                flex-direction: column;
                align-items: stretch;
                padding: 15px 16px;
            }

            .email-card-footer > a,
            .email-card-footer form,
            .email-card-footer form button {
                width: 100%;
            }

            .email-btn {
                min-height: 45px;
            }

            .email-account-box {
                padding: 13px;
            }

            .email-account-box strong {
                font-size: 12px;
            }

            .email-security-note {
                padding: 15px;
            }
        }

        /* CELULARES MUITO ESTREITOS */

        @media (max-width: 360px) {
            .email-page-header h1 {
                font-size: 19px;
            }

            .email-card-header {
                gap: 9px;
            }

            .email-card-heading h2 {
                font-size: 14px;
            }

            .email-badge {
                margin-left: 0;
            }

            .email-admin-label {
                font-size: 10px;
            }
        }
        /* Ajuste exclusivo da saudação na barra lateral azul */
        .container .sidebar h2 {
            text-align: left !important;
        }

    </style>
@endpush

@section('content')

    <x-navbar />

    <div class="container">

        <x-sidebar />

        <main class="content email-settings-page">

            {{-- CABEÇALHO --}}

            <div class="email-page-header">

                <div>
                    <span class="email-eyebrow">ADMINISTRAÇÃO</span>

                    <h1>Configurações de e-mail</h1>

                    <p>
                        Gerencie as contas Gmail utilizadas pelo ByteShelf.
                    </p>
                </div>

                <div class="email-header-icon">
                    <i class="fa-solid fa-envelope"></i>
                </div>

            </div>

            {{-- MENSAGENS DE RETORNO --}}

            @if(session('success'))
                <div class="email-alert success">
                    <i class="fa-solid fa-circle-check"></i>
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="email-alert error">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    {{ session('error') }}
                </div>
            @endif

            @if($errors->has('gmail'))
                <div class="email-alert error">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    {{ $errors->first('gmail') }}
                </div>
            @endif

            {{-- CARDS DE CONFIGURAÇÃO --}}

            <div class="email-settings-grid">

                {{-- GMAIL INSTITUCIONAL --}}

                <section class="email-card">

                    <div class="email-card-header">

                        <div class="email-service-icon">
                            <img
                                src="https://www.gstatic.com/images/branding/product/1x/gmail_2020q4_32dp.png"
                                alt="Logo do Gmail"
                            >
                        </div>

                        <div class="email-card-heading">
                            <h2>Gmail institucional</h2>
                            <p>Envio de mensagens administrativas</p>
                        </div>

                        @if($connection)
                            <span class="email-badge connected">
                                <span></span>
                                Conectado
                            </span>
                        @else
                            <span class="email-badge disconnected">
                                <span></span>
                                Desconectado
                            </span>
                        @endif

                    </div>

                    <div class="email-card-body">

                        @if($connection)

                            <div class="email-account-box">

                                <i class="fa-regular fa-envelope"></i>

                                <div>
                                    <small>Conta conectada</small>
                                    <strong>{{ $connection->email }}</strong>
                                </div>

                            </div>

                            <p class="email-description">
                                Sua conta está vinculada ao ByteShelf e pode ser
                                utilizada para enviar mensagens administrativas
                                aos usuários da plataforma.
                            </p>

                        @else

                            <div class="email-empty-state">

                                <div class="email-empty-icon">
                                    <i class="fa-solid fa-link"></i>
                                </div>

                                <strong>Nenhuma conta conectada</strong>

                                <p>
                                    Conecte seu Gmail institucional para habilitar
                                    o envio de mensagens diretamente pelo ByteShelf.
                                </p>

                            </div>

                        @endif

                    </div>

                    <div class="email-card-footer">

                        <a
                            href="{{ route('admin.gmail.connect') }}"
                            class="email-btn primary"
                        >
                            <i class="fa-solid fa-link"></i>

                            {{ $connection ? 'Reconectar Gmail' : 'Conectar Gmail' }}
                        </a>

                        @if($connection)

                            <form
                                method="POST"
                                action="{{ route('admin.gmail.disconnect') }}"
                                data-confirm="Tem certeza que deseja desconectar seu Gmail institucional?"
                            >
                                @csrf
                                @method('DELETE')

                                <button type="submit" class="email-btn danger">
                                    <i class="fa-solid fa-link-slash"></i>
                                    Desconectar
                                </button>

                            </form>

                        @endif

                    </div>

                </section>

                {{-- CONTA DE RECUPERAÇÃO --}}

                @if(auth()->user()->isSuperAdmin())

                    <section class="email-card">

                        <div class="email-card-header">

                            <div class="email-service-icon">
                                <img
                                    src="https://www.gstatic.com/images/branding/product/1x/gmail_2020q4_32dp.png"
                                    alt="Logo do Gmail"
                                >
                            </div>

                            <div class="email-card-heading">
                                <h2>Conta de recuperação de senha</h2>
                                <p>Envio de códigos de recuperação de senha</p>
                            </div>

                            @if($recoveryConnection)
                                <span class="email-badge connected">
                                    <span></span>
                                    Conectado
                                </span>
                            @else
                                <span class="email-badge disconnected">
                                    <span></span>
                                    Desconectado
                                </span>
                            @endif

                        </div>

                        <div class="email-card-body">

                            <div class="email-admin-label">
                                <i class="fa-solid fa-lock"></i>
                                Configuração exclusiva do superadministrador
                            </div>

                            @if($recoveryConnection)

                                <div class="email-account-box">

                                    <i class="fa-regular fa-envelope"></i>

                                    <div>
                                        <small>Conta de recuperação conectada</small>
                                        <strong>{{ $recoveryConnection->email }}</strong>
                                    </div>

                                </div>

                                <p class="email-description">
                                    Esta conta é utilizada exclusivamente para
                                    enviar os códigos de recuperação de senha
                                    dos usuários do ByteShelf.
                                </p>

                            @else

                                <div class="email-empty-state">

                                    <div class="email-empty-icon">
                                        <i class="fa-solid fa-shield-halved"></i>
                                    </div>

                                    <strong>Conta de recuperação não conectada</strong>

                                    <p>
                                        Conecte a conta oficial do ByteShelf para
                                        permitir o envio dos códigos de recuperação
                                        de senha.
                                    </p>

                                    <small class="email-expected-account">
                                        Conta esperada: byteshelf2026@gmail.com
                                    </small>

                                </div>

                            @endif

                        </div>

                        <div class="email-card-footer">

                            <a
                                href="{{ route('admin.gmail.recovery.connect') }}"
                                class="email-btn primary"
                            >
                                <i class="fa-solid fa-link"></i>

                                {{ $recoveryConnection ? 'Reconectar conta' : 'Conectar conta' }}
                            </a>

                            @if($recoveryConnection)

                                <form
                                    method="POST"
                                    action="{{ route('admin.gmail.recovery.disconnect') }}"
                                    data-confirm="Tem certeza que deseja desconectar a conta de recuperação?"
                                >
                                    @csrf
                                    @method('DELETE')

                                    <button type="submit" class="email-btn danger">
                                        <i class="fa-solid fa-link-slash"></i>
                                        Desconectar
                                    </button>

                                </form>

                            @endif

                        </div>

                    </section>

                @endif

            </div>

            {{-- INFORMAÇÃO DE SEGURANÇA --}}

            <div class="email-security-note">

                <i class="fa-solid fa-shield-halved"></i>

                <div>
                    <strong>Segurança das contas</strong>

                    <p>
                        Os tokens de autorização são armazenados de forma
                        criptografada. Cada administrador utiliza sua própria
                        conexão, enquanto a conta de recuperação permanece
                        restrita ao superadministrador.
                    </p>
                </div>

            </div>

        </main>

    </div>

@endsection
