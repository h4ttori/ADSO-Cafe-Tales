<?php
// tests/Feature/InventarioControllerTest.php

use App\Models\Lote;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    $this->categoriaId = DB::table('categorias')->where('nombre', 'Café en grano')->value('id');
});

function crearProductoInventario(int $categoriaId, int $vendedorId, string $codigo, array $overrides = []): Producto
{
    DB::table('productos')->insert(array_merge([
        'codigo' => $codigo,
        'nombre' => 'Café de Inventario',
        'categoria_id' => $categoriaId,
        'vendedor_id' => $vendedorId,
        'precio_compra' => 10000,
        'precio_venta' => 15000,
        'porcentaje_iva' => 19,
        'unidad_medida' => 'LB',
        'cantidad_disponible' => 0,
        'cantidad_minima' => 5,
        'estado' => 'activo',
    ], $overrides));

    return Producto::where('codigo', $codigo)->first();
}

function crearLoteDirecto(int $productoId, string $codigo, array $overrides = []): int
{
    DB::table('lotes')->insert(array_merge([
        'producto_id' => $productoId,
        'codigo' => $codigo,
        'fecha_vencimiento' => now()->addMonths(6)->toDateString(),
        'fecha_ingreso' => now()->toDateString(),
        'cantidad_disponible' => 50,
        'estado' => 'activo',
    ], $overrides));

    return DB::table('lotes')->where('producto_id', $productoId)->where('codigo', $codigo)->value('id');
}

test('index lists only the Vendedors own productos and flags low stock', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor.uno@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $vendedorUno = Usuario::where('email', 'vendedor.uno@cafesigev.com')->first();
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Dos', 'email' => 'vendedor.dos@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $vendedorDos = Usuario::where('email', 'vendedor.dos@cafesigev.com')->first();

    crearProductoInventario($this->categoriaId, $vendedorUno->id, 'CAF-INV-001', ['nombre' => 'Producto Propio', 'cantidad_disponible' => 2]);
    crearProductoInventario($this->categoriaId, $vendedorDos->id, 'CAF-INV-002', ['nombre' => 'Producto Ajeno', 'cantidad_disponible' => 20]);

    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $response = $this->get('/inventario');

    $response->assertOk()->assertSee('Producto Propio')->assertDontSee('Producto Ajeno')->assertSee('table-danger', false);
});

test('movimientos filters by producto_id', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);
    $adminId = Usuario::where('email', 'admin@cafesigev.com')->value('id');

    $productoA = crearProductoInventario($this->categoriaId, $adminId, 'CAF-INV-030');
    $productoB = crearProductoInventario($this->categoriaId, $adminId, 'CAF-INV-031');
    $loteA = crearLoteDirecto($productoA->id, 'LOTE-A');
    $loteB = crearLoteDirecto($productoB->id, 'LOTE-B');

    DB::table('movimientos_inventario')->insert([
        'producto_id' => $productoA->id, 'lote_id' => $loteA, 'tipo' => 'entrada', 'cantidad' => 10, 'usuario_id' => $adminId, 'fecha' => now(),
    ]);
    DB::table('movimientos_inventario')->insert([
        'producto_id' => $productoB->id, 'lote_id' => $loteB, 'tipo' => 'entrada', 'cantidad' => 10, 'usuario_id' => $adminId, 'fecha' => now(),
    ]);

    $response = $this->get("/inventario/movimientos?producto_id={$productoA->id}");

    $response->assertOk()->assertSee('CAF-INV-030')->assertDontSee('CAF-INV-031');
});

test('movimientos filters by tipo', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);
    $adminId = Usuario::where('email', 'admin@cafesigev.com')->value('id');

    $producto = crearProductoInventario($this->categoriaId, $adminId, 'CAF-INV-032');
    $lote = crearLoteDirecto($producto->id, 'LOTE-C', ['cantidad_disponible' => 1000]);

    DB::table('movimientos_inventario')->insert([
        'producto_id' => $producto->id, 'lote_id' => $lote, 'tipo' => 'entrada', 'cantidad' => 777, 'usuario_id' => $adminId, 'fecha' => now(),
    ]);
    DB::table('movimientos_inventario')->insert([
        'producto_id' => $producto->id, 'lote_id' => $lote, 'tipo' => 'ajuste_negativo', 'cantidad' => 333, 'usuario_id' => $adminId, 'fecha' => now(), 'motivo' => 'Merma',
    ]);

    $response = $this->get('/inventario/movimientos?tipo=ajuste_negativo');

    $response->assertOk()->assertSee('333')->assertDontSee('777');
});

test('movimientos filters by date range', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);
    $adminId = Usuario::where('email', 'admin@cafesigev.com')->value('id');

    $producto = crearProductoInventario($this->categoriaId, $adminId, 'CAF-INV-033');
    $lote = crearLoteDirecto($producto->id, 'LOTE-D', ['cantidad_disponible' => 1000]);

    DB::table('movimientos_inventario')->insert([
        'producto_id' => $producto->id, 'lote_id' => $lote, 'tipo' => 'ajuste_positivo', 'cantidad' => 111, 'usuario_id' => $adminId, 'fecha' => now()->subDays(10), 'motivo' => 'Antiguo',
    ]);
    DB::table('movimientos_inventario')->insert([
        'producto_id' => $producto->id, 'lote_id' => $lote, 'tipo' => 'ajuste_positivo', 'cantidad' => 222, 'usuario_id' => $adminId, 'fecha' => now(), 'motivo' => 'Reciente',
    ]);

    $response = $this->get('/inventario/movimientos?desde=' . now()->subDays(2)->toDateString());

    $response->assertOk()->assertSee('222')->assertDontSee('111');
});

test('registering an ajuste_positivo sums to lote and producto and records the motivo', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);
    $adminId = Usuario::where('email', 'admin@cafesigev.com')->value('id');

    $producto = crearProductoInventario($this->categoriaId, $adminId, 'CAF-INV-040', ['cantidad_disponible' => 10]);
    $loteId = crearLoteDirecto($producto->id, 'LOTE-E', ['cantidad_disponible' => 10]);

    $this->post('/inventario/movimiento', [
        'lote_id' => $loteId, 'tipo' => 'ajuste_positivo', 'cantidad' => 5, 'motivo' => 'Conteo físico halló de más',
    ])->assertRedirect('/inventario/movimientos');

    expect(Lote::find($loteId)->cantidad_disponible)->toBe(15);
    expect($producto->refresh()->cantidad_disponible)->toBe(15);
    $movimiento = MovimientoInventario::where('lote_id', $loteId)->where('tipo', 'ajuste_positivo')->first();
    expect($movimiento->motivo)->toBe('Conteo físico halló de más');
});

test('an ajuste_negativo that would leave the lote negative fails validation', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);
    $adminId = Usuario::where('email', 'admin@cafesigev.com')->value('id');

    $producto = crearProductoInventario($this->categoriaId, $adminId, 'CAF-INV-041');
    $loteId = crearLoteDirecto($producto->id, 'LOTE-F', ['cantidad_disponible' => 5]);

    $response = $this->post('/inventario/movimiento', [
        'lote_id' => $loteId, 'tipo' => 'ajuste_negativo', 'cantidad' => 10, 'motivo' => 'Faltante',
    ]);

    $response->assertSessionHasErrors('cantidad');
    expect(Lote::find($loteId)->cantidad_disponible)->toBe(5);
});

test('a valid baja_vencimiento subtracts correctly from lote and producto', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);
    $adminId = Usuario::where('email', 'admin@cafesigev.com')->value('id');

    $producto = crearProductoInventario($this->categoriaId, $adminId, 'CAF-INV-042', ['cantidad_disponible' => 20]);
    $loteId = crearLoteDirecto($producto->id, 'LOTE-G', ['cantidad_disponible' => 20]);

    $this->post('/inventario/movimiento', [
        'lote_id' => $loteId, 'tipo' => 'baja_vencimiento', 'cantidad' => 8, 'motivo' => 'Lote vencido, se descarta',
    ])->assertRedirect('/inventario/movimientos');

    expect(Lote::find($loteId)->cantidad_disponible)->toBe(12);
    expect($producto->refresh()->cantidad_disponible)->toBe(12);
});

test('submitting tipo entrada, salida, or devolucion to the manual endpoint is rejected', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);
    $adminId = Usuario::where('email', 'admin@cafesigev.com')->value('id');

    $producto = crearProductoInventario($this->categoriaId, $adminId, 'CAF-INV-043');
    $loteId = crearLoteDirecto($producto->id, 'LOTE-H', ['cantidad_disponible' => 20]);

    foreach (['entrada', 'salida', 'devolucion'] as $tipoRechazado) {
        $response = $this->post('/inventario/movimiento', [
            'lote_id' => $loteId, 'tipo' => $tipoRechazado, 'cantidad' => 5, 'motivo' => 'Intento inválido',
        ]);
        $response->assertSessionHasErrors('tipo');
    }

    expect(MovimientoInventario::where('lote_id', $loteId)->count())->toBe(0);
});

test('a Vendedor without INV_AJUSTAR gets 403 when attempting to register a movimiento', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor.uno@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $vendedor = Usuario::where('email', 'vendedor.uno@cafesigev.com')->first();
    $producto = crearProductoInventario($this->categoriaId, $vendedor->id, 'CAF-INV-044');
    $loteId = crearLoteDirecto($producto->id, 'LOTE-I', ['cantidad_disponible' => 20]);

    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $this->post('/inventario/movimiento', [
        'lote_id' => $loteId, 'tipo' => 'ajuste_positivo', 'cantidad' => 5, 'motivo' => 'Conteo',
    ])->assertForbidden();
});

test('a Vendedor granted INV_AJUSTAR can only adjust lotes of their own productos', function () {
    $permisoAjustarId = DB::table('permisos')->where('codigo', 'INV_AJUSTAR')->value('id');
    DB::table('rol_permisos')->insert(['rol_id' => 2, 'permiso_id' => $permisoAjustarId]);

    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor.uno@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $vendedorUno = Usuario::where('email', 'vendedor.uno@cafesigev.com')->first();
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Dos', 'email' => 'vendedor.dos@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $vendedorDos = Usuario::where('email', 'vendedor.dos@cafesigev.com')->first();

    $productoUno = crearProductoInventario($this->categoriaId, $vendedorUno->id, 'CAF-INV-050');
    $loteUno = crearLoteDirecto($productoUno->id, 'LOTE-PROPIO', ['cantidad_disponible' => 20]);

    $this->post('/login', ['email' => 'vendedor.dos@cafesigev.com', 'password' => 'Vendedor2026!']);

    $this->post('/inventario/movimiento', [
        'lote_id' => $loteUno, 'tipo' => 'ajuste_positivo', 'cantidad' => 5, 'motivo' => 'Conteo físico',
    ])->assertForbidden();

    $this->post('/logout');
    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $this->post('/inventario/movimiento', [
        'lote_id' => $loteUno, 'tipo' => 'ajuste_positivo', 'cantidad' => 5, 'motivo' => 'Conteo físico',
    ])->assertRedirect();

    expect(Lote::find($loteUno)->cantidad_disponible)->toBe(25);
});
