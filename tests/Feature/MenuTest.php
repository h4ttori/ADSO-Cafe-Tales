<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed());

test('the menu shows Reportes for an Administrador, who has RPT_VER', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $this->get('/')->assertSee('Reportes');
});

test('the menu hides Reportes for a Vendedor, who lacks RPT_VER', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'vendedor@cafesigev.com', 'password' => 'Vendedor2026!']);

    $this->get('/')->assertDontSee('Reportes');
});

test('the menu shows Categorías and Etiquetas for an Administrador, who has CAT_ADMINISTRAR and ETQ_ADMINISTRAR', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $this->get('/')->assertSee('Categorías')->assertSee('Etiquetas');
});

test('the menu hides Categorías and Etiquetas for a Vendedor, who lacks both permisos', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'vendedor@cafesigev.com', 'password' => 'Vendedor2026!']);

    $this->get('/')->assertDontSee('Categorías')->assertDontSee('Etiquetas');
});

test('the menu shows Fincas for a Vendedor, who has FIN_ADMINISTRAR', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'vendedor@cafesigev.com', 'password' => 'Vendedor2026!']);

    $this->get('/')->assertSee('Fincas');
});

test('the menu hides Fincas for a Cliente, who lacks FIN_ADMINISTRAR', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Cliente Uno', 'email' => 'cliente@cafesigev.com',
        'password_hash' => bcrypt('Cliente2026!'), 'rol_id' => 3, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'cliente@cafesigev.com', 'password' => 'Cliente2026!']);

    $this->get('/')->assertDontSee('Fincas');
});

test('the menu shows Productos for a Vendedor, who has PRO_CREAR', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor.productos@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'vendedor.productos@cafesigev.com', 'password' => 'Vendedor2026!']);

    $this->get('/')->assertSee('Productos');
});

test('the menu hides Productos for a Cliente, who lacks PRO_CREAR, PRO_EDITAR, and PRO_DESACTIVAR', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Cliente Uno', 'email' => 'cliente.productos@cafesigev.com',
        'password_hash' => bcrypt('Cliente2026!'), 'rol_id' => 3, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'cliente.productos@cafesigev.com', 'password' => 'Cliente2026!']);

    $this->get('/')->assertDontSee('Productos');
});
