@extends('layouts.community')
@section('title', 'ByteShelf - Relatórios')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/relatorios.css') }}">
@endpush

@section('panel')
<h1>Relatórios</h1>
<p class="report-intro">Gere seus relatórios para gerenciar a demanda de componentes do laboratório</p>

<form method="GET" action="{{ route('relatorios.index') }}" class="report-form">
    @php $hoje = now('America/Sao_Paulo')->toImmutable(); @endphp
    <div class="report-presets" role="group" aria-label="Períodos predefinidos" hidden>
        @foreach ([7, 15, 30, 90] as $dias)
            <button type="button" data-inicio="{{ $hoje->subDays($dias - 1)->toDateString() }}"
                    data-fim="{{ $hoje->toDateString() }}" aria-pressed="false">
                Últimos {{ $dias }} dias
            </button>
        @endforeach
    </div>
    <fieldset class="report-period">
        <legend class="sr-only">Período do relatório</legend>
        <p>Insira o período que deseja gerar o relatório:</p>
        <div class="report-dates">
            <label>
                <span class="sr-only">Data inicial</span>
                <input type="date" name="inicio" value="{{ old('inicio', request('inicio')) }}" required>
                <i class="fa-solid fa-calendar-days" aria-hidden="true"></i>
            </label>
            <span aria-hidden="true">–</span>
            <label>
                <span class="sr-only">Data final</span>
                <input type="date" name="fim" value="{{ old('fim', request('fim')) }}" required>
                <i class="fa-solid fa-calendar-days" aria-hidden="true"></i>
            </label>
        </div>
    </fieldset>
    <button type="submit">GERAR RELATÓRIO</button>
</form>

@isset($pedidos)
    <section class="report-results" aria-labelledby="report-result-title">
        <h2 id="report-result-title">Relatório de {{ $inicio->format('d/m/Y') }} a {{ $fim->format('d/m/Y') }}</h2>
        <p>Pedidos e reservas: {{ $pedidos->total() }} · Empréstimos retirados ou devolvidos: {{ $emprestimos }} · Renovações registradas: {{ $renovacoes->total() }} · Propostas: {{ $propostas->total() }}</p>

        <h3>Componentes mais utilizados</h3>
        <p>Unidades dos pedidos e reservas retirados ou devolvidos, solicitados no período.</p>
        @if ($componentes->isNotEmpty())
            <div class="report-table"><table>
                <thead><tr><th scope="col">Componente</th><th scope="col">Unidades</th></tr></thead>
                <tbody>
                @foreach ($componentes as $componente)
                    <tr><td>{{ $componente->name }}</td><td>{{ $componente->unidades }}</td></tr>
                @endforeach
                </tbody>
            </table></div>
            {{ $componentes->links() }}
        @else
            <p>Nenhum componente utilizado nos pedidos e reservas do período.</p>
        @endif

        <h3>Pedidos e empréstimos</h3>
        @if ($pedidos->isNotEmpty())
            <div class="report-table"><table>
                <thead><tr><th scope="col">Registro</th><th scope="col">Solicitação</th><th scope="col">Usuário</th><th scope="col">Componentes</th><th scope="col">Status</th></tr></thead>
                <tbody>
                @foreach ($pedidos as $pedido)
                    <tr>
                        <td><a href="{{ route('pedidos.status', $pedido) }}">{{ $pedido->tipo ? 'Reserva' : 'Pedido' }} #{{ $pedido->id }}</a></td>
                        <td>{{ $pedido->dt_solicitacao ? \Carbon\Carbon::parse($pedido->dt_solicitacao)->format('d/m/Y') : $pedido->created_at?->copy()->timezone('America/Sao_Paulo')->format('d/m/Y') }}</td>
                        <td>{{ $pedido->usuario?->name ?? '—' }}</td>
                        <td>@forelse ($pedido->componentes as $item) {{ $item->name }} ({{ $item->pivot->quantidade }})@unless($loop->last), @endunless @empty — @endforelse</td>
                        <td>{{ $pedido->status }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
            {{ $pedidos->links() }}
        @else
            <p>Nenhum pedido ou empréstimo solicitado no período.</p>
        @endif

        <h3>Renovações</h3>
        <ul class="report-records">
            @forelse ($renovacoes as $renovacao)
                <li><time>{{ $renovacao->created_at->copy()->timezone('America/Sao_Paulo')->format('d/m/Y') }}</time> — {{ $renovacao->data['mensagem'] }}
                    @if (!empty($renovacao->data['link'])) <a href="{{ $renovacao->data['link'] }}">Ver pedido</a> @endif
                </li>
            @empty
                <li>Nenhuma renovação registrada no período.</li>
            @endforelse
        </ul>
        {{ $renovacoes->links() }}

        <h3>Propostas de doação</h3>
        <ul class="report-records">
            @forelse ($propostas as $proposta)
                <li><a href="{{ route('propostas.status', $proposta) }}">Proposta #{{ $proposta->id }}</a>
                    — {{ $proposta->dt_proposta->copy()->timezone('America/Sao_Paulo')->format('d/m/Y') }} · {{ $proposta->user?->name ?? '—' }} · {{ $proposta->status }}
                </li>
            @empty
                <li>Nenhuma proposta de doação no período.</li>
            @endforelse
        </ul>
        {{ $propostas->links() }}
    </section>
@endisset
@endsection


@push('scripts')
<script src="{{ asset('js/relatorio-periodos.js') }}" defer></script>
@endpush