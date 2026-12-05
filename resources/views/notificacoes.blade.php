@extends('layouts.app')
@section('title', 'ByteShelf - Notificações')
@section('body-class', 'notifications-body')
@push('styles')
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="{{ asset('css/perfil.css') }}">
<link rel="stylesheet" href="{{ asset('css/notificacoes.css') }}">
@endpush
@section('content')
<x-navbar />
<div class="container notifications-page-container">
    <x-sidebar />
    <main class="content notifications-content">
        <section class="notifications-panel" aria-labelledby="notifications-title">
            <header class="notifications-header">
                <h1 id="notifications-title">Notificações</h1>
                <details class="notifications-filters">
                    <summary aria-label="Ordenar notificações" title="Ordenar notificações"><i class="fa-solid fa-sliders" aria-hidden="true"></i></summary>
                    <form method="GET" action="{{ route('notificacoes.index') }}" class="notifications-filter-form">
                        <h2>Ordenar por:</h2>
                        <button type="submit" name="ordem" value="recentes" aria-pressed="{{ request('ordem', 'recentes') === 'recentes' ? 'true' : 'false' }}">Mais recente</button>
                        <button type="submit" name="ordem" value="antigas" aria-pressed="{{ request('ordem') === 'antigas' ? 'true' : 'false' }}">Menos recente</button>
                    </form>
                </details>
            </header>

            <div class="notifications-email-banner">
                <span class="notification-bell" aria-hidden="true"><i class="fa-solid fa-bell"></i></span>
                <div class="notifications-email-copy">
                    <h2>Não perca as novidades!</h2>
                    <p>Ative as notificações para receber os avisos automáticos por e-mail.</p>
                </div>
                <form method="POST" action="{{ route('notificacoes.preferencia') }}">
                    @csrf @method('PATCH')
                    <input type="hidden" name="receber_emails" value="{{ auth()->user()->receber_emails_notificacoes ? '0' : '1' }}">
                    <button type="submit" class="notifications-switch" role="switch" aria-checked="{{ auth()->user()->receber_emails_notificacoes ? 'true' : 'false' }}" aria-label="Receber avisos automáticos por e-mail" title="{{ auth()->user()->receber_emails_notificacoes ? 'Desativar' : 'Ativar' }} avisos automáticos por e-mail"><span></span></button>
                </form>
            </div>

            @php $naoLidas = $notificacoes->getCollection()->filter->unread(); @endphp
            @if ($naoLidas->isNotEmpty())
                <form method="POST" action="{{ route('notificacoes.lidas') }}" id="notification-read-form">
                    @csrf
                    @method('PATCH')
                    @foreach ($naoLidas as $naoLida)
                        <input type="hidden" name="ids[]" value="{{ $naoLida->id }}">
                    @endforeach
                    <noscript><button type="submit" class="action-link">Marcar mensagens exibidas como lidas</button></noscript>
                </form>
            @endif

            <div class="notifications-list" aria-label="Suas notificações">
                @php $anteriorNaoLida = false; @endphp
                @forelse($notificacoes as $notificacao)
                @if ($notificacao->unread() && ! $anteriorNaoLida)
                    <p class="notification-unread-divider">Mensagem não lida</p>
                @endif
                @php $anteriorNaoLida = $notificacao->unread(); @endphp
                @php
                    $dados = $notificacao->data;
                    $sistema = ($dados['tipo'] ?? 'sistema') === 'sistema';
                    $data = $notificacao->created_at->copy()->timezone('America/Sao_Paulo')->locale('pt_BR');
                    $hoje = now('America/Sao_Paulo');
                    $rotulo = $data->isSameDay($hoje) ? 'Hoje' : ($data->isSameDay($hoje->copy()->subDay()) ? 'Ontem' : ($data->greaterThanOrEqualTo($hoje->copy()->startOfDay()->subDays(6)) ? ucfirst($data->translatedFormat('l')) : $data->format('d/m/Y')));
                @endphp
                <article @class(['notification-card', 'notification-card-unread' => $notificacao->unread()])>
                    <div class="notification-avatar" aria-hidden="true">
                        @if($sistema)<img src="{{ asset('assets/logo_quadrado_azul.jpeg') }}" alt="">
                        @elseif(!empty($dados['foto']))<img src="{{ Storage::url($dados['foto']) }}" alt="">
                        @else<i class="fa-solid fa-user"></i>@endif
                    </div>
                    <div class="notification-card-content">
                        <div class="notification-card-heading">
                            <h2>{{ $dados['remetente'] ?? 'ByteShelf' }}</h2>
                            <time datetime="{{ $data->toIso8601String() }}" title="{{ $data->format('d/m/Y H:i') }}">{{ $rotulo }} às {{ $data->format('H:i') }}</time>
                        </div>
                        <p class="notification-message">{{ $dados['titulo'] ?? 'NOTIFICAÇÃO' }}: {{ $dados['mensagem'] ?? '' }}</p>
                        @if(!empty($dados['link']))<a class="notification-detail-link" href="{{ $dados['link'] }}">Ver detalhes <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>@endif
                    </div>
                </article>
                @empty
                <div class="notifications-empty" role="status">
                    <i class="fa-regular fa-bell" aria-hidden="true"></i>
                    <h2>{{ request('tipo') ? 'Nenhuma notificação neste filtro' : 'Nenhuma notificação por enquanto' }}</h2>
                    <p>{{ request('tipo') ? 'Escolha outro filtro para consultar suas mensagens.' : ((int) auth()->user()->tipo === 1 ? 'Novos pedidos e propostas para avaliação aparecerão aqui.' : 'As atualizações dos seus pedidos e as mensagens dos administradores aparecerão aqui.') }}</p>
                </div>
                @endforelse
            </div>
            <div class="pagination">{{ $notificacoes->links() }}</div>
        </section>
    </main>
</div>
@endsection


@push('scripts')
<script src="{{ asset('js/notificacoes-lidas.js') }}" defer></script>
@endpush