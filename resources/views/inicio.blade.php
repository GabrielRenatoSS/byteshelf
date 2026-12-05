@extends('layouts.app')
@section('title', 'ByteShelf - Início')
@section('body-class', '')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/global.css') }}">
<link rel="stylesheet" href="{{ asset('css/inicio.css') }}">
<link
        href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">
<link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
@endpush
@section('content')
@if (isset($regulamentoPendente))
<div inert>
@endif


    <!-- ================= HEADER ================= -->

    <x-navbar />


    <!-- ================= CONTEÚDO ================= -->

    <main class="inicio">

        <!-- MENSAGEM -->

        <section class="boas-vindas">

            <h1>
                Bem-vindo<br>
                novamente!
            </h1>

        </section>


        <!-- OPÇÕES -->

        <nav class="opcoes-inicio" aria-label="Atalhos">
            @foreach (\App\Http\Middleware\RegistrarAtalhos::atalhos(request()) as $rota => $rotulo)
                <a class="opcao" href="{{ route($rota) }}">
                    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                    <span>{{ $rotulo }}</span>
                </a>
            @endforeach
        </nav>

    </main>


    


@if (isset($regulamentoPendente))
</div>
<div class="regulation-overlay">
    <section class="regulation-overlay-panel" role="dialog" aria-modal="true"
             aria-labelledby="regulation-overlay-title">
        <h2 id="regulation-overlay-title">Regulamento</h2>
        <div class="regulation-overlay-rules" tabindex="0" role="region" aria-label="Regras do ByteShelf">
            <ol>
                @foreach (preg_split('/\n\s*\n/', $regulamentoPendente) as $regra)
                    <li>{{ $regra }}</li>
                @endforeach
            </ol>
        </div>
        <form method="POST" action="{{ route('regulamento.aceitar') }}">
            @csrf
            <button type="submit" autofocus>ACEITAR REGULAMENTO</button>
        </form>
    </section>
</div>
@endif
@endsection
