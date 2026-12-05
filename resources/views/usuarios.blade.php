@extends('layouts.app')
@section('title', 'Byteshelf - Gerenciamento')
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
            <div class="content-header">
                <h1>Usuários</h1>
                <button class="add-btn" onclick="window.location.href='{{ route('users.create') }}'">+</button>
            </div>

            <div class="user-toolbar">
                <div class="user-search">
                    <input type="search" id="user-search-input" name="q" value="{{ request('q') }}" placeholder="Procure por nome, matrícula ou e-mail" aria-label="Pesquisar usuários">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                </div>

                <div class="user-sort">
                    <button type="button" class="user-sort-trigger" id="user-sort-button" aria-label="Ordenar usuários" title="Ordenar usuários" aria-expanded="false">
                        <i class="fa-solid fa-arrow-down-wide-short" aria-hidden="true"></i>
                    </button>
                    <div class="user-sort-menu" id="user-sort-menu" hidden>
                        <button type="button" class="is-active" data-user-sort="recent">Mais recentes</button>
                        <button type="button" data-user-sort="oldest">Mais antigos</button>
                        <button type="button" data-user-sort="alphabetical">Ordem alfabética</button>
                    </div>
                </div>
            </div>

            <div class="user-list">@forelse($users as $user)<div class="user-row"><div class="user-info"><div class="avatar">@if($user['foto'])<img src="{{ $user['foto'] }}" alt="Foto de {{ $user['name'] }}" style="width:100%;height:100%;border-radius:50%;object-fit:cover">@else<i class="fa-solid fa-user"></i>@endif</div><div><p class="user-name"><a href="{{ route('users.show',$user['id']) }}">{{ $user['name'] }}</a></p><p class="id-number">{{ $user['matricula'] }}</p></div></div><div class="actions"><form class="action-form" method="POST" action="{{ route('user.block',$user['id']) }}" data-confirm="Alterar o bloqueio deste usuário?" data-confirm-modal="modal-confirmacao">@csrf @method('PATCH')<button type="submit" class="btn-action {{ $user['bloqueio'] ? 'bloqueado' : '' }}" title="{{ $user['bloqueio'] ? 'Desbloquear' : 'Bloquear' }}"><i class="fa-solid {{ $user['bloqueio'] ? 'fa-unlock' : 'fa-ban' }}"></i></button></form><a class="btn-action" href="{{ route('mensagens.form',['email'=>$user['email']]) }}" title="Enviar mensagem"><i class="fa-regular fa-envelope"></i></a><form class="action-form" method="POST" action="{{ route('users.destroy',$user['id']) }}" data-confirm="Tem certeza que deseja remover {{ $user['name'] }}?" data-confirm-modal="modal-confirmacao">@csrf @method('DELETE')<button class="btn-action" title="Excluir"><i class="fa-solid fa-trash"></i></button></form><a class="btn-action" href="{{ route('users.show',$user['id']) }}" title="Visualizar usuário"><i class="fa-solid fa-eye"></i></a></div></div>@empty<p class="user-empty-search">Nenhum usuário encontrado.</p>@endforelse</div><div class="pagination">{{ $users->links() }}</div>
        </main>
    </div> <div id="modal-confirmacao" class="modal">
        <div class="modal-content">
            <h3 id="modal-titulo">Título</h3>
            <p id="modal-texto">Texto</p>
            <div class="modal-buttons">
                <button data-close-ui class="btn-cancelar">Cancelar</button>
                <button data-confirm-ui class="btn-confirmar">Confirmar</button>
            </div>
        </div>
    </div>


    

@endsection
