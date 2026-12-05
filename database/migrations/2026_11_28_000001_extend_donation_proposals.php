<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void { Schema::table('propostas',function(Blueprint $table){ $table->boolean('danificado')->default(false); $table->json('fotos_adicionais')->nullable(); $table->date('dt_entrega')->nullable()->change(); }); }
    public function down(): void { Schema::table('propostas',fn(Blueprint $table)=>$table->dropColumn(['danificado','fotos_adicionais'])); }
};
