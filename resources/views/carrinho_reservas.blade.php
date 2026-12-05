@extends('layouts.app')
@section('title', 'ByteShelf - Carrinho de reservas')
@section('body-class', '')
@section('nav-class','reservation-top-nav')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/global.css') }}">
<link rel="stylesheet" href="{{ asset('css/reservas.css') }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
@endpush
@section('content')

    <x-navbar />

    <main class="reservation-cart">
        <h1>Meu carrinho de Reservas</h1>

        <section class="reservation-grid" id="reservation-grid" aria-label="Componentes selecionados para reserva">@include('cart.items')</section>

        <button type="submit" form="checkout-form" class="reserve-button" id="reserve-button" @disabled($componentes->isEmpty())>Reservar</button>
        <p class="reserve-feedback" id="reserve-feedback" role="status" aria-live="polite"></p>
    </main>

    <div class="reservation-removal-modal" id="reservation-removal-modal" aria-hidden="true">
        <div class="reservation-removal-panel" role="dialog" aria-modal="true" aria-labelledby="reservation-removal-title">
            <h2 id="reservation-removal-title">Remover item?</h2>
            <p id="reservation-removal-text">Deseja remover este componente do carrinho?</p>
            <div class="reservation-removal-actions">
                <button type="button" class="reservation-removal-cancel" id="cancel-reservation-removal">Cancelar</button>
                <button type="button" class="reservation-removal-confirm" id="confirm-reservation-removal">Remover</button>
            </div>
        </div>
    </div>

    

<form id="checkout-form" method="POST" action="{{ route('pedidos.finalizar') }}" data-confirm="Reservar os componentes selecionados?">@csrf</form>@endsection
