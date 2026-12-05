<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('As contas fictícias só podem ser criadas com APP_ENV=local.');
        }
        foreach ([['admin@example.test', 'Administrador de teste', 1, 'DEMO-ADMIN'], ['aluno@example.test', 'Aluno de teste', 0, 'DEMO-ALUNO']] as [$email,$name,$tipo,$matricula]) {
            User::firstOrCreate(['email' => $email], ['name' => $name, 'tipo' => $tipo, 'matricula' => $matricula, 'cpf' => '000.000.000-00', 'bloqueio' => false, 'password' => Hash::make('TesteLocal123!')]);
        }
    }
}
