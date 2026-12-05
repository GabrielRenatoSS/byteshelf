<?php

namespace App\Http\Controllers;

use App\Models\Proposta;
use App\Services\Notificacoes;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class PropostaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $administrador = (int) Auth::user()->tipo === 1;
        $propostas = Proposta::with(['avaliador', 'user'])
            ->when($administrador,
                fn ($query) => $query->whereHas('user', fn ($usuarios) => $usuarios->where('tipo', 0)),
                fn ($query) => $query->where('user_id', Auth::id()))
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return view($administrador ? 'propostas.index' : 'propostas.usuario', compact('propostas'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return $this->index();
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        abort_unless((int) $request->user()->tipo === 0, 403);

        $data = $request->validate([
            'dt_entrega' => ['nullable', 'date', 'after_or_equal:today'],
            'descricao' => ['required', 'string', 'max:200'],
            'foto' => ['nullable', 'image', 'max:2048'],
            'fotos' => ['sometimes', 'array', 'max:3'],
            'fotos.*' => ['image', 'max:2048'],
            'danificado' => ['sometimes', 'boolean'],
        ]);
        $arquivos = array_merge($request->hasFile('foto') ? [$request->file('foto')] : [],$request->file('fotos',[]));
        if(count($arquivos)>3) throw \Illuminate\Validation\ValidationException::withMessages(['fotos'=>'Envie no máximo três imagens.']);
        unset($data['foto'],$data['fotos']);
        $data['danificado']=$request->boolean('danificado');
        $data['user_id'] = Auth::id();
        $data['dt_proposta'] = now();
        $data['status'] = 'Em Análise';

        $salvos=[];
        try {
            DB::transaction(function()use($arquivos,$data,&$salvos){
                foreach($arquivos as $arquivo) $salvos[]=$arquivo->store('fotos_propostas','public');
                $proposta = Proposta::create($data + [
                    'foto' => $salvos[0] ?? null,
                    'fotos_adicionais' => array_slice($salvos, 1),
                ]);
                app(Notificacoes::class)->avisarAdministradores(
                    'NOVA PROPOSTA DE DOAÇÃO',
                    'A proposta de doação #'.$proposta->id.' está aguardando avaliação.',
                    route('propostas.status', $proposta, false)
                );
            });
        } catch (\Throwable $exception) { Storage::disk('public')->delete($salvos); throw $exception; }

        return redirect()->route('propostas.index')->with('success','Proposta de doação enviada para análise.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $proposta = Proposta::findOrFail($id);

        if (Auth::id() !== $proposta->user_id) {
            abort(403);
        }

        if ((int) Auth::user()->tipo === 0 && $proposta->status !== 'Em Análise') {
            return back()->withErrors(['proposta' => 'Somente propostas em análise podem ser excluídas.']);
        }

        if ($proposta->foto) {
            Storage::disk('public')->delete($proposta->foto);
        }
        Storage::disk('public')->delete($proposta->fotos_adicionais ?? []);

        $proposta->delete();

        return redirect()->route('propostas.index')->with('success', 'Proposta removida com sucesso.');
    }

    public function verStatus(string $id)
    {
        $proposta = Proposta::with(['avaliador', 'user'])->findOrFail($id);

        if (Auth::id() !== $proposta->user_id && Auth::user()->tipo !== 1) {
            abort(403);
        }

        return view((int)Auth::user()->tipo===1 ? 'propostas.status' : 'propostas.detalhe-usuario', compact('proposta'));
    }

    public function aprovar(Request $request, string $id)
    {
        return $this->avaliar($request, $id, 'Aprovada');
    }

    public function rejeitar(Request $request, string $id)
    {
        return $this->avaliar($request, $id, 'Rejeitada');
    }

    private function avaliar(Request $request, string $id, string $status)
    {
        abort_unless((int) $request->user()->tipo === 1, 403);

        $data = $request->validate(['parecer' => ['nullable', 'string']]);

        DB::transaction(function () use ($id, $data, $status, $request) {
            $proposta = Proposta::lockForUpdate()->findOrFail($id);
            if ($proposta->status !== 'Em Análise') {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'proposta' => 'Esta proposta já foi avaliada.',
                ]);
            }

            $proposta->update([
                'status' => $status,
                'parecer' => $data['parecer'] ?? null,
                'avaliador_id' => $request->user()->id,
                'dt_avaliacao' => now(),
            ]);

            app(Notificacoes::class)->proposta($proposta, $request->user());
        });

        return back()->with('success', 'Avaliação da proposta registrada.');
    }
}