<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Componente;
use App\Models\Pedido;
use App\Models\Proposta;
use App\Models\User;
use App\Services\Notificacoes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RelatorioTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_is_admin_only_and_counts_real_usage_within_period(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-06-12 14:00:00'));
        $user = User::factory()->create();
        $admin = User::factory()->create(['tipo' => 1]);
        $periodo = ['inicio' => '2026-06-10', 'fim' => '2026-06-12'];
        $url = route('relatorios.index', $periodo);

        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs($user)->get($url)->assertForbidden();

        $category = Categoria::create(['name' => 'Sensores']);
        $item = Componente::create([
            'name' => 'Sensor de luz', 'descricao' => 'Sensor', 'categoria_id' => $category->id,
            'qt_total' => 20, 'qt_disponivel' => 20, 'qt_estragada' => 0,
        ]);
        $dados = ['tipo' => 0, 'user_id' => $user->id, 'ativo' => 1, 'renov' => 0, 'status' => 'Retirado'];
        $pedido = Pedido::create($dados + ['dt_solicitacao' => '2026-06-10']);
        $fora = Pedido::create($dados + ['dt_solicitacao' => '2026-06-09']);
        $pendente = Pedido::create(array_replace($dados, ['dt_solicitacao' => '2026-06-12', 'status' => 'Em Análise']));
        $pedido->componentes()->attach($item->id, ['quantidade' => 2]);
        $fora->componentes()->attach($item->id, ['quantidade' => 7]);
        $pendente->componentes()->attach($item->id, ['quantidade' => 4]);

        $proposta = Proposta::create(['user_id' => $user->id, 'dt_proposta' => now(), 'descricao' => 'Doação', 'status' => 'Em Análise']);
        app(Notificacoes::class)->registrar($user, 'RENOVAÇÃO DO PEDIDO', 'Renovação registrada no período');

        $this->actingAs($admin)->get(route('relatorios.index'))->assertOk()->assertSee('GERAR RELATÓRIO');
        $this->get($url)->assertOk()
            ->assertSee('Relatório de 10/06/2026 a 12/06/2026')
            ->assertSee(route('pedidos.status', $pedido))
            ->assertSee(route('pedidos.status', $pendente))
            ->assertDontSee(route('pedidos.status', $fora))
            ->assertSee(route('propostas.status', $proposta))
            ->assertSee('Renovação registrada no período')
            ->assertViewHas('componentes', fn ($itens) => (int) $itens->first()->unidades === 2);
        $this->get(route('relatorios.index', ['inicio' => '2026-06-12', 'fim' => '2026-06-10']))
            ->assertSessionHasErrors('fim');
    }
}