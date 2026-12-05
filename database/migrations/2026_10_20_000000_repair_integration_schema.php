<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('componentes', fn (Blueprint $table) => $table->unsignedBigInteger('id_categoria')->nullable()->change());
        DB::table('componentes')->whereNull('categoria_id')->update(['categoria_id' => DB::raw('id_categoria')]);
        Schema::table('componentes', fn (Blueprint $table) => $table->text('descricao')->change());
        Schema::table('pedidos', function (Blueprint $table) {
            $table->text('motivo')->nullable()->change();
            $table->text('justificativa')->nullable()->change();
            $table->unsignedBigInteger('avaliador_id')->nullable()->change();
            $table->boolean('estoque_reservado')->default(false);
        });
        Schema::table('pedido_componentes', fn (Blueprint $table) => $table->boolean('estragado')->default(false)->change());
        Schema::create('regulamentos', function (Blueprint $table) {
            $table->id();
            $table->text('conteudo');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('regulamentos');
        Schema::table('pedidos', fn (Blueprint $table) => $table->dropColumn('estoque_reservado'));
    }
};
