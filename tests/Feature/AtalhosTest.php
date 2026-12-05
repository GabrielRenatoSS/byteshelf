<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AtalhosTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_prioritizes_visited_pages_and_fills_four_shortcuts(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('home'))
            ->assertOk()
            ->assertSeeInOrder(['Consulte seus pedidos', 'Explore o catálogo', 'Confira seus prazos', 'Veja suas notificações'])
            ->assertSee('Tem certeza que deseja sair da conta?');

        $this->get(route('regulamento.show'))->assertOk();
        $this->get(route('notificacoes.index'))->assertOk();
        $this->get(route('notificacoes.index'))->assertOk();

        $this->get(route('home'))
            ->assertSeeInOrder(['Veja suas notificações', 'Leia o regulamento', 'Consulte seus pedidos', 'Explore o catálogo'])
            ->assertDontSee('Confira seus prazos')
            ->assertDontSee('Cadastre novos usuários');
    }
}
