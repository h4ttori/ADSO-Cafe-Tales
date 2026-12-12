<?php
// tests/Feature/CatalogoControllerTest.php
use App\Models\Producto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);
});

function crearProductoParaCatalogo(array $overrides = []): Producto
{
    $vendedorId  = DB::table('usuarios')->where('email', 'admin@cafesigev.com')->value('id');
    $categoriaId = DB::table('categorias')->first()->id;

    return Producto::create(array_merge([
        'codigo'              => 'CAT-' . uniqid(),
        'nombre'              => 'Café Catálogo',
        'descripcion'         => 'Un café de prueba',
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
    ], $overrides));
}

it('el catálogo lista solo productos activos', function () {
    $activo = crearProductoParaCatalogo(['nombre' => 'Café Activo']);
    crearProductoParaCatalogo(['nombre' => 'Café Inactivo', 'codigo' => 'CAT-INACTIVO', 'estado' => 'inactivo']);

    $response = $this->get('/catalogo')->assertOk();
    $response->assertSee('Café Activo');
    $response->assertDontSee('Café Inactivo');
});

it('la ficha muestra "Sin calificaciones aún" cuando no hay opiniones', function () {
    $producto = crearProductoParaCatalogo();

    $this->get("/catalogo/{$producto->id}")
        ->assertOk()
        ->assertSee('Sin calificaciones aún');
});

it('la ficha muestra el promedio correcto y excluye opiniones inactivas', function () {
    $producto = crearProductoParaCatalogo();
    $adminId  = DB::table('usuarios')->where('email', 'admin@cafesigev.com')->value('id');

    $clienteId = DB::table('usuarios')->insertGetId([
        'nombre' => 'Cliente Catálogo', 'email' => 'cliente.catalogo@test.com',
        'password_hash' => bcrypt('Cliente2026!'), 'rol_id' => 3,
        'estado' => 'activo', 'created_at' => now(),
    ]);

    DB::table('opiniones')->insert([
        'producto_id' => $producto->id, 'usuario_id' => $adminId,
        'calificacion' => 4, 'comentario' => 'Buen café, recomendado.',
        'fecha' => now(), 'estado' => 'activo',
    ]);
    DB::table('opiniones')->insert([
        'producto_id' => $producto->id, 'usuario_id' => $clienteId,
        'calificacion' => 2, 'comentario' => 'Opinión desactivada, no debe contar.',
        'fecha' => now(), 'estado' => 'inactivo',
    ]);

    $response = $this->get("/catalogo/{$producto->id}")->assertOk();
    $response->assertSee('Buen café, recomendado.');
    $response->assertDontSee('Opinión desactivada, no debe contar.');
    $response->assertSee('4.0'); // promedio: solo cuenta la activa (4), no el promedio con la inactiva (3.0)
});

it('GET /catalogo/{producto}/opinar sobre un producto inactivo da 404', function () {
    // El admin del beforeEach NO tiene OPI_PUBLICAR (solo el rol Cliente lo
    // tiene) — si se dejara la sesión de admin, el guard de permiso
    // respondería 403 antes de llegar al chequeo de producto inactivo. Se
    // loguea un Cliente explícitamente para probar el 404 que nos interesa.
    $this->post('/logout');
    DB::table('usuarios')->insert([
        'nombre' => 'Cliente Opinar 404', 'email' => 'cliente.opinar404@test.com',
        'password_hash' => bcrypt('Cliente2026!'), 'rol_id' => 3,
        'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'cliente.opinar404@test.com', 'password' => 'Cliente2026!']);

    $producto = crearProductoParaCatalogo(['estado' => 'inactivo']);

    $this->get("/catalogo/{$producto->id}/opinar")->assertNotFound();
});

it('la ficha muestra "Barista verificado" solo para autores con la insignia', function () {
    $producto = crearProductoParaCatalogo();

    $baristaId = DB::table('usuarios')->insertGetId([
        'nombre' => 'Barista Verificado', 'email' => 'barista@test.com',
        'password_hash' => bcrypt('Cliente2026!'), 'rol_id' => 3,
        'estado' => 'activo', 'insignia_barista' => true, 'created_at' => now(),
    ]);
    $clienteId = DB::table('usuarios')->insertGetId([
        'nombre' => 'Cliente Sin Insignia', 'email' => 'sininsignia@test.com',
        'password_hash' => bcrypt('Cliente2026!'), 'rol_id' => 3,
        'estado' => 'activo', 'insignia_barista' => false, 'created_at' => now(),
    ]);

    DB::table('opiniones')->insert([
        'producto_id' => $producto->id, 'usuario_id' => $baristaId,
        'calificacion' => 5, 'comentario' => 'Opinión del barista verificado.',
        'fecha' => now(), 'estado' => 'activo',
    ]);
    DB::table('opiniones')->insert([
        'producto_id' => $producto->id, 'usuario_id' => $clienteId,
        'calificacion' => 3, 'comentario' => 'Opinión de cliente sin insignia.',
        'fecha' => now(), 'estado' => 'activo',
    ]);

    $response = $this->get("/catalogo/{$producto->id}")->assertOk();
    $html = $response->getContent();

    // "Barista verificado" debe aparecer exactamente una vez (junto al autor que sí tiene la insignia)
    expect(substr_count($html, 'Barista verificado'))->toBe(1);
});

it('la ficha muestra la imagen del producto desde el disco r2 cuando existe', function () {
    $producto = crearProductoParaCatalogo(['imagen' => 'productos/ficha-test.jpg']);
    $urlEsperada = \Illuminate\Support\Facades\Storage::disk('r2')->url('productos/ficha-test.jpg');

    $response = $this->get("/catalogo/{$producto->id}")->assertOk();
    $response->assertSee($urlEsperada, false);
});

it('la ficha muestra la foto común de R2 cuando el producto no tiene imagen', function () {
    $producto = crearProductoParaCatalogo(['imagen' => null]);

    $response = $this->get("/catalogo/{$producto->id}")->assertOk();
    $response->assertSee('comunes/catalogo/sin-foto.jpg', false);
});

it('la ficha muestra la unidad de medida junto al precio', function () {
    $producto = crearProductoParaCatalogo(['unidad_medida' => 'BOLSA']);

    $this->get("/catalogo/{$producto->id}")->assertOk()->assertSee('/ BOLSA', false);
});

it('la ficha muestra las etiquetas del producto como tags', function () {
    $producto = crearProductoParaCatalogo();
    $tipoId = DB::table('tipos_etiqueta')->where('nombre', 'Perfil de tueste')->value('id');
    $etiquetaId = DB::table('etiquetas')->insertGetId([
        'tipo_etiqueta_id' => $tipoId, 'nombre' => 'Tueste medio', 'estado' => 'activo',
    ]);
    DB::table('producto_etiquetas')->insert(['producto_id' => $producto->id, 'etiqueta_id' => $etiquetaId]);

    $this->get("/catalogo/{$producto->id}")->assertOk()->assertSee('Tueste medio');
});

it('la ficha no muestra la fila de tags cuando el producto no tiene etiquetas', function () {
    $producto = crearProductoParaCatalogo();

    $response = $this->get("/catalogo/{$producto->id}")->assertOk();
    $response->assertDontSee('catalogo-tag-row', false);
});

it('el listado del catálogo carga las etiquetas de varios productos en una sola consulta (sin N+1)', function () {
    // Dos productos a propósito: con un solo producto, una consulta por
    // producto y una consulta eager-load dan el mismo conteo (1) — el test
    // no distinguiría N+1 de un eager load real. Con dos, lazy-load
    // produciría 2 consultas a producto_etiquetas y eager-load solo 1.
    // El seeder base ya crea un tipo_etiqueta 'Proceso' (nombre es UNIQUE):
    // se reutiliza en vez de insertarlo de nuevo.
    $tipoId = DB::table('tipos_etiqueta')->where('nombre', 'Proceso')->value('id');
    $etiquetaId = DB::table('etiquetas')->insertGetId([
        'tipo_etiqueta_id' => $tipoId, 'nombre' => 'Lavado', 'estado' => 'activo',
    ]);

    $producto1 = crearProductoParaCatalogo(['codigo' => 'CAT-N1']);
    $producto2 = crearProductoParaCatalogo(['codigo' => 'CAT-N2', 'nombre' => 'Café Catálogo 2']);
    DB::table('producto_etiquetas')->insert([
        ['producto_id' => $producto1->id, 'etiqueta_id' => $etiquetaId],
        ['producto_id' => $producto2->id, 'etiqueta_id' => $etiquetaId],
    ]);

    // Primer uso en este proyecto de DB::enableQueryLog()/getQueryLog() para
    // probar ausencia de N+1 — si se vuelve a necesitar en otra parte, este
    // es el patrón a seguir (no hay un assertQueryCount() propio del
    // proyecto todavía).
    DB::enableQueryLog();
    $this->get('/catalogo')->assertOk();
    $consultas = DB::getQueryLog();
    DB::disableQueryLog();

    $consultasEtiquetas = collect($consultas)->filter(fn ($q) => str_contains($q['query'], 'producto_etiquetas'));
    expect($consultasEtiquetas)->toHaveCount(1);
});

it('la ficha carga las etiquetas del producto', function () {
    $producto = crearProductoParaCatalogo();
    // El seeder base ya crea un tipo_etiqueta 'Perfil de tueste' (nombre es
    // UNIQUE): se reutiliza en vez de insertarlo de nuevo.
    $tipoId = DB::table('tipos_etiqueta')->where('nombre', 'Perfil de tueste')->value('id');
    $etiquetaId = DB::table('etiquetas')->insertGetId([
        'tipo_etiqueta_id' => $tipoId, 'nombre' => 'Tueste medio', 'estado' => 'activo',
    ]);
    DB::table('producto_etiquetas')->insert(['producto_id' => $producto->id, 'etiqueta_id' => $etiquetaId]);

    $response = $this->get("/catalogo/{$producto->id}");
    $response->assertOk();
    expect($response->viewData('producto')->etiquetas->pluck('nombre')->all())->toBe(['Tueste medio']);
});

it('el listado muestra la imagen del producto desde el disco r2 cuando existe', function () {
    $producto = crearProductoParaCatalogo(['imagen' => 'productos/catalogo-test.jpg']);
    $urlEsperada = \Illuminate\Support\Facades\Storage::disk('r2')->url('productos/catalogo-test.jpg');

    $response = $this->get('/catalogo')->assertOk();
    $response->assertSee($urlEsperada, false);
});

it('el listado muestra la foto común de R2 cuando el producto no tiene imagen', function () {
    crearProductoParaCatalogo(['imagen' => null]);

    $response = $this->get('/catalogo')->assertOk();
    $response->assertSee('comunes/catalogo/sin-foto.jpg', false);
});

it('el listado muestra la unidad de medida junto al precio', function () {
    crearProductoParaCatalogo(['unidad_medida' => 'BOLSA']);

    $this->get('/catalogo')->assertOk()->assertSee('/ BOLSA', false);
});

it('el listado muestra las etiquetas del producto como tags', function () {
    $producto = crearProductoParaCatalogo();
    $tipoId = DB::table('tipos_etiqueta')->where('nombre', 'Proceso')->value('id');
    $etiquetaId = DB::table('etiquetas')->insertGetId([
        'tipo_etiqueta_id' => $tipoId, 'nombre' => 'Lavado', 'estado' => 'activo',
    ]);
    DB::table('producto_etiquetas')->insert(['producto_id' => $producto->id, 'etiqueta_id' => $etiquetaId]);

    $this->get('/catalogo')->assertOk()->assertSee('Lavado');
});

it('el listado no muestra la fila de tags cuando el producto no tiene etiquetas', function () {
    crearProductoParaCatalogo();

    $response = $this->get('/catalogo')->assertOk();
    $response->assertDontSee('catalogo-tag-row', false);
});

it('un guest sin sesión puede ver el listado del catálogo', function () {
    $this->post('/logout');
    crearProductoParaCatalogo(['nombre' => 'Café Público']);

    $this->get('/catalogo')->assertOk()->assertSee('Café Público');
});

it('un guest sin sesión puede ver la ficha de un producto', function () {
    $this->post('/logout');
    $producto = crearProductoParaCatalogo();

    $this->get("/catalogo/{$producto->id}")->assertOk();
});

it('un guest sin sesión es redirigido a login al intentar opinar', function () {
    $this->post('/logout');
    $producto = crearProductoParaCatalogo();

    $this->get("/catalogo/{$producto->id}/opinar")->assertRedirect('/login');
});

it('el catálogo muestra la cabecera con la foto común de R2', function () {
    $this->get('/catalogo')
        ->assertOk()
        ->assertSee('Nuestros cafés')
        ->assertSee('comunes/catalogo/cabecera-saco.jpg', false);
});

it('la ficha enlaza a la finca de origen en Productores', function () {
    $fincaId = DB::table('fincas')->insertGetId([
        'nombre' => 'Finca Origen', 'latitud' => 2.5, 'longitud' => -75.5,
        'usuario_id' => DB::table('usuarios')->where('email', 'admin@cafesigev.com')->value('id'),
        'estado' => 'activo',
    ]);
    $producto = crearProductoParaCatalogo(['finca_id' => $fincaId]);

    $this->get("/catalogo/{$producto->id}")
        ->assertOk()
        ->assertSee('Finca Origen')
        ->assertSee(route('catalogo.index', ['finca' => $fincaId]), false)
        ->assertSee(route('productores.index'), false);
});
