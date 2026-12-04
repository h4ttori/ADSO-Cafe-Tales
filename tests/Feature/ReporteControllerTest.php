<?php
// tests/Feature/ReporteControllerTest.php
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);
});

it('admin ve el menú de reportes', function () {
    $this->get('/reportes')
        ->assertOk()
        ->assertSee('Productos más vendidos')
        ->assertSee('Ventas por vendedor')
        ->assertSee('Ingresos por periodo')
        ->assertSee('Ventas vs. entradas');
});

it('vendedor sin RPT_VER recibe 403 en el menú de reportes', function () {
    $this->post('/logout');
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Reportes', 'email' => 'vendedor.reportes@test.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2,
        'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'vendedor.reportes@test.com', 'password' => 'Vendedor2026!']);

    $this->get('/reportes')->assertForbidden();
});
