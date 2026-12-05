@extends('layouts.app')
@section('title', 'ByteShelf - Pedido')
@section('body-class', 'order-detail-body')
@push('styles')
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="{{ asset('css/global.css') }}">
<link rel="stylesheet" href="{{ asset('css/pedidos.css') }}">
@endpush
@section('content')

    <x-navbar />
    @php $veioDosPrazos = request()->query('origem') === 'prazos'; @endphp

    <main class="order-detail-page">
        <a class="order-back-button" href="{{ $veioDosPrazos ? route('prazos.index', request()->only('ano', 'mes', 'ordem')) : route('pedidos.index') }}"
           aria-label="{{ $veioDosPrazos ? 'Voltar para prazos' : 'Voltar para pedidos' }}"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i></a>
        <section id="order-detail" class="order-detail-card" aria-live="polite">@include('orders.admin-detail')</section>
    </main>

    <div class="order-modal" id="status-confirm-modal" aria-hidden="true">
        <section class="order-modal-card order-modal-card--confirm" role="dialog" aria-modal="true" aria-labelledby="status-confirm-title">
            <h2 id="status-confirm-title">Você tem certeza que deseja mudar o status do pedido?</h2>
            <div class="order-modal-actions">
                <button type="button" id="confirm-status-change" class="order-action-button"></button>
                <button type="button" class="order-action-button order-action-button--blue" data-close-modal><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> VOLTAR</button>
            </div>
        </section>
    </div>

    <div class="order-modal" id="reject-order-modal" aria-hidden="true">
        <section class="order-modal-card" role="dialog" aria-modal="true" aria-labelledby="reject-order-title">
            <h2 id="reject-order-title">Escreva o motivo da recusa:</h2>
            <form id="reject-form" class="action-form" method="POST" action="{{ route('pedidos.reprovar',$pedido) }}">@csrf</form><textarea name="justificativa" form="reject-form" required id="reject-reason" maxlength="400" placeholder="Explique ao usuário o motivo da recusa..."></textarea>
            <div class="order-modal-actions">
                <button type="submit" form="reject-form" id="confirm-rejection" class="order-action-button order-action-button--red">RECUSAR PEDIDO</button>
                <button type="button" class="order-action-button order-action-button--blue" data-close-modal><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> VOLTAR</button>
            </div>
        </section>
    </div>

    <div class="order-modal" id="suggestion-modal" aria-hidden="true">
        <section class="order-modal-card" role="dialog" aria-modal="true" aria-labelledby="suggestion-title">
            <h2 id="suggestion-title">Escreva a sugestão de alteração:</h2>
            <form id="suggestion-form" method="POST" action="{{ route('pedidos.sugerir',$pedido) }}">@csrf<div class="order-suggestion-quantities">@foreach($pedido->componentes as $componente)<label>{{ $componente->name }} <input type="hidden" name="componentes[{{ $loop->index }}][id]" value="{{ $componente->id }}"><input name="componentes[{{ $loop->index }}][quantidade]" type="number" min="1" max="{{ $componente->pivot->quantidade + ($pedido->estoque_reservado ? $componente->qt_disponivel : 0) }}" value="{{ collect($pedido->componentes_sugeridos)->firstWhere('id', $componente->id)['quantidade'] ?? $componente->pivot->quantidade }}" required></label>@endforeach</div></form><textarea form="suggestion-form" name="justificativa" required id="suggestion-text" maxlength="400" placeholder="Descreva a alteração sugerida para este pedido..."></textarea>
            <div class="order-modal-actions">
                <button type="submit" form="suggestion-form" id="confirm-suggestion" class="order-action-button order-action-button--orange">ENVIAR SUGESTÃO</button>
                <button type="button" class="order-action-button order-action-button--blue" data-close-modal><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> VOLTAR</button>
            </div>
        </section>
    </div>

    <div class="order-modal" id="return-order-modal" aria-hidden="true">
        <section class="order-modal-card" role="dialog" aria-modal="true" aria-labelledby="return-order-title">
            <h2 id="return-order-title">Se houve algum problema na devolução, registre-o abaixo:</h2>
            <form id="return-form" method="POST" action="{{ route('pedidos.devolver',$pedido) }}">@csrf<div class="order-suggestion-quantities">@foreach($pedido->componentes as $componente)<label><input type="checkbox" name="estragado[{{ $componente->id }}]" value="1"> {{ $componente->name }} devolvido com defeito</label>@endforeach</div></form><textarea name="observacao_devolucao" form="return-form" id="return-note" maxlength="400" placeholder="O pedido foi entregue com atraso..."></textarea>
            <div class="order-modal-actions">
                <button type="submit" form="return-form" id="confirm-return" class="order-action-button order-action-button--orange">MARCAR PEDIDO COMO DEVOLVIDO</button>
                <button type="button" class="order-action-button order-action-button--blue" data-close-modal><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> VOLTAR</button>
            </div>
        </section>
    </div>

    

@endsection
