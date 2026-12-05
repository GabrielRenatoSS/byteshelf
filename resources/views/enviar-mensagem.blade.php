@extends('layouts.app')
@section('title', 'Byteshelf - Enviar Mensagem')
@section('body-class', '')
@push('styles')
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="{{ asset('css/perfil.css') }}">
<link rel="stylesheet" href="{{ asset('css/global.css') }}">
@endpush
@section('content')


    <x-navbar />

    <div class="container"> 
        <x-sidebar />

            <main class="content">
                <h1>Enviar mensagem</h1> <section class="message-container">
                    <form class="message-card" method="POST" action="{{ route('mensagens.enviar') }}">@csrf<input type="hidden" name="assunto" value="Mensagem ByteShelf">
                        <div class="input-group">
                            <label>Destinatário:</label>
                            <input type="email" id="email-destino" name="email" value="{{ old('email',request('email')) }}" placeholder="Digite o e-mail do destinatário" required>
                        </div>
                        <div class="input-group">
                            <label>Mensagem:</label>
                            <textarea id="texto-mensagem" name="mensagem" required placeholder="Escreva aqui sua mensagem...">{{ old('mensagem') }}</textarea>
                        </div>
                        <div class="button-area">
                            <button class="btn-send" type="submit">Enviar</button>
                        </div>
                    </form></section>
            </main>
    </div>

    

@endsection
