<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Los datos (contribuyentes, inmuebles, tributos, cuenta corriente) vienen del sistema anterior:
        // php artisan texis:importar
        $this->call(UsuariosSeeder::class);
    }
}
