@extends('layouts.app')

@section('title', 'ByteShelf - Configurações de e-mail')

@section('content')

<x-navbar />

<div class="container">
    <x-sidebar />

    <main class="content email-settings-page">

        <div class="email-page-header">
            <div>
                <span class="email-eyebrow">ADMINISTRAÇÃO</span>
                <h1>Configurações de e-mail</h1>
                <p>Gerencie as contas Gmail utilizadas pelo ByteShelf.</p>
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

        <div class="email-settings-grid">

            {{-- GMAIL ADMINISTRATIVO --}}

            <section class="email-card">

                <div class="email-card-header">

                    <div class="email-service-icon gmail-icon">
                        <img
                            src="https://www.gstatic.com/images/branding/product/1x/gmail_2020q4_32dp.png"
                            alt="Gmail"
                        >
                    </div>

                    <div class="email-card-heading">
                        <h2>Gmail institucional</h2>
                        <p>Envio de mensagens administrativas</p>
                    </div>

                    @if($connection)
                        <span class="email-badge connected">
                            <span></span> Conectado
                        </span>
                    @else
                        <span class="email-badge disconnected">
                            <span></span> Desconectado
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

                        <div class="email-connection-date">
                            <i class="fa-regular fa-clock"></i>

                            Conectado em:
                            {{ $connection->connected_at?->format('d/m/Y H:i') ?? 'Data não informada' }}
                        </div>

                        <p class="email-description">
                            Sua conta está vinculada ao ByteShelf e pode ser
                            utilizada para enviar mensagens aos usuários.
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
                            onsubmit="return confirm('Deseja realmente desconectar seu Gmail institucional?')"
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


            {{-- GMAIL DE RECUPERAÇÃO --}}

            @if(auth()->user()->isSuperAdmin())

                <section class="email-card">

                    <div class="email-card-header">

                        <div class="email-service-icon gmail-icon">
                            <img
                                src="https://www.gstatic.com/images/branding/product/1x/gmail_2020q4_32dp.png"
                                alt="Gmail"
                            >
                        </div>

                        <div class="email-card-heading">
                            <h2>Conta de recuperação</h2>
                            <p>Envio de códigos de recuperação de senha</p>
                        </div>

                        @if($recoveryConnection)
                            <span class="email-badge connected">
                                <span></span> Conectado
                            </span>
                        @else
                            <span class="email-badge disconnected">
                                <span></span> Desconectado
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

                            <div class="email-connection-date">
                                <i class="fa-regular fa-clock"></i>

                                Conectado em:
                                {{ $recoveryConnection->connected_at?->format('d/m/Y H:i') ?? 'Data não informada' }}
                            </div>

                            <p class="email-description">
                                Esta conta é utilizada exclusivamente para
                                enviar os códigos de recuperação de senha
                                dos usuários.
                            </p>

                        @else

                            <div class="email-empty-state">

                                <div class="email-empty-icon">
                                    <i class="fa-solid fa-shield-halved"></i>
                                </div>

                                <strong>Conta de recuperação não conectada</strong>

                                <p>
                                    Conecte a conta oficial do ByteShelf
                                    para permitir o envio de códigos de
                                    recuperação de senha.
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
                                onsubmit="return confirm('Deseja realmente desconectar a conta de recuperação?')"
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

    </main>
</div>

@endsection


{{-- ESTILOS DA PÁGINA --}}

@push('styles')

<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;600;700&display=swap" rel="stylesheet">

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<link rel="stylesheet" href="{{ asset('css/perfil.css') }}">

<style>

.email-settings-page {
    padding-bottom: 45px;
    font-family: 'Montserrat', sans-serif;
    min-width: 0;
}

.email-page-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    margin-bottom: 25px;
}

.email-eyebrow {
    display: block;
    color: #2457a6;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 1.5px;
    margin-bottom: 8px;
}

.email-page-header h1 {
    font-size: 28px;
    color: #202b3c;
    margin: 0 0 8px;
}

.email-page-header p {
    color: #748094;
    font-size: 14px;
    margin: 0;
}

.email-header-icon {
    width: 58px;
    height: 58px;
    border-radius: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #eaf1ff;
    color: #2457a6;
    font-size: 25px;
    flex-shrink: 0;
}


/* ALERTAS */

.email-alert {
    padding: 13px 16px;
    border-radius: 9px;
    margin-bottom: 18px;
    font-size: 13px;
}

.email-alert i {
    margin-right: 7px;
}

.email-alert.success {
    background: #e7f7ee;
    color: #176b38;
}

.email-alert.error {
    background: #fdeaea;
    color: #a12626;
}


/* ORGANIZAÇÃO DOS CARDS */

.email-settings-grid {
    display: flex;
    flex-direction: column;
    gap: 22px;
    width: 100%;
    max-width: 950px;
}


/* CARD */

.email-card {
    display: flex;
    flex-direction: column;
    min-width: 0;
    width: 100%;
    background: #ffffff;
    border: 1px solid #e8edf4;
    border-radius: 16px;
    box-shadow: 0 4px 18px rgba(24, 45, 78, .055);
    overflow: hidden;
}

.email-card-header {
    display: flex;
    align-items: center;
    gap: 13px;
    padding: 22px;
    border-bottom: 1px solid #edf0f5;
}


/* LOGO GMAIL */

.email-service-icon {
    width: 48px;
    height: 48px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 12px;
    background: #fff;
    flex-shrink: 0;
}

.email-service-icon img {
    width: 34px;
    height: 34px;
    object-fit: contain;
}

.gmail-icon {
    background: #fff5f3;
}


/* TÍTULOS DOS CARDS */

.email-card-heading {
    flex: 1;
    min-width: 0;
}

.email-card-heading h2 {
    font-size: 16px;
    color: #253247;
    margin: 0 0 5px;
    font-weight: 700;
}

.email-card-heading p {
    color: #8490a1;
    font-size: 11px;
    line-height: 1.4;
    margin: 0;
}


/* STATUS */

.email-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 9px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 700;
    white-space: nowrap;
}

.email-badge span {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: currentColor;
}

.email-badge.connected {
    color: #16834b;
    background: #e7f7ee;
}

.email-badge.disconnected {
    color: #a66a16;
    background: #fff5e5;
}


/* CONTEÚDO */

.email-card-body {
    padding: 22px;
    flex: 1;
}

.email-account-box {
    display: flex;
    align-items: center;
    gap: 13px;
    padding: 15px;
    background: #f5f8fc;
    border: 1px solid #e8edf4;
    border-radius: 11px;
    color: #2457a6;
}

.email-account-box > i {
    font-size: 20px;
}

.email-account-box div {
    display: flex;
    flex-direction: column;
    gap: 5px;
    min-width: 0;
}

.email-account-box small {
    font-size: 11px;
    color: #8490a1;
}

.email-account-box strong {
    font-size: 13px;
    color: #29364a;
    overflow-wrap: anywhere;
}

.email-connection-date {
    margin-top: 14px;
    color: #8490a1;
    font-size: 11px;
}

.email-connection-date i {
    margin-right: 5px;
}

.email-description {
    margin-top: 18px;
    color: #758195;
    font-size: 13px;
    line-height: 1.6;
}


/* ESTADO SEM CONEXÃO */

.email-empty-state {
    min-height: 180px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
    padding: 15px 8px;
}

.email-empty-icon {
    width: 52px;
    height: 52px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    background: #edf3ff;
    color: #2457a6;
    font-size: 20px;
    margin-bottom: 14px;
}

.email-empty-state strong {
    color: #354157;
    font-size: 14px;
}

.email-empty-state p {
    max-width: 340px;
    margin: 9px auto 0;
    color: #8490a1;
    font-size: 12px;
    line-height: 1.6;
}

.email-expected-account {
    color: #2457a6;
    font-size: 11px;
    margin-top: 13px;
    font-weight: 600;
}


/* IDENTIFICAÇÃO DO SUPERADMIN */

.email-admin-label {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 7px 10px;
    margin-bottom: 18px;
    border-radius: 7px;
    background: #f0f3ff;
    color: #5368b1;
    font-size: 10px;
    font-weight: 600;
}


/* BOTÕES */

.email-card-footer {
    display: flex;
    flex-wrap: wrap;
    gap: 9px;
    padding: 18px 22px;
    border-top: 1px solid #edf0f5;
    background: #fcfdff;
}

.email-card-footer form {
    margin: 0;
}

.email-btn {
    display: inline-flex;
    justify-content: center;
    align-items: center;
    gap: 8px;
    min-height: 40px;
    padding: 10px 14px;
    border: none;
    border-radius: 8px;
    font-family: 'Montserrat', sans-serif;
    font-size: 12px;
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
    transition: .2s ease;
}

.email-btn.primary {
    background: #2457a6;
    color: #ffffff;
}

.email-btn.primary:hover {
    background: #194580;
}

.email-btn.danger {
    background: #fff0f0;
    color: #b83232;
}

.email-btn.danger:hover {
    background: #ffe0e0;
}


/* RESPONSIVIDADE */

@media (max-width: 600px) {

    .email-page-header {
        gap: 12px;
    }

    .email-page-header h1 {
        font-size: 22px;
    }

    .email-page-header p {
        font-size: 12px;
        line-height: 1.5;
    }

    .email-header-icon {
        width: 45px;
        height: 45px;
        font-size: 19px;
    }

    .email-card-header {
        flex-wrap: wrap;
        padding: 17px;
    }

    .email-card-heading {
        flex: 1 1 calc(100% - 65px);
    }

    .email-badge {
        margin-left: 61px;
    }

    .email-card-body {
        padding: 17px;
    }

    .email-card-footer {
        padding: 15px 17px;
        flex-direction: column;
    }

    .email-card-footer form,
    .email-card-footer .email-btn {
        width: 100%;
    }

    .email-card-footer form button {
        width: 100%;
    }

}

</style>

@endpush
