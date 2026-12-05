@extends('layouts.community')
@section('title', 'ByteShelf - Propostas de doação')
@section('panel')
    <h1>Propostas de doação</h1>
    <div class="donation-proposals">
        @forelse ($propostas as $proposta)
            @include('propostas.resumo', ['visaoAdministrativa' => true])
        @empty
            <p>Nenhuma proposta encontrada.</p>
        @endforelse
    </div>
    <div class="pagination">{{ $propostas->links() }}</div>
@endsection