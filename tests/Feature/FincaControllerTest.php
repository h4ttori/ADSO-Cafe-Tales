<?php
// tests/Feature/FincaControllerTest.php

use App\Models\Finca;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed());

test('a Vendedor can create, list, edit, and deactivate their own finca', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor.uno@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $vendedor = Usuario::where('email', 'vendedor.uno@cafesigev.com')->first();
    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $this->get('/fincas')->assertOk();

    $this->post('/fincas', [
        'nombre' => 'Finca El Mirador',
        'latitud' => 4.653,
        'longitud' => -74.083,
    ])->assertRedirect('/fincas');

    $creada = Finca::where('nombre', 'Finca El Mirador')->first();
    expect($creada)->not->toBeNull();
    expect($creada->usuario_id)->toBe($vendedor->id);
    expect($creada->estado)->toBe('activo');

    $this->get("/fincas/{$creada->id}/editar")->assertOk();

    $this->put("/fincas/{$creada->id}", [
        'nombre' => 'Finca El Mirador Alto',
        'latitud' => 4.653,
        'longitud' => -74.083,
    ])->assertRedirect('/fincas');

    expect($creada->refresh()->nombre)->toBe('Finca El Mirador Alto');

    $this->post("/fincas/{$creada->id}/estado")->assertRedirect('/fincas');
    expect($creada->refresh()->estado)->toBe('inactivo');
});

test('a second Vendedor cannot view, edit, update, or deactivate another Vendedors finca', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor.uno@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $vendedorUno = Usuario::where('email', 'vendedor.uno@cafesigev.com')->first();
    DB::table('fincas')->insert([
        'nombre' => 'Finca Ajena', 'latitud' => 4.0, 'longitud' => -74.0,
        'usuario_id' => $vendedorUno->id, 'estado' => 'activo',
    ]);
    $fincaAjena = Finca::where('nombre', 'Finca Ajena')->first();

    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Dos', 'email' => 'vendedor.dos@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'vendedor.dos@cafesigev.com', 'password' => 'Vendedor2026!']);

    $this->get("/fincas/{$fincaAjena->id}/editar")->assertForbidden();
    $this->put("/fincas/{$fincaAjena->id}", ['nombre' => 'x', 'latitud' => 1, 'longitud' => 1])->assertForbidden();
    $this->post("/fincas/{$fincaAjena->id}/estado")->assertForbidden();

    $this->get('/fincas')->assertOk()->assertDontSee('Finca Ajena');
});

test('an Administrador can edit and deactivate any Vendedors finca, and sees all of them in the list', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor.uno@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $vendedorUno = Usuario::where('email', 'vendedor.uno@cafesigev.com')->first();
    DB::table('fincas')->insert([
        'nombre' => 'Finca Ajena', 'latitud' => 4.0, 'longitud' => -74.0,
        'usuario_id' => $vendedorUno->id, 'estado' => 'activo',
    ]);
    $fincaAjena = Finca::where('nombre', 'Finca Ajena')->first();

    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $this->get('/fincas')->assertOk()->assertSee('Finca Ajena');

    $this->put("/fincas/{$fincaAjena->id}", [
        'nombre' => 'Finca Ajena Renombrada',
        'latitud' => 4.0,
        'longitud' => -74.0,
    ])->assertRedirect('/fincas');
    expect($fincaAjena->refresh()->nombre)->toBe('Finca Ajena Renombrada');

    $this->post("/fincas/{$fincaAjena->id}/estado")->assertRedirect('/fincas');
    expect($fincaAjena->refresh()->estado)->toBe('inactivo');
});

test('a Cliente cannot reach any fincas route', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Cliente Uno', 'email' => 'cliente.uno@cafesigev.com',
        'password_hash' => bcrypt('Cliente2026!'), 'rol_id' => 3, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'cliente.uno@cafesigev.com', 'password' => 'Cliente2026!']);

    $this->get('/fincas')->assertForbidden();
    $this->get('/fincas/crear')->assertForbidden();
});

test('a Vendedor without FIN_VER_TODAS gets 403 on edit, update, and estado for a nonexistent finca, not 404', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor.uno@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $this->get('/fincas/999999/editar')->assertForbidden();
    $this->put('/fincas/999999', ['nombre' => 'x', 'latitud' => 1, 'longitud' => 1])->assertForbidden();
    $this->post('/fincas/999999/estado')->assertForbidden();
});

test('creating a finca with a duplicate nombre fails validation', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor.uno@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $vendedor = Usuario::where('email', 'vendedor.uno@cafesigev.com')->first();
    DB::table('fincas')->insert([
        'nombre' => 'Finca Duplicada', 'latitud' => 4.0, 'longitud' => -74.0,
        'usuario_id' => $vendedor->id, 'estado' => 'activo',
    ]);
    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $response = $this->post('/fincas', [
        'nombre' => 'Finca Duplicada',
        'latitud' => 5.0,
        'longitud' => -75.0,
    ]);

    $response->assertSessionHasErrors('nombre');
});

test('creating a finca with out-of-range latitude or longitude fails validation', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor.uno@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $response = $this->post('/fincas', [
        'nombre' => 'Finca Fuera De Rango',
        'latitud' => 95.0,
        'longitud' => -200.0,
    ]);

    $response->assertSessionHasErrors(['latitud', 'longitud']);
});
