<?php
// tests/Feature/RolPermisoControllerTest.php

use App\Models\Permiso;
use App\Models\Rol;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed());

test('an Administrador can view and replace the permisos of a rol', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $vendedor = Rol::where('nombre', 'Vendedor')->first();

    $this->get("/roles/permisos?rol={$vendedor->id}")->assertOk()->assertSee('VTA_REGISTRAR');

    $codigosNuevos = ['VTA_REGISTRAR', 'VTA_CONSULTAR_PROPIAS'];
    $idsNuevos = Permiso::whereIn('codigo', $codigosNuevos)->pluck('id')->all();

    $this->post('/roles/permisos', [
        'rol_id' => $vendedor->id,
        'permisos' => $idsNuevos,
    ])->assertRedirect();

    expect($vendedor->permisos()->pluck('codigo')->sort()->values()->all())
        ->toBe(collect($codigosNuevos)->sort()->values()->all());
});

test('removing ROL_ADMINISTRAR from Administrador is rejected', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $admin = Rol::where('nombre', 'Administrador')->first();
    $idsSinRolAdministrar = Permiso::where('codigo', '!=', 'ROL_ADMINISTRAR')->pluck('id')->all();

    $response = $this->post('/roles/permisos', [
        'rol_id' => $admin->id,
        'permisos' => $idsSinRolAdministrar,
    ]);

    $response->assertSessionHasErrors('permisos');
    expect($admin->permisos()->where('codigo', 'ROL_ADMINISTRAR')->exists())->toBeTrue();
});

test('a Vendedor cannot reach the permisos matrix', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'vendedor@cafesigev.com', 'password' => 'Vendedor2026!']);

    $this->get('/roles/permisos')->assertForbidden();
    $this->post('/roles/permisos', ['rol_id' => 2, 'permisos' => []])->assertForbidden();
});
