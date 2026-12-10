@extends('layouts.app')

@section('title', 'ByteShelf - Conectar Gmail')

@section('content')

<x-navbar />

<div class="container">
    <x-sidebar />

    <main class="content">
        <h1>Minha conta Gmail</h1>

        <section class="gmail-card">

            <h2>Conexão com Gmail</h2>

            <p>
                Conecte seu Gmail institucional para enviar mensagens
                aos usuários diretamente pela sua própria conta.
            </p>

            @if(session('success'))
                <div class="gmail-alert success">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="gmail-alert error">
                    {{ session('error') }}
                </div>
            @endif

            @if($errors->has('gmail'))
                <div class="gmail-alert error">
                    {{ $errors->first('gmail') }}
                </div>
            @endif

            @if($connection)
                <div class="gmail-status connected">
                    <strong>Gmail conectado</strong>

                    <p>{{ $connection->email }}</p>

                    <small>
                        Conectado em:
                        {{ $connection->connected_at?->format('d/m/Y H:i') ?? 'Data não informada' }}
                    </small>
                </div>

                <a
                    href="{{ route('admin.gmail.connect') }}"
                    class="gmail-button"
                >
                    Reconectar Gmail
                </a>

                <form
                    method="POST"
                    action="{{ route('admin.gmail.disconnect') }}"
                    onsubmit="return confirm('Deseja realmente desconectar seu Gmail?')"
                >
                    @csrf
                    @method('DELETE')

                    <button type="submit" class="gmail-button disconnect">
                        Desconectar Gmail
                    </button>
                </form>
            @else
                <div class="gmail-status disconnected">
                    <strong>Nenhum Gmail conectado</strong>

                    <p>
                        Você ainda não conectou sua conta institucional.
                    </p>
                </div>

                <a
                    href="{{ route('admin.gmail.connect') }}"
                    class="gmail-button"
                >
                    Conectar meu Gmail
                </a>
            @endif

        </section>
    </main>
</div>

@endsection

@push('styles')
<style>
.gmail-card {
    max-width: 650px;
    margin: 25px auto;
    padding: 28px;
    background: #fff;
    border-radius: 14px;
    box-shadow: 0 3px 15px rgba(0,0,0,.08);
}

.gmail-card h2 {
    margin-bottom: 12px;
}

.gmail-card p {
    line-height: 1.6;
}

.gmail-status {
    padding: 18px;
    border-radius: 10px;
    margin: 22px 0;
}

.gmail-status p {
    margin-bottom: 5px;
}

.gmail-status.connected {
    background: #e9f8ef;
    color: #176b38;
}

.gmail-status.disconnected {
    background: #f1f2f4;
    color: #444;
}

.gmail-button {
    display: inline-block;
    padding: 12px 20px;
    margin: 5px 5px 5px 0;
    border: none;
    border-radius: 8px;
    background: #2457a6;
    color: white;
    text-decoration: none;
    cursor: pointer;
    font-size: 14px;
}

.gmail-button.disconnect {
    background: #b83232;
}

.gmail-alert {
    padding: 12px;
    margin: 15px 0;
    border-radius: 8px;
}

.gmail-alert.success {
    background: #e9f8ef;
    color: #176b38;
}

.gmail-alert.error {
    background: #fdeaea;
    color: #a12626;
}
</style>
@endpush
