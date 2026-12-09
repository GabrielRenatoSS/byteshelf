@extends('layouts.app')
@section('title', 'ByteShelf - Regulamento')
@section('body-class', '')
@push('styles')
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="{{ asset('css/global.css') }}">
<link rel="stylesheet" href="{{ asset('css/perfil.css') }}">
<link rel="stylesheet" href="{{ asset('css/regulamento.css') }}">
@endpush
@section('content')

    <x-navbar />

    <div class="container regulation-page-container">
        <x-sidebar />

        <main class="content regulation-content">
            <div class="regulation-header">
                <h1>Regulamento</h1>
                <button type="button" class="edit-regulation-button" id="edit-regulation-button" data-regulation-edit="{{ $editing ? 'save' : 'edit' }}">
                    <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
                    <span>{{ $editing ? 'SALVAR' : 'EDITAR' }}</span>
                </button>
            </div>

            <section class="regulation-card" id="regulation-card" aria-live="polite"><form id="regulation-form" method="POST" action="{{ route('admin.regulamento.update') }}">@csrf @method('PUT')@if($editing)<textarea class="regulation-editor" name="conteudo" aria-label="Conteúdo do regulamento" required>{{ old('conteudo', $conteudo) }}</textarea>@else<ol class="regulation-list">@foreach(preg_split('/\n\s*\n/',old('conteudo',$conteudo)) as $regra)<li>{{ $regra }}</li>@endforeach</ol>@endif</form></section>
        </main>
    </div>

    

@endsection
