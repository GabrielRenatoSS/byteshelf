@extends('layouts.auth')
@section('title','Código de verificação')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/login.css') }}">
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

<form method="POST" id="formCodigo" action="{{ route('codigo.verify') }}">@csrf<input type="hidden" name="codigo" id="codigoCompleto"><label>Código de Verificação</label>

<div class="codigo">

<input type="text" maxlength="1" class="code" inputmode="numeric" pattern="[0-9]" required>
<input type="text" maxlength="1" class="code" inputmode="numeric" pattern="[0-9]" required>
<input type="text" maxlength="1" class="code" inputmode="numeric" pattern="[0-9]" required>
<input type="text" maxlength="1" class="code" inputmode="numeric" pattern="[0-9]" required>
<input type="text" maxlength="1" class="code" inputmode="numeric" pattern="[0-9]" required>
<input type="text" maxlength="1" class="code" inputmode="numeric" pattern="[0-9]" required>

</div>

<button type="submit">Confirmar</button></form>

</div>

</div>




@endsection
