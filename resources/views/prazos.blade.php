@extends('layouts.app')
@section('title','ByteShelf - Prazos')
@push('styles')
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="{{ asset('css/perfil.css') }}">
<link rel="stylesheet" href="{{ asset('css/prazos.css') }}">
@endpush
@section('content')
<x-navbar />
<div class="container deadlines-container"><x-sidebar /><main class="content deadlines-content"><section class="deadlines-panel">
<header class="deadlines-heading"><h1>Prazos</h1><details class="deadline-sort"><summary aria-label="Ordenar calendários"><i class="fa-solid fa-sliders" aria-hidden="true"></i></summary><form method="GET"><input type="hidden" name="ano" value="{{ $ano }}"><h2>Ordenar por:</h2><button name="ordem" value="recentes" @class(['selected'=>request('ordem','recentes')!=='antigas'])>Mais recente</button><button name="ordem" value="antigas" @class(['selected'=>request('ordem')==='antigas'])>Menos recente</button></form></details></header>
<div class="deadline-legend" aria-label="Legenda">
    <a href="{{ route('prazos.index', ['ano' => $hoje->year, 'mes' => $hoje->month]) }}#prazo-hoje"><i class="today" aria-hidden="true"></i>Dia atual</a>
    <span><i class="retirada" aria-hidden="true"></i>Pronto para retirada</span>
    <span><i class="devolucao" aria-hidden="true"></i>Devolução</span>
    <span><i class="doacao" aria-hidden="true"></i>Entrega de doação</span>
</div>
@foreach($calendarios as $calendario)<section class="deadline-month" aria-label="{{ $calendario['titulo'] }}"><details class="deadline-month-tab">
<summary>{{ $calendario['titulo'] }} <i class="fa-solid fa-chevron-down" aria-hidden="true"></i></summary>
<form method="GET" action="{{ route('prazos.index') }}" class="deadline-period-form">
<input type="hidden" name="ordem" value="{{ request('ordem','recentes') }}">
<label for="month-{{ $loop->index }}">Mês</label>
<select id="month-{{ $loop->index }}" name="mes" aria-label="Mês do calendário">
@foreach(range(1,12) as $numeroMes)<option value="{{ $numeroMes }}" @selected($numeroMes === $calendario['mes'])>{{ ucfirst(\Carbon\Carbon::create(2000,$numeroMes,1)->locale('pt_BR')->translatedFormat('F')) }}</option>@endforeach
</select>
<label for="year-{{ $loop->index }}">Ano</label>
<input id="year-{{ $loop->index }}" type="number" name="ano" aria-label="Ano do calendário" value="{{ $ano }}" min="2000" max="2100" step="1" required>
<button type="submit" class="deadline-period-apply">Exibir calendário</button>
</form></details><div class="deadline-calendar"><div class="deadline-week" aria-hidden="true">@foreach(['DOM','SEG','TER','QUA','QUI','SEX','SAB'] as $semana)<span>{{ $semana }}</span>@endforeach</div><div class="deadline-days">
@foreach($calendario['dias'] as $dia)
@php $tipos = array_values(array_unique(array_column($dia['eventos'], 'tipo'))); @endphp
<button type="button" @class(['deadline-day','outside'=>$dia['fora'],'current'=>$dia['hoje'],'pickup'=>in_array('retirada',$tipos),'due'=>in_array('devolucao',$tipos),'donation'=>in_array('doacao',$tipos),'multiple-events'=>count($tipos)>1]) @if($dia['hoje']) id="prazo-hoje" aria-current="date" @endif data-day="{{ $dia['data'] }}" data-events="{{ json_encode($dia['eventos']) }}" aria-label="{{ \Carbon\Carbon::parse($dia['data'])->format('d/m/Y') }}{{ $dia['hoje'] ? ', hoje' : '' }}{{ count($dia['eventos']) ? ', '.implode(', ',array_column($dia['eventos'],'texto')) : '' }}"><span>{{ $dia['numero'] }}</span>@if (count($tipos) > 1 || ($dia['hoje'] && $tipos))
    <small class="deadline-event-markers" aria-hidden="true">
        @foreach ($tipos as $tipo)<i class="{{ $tipo }}"></i>@endforeach
    </small>
@endif</button>
@endforeach</div></div></section>@endforeach
<p class="deadline-note">Clique em uma data para consultar os detalhes. A retirada prevista usa a data solicitada no pedido. A devolução segue o prazo do pedido e é atualizada após a renovação.</p>
@if(auth()->user()->tipo===1)
<details class="calendar-management"><summary>Gerenciar férias e feriados</summary>
<form method="POST" action="{{ route('prazos.periodos.store') }}" class="backend-form">@csrf<h2>Novo período</h2><label>Descrição<input name="titulo" required maxlength="120"></label><label>Tipo<select name="tipo"><option value="ferias">Férias</option><option value="feriado">Feriado</option></select></label><label>Início<input name="inicio" type="date" required></label><label>Fim<input name="fim" type="date" required></label><button>Salvar período</button></form>
@foreach($periodos as $periodo)<details class="calendar-period"><summary>{{ $periodo->titulo }} — {{ $periodo->inicio->format('d/m/Y') }} a {{ $periodo->fim->format('d/m/Y') }}</summary><form method="POST" action="{{ route('prazos.periodos.update',$periodo) }}" class="backend-form">@csrf @method('PUT')<label>Descrição<input name="titulo" value="{{ $periodo->titulo }}" required maxlength="120"></label><label>Tipo<select name="tipo"><option value="ferias" @selected($periodo->tipo==='ferias')>Férias</option><option value="feriado" @selected($periodo->tipo==='feriado')>Feriado</option></select></label><label>Início<input type="date" name="inicio" value="{{ $periodo->inicio->toDateString() }}" required></label><label>Fim<input type="date" name="fim" value="{{ $periodo->fim->toDateString() }}" required></label><button>Salvar alterações</button></form><form method="POST" action="{{ route('prazos.periodos.destroy',$periodo) }}" data-confirm="Arquivar este período do calendário?">@csrf @method('DELETE')<button class="calendar-archive">Arquivar período</button></form></details>@endforeach
</details>@endif
</section></main></div>
<dialog id="deadline-dialog"><h2 id="deadline-dialog-title"></h2><div id="deadline-dialog-events"></div><form method="dialog"><button>Fechar</button></form></dialog>
@endsection
@push('scripts')<script src="{{ asset('js/prazos.js') }}" defer></script>@endpush
