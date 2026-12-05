@extends('layouts.app')
@section('title', 'ByteShelf - Pedido')
@section('body-class', 'common-order-detail-body')
@push('styles')
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="{{ asset('css/global.css') }}">
<link rel="stylesheet" href="{{ asset('css/meus_pedidos.css') }}">
@endpush
@section('content')

    <x-navbar />
    @php $veioDosPrazos = request()->query('origem') === 'prazos'; @endphp

    <main class="common-order-detail-page">
        <a class="common-order-back-button" href="{{ $veioDosPrazos ? route('prazos.index', request()->only('ano', 'mes', 'ordem')) : route('pedidos.index') }}"
           aria-label="{{ $veioDosPrazos ? 'Voltar para prazos' : 'Voltar para meus pedidos' }}"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i></a>
        <section id="common-order-detail" class="common-order-detail-card" aria-live="polite">@include('orders.common-detail')</section>
    </main>

    <div class="common-order-modal" id="common-confirm-modal" aria-hidden="true">
        <section class="common-order-modal-card common-confirm-modal-card" role="dialog" aria-modal="true" aria-labelledby="common-confirm-title">
            <h2 id="common-confirm-title">Deseja confirmar esta ação?</h2>
            <p id="common-confirm-description" class="common-confirm-description"></p>
            <div class="common-modal-actions">
                <button type="button" id="common-confirm-action" class="common-action-button common-action-button--blue">CONFIRMAR</button>
                <button type="button" class="common-action-button common-action-button--neutral" data-close-common-modal>VOLTAR</button>
            </div>
        </section>
    </div>

    <div class="common-order-modal" id="common-suggestion-modal" aria-hidden="true">
        <section class="common-order-modal-card common-suggestion-modal-card" role="dialog" aria-modal="true" aria-labelledby="common-suggestion-title">
            <button type="button" class="common-modal-close" data-close-common-modal aria-label="Fechar"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
            <h2 id="common-suggestion-title">Sugestão do administrador</h2>
            <p id="common-suggestion-text" class="common-suggestion-text">{{ $pedido->justificativa }}</p>
            @include('orders.suggestion-quantities')
            <div class="common-modal-actions">
                <form class="action-form" method="POST" action="{{ route('pedidos.aceitarSugestao',$pedido) }}">@csrf<button id="accept-suggestion" class="common-action-button common-action-button--blue">ACEITAR SUGESTÃO</button></form>
                <form class="action-form" method="POST" action="{{ route('pedidos.recusarSugestao',$pedido) }}">@csrf<button id="reject-suggestion" class="common-action-button common-action-button--neutral">RECUSAR</button></form>
            </div>
        </section>
    </div>

    

@endsection
