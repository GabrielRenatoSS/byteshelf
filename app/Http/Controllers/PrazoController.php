<?php
namespace App\Http\Controllers;
use App\Models\Pedido;
use App\Models\Proposta;
use App\Models\PeriodoCalendario;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
class PrazoController extends Controller {
    public function index(Request $request) {
        $dados = $request->validate(['ano' => 'nullable|integer|min:2000|max:2100', 'mes' => 'nullable|integer|min:1|max:12', 'ordem' => ['nullable', Rule::in(['recentes','antigas'])]]);
        $hoje = now('America/Sao_Paulo');
        $ano = (int) ($dados['ano'] ?? $hoje->year);
        $origem = ['origem' => 'prazos'] + array_filter($dados, fn ($valor) => $valor !== null);
        $eventos = [];
        foreach (Pedido::where('user_id', $request->user()->id)->where('ativo', 1)->get() as $pedido) {
            $link = route('pedidos.status', ['id' => $pedido->id] + $origem, false);
            $pronto = $pedido->dt_retirada;
            $jaDisponivel = $pedido->status === 'Pronto para Retirada';

            if ($jaDisponivel) {
                $pronto = $pedido->dt_avaliacao ?? $pedido->dt_solicitacao ?? $pronto;
            }

            if ($pronto) {
                $dia = Carbon::parse($pronto)->toDateString();
                $rotulo = $jaDisponivel ? 'Pronto para retirada' : 'Previsão de pronto para retirada';
                $eventos[$dia][] = ['tipo' => 'retirada', 'texto' => $rotulo.' do pedido #'.$pedido->id, 'link' => $link];
            }

            $data = $pedido->dt_entrega ?? $pedido->dt_solic_entrega;
            if (! $data && $pronto && $pedido->status !== 'Retirado') {
                $data = Carbon::parse($pronto)->addDays(7);
            }
            if (! $data) {
                continue;
            }

            $dia = Carbon::parse($data)->toDateString();
            $rotulo = ($pedido->dt_entrega ? 'Devolução' : 'Devolução prevista').' do pedido #'.$pedido->id;
            if ($pedido->status === 'Retirado' && $pedido->renov < ($pedido->max_renov ?? 1)) {
                $rotulo .= ' — confira a possibilidade de renovação nos detalhes';
            }
            $eventos[$dia][] = ['tipo' => 'devolucao', 'texto' => $rotulo, 'link' => $link];
        }
        foreach (Proposta::where('user_id', $request->user()->id)->whereIn('status',['Em Análise','Aprovada'])->get() as $proposta) {
            if ($proposta->dt_entrega) $eventos[$proposta->dt_entrega->toDateString()][] = ['tipo'=>'doacao','texto'=>'Entrega prevista da proposta de doação #'.$proposta->id,'link'=>route('propostas.status', ['id' => $proposta->id] + $origem, false)];
        }
        $periodos = (int) $request->user()->tipo === 1
            ? PeriodoCalendario::whereDate('inicio', '<=', "$ano-12-31")
                ->whereDate('fim', '>=', "$ano-01-01")
                ->orderBy('inicio')->get()
            : collect();
        $meses = [];
        if ($ano === $hoje->year) $meses[] = $hoje->month;
        foreach (array_keys($eventos) as $dia) if ((int)substr($dia,0,4)===$ano) $meses[]=(int)substr($dia,5,2);
        $meses = array_values(array_unique($meses ?: range(1,12)));
        if (!empty($dados['mes'])) $meses = [(int)$dados['mes']];
        ($dados['ordem'] ?? 'recentes') === 'antigas' ? sort($meses) : rsort($meses);
        if ($ano === $hoje->year && empty($dados['mes']) && empty($dados['ordem'])) {
            $meses = array_values(array_diff($meses, [$hoje->month]));
            array_unshift($meses, $hoje->month);
        }
        $calendarios = [];
        foreach ($meses as $mes) {
            $inicio = Carbon::create($ano,$mes,1)->startOfDay();
            $fim = $inicio->copy()->endOfMonth()->endOfWeek(Carbon::SATURDAY);
            $dias=[];
            for($dia=$inicio->copy()->startOfWeek(Carbon::SUNDAY);$dia->lte($fim);$dia->addDay()) {
                $dias[]=['data'=>$dia->toDateString(),'numero'=>$dia->format('d'),'fora'=>$dia->month!==$mes,'hoje'=>$dia->month === $mes && $dia->isSameDay($hoje->toDateString()),'eventos'=>$eventos[$dia->toDateString()] ?? []];
            }
            $calendarios[]=['titulo'=>ucfirst($inicio->locale('pt_BR')->translatedFormat('F / Y')),'mes'=>$mes,'dias'=>$dias];
        }
        return view('prazos',compact('ano', 'calendarios', 'periodos', 'hoje'));
    }
    public function salvar(Request $request, ?PeriodoCalendario $periodo = null) {
        abort_unless((int)$request->user()->tipo===1,403);
        $dados=$request->validate(['titulo'=>'required|string|max:120','tipo'=>['required',Rule::in(['ferias','feriado'])],'inicio'=>'required|date_format:Y-m-d','fim'=>'required|date_format:Y-m-d|after_or_equal:inicio']);
        if (Carbon::parse($dados['fim'])->gt(Carbon::parse($dados['inicio'])->addYear())) throw \Illuminate\Validation\ValidationException::withMessages(['fim'=>'O período deve ter no máximo um ano.']);
        if ($periodo) $periodo->update($dados);
        else PeriodoCalendario::create($dados+['criado_por'=>$request->user()->id]);
        return back()->with('success','Período salvo no calendário.');
    }
    public function remover(Request $request, PeriodoCalendario $periodo) {
        abort_unless((int)$request->user()->tipo===1,403);
        $periodo->delete();
        return back()->with('success','Período arquivado.');
    }
}
