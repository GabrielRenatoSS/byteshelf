<?php
namespace Tests\Feature;
use App\Models\User;
use App\Models\Pedido;
use App\Models\PeriodoCalendario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class PrazoTest extends TestCase {
    use RefreshDatabase;
    public function test_calendar_shows_only_own_deadlines_and_renewal_moves_the_date(): void {
        $user=User::factory()->create();$other=User::factory()->create();
        $date=today()->addDays(2);
        $order=Pedido::create(['user_id'=>$user->id,'tipo'=>0,'status'=>'Retirado','ativo'=>1,'renov'=>0,'max_renov'=>1,'dt_entrega'=>$date->toDateString()]);
        Pedido::create(['user_id'=>$other->id,'tipo'=>0,'status'=>'Retirado','ativo'=>1,'renov'=>0,'max_renov'=>1,'dt_entrega'=>$date->toDateString()]);
        $this->actingAs($user)->get(route('prazos.index',['ano'=>$date->year]))->assertOk()->assertSee('Devolução do pedido #'.$order->id)->assertDontSee('Devolução do pedido #'.($order->id+1));
        $this->post(route('pedidos.renovar',$order))->assertSessionHasNoErrors();
        $this->assertSame($date->copy()->addDays(7)->toDateString(),\Carbon\Carbon::parse($order->fresh()->dt_entrega)->toDateString());
        $this->get(route('prazos.index',['ano'=>$date->year]))->assertSee('data-day="'.$date->copy()->addDays(7)->toDateString().'"',false);
    }
    public function test_only_admin_manages_real_holidays_and_vacations(): void {
        $user=User::factory()->create();$admin=User::factory()->create(['tipo'=>1]);
        $data=['titulo'=>'Férias do laboratório','tipo'=>'ferias','inicio'=>'2026-12-20','fim'=>'2027-01-10'];
        $this->actingAs($user)->post(route('prazos.periodos.store'),$data)->assertForbidden();
        $this->actingAs($admin)->post(route('prazos.periodos.store'),$data)->assertSessionHasNoErrors();
        $period=PeriodoCalendario::firstOrFail();
        $this->actingAs($user)->get(route('prazos.index',['ano'=>2026]))->assertDontSee('Férias do laboratório')->assertDontSee('vacation',false)->assertDontSee('Gerenciar férias e feriados');
        $this->get(route('prazos.index',['ano'=>2027]))->assertDontSee('Férias do laboratório');
        $this->put(route('prazos.periodos.update',$period),$data)->assertForbidden();
        $this->actingAs($admin)->put(route('prazos.periodos.update',$period),['titulo'=>'Feriado local','tipo'=>'feriado','inicio'=>'2026-12-25','fim'=>'2026-12-25'])->assertSessionHasNoErrors();
        $this->get(route('prazos.index',['ano'=>2026]))->assertSee('Feriado local');
        $this->delete(route('prazos.periodos.destroy',$period))->assertSessionHasNoErrors();
        $this->assertSoftDeleted('periodos_calendario',['id'=>$period->id]);
    }
    public function test_calendar_sorting_and_dates_are_validated(): void {
        $admin=User::factory()->create(['tipo'=>1]);
        foreach([1,12] as $month) PeriodoCalendario::create(['titulo'=>'Feriado '.$month,'tipo'=>'feriado','inicio'=>"2025-$month-01",'fim'=>"2025-$month-01",'criado_por'=>$admin->id]);
        $this->actingAs($admin)->get(route('prazos.index',['ano'=>2025]))->assertOk()->assertSeeInOrder(['Dezembro / 2025','Janeiro / 2025']);
        $this->get(route('prazos.index',['ano'=>2025,'ordem'=>'antigas']))->assertSeeInOrder(['Janeiro / 2025','Dezembro / 2025']);
        $this->post(route('prazos.periodos.store'),['titulo'=>'Inválido','tipo'=>'feriado','inicio'=>'abc','fim'=>'abc'])->assertSessionHasErrors('inicio');
        $this->get(route('prazos.index',['ano'=>9999]))->assertSessionHasErrors('ano');
    }
    public function test_calendar_shows_pickup_and_return_on_the_requested_dates(): void {
        $user = User::factory()->create();
        $pedido = Pedido::create([
            'user_id' => $user->id, 'tipo' => 0, 'status' => 'Em Análise', 'ativo' => 1, 'renov' => 0, 'max_renov' => 1,
            'dt_retirada' => '2027-02-08', 'dt_solic_entrega' => '2027-02-15',
        ]);

        $response = $this->actingAs($user)->get(route('prazos.index', ['ano' => 2027, 'mes' => 2]))
            ->assertOk()->assertViewHas('calendarios');
        $dias = collect($response->viewData('calendarios')[0]['dias'])->keyBy('data');
        $this->assertSame('Previsão de pronto para retirada do pedido #'.$pedido->id, $dias['2027-02-08']['eventos'][0]['texto']);
        $this->assertSame('Devolução prevista do pedido #'.$pedido->id, $dias['2027-02-15']['eventos'][0]['texto']);
        $link = $dias['2027-02-15']['eventos'][0]['link'];
        $this->get($link)->assertOk()->assertSee('aria-label="Voltar para prazos"', false)
            ->assertSee(e(route('prazos.index', ['ano' => 2027, 'mes' => 2])), false);
        $this->get(route('pedidos.status', $pedido))->assertOk()
            ->assertSee('aria-label="Voltar para meus pedidos"', false);
    }

    public function test_today_uses_sao_paulo_and_stays_marked_when_a_deadline_overlaps(): void {
        $this->travelTo(\Carbon\Carbon::parse('2026-12-03 01:30:00', 'UTC'));
        $user = User::factory()->create();
        Pedido::create([
            'user_id' => $user->id, 'tipo' => 0, 'status' => 'Em Análise', 'ativo' => 1, 'renov' => 0,
            'dt_retirada' => '2026-12-02', 'dt_solic_entrega' => '2026-12-02',
        ]);

        $this->actingAs($user)->get(route('prazos.index'))->assertOk()
            ->assertSee('current pickup due multiple-events', false)
            ->assertSee('id="prazo-hoje" aria-current="date"  data-day="2026-12-02"', false);
    }

    public function test_guests_cannot_access_calendar(): void {
        $this->get(route('prazos.index'))->assertRedirect(route('login'));
    }
    public function test_month_and_year_are_selected_in_the_blue_calendar_tab(): void {
        $user=User::factory()->create();
        $this->actingAs($user)->get(route('prazos.index',['ano'=>2028,'mes'=>2]))->assertOk()
            ->assertSee('Fevereiro / 2028')->assertSee('29/02/2028')
            ->assertSee('class="deadline-period-form"',false)->assertDontSee('class="deadline-year"',false)
            ->assertSee('type="number" name="ano"',false)
            ->assertDontSee('data-year-choice=', false)
            ->assertDontSee('Março / 2028');
        $this->get(route('prazos.index',['ano'=>2027,'mes'=>2]))->assertOk()->assertDontSee('29/02/2027');
        $this->get(route('prazos.index',['mes'=>13]))->assertSessionHasErrors('mes');
    }
}
