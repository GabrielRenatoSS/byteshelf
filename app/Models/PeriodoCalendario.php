<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class PeriodoCalendario extends Model {
    use SoftDeletes;
    protected $table = 'periodos_calendario';
    protected $fillable = ['titulo', 'tipo', 'inicio', 'fim', 'criado_por'];
    protected $casts = ['inicio' => 'date', 'fim' => 'date'];
}
