@extends('layouts.app')
@section('title', 'ByteShelf - Catálogo')
@section('body-class', 'common-user-catalog')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/global.css') }}">
<link rel="stylesheet" href="{{ asset('css/catalogo.css') }}">
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
@endpush
@section('content')

    <x-navbar />

    <div class="container catalog-page-container">
        @include('catalog.categories')

        <main class="content">
            <div class="content-header">
                <div>
                    <h1 class="tituloPrincipal">CATÁLOGO</h1>
                    <h2 class="subTitulo">DE COMPONENTES</h2>
                </div>
                <x-edge-menu-shortcut id="catalog-menu-drawer" label="Categorias" icon="fa-sliders" :pronto-no-inicio="true" />
            </div>

            <div class="barra-pesquisa">
                <form class="pesquisa" method="GET" action="{{ route('catalogo') }}"><input type="search" id="campoPesquisa" name="pesquisa" value="{{ request('pesquisa') }}" placeholder="Procure aqui seu componente..." aria-label="Pesquisar componente"><input type="hidden" name="categoria" value="{{ request('categoria') }}"><button class="search-icon" type="submit" aria-label="Pesquisar"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></button></form>
            </div>

            <div class="catalogo-grid" id="catalogo">@include('catalog.cards')</div><div class="pagination">{{ $componentes->links('catalog.pagination') }}</div>
        </main>
    </div>

    <div class="modal" id="modalProduto" aria-hidden="true">
        <div class="modal-content" role="dialog" aria-modal="true" aria-labelledby="modalNome">
            <button class="fechar" type="button" data-close-product aria-label="Fechar detalhes do componente">
                <i class="fa-solid fa-circle-xmark" aria-hidden="true"></i>
            </button>
            <div class="modal-esquerda">
                <img id="modalImagem" src="" alt="Imagem do componente">
            </div>
            <div class="modal-direita">
                <h2 id="modalNome">Nome do componente</h2>
                <p id="modalEstoque" class="estoque"></p>
                <form class="action-form" id="formAdicionarCarrinho" method="POST" action="">@csrf<button class="btnCarrinho" id="add-modal-product" type="submit">ADICIONAR AO CARRINHO</button></form>
                <div class="descricao-cadastro aberta">
                    <h3>DESCRIÇÃO</h3>
                    <p id="modalDescricao">Nenhuma descrição informada.</p>
                </div>
            </div>
        </div>
    </div>

    

@endsection
