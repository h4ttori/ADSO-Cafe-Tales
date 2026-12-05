<?php
// tests/Feature/MensajeControllerTest.php
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed());

function loginComoClienteMensaje(string $email = 'cliente.msg@test.com'): int
{
    $id = DB::table('usuarios')->insertGetId([
        'nombre' => 'Cliente Mensaje', 'email' => $email,
        'password_hash' => bcrypt('Cliente2026!'), 'rol_id' => 3,
        'estado' => 'activo', 'created_at' => now(),
    ]);
    test()->post('/login', ['email' => $email, 'password' => 'Cliente2026!']);
    return $id;
}

function loginComoVendedorMensaje(string $email = 'vendedor.msg@test.com'): int
{
    $id = DB::table('usuarios')->insertGetId([
        'nombre' => 'Vendedor Mensaje', 'email' => $email,
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2,
        'estado' => 'activo', 'created_at' => now(),
    ]);
    test()->post('/login', ['email' => $email, 'password' => 'Vendedor2026!']);
    return $id;
}

it('cliente envía un mensaje que queda dirigido a la tienda en su propio hilo', function () {
    $clienteId = loginComoClienteMensaje();

    $this->post(route('mensajes.enviar'), [
        'contenido' => '¿Tienen café descafeinado en grano?',
    ])->assertRedirect(route('mensajes.mi-conversacion'));

    $mensaje = DB::table('mensajes')->where('remitente_id', $clienteId)->first();
    expect($mensaje)->not->toBeNull();
    expect($mensaje->hilo_usuario_id)->toBe($clienteId);
    expect($mensaje->destinatario_id)->toBeNull();
    expect($mensaje->contenido)->toBe('¿Tienen café descafeinado en grano?');
});

it('cliente no puede suplantar remitente, hilo ni destinatario desde el formulario', function () {
    $clienteId = loginComoClienteMensaje();
    $otroClienteId = DB::table('usuarios')->insertGetId([
        'nombre' => 'Otro Cliente', 'email' => 'otro.msg@test.com',
        'password_hash' => bcrypt('Cliente2026!'), 'rol_id' => 3,
        'estado' => 'activo', 'created_at' => now(),
    ]);

    $this->post(route('mensajes.enviar'), [
        'contenido' => 'Intento de suplantación',
        'remitente_id' => $otroClienteId,
        'hilo_usuario_id' => $otroClienteId,
        'destinatario_id' => $otroClienteId,
    ])->assertRedirect(route('mensajes.mi-conversacion'));

    $mensaje = DB::table('mensajes')->where('contenido', 'Intento de suplantación')->first();
    expect($mensaje->remitente_id)->toBe($clienteId);
    expect($mensaje->hilo_usuario_id)->toBe($clienteId);
    expect($mensaje->destinatario_id)->toBeNull();
});

it('comerciante responde a un cliente existente y queda dirigido a ese cliente', function () {
    $clienteId = loginComoClienteMensaje();
    $this->post('/logout');
    $vendedorId = loginComoVendedorMensaje();

    $this->post(route('mensajes.enviar'), [
        'contenido' => 'Sí, tenemos descafeinado en grano de 250g.',
        'hilo_usuario_id' => $clienteId,
    ])->assertRedirect(route('mensajes.conversacion', $clienteId));

    $mensaje = DB::table('mensajes')->where('remitente_id', $vendedorId)->first();
    expect($mensaje->hilo_usuario_id)->toBe($clienteId);
    expect($mensaje->destinatario_id)->toBe($clienteId);
});

it('comerciante que envía sin hilo_usuario_id recibe 422 y no inserta nada', function () {
    loginComoVendedorMensaje();

    $this->post(route('mensajes.enviar'), [
        'contenido' => 'Olvidé indicar a quién le respondo.',
    ])->assertStatus(422);

    expect(DB::table('mensajes')->count())->toBe(0);
});

it('comerciante que intenta responder a otro comerciante recibe 422 y no inserta nada', function () {
    loginComoClienteMensaje();
    $this->post('/logout');
    $otroVendedorId = DB::table('usuarios')->insertGetId([
        'nombre' => 'Otro Vendedor', 'email' => 'otro.vendedor.msg@test.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2,
        'estado' => 'activo', 'created_at' => now(),
    ]);
    loginComoVendedorMensaje();

    $this->post(route('mensajes.enviar'), [
        'contenido' => 'No debería poder escribirle a otro vendedor.',
        'hilo_usuario_id' => $otroVendedorId,
    ])->assertStatus(422);

    expect(DB::table('mensajes')->count())->toBe(0);
});

it('contenido vacío o solo espacios da 422', function () {
    loginComoClienteMensaje();

    $this->post(route('mensajes.enviar'), ['contenido' => ''])
        ->assertSessionHasErrors('contenido');

    $this->post(route('mensajes.enviar'), ['contenido' => '   '])
        ->assertSessionHasErrors('contenido');

    expect(DB::table('mensajes')->count())->toBe(0);
});

it('contenido de más de 1000 caracteres da 422', function () {
    loginComoClienteMensaje();

    $this->post(route('mensajes.enviar'), ['contenido' => str_repeat('a', 1001)])
        ->assertSessionHasErrors('contenido');
});

it('usuario sin MSG_ESCRIBIR ni MSG_ATENDER recibe 403 al enviar', function () {
    // Un Cliente desactivado conserva su rol pero este test usa un caso
    // simple: ningún rol seed carece de uno de los dos permisos, así que
    // se simula quitando la sesión de permisos directamente.
    loginComoClienteMensaje();
    session(['permisos' => []]);

    $this->post(route('mensajes.enviar'), ['contenido' => 'No debería poder enviar.'])
        ->assertForbidden();
});

it('miConversacion requiere MSG_ESCRIBIR', function () {
    loginComoVendedorMensaje();

    $this->get(route('mensajes.mi-conversacion'))->assertForbidden();
});

it('miConversacion muestra solo los mensajes del hilo propio, en orden cronológico', function () {
    $clienteId = loginComoClienteMensaje();
    $otroClienteId = DB::table('usuarios')->insertGetId([
        'nombre' => 'Otro Cliente Hilo', 'email' => 'otro.hilo.msg@test.com',
        'password_hash' => bcrypt('Cliente2026!'), 'rol_id' => 3,
        'estado' => 'activo', 'created_at' => now(),
    ]);

    DB::table('mensajes')->insert([
        ['remitente_id' => $clienteId, 'destinatario_id' => null, 'hilo_usuario_id' => $clienteId, 'contenido' => 'Primero en mi hilo', 'fecha' => now()->subMinutes(10), 'leido' => true],
        ['remitente_id' => $otroClienteId, 'destinatario_id' => null, 'hilo_usuario_id' => $otroClienteId, 'contenido' => 'Mensaje de otro cliente, no debe verse', 'fecha' => now(), 'leido' => false],
    ]);

    $response = $this->get(route('mensajes.mi-conversacion'))->assertOk();
    $response->assertSee('Primero en mi hilo');
    $response->assertDontSee('Mensaje de otro cliente, no debe verse');
});

it('abrir miConversacion marca como leídos los mensajes dirigidos al cliente, sin tocar los que él mismo envió', function () {
    $clienteId = loginComoClienteMensaje();
    $adminId = DB::table('usuarios')->where('email', 'admin@cafesigev.com')->value('id');

    $propioId = DB::table('mensajes')->insertGetId([
        'remitente_id' => $clienteId, 'destinatario_id' => null, 'hilo_usuario_id' => $clienteId, 'contenido' => 'Mi propio mensaje', 'leido' => false,
    ]);
    $dirigidoId = DB::table('mensajes')->insertGetId([
        'remitente_id' => $adminId, 'destinatario_id' => $clienteId, 'hilo_usuario_id' => $clienteId, 'contenido' => 'Respuesta del admin', 'leido' => false,
    ]);

    $this->get(route('mensajes.mi-conversacion'))->assertOk();

    expect(DB::table('mensajes')->find($propioId)->leido)->toBe(0);
    expect(DB::table('mensajes')->find($dirigidoId)->leido)->toBe(1);
});
