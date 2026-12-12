<?php
// tests/Feature/ContactoControllerTest.php
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed());

function datosContacto(array $overrides = []): array
{
    return array_merge([
        'nombre' => 'Ana Caficultora',
        'email' => 'ana@ejemplo.com',
        'telefono' => '3001234567',
        'tipo' => 'vender_cafe',
        'mensaje' => 'Tengo una finca en Huila y quiero vender mi café con ustedes.',
        'sitio_web' => '',
    ], $overrides);
}

function crearContacto(array $overrides = []): int
{
    return DB::table('contactos')->insertGetId(array_merge([
        'nombre' => 'Pedro Mayorista',
        'email' => 'pedro@ejemplo.com',
        'tipo' => 'mayorista',
        'mensaje' => 'Necesito cotizar 50 kilos de café al mes.',
        'estado' => 'pendiente',
        'fecha' => now(),
    ], $overrides));
}

function loginComoVendedorContacto(): void
{
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Contacto', 'email' => 'vendedor.contacto@test.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2,
        'estado' => 'activo', 'insignia_barista' => false, 'created_at' => now(),
    ]);
    test()->post('/login', ['email' => 'vendedor.contacto@test.com', 'password' => 'Vendedor2026!']);
}

it('un invitado ve el formulario de contacto', function () {
    $this->get(route('contacto.formulario'))
        ->assertOk()
        ->assertSee('Escríbenos')
        ->assertSee('name="tipo"', false);
});

it('un invitado envía el formulario y queda pendiente', function () {
    $this->post(route('contacto.enviar'), datosContacto())
        ->assertRedirect(route('contacto.formulario'))
        ->assertSessionHas('exito');

    $contacto = DB::table('contactos')->first();
    expect($contacto->email)->toBe('ana@ejemplo.com');
    expect($contacto->tipo)->toBe('vender_cafe');
    expect($contacto->estado)->toBe('pendiente');
});

it('valida los campos obligatorios y el tipo', function () {
    $this->post(route('contacto.enviar'), datosContacto([
        'nombre' => '', 'email' => 'no-es-correo', 'tipo' => 'otra-cosa', 'mensaje' => 'corto',
    ]))->assertSessionHasErrors(['nombre', 'email', 'tipo', 'mensaje']);

    expect(DB::table('contactos')->count())->toBe(0);
});

it('descarta en silencio un envío con el campo trampa lleno', function () {
    $this->post(route('contacto.enviar'), datosContacto(['sitio_web' => 'http://spam.example']))
        ->assertRedirect(route('contacto.formulario'))
        ->assertSessionHas('exito');

    expect(DB::table('contactos')->count())->toBe(0);
});

it('el administrador ve la bandeja de contacto', function () {
    crearContacto();
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $this->get(route('contactos.bandeja'))
        ->assertOk()
        ->assertSee('Pedro Mayorista')
        ->assertSee('Compras al por mayor');
});

it('el administrador marca un contacto como atendido', function () {
    $id = crearContacto();
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $this->post(route('contactos.atender', $id))->assertRedirect(route('contactos.bandeja'));

    $contacto = DB::table('contactos')->find($id);
    expect($contacto->estado)->toBe('atendido');
    expect($contacto->atendido_por)->toBe(DB::table('usuarios')->where('email', 'admin@cafesigev.com')->value('id'));
    expect($contacto->atendido_en)->not->toBeNull();
});

it('un vendedor sin CON_ATENDER no puede ver la bandeja', function () {
    loginComoVendedorContacto();

    $this->get(route('contactos.bandeja'))->assertForbidden();
});

it('un invitado que abre la bandeja va al login', function () {
    $this->get(route('contactos.bandeja'))->assertRedirect(route('login'));
});

it('el menú muestra Contacto con el número de pendientes al administrador', function () {
    crearContacto();
    crearContacto(['email' => 'otro@ejemplo.com']);
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $this->get(route('catalogo.index'))
        ->assertOk()
        ->assertSee(route('contactos.bandeja'), false)
        ->assertSee('aria-label="2 contactos pendientes"', false);
});
