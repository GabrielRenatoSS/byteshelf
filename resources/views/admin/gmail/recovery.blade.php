@extends('layouts.app')

@section('title', 'ByteShelf - Gmail de Recuperação')

@section('content')

<x-navbar />

<div class="container">
    <x-sidebar />

    <main class="content">
        <h1>Gmail de Recuperação</h1>

        <section class="gmail-card">

            <h2>Conta institucional ByteShelf</h2>

            <p>
                Esta conta será utilizada exclusivamente para enviar
                códigos de recuperação de senha aos usuários.
            </p>

            @if(session('success'))
                <div class="gmail-alert success">
                    {{ session('success') }}
                </div>
            @endif

            @if($errors->has('gmail'))
                <div class="gmail-alert error">
                    {{ $errors->first('gmail') }}
                </div>
            @endif

            @if($connection)

                <div class="gmail-status connected">
                    <strong>Gmail de recuperação conectado</strong>

                    <p>{{ $connection->email }}</p>

                    <small>
                        Conectado em:
                        {{ $connection->connected_at?->format('d/m/Y H:i') ?? 'Data não informada' }}
                    </small>
                </div>

                <form
                    method="POST"
                    action="{{ route('admin.gmail.recovery.disconnect') }}"
                    onsubmit="return confirm('Deseja realmente desconectar o Gmail de recuperação?')"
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
                        Conecte a conta byteshelf2026@gmail.com
                        para habilitar a recuperação de senhas.
                    </p>
                </div>

                <a
                    href="{{ route('admin.gmail.recovery.connect') }}"
                    class="gmail-button"
                >
                    Conectar Gmail de recuperação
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
