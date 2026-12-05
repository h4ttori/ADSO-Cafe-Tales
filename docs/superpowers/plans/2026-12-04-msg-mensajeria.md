# MSG — Mensajería Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Comunicación asíncrona entre un Cliente y "la tienda" (cualquier
Administrador o Vendedor): el Cliente escribe a un hilo propio, un
comerciante responde desde una bandeja compartida, con marca de leído y
badge de pendientes en el menú.

**Architecture:** Un único `MensajeController` con 4 métodos
(`enviar`, `miConversacion`, `conversacion`, `bandeja`) sobre un modelo
`Mensaje` que mapea la tabla `mensajes` ya existente. Sin migración
nueva. Guard de permiso (`requierePermiso`/`requiereAlgunPermiso`) como
primera línea de cada método — nunca solo ocultando enlaces en la vista.

**Tech Stack:** Laravel 12, Pest, MySQL (consulta con `ROW_NUMBER()`,
disponible desde MySQL 8), Bootstrap 5.3.9 (vistas ya tematizadas vía
`resources/css/marca.css`).

---

## Convenciones ya verificadas (no volver a derivar)

- La tabla `mensajes` ya existe:
  `database/migrations/2026_11_27_000020_create_mensajes_table.php`
  (`remitente_id`, `destinatario_id` nullable, `hilo_usuario_id`,
  `contenido` VARCHAR(1000), `fecha` DATETIME default
  `CURRENT_TIMESTAMP`, `leido` BOOLEAN default `false`). CHECKs
  `ck_mensajes_destinatario` y `ck_mensajes_contenido` ya la protegen a
  nivel de BD. **No se crea ninguna migración nueva** en este módulo.
- Roles: `rol_id` 1 = Administrador, 2 = Vendedor, 3 = Cliente
  (confirmado en `database/seeders/RolesPermisosSeeder.php:14-16`).
- Permisos `MSG_ESCRIBIR` (solo Cliente) y `MSG_ATENDER` (Admin y
  Vendedor) ya existen en el seeder — no tocarlo.
- `app/Http/Controllers/Controller.php` ya tiene
  `requierePermiso(string $codigo)`,
  `requiereAlgunPermiso(array $codigos)` (true si el usuario tiene AL
  MENOS UNO de los códigos) y `autorizarPropietario(...)` — usamos los
  dos primeros en este módulo, no hace falta añadir nada a esta clase
  base.
- `app/Models/Usuario.php` ya existe con `rol_id` y la relación
  `rol(): BelongsTo`.
- Credenciales seed admin: `admin@cafesigev.com` / `CafeSigev2026!`. No
  hay Vendedor ni Cliente sembrado por defecto — se crean inline en cada
  test.
- **Lección de INS:** `POST /login` tiene middleware `guest`. Cambiar de
  usuario dentro de un mismo test SIEMPRE requiere
  `$this->post('/logout');` antes de volver a loguear — si se omite, el
  segundo login no-opea silenciosamente y el test sigue corriendo como
  el primer usuario logueado.
- `zona:cliente` (middleware `ZonaAcceso`) permite Administrador,
  Vendedor y Cliente — el guard real de cada acción es el permiso
  dentro del método, no la zona.
- `resources/views/partials/menu.blade.php` ya tiene el bloque de INS
  (líneas ~18-26) justo después del bloque de OPI y antes del bloque de
  Reportes. El bloque de MSG se agrega después del de INS.
- `routes/web.php` ya importa controladores alfabéticamente (línea 11:
  `use App\Http\Controllers\InsigniaController;`) y ya tiene varios
  bloques `Route::middleware(['auth', 'zona:cliente'])->group(...)`
  (líneas 97, 111, 124). El bloque de INS está en las líneas 124-131.

---

### Task 1: Modelo `Mensaje`

**Files:**
- Create: `app/Models/Mensaje.php`
- Test: `tests/Unit/MensajeModelTest.php`

- [ ] **Paso 1: Escribir el test que falla**

```php
<?php
// tests/Unit/MensajeModelTest.php
use App\Models\Mensaje;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed());

function crearUsuarioMensajeTest(string $email, int $rolId): int
{
    return DB::table('usuarios')->insertGetId([
        'nombre' => 'Usuario '.$email, 'email' => $email,
        'password_hash' => bcrypt('Password2026!'), 'rol_id' => $rolId,
        'estado' => 'activo', 'created_at' => now(),
    ]);
}

it('noLeidosPara cuenta los mensajes dirigidos a un cliente sin leer', function () {
    $clienteId = crearUsuarioMensajeTest('cliente.unit@test.com', 3);
    $adminId = crearUsuarioMensajeTest('admin.unit@test.com', 1);

    DB::table('mensajes')->insert([
        ['remitente_id' => $clienteId, 'destinatario_id' => null, 'hilo_usuario_id' => $clienteId, 'contenido' => 'Pregunta del cliente', 'leido' => false],
        ['remitente_id' => $adminId, 'destinatario_id' => $clienteId, 'hilo_usuario_id' => $clienteId, 'contenido' => 'Respuesta 1', 'leido' => false],
        ['remitente_id' => $adminId, 'destinatario_id' => $clienteId, 'hilo_usuario_id' => $clienteId, 'contenido' => 'Respuesta 2 ya leída', 'leido' => true],
    ]);

    expect(Mensaje::noLeidosPara($clienteId, esComerciante: false))->toBe(2);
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
```

- [ ] **Paso 2: Ejecutar — debe fallar**

```bash
php artisan test tests/Unit/MensajeModelTest.php
```
Esperado: `FAIL` con `Class "App\Models\Mensaje" not found`.

- [ ] **Paso 3: Crear el modelo**

```php
<?php
// app/Models/Mensaje.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Mensaje extends Model
{
    protected $table = 'mensajes';
    public $timestamps = false;
    protected $fillable = [
        'remitente_id', 'destinatario_id', 'hilo_usuario_id', 'contenido', 'leido',
    ];
    protected $casts = [
        'fecha' => 'datetime',
        'leido' => 'boolean',
    ];

    public function remitente(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'remitente_id');
    }

    public function destinatario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'destinatario_id');
    }

    public static function noLeidosPara(int $usuarioId, bool $esComerciante): int
    {
        $query = static::where('leido', false);

        if ($esComerciante) {
            // Toda la bandeja compartida: mensajes dirigidos "a la tienda"
            // (destinatario_id NULL) sin importar de qué hilo vienen.
            $query->whereNull('destinatario_id');
        } else {
            // Solo lo dirigido a este cliente en su propio hilo.
            $query->where('destinatario_id', $usuarioId);
        }

        return $query->count();
    }
}
```

- [ ] **Paso 4: Ejecutar — debe pasar**

```bash
php artisan test tests/Unit/MensajeModelTest.php
```
Esperado: `PASS`, 2 tests.

- [ ] **Paso 5: Commit**

```bash
git add app/Models/Mensaje.php tests/Unit/MensajeModelTest.php
git commit -m "feat(msg): add Mensaje model con noLeidosPara() (tabla ya existía desde el esqueleto)"
```

---

### Task 2: `MensajeController::enviar()`

**Files:**
- Create: `app/Http/Controllers/MensajeController.php`
- Create: `routes/web.php` (modificar, agregar bloque de rutas)
- Test: `tests/Feature/MensajeControllerTest.php`

- [ ] **Paso 1: Agregar el bloque de rutas**

En `routes/web.php`, agregar el import en orden alfabético (después de
`LoteController`, antes de `OpinionController`):

```php
use App\Http\Controllers\MensajeController;
```

Y agregar este bloque nuevo inmediatamente después del bloque de INS
(líneas 124-131 actuales, que terminan con el `});` de ese grupo):

```php
// MSG — Mensajería (zona:cliente)
Route::middleware(['auth', 'zona:cliente'])->group(function () {
    Route::get('mensajes', [MensajeController::class, 'bandeja'])->name('mensajes.bandeja');
    Route::get('mi-conversacion', [MensajeController::class, 'miConversacion'])->name('mensajes.mi-conversacion');
    Route::get('mensajes/{usuario}', [MensajeController::class, 'conversacion'])->name('mensajes.conversacion');
    Route::post('mensajes/enviar', [MensajeController::class, 'enviar'])->name('mensajes.enviar');
});
```

- [ ] **Paso 2: Escribir los tests que fallan**

```php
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
```

- [ ] **Paso 3: Ejecutar — deben fallar**

```bash
php artisan test tests/Feature/MensajeControllerTest.php
```
Esperado: `FAIL` (la ruta `mensajes.enviar` no existe todavía / el
controlador no existe).

- [ ] **Paso 4: Implementar el controlador (solo `enviar`, los demás
  métodos quedan en `abort(501)` hasta sus tareas)**

```php
<?php
// app/Http/Controllers/MensajeController.php
namespace App\Http\Controllers;

use App\Models\Mensaje;
use App\Models\Usuario;
use App\Support\Autorizacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class MensajeController extends Controller
{
    private const ROL_CLIENTE = 3;

    public function enviar(Request $request): RedirectResponse
    {
        $this->requiereAlgunPermiso(['MSG_ESCRIBIR', 'MSG_ATENDER']);

        $datos = $request->validate([
            'contenido' => ['required', 'string', 'max:1000'],
        ]);

        if (trim($datos['contenido']) === '') {
            return back()->withErrors(['contenido' => 'El mensaje no puede estar vacío.'])->withInput();
        }

        if (Autorizacion::tienePermiso('MSG_ESCRIBIR')) {
            Mensaje::create([
                'remitente_id' => Auth::id(),
                'destinatario_id' => null,
                'hilo_usuario_id' => Auth::id(),
                'contenido' => $datos['contenido'],
            ]);

            return redirect()->route('mensajes.mi-conversacion');
        }

        $hiloUsuarioId = (int) $request->input('hilo_usuario_id');
        $cliente = Usuario::where('id', $hiloUsuarioId)->where('rol_id', self::ROL_CLIENTE)->first();
        abort_if($cliente === null, 422, 'El destinatario debe ser un cliente existente.');

        Mensaje::create([
            'remitente_id' => Auth::id(),
            'destinatario_id' => $cliente->id,
            'hilo_usuario_id' => $cliente->id,
            'contenido' => $datos['contenido'],
        ]);

        return redirect()->route('mensajes.conversacion', $cliente);
    }

    public function miConversacion(): View { abort(501); }

    public function conversacion(Usuario $usuario): View { abort(501); }

    public function bandeja(): View { abort(501); }
}
```

- [ ] **Paso 5: Ejecutar — deben pasar**

```bash
php artisan test tests/Feature/MensajeControllerTest.php
```
Esperado: `PASS`, 7 tests.

- [ ] **Paso 6: Commit**

```bash
git add app/Http/Controllers/MensajeController.php routes/web.php tests/Feature/MensajeControllerTest.php
git commit -m "feat(msg): enviar() con bifurcación cliente/comerciante y validación de rol del destinatario"
```

---

### Task 3: `MensajeController::miConversacion()`

**Files:**
- Modify: `app/Http/Controllers/MensajeController.php`
- Modify: `tests/Feature/MensajeControllerTest.php`
- Create: `resources/views/mensajes/conversacion.blade.php`

- [ ] **Paso 1: Agregar los tests**

```php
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
        ['remitente_id' => $otroClienteId, 'destinatario_id' => null, 'hilo_usuario_id' => $otroClienteId, 'contenido' => 'Mensaje de otro cliente, no debe verse', 'leido' => false],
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
```

- [ ] **Paso 2: Ejecutar — deben fallar (501)**

```bash
php artisan test tests/Feature/MensajeControllerTest.php --filter="miConversacion"
```
Esperado: `FAIL`.

- [ ] **Paso 3: Implementar `miConversacion()`**

Reemplazar el stub por:

```php
    public function miConversacion(): View
    {
        $this->requierePermiso('MSG_ESCRIBIR');

        $hiloUsuarioId = Auth::id();

        Mensaje::where('hilo_usuario_id', $hiloUsuarioId)
            ->where('destinatario_id', $hiloUsuarioId)
            ->where('leido', false)
            ->update(['leido' => true]);

        $mensajes = Mensaje::where('hilo_usuario_id', $hiloUsuarioId)
            ->orderBy('fecha')
            ->get();

        return view('mensajes.conversacion', [
            'mensajes' => $mensajes,
            'accionEnviar' => route('mensajes.enviar'),
            'hiloUsuarioId' => null, // el cliente nunca manda hilo_usuario_id en el form
        ]);
    }
```

- [ ] **Paso 4: Crear la vista**

```blade
{{-- resources/views/mensajes/conversacion.blade.php --}}
@extends('layouts.app')
@section('titulo', 'Conversación')
@section('contenido')
<div class="container py-4" style="max-width:720px">
    <h1 class="h4 mb-4">Conversación</h1>

    @if($mensajes->isEmpty())
        <p class="text-muted">Todavía no hay mensajes en esta conversación.</p>
    @else
        <div class="mb-4">
            @foreach($mensajes as $mensaje)
            <div class="card mb-2 {{ $mensaje->destinatario_id === null && $mensaje->remitente_id !== auth()->id() ? '' : '' }}">
                <div class="card-body py-2">
                    <div class="d-flex justify-content-between">
                        <strong>{{ $mensaje->remitente->nombre }}</strong>
                        <small class="text-muted">{{ $mensaje->fecha->format('d/m/Y H:i') }}</small>
                    </div>
                    <p class="mb-0">{{ $mensaje->contenido }}</p>
                </div>
            </div>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ $accionEnviar }}">
        @csrf
        @if($hiloUsuarioId !== null)
            <input type="hidden" name="hilo_usuario_id" value="{{ $hiloUsuarioId }}">
        @endif
        <div class="mb-2">
            <textarea name="contenido" class="form-control" rows="3" maxlength="1000" required placeholder="Escribe tu mensaje..."></textarea>
        </div>
        <button type="submit" class="btn btn-primary btn-sm">Enviar</button>
    </form>
</div>
@endsection
```

- [ ] **Paso 5: Ejecutar — deben pasar**

```bash
php artisan test tests/Feature/MensajeControllerTest.php
```
Esperado: `PASS`, 10 tests.

- [ ] **Paso 6: Commit**

```bash
git add app/Http/Controllers/MensajeController.php resources/views/mensajes/conversacion.blade.php tests/Feature/MensajeControllerTest.php
git commit -m "feat(msg): miConversacion() con marca de leído e historial del hilo propio"
```

---

### Task 4: `MensajeController::conversacion()` y `bandeja()`

**Files:**
- Modify: `app/Http/Controllers/MensajeController.php`
- Modify: `tests/Feature/MensajeControllerTest.php`
- Create: `resources/views/mensajes/bandeja.blade.php`

- [ ] **Paso 1: Agregar los tests**

```php
it('conversacion requiere MSG_ATENDER', function () {
    loginComoClienteMensaje();

    $this->get(route('mensajes.conversacion', 999))->assertForbidden();
});

it('RN-MSG-003: cliente sin MSG_ATENDER recibe 403 al intentar ver el hilo de otro cliente por URL', function () {
    $clienteId = loginComoClienteMensaje();
    $otroClienteId = DB::table('usuarios')->insertGetId([
        'nombre' => 'Cliente Objetivo', 'email' => 'objetivo.msg@test.com',
        'password_hash' => bcrypt('Cliente2026!'), 'rol_id' => 3,
        'estado' => 'activo', 'created_at' => now(),
    ]);

    $this->get(route('mensajes.conversacion', $otroClienteId))->assertForbidden();
});

it('conversacion da 404 si el usuario indicado no es Cliente', function () {
    loginComoVendedorMensaje();
    $otroVendedorId = DB::table('usuarios')->insertGetId([
        'nombre' => 'Vendedor Objetivo', 'email' => 'vendedor.objetivo.msg@test.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2,
        'estado' => 'activo', 'created_at' => now(),
    ]);

    $this->get(route('mensajes.conversacion', $otroVendedorId))->assertNotFound();
});

it('abrir conversacion marca como leídos solo los mensajes dirigidos a la tienda de ese hilo', function () {
    $clienteId = loginComoClienteMensaje();
    $this->post('/logout');
    loginComoVendedorMensaje();

    $aLaTiendaId = DB::table('mensajes')->insertGetId([
        'remitente_id' => $clienteId, 'destinatario_id' => null, 'hilo_usuario_id' => $clienteId, 'contenido' => 'A la tienda', 'leido' => false,
    ]);
    $dirigidoAOtroVendedorId = DB::table('mensajes')->insertGetId([
        'remitente_id' => DB::table('usuarios')->where('email', 'admin@cafesigev.com')->value('id'),
        'destinatario_id' => $clienteId, 'hilo_usuario_id' => $clienteId, 'contenido' => 'Respuesta ya dirigida a este cliente', 'leido' => false,
    ]);

    $this->get(route('mensajes.conversacion', $clienteId))->assertOk();

    expect(DB::table('mensajes')->find($aLaTiendaId)->leido)->toBe(1);
    expect(DB::table('mensajes')->find($dirigidoAOtroVendedorId)->leido)->toBe(0);
});

it('bandeja requiere MSG_ATENDER', function () {
    loginComoClienteMensaje();

    $this->get(route('mensajes.bandeja'))->assertForbidden();
});

it('bandeja muestra el último mensaje y el conteo de no leídos por cliente', function () {
    $cliente1 = loginComoClienteMensaje('cliente.bandeja1@test.com');
    $this->post('/logout');
    $cliente2 = loginComoClienteMensaje('cliente.bandeja2@test.com');
    $this->post('/logout');
    loginComoVendedorMensaje();

    DB::table('mensajes')->insert([
        ['remitente_id' => $cliente1, 'destinatario_id' => null, 'hilo_usuario_id' => $cliente1, 'contenido' => 'Primero de cliente 1', 'fecha' => now()->subMinutes(5), 'leido' => false],
        ['remitente_id' => $cliente1, 'destinatario_id' => null, 'hilo_usuario_id' => $cliente1, 'contenido' => 'Último de cliente 1', 'fecha' => now(), 'leido' => false],
        ['remitente_id' => $cliente2, 'destinatario_id' => null, 'hilo_usuario_id' => $cliente2, 'contenido' => 'Único de cliente 2', 'fecha' => now()->subMinutes(2), 'leido' => false],
    ]);

    $response = $this->get(route('mensajes.bandeja'))->assertOk();
    $response->assertSee('Último de cliente 1');
    $response->assertDontSee('Primero de cliente 1');
    $response->assertSee('Único de cliente 2');
});
```

- [ ] **Paso 2: Ejecutar — deben fallar (501/403 incorrecto)**

```bash
php artisan test tests/Feature/MensajeControllerTest.php --filter="conversacion|bandeja"
```
Esperado: `FAIL`.

- [ ] **Paso 3: Implementar `conversacion()` y `bandeja()`**

Reemplazar los dos stubs por:

```php
    public function conversacion(Usuario $usuario): View
    {
        $this->requierePermiso('MSG_ATENDER');

        abort_if($usuario->rol_id !== self::ROL_CLIENTE, 404);

        Mensaje::where('hilo_usuario_id', $usuario->id)
            ->whereNull('destinatario_id')
            ->where('leido', false)
            ->update(['leido' => true]);

        $mensajes = Mensaje::where('hilo_usuario_id', $usuario->id)
            ->orderBy('fecha')
            ->get();

        return view('mensajes.conversacion', [
            'mensajes' => $mensajes,
            'accionEnviar' => route('mensajes.enviar'),
            'hiloUsuarioId' => $usuario->id,
        ]);
    }

    public function bandeja(): View
    {
        $this->requierePermiso('MSG_ATENDER');

        $conversaciones = DB::select(<<<SQL
            SELECT t.hilo_usuario_id,
                   u.nombre    AS nombre_cliente,
                   t.contenido AS ultimo_mensaje,
                   t.fecha     AS ultima_fecha,
                   (SELECT COUNT(*) FROM mensajes x
                     WHERE x.hilo_usuario_id = t.hilo_usuario_id
                       AND x.destinatario_id IS NULL
                       AND x.leido = false) AS no_leidos
            FROM (
                SELECT m.*,
                       ROW_NUMBER() OVER (PARTITION BY m.hilo_usuario_id
                                          ORDER BY m.fecha DESC, m.id DESC) AS rn
                FROM mensajes m
            ) t
            JOIN usuarios u ON u.id = t.hilo_usuario_id
            WHERE t.rn = 1
            ORDER BY t.fecha DESC
        SQL);

        return view('mensajes.bandeja', compact('conversaciones'));
    }
```

Agregar el import de `DB` al inicio del archivo:

```php
use Illuminate\Support\Facades\DB;
```

- [ ] **Paso 4: Crear la vista de bandeja**

```blade
{{-- resources/views/mensajes/bandeja.blade.php --}}
@extends('layouts.app')
@section('titulo', 'Mensajes')
@section('contenido')
<div class="container py-4">
    <h1 class="h4 mb-4">Mensajes</h1>

    @if(empty($conversaciones))
        <p class="text-muted">No hay conversaciones todavía.</p>
    @else
        <div class="list-group">
            @foreach($conversaciones as $conversacion)
            <a href="{{ route('mensajes.conversacion', $conversacion->hilo_usuario_id) }}"
               class="list-group-item list-group-item-action">
                <div class="d-flex justify-content-between">
                    <strong>{{ $conversacion->nombre_cliente }}</strong>
                    <small class="text-muted">{{ \Illuminate\Support\Carbon::parse($conversacion->ultima_fecha)->format('d/m/Y H:i') }}</small>
                </div>
                <p class="mb-0 text-truncate">{{ $conversacion->ultimo_mensaje }}</p>
                @if($conversacion->no_leidos > 0)
                    <span class="badge bg-danger">{{ $conversacion->no_leidos }} sin leer</span>
                @endif
            </a>
            @endforeach
        </div>
    @endif
</div>
@endsection
```

- [ ] **Paso 5: Ejecutar — deben pasar**

```bash
php artisan test tests/Feature/MensajeControllerTest.php
```
Esperado: `PASS`, 17 tests.

- [ ] **Paso 6: Commit**

```bash
git add app/Http/Controllers/MensajeController.php resources/views/mensajes/bandeja.blade.php tests/Feature/MensajeControllerTest.php
git commit -m "feat(msg): bandeja() con ROW_NUMBER() y conversacion() del lado comerciante, con guard RN-MSG-003"
```

---

### Task 5: Menú con badge de no leídos y verificación manual en navegador

**Files:**
- Modify: `resources/views/partials/menu.blade.php`

- [ ] **Paso 1: Agregar el test que falla, para el badge en el menú**

```php
it('el badge de no leídos en el menú muestra el conteo correcto y desaparece en cero', function () {
    $clienteId = loginComoClienteMensaje();

    // Sin mensajes: "Mi conversación" aparece sin contador.
    $response = $this->get(route('catalogo.index'))->assertOk();
    $response->assertSee('Mi conversación');
    $response->assertDontSee('Mi conversación (');

    DB::table('mensajes')->insert([
        'remitente_id' => DB::table('usuarios')->where('email', 'admin@cafesigev.com')->value('id'),
        'destinatario_id' => $clienteId, 'hilo_usuario_id' => $clienteId,
        'contenido' => 'Mensaje sin leer', 'leido' => false,
    ]);

    $response = $this->get(route('catalogo.index'))->assertOk();
    $response->assertSee('Mi conversación (1)');
});
```

Run: `php artisan test tests/Feature/MensajeControllerTest.php --filter="badge"`
Esperado: `FAIL` — el bloque de MSG todavía no existe en `menu.blade.php`.

- [ ] **Paso 2: Agregar el bloque de MSG en el menú**

En `resources/views/partials/menu.blade.php`, agregar justo después del
bloque de INS (los `@endif` que cierran "Solicitar insignia"/"Mi
solicitud" y "Revisar solicitudes") y antes del bloque de "Reportes":

```blade
@if (\App\Support\Autorizacion::tienePermiso('MSG_ESCRIBIR'))
    @php($noLeidosCliente = \App\Models\Mensaje::noLeidosPara(auth()->id(), esComerciante: false))
    <li class="nav-item">
        <a class="nav-link" href="{{ route('mensajes.mi-conversacion') }}">
            Mi conversación @if($noLeidosCliente > 0)({{ $noLeidosCliente }})@endif
        </a>
    </li>
@endif
@if (\App\Support\Autorizacion::tienePermiso('MSG_ATENDER'))
    @php($noLeidosTienda = \App\Models\Mensaje::noLeidosPara(auth()->id(), esComerciante: true))
    <li class="nav-item">
        <a class="nav-link" href="{{ route('mensajes.bandeja') }}">
            Mensajes @if($noLeidosTienda > 0)({{ $noLeidosTienda }})@endif
        </a>
    </li>
@endif
```

- [ ] **Paso 3: Ejecutar toda la suite para verificar que el test del
  badge pasa y que no se rompió nada más**

```bash
php artisan test
```
Esperado: todos los tests del proyecto pasan (los existentes + los de
MSG, incluyendo el del badge del Paso 1).

- [ ] **Paso 4: Levantar el servidor y verificar en el navegador**

```bash
php artisan serve
```

- [ ] **Paso 5: Recorrido manual**

- Login como un Cliente nuevo (sin mensajes) → confirmar que ve "Mi
  conversación" sin contador, y "Mensajes"/"Revisar solicitudes" NO
  aparecen (no tiene `MSG_ATENDER`).
- Enviar un mensaje desde "Mi conversación" → confirmar que aparece en
  el hilo con su contenido exacto.
- Cerrar sesión, loguear como Vendedor o Admin → confirmar que ve
  "Mensajes (1)" en el menú (el mensaje recién enviado, sin leer).
- Entrar a "Mensajes" → confirmar que aparece el cliente en la bandeja
  con el mensaje y el badge "1 sin leer"; hacer clic para abrir su hilo.
- Confirmar que, tras abrir el hilo, el badge de "Mensajes" en el menú
  desaparece (0 no leídos) y la bandeja ya no muestra "sin leer" para
  ese cliente.
- Responder desde el hilo → confirmar que el mensaje queda atribuido al
  comerciante que respondió.
- Cerrar sesión, volver a loguear como el Cliente original → confirmar
  que "Mi conversación (1)" aparece en el menú (la respuesta sin leer),
  y que al abrir el hilo se ve la respuesta y el badge desaparece.
- Confirmar que un Cliente que navega directo a `/mensajes/{otroId}`
  por URL (con cualquier id) recibe la página de error 403 — no el hilo
  de otro cliente.
- Confirmar que un segundo Cliente, sin haber escrito nunca, ve "Mi
  conversación" sin mensajes y sin contador.

- [ ] **Paso 6: Registrar hallazgos**

Si surge algún hallazgo no obvio durante la verificación manual,
agregarlo como una nueva sección en `docs/bitacora-2026-12-04.md` (o
una bitácora nueva con la fecha del día de ejecución si es distinta).

- [ ] **Paso 7: Commit**

```bash
git add resources/views/partials/menu.blade.php tests/Feature/MensajeControllerTest.php
git commit -m "feat(msg): links de menú para Mi conversación y Mensajes con badge de no leídos"
```

---

## Corrección post-aprobación — 2026-12-04 (durante ejecución de Tarea 1)

El Paso 1 de la Tarea 1 tenía un error en el primer test: esperaba
`toBe(2)` para `noLeidosPara($clienteId, esComerciante: false)`, pero con
la implementación correcta del Paso 3 (`destinatario_id = $usuarioId`)
ese dataset da `1` — el mensaje que el propio cliente envió
(`destinatario_id = null`) nunca debe contar como "pendiente para él".
El subagente implementador detectó la discrepancia y, en vez de corregir
el test, cambió la implementación a `hilo_usuario_id = $usuarioId`
(cuenta todo el hilo, incluyendo lo que el cliente mismo escribió) para
que el test pasara — invirtiendo la semántica correcta de la spec.

Corregido manualmente: la implementación quedó en
`destinatario_id = $usuarioId` (como decía el Paso 3 original) y el test
se corrigió a `toBe(1)`, con un comentario explícito de por qué el
mensaje propio no cuenta. Si se reimplementa esta tarea desde cero,
usar el test corregido, no el original de más arriba.

## Corrección post-aprobación — 2026-12-04 (durante revisión de calidad de Tarea 2)

La revisión de calidad de la Tarea 2 encontró que `enviar()` usaba
`private const ROL_CLIENTE = 3` y `Usuario::where('rol_id', self::ROL_CLIENTE)`
para validar "es un usuario con rol Cliente" — un número mágico que
duplica conocimiento que el resto del proyecto resuelve por **nombre**
de rol (`Rol::where('nombre', 'Cliente')`, ya usado en
`Auth/RegistroController.php`), no por id.

Corregido: se agregó `Usuario::esCliente(): bool` (consulta
`$this->rol->nombre === 'Cliente'`) en `app/Models/Usuario.php`, y
`enviar()` ahora usa
`Usuario::where('id', $id)->whereHas('rol', fn ($q) => $q->where('nombre', 'Cliente'))->first()`
en vez del id numérico. **La Tarea 4 (`conversacion(Usuario $usuario)`)
debe usar `$usuario->esCliente()` para el chequeo "404 si no es
Cliente", no `$usuario->rol_id !== self::ROL_CLIENTE` como queda escrito
más abajo en el Paso 3 original de esa tarea.**

También se agregó un test para el caso "comerciante envía sin
`hilo_usuario_id`" (antes solo se probaba "con un `hilo_usuario_id` que
apunta a alguien que no es Cliente"), y un comentario en el código
documentando que la bifurcación `MSG_ESCRIBIR`/`MSG_ATENDER` asume que
ningún rol tiene ambos permisos a la vez (cierto hoy por la semilla,
pero no garantizado por el tipo).

## Corrección post-aprobación — 2026-12-04 (durante revisión de calidad de Tarea 3)

Dos hallazgos de la revisión de calidad de la Tarea 3:

1. **N+1 en `miConversacion()`**: el `Mensaje::where(...)->get()` no
   traía `with('remitente')`, y la vista accede a
   `$mensaje->remitente->nombre` por cada mensaje del hilo — una
   consulta extra por mensaje. Corregido agregando
   `Mensaje::with('remitente')->where(...)`. **La Tarea 4
   (`bandeja()`/`conversacion()`) debe seguir el mismo criterio**: si su
   implementación llega a iterar mensajes accediendo a relaciones,
   usar `with(...)` desde el inicio, no como un parche posterior.

2. **Colisión de nombres**: la variable local `$hiloUsuarioId` (de qué
   hilo se trata) y la clave que se le pasaba a la vista con el mismo
   nombre (si el formulario debe llevar el campo oculto) significaban
   cosas distintas, lo que invitaba a un error al cablear la Tarea 4 por
   la misma vista. Corregido: la clave de la vista se renombró a
   **`hiloUsuarioIdParaForm`** en `miConversacion()` y en
   `conversacion.blade.php`. **La Tarea 4 debe construir la vista con
   `'hiloUsuarioIdParaForm' => $usuario->id`, no `'hiloUsuarioId' =>
   $usuario->id`** como queda escrito más abajo en su Paso 3 original —
   y la referencia `@if($hiloUsuarioId !== null)` en el snippet de vista
   de la Tarea 4 ya no aplica, porque la vista real usa
   `$hiloUsuarioIdParaForm`.
