<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class NotificacaoController extends Controller
{
    public function index(Request $request)
    {
        $dados = $request->validate([
            'tipo' => ['nullable', Rule::in(['sistema', 'administrador'])],
            'ordem' => ['nullable', Rule::in(['recentes', 'antigas'])],
        ]);
        $query = $request->user()->notifications();
        if ($dados['tipo'] ?? null) {
            $query->where('data->tipo', $dados['tipo']);
        }
        $direcao = ($dados['ordem'] ?? '') === 'antigas' ? 'asc' : 'desc';
        $notificacoes = $query->reorder('created_at', $direcao)
            ->orderBy('id', $direcao)->paginate(15)->withQueryString();

        return view('notificacoes', compact('notificacoes'));
    }

    public function marcarLidas(Request $request)
    {
        $dados = $request->validate([
            'ids' => ['required', 'array', 'list', 'min:1', 'max:15'],
            'ids.*' => ['required', 'uuid', 'distinct'],
        ]);

        $usuario = $request->user();
        $usuario->unreadNotifications()->whereIn('id', $dados['ids'])->update(['read_at' => now()]);

        if ($request->expectsJson()) {
            return response()->json(['tem_nao_lidas' => $usuario->unreadNotifications()->exists()]);
        }

        return back();
    }

    public function preferencia(Request $request)
    {
        $dados = $request->validate(['receber_emails' => ['required', 'boolean']]);
        $user = $request->user();
        $user->receber_emails_notificacoes = (bool) $dados['receber_emails'];
        $user->save();

        return back()->with('success', $user->receber_emails_notificacoes
            ? 'Avisos automáticos por e-mail ativados.'
            : 'Avisos automáticos por e-mail desativados. Você continuará recebendo as notificações aqui.');
    }
}
