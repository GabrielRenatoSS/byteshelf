<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Proposta extends Model
{
    protected $fillable = [
        'user_id',
        'avaliador_id',
        'dt_proposta',
        'dt_avaliacao',
        'dt_entrega',
        'parecer',
        'status',
        'descricao',
        'foto',
        'fotos_adicionais',
        'danificado',
    ];

    protected $casts = [
        'danificado' => 'boolean',
        'fotos_adicionais' => 'array',
        'dt_proposta' => 'datetime',
        'dt_avaliacao' => 'datetime',
        'dt_entrega' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function getFotosAttribute(): array
    {
        return array_map(fn($path)=>\Illuminate\Support\Facades\Storage::url($path), array_values(array_filter(array_merge([$this->foto],$this->fotos_adicionais ?? []))));
    }

    public function avaliador()
    {
        return $this->belongsTo(User::class, 'avaliador_id');
    }
}
