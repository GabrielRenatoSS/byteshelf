<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RegulamentoController extends Controller
{
    public function show()
    {
        $conteudo = DB::table('regulamentos')->latest('id')->value('conteudo') ?? config('regulamento.padrao');

        if (auth()->user()->precisaAceitarRegulamento()) {
            return view('inicio', ['regulamentoPendente' => $conteudo]);
        }

        return view(auth()->user()->tipo === 1 ? 'regulamento' : 'regulamento_usuario', ['conteudo' => $conteudo, 'editing' => false]);
    }

    public function edit()
    {
        $conteudo = DB::table('regulamentos')->latest('id')->value('conteudo') ?? config('regulamento.padrao');

        return view('regulamento', ['conteudo' => $conteudo, 'editing' => true]);
    }

    public function update(Request $request)
    {
        if ($request->has('regras')) {
            $request->validate(['regras' => 'required|array|min:1', 'regras.*' => 'required|string|max:20000']);
            $request->merge(['conteudo' => implode("\n\n", $request->input('regras'))]);
        }
        $dados = $request->validate(['conteudo' => 'required|string|max:20000']);
        DB::table('regulamentos')->insert($dados + ['created_at' => now(), 'updated_at' => now()]);
        User::where('tipo', 0)->update([
            'aceitou_regulamento' => false,
            'regulamento_aceito_em' => null,
        ]);

        return redirect()->route('regulamento.show')->with('success', 'Regulamento atualizado.');
    }
}
