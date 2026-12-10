<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gmail_connections', function (Blueprint $table) {
            $table->id();
            $table->string('connection_key')->unique();

            // NULL = conta institucional do próprio ByteShelf.
            // Preenchido = conta individual de um administrador.
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->cascadeOnDelete();

            $table->string('purpose', 20)->default('admin');

            // Endereço real da conta Google autorizada.
            $table->string('email')->unique();

            // Token criptografado.
            $table->longText('refresh_token');

            $table->timestamp('connected_at')->nullable();

            $table->timestamps();

            $table->unique(
                ['user_id', 'purpose'],
                'gmail_connections_user_purpose_unique'
            );

            $table->index('purpose');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gmail_connections');
    }
};
