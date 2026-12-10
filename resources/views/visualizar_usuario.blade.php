@extends('layouts.app')

@section('title', 'ByteShelf - Visualizar usuário')
@section('body-class', '')

@push('styles')
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="{{ asset('css/global.css') }}">
<link rel="stylesheet" href="{{ asset('css/visualizar_usuario.css') }}">
@endpush

@section('content')

    @php
        $returnTo = request()->query('return_to');

        $returnToPath = is_string($returnTo)
            ? parse_url($returnTo, PHP_URL_PATH)
            : null;

        $isSafeReturnTo = is_string($returnTo)
            && str_starts_with($returnTo, '/')
            && !str_starts_with($returnTo, '//')
            && !str_contains($returnTo, '\\')
            && is_string($returnToPath)
            && str_starts_with($returnToPath, '/')
            && !str_starts_with($returnToPath, '//');

        $backUrl = $isSafeReturnTo
            ? $returnTo
            : route('users.index');
    @endphp

    <x-navbar />

    <main class="user-view-page">

        <a
            href="{{ $backUrl }}"
            class="back-button"
            aria-label="Voltar"
            title="Voltar"
            style="text-decoration: none;"
        >
            <i class="fa-solid fa-arrow-left-long" aria-hidden="true"></i>
        </a>

        <section
            class="user-details-card"
            id="user-details-card"
            aria-live="polite"
        >
            @include('users.visual-fields')
        </section>

        @if(auth()->user()->tipo === 1)

            <section
                class="user-history-card"
                id="user-history-card"
                aria-live="polite"
                hidden
            >
                <h2 class="sr-only">Histórico de pedidos</h2>

                @forelse($user->pedidos()->with('componentes')->latest()->get() as $pedido)

                    <article class="history-order">

                        <div class="history-heading">

                            <p>
                                <strong>PERÍODO DO EMPRÉSTIMO</strong>
                                {{ $pedido->dt_retirada }} —
                                {{ $pedido->dt_entrega ?? $pedido->dt_solic_entrega }}
                            </p>

                            <p>
                                <strong>STATUS DO PEDIDO</strong>
                                <span class="history-status">
                                    {{ $pedido->status }}
                                </span>
                            </p>

                            <p>
                                <strong>NOME DO USUÁRIO</strong>
                                {{ $user->name }}
                            </p>

                        </div>

                        @foreach($pedido->componentes as $componente)

                            <div class="history-product">

                                <div class="history-product-icon">

                                    @if($componente->tem_fotos)
                                        <img
                                            src="{{ $componente->fotos[0] }}"
                                            alt="{{ $componente->name }}"
                                        >
                                    @else
                                        <i class="fa-solid fa-microchip" aria-hidden="true"></i>
                                    @endif

                                </div>

                                <div>
                                    <h2>{{ $componente->name }}</h2>
                                    <p>{{ $componente->pivot->quantidade }} Un</p>
                                </div>

                            </div>

                        @endforeach

                        <p class="history-return-note">
                            <strong>HOUVE ALGUM PROBLEMA NA DEVOLUÇÃO?</strong>
                            {{ $pedido->observacao_devolucao ?: 'Não informado' }}
                        </p>

                        <p class="history-return-note">
                            <a href="{{ route('pedidos.status', $pedido) }}">
                                Ver pedido completo
                            </a>
                        </p>

                    </article>

                @empty

                    <p class="history-empty">
                        Este usuário ainda não possui pedidos registrados.
                    </p>

                @endforelse

            </section>

        @endif

    </main>

@endsection
