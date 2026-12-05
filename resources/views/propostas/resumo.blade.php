@php
    $status = match ($proposta->status) {
        'Aprovada' => ['approved', 'APROVADA'],
        'Rejeitada', 'Negada' => ['denied', 'NEGADA'],
        default => ['pending', mb_strtoupper($proposta->status)],
    };
@endphp

<article class="donation-proposal">
    <header>
        <div>
            <strong>DATA DA PROPOSTA:</strong>
            <p>{{ $proposta->dt_proposta?->format('d/m') ?? '—' }}</p>
        </div>
        <div>
            <strong>STATUS DA PROPOSTA:</strong>
            <p><span class="donation-status donation-status--{{ $status[0] }}">{{ $status[1] }}</span></p>
        </div>
        @if ($visaoAdministrativa ?? false)
            <div>
                <strong>NOME DO USUÁRIO:</strong>
                <p>{{ $proposta->user?->name ?? 'Usuário indisponível' }}</p>
            </div>
        @endif
        @if (($detalhe ?? false) && !($visaoAdministrativa ?? false))
            @if ($proposta->status === 'Em Análise')
                <form method="POST" action="{{ route('propostas.destroy', $proposta) }}"
                      data-confirm="Cancelar e excluir esta proposta de doação?">
                    @csrf
                    @method('DELETE')
                    <button class="donation-proposal-action" type="submit">DELETAR PROPOSTA</button>
                </form>
            @else
                <button class="donation-proposal-action" type="button" disabled>DELETAR PROPOSTA</button>
            @endif
        @elseif (!($detalhe ?? false))
            <a class="donation-proposal-action" href="{{ route('propostas.status', $proposta) }}">VER PROPOSTA</a>
        @endif
    </header>

    @if ($detalhe ?? false)
        <div class="donation-proposal-body">
            @if ($proposta->fotos)
                <div class="donation-gallery">
                    @foreach ($proposta->fotos as $foto)
                        <a href="{{ $foto }}" target="_blank" rel="noopener">
                            <img src="{{ $foto }}" alt="Foto {{ $loop->iteration }} da proposta">
                        </a>
                    @endforeach
                </div>
            @endif
            <div class="donation-proposal-info">
                <div class="donation-damage donation-damage-readonly">
                    <span class="donation-damage-question">O componente está danificado?</span>
                    <span @class(['donation-switch-indicator', 'is-active' => $proposta->danificado]) aria-hidden="true"></span>
                    <span class="sr-only">{{ $proposta->danificado ? 'Sim' : 'Não' }}</span>
                </div>
                <p class="donation-proposal-description">{{ $proposta->descricao }}</p>
                <p class="donation-proposal-delivery"><strong>Entrega</strong> {{ $proposta->dt_entrega?->format('d/m/Y') ?? 'A combinar com o laboratório' }}</p>
            </div>
        </div>
    @endif

    @if (filled($proposta->parecer))
        <div class="donation-review">
            <span class="contact-avatar" aria-hidden="true">
                @if ($proposta->avaliador?->foto)
                    <img src="{{ Storage::url($proposta->avaliador->foto) }}" alt="">
                @else
                    <i class="fa-solid fa-user"></i>
                @endif
            </span>
            <div>
                <strong>{{ $proposta->avaliador?->name ?? 'Equipe do laboratório' }}</strong>
                <p>{{ $proposta->parecer }}</p>
            </div>
        </div>
    @else
        <div class="donation-comment">SEM COMENTÁRIOS AINDA</div>
    @endif
</article>