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

it('el catálogo de ventas muestra la imagen del producto desde el disco r2, no desde storage local', function () {
    crearProductoConLote(['imagen' => 'productos/cafe-test.jpg']);

    $urlEsperada = \Illuminate\Support\Facades\Storage::disk('r2')->url('productos/cafe-test.jpg');

    $response = $this->get('/ventas/nueva')->assertOk();
    $response->assertSee($urlEsperada, false);
    $response->assertDontSee(asset('storage/productos/cafe-test.jpg'), false);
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

it('otro vendedor sin VTA_CONSULTAR_TODAS recibe 403 (no 404) al pedir lotes de un producto inexistente', function () {
    $this->post('/logout');

    DB::table('usuarios')->insert([
        'nombre'        => 'Vendedor Lotes Inexistente',
        'email'         => 'vendedor.lotes.inexistente@test.com',
        'password_hash' => bcrypt('Vendedor2026!'),
        'rol_id'        => 2,
        'estado'        => 'activo',
        'created_at'    => now(),
    ]);
    $this->post('/login', ['email' => 'vendedor.lotes.inexistente@test.com', 'password' => 'Vendedor2026!']);

    $this->get('/ventas/lotes/999999')->assertForbidden();
});

// ── facturar() ────────────────────────────────────────────
function crearResolucionParaVendedor(): int
{
    $vendedorId = DB::table('usuarios')->where('email', 'admin@cafesigev.com')->value('id');
    // Deactivate seeder resolution to avoid non-deterministic firstOrFail() picks
    DB::table('resoluciones_facturacion')->where('vendedor_id', $vendedorId)->update(['estado' => 'inactiva']);
    return DB::table('resoluciones_facturacion')->insertGetId([
        'numero'              => 'RES-TEST-' . uniqid(),
        'vendedor_id'         => $vendedorId,
        'prefijo'             => 'FT',
        'rango_desde'         => 1,
        'rango_hasta'         => 1000,
        'consecutivo_actual'  => 0,
        'fecha_desde'         => now()->subDay()->toDateString(),
        'fecha_hasta'         => now()->addYear()->toDateString(),
        'estado'              => 'activa',
    ]);
}

it('facturar crea venta y descuenta stock', function () {
    ['loteId' => $loteId, 'productoId' => $productoId] = crearProductoConLote([], ['cantidad_disponible' => 10]);
    crearResolucionParaVendedor();

    $ccId = DB::table('tipos_documento')->where('codigo', 'CC')->value('id');
    $clienteId = DB::table('clientes')->insertGetId([
        'nombre'            => 'Cliente Test',
        'tipo_documento_id' => $ccId,
        'documento'         => '99999',
        'estado'            => 'activo',
    ]);

    session(['carrito' => [
        $loteId => [
            'lote_id'           => $loteId,
            'producto_id'       => $productoId,
            'nombre_producto'   => 'Café Test',
            'codigo_lote'       => 'L-01',
            'fecha_vencimiento' => now()->addYear()->toDateString(),
            'precio_unitario'   => 48000.00,
            'porcentaje_iva'    => 19.0,
            'cantidad'          => 2,
        ],
    ]]);

    $this->post('/ventas/facturar', [
        'cliente_id' => $clienteId,
        'medio_pago' => 'efectivo',
    ])->assertRedirect();

    expect(DB::table('ventas')->count())->toBe(1);
    expect(DB::table('detalle_ventas')->count())->toBe(1);
    expect(DB::table('movimientos_inventario')->where('tipo', 'salida')->count())->toBe(1);
    expect(DB::table('lotes')->where('id', $loteId)->value('cantidad_disponible'))->toBe(8);
    expect(DB::table('resoluciones_facturacion')->where('prefijo', 'FT')->value('consecutivo_actual'))->toBe(1);
    expect(session('carrito'))->toBeEmpty();
});

it('facturar falla si el carrito está vacío', function () {
    $ccId = DB::table('tipos_documento')->where('codigo', 'CC')->value('id');
    $clienteId = DB::table('clientes')->insertGetId([
        'nombre'            => 'C',
        'tipo_documento_id' => $ccId,
        'documento'         => '00001',
        'estado'            => 'activo',
    ]);
    session(['carrito' => []]);

    $this->post('/ventas/facturar', ['cliente_id' => $clienteId, 'medio_pago' => 'efectivo'])
        ->assertStatus(422);
});

it('facturar falla sin resolución activa del vendedor', function () {
    // Deactivate all resolutions so none is active
    DB::table('resoluciones_facturacion')->update(['estado' => 'inactiva']);

    ['loteId' => $loteId, 'productoId' => $productoId] = crearProductoConLote();
    $ccId = DB::table('tipos_documento')->where('codigo', 'CC')->value('id');
    $clienteId = DB::table('clientes')->insertGetId([
        'nombre'            => 'C2',
        'tipo_documento_id' => $ccId,
        'documento'         => '00002',
        'estado'            => 'activo',
    ]);

    session(['carrito' => [
        $loteId => [
            'lote_id'           => $loteId,
            'producto_id'       => $productoId,
            'nombre_producto'   => 'X',
            'codigo_lote'       => 'L',
            'fecha_vencimiento' => now()->addYear()->toDateString(),
            'precio_unitario'   => 48000.0,
            'porcentaje_iva'    => 19.0,
            'cantidad'          => 1,
        ],
    ]]);

    $this->post('/ventas/facturar', ['cliente_id' => $clienteId, 'medio_pago' => 'efectivo'])
        ->assertRedirect();

    expect(session()->has('error'))->toBeTrue();
    expect(DB::table('ventas')->count())->toBe(0);
});

// ── factura() ─────────────────────────────────────────────
it('vendedor puede ver la factura de una venta propia', function () {
    $resoId = crearResolucionParaVendedor();
    $adminId = DB::table('usuarios')->where('email', 'admin@cafesigev.com')->value('id');

    $ccId = DB::table('tipos_documento')->where('codigo', 'CC')->value('id');
    $clienteId = DB::table('clientes')->insertGetId([
        'nombre'            => 'C',
        'tipo_documento_id' => $ccId,
        'documento'         => '33333',
        'estado'            => 'activo',
    ]);

    $ventaId = DB::table('ventas')->insertGetId([
        'cliente_id'    => $clienteId,
        'usuario_id'    => $adminId,
        'resolucion_id' => $resoId,
        'prefijo'       => 'FT',
        'consecutivo'   => 1,
        'fecha'         => now(),
        'subtotal'      => 80672,
        'total_iva'     => 15328,
        'total'         => 96000,
        'medio_pago'    => 'efectivo',
        'estado'        => 'confirmada',
    ]);

    $this->get("/ventas/{$ventaId}/factura")
        ->assertOk()
        ->assertSee('FT-00001');
});

it('la factura usa su propia hoja de estilos, aislada de marca.css', function () {
    $manifestPath = public_path('build/manifest.json');
    abort_unless(file_exists($manifestPath), 500, 'Falta public/build/manifest.json — correr "npm run build" antes de los tests.');
    $manifest = json_decode(file_get_contents($manifestPath), true);

    $resoId = crearResolucionParaVendedor();
    $adminId = DB::table('usuarios')->where('email', 'admin@cafesigev.com')->value('id');

    $ccId = DB::table('tipos_documento')->where('codigo', 'CC')->value('id');
    $clienteId = DB::table('clientes')->insertGetId([
        'nombre'            => 'C',
        'tipo_documento_id' => $ccId,
        'documento'         => '66666',
        'estado'            => 'activo',
    ]);

    $ventaId = DB::table('ventas')->insertGetId([
        'cliente_id'    => $clienteId,
        'usuario_id'    => $adminId,
        'resolucion_id' => $resoId,
        'prefijo'       => 'FT',
        'consecutivo'   => 1,
        'fecha'         => now(),
        'subtotal'      => 1,
        'total_iva'     => 0,
        'total'         => 1,
        'medio_pago'    => 'efectivo',
        'estado'        => 'confirmada',
    ]);

    $response = $this->get("/ventas/{$ventaId}/factura")->assertOk();

    $response->assertSee($manifest['resources/css/factura.css']['file'], false);
    $response->assertDontSee($manifest['resources/css/app.css']['file'], false);
});

it('vendedor sin VTA_CONSULTAR_TODAS no puede ver factura ajena', function () {
    $adminId = DB::table('usuarios')->where('email', 'admin@cafesigev.com')->value('id');
    $resoId = crearResolucionParaVendedor();

    $ccId = DB::table('tipos_documento')->where('codigo', 'CC')->value('id');
    $clienteId = DB::table('clientes')->insertGetId([
        'nombre'            => 'C',
        'tipo_documento_id' => $ccId,
        'documento'         => '44444',
        'estado'            => 'activo',
    ]);

    $ventaId = DB::table('ventas')->insertGetId([
        'cliente_id'    => $clienteId,
        'usuario_id'    => $adminId,
        'resolucion_id' => $resoId,
        'prefijo'       => 'FT',
        'consecutivo'   => 1,
        'fecha'         => now(),
        'subtotal'      => 1,
        'total_iva'     => 0,
        'total'         => 1,
        'medio_pago'    => 'efectivo',
        'estado'        => 'confirmada',
    ]);

    $this->post('/logout');
    DB::table('usuarios')->insert([
        'nombre'        => 'Vendedor Factura',
        'email'         => 'vendedor.factura@test.com',
        'password_hash' => bcrypt('Vendedor2026!'),
        'rol_id'        => 2,
        'estado'        => 'activo',
        'created_at'    => now(),
    ]);
    $this->post('/login', ['email' => 'vendedor.factura@test.com', 'password' => 'Vendedor2026!']);

    $this->get("/ventas/{$ventaId}/factura")->assertForbidden();
});

it('vendedor sin VTA_CONSULTAR_TODAS recibe 403 (no 404) al pedir la factura de una venta inexistente', function () {
    $this->post('/logout');

    DB::table('usuarios')->insert([
        'nombre'        => 'Vendedor Factura Inexistente',
        'email'         => 'vendedor.factura.inexistente@test.com',
        'password_hash' => bcrypt('Vendedor2026!'),
        'rol_id'        => 2,
        'estado'        => 'activo',
        'created_at'    => now(),
    ]);
    $this->post('/login', ['email' => 'vendedor.factura.inexistente@test.com', 'password' => 'Vendedor2026!']);

    $this->get('/ventas/999999/factura')->assertForbidden();
});

// ── index() ───────────────────────────────────────────────
it('vendedor ve sólo sus propias ventas por defecto', function () {
    // Create admin's venta (admin logged in from beforeEach)
    $adminId = DB::table('usuarios')->where('email', 'admin@cafesigev.com')->value('id');
    $resoId  = crearResolucionParaVendedor();   // FT resolution for admin, FE deactivated

    $ccId      = DB::table('tipos_documento')->where('codigo', 'CC')->value('id');
    $clienteId = DB::table('clientes')->insertGetId([
        'nombre'            => 'C',
        'tipo_documento_id' => $ccId,
        'documento'         => '55555',
        'estado'            => 'activo',
    ]);
    DB::table('ventas')->insert([
        'cliente_id'    => $clienteId,
        'usuario_id'    => $adminId,
        'resolucion_id' => $resoId,
        'prefijo'       => 'FT', 'consecutivo' => 1, 'fecha' => now(),
        'subtotal'      => 1, 'total_iva' => 0, 'total' => 1,
        'medio_pago'    => 'efectivo', 'estado' => 'confirmada',
    ]);

    // Switch to Vendedor (rol_id=2 → VTA_CONSULTAR_PROPIAS but NOT VTA_CONSULTAR_TODAS)
    $this->post('/logout');
    $vendedorId = DB::table('usuarios')->insertGetId([
        'nombre'        => 'Vendedor Index',
        'email'         => 'vendedor.index@test.com',
        'password_hash' => bcrypt('Vendedor2026!'),
        'rol_id'        => 2,
        'estado'        => 'activo',
        'created_at'    => now(),
    ]);
    $this->post('/login', ['email' => 'vendedor.index@test.com', 'password' => 'Vendedor2026!']);

    // Create Vendedor's own resolution (FV prefix — no conflict)
    $vendedorResoId = DB::table('resoluciones_facturacion')->insertGetId([
        'numero'              => 'RES-VND-' . uniqid(),
        'vendedor_id'         => $vendedorId,
        'prefijo'             => 'FV',
        'rango_desde'         => 1, 'rango_hasta' => 100, 'consecutivo_actual' => 0,
        'fecha_desde'         => now()->subDay()->toDateString(),
        'fecha_hasta'         => now()->addYear()->toDateString(),
        'estado'              => 'activa',
    ]);

    DB::table('ventas')->insert([
        'cliente_id'    => $clienteId,
        'usuario_id'    => $vendedorId,
        'resolucion_id' => $vendedorResoId,
        'prefijo'       => 'FV', 'consecutivo' => 1, 'fecha' => now(),
        'subtotal'      => 1, 'total_iva' => 0, 'total' => 1,
        'medio_pago'    => 'efectivo', 'estado' => 'confirmada',
    ]);

    $response = $this->get('/ventas')->assertOk();
    $response->assertSee('FV-00001');       // own venta
    $response->assertDontSee('FT-00001');   // admin's venta — must NOT appear
});

// ── anular() ──────────────────────────────────────────────
it('admin puede anular su propia venta', function () {
    $adminId = DB::table('usuarios')->where('email', 'admin@cafesigev.com')->value('id');
    $resoId  = crearResolucionParaVendedor();

    $ccId = DB::table('tipos_documento')->where('codigo', 'CC')->value('id');
    $clienteId = DB::table('clientes')->insertGetId([
        'nombre'            => 'C',
        'tipo_documento_id' => $ccId,
        'documento'         => '77777',
        'estado'            => 'activo',
    ]);

    $ventaId = DB::table('ventas')->insertGetId([
        'cliente_id'       => $clienteId,
        'usuario_id'       => $adminId,
        'resolucion_id'    => $resoId,
        'prefijo'          => 'FT',
        'consecutivo'      => 1,
        'fecha'            => now(),
        'subtotal'         => 1,
        'total_iva'        => 0,
        'total'            => 1,
        'medio_pago'       => 'efectivo',
        'estado'           => 'confirmada',
        'motivo_anulacion' => null,
    ]);

    $this->post("/ventas/{$ventaId}/anular", ['motivo_anulacion' => 'Error de precio'])
        ->assertRedirect();

    expect(DB::table('ventas')->where('id', $ventaId)->value('estado'))->toBe('anulada');
    expect(DB::table('ventas')->where('id', $ventaId)->value('motivo_anulacion'))->toBe('Error de precio');
});

it('vendedor sin VTA_ANULAR no puede anular', function () {
    $adminId = DB::table('usuarios')->where('email', 'admin@cafesigev.com')->value('id');
    $resoId  = crearResolucionParaVendedor();

    $ccId = DB::table('tipos_documento')->where('codigo', 'CC')->value('id');
    $clienteId = DB::table('clientes')->insertGetId([
        'nombre'            => 'C',
        'tipo_documento_id' => $ccId,
        'documento'         => '88888',
        'estado'            => 'activo',
    ]);

    $ventaId = DB::table('ventas')->insertGetId([
        'cliente_id'       => $clienteId,
        'usuario_id'       => $adminId,
        'resolucion_id'    => $resoId,
        'prefijo'          => 'FT',
        'consecutivo'      => 1,
        'fecha'            => now(),
        'subtotal'         => 1,
        'total_iva'        => 0,
        'total'            => 1,
        'medio_pago'       => 'efectivo',
        'estado'           => 'confirmada',
        'motivo_anulacion' => null,
    ]);

    $this->post('/logout');
    DB::table('usuarios')->insert([
        'nombre'        => 'Vendedor Anular',
        'email'         => 'vendedor.anular@test.com',
        'password_hash' => bcrypt('Vendedor2026!'),
        'rol_id'        => 2,
        'estado'        => 'activo',
        'created_at'    => now(),
    ]);
    $this->post('/login', ['email' => 'vendedor.anular@test.com', 'password' => 'Vendedor2026!']);

    $this->post("/ventas/{$ventaId}/anular", ['motivo_anulacion' => 'test'])
        ->assertForbidden();
});

it('no se puede anular una venta ya anulada', function () {
    $adminId = DB::table('usuarios')->where('email', 'admin@cafesigev.com')->value('id');
    $resoId  = crearResolucionParaVendedor();

    $ccId = DB::table('tipos_documento')->where('codigo', 'CC')->value('id');
    $clienteId = DB::table('clientes')->insertGetId([
        'nombre'            => 'C',
        'tipo_documento_id' => $ccId,
        'documento'         => '99999',
        'estado'            => 'activo',
    ]);

    $ventaId = DB::table('ventas')->insertGetId([
        'cliente_id'       => $clienteId,
        'usuario_id'       => $adminId,
        'resolucion_id'    => $resoId,
        'prefijo'          => 'FT',
        'consecutivo'      => 1,
        'fecha'            => now(),
        'subtotal'         => 1,
        'total_iva'        => 0,
        'total'            => 1,
        'medio_pago'       => 'efectivo',
        'estado'           => 'anulada',
        'motivo_anulacion' => 'Ya estaba anulada',
    ]);

    $this->post("/ventas/{$ventaId}/anular", ['motivo_anulacion' => 'intento'])
        ->assertStatus(422);
});

it('vendedor sin VTA_ANULAR recibe 403 (no 404) al anular una venta inexistente', function () {
    $this->post('/logout');

    DB::table('usuarios')->insert([
        'nombre'        => 'Vendedor Anular Inexistente',
        'email'         => 'vendedor.anular.inexistente@test.com',
        'password_hash' => bcrypt('Vendedor2026!'),
        'rol_id'        => 2,
        'estado'        => 'activo',
        'created_at'    => now(),
    ]);
    $this->post('/login', ['email' => 'vendedor.anular.inexistente@test.com', 'password' => 'Vendedor2026!']);

    $this->post('/ventas/999999/anular', ['motivo_anulacion' => 'test'])->assertForbidden();
});

// ── misCompras() ──────────────────────────────────────────
it('cliente autenticado puede ver sus compras', function () {
    $this->post('/logout');

    $usuarioId = DB::table('usuarios')->insertGetId([
        'nombre'        => 'Cliente Compras',
        'email'         => 'cliente.compras@test.com',
        'password_hash' => bcrypt('Cliente2026!'),
        'rol_id'        => 3,
        'estado'        => 'activo',
        'created_at'    => now(),
    ]);
    $this->post('/login', ['email' => 'cliente.compras@test.com', 'password' => 'Cliente2026!']);

    // Vinculado por usuario_id (la FK real), no por email coincidente.
    $ccId = DB::table('tipos_documento')->where('codigo', 'CC')->value('id');
    $clienteId = DB::table('clientes')->insertGetId([
        'nombre'            => 'Cliente Compras',
        'tipo_documento_id' => $ccId,
        'documento'         => '11112',
        'email'             => 'cliente.compras@test.com',
        'estado'            => 'activo',
        'usuario_id'        => $usuarioId,
    ]);

    // Create a venta for this client using admin's FT resolution
    $adminId = DB::table('usuarios')->where('email', 'admin@cafesigev.com')->value('id');
    $resoId  = crearResolucionParaVendedor();
    DB::table('ventas')->insert([
        'cliente_id'       => $clienteId,
        'usuario_id'       => $adminId,
        'resolucion_id'    => $resoId,
        'prefijo'          => 'FT',
        'consecutivo'      => 1,
        'fecha'            => now(),
        'subtotal'         => 1,
        'total_iva'        => 0,
        'total'            => 1,
        'medio_pago'       => 'efectivo',
        'estado'           => 'confirmada',
        'motivo_anulacion' => null,
    ]);

    $response = $this->get('/mis-compras')->assertOk()->assertSee('Mis compras');
    $response->assertSee('FT-00001');  // venta number visible in the card
});

it('cliente ve sus compras aunque el email de su perfil de cliente no coincida con el de login', function () {
    $this->post('/logout');

    $usuarioId = DB::table('usuarios')->insertGetId([
        'nombre'        => 'Cliente Email Distinto',
        'email'         => 'login.distinto@test.com',
        'password_hash' => bcrypt('Cliente2026!'),
        'rol_id'        => 3,
        'estado'        => 'activo',
        'created_at'    => now(),
    ]);
    $this->post('/login', ['email' => 'login.distinto@test.com', 'password' => 'Cliente2026!']);

    // El email del perfil de clientes es libre y no coincide con el de login
    // — solo usuario_id los vincula. Antes del fix, esto dejaba "Mis compras"
    // vacío aunque el cliente sí tuviera compras reales.
    $ccId = DB::table('tipos_documento')->where('codigo', 'CC')->value('id');
    $clienteId = DB::table('clientes')->insertGetId([
        'nombre'            => 'Cliente Email Distinto',
        'tipo_documento_id' => $ccId,
        'documento'         => '11113',
        'email'             => 'otro.correo.notificacion@test.com',
        'estado'            => 'activo',
        'usuario_id'        => $usuarioId,
    ]);

    $adminId = DB::table('usuarios')->where('email', 'admin@cafesigev.com')->value('id');
    $resoId  = crearResolucionParaVendedor();
    DB::table('ventas')->insert([
        'cliente_id'       => $clienteId,
        'usuario_id'       => $adminId,
        'resolucion_id'    => $resoId,
        'prefijo'          => 'FT',
        'consecutivo'      => 1,
        'fecha'            => now(),
        'subtotal'         => 1,
        'total_iva'        => 0,
        'total'            => 1,
        'medio_pago'       => 'efectivo',
        'estado'           => 'confirmada',
        'motivo_anulacion' => null,
    ]);

    $response = $this->get('/mis-compras')->assertOk();
    $response->assertSee('FT-00001');
});

it('administrador también puede acceder a /mis-compras (zona:cliente lo permite)', function () {
    // admin is logged in from beforeEach (zona:personal, but zona:cliente allows Administrador)
    $this->get('/mis-compras')->assertOk()->assertSee('Mis compras');
});
