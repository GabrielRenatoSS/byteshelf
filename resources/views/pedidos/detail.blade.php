@include(auth()->user()->tipo === 1 ? 'pedido_detalhes' : 'meu_pedido_detalhes')
