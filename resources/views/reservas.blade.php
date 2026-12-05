@extends('layouts.app')
@section('title', 'ByteShelf - Minhas reservas')
@section('body-class', '')
@push('styles')
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="{{ asset('css/global.css') }}">
<link rel="stylesheet" href="{{ asset('css/perfil.css') }}">
<link rel="stylesheet" href="{{ asset('css/pedidos.css') }}">
<link rel="stylesheet" href="{{ asset('css/minhas_reservas.css') }}">
@endpush
@section('content')

    <x-navbar />

    <div class="container reservations-page-container">
        <x-sidebar />

        <main class="content reservations-content">
            <div class="reservations-header">
                <h1>Minhas reservas</h1>
                <div class="orders-tool-wrap">
                    <button type="button" class="orders-icon-button" id="sort-reservations-button" title="Ordenar reservas" aria-label="Ordenar reservas" aria-expanded="false">
                        <i class="fa-solid fa-sliders" aria-hidden="true"></i>
                    </button>
                    <div class="orders-popover orders-popover--sort" id="sort-reservations-menu" hidden>
                        <button type="button" data-reservation-sort="recent" class="is-active">Mais recentes</button>
                        <button type="button" data-reservation-sort="oldest">Mais antigas</button>
                    </div>
                </div>
            </div>
            <section id="reservations-list" class="reservations-list" aria-live="polite">@include('orders.reservations')</section>
        </main>
    </div>

    <div class="order-modal" id="reservation-return-modal" aria-hidden="true">
        <section class="order-modal-card order-modal-card--confirm" role="dialog" aria-modal="true" aria-labelledby="reservation-return-title">
            <h2 id="reservation-return-title">Você tem certeza que deseja devolver esta reserva?</h2>
            <div class="order-modal-actions">
                <button type="button" id="confirm-reservation-return" class="order-action-button order-action-button--blue"><i class="fa-solid fa-reply" aria-hidden="true"></i> DEVOLVER</button>
                <button type="button" class="order-action-button order-action-button--blue" data-close-reservation-modal><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> VOLTAR</button>
            </div>
        </section>
    </div>

    

@endsection
