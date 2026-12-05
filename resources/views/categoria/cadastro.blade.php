@extends('layouts.app')
@push('styles')<link rel="stylesheet" href="{{ asset('css/perfil.css') }}">@endpush
@section('content')<x-navbar /><div class="container"><x-sidebar /><main class="content"><h1>Categoria</h1><form class="backend-form" method="POST" action="{{ isset($categoria) ? route('categoria.update', $categoria) : route('categoria.store') }}">@csrf @isset($categoria) @method('PUT') @endisset<label>Nome<input name="name" value="{{ old('name', $categoria->name ?? '') }}" maxlength="255" required></label><button>Salvar</button></form></main></div>@endsection
