<?php
// tests/Feature/ZonaAccesoTest.php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed());

test('a protected route redirects a guest to /login', function () {
    $this->get('/productos')->assertRedirect('/login');
});

test('personal zone is reachable by Vendedor', function () {
    $this->postJson('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/logout');

    $this->post('/login', ['email' => 'vendedor@cafesigev.com', 'password' => 'Vendedor2026!']);

    $this->get('/productos')->assertOk();
});

test('administrador-only zone returns 403 for a Vendedor session, not 404', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'vendedor@cafesigev.com', 'password' => 'Vendedor2026!']);

    $this->get('/usuarios')->assertForbidden();
});

test('administrador-only zone is reachable by Administrador', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $this->get('/usuarios')->assertOk();
});
