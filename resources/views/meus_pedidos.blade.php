@extends('layouts.app')
@section('title', 'ByteShelf - Meus pedidos')
@section('body-class', '')
@push('styles')
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="{{ asset('css/global.css') }}">
<link rel="stylesheet" href="{{ asset('css/perfil.css') }}">
<link rel="stylesheet" href="{{ asset('css/meus_pedidos.css') }}">
@endpush
@section('content')

    <x-navbar />

    <div class="container common-orders-page-container">
        <x-sidebar />

        <main class="content common-orders-content">
            <div class="common-orders-header">
                <h1>Pedidos</h1>
                <div class="common-orders-tools" aria-label="Ferramentas dos pedidos">
                    <div class="common-orders-tool-wrap">
                        <button type="button" class="common-orders-icon-button" id="common-filter-button" title="Filtrar pedidos" aria-label="Filtrar pedidos" aria-expanded="false">
                            <i class="fa-solid fa-filter" aria-hidden="true"></i>
                        </button>
                        <div class="common-orders-popover" id="common-filter-menu" hidden>
                            <p>Filtrar por:</p>
                            <button type="button" data-common-filter="all" class="is-active">Todos os pedidos</button>
                            <button type="button" data-common-filter="active">Pedidos ativos</button>
                            <button type="button" data-common-filter="returned">Pedidos devolvidos</button>
                            <button type="button" data-common-filter="denied">Pedidos negados</button>
                        </div>
                    </div>
                    <div class="common-orders-tool-wrap">
                        <button type="button" class="common-orders-icon-button" id="common-sort-button" title="Ordenar pedidos" aria-label="Ordenar pedidos" aria-expanded="false">
                            <i class="fa-solid fa-sliders" aria-hidden="true"></i>
                        </button>
                        <div class="common-orders-popover" id="common-sort-menu" hidden>
                            <p>Ordenar por:</p>
                            <button type="button" data-common-sort="recent" class="is-active">Mais recente</button>
                            <button type="button" data-common-sort="oldest">Menos recente</button>
                        </div>
                    </div>
                </div>
            </div>

            <section id="common-orders-list" class="common-orders-list" aria-live="polite">@include('orders.common-list')</section>
        </main>
    </div>

    <div class="common-order-modal" id="common-status-modal" aria-hidden="true">
        <section class="common-order-modal-card common-status-modal-card" role="dialog" aria-modal="true" aria-labelledby="common-status-title">
            <button type="button" class="common-modal-close" data-close-common-modal aria-label="Fechar"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
            <h2 id="common-status-title">Status do pedido</h2>
            <div id="common-status-steps" class="common-status-steps"></div>
            <p id="common-status-message" class="common-status-message" hidden></p>
        </section>
    </div>

    

@endsection
