<?php
// tests/Feature/ErrorViewsTest.php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a nonexistent route renders the custom 404 view', function () {
    // app.debug no aplica aquí: HttpException (404/403) siempre resuelve
    // resources/views/errors/{codigo}.blade.php sin importar el modo debug.
    // Solo las excepciones NO controladas (ej. 500) pasan por Whoops cuando
    // app.debug=true — ver el test de abajo para ese caso.
    $response = $this->get('/ruta-que-no-existe-nunca');

    $response->assertNotFound();
    $response->assertSee('Esta página no existe');
});

test('500.blade.php renders without errors', function () {
    // Forzar un 500 real en un feature test es frágil; esto solo confirma
    // que la vista no es código muerto con un typo de Blade sin detectar.
    $html = view('errors.500')->render();

    expect($html)->toContain('Algo salió mal');
});

test('an unauthorized zone renders the custom 403 view', function () {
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
