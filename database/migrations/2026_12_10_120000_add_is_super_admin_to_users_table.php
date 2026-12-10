<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $superAdminId = (int) config(
    'byteshelf.super_admin_id',
    0
);

        if ($superAdminId <= 0) {
            throw new \RuntimeException(
                'Defina SUPER_ADMIN_ID com o ID do superadministrador atual.'
            );
        }

        $exists = DB::table('users')
            ->where('id', $superAdminId)
            ->exists();

        if (!$exists) {
            throw new \RuntimeException(
                'O usuário informado em SUPER_ADMIN_ID não existe.'
            );
        }

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_super_admin')->default(false);
        });

        DB::table('users')
            ->where('id', $superAdminId)
            ->update([
                'is_super_admin' => true,
                'tipo' => 1,
            ]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_super_admin');
        });
    }
};
