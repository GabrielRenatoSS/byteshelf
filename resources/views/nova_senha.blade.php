@extends('layouts.auth')
@section('title','Nova senha')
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

<h2>Crie uma nova senha</h2>

<form method="POST" action="{{ route('nova.senha.update') }}">@csrf<label>Nova senha</label>

<div class="input">

<i class="fa-solid fa-lock"></i>

<input type="password" id="novaSenha" name="password" required minlength="8" placeholder="••••••••">

<i class="fa-solid fa-eye-slash eye" onclick="toggleSenha('novaSenha', this)"></i>

</div>


<label>Confirmar nova senha</label>

<div class="input">

<i class="fa-solid fa-lock"></i>

<input type="password" id="confirmarSenha" name="password_confirmation" required minlength="8" placeholder="••••••••">

<i class="fa-solid fa-eye-slash eye" onclick="toggleSenha('confirmarSenha', this)"></i>

</div>


<button type="submit">Confirmar</button></form>

</div>

</div>




@endsection
