<?php
// database/seeders/UsuarioAdminSeeder.php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UsuarioAdminSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('usuarios')->insert([
            'nombre'        => 'Administrador del sistema',
            'email'         => 'admin@cafesigev.com',
            'password_hash' => Hash::make('CafeSigev2026!'),
            'rol_id'        => 1,
            'estado'        => 'activo',
            'created_at'    => now(),
        ]);
    }
}
