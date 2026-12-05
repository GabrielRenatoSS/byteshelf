<?php

namespace App\Http\Controllers;

use App\Models\Componente;
use App\Services\Carrinho;
use Illuminate\Http\Request;

class CarrinhoController extends Controller
{
    public function __construct(private Carrinho $cart) {}

    public function index(Request $request)
    {
        $carrinho = $this->cart->itens($request);
        $componentes = Componente::whereIn('id', array_keys($carrinho))->get();

        return view($request->user()->tipo === 1 ? 'carrinho_reservas' : 'carrinho', compact('carrinho', 'componentes'));
    }

    public function adicionar(Request $request, $id)
    {
        $request->validate(['quantidade' => 'sometimes|required|integer|min:1']);
        $componente = Componente::findOrFail($id);
        $itens = $this->cart->itens($request);
        $quantidade = ($itens[$id]['quantidade'] ?? 0) + (int) $request->input('quantidade', 1);
        $this->cart->validar($componente, $quantidade);
        $itens[$id] = ['id' => (int) $id, 'quantidade' => $quantidade];
        $this->cart->salvar($itens);

        return back()->with('success', 'Componente adicionado ao carrinho.');
    }

    public function atualizar(Request $request, $id)
    {
        $dados = $request->validate(['quantidade' => 'required|integer|min:1']);
        $itens = $this->cart->itens($request);
        abort_unless(isset($itens[$id]), 404);
        $this->cart->validar(Componente::findOrFail($id), (int) $dados['quantidade']);
        $itens[$id]['quantidade'] = (int) $dados['quantidade'];
        $this->cart->salvar($itens);

        return back()->with('success', 'Quantidade atualizada.');
    }

    public function remover(Request $request, $id)
    {
        $itens = $this->cart->itens($request);
        unset($itens[$id]);
        $this->cart->salvar($itens);

        return back()->with('success', 'Componente removido.');
    }
}
