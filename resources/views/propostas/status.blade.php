@extends('layouts.community')
@section('title', 'ByteShelf - Propostas de doação')

@section('panel')
    @php $veioDosPrazos = request()->query('origem') === 'prazos'; @endphp
    <a class="donation-back" href="{{ $veioDosPrazos ? route('prazos.index', request()->only('ano', 'mes', 'ordem')) : route('propostas.index') }}">
        ← {{ $veioDosPrazos ? 'Voltar para prazos' : 'Voltar às propostas' }}
    </a>
    <h1>Propostas de doação</h1>
    @include('propostas.resumo', ['detalhe' => true, 'visaoAdministrativa' => true])

    @if ($proposta->status === 'Em Análise')
        <div class="donation-review-actions">
            <button type="button" class="donation-decision approve"
                    data-proposal-dialog="proposta-aprovar">APROVAR PROPOSTA</button>
            <button type="button" class="donation-decision reject"
                    data-proposal-dialog="proposta-rejeitar">RECUSAR PROPOSTA</button>
        </div>

        @foreach ([
            'aprovar' => ['approve', 'APROVAR PROPOSTA', 'Escreva sua mensagem se desejar:'],
            'rejeitar' => ['reject', 'RECUSAR PROPOSTA', 'Escreva sua justificativa se desejar:'],
        ] as $acao => [$estilo, $rotulo, $titulo])
            <dialog id="proposta-{{ $acao }}" class="donation-review-dialog"
                    aria-labelledby="proposta-{{ $acao }}-titulo">
                <form method="POST" action="{{ route('propostas.'.$acao, $proposta) }}">
                    @csrf
                    @method('PATCH')
                    <h2 id="proposta-{{ $acao }}-titulo">{{ $titulo }}</h2>
                    <textarea name="parecer" aria-labelledby="proposta-{{ $acao }}-titulo"
                              placeholder="Insira aqui a sua mensagem..."></textarea>
                    <div class="donation-dialog-actions">
                        <button type="submit" class="donation-decision {{ $estilo }}">{{ $rotulo }}</button>
                        <button type="button" class="donation-decision back" data-close-proposal-dialog>
                            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> VOLTAR
                        </button>
                    </div>
                </form>
            </dialog>
        @endforeach
    @endif

@endsection

@push('scripts')
    <script src="{{ asset('js/avaliar-proposta.js') }}" defer></script>
@endpush