<?php
// tests/Feature/InsigniaControllerTest.php
use App\Models\SolicitudInsignia;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed());

function loginComoClienteInsignia(string $email = 'cliente.insignia@test.com'): int
{
    $id = DB::table('usuarios')->insertGetId([
        'nombre' => 'Cliente Insignia', 'email' => $email,
        'password_hash' => bcrypt('Cliente2026!'), 'rol_id' => 3,
        'estado' => 'activo', 'insignia_barista' => false, 'created_at' => now(),
    ]);
    test()->post('/login', ['email' => $email, 'password' => 'Cliente2026!']);
    return $id;
}

function crearSolicitudInsignia(int $usuarioId, array $overrides = []): int
{
    return DB::table('solicitudes_insignia')->insertGetId(array_merge([
        'usuario_id' => $usuarioId,
        'motivo' => 'Llevo cinco años preparando café de especialidad en casa.',
        'estado' => 'pendiente',
        'fecha_solicitud' => now(),
    ], $overrides));
}

it('cliente sin solicitud ve el formulario vacío', function () {
    loginComoClienteInsignia();

    $this->get(route('insignia.solicitar'))
        ->assertOk()
        ->assertSee('motivo', false);
});

it('cliente con solicitud pendiente es redirigido a mi-solicitud', function () {
    $clienteId = loginComoClienteInsignia();
    crearSolicitudInsignia($clienteId);

    $this->get(route('insignia.solicitar'))
        ->assertRedirect(route('insignia.mi-solicitud'));
});

it('cliente que ya tiene la insignia es redirigido a mi-solicitud', function () {
    $clienteId = loginComoClienteInsignia();
    DB::table('usuarios')->where('id', $clienteId)->update(['insignia_barista' => true]);

    $this->get(route('insignia.solicitar'))
        ->assertRedirect(route('insignia.mi-solicitud'));
});

it('enviar crea la solicitud con el usuario de la sesión, ignorando usuario_id del request', function () {
    $clienteId = loginComoClienteInsignia();
    $otroId = DB::table('usuarios')->insertGetId([
        'nombre' => 'Otro Usuario', 'email' => 'otro.insignia@test.com',
        'password_hash' => bcrypt('Cliente2026!'), 'rol_id' => 3,
        'estado' => 'activo', 'created_at' => now(),
    ]);

    $this->post(route('insignia.enviar'), [
        'usuario_id' => $otroId, // intento de suplantación — debe ignorarse
        'motivo' => 'Trabajé dos años como barista en una cafetería de especialidad.',
    ])->assertRedirect(route('insignia.mi-solicitud'));

    expect(DB::table('solicitudes_insignia')->where('usuario_id', $clienteId)->count())->toBe(1);
    expect(DB::table('solicitudes_insignia')->count())->toBe(1);
});

it('un segundo enviar mientras hay una pendiente no crea una segunda fila', function () {
    $clienteId = loginComoClienteInsignia();
    crearSolicitudInsignia($clienteId);

    $this->post(route('insignia.enviar'), [
        'motivo' => 'Segundo intento de solicitud mientras hay una pendiente.',
    ])->assertRedirect(route('insignia.mi-solicitud'));

    expect(DB::table('solicitudes_insignia')->where('usuario_id', $clienteId)->count())->toBe(1);
});

it('motivo de menos de 20 caracteres da 422', function () {
    loginComoClienteInsignia();

    $this->post(route('insignia.enviar'), [
        'motivo' => 'muy corto',
    ])->assertSessionHasErrors('motivo');
});

it('vendedor sin INS_SOLICITAR recibe 403 al intentar solicitar', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Insignia', 'email' => 'vendedor.insignia@test.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2,
        'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'vendedor.insignia@test.com', 'password' => 'Vendedor2026!']);

    $this->get(route('insignia.solicitar'))->assertForbidden();
});

it('mi-solicitud muestra el historial completo del usuario autenticado', function () {
    $clienteId = loginComoClienteInsignia();
    $otroId = DB::table('usuarios')->insertGetId([
        'nombre' => 'Otro Cliente', 'email' => 'otro.mi-solicitud@test.com',
        'password_hash' => bcrypt('Cliente2026!'), 'rol_id' => 3,
        'estado' => 'activo', 'created_at' => now(),
    ]);

    crearSolicitudInsignia($clienteId, [
        'motivo' => 'Mi propia solicitud rechazada hace tiempo.',
        'estado' => 'rechazada',
        'revisado_por' => DB::table('usuarios')->where('email', 'admin@cafesigev.com')->value('id'),
        'fecha_resolucion' => now(),
        'observacion' => 'Experiencia insuficiente.',
    ]);
    crearSolicitudInsignia($otroId, ['motivo' => 'Solicitud de otro cliente, no debe aparecer.']);

    $response = $this->get(route('insignia.mi-solicitud'))->assertOk();
    $response->assertSee('Mi propia solicitud rechazada hace tiempo.');
    $response->assertSee('Experiencia insuficiente.');
    $response->assertDontSee('Solicitud de otro cliente, no debe aparecer.');
});

it('mi-solicitud sin ninguna solicitud no muestra "Solicitar de nuevo"', function () {
    loginComoClienteInsignia();

    $this->get(route('insignia.mi-solicitud'))
        ->assertOk()
        ->assertDontSee('Solicitar de nuevo');
});

it('mi-solicitud con solicitud pendiente oculta "Solicitar de nuevo"', function () {
    $clienteId = loginComoClienteInsignia();
    crearSolicitudInsignia($clienteId);

    $this->get(route('insignia.mi-solicitud'))
        ->assertOk()
        ->assertDontSee('Solicitar de nuevo');
});

it('mi-solicitud con solicitud aprobada oculta "Solicitar de nuevo"', function () {
    $clienteId = loginComoClienteInsignia();
    crearSolicitudInsignia($clienteId, [
        'estado' => 'aprobada',
        'revisado_por' => DB::table('usuarios')->where('email', 'admin@cafesigev.com')->value('id'),
        'fecha_resolucion' => now(),
    ]);

    $this->get(route('insignia.mi-solicitud'))
        ->assertOk()
        ->assertDontSee('Solicitar de nuevo');
});

it('mi-solicitud con solicitud rechazada muestra "Solicitar de nuevo"', function () {
    $clienteId = loginComoClienteInsignia();
    crearSolicitudInsignia($clienteId, [
        'estado' => 'rechazada',
        'revisado_por' => DB::table('usuarios')->where('email', 'admin@cafesigev.com')->value('id'),
        'fecha_resolucion' => now(),
    ]);

    $this->get(route('insignia.mi-solicitud'))
        ->assertOk()
        ->assertSee('Solicitar de nuevo');
});

it('revisar requiere INS_APROBAR', function () {
    loginComoClienteInsignia();

    $this->get(route('insignia.revisar'))->assertForbidden();
});

it('admin ve en revisar solo las solicitudes pendientes', function () {
    $clienteId = loginComoClienteInsignia();
    crearSolicitudInsignia($clienteId, ['motivo' => 'Solicitud pendiente visible en la bandeja.']);
    crearSolicitudInsignia($clienteId, [
        'motivo' => 'Solicitud ya resuelta, no debe aparecer en la bandeja.',
        'estado' => 'aprobada',
        'revisado_por' => DB::table('usuarios')->where('email', 'admin@cafesigev.com')->value('id'),
        'fecha_resolucion' => now(),
    ]);

    $this->post('/logout');
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $response = $this->get(route('insignia.revisar'))->assertOk();
    $response->assertSee('Solicitud pendiente visible en la bandeja.');
    $response->assertDontSee('Solicitud ya resuelta, no debe aparecer en la bandeja.');
});

it('resolver con accion=aprobar aprueba la solicitud y marca insignia_barista', function () {
    $clienteId = loginComoClienteInsignia();
    $solicitudId = crearSolicitudInsignia($clienteId);

    $this->post('/logout');
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $this->post(route('insignia.resolver', $solicitudId), [
        'accion' => 'aprobar',
        'observacion' => 'Experiencia verificada.',
    ])->assertRedirect(route('insignia.revisar'));

    $solicitud = DB::table('solicitudes_insignia')->find($solicitudId);
    expect($solicitud->estado)->toBe('aprobada');
    expect($solicitud->revisado_por)->not->toBeNull();
    expect($solicitud->fecha_resolucion)->not->toBeNull();
    expect(DB::table('usuarios')->find($clienteId)->insignia_barista)->toBe(1);
});

it('resolver con accion=rechazar rechaza la solicitud sin tocar insignia_barista', function () {
    $clienteId = loginComoClienteInsignia();
    $solicitudId = crearSolicitudInsignia($clienteId);

    $this->post('/logout');
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $this->post(route('insignia.resolver', $solicitudId), [
        'accion' => 'rechazar',
        'observacion' => 'Experiencia insuficiente.',
    ])->assertRedirect(route('insignia.revisar'));

    $solicitud = DB::table('solicitudes_insignia')->find($solicitudId);
    expect($solicitud->estado)->toBe('rechazada');
    expect($solicitud->observacion)->toBe('Experiencia insuficiente.');
    expect(DB::table('usuarios')->find($clienteId)->insignia_barista)->toBe(0);
});

it('resolver una solicitud ya resuelta da 422 sin cambiar nada', function () {
    $clienteId = loginComoClienteInsignia();
    $adminId = DB::table('usuarios')->where('email', 'admin@cafesigev.com')->value('id');
    $solicitudId = crearSolicitudInsignia($clienteId, [
        'estado' => 'aprobada',
        'revisado_por' => $adminId,
        'fecha_resolucion' => now(),
    ]);
    DB::table('usuarios')->where('id', $clienteId)->update(['insignia_barista' => true]);

    $this->post('/logout');
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $this->post(route('insignia.resolver', $solicitudId), [
        'accion' => 'rechazar',
        'observacion' => 'Intento de resolver dos veces.',
    ])->assertStatus(422);

    expect(DB::table('solicitudes_insignia')->find($solicitudId)->estado)->toBe('aprobada');
    expect(DB::table('usuarios')->find($clienteId)->insignia_barista)->toBe(1);
});

it('cliente sin INS_APROBAR no puede resolver solicitudes', function () {
    $clienteId = loginComoClienteInsignia();
    $solicitudId = crearSolicitudInsignia($clienteId);

    $this->post('/logout');
    loginComoClienteInsignia('intruso.insignia@test.com');

    $this->post(route('insignia.resolver', $solicitudId), [
        'accion' => 'aprobar',
    ])->assertForbidden();
});

it('cliente sin INS_APROBAR recibe 403 (no 404) al resolver una solicitud inexistente', function () {
    loginComoClienteInsignia('intruso.insignia.inexistente@test.com');

    $this->post(route('insignia.resolver', 999999), [
        'accion' => 'aprobar',
    ])->assertForbidden();
});

it('resolver con accion inválida da 422 sin cambiar nada', function () {
    $clienteId = loginComoClienteInsignia();
    $solicitudId = crearSolicitudInsignia($clienteId);

    $this->post('/logout');
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $this->post(route('insignia.resolver', $solicitudId), [
        'accion' => 'eliminar',
    ])->assertSessionHasErrors('accion');

    expect(DB::table('solicitudes_insignia')->find($solicitudId)->estado)->toBe('pendiente');
    expect(DB::table('usuarios')->find($clienteId)->insignia_barista)->toBe(0);
});
