<?php

namespace Tests\Feature;

use App\Jobs\EnviarEmailNotificacao;
use App\Mail\MensagemUsuarioMail;
use App\Models\Categoria;
use App\Models\Componente;
use App\Models\Pedido;
use App\Models\Proposta;
use App\Models\User;
use App\Services\Notificacoes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class NotificacaoTest extends TestCase
{
    use RefreshDatabase;

    public function test_notifications_are_private_filterable_and_ordered_and_escape_messages(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $admin = User::factory()->create(['tipo' => 1]);
        $service = app(Notificacoes::class);
        $first = $service->registrar($user, 'PRIMEIRA', 'Mensagem do sistema');
        DB::table('notifications')->where('id', $first)->update(['created_at' => now()->subDays(2)]);
        $service->registrar($user, 'SEGUNDA', '<script>alert(1)</script>', $admin);
        $service->registrar($other, 'SEGREDO', 'Somente outro usuário pode ver');

        $this->actingAs($user)->get(route('notificacoes.index'))->assertOk()
            ->assertSeeInOrder(['SEGUNDA', 'PRIMEIRA'])->assertDontSee('SEGREDO')
            ->assertSee('&lt;script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
        $this->get(route('notificacoes.index', ['tipo' => 'sistema']))->assertSee('PRIMEIRA')->assertDontSee('SEGUNDA');
        $this->get(route('notificacoes.index', ['tipo' => 'administrador']))->assertSee('SEGUNDA')->assertDontSee('PRIMEIRA');
        $this->get(route('notificacoes.index', ['ordem' => 'antigas']))->assertSeeInOrder(['PRIMEIRA', 'SEGUNDA']);
        $this->get(route('notificacoes.index', ['tipo' => 'invalido']))->assertSessionHasErrors('tipo');
    }

    public function test_guest_is_redirected_and_email_preference_changes_only_the_authenticated_user(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->get(route('notificacoes.index'))->assertRedirect(route('login'));
        $this->patch(route('notificacoes.preferencia'), ['receber_emails' => 1])->assertRedirect(route('login'));
        $this->actingAs($user)->get(route('notificacoes.index'))->assertOk()->assertSee('Nenhuma notificação por enquanto');
        $this->from(route('notificacoes.index'))->patch(route('notificacoes.preferencia'), ['receber_emails' => 1, 'user_id' => $other->id, 'tipo' => 1])->assertRedirect(route('notificacoes.index'));
        $this->assertTrue($user->fresh()->receber_emails_notificacoes);
        $this->assertFalse($other->fresh()->receber_emails_notificacoes);
        $this->assertSame(0, $user->fresh()->tipo);
        $this->get(route('notificacoes.index'))->assertSee('aria-checked="true"', false);
        $this->patch(route('notificacoes.preferencia'), ['receber_emails' => 0]);
        $this->assertFalse($user->fresh()->receber_emails_notificacoes);
        $this->patch(route('notificacoes.preferencia'), ['receber_emails' => 'sim'])->assertSessionHasErrors('receber_emails');
    }

    public function test_unread_dot_and_divider_follow_only_the_selected_users_visible_messages(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->create(['tipo' => 1]);
        $service = app(Notificacoes::class);
        $visivel = $service->registrar($user, 'AVISO DO SISTEMA', 'Primeira mensagem');
        $filtrada = $service->registrar($user, 'PARECER', 'Segunda mensagem', $admin);
        $doAdmin = $service->registrar($admin, 'NOVO PEDIDO', 'Pedido para avaliação');

        $this->actingAs($user)->get(route('perfil'))->assertSee('data-unread-dot', false);
        $this->get(route('notificacoes.index', ['tipo' => 'sistema']))
            ->assertSee('Mensagem não lida')->assertSee($visivel)->assertDontSee($filtrada);
        $this->assertNull($user->unreadNotifications()->findOrFail($visivel)->read_at);

        $this->patchJson(route('notificacoes.lidas'), ['ids' => [$visivel, $doAdmin]])
            ->assertOk()->assertJson(['tem_nao_lidas' => true]);
        $this->assertNotNull($user->notifications()->findOrFail($visivel)->read_at);
        $this->assertNull($admin->unreadNotifications()->findOrFail($doAdmin)->read_at);
        $this->get(route('notificacoes.index', ['tipo' => 'sistema']))
            ->assertDontSee('Mensagem não lida')->assertSee('data-unread-dot', false);
        $this->patchJson(route('notificacoes.lidas'), ['ids' => [$filtrada]])
            ->assertOk()->assertJson(['tem_nao_lidas' => false]);
        $this->get(route('perfil'))->assertDontSee('data-unread-dot', false);

        $this->actingAs($admin)->get(route('perfil'))->assertSee('data-unread-dot', false);
        $this->get(route('notificacoes.index'))->assertSee('Mensagem não lida');
        $this->patchJson(route('notificacoes.lidas'), ['ids' => [$doAdmin]])
            ->assertOk()->assertJson(['tem_nao_lidas' => false]);
        $this->get(route('notificacoes.index'))->assertDontSee('Mensagem não lida')->assertDontSee('data-unread-dot', false);
    }

    private function order(User $user): Pedido
    {
        $category = Categoria::create(['name' => 'LEDs']);
        $item = Componente::create(['name' => 'LED de teste', 'descricao' => 'LED', 'categoria_id' => $category->id, 'qt_total' => 5, 'qt_disponivel' => 5, 'qt_estragada' => 0]);
        $this->actingAs($user)->withCookie('carrinho', json_encode([$item->id => ['id' => $item->id, 'quantidade' => 2]]))
            ->post(route('pedidos.finalizar'), ['dt_retirada' => today()->toDateString(), 'dt_solic_entrega' => today()->addDays(3)->toDateString(), 'motivo' => 'Aula prática'])->assertSessionHasNoErrors();

        return Pedido::latest('id')->firstOrFail();
    }

    public function test_admin_receives_new_requests_in_the_notifications_page(): void
    {
        Bus::fake([EnviarEmailNotificacao::class]);
        $user = User::factory()->create();
        $admin = User::factory()->create(['tipo' => 1, 'receber_emails_notificacoes' => true]);
        $order = $this->order($user);

        $this->post(route('propostas.store'), ['descricao' => 'Doação de componentes'])->assertSessionHasNoErrors();
        $proposta = Proposta::firstOrFail();
        $this->get(route('notificacoes.index'))->assertDontSee('NOVA PROPOSTA DE DOAÇÃO')->assertDontSee('NOVO PEDIDO');
        $this->actingAs($admin)->get(route('notificacoes.index'))->assertOk()
            ->assertSee('NOVO PEDIDO')->assertSee(route('pedidos.status', $order, false))
            ->assertSee('NOVA PROPOSTA DE DOAÇÃO')->assertSee(route('propostas.status', $proposta, false));
        Bus::assertDispatchedTimes(EnviarEmailNotificacao::class, 2);
    }

    public function test_order_lifecycle_records_real_statuses_without_duplicate_on_failed_transition(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $admin = User::factory()->create(['tipo' => 1]);
        $order = $this->order($user);
        $this->assertSame(1, $user->notifications()->count());
        $this->actingAs($admin)->post(route('pedidos.aprovar', $order))->assertSessionHasNoErrors();
        $this->post(route('pedidos.pronto', $order))->assertSessionHasNoErrors();
        $this->actingAs($user)->get(route('notificacoes.index'))->assertSee('está pronto para retirada')->assertSee(route('pedidos.status', $order, false));
        $this->actingAs($admin)->post(route('pedidos.retirar', $order))->assertSessionHasNoErrors();
        $this->post(route('pedidos.devolver', $order))->assertSessionHasNoErrors();
        $this->assertSame(5, $user->notifications()->count());
        $this->post(route('pedidos.devolver', $order))->assertSessionHasErrors('pedido');
        $this->assertSame(5, $user->notifications()->count());
        Mail::assertNothingSent();
    }

    public function test_denial_and_suggestion_show_real_administrator_and_preserve_stock_rules(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->create(['tipo' => 1, 'name' => 'Leandro de teste']);
        $order = $this->order($user);
        $item = $order->componentes->first();
        $this->actingAs($admin)->post(route('pedidos.sugerir', $order), ['justificativa' => 'Ajustar a quantidade para a aula.', 'componentes' => [['id' => $item->id, 'quantidade' => 3]]])->assertSessionHasNoErrors();
        $this->assertSame(3, $item->fresh()->qt_disponivel);
        $this->post(route('pedidos.reprovar', $order), ['justificativa' => 'Prazo incompatível com a atividade.'])->assertSessionHasNoErrors();
        $this->actingAs($user)->get(route('notificacoes.index'))->assertOk()
            ->assertSee('Laboratorista - Leandro de teste')->assertSee('Ajustar a quantidade para a aula.')
            ->assertSee('JUSTIFICATIVA DA NEGAÇÃO DE PEDIDO')->assertSee('Prazo incompatível com a atividade.');
    }

    public function test_manual_message_is_saved_for_recipient_and_only_admin_can_send(): void
    {
        Mail::fake();
        $admin = User::factory()->create(['tipo' => 1]);
        $user = User::factory()->create();
        $data = ['email' => $user->email, 'assunto' => 'Aviso do laboratório', 'mensagem' => 'Compareça ao laboratório para conferir o material.'];
        $this->actingAs($user)->post(route('mensagens.enviar'), $data)->assertForbidden();
        $this->actingAs($admin)->post(route('mensagens.enviar'), $data)->assertSessionHasNoErrors();
        Mail::assertSent(MensagemUsuarioMail::class, fn ($mail) => $mail->hasTo($user->email));
        $this->actingAs($user)->get(route('notificacoes.index'))->assertSee($data['mensagem']);
        $this->assertSame(0, $admin->notifications()->count());
    }

    public function test_automatic_email_is_opt_in_and_disabling_preference_cancels_queued_delivery(): void
    {
        Bus::fake([EnviarEmailNotificacao::class]);
        Mail::fake();
        $user = User::factory()->create();
        $service = app(Notificacoes::class);
        $service->registrar($user, 'STATUS DO PEDIDO', 'Em análise.');
        Bus::assertNotDispatched(EnviarEmailNotificacao::class);
        $user->receber_emails_notificacoes = true;
        $user->save();
        $id = $service->registrar($user, 'STATUS DO PEDIDO', 'Pronto para retirada.');
        Bus::assertDispatched(EnviarEmailNotificacao::class, fn ($job) => $job->notificationId === $id && $job->connection === 'database' && $job->afterCommit);
        (new EnviarEmailNotificacao($id))->handle();
        Mail::assertSent(MensagemUsuarioMail::class, 1);
        $user->receber_emails_notificacoes = false;
        $user->save();
        (new EnviarEmailNotificacao($id))->handle();
        Mail::assertSent(MensagemUsuarioMail::class, 1);
        $this->assertSame(2, $user->notifications()->count());
    }

    public function test_smtp_failure_does_not_lose_the_internal_message(): void
    {
        $admin = User::factory()->create(['tipo' => 1]);
        $user = User::factory()->create();
        Mail::shouldReceive('to')->once()->andThrow(new \Symfony\Component\Mailer\Exception\TransportException('SMTP indisponível no teste'));
        $this->actingAs($admin)->post(route('mensagens.enviar'), ['email' => $user->email, 'assunto' => 'Recado', 'mensagem' => 'Confira o material separado.'])->assertSessionHasErrors('email');
        $this->assertSame(1, $user->notifications()->count());
        $this->actingAs($user)->get(route('notificacoes.index'))->assertOk()->assertSee('Confira o material separado.');
    }

    public function test_rollback_does_not_leave_a_notification_and_proposal_denial_includes_reason(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->create(['tipo' => 1]);
        try {
            DB::transaction(function () use ($user) {
                app(Notificacoes::class)->registrar($user, 'NÃO CONFIRMADO', 'Não deve aparecer.');
                throw new \RuntimeException('Cancelar transação de teste');
            });
        } catch (\RuntimeException $exception) {
            $this->assertSame('Cancelar transação de teste', $exception->getMessage());
        }
        $this->assertSame(0, $user->notifications()->count());
        $proposal = Proposta::create(['user_id' => $user->id, 'dt_proposta' => now(), 'dt_entrega' => today()->addDay(), 'descricao' => 'Componentes para doação', 'status' => 'Em Análise']);
        $this->actingAs($admin)->patch(route('propostas.rejeitar', $proposal), ['parecer' => 'O laboratório já dispõe deste material.'])->assertSessionHasNoErrors();
        $this->actingAs($user)->get(route('notificacoes.index'))->assertSee('PARECER DA PROPOSTA DE DOAÇÃO')->assertSee('O laboratório já dispõe deste material.');
    }
}
