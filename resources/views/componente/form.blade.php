@extends('layouts.app')
@push('styles')<link rel="stylesheet" href="{{ asset('css/perfil.css') }}"><link rel="stylesheet" href="{{ asset('css/catalogo.css') }}">@endpush
@section('content')<x-navbar /><div class="container"><x-sidebar /><main class="content"><h1>{{ $componente->exists ? 'Editar componente' : 'Novo componente' }}</h1><section class="record-card">@include('componente.fields')</section></main></div>@endsection
