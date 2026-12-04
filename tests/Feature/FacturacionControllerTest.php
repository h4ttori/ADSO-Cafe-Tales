<?php
// tests/Feature/FacturacionControllerTest.php
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);
});

it('admin puede ver el formulario de empresa vacío', function () {
    $this->get('/facturacion/empresa')
        ->assertOk()
        ->assertSee('Datos de la empresa');
});

it('admin puede guardar empresa nueva', function () {
    $this->post('/facturacion/empresa', [
        'nombre'      => 'Finca El Vergel S.A.S',
        'nit'         => '900123456-1',
        'direccion'   => 'Calle 10 # 5-20',
        'telefono'    => '3101234567',
        'correo'      => 'info@vergel.co',
        'ciudad'      => 'Manizales',
        'departamento' => 'Caldas',
    ])->assertRedirect('/facturacion/empresa');

    expect(DB::table('empresa')->count())->toBe(1);
});

it('admin puede actualizar empresa existente (sigue siendo una fila)', function () {
    DB::table('empresa')->insert([
        'fila_unica' => 1, 'nombre' => 'Viejo', 'nit' => '0',
        'direccion' => '-', 'telefono' => '0', 'correo' => 'x@x.co',
        'ciudad' => 'x', 'departamento' => 'x',
    ]);

    $this->post('/facturacion/empresa', [
        'nombre'      => 'Nuevo Nombre',
        'nit'         => '900999999-9',
        'direccion'   => 'Carrera 1',
        'telefono'    => '3009999999',
        'correo'      => 'nuevo@co.co',
        'ciudad'      => 'Bogotá',
        'departamento' => 'Cundinamarca',
    ])->assertRedirect('/facturacion/empresa');

    expect(DB::table('empresa')->count())->toBe(1);
    expect(DB::table('empresa')->first()->nombre)->toBe('Nuevo Nombre');
});

it('vendedor sin permiso EMP_ADMINISTRAR ve 403', function () {
    // El beforeEach dejó la sesión como admin; hay que cerrar antes de
    // abrir como vendedor (la ruta POST /login tiene middleware guest).
    $this->post('/logout');

    // Crear un usuario vendedor (rol_id = 2 no tiene EMP_ADMINISTRAR)
    DB::table('usuarios')->insert([
        'nombre'        => 'Vendedor Test',
        'email'         => 'vendedor.test@cafetales.com',
        'password_hash' => bcrypt('Vendedor2026!'),
        'rol_id'        => 2,
        'estado'        => 'activo',
        'created_at'    => now(),
    ]);
    $this->post('/login', ['email' => 'vendedor.test@cafetales.com', 'password' => 'Vendedor2026!']);
    $this->get('/facturacion/empresa')->assertForbidden();
});
