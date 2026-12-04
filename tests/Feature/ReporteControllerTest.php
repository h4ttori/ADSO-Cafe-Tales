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

// ── Helpers compartidos por los reportes ──────────────────
function crearProductoParaReporte(array $overrides = []): array
{
    $vendedorId  = DB::table('usuarios')->where('email', 'admin@cafesigev.com')->value('id');
    $categoriaId = DB::table('categorias')->first()->id;

    $productoId = DB::table('productos')->insertGetId(array_merge([
        'codigo'              => 'RPT-' . uniqid(),
        'nombre'               => 'Café Reporte',
        'descripcion'          => 'desc',
        'categoria_id'         => $categoriaId,
        'finca_id'             => null,
        'vendedor_id'          => $vendedorId,
        'precio_compra'        => 20000,
        'precio_venta'         => 48000,
        'porcentaje_iva'       => 19,
        'unidad_medida'        => 'kg',
        'cantidad_disponible'  => 20,
        'cantidad_minima'      => 1,
        'imagen'               => null,
        'estado'               => 'activo',
    ], $overrides));

    $loteId = DB::table('lotes')->insertGetId([
        'codigo'              => 'LOTE-RPT-' . uniqid(),
        'producto_id'         => $productoId,
        'cantidad_disponible' => 20,
        'fecha_ingreso'       => now()->toDateString(),
        'fecha_vencimiento'   => now()->addYear()->toDateString(),
        'estado'              => 'activo',
    ]);

    return compact('productoId', 'loteId');
}

function crearResolucionParaReporte(int $vendedorId, string $prefijo): int
{
    return DB::table('resoluciones_facturacion')->insertGetId([
        'numero'             => 'RES-RPT-' . uniqid(),
        'vendedor_id'        => $vendedorId,
        'prefijo'            => $prefijo,
        'rango_desde'        => 1,
        'rango_hasta'        => 1000,
        'consecutivo_actual' => 0,
        'fecha_desde'        => now()->subDay()->toDateString(),
        'fecha_hasta'        => now()->addYear()->toDateString(),
        'estado'             => 'activa',
    ]);
}

function crearClienteParaReporte(): int
{
    $ccId = DB::table('tipos_documento')->where('codigo', 'CC')->value('id');
    return DB::table('clientes')->insertGetId([
        'nombre'            => 'Cliente Reporte',
        'tipo_documento_id' => $ccId,
        'documento'         => (string) random_int(10000000, 99999999),
        'estado'            => 'activo',
    ]);
}

function crearVentaConfirmada(array $datos): int
{
    return DB::table('ventas')->insertGetId(array_merge([
        'fecha'            => now(),
        'medio_pago'       => 'efectivo',
        'estado'           => 'confirmada',
        'motivo_anulacion' => null,
    ], $datos));
}

function crearDetalleVentaReporte(array $datos): void
{
    DB::table('detalle_ventas')->insert($datos);
}

function loginComoVendedorSinRpt(string $email): void
{
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Sin RPT', 'email' => $email,
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2,
        'estado' => 'activo', 'created_at' => now(),
    ]);
    test()->post('/logout');
    test()->post('/login', ['email' => $email, 'password' => 'Vendedor2026!']);
}

// ── Productos más vendidos ─────────────────────────────────
it('vendedor sin RPT_VER recibe 403 en mas-vendidos', function () {
    loginComoVendedorSinRpt('vendedor.rpt.masvendidos@test.com');
    $this->get('/reportes/mas-vendidos')->assertForbidden();
});

it('productos más vendidos ordena por unidades y excluye ventas anuladas', function () {
    $adminId = DB::table('usuarios')->where('email', 'admin@cafesigev.com')->value('id');
    $resoId  = crearResolucionParaReporte($adminId, 'FM');
    $clienteId = crearClienteParaReporte();

    ['productoId' => $productoA, 'loteId' => $loteA] = crearProductoParaReporte(['nombre' => 'Café A']);
    ['productoId' => $productoB, 'loteId' => $loteB] = crearProductoParaReporte(['nombre' => 'Café B']);

    $ventaId = crearVentaConfirmada([
        'cliente_id' => $clienteId, 'usuario_id' => $adminId, 'resolucion_id' => $resoId,
        'prefijo' => 'FM', 'consecutivo' => 1,
        'subtotal' => 80672, 'total_iva' => 15328, 'total' => 96000,
    ]);
    crearDetalleVentaReporte([
        'venta_id' => $ventaId, 'producto_id' => $productoA, 'lote_id' => $loteA,
        'cantidad' => 2, 'precio_unitario' => 48000, 'porcentaje_iva' => 19,
        'base_gravable' => 80672, 'valor_iva' => 15328, 'subtotal' => 96000,
    ]);
    crearDetalleVentaReporte([
        'venta_id' => $ventaId, 'producto_id' => $productoB, 'lote_id' => $loteB,
        'cantidad' => 1, 'precio_unitario' => 48000, 'porcentaje_iva' => 19,
        'base_gravable' => 40336, 'valor_iva' => 7664, 'subtotal' => 48000,
    ]);

    // Venta anulada con el mismo producto A — no debe contar
    $ventaAnuladaId = crearVentaConfirmada([
        'cliente_id' => $clienteId, 'usuario_id' => $adminId, 'resolucion_id' => $resoId,
        'prefijo' => 'FM', 'consecutivo' => 2,
        'subtotal' => 1, 'total_iva' => 0, 'total' => 1,
        'estado' => 'anulada', 'motivo_anulacion' => 'test',
    ]);
    crearDetalleVentaReporte([
        'venta_id' => $ventaAnuladaId, 'producto_id' => $productoA, 'lote_id' => $loteA,
        'cantidad' => 99, 'precio_unitario' => 48000, 'porcentaje_iva' => 19,
        'base_gravable' => 1, 'valor_iva' => 1, 'subtotal' => 1,
    ]);

    $response = $this->get('/reportes/mas-vendidos')->assertOk();
    $response->assertSeeInOrder(['Café A', 'Café B']);
    // Si la venta anulada (99 unidades, subtotal 1) se sumara por error,
    // Café A mostraría 101 unidades y $96.001 en vez de 2 y $96.000.
    $html = $response->getContent();
    expect($html)->toContain('>2<');
    expect($html)->not->toContain('>101<');
    $response->assertSee('96.000');
    $response->assertDontSee('96.001');
});

it('productos más vendidos respeta el parámetro limite', function () {
    $adminId = DB::table('usuarios')->where('email', 'admin@cafesigev.com')->value('id');
    $resoId  = crearResolucionParaReporte($adminId, 'FL');
    $clienteId = crearClienteParaReporte();

    ['productoId' => $productoA, 'loteId' => $loteA] = crearProductoParaReporte(['nombre' => 'Café Límite A']);
    ['productoId' => $productoB, 'loteId' => $loteB] = crearProductoParaReporte(['nombre' => 'Café Límite B']);

    $ventaId = crearVentaConfirmada([
        'cliente_id' => $clienteId, 'usuario_id' => $adminId, 'resolucion_id' => $resoId,
        'prefijo' => 'FL', 'consecutivo' => 1,
        'subtotal' => 1, 'total_iva' => 0, 'total' => 1,
    ]);
    crearDetalleVentaReporte([
        'venta_id' => $ventaId, 'producto_id' => $productoA, 'lote_id' => $loteA,
        'cantidad' => 5, 'precio_unitario' => 48000, 'porcentaje_iva' => 19,
        'base_gravable' => 1, 'valor_iva' => 1, 'subtotal' => 1,
    ]);
    crearDetalleVentaReporte([
        'venta_id' => $ventaId, 'producto_id' => $productoB, 'lote_id' => $loteB,
        'cantidad' => 3, 'precio_unitario' => 48000, 'porcentaje_iva' => 19,
        'base_gravable' => 1, 'valor_iva' => 1, 'subtotal' => 1,
    ]);

    $response = $this->get('/reportes/mas-vendidos?limite=1')->assertOk();
    $response->assertSee('Café Límite A');
    $response->assertDontSee('Café Límite B');
});

// ── Ventas por vendedor ─────────────────────────────────
it('vendedor sin RPT_VER recibe 403 en ventas-por-vendedor', function () {
    loginComoVendedorSinRpt('vendedor.rpt.porvendedor@test.com');
    $this->get('/reportes/ventas-por-vendedor')->assertForbidden();
});

it('ventas por vendedor agrupa por usuario y excluye anuladas', function () {
    $adminId = DB::table('usuarios')->where('email', 'admin@cafesigev.com')->value('id');
    $vendedorId = DB::table('usuarios')->insertGetId([
        'nombre' => 'Vendedor Reporte Ventas', 'email' => 'vendedor.rpt.ventas@test.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2,
        'estado' => 'activo', 'created_at' => now(),
    ]);

    $resoAdminId    = crearResolucionParaReporte($adminId, 'FVA');
    $resoVendedorId = crearResolucionParaReporte($vendedorId, 'FVB');
    $clienteId = crearClienteParaReporte();

    crearVentaConfirmada([
        'cliente_id' => $clienteId, 'usuario_id' => $adminId, 'resolucion_id' => $resoAdminId,
        'prefijo' => 'FVA', 'consecutivo' => 1,
        'subtotal' => 1, 'total_iva' => 0, 'total' => 100000,
    ]);
    // Dos ventas confirmadas del vendedor — deben agregarse en una sola fila
    crearVentaConfirmada([
        'cliente_id' => $clienteId, 'usuario_id' => $vendedorId, 'resolucion_id' => $resoVendedorId,
        'prefijo' => 'FVB', 'consecutivo' => 1,
        'subtotal' => 1, 'total_iva' => 0, 'total' => 50000,
    ]);
    crearVentaConfirmada([
        'cliente_id' => $clienteId, 'usuario_id' => $vendedorId, 'resolucion_id' => $resoVendedorId,
        'prefijo' => 'FVB', 'consecutivo' => 2,
        'subtotal' => 1, 'total_iva' => 0, 'total' => 30000,
    ]);
    // Venta anulada del vendedor — no debe sumar a su total ni a su conteo
    crearVentaConfirmada([
        'cliente_id' => $clienteId, 'usuario_id' => $vendedorId, 'resolucion_id' => $resoVendedorId,
        'prefijo' => 'FVB', 'consecutivo' => 3,
        'subtotal' => 1, 'total_iva' => 0, 'total' => 999999,
        'estado' => 'anulada', 'motivo_anulacion' => 'test',
    ]);

    $response = $this->get('/reportes/ventas-por-vendedor')->assertOk();
    $response->assertSee('Administrador del sistema');
    $response->assertSee('Vendedor Reporte Ventas');
    // Vendedor: 2 ventas confirmadas (50.000 + 30.000) deben agregarse en una sola fila de 80.000
    $response->assertSee('80.000');
    $response->assertDontSee('50.000'); // no debe aparecer como fila separada sin agregar
    $response->assertDontSee('30.000'); // no debe aparecer como fila separada sin agregar
    $response->assertDontSee('999999');
    $response->assertDontSee('1.079.999'); // 80.000 + 999.999 — si la anulada se sumara por error
});

// ── Ingresos por periodo ─────────────────────────────────
it('vendedor sin RPT_VER recibe 403 en ingresos', function () {
    loginComoVendedorSinRpt('vendedor.rpt.ingresos@test.com');
    $this->get('/reportes/ingresos')->assertForbidden();
});

it('ingresos suma subtotal, iva y total solo de ventas confirmadas', function () {
    $adminId = DB::table('usuarios')->where('email', 'admin@cafesigev.com')->value('id');
    $resoId  = crearResolucionParaReporte($adminId, 'FI');
    $clienteId = crearClienteParaReporte();

    crearVentaConfirmada([
        'cliente_id' => $clienteId, 'usuario_id' => $adminId, 'resolucion_id' => $resoId,
        'prefijo' => 'FI', 'consecutivo' => 1,
        'subtotal' => 80672, 'total_iva' => 15328, 'total' => 96000,
    ]);
    crearVentaConfirmada([
        'cliente_id' => $clienteId, 'usuario_id' => $adminId, 'resolucion_id' => $resoId,
        'prefijo' => 'FI', 'consecutivo' => 2,
        'subtotal' => 999999, 'total_iva' => 999999, 'total' => 999999,
        'estado' => 'anulada', 'motivo_anulacion' => 'test',
    ]);

    $response = $this->get('/reportes/ingresos')->assertOk();
    // Si la venta anulada (999999/999999/999999) se sumara por error, estos
    // valores exactos no aparecerían (la suma contaminada sería otra cifra).
    $response->assertSee('80.672') // base, formateado con number_format ',', '.'
        ->assertSee('15.328')      // iva
        ->assertSee('96.000');     // total
});

it('ingresos fuera del rango de fechas da cero sin error', function () {
    $adminId = DB::table('usuarios')->where('email', 'admin@cafesigev.com')->value('id');
    $resoId  = crearResolucionParaReporte($adminId, 'FIZ');
    $clienteId = crearClienteParaReporte();

    crearVentaConfirmada([
        'cliente_id' => $clienteId, 'usuario_id' => $adminId, 'resolucion_id' => $resoId,
        'prefijo' => 'FIZ', 'consecutivo' => 1,
        'subtotal' => 100, 'total_iva' => 19, 'total' => 119,
    ]);

    $this->get('/reportes/ingresos?desde=2000-01-01&hasta=2000-01-31')
        ->assertOk()
        ->assertSee('$0');
});

// ── Ventas vs. entradas ─────────────────────────────────
it('vendedor sin RPT_VER recibe 403 en ventas-vs-entradas', function () {
    loginComoVendedorSinRpt('vendedor.rpt.vsentradas@test.com');
    $this->get('/reportes/ventas-vs-entradas')->assertForbidden();
});

it('ventas vs entradas no cuenta la reversión de una anulación como recibido', function () {
    $adminId = DB::table('usuarios')->where('email', 'admin@cafesigev.com')->value('id');
    $resoId  = crearResolucionParaReporte($adminId, 'FVE');
    $clienteId = crearClienteParaReporte();

    ['productoId' => $productoId, 'loteId' => $loteId] = crearProductoParaReporte(['nombre' => 'Café VsEntradas']);

    // Entrada real (recepción de mercancía) — motivo NULL
    DB::table('movimientos_inventario')->insert([
        'producto_id' => $productoId, 'lote_id' => $loteId,
        'tipo' => 'entrada', 'cantidad' => 20, 'fecha' => now(),
        'motivo' => null, 'usuario_id' => $adminId,
    ]);

    // Venta confirmada de 5 unidades
    $ventaId = crearVentaConfirmada([
        'cliente_id' => $clienteId, 'usuario_id' => $adminId, 'resolucion_id' => $resoId,
        'prefijo' => 'FVE', 'consecutivo' => 1,
        'subtotal' => 1, 'total_iva' => 0, 'total' => 1,
    ]);
    crearDetalleVentaReporte([
        'venta_id' => $ventaId, 'producto_id' => $productoId, 'lote_id' => $loteId,
        'cantidad' => 5, 'precio_unitario' => 48000, 'porcentaje_iva' => 19,
        'base_gravable' => 1, 'valor_iva' => 1, 'subtotal' => 1,
    ]);

    // Venta anulada de 7 unidades — su reversión de stock inserta tipo='entrada'
    // con motivo='Anulación ...' y NO debe sumarse a "Recibido"
    $ventaAnuladaId = crearVentaConfirmada([
        'cliente_id' => $clienteId, 'usuario_id' => $adminId, 'resolucion_id' => $resoId,
        'prefijo' => 'FVE', 'consecutivo' => 2,
        'subtotal' => 1, 'total_iva' => 0, 'total' => 1,
        'estado' => 'anulada', 'motivo_anulacion' => 'test',
    ]);
    crearDetalleVentaReporte([
        'venta_id' => $ventaAnuladaId, 'producto_id' => $productoId, 'lote_id' => $loteId,
        'cantidad' => 7, 'precio_unitario' => 48000, 'porcentaje_iva' => 19,
        'base_gravable' => 1, 'valor_iva' => 1, 'subtotal' => 1,
    ]);
    DB::table('movimientos_inventario')->insert([
        'producto_id' => $productoId, 'lote_id' => $loteId,
        'tipo' => 'entrada', 'cantidad' => 7, 'fecha' => now(),
        'motivo' => 'Anulación FVE-00002', 'usuario_id' => $adminId,
    ]);

    $response = $this->get('/reportes/ventas-vs-entradas')->assertOk();
    $response->assertSee('Café VsEntradas');

    // Vendido = 5 (la venta anulada no cuenta); Recibido = 20 (solo la entrada real, no la reversión de 7)
    $html = $response->getContent();
    expect($html)->toContain('>5<');
    expect($html)->toContain('>20<');
    expect($html)->not->toContain('>27<'); // 20 + 7 sería el valor incorrecto si no se filtrara motivo
});

it('ventas vs entradas respeta el rango de fechas en ambos lados', function () {
    $adminId = DB::table('usuarios')->where('email', 'admin@cafesigev.com')->value('id');
    $resoId  = crearResolucionParaReporte($adminId, 'FVF');
    $clienteId = crearClienteParaReporte();

    ['productoId' => $productoId, 'loteId' => $loteId] = crearProductoParaReporte(['nombre' => 'Café Fuera Rango']);

    DB::table('movimientos_inventario')->insert([
        'producto_id' => $productoId, 'lote_id' => $loteId,
        'tipo' => 'entrada', 'cantidad' => 10, 'fecha' => now()->subYears(2),
        'motivo' => null, 'usuario_id' => $adminId,
    ]);

    $this->get('/reportes/ventas-vs-entradas?desde=' . now()->toDateString() . '&hasta=' . now()->toDateString())
        ->assertOk()
        ->assertDontSee('Café Fuera Rango');
});
