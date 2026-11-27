<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Wired up in Task 10 of docs/superpowers/plans/2026-11-27-esqueleto-laravel.md
     * (RolesPermisosSeeder, UsuarioAdminSeeder, DatosArranqueSeeder). The default
     * users table/factory this file shipped with was removed in Task 2 — this
     * project seeds its own usuarios table instead.
     */
    public function run(): void
    {
        $this->call([
            RolesPermisosSeeder::class,
            UsuarioAdminSeeder::class,
            DatosArranqueSeeder::class,
        ]);
    }
}
