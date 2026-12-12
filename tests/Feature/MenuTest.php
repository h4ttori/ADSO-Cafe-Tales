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

test('the menu shows Clientes for a Vendedor, who has CLI_CREAR', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor.clientes@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'vendedor.clientes@cafesigev.com', 'password' => 'Vendedor2026!']);

    $this->get('/')->assertSee('Clientes');
});

test('the menu hides Clientes for a Cliente, who lacks CLI_CREAR, CLI_EDITAR, and CLI_DESACTIVAR', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Cliente Uno', 'email' => 'cliente.clientes@cafesigev.com',
        'password_hash' => bcrypt('Cliente2026!'), 'rol_id' => 3, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'cliente.clientes@cafesigev.com', 'password' => 'Cliente2026!']);

    $this->get('/')->assertDontSee('Clientes');
});

test('the menu shows Inventario for a Vendedor, who has INV_CONSULTAR', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor.inventario@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'vendedor.inventario@cafesigev.com', 'password' => 'Vendedor2026!']);

    $this->get('/')->assertSee('Inventario');
});

test('the menu hides Inventario for a Cliente, who lacks INV_CONSULTAR, INV_ENTRADA, and INV_AJUSTAR', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Cliente Uno', 'email' => 'cliente.inventario@cafesigev.com',
        'password_hash' => bcrypt('Cliente2026!'), 'rol_id' => 3, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'cliente.inventario@cafesigev.com', 'password' => 'Cliente2026!']);

    $this->get('/')->assertDontSee('Inventario');
});

test('the menu shows Mi perfil for a Cliente', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Cliente Uno', 'email' => 'cliente.perfil@cafesigev.com',
        'password_hash' => bcrypt('Cliente2026!'), 'rol_id' => 3, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'cliente.perfil@cafesigev.com', 'password' => 'Cliente2026!']);

    $this->get('/')->assertSee('Mi perfil');
});

test('the menu shows Mi perfil for an Administrador', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $this->get('/')->assertSee('Mi perfil');
});

test('the navbar shows the Cafe Tales brand with the primary background', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $response = $this->get('/')->assertSee('Cafe Tales');
    $response->assertSee('navbar-dark bg-primary', false);
});

test('a guest sees a simple Cafés link and no dropdowns', function () {
    // Las páginas públicas (home, catálogo, productores, contacto) usan la
    // cabecera pública; un invitado no ve el menú de módulos.
    $response = $this->get(route('catalogo.index'));

    $response->assertSee('Cafés');
    $response->assertDontSee('navbar-dark bg-primary', false);
    $response->assertDontSee('Mis compras');
    $response->assertDontSee('Mi perfil');
});

test('a guest sees Iniciar sesión and Registrarse buttons instead of the user block', function () {
    $this->get(route('catalogo.index'))
        ->assertSee('Iniciar sesión')
        ->assertSee('Registrarse');
});

test('an authenticated user does not see the guest buttons', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $this->get('/')->assertDontSee('Registrarse');
});

test('the public home shows its own header with a login link for guests', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('es nuestra tradición')
        ->assertSee('Iniciar sesión')
        ->assertSee(route('catalogo.index'), false)
        ->assertSee('comunes/home/hero-caficultor.jpg', false)
        ->assertDontSee('navbar-dark bg-primary', false);
});

test('an authenticated user keeps the module menu on the home', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $this->get('/')
        ->assertOk()
        ->assertSee('navbar-dark bg-primary', false)
        ->assertSee('es nuestra tradición');
});
