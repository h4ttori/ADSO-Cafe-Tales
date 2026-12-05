<?php
// tests/Unit/MensajeModelTest.php
use App\Models\Mensaje;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(Tests\TestCase::class, RefreshDatabase::class);

beforeEach(fn () => $this->seed());

function crearUsuarioMensajeTest(string $email, int $rolId): int
{
    return DB::table('usuarios')->insertGetId([
        'nombre' => 'Usuario '.$email, 'email' => $email,
        'password_hash' => bcrypt('Password2026!'), 'rol_id' => $rolId,
        'estado' => 'activo', 'created_at' => now(),
    ]);
}

it('noLeidosPara cuenta los mensajes dirigidos a un cliente sin leer, nunca los que el propio cliente envió', function () {
    $clienteId = crearUsuarioMensajeTest('cliente.unit@test.com', 3);
    $adminId = crearUsuarioMensajeTest('admin.unit@test.com', 1);

    DB::table('mensajes')->insert([
        // Enviado por el propio cliente (destinatario null): nunca cuenta
        // para su badge, aunque "leido" sea false (eso mide si la tienda
        // ya lo leyó, no el cliente).
        ['remitente_id' => $clienteId, 'destinatario_id' => null, 'hilo_usuario_id' => $clienteId, 'contenido' => 'Pregunta del cliente', 'leido' => false],
        ['remitente_id' => $adminId, 'destinatario_id' => $clienteId, 'hilo_usuario_id' => $clienteId, 'contenido' => 'Respuesta 1', 'leido' => false],
        ['remitente_id' => $adminId, 'destinatario_id' => $clienteId, 'hilo_usuario_id' => $clienteId, 'contenido' => 'Respuesta 2 ya leída', 'leido' => true],
    ]);

    expect(Mensaje::noLeidosPara($clienteId, esComerciante: false))->toBe(1);
});

it('noLeidosPara cuenta los mensajes dirigidos a la tienda sin leer, de cualquier hilo', function () {
    $cliente1 = crearUsuarioMensajeTest('cliente1.unit@test.com', 3);
    $cliente2 = crearUsuarioMensajeTest('cliente2.unit@test.com', 3);
    $adminId = crearUsuarioMensajeTest('admin2.unit@test.com', 1);

    DB::table('mensajes')->insert([
        ['remitente_id' => $cliente1, 'destinatario_id' => null, 'hilo_usuario_id' => $cliente1, 'contenido' => 'De cliente 1, sin leer', 'leido' => false],
        ['remitente_id' => $cliente2, 'destinatario_id' => null, 'hilo_usuario_id' => $cliente2, 'contenido' => 'De cliente 2, sin leer', 'leido' => false],
        ['remitente_id' => $adminId, 'destinatario_id' => $cliente1, 'hilo_usuario_id' => $cliente1, 'contenido' => 'Respuesta dirigida, no cuenta aquí', 'leido' => false],
    ]);

    expect(Mensaje::noLeidosPara($adminId, esComerciante: true))->toBe(2);
});
