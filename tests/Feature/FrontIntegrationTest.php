<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Componente;
use App\Models\Pedido;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FrontIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private function item(int $available = 5): Componente
    {
        $category = Categoria::create(['name' => 'Sensores']);

        return Componente::create(['name' => 'Sensor original', 'descricao' => 'Descrição do sensor', 'qt_total' => 5, 'qt_disponivel' => $available, 'qt_estragada' => 0, 'categoria_id' => $category->id]);
    }

    private function order(User $user, Componente $item, bool $active = false): Pedido
    {
        $p = Pedido::create(['user_id' => $user->id, 'tipo' => 0, 'renov' => 0, 'max_renov' => 1, 'status' => $active ? 'Retirado' : 'Devolvido', 'ativo' => $active, 'estoque_reservado' => $active]);
        $p->componentes()->attach($item, ['quantidade' => 2, 'estragado' => false]);

        return $p;
    }

    public function test_original_role_specific_screens_and_real_forms_are_rendered(): void
    {
        $admin = User::factory()->create(['tipo' => 1]);
        $user = User::factory()->create();
        $item = $this->item();
        $this->actingAs($admin)->get(route('carrinho'))->assertOk()->assertSee('reservation-cart', false)->assertDontSee('loan-cart', false)->assertSee(route('pedidos.finalizar'));
        $catalog = $this->get(route('catalogo'))->assertOk()->assertSee('category-manager-list', false)->assertSee('component-create-form', false);
        $doc = new \DOMDocument;
        @$doc->loadHTML($catalog->getContent());
        $xpath = new \DOMXPath($doc);
        $this->assertSame(1, $xpath->query('//button[@form="component-create-form" and @type="submit"]')->length);
        $this->assertSame(1, $xpath->query('//input[@name="fotos[]" and @form="component-create-form"]')->length);
        $this->get(route('users.create'))->assertOk()->assertSee('form-cadastro', false)->assertSee(route('users.store'));
        $this->actingAs($user)->get(route('carrinho'))->assertOk()->assertSee('loan-cart', false)->assertSee('loan-modal', false);
        $this->get(route('catalogo'))->assertOk()->assertSee('common-user-catalog', false)->assertDontSee('component-create-form', false);
        $this->get(route('perfil'))->assertOk()->assertSee('personal-field--full', false)->assertSee($user->name);
    }

    public function test_original_multi_photo_input_saves_uploaded_files_and_rejects_more_than_four(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['tipo' => 1]);
        $item = $this->item();
        $data = ['name' => 'Fotos do front', 'descricao' => 'Fotos enviadas pelo formulário original', 'categoria_id' => $item->categoria_id, 'qt_total' => 3, 'qt_disponivel' => 3, 'qt_estragada' => 0];
        $this->actingAs($admin)->post(route('componente.store'), $data + ['fotos' => [UploadedFile::fake()->image('um.jpg'), UploadedFile::fake()->image('dois.jpg')]])->assertSessionHasNoErrors();
        $saved = Componente::where('name', 'Fotos do front')->firstOrFail();
        Storage::disk('public')->assertExists([$saved->foto1, $saved->foto2]);
        $this->assertNotNull($saved->categoria);
        $this->post(route('componente.store'), $data + ['fotos' => array_map(fn ($n) => UploadedFile::fake()->image('foto'.$n.'.jpg'), range(1, 5))])->assertSessionHasErrors('fotos');
    }

    public function test_user_history_displays_the_catalog_photo_and_falls_back_only_without_photos(): void
    {
        $admin = User::factory()->create(['tipo' => 1]);
        $user = User::factory()->create();
        $item = $this->item();
        $item->update(['foto2' => 'componentes/foto-do-catalogo.jpg']);
        $this->order($user, $item);

        $this->actingAs($admin)->get(route('users.show', $user))
            ->assertOk()
            ->assertSee('<img src="'.$item->fotos[0].'" alt="'.$item->name.'">', false)
            ->assertDontSee('fa-microchip');

        $item->update(['foto2' => null]);
        $this->get(route('users.show', $user))
            ->assertOk()
            ->assertSee('fa-microchip')
            ->assertDontSee('foto-do-catalogo.jpg');
    }

    public function test_four_catalog_photos_are_saved_exposed_and_validated_on_edit(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['tipo' => 1]);
        $item = $this->item();
        $photos = fn ($count) => array_map(fn ($n) => UploadedFile::fake()->image('foto'.$n.'.jpg'), range(1, $count));
        $this->actingAs($admin)->put(route('componente.update', $item), ['fotos' => $photos(4)])
            ->assertSessionHasNoErrors()->assertRedirect(route('catalogo'));
        $item->refresh();
        $this->assertCount(4, $item->fotos);
        foreach (range(1, 4) as $number) {
            Storage::disk('public')->assertExists($item->{'foto'.$number});
            $this->get(route('catalogo'))->assertSee(basename($item->fotos[$number - 1]));
        }
        $before = $item->getAttributes();
        $this->put(route('componente.update', $item), ['fotos' => $photos(5)])->assertSessionHasErrors('fotos');
        $this->assertSame($before, $item->fresh()->getAttributes());
        $this->put(route('componente.update', $item), ['fotos' => [UploadedFile::fake()->create('nao-e-foto.txt')]])
            ->assertSessionHasErrors('fotos.0');
    }

    public function test_manual_registration_is_admin_only_and_does_not_switch_the_admin_session(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->create(['tipo' => 1]);
        $data = ['name' => 'Novo aluno', 'email' => 'novo@aluno.iffar.edu.br', 'password' => 'senha-teste-123', 'cpf' => '000.000.000-00', 'matricula' => '12345', 'tipo' => 1];
        $this->actingAs($user)->post(route('users.store'), $data)->assertForbidden();
        $this->get(route('users.create'))->assertForbidden();
        $this->actingAs($admin)->post(route('users.store'), $data)->assertRedirect(route('users.index'));
        $this->assertDatabaseHas('users', ['email' => $data['email'], 'tipo' => 0]);
        $this->assertAuthenticatedAs($admin);
        $this->post(route('users.store'), $data)->assertSessionHasErrors('email');
    }

    public function test_recreate_order_checks_ownership_and_revalidates_available_stock(): void
    {
        $u = User::factory()->create();
        $other = User::factory()->create();
        $c = $this->item();
        $p = $this->order($u, $c);
        $this->actingAs($other)->post(route('pedidos.refazer', $p))->assertNotFound();
        $r = $this->actingAs($u)->post(route('pedidos.refazer', $p))->assertRedirect(route('carrinho'))->assertCookie('carrinho');
        $cart = json_decode($r->getCookie('carrinho')->getValue(), true);
        $this->assertSame(2, $cart[$c->id]['quantidade']);
        $this->assertSame(5, $c->fresh()->qt_disponivel);
        $c->update(['qt_disponivel' => 1]);
        $this->post(route('pedidos.refazer', $p))->assertSessionHasErrors('carrinho');
        $this->assertDatabaseCount('pedidos', 1);
    }

    public function test_return_modal_saves_its_note_without_overwriting_the_existing_decision(): void
    {
        $u = User::factory()->create();
        $a = User::factory()->create(['tipo' => 1]);
        $c = $this->item(3);
        $p = $this->order($u, $c, true);
        $p->update(['justificativa' => 'Decisão anterior']);
        $this->actingAs($a)->get(route('pedidos.status', $p))->assertOk()->assertSee('return-order-modal', false)->assertSee('observacao_devolucao', false);
        $this->post(route('pedidos.devolver', $p), ['observacao_devolucao' => 'Sem problemas na devolução.'])->assertSessionHasNoErrors();
        $this->assertSame('Sem problemas na devolução.', $p->fresh()->observacao_devolucao);
        $this->assertSame('Decisão anterior', $p->fresh()->justificativa);
        $this->assertSame(5, $c->fresh()->qt_disponivel);
    }

    public function test_category_removal_can_move_components_to_outros_without_deleting_them(): void
    {
        $admin = User::factory()->create(['tipo' => 1]);
        $c = $this->item();
        $source = $c->categoria_id;
        $c->forceFill(['id_categoria' => $source])->save();
        $this->actingAs($admin)->delete(route('categoria.destroy', $source), ['remanejar' => 1])->assertSessionHasNoErrors();
        $outros = Categoria::where('name', 'Outros')->firstOrFail();
        $this->assertDatabaseMissing('categorias', ['id' => $source]);
        $this->assertSame($outros->id, $c->fresh()->categoria_id);
        $this->assertSame($outros->id, $c->fresh()->id_categoria);
        $this->assertSame(5, $c->fresh()->qt_disponivel);
        $this->delete(route('categoria.destroy', $outros), ['remanejar' => 1])->assertSessionHasErrors('categoria');
    }

    public function test_common_filters_include_history_and_preserve_order_ownership(): void
    {
        $u = User::factory()->create();
        $other = User::factory()->create();
        $c = $this->item();
        $mine = $this->order($u, $c);
        $theirs = $this->order($other, $c);
        $theirs->update(['status' => 'Negado']);
        $this->actingAs($u)->get(route('pedidos.index', ['filtro' => 'returned']))->assertOk()->assertSee('Devolvido')->assertDontSee('Negado');
        $this->get(route('pedidos.index', ['filtro' => 'active']))->assertOk()->assertSee('Nenhum pedido');
        $this->get(route('pedidos.status', $mine))->assertOk()->assertSee('common-order-detail-card', false)->assertSee(route('pedidos.refazer', $mine));
    }

    public function test_demo_accounts_are_opt_in_local_only_and_do_not_overwrite_existing_users(): void
    {
        try {
            $this->seed(DemoSeeder::class);
            $this->fail('Contas de demonstração não podem ser criadas fora de local.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('APP_ENV=local', $e->getMessage());
        }
        $this->assertDatabaseCount('users', 0);
        $this->app->instance('env', 'local');
        $this->seed(DemoSeeder::class);
        $this->assertDatabaseHas('users', ['email' => 'admin@example.test', 'tipo' => 1]);
        $this->assertDatabaseHas('users', ['email' => 'aluno@example.test', 'tipo' => 0]);
        $admin = User::where('email', 'admin@example.test')->firstOrFail();
        $admin->update(['name' => 'Nome preservado']);
        $this->seed(DemoSeeder::class);
        $this->assertDatabaseCount('users', 2);
        $this->assertSame('Nome preservado', $admin->fresh()->name);
    }
}
