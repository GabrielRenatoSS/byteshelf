@extends('layouts.app')
@push('styles')
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="{{ asset('css/perfil.css') }}">
<link rel="stylesheet" href="{{ asset('css/comunidade.css') }}">
@endpush
@section('content')
<x-navbar /><div class="container community-container"><x-sidebar /><main class="content community-content"><section class="community-panel">@yield('panel')</section></main></div>
@endsection
