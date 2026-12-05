<?php
// tests/Feature/LoteControllerTest.php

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

function crearProducto(int $categoriaId, int $vendedorId, string $codigo, array $overrides = []): Producto
{
    DB::table('productos')->insert(array_merge([
        'codigo' => $codigo,
        'nombre' => 'Café de Prueba',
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

test('a Vendedor with INV_ENTRADA registers an entrada for their own producto', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor.uno@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $vendedor = Usuario::where('email', 'vendedor.uno@cafesigev.com')->first();
    $producto = crearProducto($this->categoriaId, $vendedor->id, 'CAF-LOT-001');
    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $this->post('/lotes/entrada', [
        'producto_id' => $producto->id,
        'codigo' => 'LOTE-A',
        'fecha_vencimiento' => now()->addMonths(6)->toDateString(),
        'cantidad' => 20,
    ])->assertRedirect();

    $lote = Lote::where('producto_id', $producto->id)->where('codigo', 'LOTE-A')->first();
    expect($lote)->not->toBeNull();
    expect($lote->cantidad_disponible)->toBe(20);
    expect($producto->refresh()->cantidad_disponible)->toBe(20);

    $movimiento = MovimientoInventario::where('lote_id', $lote->id)->first();
    expect($movimiento->tipo)->toBe('entrada');
    expect($movimiento->cantidad)->toBe(20);
});

test('a second entrada with the same codigo sums to the existing lote instead of duplicating', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor.uno@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $vendedor = Usuario::where('email', 'vendedor.uno@cafesigev.com')->first();
    $producto = crearProducto($this->categoriaId, $vendedor->id, 'CAF-LOT-002');
    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $this->post('/lotes/entrada', [
        'producto_id' => $producto->id, 'codigo' => 'LOTE-A',
        'fecha_vencimiento' => now()->addMonths(6)->toDateString(), 'cantidad' => 20,
    ]);
    $this->post('/lotes/entrada', [
        'producto_id' => $producto->id, 'codigo' => 'LOTE-A',
        'fecha_vencimiento' => now()->addMonths(6)->toDateString(), 'cantidad' => 15,
    ]);

    expect(Lote::where('producto_id', $producto->id)->where('codigo', 'LOTE-A')->count())->toBe(1);
    $lote = Lote::where('producto_id', $producto->id)->where('codigo', 'LOTE-A')->first();
    expect($lote->cantidad_disponible)->toBe(35);
    expect($producto->refresh()->cantidad_disponible)->toBe(35);
});

test('the same lote codigo across different productos does not collide', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor.uno@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $vendedor = Usuario::where('email', 'vendedor.uno@cafesigev.com')->first();
    $productoUno = crearProducto($this->categoriaId, $vendedor->id, 'CAF-LOT-003');
    $productoDos = crearProducto($this->categoriaId, $vendedor->id, 'CAF-LOT-004');
    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $this->post('/lotes/entrada', [
        'producto_id' => $productoUno->id, 'codigo' => 'LOTE-X',
        'fecha_vencimiento' => now()->addMonths(6)->toDateString(), 'cantidad' => 10,
    ])->assertRedirect();
    $this->post('/lotes/entrada', [
        'producto_id' => $productoDos->id, 'codigo' => 'LOTE-X',
        'fecha_vencimiento' => now()->addMonths(6)->toDateString(), 'cantidad' => 5,
    ])->assertRedirect();

    expect(Lote::where('codigo', 'LOTE-X')->count())->toBe(2);
});

test('a Vendedor without PRO_VER_TODAS cannot register entrada for another Vendedors producto', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor.uno@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $vendedorUno = Usuario::where('email', 'vendedor.uno@cafesigev.com')->first();
    $productoAjeno = crearProducto($this->categoriaId, $vendedorUno->id, 'CAF-LOT-005');

    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Dos', 'email' => 'vendedor.dos@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'vendedor.dos@cafesigev.com', 'password' => 'Vendedor2026!']);

    $this->post('/lotes/entrada', [
        'producto_id' => $productoAjeno->id, 'codigo' => 'LOTE-A',
        'fecha_vencimiento' => now()->addMonths(6)->toDateString(), 'cantidad' => 10,
    ])->assertForbidden();
});

test('an Administrador can register entrada for any Vendedors producto', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor.uno@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $vendedor = Usuario::where('email', 'vendedor.uno@cafesigev.com')->first();
    $producto = crearProducto($this->categoriaId, $vendedor->id, 'CAF-LOT-006');

    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $this->post('/lotes/entrada', [
        'producto_id' => $producto->id, 'codigo' => 'LOTE-A',
        'fecha_vencimiento' => now()->addMonths(6)->toDateString(), 'cantidad' => 10,
    ])->assertRedirect();

    expect(Lote::where('producto_id', $producto->id)->count())->toBe(1);
});

test('a fecha_vencimiento before today fails validation', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor.uno@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $vendedor = Usuario::where('email', 'vendedor.uno@cafesigev.com')->first();
    $producto = crearProducto($this->categoriaId, $vendedor->id, 'CAF-LOT-007');
    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $response = $this->post('/lotes/entrada', [
        'producto_id' => $producto->id, 'codigo' => 'LOTE-A',
        'fecha_vencimiento' => now()->subDay()->toDateString(), 'cantidad' => 10,
    ]);

    $response->assertSessionHasErrors('fecha_vencimiento');
});

test('a cantidad of zero or less fails validation', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor.uno@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $vendedor = Usuario::where('email', 'vendedor.uno@cafesigev.com')->first();
    $producto = crearProducto($this->categoriaId, $vendedor->id, 'CAF-LOT-008');
    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $response = $this->post('/lotes/entrada', [
        'producto_id' => $producto->id, 'codigo' => 'LOTE-A',
        'fecha_vencimiento' => now()->addMonths(6)->toDateString(), 'cantidad' => 0,
    ]);

    $response->assertSessionHasErrors('cantidad');
});

test('toggling lote estado alternates without touching cantidad_disponible or creating a movimiento', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor.uno@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $vendedor = Usuario::where('email', 'vendedor.uno@cafesigev.com')->first();
    $producto = crearProducto($this->categoriaId, $vendedor->id, 'CAF-LOT-009');
    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $this->post('/lotes/entrada', [
        'producto_id' => $producto->id, 'codigo' => 'LOTE-A',
        'fecha_vencimiento' => now()->addMonths(6)->toDateString(), 'cantidad' => 20,
    ]);
    $lote = Lote::where('producto_id', $producto->id)->first();
    $movimientosAntes = MovimientoInventario::count();

    $this->post("/lotes/{$lote->id}/estado")->assertRedirect();

    $lote->refresh();
    expect($lote->estado)->toBe('inactivo');
    expect($lote->cantidad_disponible)->toBe(20);
    expect(MovimientoInventario::count())->toBe($movimientosAntes);
});

test('lotes por-vencer returns only active lotes with stock within range, including already expired', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor.uno@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $vendedor = Usuario::where('email', 'vendedor.uno@cafesigev.com')->first();
    $producto = crearProducto($this->categoriaId, $vendedor->id, 'CAF-LOT-010');

    DB::table('lotes')->insert([
        ['producto_id' => $producto->id, 'codigo' => 'DENTRO-RANGO', 'fecha_vencimiento' => now()->addDays(10)->toDateString(), 'fecha_ingreso' => now()->toDateString(), 'cantidad_disponible' => 5, 'estado' => 'activo'],
        ['producto_id' => $producto->id, 'codigo' => 'YA-VENCIDO', 'fecha_vencimiento' => now()->subDays(2)->toDateString(), 'fecha_ingreso' => now()->subDays(100)->toDateString(), 'cantidad_disponible' => 5, 'estado' => 'activo'],
        ['producto_id' => $producto->id, 'codigo' => 'SIN-STOCK', 'fecha_vencimiento' => now()->addDays(5)->toDateString(), 'fecha_ingreso' => now()->toDateString(), 'cantidad_disponible' => 0, 'estado' => 'activo'],
        ['producto_id' => $producto->id, 'codigo' => 'INACTIVO', 'fecha_vencimiento' => now()->addDays(5)->toDateString(), 'fecha_ingreso' => now()->toDateString(), 'cantidad_disponible' => 5, 'estado' => 'inactivo'],
        ['producto_id' => $producto->id, 'codigo' => 'FUERA-RANGO', 'fecha_vencimiento' => now()->addDays(60)->toDateString(), 'fecha_ingreso' => now()->toDateString(), 'cantidad_disponible' => 5, 'estado' => 'activo'],
    ]);

    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $response = $this->get('/lotes/por-vencer?dias=30');

    $response->assertOk()
        ->assertSee('DENTRO-RANGO')
        ->assertSee('YA-VENCIDO')
        ->assertDontSee('SIN-STOCK')
        ->assertDontSee('INACTIVO')
        ->assertDontSee('FUERA-RANGO');
});

test('a Vendedor without PRO_VER_TODAS gets 403 on estado for a nonexistent lote, not 404', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor.uno@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $this->post('/lotes/999999/estado')->assertForbidden();
});

test('a user without INV_ENTRADA or INV_CONSULTAR gets 403 on lotes routes', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Cliente Uno', 'email' => 'cliente.uno@cafesigev.com',
        'password_hash' => bcrypt('Cliente2026!'), 'rol_id' => 3, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'cliente.uno@cafesigev.com', 'password' => 'Cliente2026!']);

    $this->get('/lotes')->assertForbidden();
    $this->get('/lotes/entrada')->assertForbidden();
    $this->get('/lotes/por-vencer')->assertForbidden();
});
