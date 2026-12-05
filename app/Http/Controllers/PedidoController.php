<?php

namespace App\Http\Controllers;

use App\Models\Componente;
use App\Models\Pedido;
use App\Models\User;
use App\Services\Carrinho;
use App\Services\Notificacoes;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PedidoController extends Controller
{
    public function finalizarPedido(Request $request, Carrinho $cart)
    {
        $user = $request->user();
        $dados = $request->validate([
            'dt_retirada' => ['nullable', 'date', 'after_or_equal:today'],
            'dt_solic_entrega' => ['nullable', 'date', 'after_or_equal:dt_retirada'],
            'motivo' => ['nullable', 'string', 'max:300'],
        ]);
        if ((int) $user->tipo === 0) {
            $request->validate(['dt_retirada' => 'required|date|after_or_equal:today', 'dt_solic_entrega' => 'required|date|after_or_equal:dt_retirada', 'motivo' => 'required|string|max:300']);
        }
        $itens = $cart->itens($request);
        if (! $itens) {
            throw ValidationException::withMessages(['carrinho' => 'O carrinho está vazio.']);
        }
        DB::transaction(function () use ($user, $itens, $dados, $cart) {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            if (Pedido::where('user_id', $user->id)->where('ativo', 1)->count() >= 3) {
                throw ValidationException::withMessages(['limite' => 'Você já possui 3 pedidos ativos.']);
            }
            $componentes = Componente::whereIn('id', array_keys($itens))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            if ($componentes->count() !== count($itens)) {
                throw ValidationException::withMessages(['carrinho' => 'Um componente foi removido. Atualize o carrinho.']);
            }
            foreach ($itens as $item) {
                $cart->validar($componentes[$item['id']], $item['quantidade']);
            }
            $pedido = Pedido::create(array_merge($dados, [
                'dt_solicitacao' => now()->toDateString(), 'renov' => 0, 'max_renov' => 1,
                'ativo' => 1, 'tipo' => $user->tipo, 'user_id' => $user->id,
                'status' => (int) $user->tipo === 1 ? 'Pronto para Retirada' : 'Em Análise',
                'estoque_reservado' => true,
            ]));
            foreach ($itens as $item) {
                $pedido->componentes()->attach($item['id'], ['quantidade' => $item['quantidade'], 'estragado' => false]);
                $componentes[$item['id']]->decrement('qt_disponivel', $item['quantidade']);
            }
            $notificacoes = app(Notificacoes::class);
            $notificacoes->pedido($pedido);
            if ((int) $user->tipo === 0) {
                $notificacoes->avisarAdministradores(
                    'NOVO PEDIDO',
                    $user->name.' enviou o pedido #'.$pedido->id.' para avaliação.',
                    route('pedidos.status', $pedido, false)
                );
            }
        });
        cookie()->queue(cookie()->forget('carrinho'));

        return redirect()->route((int) $user->tipo === 1 ? 'reservas' : 'pedidos.index')->with('success', 'Solicitação realizada com sucesso!');
    }

    public function index()
    {
        $query = Pedido::with(['componentes', 'usuario']);
        if ((int) Auth::user()->tipo === 1) {
            $query->where('tipo', 0);
        } else {
            $query->where('user_id', Auth::id());
        }
        $pedidos = $this->listar($query);

        return view((int) Auth::user()->tipo === 1 ? 'pedidos' : 'meus_pedidos', compact('pedidos'));
    }

    public function verStatus(Request $request, $id)
    {
        $pedido = Pedido::with(['componentes', 'usuario'])->findOrFail($id);
        abort_unless((int) Auth::user()->tipo === 1 || $pedido->user_id === Auth::id(), 403);

        return view((int) Auth::user()->tipo === 1 ? 'pedido_detalhes' : 'meu_pedido_detalhes', compact('pedido'));
    }

    public function aprovar($id)
    {
        return $this->transicao($id, ['Em Análise'], 'Em Separação');
    }

    public function reprovar(Request $request, $id)
    {
        $dados = $request->validate(['justificativa' => 'required|string|max:400']);

        return $this->encerrar($id, 'Negado', false, $dados['justificativa']);
    }

    public function sugerir(Request $request, $id)
    {
        $dados = $request->validate(['justificativa' => 'required|string|max:400', 'componentes' => 'required|array|min:1', 'componentes.*.id' => 'required|integer|distinct', 'componentes.*.quantidade' => 'required|integer|min:1']);
        DB::transaction(function () use ($id, $dados) {
            $pedido = Pedido::lockForUpdate()->findOrFail($id);
            $this->validarEstado($pedido, ['Em Análise', 'Sugestão em aberto']);
            if (! $pedido->estoque_reservado) {
                throw ValidationException::withMessages(['estoque' => 'Confira o estoque deste pedido antes de sugerir alterações.']);
            }
            $originais = $pedido->componentes()->orderBy('componentes.id')->lockForUpdate()->get()->keyBy('id');
            $novos = collect($dados['componentes'])->keyBy('id');
            foreach ($novos as $item) {
                if (! isset($originais[$item['id']])) {
                    throw ValidationException::withMessages(['componentes' => 'Sugira quantidades apenas para os componentes deste pedido.']);
                }
                $componente = $originais[$item['id']];
                if ($item['quantidade'] > $componente->pivot->quantidade + $componente->qt_disponivel) {
                    throw ValidationException::withMessages(['componentes' => 'Quantidade sugerida acima do estoque disponível de '.$componente->name.'.']);
                }
            }
            $pedido->componentes_sugeridos = $novos->values()->all();
            $pedido->update(['status' => 'Sugestão em aberto', 'justificativa' => $dados['justificativa'], 'avaliador_id' => Auth::id(), 'dt_avaliacao' => today()]);
            app(Notificacoes::class)->pedido($pedido, Auth::user());
        });

        return back()->with('success', 'Sugestão enviada.');
    }

    public function aceitarSugestao($id)
    {
        DB::transaction(function () use ($id) {
            $pedido = Pedido::lockForUpdate()->findOrFail($id);
            abort_unless($pedido->user_id === Auth::id(), 403);
            $this->validarEstado($pedido, ['Sugestão em aberto']);
            // Sugestões anteriores a esta atualização já alteravam os itens ao serem enviadas.
            if ($pedido->componentes_sugeridos !== null) {
                if (! $pedido->estoque_reservado) {
                    throw ValidationException::withMessages(['estoque' => 'O estoque deste pedido precisa ser conferido.']);
                }
                $originais = $pedido->componentes()->orderBy('componentes.id')->lockForUpdate()->get()->keyBy('id');
                $novos = collect($pedido->componentes_sugeridos)->keyBy('id');
                foreach ($novos as $item) {
                    $componente = $originais->get($item['id']);
                    if (! $componente || $item['quantidade'] > $componente->pivot->quantidade + $componente->qt_disponivel) {
                        throw ValidationException::withMessages(['componentes' => 'O estoque mudou. Solicite uma nova sugestão ao administrador.']);
                    }
                }
                foreach ($originais as $componente) {
                    $novaQuantidade = $novos[$componente->id]['quantidade'] ?? 0;
                    $componente->increment('qt_disponivel', $componente->pivot->quantidade - $novaQuantidade);
                }
                $pedido->componentes()->sync($novos->mapWithKeys(fn ($item) => [$item['id'] => ['quantidade' => $item['quantidade'], 'estragado' => false]])->all());
                $pedido->componentes_sugeridos = null;
            }
            $pedido->status = 'Em Separação';
            $pedido->save();
            app(Notificacoes::class)->pedido($pedido);
        });

        return back()->with('success', 'Sugestão aceita. Quantidades atualizadas.');
    }

    public function recusarSugestao($id)
    {
        return $this->encerrar($id, 'Cancelado', false, null, true, ['Sugestão em aberto']);
    }

    public function cancelar($id)
    {
        return $this->encerrar($id, 'Cancelado', false, null, true, ['Em Análise', 'Sugestão em aberto']);
    }

    public function historico()
    {
        $pedidos = $this->listar(Pedido::with(['componentes', 'usuario'])->where('user_id', Auth::id())->where('ativo', 0));

        return view('meus_pedidos', compact('pedidos'));
    }

    public function devolver(Request $request, $id)
    {
        $request->validate(['estragado' => 'sometimes|array', 'estragado.*' => 'in:1', 'observacao_devolucao' => 'nullable|string|max:400']);

        return $this->encerrar($id, 'Devolvido', true);
    }

    public function devolvidos()
    {
        $pedidos = $this->listar(Pedido::with(['componentes', 'usuario'])->where('status', 'Devolvido'));

        return view('pedidos', compact('pedidos'));
    }

    public function detalheDevolvido($id)
    {
        $pedido = Pedido::with(['componentes', 'usuario'])->where('status', 'Devolvido')->findOrFail($id);

        return view('pedido_detalhes', compact('pedido'));
    }

    public function refazer(Request $request, Carrinho $cart, $id)
    {
        $pedido = Pedido::with('componentes')->where('user_id', Auth::id())->findOrFail($id);
        abort_if($pedido->ativo, 422);
        $itens = [];
        foreach ($pedido->componentes as $componente) {
            $cart->validar($componente, $componente->pivot->quantidade);
            $itens[$componente->id] = ['id' => $componente->id, 'quantidade' => $componente->pivot->quantidade];
        }
        if (! $itens) {
            throw ValidationException::withMessages(['carrinho' => 'Este pedido não possui componentes disponíveis.']);
        }
        $cart->salvar($itens);

        return redirect()->route('carrinho')->with('success', 'Itens copiados para o carrinho. Confira as datas antes de solicitar.');
    }

    public function renovar($id)
    {
        DB::transaction(function () use ($id) {
            $pedido = Pedido::where('user_id', Auth::id())->lockForUpdate()->findOrFail($id);
            if (! $pedido->ativo || $pedido->status !== 'Retirado' || ! $pedido->dt_entrega || $pedido->renov >= ($pedido->max_renov ?? 1)) {
                throw ValidationException::withMessages(['renovar' => 'Não é possível renovar este pedido.']);
            }
            $pedido->update(['renov' => $pedido->renov + 1, 'dt_entrega' => Carbon::parse($pedido->dt_entrega)->addDays(7)]);
            app(Notificacoes::class)->pedido($pedido, null, true);
        });

        return back()->with('success', 'Prazo renovado.');
    }

    public function reservas()
    {
        $reservas = $this->listar(Pedido::with(['componentes', 'usuario'])->where('user_id', Auth::id())->where('tipo', 1));

        return view('reservas', compact('reservas'));
    }

    public function devolverReserva(Request $request, $id)
    {
        $pedido = Pedido::findOrFail($id);
        abort_unless($pedido->user_id === Auth::id() && (int) $pedido->tipo === 1, 403);

        return $this->encerrar($id, 'Devolvido', true, null, true, ['Pronto para Retirada', 'Retirado']);
    }

    public function pronto($id)
    {
        return $this->transicao($id, ['Em Separação'], 'Pronto para Retirada');
    }

    public function retirar($id)
    {
        return $this->transicao($id, ['Pronto para Retirada'], 'Retirado');
    }

    public function conferirEstoque(Request $request, $id)
    {
        $dados = $request->validate(['ja_descontado' => 'required|boolean']);
        DB::transaction(function () use ($id, $dados) {
            $pedido = Pedido::lockForUpdate()->findOrFail($id);
            if (! $pedido->ativo || $pedido->estoque_reservado) {
                throw ValidationException::withMessages(['estoque' => 'Este pedido não precisa de conferência.']);
            }
            $componentes = $pedido->componentes()->orderBy('componentes.id')->lockForUpdate()->get();
            if ($componentes->isEmpty()) {
                throw ValidationException::withMessages(['estoque' => 'Este pedido não possui componentes para conferir.']);
            }
            foreach ($componentes as $componente) {
                $qtd = $componente->pivot->quantidade;
                $outros = $componente->pedidos()->where('ativo', 1)->where('estoque_reservado', 1)->sum('pedido_componentes.quantidade');
                if ($qtd < 1 || (! $dados['ja_descontado'] && $qtd > $componente->qt_disponivel) || ($dados['ja_descontado'] && $componente->qt_disponivel + $componente->qt_estragada + $outros + $qtd > $componente->qt_total)) {
                    throw ValidationException::withMessages(['estoque' => 'Confira as quantidades de '.$componente->name.' antes de confirmar.']);
                }
            }
            if (! $dados['ja_descontado']) {
                foreach ($componentes as $componente) {
                    $componente->decrement('qt_disponivel', $componente->pivot->quantidade);
                }
            }
            $pedido->update(['estoque_reservado' => true, 'estoque_conferido_por' => Auth::id(), 'estoque_conferido_em' => now()]);
        });

        return back()->with('success', 'Conferência registrada. O pedido pode seguir o fluxo normal.');
    }

    private function listar($query)
    {
        return $query->when(request('filtro') === 'active', fn ($q) => $q->where('ativo', 1))->when(request('filtro') === 'returned', fn ($q) => $q->where('status', 'Devolvido'))->when(request('filtro') === 'denied', fn ($q) => $q->where('status', 'Negado'))->when(request('status'), fn ($q, $status) => $q->where('status', $status))
            ->when(request('ordem') === 'name', fn ($q) => $q->orderBy(User::select('name')->whereColumn('users.id', 'pedidos.user_id')))
            ->orderBy('dt_solicitacao', request('ordem') === 'oldest' ? 'asc' : 'desc')
            ->orderBy('id', request('ordem') === 'oldest' ? 'asc' : 'desc')->paginate(12)->withQueryString();
    }

    private function validarEstado(Pedido $pedido, array $permitidos): void
    {
        if (! $pedido->ativo || ! in_array($pedido->status, $permitidos)) {
            throw ValidationException::withMessages(['pedido' => 'Esta ação não é permitida no status atual do pedido. Atualize a página.']);
        }
    }

    private function transicao($id, array $origens, string $destino, bool $proprio = false)
    {
        DB::transaction(function () use ($id, $origens, $destino, $proprio) {
            $pedido = Pedido::lockForUpdate()->findOrFail($id);
            abort_unless($proprio ? $pedido->user_id === Auth::id() : (int) Auth::user()->tipo === 1, 403);
            $this->validarEstado($pedido, $origens);
            $dados = ['status' => $destino];
            if (! $proprio) {
                $dados += ['avaliador_id' => Auth::id(), 'dt_avaliacao' => today()];
            }
            if ($destino === 'Retirado') {
                $dados['dt_entrega'] = $pedido->dt_solic_entrega ?? today()->addDays(7);
            }
            $pedido->update($dados);
            app(Notificacoes::class)->pedido($pedido, Auth::user());
        });

        return back()->with('success', 'Status atualizado.');
    }

    private function encerrar($id, string $status, bool $devolucao, ?string $justificativa = null, bool $proprio = false, ?array $origens = null)
    {
        DB::transaction(function () use ($id, $status, $devolucao, $justificativa, $proprio, $origens) {
            $pedido = Pedido::lockForUpdate()->findOrFail($id);
            abort_unless($proprio ? $pedido->user_id === Auth::id() : (int) Auth::user()->tipo === 1, 403);
            $permitidos = $origens ?? ($devolucao ? ['Retirado'] : ['Em Análise', 'Sugestão em aberto']);
            $this->validarEstado($pedido, $permitidos);
            $componentes = $pedido->componentes()->orderBy('componentes.id')->lockForUpdate()->get();
            // Old records were not consistently deducted: never invent stock for them.
            if (! $pedido->estoque_reservado) {
                throw ValidationException::withMessages(['estoque' => 'Pedido anterior à correção: confira o estoque antes de encerrar.']);
            }
            foreach ($componentes as $componente) {
                $estragado = $devolucao && request()->boolean('estragado.'.$componente->id);
                $componente->increment($estragado ? 'qt_estragada' : 'qt_disponivel', $componente->pivot->quantidade);
                $pedido->componentes()->updateExistingPivot($componente->id, ['estragado' => $estragado]);
            }
            $pedido->update(['status' => $status, 'ativo' => false, 'estoque_reservado' => false, 'justificativa' => $justificativa ?? $pedido->justificativa, 'observacao_devolucao' => $devolucao ? request('observacao_devolucao') : $pedido->observacao_devolucao]);
            app(Notificacoes::class)->pedido($pedido, Auth::user());
        });

        return back()->with('success', 'Pedido atualizado com sucesso.');
    }
}
