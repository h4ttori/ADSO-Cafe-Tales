<?php
// tests/Feature/OpinionControllerTest.php
use App\Models\Producto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function crearProductoParaOpinion(array $overrides = []): Producto
{
    $adminId     = DB::table('usuarios')->where('email', 'admin@cafesigev.com')->value('id');
    $categoriaId = DB::table('categorias')->first()->id;

    return Producto::create(array_merge([
        'codigo'              => 'OPI-' . uniqid(),
        'nombre'              => 'Café Opinión',
        'descripcion'         => 'desc',
        'categoria_id'        => $categoriaId,
        'finca_id'            => null,
        'vendedor_id'         => $adminId,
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

function loginComoClienteOpinion(string $email = 'cliente.opinion@test.com'): int
{
    $id = DB::table('usuarios')->insertGetId([
        'nombre' => 'Cliente Opinión', 'email' => $email,
        'password_hash' => bcrypt('Cliente2026!'), 'rol_id' => 3,
        'estado' => 'activo', 'created_at' => now(),
    ]);
    test()->post('/login', ['email' => $email, 'password' => 'Cliente2026!']);
    return $id;
}

beforeEach(fn () => $this->seed());

it('cliente sin opinión previa ve el formulario vacío', function () {
    loginComoClienteOpinion();
    $producto = crearProductoParaOpinion();

    $this->get(route('opiniones.formulario', $producto))
        ->assertOk()
        ->assertDontSee('value="5"', false);
});

it('cliente con opinión previa ve el formulario pre-llenado', function () {
    $clienteId = loginComoClienteOpinion();
    $producto  = crearProductoParaOpinion();

    DB::table('opiniones')->insert([
        'producto_id' => $producto->id, 'usuario_id' => $clienteId,
        'calificacion' => 5, 'comentario' => 'Excelente café de origen.',
        'fecha' => now(), 'estado' => 'activo',
    ]);

    $this->get(route('opiniones.formulario', $producto))
        ->assertOk()
        ->assertSee('Excelente café de origen.');
});

it('guardar crea la opinión con el autor de la sesión, ignorando usuario_id del request', function () {
    $clienteId = loginComoClienteOpinion();
    $otroId    = DB::table('usuarios')->insertGetId([
        'nombre' => 'Otro Usuario', 'email' => 'otro.opinion@test.com',
        'password_hash' => bcrypt('Cliente2026!'), 'rol_id' => 3,
        'estado' => 'activo', 'created_at' => now(),
    ]);
    $producto = crearProductoParaOpinion();

    $this->post(route('opiniones.guardar', $producto), [
        'usuario_id'   => $otroId, // intento de suplantación — debe ignorarse
        'calificacion' => 5,
        'comentario'   => 'Muy buen café, lo recomiendo totalmente.',
    ])->assertRedirect(route('catalogo.show', $producto));

    expect(DB::table('opiniones')->where('producto_id', $producto->id)->count())->toBe(1);
    expect(DB::table('opiniones')->where('producto_id', $producto->id)->value('usuario_id'))->toBe($clienteId);
});

it('un segundo guardar sobre el mismo producto actualiza en vez de duplicar', function () {
    $clienteId = loginComoClienteOpinion();
    $producto  = crearProductoParaOpinion();

    $this->post(route('opiniones.guardar', $producto), [
        'calificacion' => 3, 'comentario' => 'Comentario inicial de prueba.',
    ]);
    $this->post(route('opiniones.guardar', $producto), [
        'calificacion' => 5, 'comentario' => 'Comentario actualizado de prueba.',
    ]);

    expect(DB::table('opiniones')->where('producto_id', $producto->id)->where('usuario_id', $clienteId)->count())->toBe(1);
    expect(DB::table('opiniones')->where('producto_id', $producto->id)->value('calificacion'))->toBe(5);
});

it('calificacion fuera de 1-5 da 422', function () {
    loginComoClienteOpinion();
    $producto = crearProductoParaOpinion();

    $this->post(route('opiniones.guardar', $producto), [
        'calificacion' => 6, 'comentario' => 'Comentario válido en longitud.',
    ])->assertSessionHasErrors('calificacion');
});

it('comentario de menos de 10 caracteres da 422', function () {
    loginComoClienteOpinion();
    $producto = crearProductoParaOpinion();

    $this->post(route('opiniones.guardar', $producto), [
        'calificacion' => 4, 'comentario' => 'corto',
    ])->assertSessionHasErrors('comentario');
});

it('vendedor sin OPI_PUBLICAR recibe 403 al intentar opinar', function () {
    $vendedorId = DB::table('usuarios')->insertGetId([
        'nombre' => 'Vendedor Opinion', 'email' => 'vendedor.opinion@test.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2,
        'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'vendedor.opinion@test.com', 'password' => 'Vendedor2026!']);
    $producto = crearProductoParaOpinion();

    $this->get(route('opiniones.formulario', $producto))->assertForbidden();
});

it('vendedor sin OPI_PUBLICAR recibe 403 (no 404) sobre un producto inexistente, en formulario y guardar', function () {
    DB::table('usuarios')->insertGetId([
        'nombre' => 'Vendedor Opinion Inexistente', 'email' => 'vendedor.opinion.inexistente@test.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2,
        'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'vendedor.opinion.inexistente@test.com', 'password' => 'Vendedor2026!']);

    $this->get(route('opiniones.formulario', 999999))->assertForbidden();
    $this->post(route('opiniones.guardar', 999999), [
        'calificacion' => 4, 'comentario' => 'Comentario válido en longitud.',
    ])->assertForbidden();
});

it('POST guardar sobre un producto inactivo da 404', function () {
    loginComoClienteOpinion();
    $producto = crearProductoParaOpinion(['estado' => 'inactivo']);

    $this->post(route('opiniones.guardar', $producto), [
        'calificacion' => 4, 'comentario' => 'Comentario válido en longitud.',
    ])->assertNotFound();
});

it('mis opiniones lista solo las del cliente autenticado', function () {
    $clienteId = loginComoClienteOpinion();
    $otroId    = DB::table('usuarios')->insertGetId([
        'nombre' => 'Otro Cliente', 'email' => 'otro.mias@test.com',
        'password_hash' => bcrypt('Cliente2026!'), 'rol_id' => 3,
        'estado' => 'activo', 'created_at' => now(),
    ]);
    $productoA = crearProductoParaOpinion(['nombre' => 'Café Mío']);
    $productoB = crearProductoParaOpinion(['nombre' => 'Café Ajeno', 'codigo' => 'OPI-AJENO']);

    DB::table('opiniones')->insert([
        'producto_id' => $productoA->id, 'usuario_id' => $clienteId,
        'calificacion' => 4, 'comentario' => 'Mi propia opinión de prueba.',
        'fecha' => now(), 'estado' => 'activo',
    ]);
    DB::table('opiniones')->insert([
        'producto_id' => $productoB->id, 'usuario_id' => $otroId,
        'calificacion' => 2, 'comentario' => 'Opinión de otro cliente.',
        'fecha' => now(), 'estado' => 'activo',
    ]);

    $response = $this->get(route('opiniones.mias'))->assertOk();
    $response->assertSee('Café Mío');
    $response->assertDontSee('Café Ajeno');
});

it('el autor puede desactivar su propia opinión', function () {
    $clienteId = loginComoClienteOpinion();
    $producto  = crearProductoParaOpinion();

    $opinionId = DB::table('opiniones')->insertGetId([
        'producto_id' => $producto->id, 'usuario_id' => $clienteId,
        'calificacion' => 4, 'comentario' => 'Opinión a desactivar.',
        'fecha' => now(), 'estado' => 'activo',
    ]);

    $this->post(route('opiniones.desactivar', $opinionId))->assertRedirect();

    expect(DB::table('opiniones')->find($opinionId)->estado)->toBe('inactivo');
});

it('otro cliente sin OPI_MODERAR no puede desactivar una opinión ajena', function () {
    $autorId = DB::table('usuarios')->insertGetId([
        'nombre' => 'Autor Original', 'email' => 'autor.original@test.com',
        'password_hash' => bcrypt('Cliente2026!'), 'rol_id' => 3,
        'estado' => 'activo', 'created_at' => now(),
    ]);
    $producto = crearProductoParaOpinion();

    $opinionId = DB::table('opiniones')->insertGetId([
        'producto_id' => $producto->id, 'usuario_id' => $autorId,
        'calificacion' => 4, 'comentario' => 'Opinión ajena de prueba.',
        'fecha' => now(), 'estado' => 'activo',
    ]);

    loginComoClienteOpinion('intruso@test.com');

    $this->post(route('opiniones.desactivar', $opinionId))->assertForbidden();
    expect(DB::table('opiniones')->find($opinionId)->estado)->toBe('activo');
});

it('cliente sin OPI_MODERAR recibe 403 (no 404) al desactivar una opinión inexistente', function () {
    loginComoClienteOpinion('intruso.inexistente@test.com');

    $this->post(route('opiniones.desactivar', 999999))->assertForbidden();
});

it('admin con OPI_MODERAR puede desactivar cualquier opinión', function () {
    $autorId = DB::table('usuarios')->insertGetId([
        'nombre' => 'Autor Original', 'email' => 'autor.moderada@test.com',
        'password_hash' => bcrypt('Cliente2026!'), 'rol_id' => 3,
        'estado' => 'activo', 'created_at' => now(),
    ]);
    $producto = crearProductoParaOpinion();

    $opinionId = DB::table('opiniones')->insertGetId([
        'producto_id' => $producto->id, 'usuario_id' => $autorId,
        'calificacion' => 4, 'comentario' => 'Opinión que modera el admin.',
        'fecha' => now(), 'estado' => 'activo',
    ]);

    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $this->post(route('opiniones.desactivar', $opinionId))->assertRedirect();
    expect(DB::table('opiniones')->find($opinionId)->estado)->toBe('inactivo');
});

it('desactivar una opinión ya inactiva es idempotente', function () {
    $clienteId = loginComoClienteOpinion();
    $producto  = crearProductoParaOpinion();

    $opinionId = DB::table('opiniones')->insertGetId([
        'producto_id' => $producto->id, 'usuario_id' => $clienteId,
        'calificacion' => 4, 'comentario' => 'Opinión ya desactivada.',
        'fecha' => now(), 'estado' => 'inactivo',
    ]);

    $this->post(route('opiniones.desactivar', $opinionId))->assertRedirect();

    expect(DB::table('opiniones')->find($opinionId)->estado)->toBe('inactivo');
});

it('mis opiniones no muestra el botón Desactivar para una opinión ya inactiva', function () {
    $clienteId = loginComoClienteOpinion();
    $producto  = crearProductoParaOpinion();

    DB::table('opiniones')->insert([
        'producto_id' => $producto->id, 'usuario_id' => $clienteId,
        'calificacion' => 2, 'comentario' => 'Opinión inactiva en mis opiniones.',
        'fecha' => now(), 'estado' => 'inactivo',
    ]);

    $this->get(route('opiniones.mias'))
        ->assertOk()
        ->assertDontSee('Desactivar');
});

it('cliente sin OPI_MODERAR recibe 403 (no 404) al reactivar una opinión inexistente', function () {
    loginComoClienteOpinion('intento.reactivar.inexistente@test.com');

    $this->post(route('opiniones.reactivar', 999999))->assertForbidden();
});

it('moderacion requiere OPI_MODERAR', function () {
    loginComoClienteOpinion();

    $this->get(route('opiniones.moderacion'))->assertForbidden();
});

it('admin ve en moderación tanto opiniones activas como inactivas', function () {
    $autorId = DB::table('usuarios')->insertGetId([
        'nombre' => 'Autor Moderacion', 'email' => 'autor.listado@test.com',
        'password_hash' => bcrypt('Cliente2026!'), 'rol_id' => 3,
        'estado' => 'activo', 'created_at' => now(),
    ]);
    $producto = crearProductoParaOpinion();

    DB::table('opiniones')->insert([
        'producto_id' => $producto->id, 'usuario_id' => $autorId,
        'calificacion' => 5, 'comentario' => 'Opinión activa en moderación.',
        'fecha' => now(), 'estado' => 'activo',
    ]);
    $productoB = crearProductoParaOpinion(['nombre' => 'Café Inactivo Mod', 'codigo' => 'OPI-MOD-INACT']);
    DB::table('opiniones')->insert([
        'producto_id' => $productoB->id, 'usuario_id' => $autorId,
        'calificacion' => 1, 'comentario' => 'Opinión inactiva en moderación.',
        'fecha' => now(), 'estado' => 'inactivo',
    ]);

    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $response = $this->get(route('opiniones.moderacion'))->assertOk();
    $response->assertSee('Opinión activa en moderación.');
    $response->assertSee('Opinión inactiva en moderación.');
});

it('admin con OPI_MODERAR puede reactivar una opinión desactivada', function () {
    $autorId = DB::table('usuarios')->insertGetId([
        'nombre' => 'Autor Reactivar', 'email' => 'autor.reactivar@test.com',
        'password_hash' => bcrypt('Cliente2026!'), 'rol_id' => 3,
        'estado' => 'activo', 'created_at' => now(),
    ]);
    $producto = crearProductoParaOpinion();

    $opinionId = DB::table('opiniones')->insertGetId([
        'producto_id' => $producto->id, 'usuario_id' => $autorId,
        'calificacion' => 3, 'comentario' => 'Opinión desactivada por error.',
        'fecha' => now(), 'estado' => 'inactivo',
    ]);

    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $this->post(route('opiniones.reactivar', $opinionId))->assertRedirect();
    expect(DB::table('opiniones')->find($opinionId)->estado)->toBe('activo');
});

it('cliente sin OPI_MODERAR no puede reactivar opiniones', function () {
    $autorId = DB::table('usuarios')->insertGetId([
        'nombre' => 'Autor Reactivar Dos', 'email' => 'autor.reactivar2@test.com',
        'password_hash' => bcrypt('Cliente2026!'), 'rol_id' => 3,
        'estado' => 'activo', 'created_at' => now(),
    ]);
    $producto = crearProductoParaOpinion();

    $opinionId = DB::table('opiniones')->insertGetId([
        'producto_id' => $producto->id, 'usuario_id' => $autorId,
        'calificacion' => 3, 'comentario' => 'Opinión que nadie puede reactivar.',
        'fecha' => now(), 'estado' => 'inactivo',
    ]);

    loginComoClienteOpinion('intento.reactivar@test.com');

    $this->post(route('opiniones.reactivar', $opinionId))->assertForbidden();
    expect(DB::table('opiniones')->find($opinionId)->estado)->toBe('inactivo');
});
