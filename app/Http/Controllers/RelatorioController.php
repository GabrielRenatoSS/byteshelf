<?php

namespace App\Http\Controllers;

use App\Models\Pedido;
use App\Models\Proposta;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;

class RelatorioController extends Controller
{
    public function index(Request $request)
    {
        if (! $request->hasAny(['inicio', 'fim'])) {
            return view('relatorios');
        }

        $datas = $request->validate([
            'inicio' => ['required', 'date_format:Y-m-d'],
            'fim' => ['required', 'date_format:Y-m-d', 'after_or_equal:inicio'],
        ]);

        $inicio = CarbonImmutable::parse($datas['inicio'], 'America/Sao_Paulo');
        $fim = CarbonImmutable::parse($datas['fim'], 'America/Sao_Paulo');
        $inicioTimestamp = $inicio->setTimezone(config('app.timezone'));
        $limiteTimestamp = $fim->addDay()->setTimezone(config('app.timezone'));

        $pedidosPeriodo = Pedido::query()->where(function ($query) use ($datas, $inicioTimestamp, $limiteTimestamp) {
            $query->whereBetween('dt_solicitacao', [$datas['inicio'], $datas['fim']])
                ->orWhere(function ($legados) use ($inicioTimestamp, $limiteTimestamp) {
                    $legados->whereNull('dt_solicitacao')
                        ->where('created_at', '>=', $inicioTimestamp)
                        ->where('created_at', '<', $limiteTimestamp);
                });
        });

        $pedidos = (clone $pedidosPeriodo)->with(['usuario', 'componentes'])
            ->orderByDesc('dt_solicitacao')->orderByDesc('id')
            ->paginate(15, ['*'], 'pagina_pedidos')->withQueryString();

        $emprestimos = (clone $pedidosPeriodo)->where('tipo', 0)
            ->whereIn('status', ['Retirado', 'Devolvido'])->count();

        $propostas = Proposta::with('user')->where('dt_proposta', '>=', $inicioTimestamp)
            ->where('dt_proposta', '<', $limiteTimestamp)->orderByDesc('dt_proposta')->orderByDesc('id')
            ->paginate(15, ['*'], 'pagina_propostas')->withQueryString();

        $renovacoes = DatabaseNotification::where('data->titulo', 'RENOVAÇÃO DO PEDIDO')
            ->where('notifiable_type', (new User)->getMorphClass())
            ->where('created_at', '>=', $inicioTimestamp)->where('created_at', '<', $limiteTimestamp)
            ->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(15, ['*'], 'pagina_renovacoes')->withQueryString();

        $componentes = DB::table('pedido_componentes')
            ->join('componentes', 'componentes.id', '=', 'pedido_componentes.componente_id')
            ->whereIn('pedido_id', (clone $pedidosPeriodo)->whereIn('status', ['Retirado', 'Devolvido'])->select('pedidos.id'))
            ->select('componentes.id', 'componentes.name')
            ->selectRaw('SUM(pedido_componentes.quantidade) AS unidades')
            ->groupBy('componentes.id', 'componentes.name')
            ->orderByDesc('unidades')->orderBy('componentes.name')->orderBy('componentes.id')
            ->paginate(15, ['*'], 'pagina_componentes')->withQueryString();

        return view('relatorios', compact('inicio', 'fim', 'pedidos', 'emprestimos', 'propostas', 'renovacoes', 'componentes'));
    }
}
