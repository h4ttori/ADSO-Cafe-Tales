<?php
// tests/Feature/EtiquetaControllerTest.php

use App\Models\Etiqueta;
use App\Models\TipoEtiqueta;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed());

test('an Administrador can list, create, edit, and deactivate an etiqueta within its tipo', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $tipoEspecie = TipoEtiqueta::where('nombre', 'Especie')->first();

    $this->get("/etiquetas?tipo={$tipoEspecie->id}")->assertOk();

    $this->post('/etiquetas', [
        'tipo_etiqueta_id' => $tipoEspecie->id,
        'nombre' => 'Arábica',
        'descripcion' => 'Coffea arabica',
    ])->assertRedirect("/etiquetas?tipo={$tipoEspecie->id}");

    $creada = Etiqueta::where('nombre', 'Arábica')->first();
    expect($creada)->not->toBeNull();
    expect($creada->tipo_etiqueta_id)->toBe($tipoEspecie->id);
    expect($creada->estado)->toBe('activo');

    $this->get("/etiquetas/{$creada->id}/editar")->assertOk();

    $this->put("/etiquetas/{$creada->id}", [
        'tipo_etiqueta_id' => $tipoEspecie->id,
        'nombre' => 'Arábica typica',
        'descripcion' => 'Coffea arabica, variedad typica',
    ])->assertRedirect("/etiquetas?tipo={$tipoEspecie->id}");

    expect($creada->refresh()->nombre)->toBe('Arábica typica');

    $this->post("/etiquetas/{$creada->id}/estado")->assertRedirect("/etiquetas?tipo={$tipoEspecie->id}");
    expect($creada->refresh()->estado)->toBe('inactivo');
});

test('the same nombre is rejected within the same tipo but allowed in a different tipo', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $tipoEspecie = TipoEtiqueta::where('nombre', 'Especie')->first();
    $tipoVariedad = TipoEtiqueta::where('nombre', 'Variedad')->first();

    $this->post('/etiquetas', [
        'tipo_etiqueta_id' => $tipoEspecie->id,
        'nombre' => 'Arábica',
    ])->assertRedirect();

    $duplicadaMismoTipo = $this->post('/etiquetas', [
        'tipo_etiqueta_id' => $tipoEspecie->id,
        'nombre' => 'Arábica',
    ]);
    $duplicadaMismoTipo->assertSessionHasErrors('nombre');

    $mismoNombreOtroTipo = $this->post('/etiquetas', [
        'tipo_etiqueta_id' => $tipoVariedad->id,
        'nombre' => 'Arábica',
    ]);
    $mismoNombreOtroTipo->assertRedirect();

    expect(Etiqueta::where('nombre', 'Arábica')->count())->toBe(2);
});

test('a Vendedor cannot reach any etiquetas route, even with a valid id', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'vendedor@cafesigev.com', 'password' => 'Vendedor2026!']);

    $tipoEspecie = TipoEtiqueta::where('nombre', 'Especie')->first();
    DB::table('etiquetas')->insert([
        'tipo_etiqueta_id' => $tipoEspecie->id, 'nombre' => 'Arábica', 'estado' => 'activo',
    ]);
    $etiqueta = Etiqueta::first();

    $this->get('/etiquetas')->assertForbidden();
    $this->get("/etiquetas/{$etiqueta->id}/editar")->assertForbidden();
    $this->put("/etiquetas/{$etiqueta->id}", ['tipo_etiqueta_id' => $tipoEspecie->id, 'nombre' => 'x'])->assertForbidden();
    $this->post("/etiquetas/{$etiqueta->id}/estado")->assertForbidden();
});

test('listing etiquetas when no tipo de etiqueta exists at all shows a friendly message, not a crash', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    DB::table('etiquetas')->delete();
    DB::table('tipos_etiqueta')->delete();

    $this->get('/etiquetas')->assertOk()->assertSee('No hay tipos de etiqueta registrados todavía.');
});
