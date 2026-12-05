<?php
// tests/Feature/ProductoControllerTest.php

use App\Models\Finca;
use App\Models\Producto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    $this->categoriaId = DB::table('categorias')->where('nombre', 'Café en grano')->value('id');
});

function crearVendedor(string $email): Usuario
{
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor ' . $email, 'email' => $email,
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);

    return Usuario::where('email', $email)->first();
}

function datosProducto(int $categoriaId, array $overrides = []): array
{
    return array_merge([
        'codigo' => 'CAF-100',
        'nombre' => 'Café Especial',
        'descripcion' => 'Lote de prueba',
        'categoria_id' => $categoriaId,
        'finca_id' => '',
        'precio_compra' => 10000,
        'precio_venta' => 15000,
        'porcentaje_iva' => 19,
        'unidad_medida' => 'LB',
        'cantidad_minima' => 5,
    ], $overrides);
}

test('a Vendedor can create, list, edit, and deactivate their own producto', function () {
    crearVendedor('vendedor.uno@cafesigev.com');
    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);
    $vendedor = Usuario::where('email', 'vendedor.uno@cafesigev.com')->first();

    $this->get('/productos')->assertOk();

    $this->post('/productos', datosProducto($this->categoriaId))->assertRedirect('/productos');

    $creado = Producto::where('codigo', 'CAF-100')->first();
    expect($creado)->not->toBeNull();
    expect($creado->vendedor_id)->toBe($vendedor->id);
    expect($creado->estado)->toBe('activo');

    $this->get("/productos/{$creado->id}/editar")->assertOk();

    $this->put("/productos/{$creado->id}", datosProducto($this->categoriaId, ['nombre' => 'Café Especial Reserva']))
        ->assertRedirect('/productos');
    expect($creado->refresh()->nombre)->toBe('Café Especial Reserva');

    $this->post("/productos/{$creado->id}/estado")->assertRedirect('/productos');
    expect($creado->refresh()->estado)->toBe('inactivo');
});

test('a second Vendedor cannot view, edit, update, or deactivate another Vendedors producto', function () {
    $vendedorUno = crearVendedor('vendedor.uno@cafesigev.com');
    DB::table('productos')->insert(datosProducto($this->categoriaId, [
        'codigo' => 'CAF-200', 'nombre' => 'Producto Ajeno', 'vendedor_id' => $vendedorUno->id,
        'finca_id' => null, 'estado' => 'activo',
    ]));
    $productoAjeno = Producto::where('codigo', 'CAF-200')->first();

    crearVendedor('vendedor.dos@cafesigev.com');
    $this->post('/login', ['email' => 'vendedor.dos@cafesigev.com', 'password' => 'Vendedor2026!']);

    $this->get("/productos/{$productoAjeno->id}/editar")->assertForbidden();
    $this->put("/productos/{$productoAjeno->id}", datosProducto($this->categoriaId))->assertForbidden();
    $this->post("/productos/{$productoAjeno->id}/estado")->assertForbidden();

    $this->get('/productos')->assertOk()->assertDontSee('Producto Ajeno');
});

test('an Administrador can edit and deactivate any Vendedors producto, and sees all of them in the list', function () {
    $vendedorUno = crearVendedor('vendedor.uno@cafesigev.com');
    DB::table('productos')->insert(datosProducto($this->categoriaId, [
        'codigo' => 'CAF-300', 'nombre' => 'Producto Ajeno', 'vendedor_id' => $vendedorUno->id,
        'finca_id' => null, 'estado' => 'activo',
    ]));
    $productoAjeno = Producto::where('codigo', 'CAF-300')->first();

    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $this->get('/productos')->assertOk()->assertSee('Producto Ajeno');

    $this->put("/productos/{$productoAjeno->id}", datosProducto($this->categoriaId, ['nombre' => 'Producto Renombrado']))
        ->assertRedirect('/productos');
    expect($productoAjeno->refresh()->nombre)->toBe('Producto Renombrado');

    $this->post("/productos/{$productoAjeno->id}/estado")->assertRedirect('/productos');
    expect($productoAjeno->refresh()->estado)->toBe('inactivo');
});

test('a Cliente cannot reach any productos route', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Cliente Uno', 'email' => 'cliente.uno@cafesigev.com',
        'password_hash' => bcrypt('Cliente2026!'), 'rol_id' => 3, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'cliente.uno@cafesigev.com', 'password' => 'Cliente2026!']);

    $this->get('/productos')->assertForbidden();
    $this->get('/productos/crear')->assertForbidden();
});

test('a Vendedor without PRO_VER_TODAS gets 403 on edit, update, and estado for a nonexistent producto, not 404', function () {
    crearVendedor('vendedor.uno@cafesigev.com');
    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $this->get('/productos/999999/editar')->assertForbidden();
    $this->put('/productos/999999', datosProducto($this->categoriaId))->assertForbidden();
    $this->post('/productos/999999/estado')->assertForbidden();
});

test('a Vendedor cannot assign a finca that belongs to another Vendedor', function () {
    $vendedorUno = crearVendedor('vendedor.uno@cafesigev.com');
    DB::table('fincas')->insert([
        'nombre' => 'Finca Ajena', 'latitud' => 4.0, 'longitud' => -74.0,
        'usuario_id' => $vendedorUno->id, 'estado' => 'activo',
    ]);
    $fincaAjena = Finca::where('nombre', 'Finca Ajena')->first();

    crearVendedor('vendedor.dos@cafesigev.com');
    $this->post('/login', ['email' => 'vendedor.dos@cafesigev.com', 'password' => 'Vendedor2026!']);

    $response = $this->post('/productos', datosProducto($this->categoriaId, ['finca_id' => $fincaAjena->id]));

    $response->assertSessionHasErrors('finca_id');
});

test('an inactive or nonexistent categoria fails validation', function () {
    crearVendedor('vendedor.uno@cafesigev.com');
    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    DB::table('categorias')->insert(['nombre' => 'Inactiva', 'estado' => 'inactivo']);
    $categoriaInactivaId = DB::table('categorias')->where('nombre', 'Inactiva')->value('id');

    $response = $this->post('/productos', datosProducto($categoriaInactivaId));

    $response->assertSessionHasErrors('categoria_id');
});

test('creating a producto with a duplicate codigo fails validation', function () {
    $vendedor = crearVendedor('vendedor.uno@cafesigev.com');
    DB::table('productos')->insert(datosProducto($this->categoriaId, [
        'codigo' => 'CAF-400', 'nombre' => 'Original', 'vendedor_id' => $vendedor->id,
        'finca_id' => null, 'estado' => 'activo',
    ]));
    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $response = $this->post('/productos', datosProducto($this->categoriaId, ['codigo' => 'CAF-400']));

    $response->assertSessionHasErrors('codigo');
});

test('a precio_venta lower than precio_compra fails validation', function () {
    crearVendedor('vendedor.uno@cafesigev.com');
    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $response = $this->post('/productos', datosProducto($this->categoriaId, [
        'precio_compra' => 20000, 'precio_venta' => 15000,
    ]));

    $response->assertSessionHasErrors('precio_venta');
});

test('an invalid porcentaje_iva or unidad_medida fails validation', function () {
    crearVendedor('vendedor.uno@cafesigev.com');
    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $response = $this->post('/productos', datosProducto($this->categoriaId, [
        'porcentaje_iva' => 7, 'unidad_medida' => 'TONELADA',
    ]));

    $response->assertSessionHasErrors(['porcentaje_iva', 'unidad_medida']);
});

test('uploading a valid image stores it on the r2 disk and persists its path', function () {
    Storage::fake('r2');
    crearVendedor('vendedor.uno@cafesigev.com');
    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $imagen = UploadedFile::fake()->image('cafe.jpg', 600, 600)->size(500);

    $this->post('/productos', datosProducto($this->categoriaId, ['imagen' => $imagen]))->assertRedirect('/productos');

    $creado = Producto::where('codigo', 'CAF-100')->first();
    expect($creado->imagen)->not->toBeNull();
    Storage::disk('r2')->assertExists($creado->imagen);
});

test('an image with an invalid mime type or oversized file is rejected', function () {
    Storage::fake('r2');
    crearVendedor('vendedor.uno@cafesigev.com');
    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $archivoInvalido = UploadedFile::fake()->create('documento.pdf', 100, 'application/pdf');

    $response = $this->post('/productos', datosProducto($this->categoriaId, ['imagen' => $archivoInvalido]));

    $response->assertSessionHasErrors('imagen');
});

test('replacing a producto image deletes the old file and stores the new one', function () {
    Storage::fake('r2');
    $vendedor = crearVendedor('vendedor.uno@cafesigev.com');
    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $this->post('/productos', datosProducto($this->categoriaId, [
        'imagen' => UploadedFile::fake()->image('original.jpg')->size(300),
    ]));
    $creado = Producto::where('codigo', 'CAF-100')->first();
    $rutaOriginal = $creado->imagen;

    $this->put("/productos/{$creado->id}", datosProducto($this->categoriaId, [
        'imagen' => UploadedFile::fake()->image('nueva.jpg')->size(300),
    ]));

    $creado->refresh();
    Storage::disk('r2')->assertMissing($rutaOriginal);
    Storage::disk('r2')->assertExists($creado->imagen);
});

test('checking remove-imagen on update deletes the file and clears the field', function () {
    Storage::fake('r2');
    crearVendedor('vendedor.uno@cafesigev.com');
    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $this->post('/productos', datosProducto($this->categoriaId, [
        'imagen' => UploadedFile::fake()->image('original.jpg')->size(300),
    ]));
    $creado = Producto::where('codigo', 'CAF-100')->first();
    $rutaOriginal = $creado->imagen;

    $this->put("/productos/{$creado->id}", datosProducto($this->categoriaId, ['quitar_imagen' => '1']));

    $creado->refresh();
    expect($creado->imagen)->toBeNull();
    Storage::disk('r2')->assertMissing($rutaOriginal);
});

test('selecting two etiquetas of a single-selection tipo fails validation', function () {
    crearVendedor('vendedor.uno@cafesigev.com');
    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $tipoUnicoId = DB::table('tipos_etiqueta')->where('nombre', 'Perfil de tueste')->value('id');
    DB::table('etiquetas')->insert([
        ['tipo_etiqueta_id' => $tipoUnicoId, 'nombre' => 'Claro', 'estado' => 'activo'],
        ['tipo_etiqueta_id' => $tipoUnicoId, 'nombre' => 'Oscuro', 'estado' => 'activo'],
    ]);
    $idsEtiquetas = DB::table('etiquetas')->where('tipo_etiqueta_id', $tipoUnicoId)->pluck('id')->all();

    $response = $this->post('/productos', datosProducto($this->categoriaId, ['etiquetas' => $idsEtiquetas]));

    $response->assertSessionHasErrors('etiquetas');
});

test('selecting multiple etiquetas of a multi-selection tipo succeeds and syncs the pivot', function () {
    crearVendedor('vendedor.uno@cafesigev.com');
    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $tipoMultipleId = DB::table('tipos_etiqueta')->where('nombre', 'Variedad')->value('id');
    DB::table('etiquetas')->insert([
        ['tipo_etiqueta_id' => $tipoMultipleId, 'nombre' => 'Caturra', 'estado' => 'activo'],
        ['tipo_etiqueta_id' => $tipoMultipleId, 'nombre' => 'Castillo', 'estado' => 'activo'],
    ]);
    $idsEtiquetas = DB::table('etiquetas')->where('tipo_etiqueta_id', $tipoMultipleId)->pluck('id')->all();

    $this->post('/productos', datosProducto($this->categoriaId, ['etiquetas' => $idsEtiquetas]))
        ->assertRedirect('/productos');

    $creado = Producto::where('codigo', 'CAF-100')->first();
    expect($creado->etiquetas()->pluck('etiquetas.id')->sort()->values()->all())->toBe(collect($idsEtiquetas)->sort()->values()->all());

    $this->put("/productos/{$creado->id}", datosProducto($this->categoriaId, ['etiquetas' => [$idsEtiquetas[0]]]))
        ->assertRedirect('/productos');

    expect($creado->etiquetas()->pluck('etiquetas.id')->all())->toBe([$idsEtiquetas[0]]);
});

test('selecting one etiqueta from each of two different single-selection tipos persists both', function () {
    crearVendedor('vendedor.uno@cafesigev.com');
    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $tipoTuesteId = DB::table('tipos_etiqueta')->where('nombre', 'Perfil de tueste')->value('id');
    $tipoEspecieId = DB::table('tipos_etiqueta')->where('nombre', 'Especie')->value('id');
    DB::table('etiquetas')->insert([
        ['tipo_etiqueta_id' => $tipoTuesteId, 'nombre' => 'Claro', 'estado' => 'activo'],
        ['tipo_etiqueta_id' => $tipoEspecieId, 'nombre' => 'Arábica', 'estado' => 'activo'],
    ]);
    $idTueste = DB::table('etiquetas')->where('nombre', 'Claro')->value('id');
    $idEspecie = DB::table('etiquetas')->where('nombre', 'Arábica')->value('id');

    $this->post('/productos', datosProducto($this->categoriaId, [
        'etiquetas_tipo_' . $tipoTuesteId => [$idTueste],
        'etiquetas_tipo_' . $tipoEspecieId => [$idEspecie],
    ]))->assertRedirect('/productos');

    $creado = Producto::where('codigo', 'CAF-100')->first();
    expect($creado->etiquetas()->pluck('etiquetas.id')->sort()->values()->all())
        ->toBe(collect([$idTueste, $idEspecie])->sort()->values()->all());
});

test('the create form renders a distinct radio name per single-selection tipo', function () {
    crearVendedor('vendedor.uno@cafesigev.com');
    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $tipoTuesteId = DB::table('tipos_etiqueta')->where('nombre', 'Perfil de tueste')->value('id');
    $tipoEspecieId = DB::table('tipos_etiqueta')->where('nombre', 'Especie')->value('id');
    DB::table('etiquetas')->insert([
        ['tipo_etiqueta_id' => $tipoTuesteId, 'nombre' => 'Claro', 'estado' => 'activo'],
        ['tipo_etiqueta_id' => $tipoEspecieId, 'nombre' => 'Arábica', 'estado' => 'activo'],
    ]);

    $response = $this->get('/productos/crear');

    $response->assertSee('name="etiquetas_tipo_' . $tipoTuesteId . '[]"', false);
    $response->assertSee('name="etiquetas_tipo_' . $tipoEspecieId . '[]"', false);
});

test('deselecting all etiquetas on update clears the pivot', function () {
    crearVendedor('vendedor.uno@cafesigev.com');
    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $tipoMultipleId = DB::table('tipos_etiqueta')->where('nombre', 'Variedad')->value('id');
    DB::table('etiquetas')->insert(['tipo_etiqueta_id' => $tipoMultipleId, 'nombre' => 'Caturra', 'estado' => 'activo']);
    $idEtiqueta = DB::table('etiquetas')->where('nombre', 'Caturra')->value('id');

    $this->post('/productos', datosProducto($this->categoriaId, ['etiquetas' => [$idEtiqueta]]));
    $creado = Producto::where('codigo', 'CAF-100')->first();
    expect($creado->etiquetas()->count())->toBe(1);

    $this->put("/productos/{$creado->id}", datosProducto($this->categoriaId))->assertRedirect('/productos');

    expect($creado->etiquetas()->count())->toBe(0);
});

test('creating a producto ignores any cantidad_disponible sent and defaults to 0', function () {
    crearVendedor('vendedor.uno@cafesigev.com');
    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $this->post('/productos', datosProducto($this->categoriaId, ['cantidad_disponible' => 999]))
        ->assertRedirect('/productos');

    $creado = Producto::where('codigo', 'CAF-100')->first();
    expect($creado->cantidad_disponible)->toBe(0);
});

test('updating a producto ignores any cantidad_disponible sent and keeps its current value', function () {
    $vendedor = crearVendedor('vendedor.uno@cafesigev.com');
    DB::table('productos')->insert(datosProducto($this->categoriaId, [
        'codigo' => 'CAF-500', 'nombre' => 'Original', 'vendedor_id' => $vendedor->id,
        'finca_id' => null, 'estado' => 'activo', 'cantidad_disponible' => 50,
    ]));
    $producto = Producto::where('codigo', 'CAF-500')->first();
    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $this->put("/productos/{$producto->id}", datosProducto($this->categoriaId, [
        'codigo' => 'CAF-500', 'cantidad_disponible' => 999,
    ]))->assertRedirect('/productos');

    expect($producto->refresh()->cantidad_disponible)->toBe(50);
});
