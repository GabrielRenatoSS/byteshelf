<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('periodos_calendario', function (Blueprint $table) {
            $table->id(); $table->string('titulo', 120); $table->string('tipo', 10);
            $table->date('inicio'); $table->date('fim'); $table->foreignId('criado_por')->constrained('users');
            $table->timestamps(); $table->softDeletes();
        });
    }
    public function down(): void { Schema::dropIfExists('periodos_calendario'); }
};
