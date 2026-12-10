<x-order-header :pedido="$pedido" />

<div class="order-detail-items">
    @include('orders.items', ['detail' => true, 'common' => false])
</div>

<div class="order-detail-info">
    <p class="order-total">
        <strong>QUANTIDADE TOTAL DE ITENS:</strong>
        {{ $pedido->componentes->sum('pivot.quantidade') }}
    </p>

    <span class="order-reason-label">Motivo do empréstimo:</span>
    <p class="order-reason">
        {{ $pedido->motivo ?: 'Não informado.' }}
    </p>

    @if($pedido->justificativa)
        <div class="order-decision-wrap">
            <span class="order-decision-label">Observação:</span>
            <p class="order-decision">{{ $pedido->justificativa }}</p>
        </div>
    @endif

    @if($pedido->observacao_devolucao)
        <p class="order-decision">
            Devolução: {{ $pedido->observacao_devolucao }}
        </p>
    @endif

    @include('orders.suggestion-quantities')

    <div class="order-actions">

        <a
            class="order-action-button order-action-button--blue"
            href="{{ route('users.show', [
                'user' => $pedido->user_id,
                'return_to' => request()->getRequestUri()
            ]) }}"
        >
            <i class="fa-solid fa-eye"></i>
            PERFIL DO USUÁRIO
        </a>

        @if($pedido->ativo)

            @if($pedido->status === 'Em Análise')
                <form
                    class="action-form"
                    method="POST"
                    action="{{ route('pedidos.aprovar', $pedido) }}"
                    data-confirm="Você tem certeza que deseja aprovar o pedido?"
                    data-confirm-modal="status-confirm-modal"
                >
                    @csrf
                    <button class="order-action-button order-action-button--green">
                        APROVAR PEDIDO
                    </button>
                </form>
            @endif

            @if(in_array($pedido->status, ['Em Análise', 'Sugestão em aberto']))
                <button
                    type="button"
                    class="order-action-button order-action-button--red"
                    data-open-ui="reject-order-modal"
                >
                    RECUSAR PEDIDO
                </button>

                <button
                    type="button"
                    class="order-action-button order-action-button--orange"
                    data-open-ui="suggestion-modal"
                >
                    SUGERIR ALTERAÇÕES
                </button>
            @endif

            @foreach([
                'Em Separação' => ['pronto', 'PEDIDO PRONTO PARA RETIRADA', 'pink'],
                'Pronto para Retirada' => ['retirar', 'MARCAR COMO RETIRADO', 'cyan']
            ] as $origem => [$acao, $label, $cor])

                @if($pedido->status === $origem)
                    <form
                        class="action-form"
                        method="POST"
                        action="{{ route('pedidos.'.$acao, $pedido) }}"
                        data-confirm="Você tem certeza que deseja mudar o status do pedido?"
                        data-confirm-modal="status-confirm-modal"
                    >
                        @csrf
                        <button class="order-action-button order-action-button--{{ $cor }}">
                            {{ $label }}
                        </button>
                    </form>
                @endif

            @endforeach

            @if($pedido->status === 'Retirado')
                <button
                    type="button"
                    class="order-action-button order-action-button--orange"
                    data-open-ui="return-order-modal"
                >
                    PEDIDO DEVOLVIDO
                </button>
            @endif

        @endif

    </div>
</div>

@include('orders.stock-review')

