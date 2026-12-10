<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GmailConnection extends Model
{
    public const PURPOSE_ADMIN = 'admin';

    public const PURPOSE_RECOVERY = 'recovery';

    protected $fillable = [
        'user_id',
        'purpose',
        'connection_key',
        'email',
        'refresh_token',
        'connected_at',
        
    ];

    /**
     * Criptografa automaticamente o Refresh Token
     * antes de armazená-lo no banco.
     */
    protected function casts(): array
    {
        return [
            'refresh_token' => 'encrypted',
            'connected_at' => 'datetime',
        ];
    }

    /**
     * Administrador responsável pela conexão.
     * Será null para a conta institucional do ByteShelf.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isRecovery(): bool
    {
        return $this->purpose === self::PURPOSE_RECOVERY;
    }

    public function isAdminConnection(): bool
    {
        return $this->purpose === self::PURPOSE_ADMIN
            && $this->user_id !== null;
    }
}
