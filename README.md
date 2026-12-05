# ByteShelf — executar no Laragon e VS Code

Esta é a versão com o frontend de frontBS.zip integrado ao backend Laravel corrigido. Os layouts anteriores simplificados foram substituídos pelas estruturas visuais fornecidas. O PHP continua responsável pelos dados, sessões, permissões, estoque e validações.

## Instalação nova

1. Extraia byteshelf-front-integrado.zip em uma pasta nova, por exemplo C:\laragon\www\byteshelf. Abra no VS Code a pasta que contém artisan e composer.json.
2. No terminal do Laragon, confirme PHP 8.3+ compatível com composer.lock, Composer e Node 22.12+ (ou Node 20.19+ compatível). O Composer exige as extensões indicadas pelo lock; para instalar os ZIPs dos pacotes, habilite a extensão zip ou disponibilize 7-Zip. O projeto não depende de extensão do VS Code para executar.
3. Dentro da pasta do projeto:

~~~powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
~~~

Esses passos de copiar .env e gerar chave são para instalação nova. Não sobrescreva seu .env existente nem troque uma chave já em uso.

4. Escolha o banco LOCAL de desenvolvimento. O exemplo usa SQLite. Para um banco novo:

~~~powershell
if (-not (Test-Path database/database.sqlite)) { New-Item -ItemType File -Path database/database.sqlite }
php artisan migrate
php artisan storage:link
~~~

Para usar MySQL do Laragon, crie um banco local, configure DB_CONNECTION=mysql e os campos DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME e DB_PASSWORD no .env e execute as migrations nesse banco de desenvolvimento. O MySQL do seu computador não foi acessado nem validado nesta revisão.

5. Instale e compile o frontend:

~~~powershell
npm ci
npm run build
php artisan serve
~~~

Abra o endereço informado pelo comando, normalmente http://127.0.0.1:8000. Ajuste APP_URL no .env para o endereço local que estiver usando. Os CSS e JS das telas originais são servidos de public/css e public/js. O build Vite continua funcionando.

## Testar sem configurar Google

Em um banco LOCAL de desenvolvimento, com APP_ENV=local, crie opcionalmente as contas fictícias:

~~~powershell
php artisan db:seed --class=DemoSeeder
~~~

| Perfil | E-mail | Senha de demonstração |
|---|---|---|
| Administrador | admin@example.test | TesteLocal123! |
| Usuário | aluno@example.test | TesteLocal123! |

O comando só funciona no ambiente local, não é executado automaticamente e não sobrescreve contas existentes. Ele cria as contas, mas não importa os pedidos nem produtos fictícios usados na demonstração desta conversa. O ZIP não contém banco de dados.

Não é necessário desativar o login: entre normalmente com a conta de teste. O administrador pode criar categorias e componentes e testar a reserva. O usuário comum pode adicionar componentes ao carrinho e solicitar empréstimos. Não use essas contas de demonstração em uma implantação pública.

## Atualizar uma cópia já instalada

Preserve .env, arquivos de storage e banco existentes. Compare os arquivos do novo ZIP no VS Code. Em uma cópia de desenvolvimento do banco, execute php artisan migrate para aplicar somente migrations pendentes, inclusive a nova coluna observacao_devolucao. Execute php artisan optimize:clear se houver cache da versão anterior.

As migrations e os fluxos anteriores foram mantidos. Pedidos antigos continuam exigindo a conferência de estoque implementada na etapa anterior. Não há procedimento automático para adivinhar descontos históricos.

## Google e e-mail

O cadastro público continua usando Google institucional. O formulário manual do frontend enviado está disponível apenas para administrador em /users/create. Assim, ele não permite que um visitante crie um administrador ou altere a sessão de quem o cadastrou.

Configure GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET e GOOGLE_REDIRECT_URI somente no .env. A URL de callback cadastrada no provedor deve coincidir exatamente com a usada no ambiente local. O login Google real e a entrega real de e-mail ainda dependem dessa configuração e não foram executados nesta revisão.

Para testar e-mail sem envio externo, mantenha MAIL_MAILER=log. Quando quiser enviar, configure o provedor usado pelo projeto. O formulário de mensagem preserva o visual recebido; o assunto padrão é Mensagem ByteShelf.

## Verificações

~~~powershell
php artisan test
php artisan route:list --except-vendor
npm run build
~~~

Resultado final: 28 testes passaram, com 298 assertions. O build, Composer validate, compilação Blade e cache de rotas também passaram. Os testes usam SQLite em memória, sem dados reais.

A configuração de GitHub Actions continua incluída apenas como arquivo local. Nada foi enviado ao GitHub: nenhum commit, push ou publicação.

Consulte RELATORIO-FRONTEND.md para os detalhes e os arquivos alterados. RELATORIO.md registra a etapa anterior e não substitui o relatório atual.
