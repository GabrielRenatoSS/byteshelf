@push('styles')
<script>
    if (typeof window.HTMLDialogElement?.prototype.showModal === 'function') {
        document.documentElement.classList.add('catalog-drawer-enabled');
    }
</script>
@endpush

<aside class="sidebar" id="catalog-categories"><div class="sidebar-category-title"><h2>CATEGORIAS</h2>@if(auth()->user()->tipo === 1)<button type="button" class="edit-categories-button" onclick="abrirEditorCategorias()" aria-label="Editar categorias" title="Editar categorias"><i class="fa-regular fa-pen-to-square" aria-hidden="true"></i></button>@endif</div><div class="catalog-category-search">
    <label class="sr-only" for="catalog-category-query">Pesquisar categoria</label>
    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
    <input id="catalog-category-query" type="search" placeholder="Buscar categoria" autocomplete="off" aria-controls="listaCategorias">
</div>
<p class="catalog-category-empty" data-category-empty role="status" hidden>Nenhuma categoria encontrada.</p>
<ul id="listaCategorias" tabindex="0" aria-label="Categorias do catálogo"><li @class(['ativo' => !request('categoria')])><a href="{{ route('catalogo', ['pesquisa'=>request('pesquisa')]) }}">Todos</a></li>@foreach($categorias as $categoria)<li data-category-name="{{ $categoria->name }}" @class(['ativo'=>request('categoria') == $categoria->id])><a href="{{ route('catalogo',['categoria'=>$categoria->id,'pesquisa'=>request('pesquisa')]) }}">{{ $categoria->name }}</a></li>@endforeach</ul></aside>

<x-edge-menu id="catalog-menu-drawer" target="catalog-categories" title="Categorias" :shortcut="false" />
