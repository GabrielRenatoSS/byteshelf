<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasOne;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'cpf',
        'telefone',
        'tipo',
        'matricula',
        'bloqueio',
        'dt_nasc',
        'foto',
        'google_id',
        'aceitou_regulamento',
        'regulamento_aceito_em',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'tipo' => 'integer',
            'receber_emails_notificacoes' => 'boolean',
            'bloqueio' => 'boolean',
            'aceitou_regulamento' => 'boolean',
            'regulamento_aceito_em' => 'datetime',
        ];
    }

    public function propostas()
    {
        return $this->hasMany(Proposta::class, 'user_id');
    }

    public function propostasAvaliadas()
    {
        return $this->hasMany(Proposta::class, 'avaliador_id');
    }

    public function pedidos()
    {
        return $this->hasMany(Pedido::class, 'user_id');
    }

    public function pedidosAvaliados()
    {
        return $this->hasMany(Pedido::class, 'avaliador_id');
    }

    public function precisaAceitarRegulamento(): bool
    {
        return (int) $this->tipo === 0 && ! $this->aceitou_regulamento;
    }

    public function isAdmin(): bool
    {
        return (int) $this->tipo === 1;
    }

    public function isSuperAdmin(): bool
    {
        $principalId = (int) config('byteshelf.super_admin_id', 0);

        return $principalId > 0
            && (int) $this->id === $principalId;
    }
    /**
 * Conta Gmail individual do administrador.
 */
public function gmailConnection(): HasOne
{
    return $this->hasOne(GmailConnection::class)
        ->where('purpose', GmailConnection::PURPOSE_ADMIN);
}
}
