<?php
// tests/Feature/CategoriaControllerTest.php

use App\Models\Categoria;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed());

test('an Administrador can list, create, edit, and deactivate a categoria', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $this->get('/categorias')->assertOk()->assertSee('Café en grano');

    $this->post('/categorias', [
        'nombre' => 'Café liofilizado',
        'descripcion' => 'Soluble de alta gama',
    ])->assertRedirect('/categorias');

    $creada = Categoria::where('nombre', 'Café liofilizado')->first();
    expect($creada)->not->toBeNull();
    expect($creada->estado)->toBe('activo');

    $this->get("/categorias/{$creada->id}/editar")->assertOk();

    $this->put("/categorias/{$creada->id}", [
        'nombre' => 'Café liofilizado premium',
        'descripcion' => 'Soluble de alta gama',
    ])->assertRedirect('/categorias');

    expect($creada->refresh()->nombre)->toBe('Café liofilizado premium');

    $this->post("/categorias/{$creada->id}/estado")->assertRedirect('/categorias');
    expect($creada->refresh()->estado)->toBe('inactivo');
});

test('creating a categoria with a duplicate nombre fails validation', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $response = $this->post('/categorias', [
        'nombre' => 'Café en grano',
        'descripcion' => 'Duplicado',
    ]);

    $response->assertSessionHasErrors('nombre');
});

test('a Vendedor cannot reach any categorias route, even with a valid id', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'vendedor@cafesigev.com', 'password' => 'Vendedor2026!']);

    $categoria = Categoria::first();

    $this->get('/categorias')->assertForbidden();
    $this->get("/categorias/{$categoria->id}/editar")->assertForbidden();
    $this->put("/categorias/{$categoria->id}", ['nombre' => 'x'])->assertForbidden();
    $this->post("/categorias/{$categoria->id}/estado")->assertForbidden();
});
