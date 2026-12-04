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
