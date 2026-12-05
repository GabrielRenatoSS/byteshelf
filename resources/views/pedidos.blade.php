@extends('layouts.app')
@section('title', 'ByteShelf - Pedidos')
@section('body-class', '')
@push('styles')
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="{{ asset('css/global.css') }}">
<link rel="stylesheet" href="{{ asset('css/perfil.css') }}">
<link rel="stylesheet" href="{{ asset('css/pedidos.css') }}">
@endpush
@section('content')

    <x-navbar />

    <div class="container orders-page-container">
        <x-sidebar />

        <main class="content orders-content">
            <div class="orders-header">
                <h1>Pedidos</h1>
                <div class="orders-tools">
                    <div class="orders-tool-wrap">
                        <button type="button" class="orders-icon-button" id="status-filter-button" title="Filtrar por status" aria-label="Filtrar por status" aria-expanded="false">
                            <i class="fa-solid fa-filter" aria-hidden="true"></i>
                        </button>
                        <div class="orders-popover" id="status-filter-menu" hidden>
                            <button type="button" data-status-filter="Todos" class="is-active">Todos</button>
                            <button type="button" data-status-filter="Em Análise">Em Análise</button>
                            <button type="button" data-status-filter="Negado">Negado</button>
                            <button type="button" data-status-filter="Cancelado">Cancelado</button>
                            <button type="button" data-status-filter="Em Separação">Em separação</button>
                            <button type="button" data-status-filter="Pronto para Retirada">Pronto para retirada</button>
                            <button type="button" data-status-filter="Retirado">Retirado</button>
                            <button type="button" data-status-filter="Devolvido">Devolvido</button>
                            <button type="button" data-status-filter="Sugestão em aberto">Sugestão em aberto</button>
                        </div>
                    </div>
                    <div class="orders-tool-wrap">
                        <button type="button" class="orders-icon-button" id="sort-orders-button" title="Ordenar pedidos" aria-label="Ordenar pedidos" aria-expanded="false">
                            <i class="fa-solid fa-sliders" aria-hidden="true"></i>
                        </button>
                        <div class="orders-popover orders-popover--sort" id="sort-orders-menu" hidden>
                            <button type="button" data-order-sort="recent" class="is-active">Mais recentes</button>
                            <button type="button" data-order-sort="oldest">Mais antigos</button>
                            <button type="button" data-order-sort="name">Nome do usuário</button>
                        </div>
                    </div>
                </div>
            </div>

            <section id="orders-list" class="orders-list" aria-live="polite">@include('orders.admin-list')</section>
        </main>
    </div>

    

@endsection
