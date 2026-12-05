<?php

namespace App\Models;

use Database\Factories\PedidoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pedido extends Model
{
    /** @use HasFactory<PedidoFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['componentes_sugeridos' => 'array'];
    }

    protected $fillable = ['dt_solicitacao', 'dt_entrega', 'renov', 'max_renov', 'status', 'tipo', 'justificativa', 'dt_retirada', 'dt_solic_entrega', 'dt_avaliacao', 'user_id', 'avaliador_id', 'motivo', 'ativo', 'observacao_devolucao', 'estoque_reservado', 'estoque_conferido_por', 'estoque_conferido_em'];

    public function componentes()
    {
        return $this->belongsToMany(Componente::class, 'pedido_componentes', 'pedido_id', 'componente_id')->withPivot('quantidade')->withTimestamps();
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function avaliador()
    {
        return $this->belongsTo(User::class, 'avaliador_id');
    }
}
