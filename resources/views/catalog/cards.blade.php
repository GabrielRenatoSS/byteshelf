
@forelse($componentes as $componente)

@php
$fotosCampos = array_values(array_filter([
    $componente->foto1 ? [
        'campo' => 'foto1',
        'url' => asset(\Illuminate\Support\Facades\Storage::url($componente->foto1))
    ] : null,

    $componente->foto2 ? [
        'campo' => 'foto2',
        'url' => asset(\Illuminate\Support\Facades\Storage::url($componente->foto2))
    ] : null,

    $componente->foto3 ? [
        'campo' => 'foto3',
        'url' => asset(\Illuminate\Support\Facades\Storage::url($componente->foto3))
    ] : null,

    $componente->foto4 ? [
        'campo' => 'foto4',
        'url' => asset(\Illuminate\Support\Facades\Storage::url($componente->foto4))
    ] : null,
]));

$produto = [
    'id' => $componente->id,
    'nome' => $componente->name,
    'descricao' => $componente->descricao,
    'categoria' => $componente->categoria_id,
    'estoque' => $componente->qt_disponivel,
    'total' => $componente->qt_total,
    'estragada' => $componente->qt_estragada,
    'imagens' => array_column($fotosCampos, 'url'),
    'fotos_campos' => $fotosCampos,
];
@endphp

<article class="card"
    tabindex="0"
    data-product="{{ json_encode($produto) }}"
    aria-label="{{ $componente->name }}">

    <div class="acoes-card">

        <form class="action-form" method="POST"
            action="{{ route('carrinho.add', $componente) }}">
            @csrf
            <button type="submit"
                class="catalog-user-cart-button"
                @disabled($componente->qt_disponivel < 1)
                title="Adicionar ao carrinho"
                aria-label="Adicionar {{ $componente->name }} ao carrinho">
                <i class="fa-solid fa-cart-plus" aria-hidden="true"></i>
            </button>
        </form>

        @if(auth()->user()->tipo === 1)

            <form class="action-form" method="POST"
                action="{{ route('componente.destroy', $componente) }}"
                data-confirm="Deseja excluir este componente?">
                @csrf
                @method('DELETE')

                <button title="Excluir componente"
                    aria-label="Excluir {{ $componente->name }}">
                    <i class="fa-regular fa-trash-can"></i>
                </button>
            </form>

            <button type="button"
                data-edit-product
                title="Editar componente"
                aria-label="Editar {{ $componente->name }}">
                <i class="fa-solid fa-pen"></i>
            </button>

        @endif
    </div>

    @if($componente->tem_fotos)
        <img src="{{ $componente->fotos[0] }}"
            alt="{{ $componente->name }}">
    @else
        <div class="sem-imagem">
            <i class="fa-regular fa-image" aria-hidden="true"></i>
        </div>
    @endif

    <div class="nomeProduto">{{ $componente->name }}</div>

    <div class="estoque">
        {{ $componente->qt_disponivel }} un em estoque
    </div>

</article>

@empty

<p class="catalog-user-empty">Nenhum componente encontrado.</p>

@endforelse

