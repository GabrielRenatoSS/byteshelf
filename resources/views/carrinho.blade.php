@extends('layouts.app')
@section('title', 'ByteShelf - Carrinho de empréstimos')
@section('body-class', '')
@section('nav-class','cart-top-nav')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/global.css') }}">
<link rel="stylesheet" href="{{ asset('css/carrinho.css') }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
@endpush
@section('content')

    <x-navbar />

    <main class="loan-cart">
        <h1>Meu carrinho de Empréstimos</h1>

        <div class="cart-layout">
            <section class="cart-items" id="cart-items" aria-label="Componentes selecionados">@include('cart.items')</section>

            <aside class="order-summary" aria-labelledby="summary-title">
                <h2 id="summary-title">Resumo do Pedido</h2>

                <p class="component-total">Quantidade de componentes: <strong id="component-total">{{ $componentes->sum(fn ($item) => $carrinho[$item->id]['quantidade']) }}</strong></p>

                <div class="period-section">
                    <p>Deseja ficar com os componentes entre os dias:</p>
                    <button type="button" class="date-range" id="date-range" aria-haspopup="dialog" aria-expanded="false" aria-controls="date-picker">
                        <i class="fa-regular fa-calendar-days" aria-hidden="true"></i>
                        <span id="date-range-text">14/12/2025&nbsp;&nbsp;-&nbsp;&nbsp;17/12/2025</span>
                        <strong id="day-count">4 dias</strong>
                    </button>
                    <div class="date-picker" id="date-picker" role="dialog" aria-label="Escolher período do empréstimo" hidden>
                        <label for="start-date">Data de retirada
                            <input type="date" id="start-date" name="dt_retirada" form="checkout-form" value="{{ old('dt_retirada',now()->toDateString()) }}" min="{{ now()->toDateString() }}" required>
                        </label>
                        <label for="end-date">Data de devolução
                            <input type="date" id="end-date" name="dt_solic_entrega" form="checkout-form" value="{{ old('dt_solic_entrega',now()->addDays(3)->toDateString()) }}" min="{{ now()->toDateString() }}" required>
                        </label>
                    </div>
                </div>

                <label for="loan-reason">Motivo do empréstimo:</label>
                <div class="reason-field">
                    <textarea id="loan-reason" name="motivo" form="checkout-form" required maxlength="300" placeholder="Insira aqui o motivo do empréstimo...">{{ old('motivo') }}</textarea>
                    <span id="character-count">0/300</span>
                </div>

                <button type="submit" form="checkout-form" class="request-button" id="request-button" @disabled($componentes->isEmpty())>Solicitar empréstimo</button>
            </aside>
        </div>
    </main>

    <div class="loan-modal" id="loan-modal" aria-hidden="true">
        <div class="modal-panel" role="dialog" aria-modal="true" aria-labelledby="modal-title">
            <h2 id="modal-title">Você tem certeza que deseja<br>solicitar o empréstimo?</h2>
            <div class="modal-actions">
                <button type="button" class="modal-action" id="confirm-request">
                    <i class="fa-regular fa-circle-check" aria-hidden="true"></i>
                    <span>SOLICITAR</span>
                </button>
                <button type="button" class="modal-action" id="cancel-request">
                    <i class="fa-solid fa-arrow-left-long" aria-hidden="true"></i>
                    <span>VOLTAR</span>
                </button>
            </div>
        </div>
    </div>

    <div class="item-removal-modal" id="item-removal-modal" aria-hidden="true">
        <div class="item-removal-panel" role="dialog" aria-modal="true" aria-labelledby="item-removal-title">
            <h2 id="item-removal-title">Remover item?</h2>
            <p id="item-removal-text">Deseja remover este componente do carrinho?</p>
            <div class="item-removal-actions">
                <button type="button" class="item-removal-cancel" id="cancel-item-removal">Cancelar</button>
                <button type="button" class="item-removal-confirm" id="confirm-item-removal">Remover</button>
            </div>
        </div>
    </div>

    

<form id="checkout-form" method="POST" action="{{ route('pedidos.finalizar') }}" data-confirm="Confirmar a solicitação?" data-confirm-modal="loan-modal">@csrf</form>
@endsection
