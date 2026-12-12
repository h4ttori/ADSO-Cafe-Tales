<?php
// tests/Feature/ProductorControllerTest.php
use App\Models\Producto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed());

function crearFincaProductor(string $nombre, array $overrides = []): int
{
    return DB::table('fincas')->insertGetId(array_merge([
        'nombre' => $nombre,
        'latitud' => 4.8133,
        'longitud' => -75.6961,
        'usuario_id' => DB::table('usuarios')->where('email', 'admin@cafesigev.com')->value('id'),
        'estado' => 'activo',
    ], $overrides));
}

function crearProductoProductor(?int $fincaId, string $nombre, string $estado = 'activo'): Producto
{
    return Producto::create([
        'codigo' => 'PRD-' . uniqid(),
        'nombre' => $nombre,
        'categoria_id' => DB::table('categorias')->first()->id,
        'finca_id' => $fincaId,
        'vendedor_id' => DB::table('usuarios')->where('email', 'admin@cafesigev.com')->value('id'),
        'precio_compra' => 20000,
        'precio_venta' => 48000,
        'porcentaje_iva' => 19,
        'unidad_medida' => 'kg',
        'cantidad_disponible' => 10,
        'cantidad_minima' => 1,
        'estado' => $estado,
    ]);
}

it('un invitado ve las fincas activas que tienen cafés activos', function () {
    $conCafes = crearFincaProductor('Finca La Esperanza');
    crearProductoProductor($conCafes, 'Café Esperanza Honey');
    crearProductoProductor($conCafes, 'Café Esperanza Lavado');

    $soloInactivos = crearFincaProductor('Finca Sin Cafés Activos');
    crearProductoProductor($soloInactivos, 'Café Retirado', 'inactivo');

    $inactiva = crearFincaProductor('Finca Cerrada', ['estado' => 'inactivo']);
    crearProductoProductor($inactiva, 'Café de Finca Cerrada');

    $response = $this->get(route('productores.index'))->assertOk();

    $response->assertSee('Finca La Esperanza');
    $response->assertSee('2 cafés');
    $response->assertSee(route('catalogo.index', ['finca' => $conCafes]), false);
    $response->assertSee('google.com/maps', false);
    $response->assertDontSee('Finca Sin Cafés Activos');
    $response->assertDontSee('Finca Cerrada');
});

it('muestra un mensaje cuando no hay productores', function () {
    $this->get(route('productores.index'))
        ->assertOk()
        ->assertSee('Pronto conocerás a nuestros productores');
});

it('el catálogo se puede filtrar por finca', function () {
    $finca = crearFincaProductor('Finca El Mirador');
    crearProductoProductor($finca, 'Café del Mirador');
    crearProductoProductor(null, 'Café Sin Finca');

    $this->get(route('catalogo.index', ['finca' => $finca]))
        ->assertOk()
        ->assertSee('Cafés de Finca El Mirador')
        ->assertSee('Café del Mirador')
        ->assertDontSee('Café Sin Finca');
});

it('filtrar el catálogo por una finca inactiva responde 404', function () {
    $finca = crearFincaProductor('Finca Cerrada', ['estado' => 'inactivo']);

    $this->get(route('catalogo.index', ['finca' => $finca]))->assertNotFound();
});
