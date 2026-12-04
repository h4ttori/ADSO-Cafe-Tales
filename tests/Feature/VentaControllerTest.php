<?php
// tests/Feature/VentaControllerTest.php
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);
});

function crearProductoConLote(array $overrideProducto = [], array $overrideLote = []): array
{
    $vendedorId  = DB::table('usuarios')->where('email', 'admin@cafesigev.com')->value('id');
    $categoriaId = DB::table('categorias')->first()->id;

    $productoId = DB::table('productos')->insertGetId(array_merge([
        'codigo'              => 'TEST-' . uniqid(),
        'nombre'              => 'Café Test',
        'descripcion'         => 'desc',
        'categoria_id'        => $categoriaId,
        'finca_id'            => null,
        'vendedor_id'         => $vendedorId,
        'precio_compra'       => 20000,
        'precio_venta'        => 48000,
        'porcentaje_iva'      => 19,
        'unidad_medida'       => 'kg',
        'cantidad_disponible' => 20,
        'cantidad_minima'     => 1,
        'imagen'              => null,
        'estado'              => 'activo',
    ], $overrideProducto));

    $loteId = DB::table('lotes')->insertGetId(array_merge([
        'codigo'              => 'LOTE-' . uniqid(),
        'producto_id'         => $productoId,
        'cantidad_disponible' => 20,
        'fecha_ingreso'       => now()->toDateString(),
        'fecha_vencimiento'   => now()->addYear()->toDateString(),
        'estado'              => 'activo',
    ], $overrideLote));

    return compact('productoId', 'loteId');
}

it('vendedor puede ver el catálogo de ventas', function () {
    $this->get('/ventas/nueva')->assertOk()->assertSee('Registrar venta');
});

it('vendedor puede agregar producto al carrito', function () {
    ['loteId' => $loteId] = crearProductoConLote();

    $this->post('/ventas/carrito/agregar', ['lote_id' => $loteId, 'cantidad' => 2])
        ->assertRedirect();

    expect(session('carrito'))->toHaveKey($loteId);
    expect(session('carrito')[$loteId]['cantidad'])->toBe(2);
});

it('no se puede agregar más cantidad que el stock disponible', function () {
    ['loteId' => $loteId] = crearProductoConLote([], ['cantidad_disponible' => 5]);

    $this->post('/ventas/carrito/agregar', ['lote_id' => $loteId, 'cantidad' => 10])
        ->assertStatus(422);
});

it('vendedor puede quitar producto del carrito', function () {
    ['loteId' => $loteId] = crearProductoConLote();
    session(['carrito' => [$loteId => ['lote_id' => $loteId, 'cantidad' => 1]]]);

    $this->post('/ventas/carrito/quitar', ['lote_id' => $loteId])
        ->assertRedirect();

    expect(session('carrito'))->not->toHaveKey($loteId);
});

it('no se puede agregar lote vencido', function () {
    ['loteId' => $loteId] = crearProductoConLote([], [
        'fecha_ingreso'     => now()->subYear()->toDateString(),
        'fecha_vencimiento' => now()->subDay()->toDateString(),
    ]);

    $this->post('/ventas/carrito/agregar', ['lote_id' => $loteId, 'cantidad' => 1])
        ->assertStatus(404);
});

it('cliente no puede ver el catálogo de ventas (zona:personal)', function () {
    $this->post('/logout');

    DB::table('usuarios')->insert([
        'nombre'        => 'Cliente Test',
        'email'         => 'cliente.test@test.com',
        'password_hash' => bcrypt('Cliente2026!'),
        'rol_id'        => 3,
        'estado'        => 'activo',
        'created_at'    => now(),
    ]);
    $this->post('/login', ['email' => 'cliente.test@test.com', 'password' => 'Cliente2026!']);

    $this->get('/ventas/nueva')->assertForbidden();
});

it('vendedor puede ver los lotes de su propio producto', function () {
    ['productoId' => $productoId] = crearProductoConLote();

    $this->get("/ventas/lotes/{$productoId}")
        ->assertOk()
        ->assertSee('Elegir lote');
});

it('otro vendedor sin VTA_CONSULTAR_TODAS no puede ver lotes de producto ajeno', function () {
    // producto owned by admin (from beforeEach)
    ['productoId' => $productoId] = crearProductoConLote();

    $this->post('/logout');

    // Create a Vendedor — role 2 has VTA_REGISTRAR but NOT VTA_CONSULTAR_TODAS
    DB::table('usuarios')->insert([
        'nombre'        => 'Vendedor Lotes',
        'email'         => 'vendedor.lotes@test.com',
        'password_hash' => bcrypt('Vendedor2026!'),
        'rol_id'        => 2,
        'estado'        => 'activo',
        'created_at'    => now(),
    ]);
    $this->post('/login', ['email' => 'vendedor.lotes@test.com', 'password' => 'Vendedor2026!']);

    $this->get("/ventas/lotes/{$productoId}")
        ->assertForbidden();
});
