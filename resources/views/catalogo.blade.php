@extends('layouts.app')
@section('title', 'ByteShelf - Catálogo')
@section('body-class', '')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/global.css') }}">
<link rel="stylesheet" href="{{ asset('css/catalogo.css') }}">
<link
        href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">
<link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
@endpush
@section('content')



<!-- ================= HEADER ================= -->

<x-navbar />



<!-- ================= CONTAINER ================= -->

<div class="container catalog-page-container">


    <!-- ================= SIDEBAR ================= -->

    @include('catalog.categories')



    <!-- ================= CONTEÚDO ================= -->

    <main class="content">


        <div class="content-header">

            <div>

                <h1 class="tituloPrincipal">
                    CATÁLOGO
                </h1>

                <h2 class="subTitulo">
                    DE COMPONENTES
                </h2>

            </div>
                <x-edge-menu-shortcut id="catalog-menu-drawer" label="Categorias" icon="fa-sliders" :pronto-no-inicio="true" />

        </div>



        <!-- ================= PESQUISA ================= -->

                <div class="barra-pesquisa">

            <form class="pesquisa" method="GET" action="{{ route('catalogo') }}"><input type="search" id="campoPesquisa" name="pesquisa" value="{{ request('pesquisa') }}" placeholder="Procure aqui seu componente..." aria-label="Pesquisar componente"><input type="hidden" name="categoria" value="{{ request('categoria') }}"><button class="search-icon" type="submit" aria-label="Pesquisar"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></button></form>

            <div class="filtro-wrap" id="filtroWrap">
                <button
                    type="button"
                    class="filtro-btn {{ request()->boolean('estragados') ? 'ativo' : '' }}"
                    id="filtroDanificados"
                    aria-haspopup="true"
                    aria-expanded="false"
                    aria-controls="filtroMenu"
                    title="Filtrar componentes">

                    <i class="fa-solid fa-filter" aria-hidden="true"></i>

                </button>
                <div class="filtro-popover" id="filtroMenu" role="menu">
                    <p class="filtro-popover-title">Filtrar por:</p>
                    <button
                        type="button"
                        class="filtro-popover-option {{ request()->boolean('estragados') ? 'is-active' : '' }}"
                        onclick="filtrarDanificados(true)"
                        aria-pressed="{{ request()->boolean('estragados') ? 'true' : 'false' }}">
                        Componentes estragados
                    </button>
                </div>
            </div>

            <button
                class="add-btn"
                onclick="abrirCadastro()">

                +

            </button>

        </div>

        @if(request()->boolean('estragados'))
        <div class="active-filter-bar">
            <button type="button" class="active-filter-chip" onclick="filtrarDanificados(false)" title="Voltar para todos os componentes">
                <span>Componentes estragados</span>
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>
        @endif


        <!-- ================= PRODUTOS ================= -->

        <div class="catalogo-grid" id="catalogo">@include('catalog.cards')</div><div class="pagination">{{ $componentes->links() }}</div>


    </main>

</div>


<!-- ================================================= -->
<!-- EDITOR DE CATEGORIAS -->
<!-- ================================================= -->

<div class="category-modal" id="category-modal" aria-hidden="true">
    <section class="category-modal-card" role="dialog" aria-modal="true" aria-labelledby="category-modal-title">
        <div class="category-modal-header">
            <h2 id="category-modal-title">Editar categorias</h2>
            <button type="button" class="close-category-modal" onclick="fecharEditorCategorias()" aria-label="Fechar">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>

        <form class="add-category-form" method="POST" action="{{ route('categoria.store') }}">
            @csrf<label for="new-category">Nova categoria</label>
            <div>
                <input type="text" id="new-category" name="name" required maxlength="35" placeholder="Digite o nome da categoria" autocomplete="off">
                <button type="submit">Adicionar</button>
            </div>
        </form>

        <ul class="category-manager-list" id="category-manager-list">@foreach($categorias as $categoria)<li><span>{{ $categoria->name }}</span>@if($categoria->name !== 'Outros')<form class="category-delete-form" method="POST" action="{{ route('categoria.destroy',$categoria) }}" data-confirm="Remover esta categoria? Os componentes serão movidos para Outros." data-confirm-modal="category-confirm-modal">@csrf @method('DELETE')<input type="hidden" name="remanejar" value="1"><button type="submit" class="remove-category-button" aria-label="Remover {{ $categoria->name }}"><i class="fa-solid fa-trash-can"></i></button></form>@else<span class="fixed-category-label"><i class="fa-solid fa-lock"></i> Padrão</span>@endif</li>@endforeach</ul>
    </section>
</div>

<div class="category-confirm-modal" id="category-confirm-modal" aria-hidden="true">
    <section class="category-confirm-card" role="dialog" aria-modal="true" aria-labelledby="category-confirm-title">
        <h2 id="category-confirm-title">Remover categoria?</h2>
        <p id="category-confirm-text">Os componentes desta categoria serão movidos para outra categoria disponível.</p>
        <div class="category-confirm-actions">
            <button type="button" class="category-confirm-cancel" onclick="cancelarRemocaoCategoria()">Cancelar</button>
            <button type="button" class="category-confirm-remove" onclick="confirmarRemocaoCategoria()">Remover</button>
        </div>
    </section>
</div>



<!-- ================================================= -->
<!-- MODAL DE VISUALIZAÇÃO DO PRODUTO -->
<!-- ================================================= -->

<div
    class="modal"
    id="modalProduto">


    <div class="modal-content">


        <!-- FECHAR -->

        <span
            class="fechar"
            onclick="fecharProduto()">

            <i class="fa-solid fa-circle-xmark"></i>

        </span>



        <!-- IMAGEM -->

        <div class="modal-esquerda">

            <img
                id="modalImagem"
                src=""
                alt="Imagem do componente">

        </div>



        <!-- INFORMAÇÕES -->

        <div class="modal-direita">


            <h2 id="modalNome">
                Nome do componente
            </h2>


            <p
                id="modalEstoque"
                class="estoque">
            </p>



            <form class="action-form" id="formAdicionarCarrinho" method="POST" action="">@csrf<button class="btnCarrinho" id="add-modal-product" type="submit">ADICIONAR AO CARRINHO</button></form>


            <div class="descricao-cadastro">

                <h3 onclick="alternarDescricao()">
                    DESCRIÇÃO
                    <i id="iconeDescricao" class="fa-solid fa-plus"></i>
                </h3>

                <p id="modalDescricao">
                    Nenhuma descrição informada.
                </p>

            </div>

            </div>


        </div>


    </div>

</div>



<!-- ================================================= -->
<!-- MODAL DE CADASTRO -->
<!-- ================================================= -->

<div
    class="modal"
    id="modalCadastro">


    <div class="modal-cadastro">


        <!-- TÍTULO -->

        <div class="titulo-modal">


            <h2 id="nomeComponente" contenteditable="true" class="editable-name" role="textbox" aria-label="Nome do componente">
                Nome do Componente
            </h2>


            <i
                class="fa-solid fa-pen"
                onclick="editarNome()">
            </i>


        </div>



        <!-- CATEGORIA -->

        <div class="campo-categoria">


            <label for="categoria">
                Categoria:
            </label>


            <select id="categoria" name="categoria_id" form="component-create-form" required><option value="">Selecione</option>@foreach($categorias as $categoria)<option value="{{ $categoria->id }}">{{ $categoria->name }}</option>@endforeach</select>


        </div>



        <!-- QUANTIDADE + DANIFICADO -->

        <div class="linha-informacoes">


            <!-- QUANTIDADE -->

            <div class="campo-quantidade">


                <span>
                    Quantidade em estoque:
                </span>


                <button
                    type="button"
                    onclick="diminuirQuantidade()">

                    −

                </button>


                <input
                    type="text"
                    id="quantidade"
                    value="0"
                    readonly>


                <button
                    type="button"
                    onclick="aumentarQuantidade()">

                    +

                </button>


            </div>



            <!-- DANIFICADO -->

            <div class="campo-danificado">


                <span>
                    O componente está danificado?
                </span>


                <input
                    type="checkbox"
                    id="danificado">


            </div>


        </div>



        <!-- IMAGEM + DESCRIÇÃO -->

        <div class="conteudo-modal">


            <!-- UPLOAD -->

            <div class="upload">

                <label for="imagem">

                    Faça upload de arquivos aqui

                    <i class="fa-solid fa-cloud-arrow-up"></i>

                </label>

                <input
                    type="file"
                    id="imagem" name="fotos[]" form="component-create-form"
                    multiple
                    accept="image/*">

                <small id="contadorImagem">
                    0/4
                </small>

            </div>



            <!-- DESCRIÇÃO -->

            <div class="descricao-cadastro">


                <textarea
                    id="descricao" name="descricao" form="component-create-form"
                    maxlength="1000"
                    placeholder="Insira aqui a descrição do novo componente...">
                </textarea>


                <small>

                    <span id="contadorTexto">
                        0
                    </span>/1000

                </small>


            </div>


        </div>



        <!-- CONCLUIR -->

        <button
            class="btnSalvar"
            type="submit" form="component-create-form">

            Concluir

        </button>


    </div>

</div>


<!-- ================================================= -->
<!-- MODAL DE EDIÇÃO -->
<!-- ================================================= -->

<div class="modal" id="modalEdicao">

    <div class="modal-cadastro">

        <div class="titulo-modal">

            <h2 id="nomeEdicao" contenteditable="true" class="editable-name" role="textbox" aria-label="Nome do componente">
                Nome do Componente
            </h2>

            <i
                class="fa-solid fa-pen"
                onclick="editarNomeEdicao()">
            </i>

        </div>


        <!-- CATEGORIA E QUANTIDADE -->

        <div class="linha-informacoes">

            <div class="campo-categoria">

                <label for="categoriaEdicao">
                    Categoria:
                </label>

                <select id="categoriaEdicao" name="categoria_id" form="component-edit-form" required><option value="">Selecione</option>@foreach($categorias as $categoria)<option value="{{ $categoria->id }}">{{ $categoria->name }}</option>@endforeach</select>

            </div>


            <div class="campo-quantidade">

                <span>
                    Quantidade em estoque:
                </span>

                <button onclick="diminuirQuantidadeEdicao()">
                    −
                </button>

                <input
                    type="text"
                    id="quantidadeEdicao"
                    value="0"
                    readonly>

                <button onclick="aumentarQuantidadeEdicao()">
                    +
                </button>

            </div>

        </div>


        <!-- DANIFICADO -->

        <div class="campo-danificado">

            <span>
                O componente está danificado?
            </span>

            <input
                type="checkbox"
                id="danificadoEdicao">

        </div>
        <!-- IMAGENS ATUAIS DO COMPONENTE -->
<div class="imagens-atuais-wrapper">
    <strong>Imagens atuais</strong>

    <div
        id="imagensAtuaisEdicao"
        class="imagens-atuais-edicao">
    </div>

    <div id="removerFotosEdicao"></div>

    <small>
        Clique no X para marcar uma imagem para remoção.
        A alteração será confirmada ao salvar.
    </small>
</div>


        <!-- IMAGENS E DESCRIÇÃO -->

        <div class="conteudo-modal">

            <div class="upload">

                <label for="imagemEdicao">

                    Trocar imagens

                    <i class="fa-solid fa-cloud-arrow-up"></i>

                </label>

                <input
                    type="file"
                    id="imagemEdicao" name="fotos[]" form="component-edit-form"
                    multiple
                    accept="image/*">

                <small id="contadorImagemEdicao">
                    0/4
                </small>

            </div>


            <div class="descricao-cadastro">

                <textarea
                    id="descricaoEdicao" name="descricao" form="component-edit-form"
                    maxlength="1000"
                    placeholder="Insira aqui a descrição do componente...">
                </textarea>

                <small>

                    <span id="contadorTextoEdicao">
                        0
                    </span>/1000

                </small>

            </div>

        </div>


        <!-- BOTÃO -->

        <button
            class="btnSalvar"
            type="submit" form="component-edit-form">

            Salvar alterações

        </button>

    </div>

</div>





<form id="component-create-form" class="component-submit" method="POST" enctype="multipart/form-data" action="{{ route('componente.store') }}" data-edit="false">@csrf <input type="hidden" name="name"><input type="hidden" name="qt_total"><input type="hidden" name="qt_disponivel"><input type="hidden" name="qt_estragada"></form>
<form id="component-edit-form" class="component-submit" method="POST" enctype="multipart/form-data" action="{{ route('componente.store') }}" data-edit="true">@csrf @method('PUT')<input type="hidden" name="name"><input type="hidden" name="qt_total"><input type="hidden" name="qt_disponivel"><input type="hidden" name="qt_estragada"></form>
@endsection
