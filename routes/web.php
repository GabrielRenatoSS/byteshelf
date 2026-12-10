<?php

use App\Http\Controllers\CarrinhoController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\ComponenteController;
use App\Http\Controllers\GmailOAuthController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\MensagemEmailController;
use App\Http\Controllers\NotificacaoController;
use App\Http\Controllers\PrazoController;
use App\Http\Controllers\PedidoController;
use App\Http\Controllers\PropostaController;
use App\Http\Controllers\RelatorioController;
use App\Http\Controllers\RecuperarSenhaController;
use App\Http\Controllers\RegulamentoController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// ==========================================
// ROTAS PÚBLICAS
// ==========================================

Route::view('/', 'login')->name('paglogin');
Route::view('/login', 'login')->name('login');

Route::post('/login', [LoginController::class, 'authenticate'])
    ->middleware('throttle:10,1')
    ->name('login.post');

Route::view('/cadastro', 'cadastro')->name('cadastro');

// Login com Google

Route::get('/auth/google', [UserController::class, 'redirectToGoogle'])
    ->name('google.redirect');

Route::get('/auth/google/callback', [UserController::class, 'handleGoogleCallback'])
    ->name('google.callback');

// Recuperação de senha

Route::get('/recuperacaosenha', [RecuperarSenhaController::class, 'create'])
    ->name('password.request');

Route::post('/recuperacaosenha', [RecuperarSenhaController::class, 'enviarCodigo'])
    ->middleware('throttle:5,1')
    ->name('password.send');

Route::get('/codigo-verificacao', [RecuperarSenhaController::class, 'codigoForm'])
    ->name('codigo.form');

Route::post('/codigo-verificacao', [RecuperarSenhaController::class, 'verificarCodigo'])
    ->middleware('throttle:5,1')
    ->name('codigo.verify');

Route::get('/nova-senha', [RecuperarSenhaController::class, 'novaSenhaForm'])
    ->name('nova.senha.form');

Route::post('/nova-senha', [RecuperarSenhaController::class, 'redefinirSenha'])
    ->name('nova.senha.update');


// ==========================================
// ROTAS DE USUÁRIOS AUTENTICADOS
// ==========================================

Route::middleware('auth')->group(function () {

    Route::get('/prazos', [PrazoController::class, 'index'])
        ->name('prazos.index');

    Route::get('/notificacoes', [NotificacaoController::class, 'index'])
        ->name('notificacoes.index');

    Route::patch('/notificacoes/lidas', [NotificacaoController::class, 'marcarLidas'])
        ->name('notificacoes.lidas');

    Route::patch('/notificacoes/preferencia', [NotificacaoController::class, 'preferencia'])
        ->name('notificacoes.preferencia');

    Route::view('/home', 'inicio')->name('home');

    Route::post('/logout', [LoginController::class, 'logout'])
        ->name('logout');

    Route::resource('users', UserController::class)
        ->only(['show', 'edit', 'update', 'destroy'])
        ->whereNumber('user');

    Route::get('/perfil', fn () => app(UserController::class)->show(auth()->id()))
        ->name('perfil');

    Route::get('/catalogo', [ComponenteController::class, 'index'])
        ->name('catalogo');

    Route::get('/componente', [ComponenteController::class, 'index'])
        ->name('componente.index');

    Route::get('/componente/{componente}', [ComponenteController::class, 'show'])
        ->whereNumber('componente')
        ->name('componente.show');

    Route::get('/categoria', [CategoriaController::class, 'index'])
        ->name('categoria.index');

    Route::get('/carrinho', [CarrinhoController::class, 'index'])
        ->name('carrinho');

    Route::get('/carrinho/itens', fn () => redirect()->route('carrinho'))
        ->name('carrinho.index');

    Route::get('/pedidos', [PedidoController::class, 'index'])
        ->name('pedidos.index');

    Route::get('/pedidos/historico', [PedidoController::class, 'historico'])
        ->name('pedidos.historico');

    Route::get('/pedidos/{id}/status', [PedidoController::class, 'verStatus'])
        ->name('pedidos.status');

    Route::get('/regulamento', [RegulamentoController::class, 'show'])
        ->name('regulamento.show');

    Route::post('/regulamento/aceitar', [UserController::class, 'aceitarRegulamento'])
        ->name('regulamento.aceitar');

    Route::get('/contato-administradores', [UserController::class, 'verContatoAdm'])
        ->name('users.adms');

    Route::get('/propostas', [PropostaController::class, 'index'])
        ->name('propostas.index');

    Route::delete('/propostas/{id}', [PropostaController::class, 'destroy'])
        ->name('propostas.destroy');

    Route::get('/propostas/{id}/status', [PropostaController::class, 'verStatus'])
        ->name('propostas.status');
});


// ==========================================
// ROTAS DE USUÁRIOS NÃO BLOQUEADOS
// ==========================================

Route::middleware(['auth', 'NotBlocked'])->group(function () {

    Route::post('/carrinho/add/{id}', [CarrinhoController::class, 'adicionar'])
        ->name('carrinho.add');

    Route::post('/carrinho/remove/{id}', [CarrinhoController::class, 'remover'])
        ->name('carrinho.remove');

    Route::delete('/carrinho/remove/{id}', [CarrinhoController::class, 'remover'])
        ->name('carrinho.remover');

    Route::patch('/carrinho/{id}', [CarrinhoController::class, 'atualizar'])
        ->name('carrinho.update');

    Route::post('/pedidos/finalizar', [PedidoController::class, 'finalizarPedido'])
        ->name('pedidos.finalizar');

    Route::post('/pedidos/{id}/aceitar-sugestao', [PedidoController::class, 'aceitarSugestao'])
        ->name('pedidos.aceitarSugestao');

    Route::post('/pedidos/{id}/recusar-sugestao', [PedidoController::class, 'recusarSugestao'])
        ->name('pedidos.recusarSugestao');

    Route::post('/pedidos/{id}/refazer', [PedidoController::class, 'refazer'])
        ->name('pedidos.refazer');

    Route::post('/pedidos/{id}/cancelar', [PedidoController::class, 'cancelar'])
        ->name('pedidos.cancelar');

    Route::post('/pedidos/{id}/renovar', [PedidoController::class, 'renovar'])
        ->name('pedidos.renovar');

    Route::get('/propostas/create', [PropostaController::class, 'create'])
        ->name('propostas.create');

    Route::post('/propostas', [PropostaController::class, 'store'])
        ->name('propostas.store');
});


// ==========================================
// GMAIL - ADMINISTRADORES
// ==========================================

Route::middleware(['auth', 'IsAdmin'])->group(function () {

    Route::get('/admin/gmail', [GmailOAuthController::class, 'index'])
        ->name('admin.gmail.index');

    Route::get('/admin/gmail/conectar', [GmailOAuthController::class, 'adminConnect'])
        ->name('admin.gmail.connect');

    Route::delete('/admin/gmail/desconectar', [GmailOAuthController::class, 'adminDisconnect'])
        ->name('admin.gmail.disconnect');
});


// ==========================================
// GMAIL - RECUPERAÇÃO E CALLBACK
// ==========================================

Route::middleware(['auth'])->group(function () {

    Route::get('/admin/gmail/callback', [GmailOAuthController::class, 'callback'])
        ->name('admin.gmail.callback');

    Route::get('/admin/gmail/recuperacao', [GmailOAuthController::class, 'recoverySettings'])
        ->name('admin.gmail.recovery');

    Route::get('/admin/gmail/recuperacao/conectar', [GmailOAuthController::class, 'recoveryConnect'])
        ->name('admin.gmail.recovery.connect');

    Route::delete('/admin/gmail/recuperacao/desconectar', [GmailOAuthController::class, 'recoveryDisconnect'])
        ->name('admin.gmail.recovery.disconnect');
});


// ==========================================
// DEMAIS ROTAS ADMINISTRATIVAS
// ==========================================

Route::middleware(['auth', 'IsAdmin'])->group(function () {

    Route::get('/relatorios', [RelatorioController::class, 'index'])
        ->name('relatorios.index');

    // Gerenciamento de prazos

    Route::post('/prazos/periodos', [PrazoController::class, 'salvar'])
        ->name('prazos.periodos.store');

    Route::put('/prazos/periodos/{periodo}', [PrazoController::class, 'salvar'])
        ->name('prazos.periodos.update');

    Route::delete('/prazos/periodos/{periodo}', [PrazoController::class, 'remover'])
        ->name('prazos.periodos.destroy');

    // Gerenciamento de usuários

    Route::get('/users', [UserController::class, 'index'])
        ->name('users.index');

    Route::get('/users/create', [UserController::class, 'create'])
        ->name('users.create');

    Route::post('/users', [UserController::class, 'store'])
        ->name('users.store');

    Route::get('/usuarios', [UserController::class, 'index'])
        ->name('usuarios');

    Route::patch('/user/{id}/bloqueio', [UserController::class, 'toggleBlock'])
        ->name('user.block');

    // Alteração do tipo de conta: somente o superadministrador.
    Route::patch('/users/{id}/tipo', [UserController::class, 'updateRole'])
        ->whereNumber('id')
        ->name('users.role.update');

    // Transferência do superadministrador.
    Route::post('/admin/super-administrador/transferir', [UserController::class, 'transferSuperAdmin'])
        ->name('admin.super-admin.transfer');

    // Compatibilidade temporária com o antigo botão.
    Route::patch('/user/{id}/promover', [UserController::class, 'redirectToRoleEditor'])
        ->whereNumber('id')
        ->name('user.promover');

    // Categorias

    Route::resource('categoria', CategoriaController::class)
        ->parameters(['categoria' => 'categoria'])
        ->except(['index']);

    // Componentes

    Route::resource('componente', ComponenteController::class)
        ->except(['index', 'show']);

    Route::get('/componentes/estragados', [ComponenteController::class, 'estragados'])
        ->name('componentes.estragados');

    // Pedidos

    Route::post('/pedidos/{id}/conferir-estoque', [PedidoController::class, 'conferirEstoque'])
        ->name('pedidos.conferirEstoque');

    foreach (['aprovar', 'reprovar', 'sugerir', 'devolver', 'pronto', 'retirar'] as $acao) {
        Route::post('/pedidos/{id}/'.$acao, [PedidoController::class, $acao])
            ->name('pedidos.'.$acao);
    }

    Route::get('/pedidos/devolvidos', [PedidoController::class, 'devolvidos'])
        ->name('pedidos.devolvidos');

    Route::get('/pedidos/devolvidos/{id}', [PedidoController::class, 'detalheDevolvido'])
        ->name('pedidos.detalheDevolvido');

    Route::get('/reservas', [PedidoController::class, 'reservas'])
        ->name('reservas');

    Route::post('/pedidos/reservas/{id}/devolver', [PedidoController::class, 'devolverReserva'])
        ->name('pedidos.reservas.devolver');

    // Regulamento

    Route::get('/admin/regulamento/editar', [RegulamentoController::class, 'edit'])
        ->name('admin.regulamento.edit');

    Route::put('/admin/regulamento', [RegulamentoController::class, 'update'])
        ->name('admin.regulamento.update');

    // Propostas

    Route::patch('/propostas/{id}/aprovar', [PropostaController::class, 'aprovar'])
        ->name('propostas.aprovar');

    Route::patch('/propostas/{id}/rejeitar', [PropostaController::class, 'rejeitar'])
        ->name('propostas.rejeitar');

    // Envio de mensagens

    Route::get('/enviar-mensagem', [MensagemEmailController::class, 'form'])
        ->name('mensagens.form');

    Route::post('/enviar-mensagem', [MensagemEmailController::class, 'enviar'])
        ->middleware('throttle:10,1')
        ->name('mensagens.enviar');
});
