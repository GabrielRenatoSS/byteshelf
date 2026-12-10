@extends('layouts.app')

@section('title', 'ByteShelf - Dados pessoais')
@section('body-class', '')

@push('styles')
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="{{ asset('css/global.css') }}">
<link rel="stylesheet" href="{{ asset('css/perfil.css') }}">
<link rel="stylesheet" href="{{ asset('css/dados_pessoais.css') }}">

<style>
.account-role-management,
.super-admin-transfer-card {
    width: 100%;
    margin-top: 25px;
    padding: 25px;
    background: #fff;
    border: 1px solid #dce5f5;
    border-radius: 16px;
    box-shadow: 0 4px 16px rgba(20, 40, 100, .06);
    box-sizing: border-box;
}

.account-role-heading,
.super-admin-transfer-heading {
    display: flex;
    align-items: center;
    gap: 15px;
    margin-bottom: 22px;
}

.account-role-heading > i,
.super-admin-transfer-heading > i {
    color: #1735df;
    font-size: 25px;
}

.account-role-heading h2,
.super-admin-transfer-heading h2 {
    margin: 0 0 5px;
    color: #172554;
    font-size: 19px;
    font-weight: 700;
}

.account-role-heading p,
.super-admin-transfer-heading p {
    margin: 0;
    color: #64748b;
    font-size: 14px;
    line-height: 1.6;
}

.account-role-form,
.super-admin-transfer-form {
    display: flex;
    align-items: end;
    gap: 15px;
    flex-wrap: wrap;
}

.account-role-field,
.super-admin-transfer-field {
    flex: 1 1 240px;
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.account-role-field label,
.super-admin-transfer-field label {
    color: #25345b;
    font-weight: 600;
    font-size: 14px;
}

.account-role-field select,
.super-admin-transfer-field select {
    width: 100%;
    min-height: 46px;
    padding: 10px 13px;
    border: 1px solid #cbd5e1;
    border-radius: 9px;
    background: #fff;
    color: #263454;
    font-family: inherit;
    font-size: 14px;
    box-sizing: border-box;
}

.account-role-button,
.super-admin-transfer-button {
    min-height: 46px;
    padding: 0 20px;
    border: none;
    border-radius: 9px;
    background: #172fdf;
    color: #fff;
    font-family: inherit;
    font-weight: 700;
    font-size: 14px;
    cursor: pointer;
    transition: background .2s, transform .2s;
}

.account-role-button:hover,
.super-admin-transfer-button:hover {
    background: #1025b8;
}

.super-admin-transfer-card {
    border-left: 4px solid #1735df;
}

.super-admin-transfer-warning {
    margin: 0 0 20px;
    padding: 13px 15px;
    border-radius: 9px;
    background: #eef3ff;
    color: #334b87;
    font-size: 13px;
    line-height: 1.6;
}

.super-admin-transfer-empty {
    color: #64748b;
    font-size: 14px;
    line-height: 1.6;
}

.account-role-error {
    color: #dc2626;
    font-size: 13px;
    margin-top: 10px;
}

@media (max-width: 600px) {
    .account-role-management,
    .super-admin-transfer-card {
        padding: 18px;
        margin-top: 20px;
    }

    .account-role-form,
    .super-admin-transfer-form {
        flex-direction: column;
        align-items: stretch;
    }

    .account-role-field,
    .super-admin-transfer-field {
        width: 100%;
        flex-basis: auto;
    }

    .account-role-button,
    .super-admin-transfer-button {
        width: 100%;
    }

    .account-role-heading h2,
    .super-admin-transfer-heading h2 {
        font-size: 17px;
    }
}
</style>
@endpush

@section('content')

    <x-navbar />

    <div class="container personal-page-container">

        <x-sidebar />

        <main class="content personal-content">

            <section class="personal-profile" aria-labelledby="personal-title">

                <div class="personal-heading">

                    <button
                        type="button"
                        class="personal-avatar"
                        onclick="document.getElementById('profile-photo-input').click()"
                        @disabled(!$is_own_profile && !auth()->user()->isAdmin())
                        aria-label="Alterar foto de perfil"
                        title="Alterar foto de perfil"
                    >

                        <span
                            class="personal-avatar-content"
                            id="personal-avatar-content"
                        >
                            @if($user->foto)
                                <img
                                    src="{{ Storage::url($user->foto) }}"
                                    alt="Foto de perfil de {{ $user->name }}"
                                >
                            @else
                                <i class="fa-solid fa-user" aria-hidden="true"></i>
                            @endif
                        </span>

                        <span class="personal-avatar-edit">
                            <i class="fa-solid fa-camera" aria-hidden="true"></i>
                        </span>

                    </button>

                    <input
                        type="file"
                        id="profile-photo-input"
                        name="foto"
                        form="profile-photo-form"
                        accept="image/*,.heic,.heif"
                        hidden
                    >

                    <h1 id="personal-title">Dados Pessoais</h1>

                </div>

                @include('users.fields')

                <button
                    type="button"
                    class="edit-profile-button"
                    id="edit-profile-button"
                    data-profile-edit="{{ $editing ? 'save' : 'edit' }}"
                    data-url="{{ route('users.edit', $user) }}"
                >

                    <i
                        class="{{ $editing
                            ? 'fa-solid fa-check'
                            : 'fa-regular fa-pen-to-square'
                        }}"
                        aria-hidden="true"
                    ></i>

                    <span>{{ $editing ? 'SALVAR' : 'EDITAR' }}</span>

                </button>

            </section>

            {{-- TRANSFERÊNCIA DE SUPERADMINISTRADOR --}}
            @if($is_own_profile && auth()->user()->isSuperAdmin())

                <section
                    class="super-admin-transfer-card"
                    aria-labelledby="super-admin-transfer-title"
                >

                    <div class="super-admin-transfer-heading">

                        <i class="fa-solid fa-crown" aria-hidden="true"></i>

                        <div>
                            <h2 id="super-admin-transfer-title">
                                Gerenciamento de superadministrador
                            </h2>

                            <p>
                                Transfira a responsabilidade principal
                                do ByteShelf para outro administrador.
                            </p>
                        </div>

                    </div>

                    <div class="super-admin-transfer-warning">
                        <i class="fa-solid fa-circle-info"></i>

                        Ao confirmar a transferência, o administrador escolhido
                        se tornará o novo superadministrador. Sua conta continuará
                        como administrador comum e você perderá as permissões
                        exclusivas de superadministrador.
                    </div>

                    @if($eligibleSuperAdmins->isNotEmpty())

                        <form
                            method="POST"
                            action="{{ route('admin.super-admin.transfer') }}"
                            class="super-admin-transfer-form"
                            data-confirm="Tem certeza que deseja transferir a função de superadministrador? Essa ação retirará suas permissões exclusivas."
                        >

                            @csrf

                            <div class="super-admin-transfer-field">

                                <label for="new_super_admin_id">
                                    Novo superadministrador
                                </label>

                                <select
                                    name="new_super_admin_id"
                                    id="new_super_admin_id"
                                    required
                                >

                                    <option value="">
                                        Selecione um administrador
                                    </option>

                                    @foreach($eligibleSuperAdmins as $candidate)

                                        <option value="{{ $candidate->id }}">
                                            {{ $candidate->name }}
                                            — {{ $candidate->email }}
                                        </option>

                                    @endforeach

                                </select>

                                @error('new_super_admin_id')
                                    <span class="account-role-error">
                                        {{ $message }}
                                    </span>
                                @enderror

                            </div>

                            <button
                                type="submit"
                                class="super-admin-transfer-button"
                            >
                                <i class="fa-solid fa-arrow-right-arrow-left"></i>
                                Transferir superadministração
                            </button>

                        </form>

                    @else

                        <p class="super-admin-transfer-empty">
                            Não existem outros administradores ativos disponíveis.
                            Primeiro, promova outro usuário a administrador para
                            poder transferir essa função.
                        </p>

                    @endif

                </section>

            @endif

        </main>

    </div>

    <form
        id="profile-form"
        method="POST"
        action="{{ route('users.update', $user) }}"
    >
        @csrf
        @method('PUT')
    </form>

    <form
        id="profile-photo-form"
        method="POST"
        enctype="multipart/form-data"
        action="{{ route('users.update', $user) }}"
    >
        @csrf
        @method('PUT')

        <input
            type="hidden"
            name="name"
            value="{{ $user->name }}"
        >
    </form>

    @if(!$is_own_profile && !auth()->user()->isAdmin())
        <style>
            #edit-profile-button {
                display: none;
            }
        </style>
    @endif

@endsection

@push('scripts')
<script
    src="https://cdnjs.cloudflare.com/ajax/libs/heic2any/0.0.4/heic2any.min.js"
    defer
></script>
@endpush
