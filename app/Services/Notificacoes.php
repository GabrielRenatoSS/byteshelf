<?php

namespace App\Services;

use App\Jobs\EnviarEmailNotificacao;
use App\Models\Pedido;
use App\Models\Proposta;
use App\Models\User;
use App\Notifications\AvisoByteShelf;
use Illuminate\Support\Str;

class Notificacoes
{
    public function registrar(User $destinatario, string $titulo, string $mensagem, ?User $autor = null, ?string $link = null, bool $emailAutomatico = true): string
    {
        $aviso = new AvisoByteShelf([
            'tipo' => $autor ? 'administrador' : 'sistema',
            'remetente' => $autor ? 'Laboratorista - '.$autor->name : 'ByteShelf',
            'remetente_id' => $autor?->id,
            'foto' => $autor?->foto,
            'titulo' => $titulo,
            'mensagem' => $mensagem,
            'link' => $link,
        ]);
        $aviso->id = (string) Str::orderedUuid();
        $destinatario->notify($aviso);
        if ($emailAutomatico && $destinatario->receber_emails_notificacoes) {
            EnviarEmailNotificacao::dispatch($aviso->id);
        }

        return $aviso->id;
    }

    public function avisarAdministradores(string $titulo, string $mensagem, string $link): void
    {
        foreach (User::where('tipo', 1)->cursor() as $administrador) {
            $this->registrar($administrador, $titulo, $mensagem, link: $link);
        }
    }

    public function pedido(Pedido $pedido, ?User $autor = null, bool $renovacao = false): void
    {
        $user = $pedido->usuario;
        if (! $user) {
            return;
        }
        $titulo = $renovacao ? 'RENOVAÇÃO DO PEDIDO' : match ($pedido->status) {
            'Negado' => 'JUSTIFICATIVA DA NEGAÇÃO DE PEDIDO',
            'Sugestão em aberto' => 'SUGESTÃO DE ALTERAÇÃO DO PEDIDO',
            default => 'STATUS DO PEDIDO',
        };
        $texto = $renovacao ? 'O prazo do seu pedido #'.$pedido->id.' foi renovado para '.\Carbon\Carbon::parse($pedido->dt_entrega)->format('d/m/Y').'.' : match ($pedido->status) {
            'Em Análise' => 'O seu pedido #'.$pedido->id.' foi recebido e está em análise.',
            'Em Separação' => 'O seu pedido #'.$pedido->id.' foi aprovado e está em separação.',
            'Pronto para Retirada' => 'O seu pedido #'.$pedido->id.' está pronto para retirada. Consulte os detalhes do pedido.',
            'Retirado' => 'A retirada do seu pedido #'.$pedido->id.' foi registrada. Confira o prazo de devolução nos detalhes.',
            'Devolvido' => 'A devolução do seu pedido #'.$pedido->id.' foi registrada.'.($pedido->observacao_devolucao ? ' Observação: '.$pedido->observacao_devolucao : ''),
            'Negado' => 'O seu pedido #'.$pedido->id.' foi negado. '.$pedido->justificativa,
            'Cancelado' => 'O seu pedido #'.$pedido->id.' foi cancelado.',
            'Sugestão em aberto' => 'Há uma sugestão para o seu pedido #'.$pedido->id.'. '.$pedido->justificativa.' Consulte as quantidades sugeridas antes de aceitar.',
            default => 'O status do seu pedido #'.$pedido->id.' foi atualizado para '.$pedido->status.'.',
        };
        $parecer = in_array($pedido->status, ['Negado', 'Sugestão em aberto'], true) && (int) $autor?->tipo === 1;
        $this->registrar($user, $titulo, $texto, $parecer ? $autor : null, route('pedidos.status', $pedido, false));
    }

    public function proposta(Proposta $proposta, User $autor): void
    {
        if ($proposta->user) {
            $this->registrar($proposta->user, 'PARECER DA PROPOSTA DE DOAÇÃO',
                'A sua proposta #'.$proposta->id.' foi '.mb_strtolower($proposta->status).'. '.($proposta->parecer ?? ''),
                $autor, route('propostas.status', $proposta, false));
        }
    }
}
