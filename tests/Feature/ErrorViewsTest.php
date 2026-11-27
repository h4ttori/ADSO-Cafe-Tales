<?php
// tests/Feature/ErrorViewsTest.php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a nonexistent route renders the custom 404 view when debug is off', function () {
    config(['app.debug' => false]);

    $response = $this->get('/ruta-que-no-existe-nunca');

    $response->assertNotFound();
    $response->assertSee('Esta página no existe');
});

test('an unauthorized zone renders the custom 403 view when debug is off', function () {
    config(['app.debug' => false]);

    $this->seed();
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'vendedor@cafesigev.com', 'password' => 'Vendedor2026!']);

    $response = $this->get('/usuarios');

    $response->assertForbidden();
    $response->assertSee('No tienes permiso para acceder a esta página');
});
