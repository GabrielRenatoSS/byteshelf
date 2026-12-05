@extends('layouts.community')
@section('title','ByteShelf - Propor doação')
@section('panel')
<h1>Propor doação</h1><p class="donation-intro">Tem componentes antigos ou danificados? Doe para que possamos utilizá-los nas aulas práticas!</p>
<form class="donation-form" method="POST" enctype="multipart/form-data" action="{{ route('propostas.store') }}">@csrf
<div class="donation-upload"><label for="donation-photos">Faça upload de arquivos aqui<i class="fa-solid fa-cloud-arrow-up" aria-hidden="true"></i></label><input type="file" name="fotos[]" id="donation-photos" accept="image/*" multiple hidden><div id="donation-file-list" class="donation-file-list"></div><span id="donation-file-count">0/3</span><p id="donation-file-error" role="alert"></p></div>
<div class="donation-fields"><label class="donation-damage">O componente está danificado?<input type="hidden" name="danificado" value="0"><input type="checkbox" name="danificado" value="1" role="switch" @checked(old('danificado'))><span aria-hidden="true"></span></label>
<div class="donation-description"><label class="sr-only" for="donation-description">Descrição do componente</label><textarea id="donation-description" name="descricao" maxlength="200" required placeholder="Insira aqui a descrição do seu componente...">{{ old('descricao') }}</textarea><span id="donation-description-count">{{ mb_strlen(old('descricao','')) }}/200</span></div>
<button class="donation-submit" type="submit">Concluir</button></div></form>
<div class="donation-proposals">@forelse($propostas as $proposta)@include('propostas.resumo')@empty<p class="donation-empty">Você ainda não enviou propostas de doação.</p>@endforelse</div><div class="pagination">{{ $propostas->links() }}</div>
@endsection
@push('scripts')<script src="{{ asset('js/doacoes.js') }}" defer></script>@endpush
