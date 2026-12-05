<?php
namespace Tests\Feature;
use App\Models\User;
use App\Models\Proposta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
class ComunidadeTest extends TestCase {
    use RefreshDatabase;
    public function test_contact_page_keeps_actual_administrator_and_not_prototype_people(): void {
        $user=User::factory()->create();
        $admin=User::factory()->create(['tipo'=>1,'name'=>'Leandro de Cristo','email'=>'leandro@example.test']);
        $this->actingAs($user)->get(route('users.adms'))->assertOk()->assertSee('Contate-nos')
            ->assertSee('Leandro de Cristo')->assertSee('mailto:leandro@example.test',false)
            ->assertDontSee('Antonio Gomes')->assertDontSee('Leandro Moreira')->assertSee('menu-sidebar',false);
    }
    public function test_donation_form_saves_three_images_and_damaged_state_without_inventing_delivery_date(): void {
        Storage::fake('public');$user=User::factory()->create();$other=User::factory()->create();
        $this->actingAs($user)->get(route('propostas.index'))->assertOk()->assertSee('donation-form',false)->assertSee('maxlength="200"',false);
        $this->post(route('propostas.store'),['descricao'=>'Três sensores para aulas práticas.','danificado'=>1,'user_id'=>$other->id,'fotos'=>array_map(fn($i)=>UploadedFile::fake()->image('foto'.$i.'.jpg'),range(1,3))])->assertSessionHasNoErrors()->assertRedirect(route('propostas.index'));
        $p=Proposta::firstOrFail();$this->assertSame($user->id,$p->user_id);$this->assertTrue($p->danificado);$this->assertNull($p->dt_entrega);$this->assertCount(3,$p->fotos);
        Storage::disk('public')->assertExists(array_merge([$p->foto],$p->fotos_adicionais));
        $this->get(route('propostas.index'))->assertSee('SEM COMENTÁRIOS AINDA')->assertSee('VER PROPOSTA');
        $this->get(route('propostas.status',$p))->assertOk()->assertSee('A combinar com o laboratório');
        $this->actingAs($other)->get(route('propostas.status',$p))->assertForbidden();
        $this->delete(route('propostas.destroy',$p))->assertForbidden();
        $this->actingAs($user)->delete(route('propostas.destroy',$p))->assertRedirect(route('propostas.index'));
        Storage::disk('public')->assertMissing(array_merge([$p->foto],$p->fotos_adicionais));
    }
    public function test_donation_validation_rejects_excess_photos_long_description_and_invalid_damage(): void {
        Storage::fake('public');$user=User::factory()->create();
        $this->actingAs($user)->post(route('propostas.store'),['descricao'=>'Teste','fotos'=>array_map(fn($i)=>UploadedFile::fake()->image('foto'.$i.'.jpg'),range(1,4))])->assertSessionHasErrors('fotos');
        $this->post(route('propostas.store'),['descricao'=>str_repeat('a',201),'danificado'=>'invalido'])->assertSessionHasErrors(['descricao','danificado']);
        $this->post(route('propostas.store'),['descricao'=>'Teste','fotos'=>[UploadedFile::fake()->create('arquivo.txt')]])->assertSessionHasErrors('fotos.0');
        $this->assertDatabaseCount('propostas',0);
    }
    public function test_admin_can_see_all_new_photos_and_leave_comment_visible_to_owner(): void {
        $user=User::factory()->create();$admin=User::factory()->create(['tipo'=>1]);
        $p=Proposta::create(['user_id'=>$user->id,'dt_proposta'=>now(),'descricao'=>'Placa quebrada','danificado'=>true,'foto'=>'primeira.jpg','fotos_adicionais'=>['segunda.jpg','terceira.jpg'],'status'=>'Em Análise']);
        $this->actingAs($admin)->get(route('propostas.index'))->assertOk()
            ->assertDontSee('Propor doação')->assertSee('VER PROPOSTA');
        $this->get(route('propostas.create'))->assertDontSee('donation-form', false);
        $this->post(route('propostas.store'), ['descricao' => 'Proposta administrativa'])->assertForbidden();
        $this->actingAs($admin)->get(route('propostas.status',$p))->assertOk()->assertSee('segunda.jpg')->assertSee('terceira.jpg')->assertSee('O componente está danificado?')->assertSee('is-active', false)->assertSee('proposta-rejeitar', false);
        $this->patch(route('propostas.aprovar',$p),['parecer'=>'Podemos utilizar nas aulas.'])->assertSessionHasNoErrors();
        $this->patch(route('propostas.rejeitar', $p))->assertSessionHasErrors('proposta');
        $outra = Proposta::create(['user_id' => $user->id, 'descricao' => 'Cabos',
            'status' => 'Em Análise', 'dt_proposta' => now()]);
        $this->patch(route('propostas.rejeitar', $outra))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('propostas', ['id' => $outra->id, 'status' => 'Rejeitada', 'parecer' => null]);
        $this->actingAs($user)->get(route('propostas.index'))->assertSee('APROVADA')->assertSee($admin->name)->assertSee('Podemos utilizar nas aulas.');
        $this->get(route('propostas.status', $p))->assertOk()
            ->assertSee('DELETAR PROPOSTA')->assertSee('disabled', false)
            ->assertDontSee('VER PROPOSTA')->assertSee($admin->name);
        $this->delete(route('propostas.destroy', $p))->assertSessionHasErrors('proposta');
        $this->assertModelExists($p);
    }
}
