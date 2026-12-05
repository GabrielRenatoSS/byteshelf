@php
$rotas = [];
foreach (['home','catalogo','perfil','carrinho','pedidos.index','pedidos.historico','reservas','users.index','users.create','users.adms','componente.create','categoria.index','categoria.store','componente.store','mensagens.form','regulamento.show','admin.regulamento.edit','admin.regulamento.update','propostas.index','cadastro','logout','pedidos.finalizar'] as $nome) $rotas[$nome] = route($nome);
foreach (['carrinho.add','carrinho.update','carrinho.remover','componente.show','componente.edit','componente.update','componente.destroy','categoria.destroy','categoria.update','users.show','users.edit','users.update','users.destroy','user.block','pedidos.status','pedidos.aprovar','pedidos.pronto','pedidos.retirar','pedidos.reprovar','pedidos.sugerir','pedidos.devolver','pedidos.cancelar','pedidos.refazer','pedidos.renovar','pedidos.aceitarSugestao','pedidos.recusarSugestao','pedidos.reservas.devolver','pedidos.conferirEstoque'] as $nome) $rotas[$nome] = route($nome, '__ID__');
@endphp
<script>window.ByteShelfRoutes = @json($rotas);</script>
