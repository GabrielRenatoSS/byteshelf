@extends('layouts.auth')
@section('title','Login ByteShelf')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/login.css') }}">
<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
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

<h2>Faça login na sua conta</h2>


<form method="POST" action="{{ route('login.post') }}">@csrf<label>E-mail institucional</label>

<div class="input">
<i class="fa-regular fa-envelope"></i>

<input 
type="email"
name="email" value="{{ old('email') }}"
placeholder="seuemail@aluno.iffar.edu.br"
required>

</div>


<div class="senha-line">
<label>Senha</label>
<a href="{{ route('password.request') }}">Esqueceu sua senha?</a>
</div>

<div class="input">
<i class="fa-solid fa-lock"></i>

<input 
type="password"
name="password"
id="senha"
placeholder="••••••••"
required>

<i class="fa-solid fa-eye-slash eye" onclick="toggleSenha('senha', this)"></i>

</div>

<button type="submit">Entrar</button>

</form><a class="google-option" href="{{ route('google.redirect') }}"><i class="fa-brands fa-google"></i> Entrar com o Google institucional</a><p class="original-links"><a href="{{ route('cadastro') }}">Não possui cadastro? Cadastre-se</a></p>

</div>

</div>




@endsection
