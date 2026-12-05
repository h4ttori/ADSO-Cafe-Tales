<?php
// tests/Feature/ClienteControllerTest.php

use App\Models\Cliente;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    $this->ccId = DB::table('tipos_documento')->where('codigo', 'CC')->value('id');
    $this->nitId = DB::table('tipos_documento')->where('codigo', 'NIT')->value('id');
});

function datosCliente(int $tipoDocumentoId, array $overrides = []): array
{
    return array_merge([
        'tipo_documento_id' => $tipoDocumentoId,
        'documento' => '900100200',
        'nombre' => 'Cliente de Prueba',
        'telefono' => '3001234567',
        'email' => 'cliente.prueba@example.com',
        'direccion' => 'Calle 10 # 5-20',
    ], $overrides);
}

test('a Vendedor with CLI_CREAR can create a cliente with usuario_id left null', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor.uno@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $this->post('/clientes', datosCliente($this->ccId))->assertRedirect('/clientes');

    $creado = Cliente::where('documento', '900100200')->first();
    expect($creado)->not->toBeNull();
    expect($creado->usuario_id)->toBeNull();
    expect($creado->estado)->toBe('activo');
});

test('a Vendedor with CLI_EDITAR but not CLI_EDITAR_DOCUMENTO cannot change tipo_documento_id or documento', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor.uno@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    DB::table('clientes')->insert(datosCliente($this->ccId, ['documento' => '900100201', 'estado' => 'activo']));
    $cliente = Cliente::where('documento', '900100201')->first();

    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $this->put("/clientes/{$cliente->id}", datosCliente($this->nitId, [
        'documento' => '900100201', 'nombre' => 'Nombre Actualizado',
    ]))->assertRedirect('/clientes');

    $cliente->refresh();
    expect($cliente->nombre)->toBe('Nombre Actualizado');
    expect($cliente->tipo_documento_id)->toBe($this->ccId);
});

test('an Administrador with CLI_EDITAR_DOCUMENTO can change tipo_documento_id and documento', function () {
    DB::table('clientes')->insert(datosCliente($this->ccId, ['documento' => '900100202', 'estado' => 'activo']));
    $cliente = Cliente::where('documento', '900100202')->first();

    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $this->put("/clientes/{$cliente->id}", datosCliente($this->nitId, [
        'documento' => '900100299', 'nombre' => $cliente->nombre,
    ]))->assertRedirect('/clientes');

    $cliente->refresh();
    expect($cliente->tipo_documento_id)->toBe($this->nitId);
    expect($cliente->documento)->toBe('900100299');
});

test('an Administrador can deactivate a cliente without a linked usuario_id', function () {
    DB::table('clientes')->insert(datosCliente($this->ccId, ['documento' => '900100203', 'estado' => 'activo']));
    $cliente = Cliente::where('documento', '900100203')->first();

    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $this->post("/clientes/{$cliente->id}/estado")->assertRedirect('/clientes');

    expect($cliente->refresh()->estado)->toBe('inactivo');
});

test('an Administrador can deactivate a cliente with a linked usuario_id the same as one without', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Cliente Con Cuenta', 'email' => 'cliente.cuenta@cafesigev.com',
        'password_hash' => bcrypt('Cliente2026!'), 'rol_id' => 3, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $usuarioId = DB::table('usuarios')->where('email', 'cliente.cuenta@cafesigev.com')->value('id');
    DB::table('clientes')->insert(datosCliente($this->ccId, [
        'documento' => '900100204', 'estado' => 'activo', 'usuario_id' => $usuarioId,
    ]));
    $cliente = Cliente::where('documento', '900100204')->first();

    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $this->post("/clientes/{$cliente->id}/estado")->assertRedirect('/clientes');

    expect($cliente->refresh()->estado)->toBe('inactivo');
});

test('a user without CLI_CREAR, CLI_EDITAR, or CLI_DESACTIVAR gets 403 on the listing', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Cliente Uno', 'email' => 'cliente.uno@cafesigev.com',
        'password_hash' => bcrypt('Cliente2026!'), 'rol_id' => 3, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'cliente.uno@cafesigev.com', 'password' => 'Cliente2026!']);

    $this->get('/clientes')->assertForbidden();
});

test('the search box filters by nombre', function () {
    DB::table('clientes')->insert(datosCliente($this->ccId, ['documento' => '900100205', 'nombre' => 'Ana Torres', 'email' => 'ana.torres@example.com', 'estado' => 'activo']));
    DB::table('clientes')->insert(datosCliente($this->ccId, ['documento' => '900100206', 'nombre' => 'Luis Gómez', 'email' => 'luis.gomez@example.com', 'estado' => 'activo']));

    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $this->get('/clientes?q=Ana')->assertOk()->assertSee('Ana Torres')->assertDontSee('Luis Gómez');
});

test('the search box filters by documento', function () {
    DB::table('clientes')->insert(datosCliente($this->ccId, ['documento' => '900100207', 'nombre' => 'Primer Cliente', 'email' => 'primer.cliente@example.com', 'estado' => 'activo']));
    DB::table('clientes')->insert(datosCliente($this->ccId, ['documento' => '900100208', 'nombre' => 'Segundo Cliente', 'email' => 'segundo.cliente@example.com', 'estado' => 'activo']));

    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $this->get('/clientes?q=900100207')->assertOk()->assertSee('Primer Cliente')->assertDontSee('Segundo Cliente');
});

test('the search box filters by email', function () {
    DB::table('clientes')->insert(datosCliente($this->ccId, ['documento' => '900100209', 'nombre' => 'Primer Cliente', 'email' => 'unico@example.com', 'estado' => 'activo']));
    DB::table('clientes')->insert(datosCliente($this->ccId, ['documento' => '900100210', 'nombre' => 'Segundo Cliente', 'email' => 'otro@example.com', 'estado' => 'activo']));

    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $this->get('/clientes?q=unico@example.com')->assertOk()->assertSee('Primer Cliente')->assertDontSee('Segundo Cliente');
});

test('creating a cliente with a duplicate documento fails validation', function () {
    DB::table('clientes')->insert(datosCliente($this->ccId, ['documento' => '900100211', 'estado' => 'activo']));

    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $response = $this->post('/clientes', datosCliente($this->ccId, ['documento' => '900100211', 'email' => 'otro.email@example.com']));

    $response->assertSessionHasErrors('documento');
});

test('creating a cliente with a duplicate email fails validation', function () {
    DB::table('clientes')->insert(datosCliente($this->ccId, ['documento' => '900100212', 'email' => 'repetido@example.com', 'estado' => 'activo']));

    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $response = $this->post('/clientes', datosCliente($this->ccId, ['documento' => '900100213', 'email' => 'repetido@example.com']));

    $response->assertSessionHasErrors('email');
});

test('editing a cliente keeping its own email unchanged does not fail uniqueness validation', function () {
    DB::table('clientes')->insert(datosCliente($this->ccId, ['documento' => '900100214', 'email' => 'mismo@example.com', 'estado' => 'activo']));
    $cliente = Cliente::where('documento', '900100214')->first();

    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $this->put("/clientes/{$cliente->id}", datosCliente($this->ccId, [
        'documento' => '900100214', 'email' => 'mismo@example.com', 'nombre' => 'Nombre Nuevo',
    ]))->assertRedirect('/clientes');

    expect($cliente->refresh()->nombre)->toBe('Nombre Nuevo');
});

test('a Vendedor without CLI_DESACTIVAR gets 403 on a nonexistent cliente, not 404', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor.uno@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $this->post('/clientes/999999/estado')->assertForbidden();
});

test('the edit form shows the linked account email as read-only text for a cliente with usuario_id', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Cliente Con Cuenta', 'email' => 'vinculado@cafesigev.com',
        'password_hash' => bcrypt('Cliente2026!'), 'rol_id' => 3, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $usuarioId = DB::table('usuarios')->where('email', 'vinculado@cafesigev.com')->value('id');
    DB::table('clientes')->insert(datosCliente($this->ccId, [
        'documento' => '900100215', 'estado' => 'activo', 'usuario_id' => $usuarioId,
    ]));
    $cliente = Cliente::where('documento', '900100215')->first();

    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $this->get("/clientes/{$cliente->id}/editar")->assertOk()->assertSee('vinculado@cafesigev.com');
});
