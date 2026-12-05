<?php

namespace App\Services;

use App\Models\Componente;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class Carrinho
{
    public function itens(Request $request): array
    {
        $dados = json_decode($request->cookie('carrinho', '[]'), true);
        if (! is_array($dados)) {
            return [];
        }
        $itens = [];
        foreach ($dados as $item) {
            if (! is_array($item) || ! filter_var($item['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) || ! filter_var($item['quantidade'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) {
                continue;
            }
            $itens[(int) $item['id']] = ['id' => (int) $item['id'], 'quantidade' => (int) $item['quantidade']];
        }

        return $itens;
    }

    public function validar(Componente $componente, int $quantidade): void
    {
        if ($quantidade < 1 || $quantidade > $componente->qt_disponivel) {
            throw ValidationException::withMessages(['carrinho' => 'Quantidade indisponível para '.$componente->name.'.']);
        }
    }

    public function salvar(array $itens): void
    {
        if (strlen(json_encode($itens)) > 2500) {
            throw ValidationException::withMessages(['carrinho' => 'O carrinho atingiu o limite de itens. Finalize ou remova componentes.']);
        }
        cookie()->queue('carrinho', json_encode($itens), 60 * 24 * 7, '/', null, null, true, false, 'lax');
    }
}
