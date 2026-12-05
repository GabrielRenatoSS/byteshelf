@extends('layouts.auth')
@section('title','Cadastro ByteShelf')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/login.css') }}">
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;600;700&display=swap" rel="stylesheet">
@endpush
@section('content')



<header>
<img src="{{ asset('assets/logo_retangular_azul.jpeg') }}" class="logo-top">
</header>


<div class="main">


<div class="logo-area">
<img src="{{ asset('assets/logo_quadrado_azul.jpeg') }}" class="logo-big">
</div>


<div class="login-box">
    <h2>Cadastre um novo usuário</h2>
   
    @if(auth()->check() && auth()->user()->tipo === 1)<form id="form-cadastro" method="POST" action="{{ route('users.store') }}">@csrf
        <label>E-mail institucional</label>
        <div class="input">
            <i class="fa-regular fa-envelope"></i>
            <input
            type="email"
            id="cad-email" name="email" value="{{ old('email') }}"
            placeholder="seuemail@aluno.iffar.edu.br" required>
        </div>


        <label>Senha</label>
        <div class="input">
            <i class="fa-solid fa-lock"></i>
            <input
            type="password" id="cad-senha" name="password" minlength="8"
            placeholder="••••••••" required>
            <i class="fa-solid fa-eye-slash eye" onclick="toggleSenha('cad-senha', this)"></i>
        </div>


        <label>Nome Completo</label>
        <div class="input">
            <input
            type="text"
            id="cad-nome" name="name" value="{{ old('name') }}"
            placeholder="Nome do usuário" required>
        </div>


        <label>CPF</label>
        <div class="input">
            <input
            type="text"
            id="cad-cpf" name="cpf" value="{{ old('cpf') }}"
            placeholder="000.000.000-00" required>
        </div>


        <label>Matrícula</label>
        <div class="input">
            <input
            type="text"
            id="cad-matricula" name="matricula" value="{{ old('matricula') }}" required>
        </div>


        <button type="submit">Cadastrar</button>
    </form>@else<p>O cadastro é realizado com seu e-mail institucional do Google.</p><a class="google-option" href="{{ route('google.redirect') }}">Cadastrar com Google</a><p class="original-links"><a href="{{ route('login') }}">Voltar para o login</a></p>@endif
</div>


</div>






@endsection
