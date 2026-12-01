<?php
// tests/Feature/TipoEtiquetaControllerTest.php

use App\Models\TipoEtiqueta;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed());

test('an Administrador can list, create, edit, and deactivate a tipo de etiqueta', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $this->get('/etiquetas/tipos')->assertOk()->assertSee('Especie');

    $this->post('/etiquetas/tipos', [
        'nombre' => 'Empaque',
        'descripcion' => 'Tipo de empaque del producto',
        'orden' => 11,
        'seleccion_multiple' => '1',
    ])->assertRedirect('/etiquetas/tipos');

    $creado = TipoEtiqueta::where('nombre', 'Empaque')->first();
    expect($creado)->not->toBeNull();
    expect($creado->seleccion_multiple)->toBeTrue();
    expect($creado->estado)->toBe('activo');

    $this->get("/etiquetas/tipos/{$creado->id}/editar")->assertOk();

    $this->put("/etiquetas/tipos/{$creado->id}", [
        'nombre' => 'Tipo de empaque',
        'descripcion' => 'Tipo de empaque del producto',
        'orden' => 11,
    ])->assertRedirect('/etiquetas/tipos');

    $creado->refresh();
    expect($creado->nombre)->toBe('Tipo de empaque');
    expect($creado->seleccion_multiple)->toBeFalse();

    $this->post("/etiquetas/tipos/{$creado->id}/estado")->assertRedirect('/etiquetas/tipos');
    expect($creado->refresh()->estado)->toBe('inactivo');
});

test('creating a tipo de etiqueta with a duplicate nombre fails validation', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $response = $this->post('/etiquetas/tipos', [
        'nombre' => 'Especie',
        'orden' => 1,
    ]);

    $response->assertSessionHasErrors('nombre');
});

test('a Vendedor cannot reach any tipos de etiqueta route, even with a valid id', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'vendedor@cafesigev.com', 'password' => 'Vendedor2026!']);

    $tipo = TipoEtiqueta::first();

    $this->get('/etiquetas/tipos')->assertForbidden();
    $this->get("/etiquetas/tipos/{$tipo->id}/editar")->assertForbidden();
    $this->put("/etiquetas/tipos/{$tipo->id}", ['nombre' => 'x', 'orden' => 1])->assertForbidden();
    $this->post("/etiquetas/tipos/{$tipo->id}/estado")->assertForbidden();
});
