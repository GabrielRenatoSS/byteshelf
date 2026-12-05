<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Componente;
use App\Models\Pedido;
use App\Models\Proposta;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Laravel\Socialite\Facades\Socialite;
use Tests\TestCase;

class IntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:'.base64_encode(str_repeat('x', 32))]);
    }

    private function componente(int $qtd = 5): Componente
    {
        $categoria = Categoria::create(['name' => 'Sensores']);

        return Componente::create(['name' => 'Sensor de teste', 'descricao' => 'Sensor para laboratório', 'qt_total' => $qtd, 'qt_disponivel' => $qtd, 'qt_estragada' => 0, 'categoria_id' => $categoria->id]);
    }

    private function checkout(User $user, Componente $c, int $qtd = 2)
    {
        return $this->actingAs($user)->withCookie('carrinho', json_encode([$c->id => ['id' => $c->id, 'quantidade' => $qtd]]))->post(route('pedidos.finalizar'), ['dt_retirada' => today()->toDateString(), 'dt_solic_entrega' => today()->addDays(3)->toDateString(), 'motivo' => 'Projeto de aula']);
    }

    public function test_catalogo_and_cart_are_rendered_from_database(): void
    {
        $u = User::factory()->create();
        $c = $this->componente();
        $this->actingAs($u)->get(route('catalogo'))->assertOk()->assertSee($c->name)->assertSee(route('carrinho.add', $c));
        $response = $this->from(route('catalogo'))->post(route('carrinho.add', $c));
        $response->assertRedirect(route('catalogo'))->assertCookie('carrinho');
        $cart = json_decode($response->getCookie('carrinho')->getValue(), true);
        $this->assertSame(1, $cart[$c->id]['quantidade']);
        $this->withCookie('carrinho', json_encode($cart))->get(route('carrinho'))->assertOk()->assertSee($c->name)->assertSee(route('pedidos.finalizar'));
        $this->patch(route('carrinho.update', $c), ['quantidade' => 3])->assertSessionHasNoErrors()->assertCookie('carrinho');
        $this->patch(route('carrinho.update', $c), ['quantidade' => 99])->assertSessionHasErrors('carrinho');
        $this->delete(route('carrinho.remover', $c))->assertCookie('carrinho');
        $this->post(route('carrinho.add', 99999))->assertNotFound();
        $this->post(route('carrinho.add', $c), ['quantidade' => 0])->assertSessionHasErrors('quantidade');
    }

    public function test_checkout_approval_withdrawal_renewal_return_and_history(): void
    {
        $u = User::factory()->create();
        $admin = User::factory()->create(['tipo' => 1]);
        $c = $this->componente();
        $this->checkout($u, $c)->assertRedirect(route('pedidos.index'))->assertCookieExpired('carrinho');
        $p = Pedido::firstOrFail();
        $this->assertSame(3, $c->fresh()->qt_disponivel);
        $this->assertSame('Projeto de aula', $p->motivo);
        $this->get(route('pedidos.index'))->assertOk()->assertSee('Sensor de teste');
        $this->get(route('pedidos.status', $p))->assertOk();
        $this->actingAs($admin)->post(route('pedidos.aprovar', $p))->assertSessionHasNoErrors();
        $this->post(route('pedidos.pronto', $p))->assertSessionHasNoErrors();
        $this->post(route('pedidos.retirar', $p))->assertSessionHasNoErrors();
        $this->actingAs($u)->post(route('pedidos.renovar', $p))->assertSessionHasNoErrors();
        $this->post(route('pedidos.renovar', $p))->assertSessionHasErrors('renovar');
        $this->actingAs($admin)->post(route('pedidos.devolver', $p), ['estragado' => [$c->id => 1]])->assertSessionHasNoErrors();
        $this->assertSame(3, $c->fresh()->qt_disponivel);
        $this->assertSame(2, $c->fresh()->qt_estragada);
        $this->post(route('pedidos.devolver', $p))->assertSessionHasErrors('pedido');
        $this->get(route('pedidos.devolvidos'))->assertOk();
        $this->get(route('pedidos.detalheDevolvido', $p))->assertOk();
        $this->actingAs($u)->get(route('pedidos.historico'))->assertOk()->assertSee('Devolvido');
    }

    public function test_checkout_rejects_empty_stale_invalid_dates_and_stock_without_partial_writes(): void
    {
        $u = User::factory()->create();
        $c = $this->componente(1);
        $this->checkout($u, $c, 2)->assertSessionHasErrors('carrinho');
        $this->assertDatabaseCount('pedidos', 0);
        $this->withCookie('carrinho', 'broken')->post(route('pedidos.finalizar'))->assertSessionHasErrors();
        $this->checkout($u, $c, 1)->assertSessionHasNoErrors();
        $other = User::factory()->create();
        $this->checkout($other, $c, 1)->assertSessionHasErrors('carrinho');
        $this->assertDatabaseCount('pedidos', 1);
        $this->assertSame(0, $c->fresh()->qt_disponivel);
    }

    public function test_admin_reservation_and_return_do_not_duplicate_stock(): void
    {
        $admin = User::factory()->create(['tipo' => 1]);
        $c = $this->componente();
        $this->checkout($admin, $c)->assertRedirect(route('reservas'));
        $p = Pedido::firstOrFail();
        $this->get(route('reservas'))->assertOk()->assertSee($c->name);
        $this->post(route('pedidos.reservas.devolver', $p))->assertSessionHasNoErrors();
        $this->assertSame(5, $c->fresh()->qt_disponivel);
        $this->post(route('pedidos.reservas.devolver', $p))->assertSessionHasErrors('pedido');
        $this->assertSame(5, $c->fresh()->qt_disponivel);
    }

    public function test_rejected_orders_remain_in_admin_and_owner_history(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->create(['tipo' => 1]);
        $other = User::factory()->create();
        $item = $this->componente();
        $this->checkout($user, $item, 2);
        $order = Pedido::firstOrFail();
        $this->actingAs($admin)->post(route('pedidos.reprovar', $order), ['justificativa' => 'Uso não autorizado para esta atividade.'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('pedidos', ['id' => $order->id, 'status' => 'Negado', 'ativo' => 0]);
        $this->assertSame(5, $item->fresh()->qt_disponivel);
        $this->get(route('pedidos.index'))->assertOk()->assertSee('Negado')->assertSee(route('pedidos.status', $order));
        $this->get(route('pedidos.index', ['status' => 'Negado']))->assertOk()->assertSee(route('pedidos.status', $order));
        $this->actingAs($user)->get(route('pedidos.historico'))->assertOk()->assertSee('Negado');
        $this->get(route('pedidos.status', $order))->assertOk()->assertSee('Uso não autorizado para esta atividade.');
        $this->actingAs($other)->get(route('pedidos.status', $order))->assertForbidden();
    }

    public function test_suggested_increase_is_applied_only_on_acceptance_and_stock_is_released_once(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->create(['tipo' => 1]);
        $other = User::factory()->create();
        $item = $this->componente();
        $this->checkout($user, $item, 2);
        $order = Pedido::firstOrFail();
        $data = ['justificativa' => 'Mais sensores para a atividade', 'componentes' => [['id' => $item->id, 'quantidade' => 4]]];
        $this->post(route('pedidos.sugerir', $order), $data)->assertForbidden();
        $this->actingAs($admin)->post(route('pedidos.sugerir', $order), $data)->assertSessionHasNoErrors();
        $this->assertSame(3, $item->fresh()->qt_disponivel);
        $this->assertSame(2, $order->fresh()->componentes->first()->pivot->quantidade);
        $this->assertSame(4, $order->fresh()->componentes_sugeridos[0]['quantidade']);
        $this->get(route('pedidos.status', $order))->assertOk()->assertSee('max="5"', false)->assertSee('Quantidades sugeridas');
        $this->actingAs($other)->post(route('pedidos.aceitarSugestao', $order))->assertForbidden();
        $this->actingAs($user)->get(route('pedidos.status', $order))->assertOk()->assertSee('4 Un')->assertSee('2 Un');
        $this->post(route('pedidos.aceitarSugestao', $order))->assertSessionHasNoErrors();
        $this->assertSame(1, $item->fresh()->qt_disponivel);
        $this->assertSame(4, $order->fresh()->componentes->first()->pivot->quantidade);
        $this->assertNull($order->fresh()->componentes_sugeridos);
        $this->actingAs($admin)->post(route('pedidos.pronto', $order))->assertSessionHasNoErrors();
        $this->post(route('pedidos.retirar', $order))->assertSessionHasNoErrors();
        $this->post(route('pedidos.devolver', $order))->assertSessionHasNoErrors();
        $this->post(route('pedidos.devolver', $order))->assertSessionHasErrors('pedido');
        $this->assertSame(5, $item->fresh()->qt_disponivel);
    }

    public function test_suggestion_revalidates_stock_before_accepting_and_preserves_original_on_failure(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->create(['tipo' => 1]);
        $other = User::factory()->create();
        $item = $this->componente();
        $this->checkout($user, $item, 2);
        $order = Pedido::firstOrFail();
        $this->actingAs($admin)->post(route('pedidos.sugerir', $order), ['justificativa' => 'Quantidade inválida', 'componentes' => [['id' => $item->id, 'quantidade' => 6]]])->assertSessionHasErrors('componentes');
        $this->assertSame('Em Análise', $order->fresh()->status);
        $this->post(route('pedidos.sugerir', $order), ['justificativa' => 'Aumentar', 'componentes' => [['id' => $item->id, 'quantidade' => 4]]])->assertSessionHasNoErrors();
        $this->checkout($other, $item, 3)->assertSessionHasNoErrors();
        $this->actingAs($user)->post(route('pedidos.aceitarSugestao', $order))->assertSessionHasErrors('componentes');
        $this->assertSame('Sugestão em aberto', $order->fresh()->status);
        $this->assertSame(2, $order->componentes->first()->pivot->quantidade);
        $this->assertSame(0, $item->fresh()->qt_disponivel);
        $this->post(route('pedidos.recusarSugestao', $order))->assertSessionHasNoErrors();
        $this->assertSame(2, $item->fresh()->qt_disponivel);
    }

    public function test_suggestion_acceptance_rejection_and_cancellation(): void
    {
        $u = User::factory()->create();
        $a = User::factory()->create(['tipo' => 1]);
        $c = $this->componente();
        $this->checkout($u, $c, 3);
        $p = Pedido::firstOrFail();
        $this->actingAs($a)->post(route('pedidos.sugerir', $p), ['justificativa' => 'Menor quantidade', 'componentes' => [['id' => $c->id, 'quantidade' => 1]]])->assertSessionHasNoErrors();
        $this->assertSame(2, $c->fresh()->qt_disponivel);
        $this->assertSame(3, $p->fresh()->componentes->first()->pivot->quantidade);
        $this->actingAs($u)->post(route('pedidos.aceitarSugestao', $p))->assertSessionHasNoErrors();
        $this->assertSame(4, $c->fresh()->qt_disponivel);
        $this->assertSame('Em Separação', $p->fresh()->status);
        $this->checkout($u, $c, 1);
        $p2 = Pedido::latest('id')->first();
        $this->actingAs($a)->post(route('pedidos.sugerir', $p2), ['justificativa' => 'Conferir', 'componentes' => [['id' => $c->id, 'quantidade' => 1]]]);
        $this->actingAs($u)->post(route('pedidos.recusarSugestao', $p2))->assertSessionHasNoErrors();
        $this->assertSame(4, $c->fresh()->qt_disponivel);
        $this->checkout($u, $c, 1);
        $p3 = Pedido::latest('id')->first();
        $this->post(route('pedidos.cancelar', $p3))->assertSessionHasNoErrors();
        $this->assertSame(4, $c->fresh()->qt_disponivel);
        $this->checkout($u, $c, 1);
        $p4 = Pedido::latest('id')->first();
        $this->actingAs($a)->post(route('pedidos.reprovar', $p4), ['justificativa' => 'Indisponível'])->assertSessionHasNoErrors();
        $this->assertSame(4, $c->fresh()->qt_disponivel);
    }

    public function test_permissions_block_other_users_profiles_orders_and_admin_actions(): void
    {
        $u = User::factory()->create();
        $other = User::factory()->create();
        $c = $this->componente();
        $this->checkout($u, $c);
        $p = Pedido::firstOrFail();
        $this->actingAs($other)->get(route('pedidos.status', $p))->assertForbidden();
        $this->get(route('users.show', $u))->assertForbidden();
        $this->get(route('users.edit', $u))->assertForbidden();
        $this->put(route('users.update', $u), ['name' => 'Invadido'])->assertForbidden();
        $this->post(route('pedidos.aprovar', $p))->assertForbidden();
        $this->get(route('users.index'))->assertForbidden();
        $this->get(route('reservas'))->assertForbidden();
        $this->get(route('mensagens.form'))->assertForbidden();
        $this->actingAs($u)->get(route('perfil'))->assertOk()->assertSee($u->name);
        $this->get(route('users.edit', $u))->assertOk();
        $this->put(route('users.update', $u), ['name' => 'Nome corrigido', 'tipo' => 1])->assertRedirect();
        $this->assertSame(0, $u->fresh()->tipo);
        $blocked = User::factory()->create(['bloqueio' => 1]);
        $this->actingAs($blocked)->post(route('carrinho.add', $c))->assertForbidden();
        $this->post(route('pedidos.finalizar'))->assertForbidden();
    }

    public function test_pages_load_for_each_role_and_admin_crud(): void
    {
        $u = User::factory()->create();
        $a = User::factory()->create(['tipo' => 1]);
        $c = $this->componente();
        foreach ([$u, $a] as $viewer) {
            $this->actingAs($viewer);
            foreach (['home', 'catalogo', 'componente.index', 'categoria.index', 'perfil', 'pedidos.index', 'pedidos.historico', 'regulamento.show', 'users.adms', 'propostas.index', 'propostas.create', 'carrinho'] as $route) {
                $this->get(route($route))->assertOk();
            }$this->get(route('componente.show', $c))->assertOk();
        }
        foreach (['users.index', 'usuarios', 'componente.create', 'categoria.create', 'reservas', 'pedidos.devolvidos', 'admin.regulamento.edit', 'mensagens.form'] as $route) {
            $this->get(route($route))->assertOk();
        }
        $this->get(route('componente.edit', $c))->assertOk();
        $this->get(route('categoria.edit', $c->categoria_id))->assertOk();
        $this->post(route('componente.store'), ['name' => 'Novo', 'descricao' => 'Descrição', 'categoria_id' => $c->categoria_id, 'qt_total' => 3, 'qt_disponivel' => 3, 'qt_estragada' => 0])->assertRedirect(route('catalogo'));
        $this->put(route('componente.update', $c), ['name' => 'Editado'])->assertRedirect();
        $this->assertSame('Editado', $c->fresh()->name);
        $this->put(route('categoria.update', $c->categoria_id), ['name' => 'Nova categoria'])->assertRedirect();
        $this->actingAs($u)->post(route('regulamento.aceitar'))->assertRedirect(route('home'));
        $this->assertTrue($u->fresh()->aceitou_regulamento);
        $this->actingAs($a)->put(route('admin.regulamento.update'), ['conteudo' => 'Regras revisadas'])->assertRedirect();
        $this->actingAs($u)->get(route('regulamento.show'))->assertSee('Regras revisadas');
    }

    public function test_proposals_and_password_recovery(): void
    {
        Mail::fake();
        $u = User::factory()->create(['email' => 'aluno@aluno.iffar.edu.br']);
        $a = User::factory()->create(['tipo' => 1]);
        $this->actingAs($u)->post(route('propostas.store'), ['descricao' => 'Doação de sensores', 'dt_entrega' => today()->addDays(3)->toDateString()])->assertRedirect(route('propostas.index'));
        $proposta = Proposta::firstOrFail();
        $this->get(route('propostas.status', $proposta))->assertOk();
        $this->actingAs($a)->patch(route('propostas.rejeitar', $proposta), ['parecer' => 'Não necessário'])->assertSessionHasNoErrors();
        $this->actingAs($u)->get(route('propostas.index'))->assertOk()
            ->assertSee('NEGADA')->assertSee($a->name)->assertSee('Não necessário');
        $this->post(route('logout'));
        $this->post(route('password.send'), ['email' => $u->email])->assertRedirect(route('codigo.form'));
        $codigo = DB::table('codigos_recuperacao')->value('codigo');
        $this->post(route('codigo.verify'), ['codigo' => $codigo])->assertRedirect(route('nova.senha.form'));
        $this->post(route('nova.senha.update'), ['password' => 'nova-senha-123', 'password_confirmation' => 'nova-senha-123'])->assertRedirect('/');
        $this->post(route('login.post'), ['email' => $u->email, 'password' => 'nova-senha-123'])->assertRedirect(route('home'));
    }

    public function test_google_registration_requires_accepting_regulation_before_use(): void
    {
        $google = new \Laravel\Socialite\Two\User;
        $google->map(['id' => 'fake-google-id', 'email' => 'novo@aluno.iffar.edu.br', 'name' => 'Novo aluno']);
        Socialite::shouldReceive('driver->user')->once()->andReturn($google);
        $this->get(route('google.callback'))->assertRedirect(route('regulamento.show'));
        $this->assertDatabaseHas('users', ['email' => 'novo@aluno.iffar.edu.br', 'google_id' => 'fake-google-id', 'aceitou_regulamento' => false]);
        $this->get(route('catalogo'))->assertStatus(303)->assertRedirect(route('regulamento.show'));
        $this->post(route('propostas.store'), ['descricao' => 'Proposta de teste'])->assertStatus(303);
        $this->assertDatabaseCount('propostas', 0);
        $this->get(route('regulamento.show'))->assertSee('ACEITAR REGULAMENTO')->assertSee('regulation-overlay', false)->assertSee('<div inert>', false)->assertSee('Bem-vindo');
        $this->post(route('regulamento.aceitar'))->assertRedirect(route('home'));
        $this->assertNotNull(User::where('google_id', 'fake-google-id')->firstOrFail()->regulamento_aceito_em);
        $this->get(route('catalogo'))->assertOk();
    }

    public function test_password_login_requires_regulation_only_until_accepted(): void
    {
        $user = User::factory()->create(['aceitou_regulamento' => false, 'regulamento_aceito_em' => null]);
        $credenciais = ['email' => $user->email, 'password' => 'password'];
        $this->post(route('login.post'), $credenciais)->assertRedirect(route('regulamento.show'));
        $this->post(route('regulamento.aceitar'))->assertRedirect(route('home'));
        $this->post(route('logout'))->assertRedirect('/');
        $this->post(route('login.post'), $credenciais)->assertRedirect(route('home'));
        $this->get(route('home'))->assertOk();
    }

    public function test_active_order_limit_and_stock_validation(): void
    {
        $u = User::factory()->create();
        $c = $this->componente(10);
        for ($i = 0; $i < 3; $i++) {
            $this->checkout($u, $c, 1)->assertSessionHasNoErrors();
        }
        $this->checkout($u, $c, 1)->assertSessionHasErrors('limite');
        $this->assertDatabaseCount('pedidos', 3);
        $this->assertSame(7, $c->fresh()->qt_disponivel);
        $a = User::factory()->create(['tipo' => 1]);
        $this->actingAs($a)->put(route('componente.update', $c), ['qt_disponivel' => 10])->assertSessionHasErrors('qt_total');
        $this->post(route('componente.store'), ['name' => 'Inválido', 'descricao' => 'Teste', 'categoria_id' => $c->categoria_id, 'qt_total' => 1, 'qt_disponivel' => -1, 'qt_estragada' => 0])->assertSessionHasErrors('qt_disponivel');
        $this->delete(route('categoria.destroy', $c->categoria_id))->assertSessionHasErrors('categoria');
        $this->delete(route('componente.destroy', $c))->assertSessionHasErrors('componente');
        $this->delete(route('users.destroy', $u))->assertSessionHasErrors('user');
    }

    public function test_cart_rejects_deleted_items_invalid_quantities_and_bad_dates(): void
    {
        $u = User::factory()->create();
        $c = $this->componente();
        $this->actingAs($u)->withCookie('carrinho', 'not-json')->get(route('carrinho'))->assertOk()->assertSee('está vazio');
        $this->withCookie('carrinho', json_encode([['id' => 99999, 'quantidade' => 1]]))->post(route('pedidos.finalizar'), ['dt_retirada' => today()->toDateString(), 'dt_solic_entrega' => today()->addDays(1)->toDateString(), 'motivo' => 'Aula'])->assertSessionHasErrors('carrinho');
        $this->withCookie('carrinho', json_encode([['id' => $c->id, 'quantidade' => 1]]))->post(route('pedidos.finalizar'), ['dt_retirada' => today()->subDays(1)->toDateString(), 'dt_solic_entrega' => today()->subDays(2)->toDateString(), 'motivo' => 'Aula'])->assertSessionHasErrors(['dt_retirada', 'dt_solic_entrega']);
        $this->assertDatabaseCount('pedidos', 0);
        $this->withCookie('carrinho', json_encode([['id' => $c->id, 'quantidade' => 5]]))->post(route('carrinho.add', $c))->assertSessionHasErrors('carrinho');
    }

    public function test_user_can_upload_profile_photo_and_admin_can_edit_without_role_escalation(): void
    {
        Storage::fake('public');
        $u = User::factory()->create();
        $a = User::factory()->create(['tipo' => 1]);
        $this->actingAs($u)->put(route('users.update', $u), ['name' => 'Foto teste', 'foto' => UploadedFile::fake()->image('foto.png')])->assertRedirect();
        Storage::disk('public')->assertExists($u->fresh()->foto);
        $this->actingAs($a)->get(route('users.show', $u))->assertOk()->assertSee('Histórico de pedidos');
        $this->put(route('users.update', $u), ['name' => 'Alterado pelo administrador', 'tipo' => 1])->assertRedirect();
        $this->assertSame(0, $u->fresh()->tipo);
    }

    public function test_expired_recovery_code_cannot_change_password(): void
    {
        $u = User::factory()->create();
        DB::table('codigos_recuperacao')->insert(['email' => $u->email, 'codigo' => '123456', 'expira_em' => now()->subMinute(), 'created_at' => now(), 'updated_at' => now()]);
        $this->withSession(['recuperacao_email' => $u->email, 'recuperacao_codigo_validado' => '123456'])->post(route('nova.senha.update'), ['password' => 'senha-nova-123', 'password_confirmation' => 'senha-nova-123'])->assertRedirect(route('password.request'));
        $this->assertTrue(Hash::check('password', $u->fresh()->password));
    }

    public function test_guests_cannot_read_private_pages_and_logout_clears_cart(): void
    {
        foreach (['perfil', 'catalogo', 'carrinho', 'pedidos.index', 'users.index', 'reservas'] as $route) {
            $this->get(route($route))->assertRedirect(route('login'));
        }
        $u = User::factory()->create();
        $this->actingAs($u)->post(route('logout'))->assertRedirect('/')->assertCookieExpired('carrinho');
        $this->assertGuest();
    }

    public function test_legacy_order_does_not_create_stock_during_return(): void
    {
        $u = User::factory()->create();
        $a = User::factory()->create(['tipo' => 1]);
        $c = $this->componente();
        $p = Pedido::create(['user_id' => $u->id, 'tipo' => 0, 'renov' => 0, 'status' => 'Retirado', 'ativo' => 1]);
        $p->componentes()->attach($c, ['quantidade' => 2, 'estragado' => false]);
        $this->actingAs($a)->post(route('pedidos.devolver', $p))->assertSessionHasErrors('estoque');
        $this->assertSame(5, $c->fresh()->qt_disponivel);
        $this->assertSame(1, $p->fresh()->ativo);
    }

    public function test_legacy_stock_review_is_admin_only_atomic_and_recorded(): void
    {
        $u = User::factory()->create();
        $a = User::factory()->create(['tipo' => 1]);
        $c = $this->componente();
        $p = Pedido::create(['user_id' => $u->id, 'tipo' => 0, 'renov' => 0, 'status' => 'Retirado', 'ativo' => 1]);
        $p->componentes()->attach($c, ['quantidade' => 2, 'estragado' => false]);
        $this->actingAs($u)->post(route('pedidos.conferirEstoque', $p), ['ja_descontado' => 0])->assertForbidden();
        $this->actingAs($a)->post(route('pedidos.conferirEstoque', $p), ['ja_descontado' => 1])->assertSessionHasErrors('estoque');
        $this->post(route('pedidos.conferirEstoque', $p), ['ja_descontado' => 0])->assertSessionHasNoErrors();
        $this->assertSame(3, $c->fresh()->qt_disponivel);
        $this->assertSame($a->id, $p->fresh()->estoque_conferido_por);
        $this->post(route('pedidos.conferirEstoque', $p), ['ja_descontado' => 0])->assertSessionHasErrors('estoque');
        $this->post(route('pedidos.devolver', $p))->assertSessionHasNoErrors();
        $this->assertSame(5, $c->fresh()->qt_disponivel);
    }

    public function test_legacy_stock_already_deducted_is_not_deducted_twice(): void
    {
        $u = User::factory()->create();
        $a = User::factory()->create(['tipo' => 1]);
        $c = $this->componente();
        $c->update(['qt_disponivel' => 3]);
        $p = Pedido::create(['user_id' => $u->id, 'tipo' => 0, 'renov' => 0, 'status' => 'Retirado', 'ativo' => 1]);
        $p->componentes()->attach($c, ['quantidade' => 2, 'estragado' => false]);
        $this->actingAs($a)->post(route('pedidos.conferirEstoque', $p), ['ja_descontado' => 1])->assertSessionHasNoErrors();
        $this->assertSame(3, $c->fresh()->qt_disponivel);
        $this->post(route('pedidos.devolver', $p))->assertSessionHasNoErrors();
        $this->assertSame(5, $c->fresh()->qt_disponivel);
    }

    public function test_failed_stock_edit_keeps_existing_photo(): void
    {
        Storage::fake('public');
        $a = User::factory()->create(['tipo' => 1]);
        $c = $this->componente();
        Storage::disk('public')->put('fotos_componentes/original.png', 'original');
        $c->update(['foto1' => 'fotos_componentes/original.png']);
        $this->actingAs($a)->put(route('componente.update', $c), ['qt_disponivel' => 99, 'foto1' => UploadedFile::fake()->image('nova.png')])->assertSessionHasErrors('qt_total');
        Storage::disk('public')->assertExists('fotos_componentes/original.png');
        $this->assertSame('fotos_componentes/original.png', $c->fresh()->foto1);
    }
}
