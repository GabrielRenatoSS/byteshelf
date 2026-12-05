@extends('layouts.app')
@section('title', 'ByteShelf - Dados pessoais')
@section('body-class', '')
@push('styles')
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="{{ asset('css/global.css') }}">
<link rel="stylesheet" href="{{ asset('css/perfil.css') }}">
<link rel="stylesheet" href="{{ asset('css/dados_pessoais.css') }}">
@endpush
@section('content')

    <x-navbar />

    <div class="container personal-page-container">
        <x-sidebar />

        <main class="content personal-content">
            <section class="personal-profile" aria-labelledby="personal-title">
                <div class="personal-heading">
                    <button type="button" class="personal-avatar" onclick="document.getElementById('profile-photo-input').click()" @disabled(!$is_own_profile && auth()->user()->tipo !== 1) aria-label="Alterar foto de perfil" title="Alterar foto de perfil">
                        <span class="personal-avatar-content" id="personal-avatar-content">@if($user->foto)<img src="{{ Storage::url($user->foto) }}" alt="Foto de perfil de {{ $user->name }}">@else<i class="fa-solid fa-user" aria-hidden="true"></i>@endif</span>
                        <span class="personal-avatar-edit"><i class="fa-solid fa-camera" aria-hidden="true"></i></span>
                    </button>
                    <input type="file" id="profile-photo-input" name="foto" form="profile-photo-form" accept="image/*,.heic,.heif" hidden>
                    <h1 id="personal-title">Dados Pessoais</h1>
                </div>

                @include('users.fields')

                <button type="button" class="edit-profile-button" id="edit-profile-button" data-profile-edit="{{ $editing ? 'save' : 'edit' }}" data-url="{{ route('users.edit',$user) }}">
                    <i class="{{ $editing ? 'fa-solid fa-check' : 'fa-regular fa-pen-to-square' }}" aria-hidden="true"></i>
                    <span>{{ $editing ? 'SALVAR' : 'EDITAR' }}</span>
                </button>
            </section>
        </main>
    </div>

    
    

<form id="profile-form" method="POST" action="{{ route('users.update',$user) }}">@csrf @method('PUT')</form><form id="profile-photo-form" method="POST" enctype="multipart/form-data" action="{{ route('users.update',$user) }}">@csrf @method('PUT')<input type="hidden" name="name" value="{{ $user->name }}"></form>
@if(!$is_own_profile && auth()->user()->tipo !== 1)<style>#edit-profile-button{display:none}</style>@endif
@endsection
@push('scripts')<script src="https://cdnjs.cloudflare.com/ajax/libs/heic2any/0.0.4/heic2any.min.js" defer></script>@endpush
