@extends('layouts.community')
@section('title','ByteShelf - Contate-nos')
@section('panel')
<h1>Contate-nos</h1><p class="contact-intro">Tem alguma dúvida? Nos chame por algum dos contatos abaixo:</p>
<div class="contact-list">@forelse($adms as $adm)<article class="contact-card"><div class="contact-avatar">@if($adm['foto'])<img src="{{ $adm['foto'] }}" alt="Foto de {{ $adm['name'] }}">@else<i class="fa-solid fa-user" aria-hidden="true"></i>@endif</div><div><h2>{{ $adm['name'] }}</h2><p>Responsável pelo laboratório</p><p>E-mail para contato: <a href="mailto:{{ $adm['email'] }}">{{ $adm['email'] }}</a></p>@if($adm['telefone'])<p>Telefone: {{ $adm['telefone'] }}</p>@endif</div></article>@empty<p>Nenhum contato disponível no momento.</p>@endforelse</div>
@endsection