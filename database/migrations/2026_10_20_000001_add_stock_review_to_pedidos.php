<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->foreignId('estoque_conferido_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('estoque_conferido_em')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('estoque_conferido_por');
            $table->dropColumn('estoque_conferido_em');
        });
    }
};
