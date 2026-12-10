<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'ByteShelf')</title>

    <link rel="stylesheet" href="{{ asset('css/global.css') }}">
    <link rel="stylesheet" href="{{ asset('css/laravel.css') }}">

    {{-- Estilos específicos de cada página devem vir por último --}}
    @stack('styles')
</head>

<body class="@yield('body-class')">

    @yield('content')

    <dialog id="action-confirmation">
        <form method="dialog">
            <h2>Confirmar ação</h2>
            <p id="confirmation-text"></p>

            <div class="modal-actions">
                <button value="confirm">CONFIRMAR</button>
                <button value="cancel">VOLTAR</button>
            </div>
        </form>
    </dialog>

    @include('layouts.routes')

    <script src="{{ asset('js/frontend.js') }}" defer></script>

    @stack('scripts')

</body>
</html>
