@extends('layouts.community')
@section('title', 'ByteShelf - Proposta de doação')
@section('panel')
    @php $veioDosPrazos = request()->query('origem') === 'prazos'; @endphp
    <a class="donation-back" href="{{ $veioDosPrazos ? route('prazos.index', request()->only('ano', 'mes', 'ordem')) : route('propostas.index') }}">
        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> {{ $veioDosPrazos ? 'Voltar para prazos' : 'Voltar às propostas' }}
    </a>
    @include('propostas.resumo', ['detalhe' => true])
@endsection