@extends('layouts.auth')
@section('title','Recuperar senha')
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

<h2>Recupere sua senha</h2>

<form method="POST" action="{{ route('password.send') }}">@csrf<label>E-mail institucional</label>

<div class="input">

<i class="fa-regular fa-envelope"></i>

<input type="email"
placeholder="seuemail@aluno.iffar.edu.br"
id="email" name="email" required value="{{ old('email') }}">

</div>

<button type="submit">Confirmar</button></form>

</div>

</div>




@endsection
