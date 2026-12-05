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

// ── Resoluciones ──────────────────────────────────────────
it('admin puede ver listado de resoluciones', function () {
    $this->get('/facturacion/resoluciones')->assertOk()->assertSee('Resoluciones');
});

it('admin puede crear resolución válida para sí mismo', function () {
    $vendedorId = DB::table('usuarios')->where('email', 'admin@cafesigev.com')->value('id');

    $this->post('/facturacion/resoluciones', [
        'vendedor_id' => $vendedorId,
        'numero'      => 'RES-001',
        'prefijo'     => 'FT',
        'rango_desde' => 1,
        'rango_hasta' => 1000,
        'fecha_desde' => '2026-01-01',
        'fecha_hasta' => '2026-12-31',
    ])->assertRedirect('/facturacion/resoluciones');

    expect(DB::table('resoluciones_facturacion')
        ->where('numero', 'RES-001')
        ->where('vendedor_id', $vendedorId)
        ->where('consecutivo_actual', 0)
        ->exists()
    )->toBeTrue();
});

it('admin puede crear una resolución para un Vendedor real, no solo para sí mismo', function () {
    $vendedorId = DB::table('usuarios')->insertGetId([
        'nombre'        => 'Vendedor Resolución',
        'email'         => 'vendedor.resolucion@test.com',
        'password_hash' => bcrypt('Vendedor2026!'),
        'rol_id'        => 2,
        'estado'        => 'activo',
        'created_at'    => now(),
    ]);

    $this->post('/facturacion/resoluciones', [
        'vendedor_id' => $vendedorId,
        'numero'      => 'RES-VEND-001',
        'prefijo'     => 'FT',
        'rango_desde' => 1,
        'rango_hasta' => 1000,
        'fecha_desde' => '2026-01-01',
        'fecha_hasta' => '2026-12-31',
    ])->assertRedirect('/facturacion/resoluciones');

    expect(DB::table('resoluciones_facturacion')
        ->where('numero', 'RES-VEND-001')
        ->where('vendedor_id', $vendedorId)
        ->exists()
    )->toBeTrue();
});

it('no se puede crear una resolución para un usuario sin VTA_REGISTRAR', function () {
    $clienteId = DB::table('usuarios')->insertGetId([
        'nombre'        => 'Cliente Sin Venta',
        'email'         => 'cliente.sinventa@test.com',
        'password_hash' => bcrypt('Cliente2026!'),
        'rol_id'        => 3,
        'estado'        => 'activo',
        'created_at'    => now(),
    ]);

    $this->post('/facturacion/resoluciones', [
        'vendedor_id' => $clienteId,
        'numero'      => 'RES-CLI-001',
        'prefijo'     => 'FT',
        'rango_desde' => 1,
        'rango_hasta' => 1000,
        'fecha_desde' => '2026-01-01',
        'fecha_hasta' => '2026-12-31',
    ])->assertSessionHasErrors('vendedor_id');

    expect(DB::table('resoluciones_facturacion')->where('numero', 'RES-CLI-001')->exists())->toBeFalse();
});

it('no se puede crear resolución con rango_hasta menor que rango_desde', function () {
    $vendedorId = DB::table('usuarios')->where('email', 'admin@cafesigev.com')->value('id');

    $this->post('/facturacion/resoluciones', [
        'vendedor_id' => $vendedorId,
        'numero'      => 'RES-002',
        'prefijo'     => 'FE',
        'rango_desde' => 500,
        'rango_hasta' => 100,
        'fecha_desde' => '2026-01-01',
        'fecha_hasta' => '2026-12-31',
    ])->assertSessionHasErrors('rango_hasta');
});

it('no se puede crear resolución con prefijo duplicado para el mismo vendedor', function () {
    // El seeder ya insertó una resolución con prefijo='FE' para admin
    $vendedorId = DB::table('usuarios')->where('email', 'admin@cafesigev.com')->value('id');

    $this->post('/facturacion/resoluciones', [
        'vendedor_id' => $vendedorId,
        'numero'      => 'RES-DUP',
        'prefijo'     => 'FE',
        'rango_desde' => 2000,
        'rango_hasta' => 3000,
        'fecha_desde' => '2027-01-01',
        'fecha_hasta' => '2027-12-31',
    ])->assertSessionHasErrors('prefijo');
});

it('admin puede activar/desactivar resolución', function () {
    $id = DB::table('resoluciones_facturacion')->insertGetId([
        'numero' => 'RES-TGL', 'vendedor_id' => DB::table('usuarios')
            ->where('email', 'admin@cafesigev.com')->value('id'),
        'prefijo' => 'FT', 'rango_desde' => 1, 'rango_hasta' => 100,
        'consecutivo_actual' => 0, 'fecha_desde' => '2026-01-01',
        'fecha_hasta' => '2026-12-31', 'estado' => 'activa',
    ]);

    $this->post("/facturacion/resoluciones/{$id}/estado")
        ->assertRedirect('/facturacion/resoluciones');

    expect(DB::table('resoluciones_facturacion')->find($id)->estado)->toBe('inactiva');
});

it('vendedor no puede cambiar estado de resolución de otro vendedor', function () {
    $adminId = DB::table('usuarios')->where('email', 'admin@cafesigev.com')->value('id');

    $id = DB::table('resoluciones_facturacion')->insertGetId([
        'numero' => 'RES-OWN', 'vendedor_id' => $adminId, 'prefijo' => 'FT2',
        'rango_desde' => 1, 'rango_hasta' => 100, 'consecutivo_actual' => 0,
        'fecha_desde' => '2026-01-01', 'fecha_hasta' => '2026-12-31', 'estado' => 'activa',
    ]);

    $this->post('/logout');

    // Dar RES_ADMINISTRAR al rol Vendedor para que pase la primera guardia
    $permisoId = DB::table('permisos')->where('codigo', 'RES_ADMINISTRAR')->value('id');
    DB::table('rol_permisos')->insert(['rol_id' => 2, 'permiso_id' => $permisoId]);

    DB::table('usuarios')->insert([
        'nombre'        => 'Otro Vendedor',
        'email'         => 'otro.vendedor@test.com',
        'password_hash' => bcrypt('Otro2026!'),
        'rol_id'        => 2,
        'estado'        => 'activo',
        'created_at'    => now(),
    ]);
    $this->post('/login', ['email' => 'otro.vendedor@test.com', 'password' => 'Otro2026!']);

    $this->post("/facturacion/resoluciones/{$id}/estado")
        ->assertForbidden();
});

it('vendedor sin RES_ADMINISTRAR recibe 403 (del guard externo) sobre una resolución inexistente, no 404', function () {
    $this->post('/logout');

    DB::table('usuarios')->insert([
        'nombre'        => 'Vendedor Sin Permiso',
        'email'         => 'vendedor.sinpermiso@test.com',
        'password_hash' => bcrypt('Vendedor2026!'),
        'rol_id'        => 2,
        'estado'        => 'activo',
        'created_at'    => now(),
    ]);
    $this->post('/login', ['email' => 'vendedor.sinpermiso@test.com', 'password' => 'Vendedor2026!']);

    $this->post('/facturacion/resoluciones/999999/estado')->assertForbidden();
});

it('vendedor con RES_ADMINISTRAR pero sin EMP_ADMINISTRAR recibe 403 (de resolverPropietario) sobre una resolución inexistente, no 404', function () {
    $this->post('/logout');

    // Mismo truco que "vendedor no puede cambiar estado de resolución de
    // otro vendedor": otorgar RES_ADMINISTRAR al rol Vendedor para que pase
    // el guard externo y la petición llegue hasta resolverPropietario(),
    // que es la rama que esta prueba necesita ejercitar.
    $permisoId = DB::table('permisos')->where('codigo', 'RES_ADMINISTRAR')->value('id');
    DB::table('rol_permisos')->insert(['rol_id' => 2, 'permiso_id' => $permisoId]);

    DB::table('usuarios')->insert([
        'nombre'        => 'Vendedor Con RES_ADMINISTRAR',
        'email'         => 'vendedor.resadmin@test.com',
        'password_hash' => bcrypt('Vendedor2026!'),
        'rol_id'        => 2,
        'estado'        => 'activo',
        'created_at'    => now(),
    ]);
    $this->post('/login', ['email' => 'vendedor.resadmin@test.com', 'password' => 'Vendedor2026!']);

    $this->post('/facturacion/resoluciones/999999/estado')->assertForbidden();
});
