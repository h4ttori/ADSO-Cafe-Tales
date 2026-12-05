# INS — Insignias — Plan de Implementación

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Implementar el módulo de Insignias completo: modelo `SolicitudInsignia`, solicitar/enviar con bloqueo de duplicado, "mi solicitud" con historial, revisar/resolver (aprobar/rechazar) con actualización de `usuarios.insignia_barista`, cerrando el ciclo que OPI dejó pendiente ("Barista verificado").

**Architecture:** Un único `InsigniaController` bajo `zona:cliente`. Sin tablas nuevas — `solicitudes_insignia` ya existe desde el esqueleto inicial del proyecto, con una columna generada + índice único que implementa "una sola solicitud pendiente por usuario" a nivel de base de datos. `resolver()` usa el conteo de filas afectadas de un `UPDATE ... WHERE estado='pendiente'` para detectar doble resolución, en vez de locks explícitos.

**Tech Stack:** Laravel 12, Pest, Bootstrap 5.3.9 (ya instalado).

**Spec de referencia:** `docs/superpowers/specs/2026-12-04-ins-insignias-design.md`

---

## Mapa de archivos

### Nuevos
| Archivo | Responsabilidad |
|---|---|
| `app/Models/SolicitudInsignia.php` | Modelo con relaciones `usuario()`/`revisor()` |
| `app/Http/Controllers/InsigniaController.php` | `solicitar`/`enviar`/`miSolicitud`/`revisar`/`resolver` |
| `resources/views/insignia/solicitar.blade.php` | Formulario de `motivo` |
| `resources/views/insignia/mi-solicitud.blade.php` | Estado actual + historial del Cliente |
| `resources/views/insignia/revisar.blade.php` | Bandeja de pendientes para el Admin |
| `tests/Feature/InsigniaControllerTest.php` | Tests de las 5 acciones |

### Modificados
| Archivo | Qué cambia |
|---|---|
| `routes/web.php` | Nuevo bloque `zona:cliente` con las 5 rutas de insignia |
| `resources/views/partials/menu.blade.php` | Links "Solicitar insignia"/"Mi solicitud" (`INS_SOLICITAR`) y "Revisar solicitudes" (`INS_APROBAR`), justo después del bloque de OPI |

### Sin cambios (decisión explícita de la spec)
- `database/seeders/RolesPermisosSeeder.php` — `INS_SOLICITAR`/`INS_APROBAR` ya existen y ya están asignados correctamente.
- `database/migrations/2026_11_27_000019_create_solicitudes_insignia_table.php` — la tabla ya existía desde el esqueleto inicial; no se crea ninguna migración nueva.
- `app/Http/Controllers/OpinionController.php` y `app/Http/Controllers/CatalogoController.php` — no se tocan, solo se verifica en la Tarea 5 que la ficha pública ya muestra "Barista verificado" para un usuario recién aprobado (el JOIN con `usuarios.insignia_barista` ya existe desde OPI).

---

## Convenciones verificadas del proyecto (para evitar suposiciones incorrectas)

- Login de pruebas admin: `admin@cafesigev.com` / `CafeSigev2026!` (rol_id 1, tiene `INS_APROBAR`, NO tiene `INS_SOLICITAR`). No hay Vendedor (rol_id 2) ni Cliente (rol_id 3) sembrado por defecto — se crean inline en cada test.
- `INS_SOLICITAR` es solo del rol Cliente; `INS_APROBAR` es solo del rol Admin; Vendedor no tiene ninguno de los dos (verificado en `RolesPermisosSeeder.php`).
- `zona:cliente` (`ZonaAcceso`) permite los tres roles (Administrador, Vendedor, Cliente) — mismo patrón ya usado por OPI.
- No existe middleware `permiso:` — el guard siempre es `$this->requierePermiso('CODIGO')` dentro del método del controlador.
- `usuarios.insignia_barista` es `BOOLEAN NOT NULL DEFAULT FALSE`, ya existe — no se toca la migración.
- La tabla `solicitudes_insignia` tiene una columna generada `usuario_pendiente` (vale `usuario_id` mientras `estado='pendiente'`, `NULL` en cuanto se resuelve) con un `UNIQUE KEY uq_solicitud_pendiente` sobre ella — es la red de seguridad real contra una condición de carrera de doble envío. El modelo `SolicitudInsignia` **no** debe incluir `usuario_pendiente` en su `$fillable` (es un detalle de la tabla, no del dominio, y MySQL la calcula sola).
- No hay un patrón previo en este proyecto para capturar violaciones de índice único — se escribe nuevo en este plan: `try { ... insertGetId/create ... } catch (\Illuminate\Database\QueryException $e) { if ($e->getCode() === '23000') { ...manejar... } throw $e; }`.
- Pest helper functions declaradas a nivel de archivo son globales en toda la suite — este plan usa `crearProductoParaOpinion`... no, usa nombres nuevos (`loginComoClienteInsignia`, `crearSolicitudInsignia`) que no colisionan con los ya usados en `tests/Feature/OpinionControllerTest.php`.

---

## Tarea 1: Modelo `SolicitudInsignia`

**Files:**
- Create: `app/Models/SolicitudInsignia.php`

- [ ] **Paso 1: Crear el modelo**

```php
<?php
// app/Models/SolicitudInsignia.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SolicitudInsignia extends Model
{
    protected $table = 'solicitudes_insignia';
    public $timestamps = false;
    protected $fillable = [
        'usuario_id', 'motivo', 'estado',
        'revisado_por', 'fecha_resolucion', 'observacion',
    ];
    protected $casts = [
        'fecha_solicitud'  => 'datetime',
        'fecha_resolucion' => 'datetime',
    ];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class);
    }

    public function revisor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'revisado_por');
    }
}
```

- [ ] **Paso 2: Verificar que el modelo mapea la tabla existente**

```bash
php artisan tinker --execute="echo App\Models\SolicitudInsignia::count();"
```
Esperado: imprime `0` sin errores (confirma que la tabla existe y el modelo
apunta correctamente, sin tocar la migración).

- [ ] **Paso 3: Commit**

```bash
git add app/Models/SolicitudInsignia.php
git commit -m "feat(ins): add SolicitudInsignia model (tabla ya existía desde el esqueleto)"
```

---

## Tarea 2: `InsigniaController` — solicitar y enviar

**Files:**
- Create: `app/Http/Controllers/InsigniaController.php`
- Create: `resources/views/insignia/solicitar.blade.php`
- Modify: `routes/web.php`
- Create: `tests/Feature/InsigniaControllerTest.php`

- [ ] **Paso 1: Escribir los tests que fallan**

```php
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
```

- [ ] **Paso 2: Ejecutar — debe fallar (rutas no existen)**

```bash
php artisan test tests/Feature/InsigniaControllerTest.php --stop-on-failure
```
Esperado: `FAIL` — 404 por ruta inexistente.

- [ ] **Paso 3: Agregar rutas en `routes/web.php`**

Agregar el `use` del controlador en orden alfabético (antes de
`InventarioController`):

```php
use App\Http\Controllers\InsigniaController;
```

Agregar el bloque de rutas después del bloque `// OPI — Catálogo público y
Opiniones (zona:cliente)` y antes del bloque de `PerfilClienteController`:

```php
// INS — Insignias (zona:cliente)
Route::middleware(['auth', 'zona:cliente'])->group(function () {
    Route::get('insignia/solicitar', [InsigniaController::class, 'solicitar'])->name('insignia.solicitar');
    Route::post('insignia/solicitar', [InsigniaController::class, 'enviar'])->name('insignia.enviar');
    Route::get('mi-solicitud', [InsigniaController::class, 'miSolicitud'])->name('insignia.mi-solicitud');
    Route::get('insignia/revisar', [InsigniaController::class, 'revisar'])->name('insignia.revisar');
    Route::post('insignia/{solicitud}/resolver', [InsigniaController::class, 'resolver'])->name('insignia.resolver');
});
```

- [ ] **Paso 4: Crear `InsigniaController` con `solicitar`/`enviar` reales y stubs 501**

```php
<?php
// app/Http/Controllers/InsigniaController.php
namespace App\Http\Controllers;

use App\Models\SolicitudInsignia;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class InsigniaController extends Controller
{
    public function solicitar(): View|RedirectResponse
    {
        $this->requierePermiso('INS_SOLICITAR');

        if ($this->yaNoPuedeSolicitar()) {
            return redirect()->route('insignia.mi-solicitud')
                ->with('error', 'Ya tienes una solicitud pendiente o ya cuentas con la insignia de barista.');
        }

        return view('insignia.solicitar');
    }

    public function enviar(Request $request): RedirectResponse
    {
        $this->requierePermiso('INS_SOLICITAR');

        if ($this->yaNoPuedeSolicitar()) {
            return redirect()->route('insignia.mi-solicitud')
                ->with('error', 'Ya tienes una solicitud pendiente o ya cuentas con la insignia de barista.');
        }

        $datos = $request->validate([
            'motivo' => ['required', 'string', 'min:20', 'max:1000'],
        ]);

        try {
            SolicitudInsignia::create([
                'usuario_id' => Auth::id(),
                'motivo' => $datos['motivo'],
                'estado' => 'pendiente',
            ]);
        } catch (QueryException $e) {
            if ($e->getCode() === '23000') {
                // Condición de carrera: el índice único uq_solicitud_pendiente
                // chocó pese a la validación previa (dos envíos casi simultáneos).
                return redirect()->route('insignia.mi-solicitud')
                    ->with('error', 'Ya tienes una solicitud pendiente o ya cuentas con la insignia de barista.');
            }
            throw $e;
        }

        return redirect()->route('insignia.mi-solicitud')->with('exito', 'Tu solicitud fue enviada.');
    }

    private function yaNoPuedeSolicitar(): bool
    {
        $tieneInsignia = (bool) DB::table('usuarios')->where('id', Auth::id())->value('insignia_barista');
        $tienePendiente = SolicitudInsignia::where('usuario_id', Auth::id())
            ->where('estado', 'pendiente')
            ->exists();

        return $tieneInsignia || $tienePendiente;
    }

    public function miSolicitud(): View { abort(501); }
    public function revisar(): View { abort(501); }
    public function resolver(Request $request, SolicitudInsignia $solicitud): RedirectResponse { abort(501); }
}
```

Agregar el import que falta al inicio del archivo:

```php
use Illuminate\Support\Facades\DB;
```

- [ ] **Paso 5: Crear `resources/views/insignia/solicitar.blade.php`**

```blade
{{-- resources/views/insignia/solicitar.blade.php --}}
@extends('layouts.app')
@section('titulo', 'Solicitar insignia de barista')
@section('contenido')
<div class="container py-4" style="max-width:560px">
    <h1 class="h4 mb-4">Solicitar insignia de barista</h1>

    <form method="POST" action="{{ route('insignia.enviar') }}">
        @csrf
        <div class="mb-3">
            <label for="motivo" class="form-label">Cuéntanos tu experiencia</label>
            <textarea name="motivo" id="motivo" rows="5" minlength="20" maxlength="1000"
                      class="form-control @error('motivo') is-invalid @enderror"
                      required>{{ old('motivo') }}</textarea>
            @error('motivo')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <button type="submit" class="btn btn-primary">Enviar solicitud</button>
        <a href="{{ route('insignia.mi-solicitud') }}" class="btn btn-outline-secondary">Cancelar</a>
    </form>
</div>
@endsection
```

- [ ] **Paso 6: Ejecutar tests — deben pasar**

```bash
php artisan test tests/Feature/InsigniaControllerTest.php
```
Esperado: 7 tests, `PASS`.

- [ ] **Paso 7: Commit**

```bash
git add app/Http/Controllers/InsigniaController.php resources/views/insignia/solicitar.blade.php routes/web.php tests/Feature/InsigniaControllerTest.php
git commit -m "feat(ins): solicitar/enviar con bloqueo de duplicado y manejo de condición de carrera"
```

---

## Tarea 3: `InsigniaController` — mi solicitud

**Files:**
- Modify: `app/Http/Controllers/InsigniaController.php`
- Modify: `tests/Feature/InsigniaControllerTest.php`
- Create: `resources/views/insignia/mi-solicitud.blade.php`

- [ ] **Paso 1: Agregar tests**

```php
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
```

- [ ] **Paso 2: Ejecutar — debe fallar (501)**

```bash
php artisan test tests/Feature/InsigniaControllerTest.php --filter="mi-solicitud"
```
Esperado: `FAIL`.

- [ ] **Paso 3: Implementar `miSolicitud`**

Reemplazar el stub:

```php
public function miSolicitud(): View
{
    $this->requierePermiso('INS_SOLICITAR');

    $solicitudes = SolicitudInsignia::where('usuario_id', Auth::id())
        ->orderByDesc('fecha_solicitud')
        ->get();

    return view('insignia.mi-solicitud', compact('solicitudes'));
}
```

- [ ] **Paso 4: Crear `resources/views/insignia/mi-solicitud.blade.php`**

```blade
{{-- resources/views/insignia/mi-solicitud.blade.php --}}
@extends('layouts.app')
@section('titulo', 'Mi solicitud de insignia')
@section('contenido')
<div class="container py-4" style="max-width:640px">
    <h1 class="h4 mb-4">Mi solicitud de insignia</h1>

    @if(session('exito'))
        <div class="alert alert-success">{{ session('exito') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-warning">{{ session('error') }}</div>
    @endif

    @if($solicitudes->isEmpty())
        <p class="text-muted">Todavía no has solicitado la insignia de barista.</p>
        <a href="{{ route('insignia.solicitar') }}" class="btn btn-primary btn-sm">Solicitar insignia</a>
    @else
        @unless($solicitudes->contains(fn ($s) => in_array($s->estado, ['pendiente', 'aprobada'])))
            <a href="{{ route('insignia.solicitar') }}" class="btn btn-primary btn-sm mb-3">Solicitar de nuevo</a>
        @endunless

        <table class="table table-sm table-bordered">
            <thead class="table-light">
                <tr><th>Fecha</th><th>Motivo</th><th>Estado</th><th>Observación</th></tr>
            </thead>
            <tbody>
                @foreach($solicitudes as $solicitud)
                <tr>
                    <td>{{ $solicitud->fecha_solicitud->format('d/m/Y') }}</td>
                    <td>{{ $solicitud->motivo }}</td>
                    <td>
                        <span class="badge {{ match($solicitud->estado) {
                            'aprobada' => 'bg-success',
                            'rechazada' => 'bg-danger',
                            default => 'bg-secondary',
                        } }}">
                            {{ $solicitud->estado }}
                        </span>
                    </td>
                    <td>{{ $solicitud->observacion }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
@endsection
```

- [ ] **Paso 5: Ejecutar tests — deben pasar**

```bash
php artisan test tests/Feature/InsigniaControllerTest.php
```
Esperado: todos pasan.

- [ ] **Paso 6: Commit**

```bash
git add app/Http/Controllers/InsigniaController.php resources/views/insignia/mi-solicitud.blade.php tests/Feature/InsigniaControllerTest.php
git commit -m "feat(ins): mi-solicitud con historial completo del usuario"
```

---

## Tarea 4: `InsigniaController` — revisar y resolver

**Files:**
- Modify: `app/Http/Controllers/InsigniaController.php`
- Modify: `tests/Feature/InsigniaControllerTest.php`
- Create: `resources/views/insignia/revisar.blade.php`

- [ ] **Paso 1: Agregar tests**

```php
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

    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $response = $this->get(route('insignia.revisar'))->assertOk();
    $response->assertSee('Solicitud pendiente visible en la bandeja.');
    $response->assertDontSee('Solicitud ya resuelta, no debe aparecer en la bandeja.');
});

it('resolver con accion=aprobar aprueba la solicitud y marca insignia_barista', function () {
    $clienteId = loginComoClienteInsignia();
    $solicitudId = crearSolicitudInsignia($clienteId);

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

    loginComoClienteInsignia('intruso.insignia@test.com');

    $this->post(route('insignia.resolver', $solicitudId), [
        'accion' => 'aprobar',
    ])->assertForbidden();
});
```

- [ ] **Paso 2: Ejecutar — deben fallar (501)**

```bash
php artisan test tests/Feature/InsigniaControllerTest.php --filter="revisar|resolver"
```
Esperado: `FAIL`.

- [ ] **Paso 3: Implementar `revisar` y `resolver`**

```php
public function revisar(): View
{
    $this->requierePermiso('INS_APROBAR');

    $solicitudes = SolicitudInsignia::with('usuario')
        ->where('estado', 'pendiente')
        ->orderBy('fecha_solicitud')
        ->get();

    return view('insignia.revisar', compact('solicitudes'));
}

public function resolver(Request $request, SolicitudInsignia $solicitud): RedirectResponse
{
    $this->requierePermiso('INS_APROBAR');

    $datos = $request->validate([
        'accion' => ['required', 'in:aprobar,rechazar'],
        'observacion' => ['nullable', 'string', 'max:500'],
    ]);

    $nuevoEstado = $datos['accion'] === 'aprobar' ? 'aprobada' : 'rechazada';

    DB::transaction(function () use ($solicitud, $nuevoEstado, $datos) {
        $filasActualizadas = SolicitudInsignia::where('id', $solicitud->id)
            ->where('estado', 'pendiente')
            ->update([
                'estado' => $nuevoEstado,
                'revisado_por' => Auth::id(),
                'fecha_resolucion' => now(),
                'observacion' => $datos['observacion'] ?? null,
            ]);

        abort_if($filasActualizadas === 0, 422, 'Esta solicitud ya fue resuelta por otro administrador.');

        if ($nuevoEstado === 'aprobada') {
            DB::table('usuarios')->where('id', $solicitud->usuario_id)->update(['insignia_barista' => true]);
        }
    });

    return redirect()->route('insignia.revisar')->with('exito', 'Solicitud resuelta.');
}
```

- [ ] **Paso 4: Crear `resources/views/insignia/revisar.blade.php`**

```blade
{{-- resources/views/insignia/revisar.blade.php --}}
@extends('layouts.app')
@section('titulo', 'Revisar solicitudes de insignia')
@section('contenido')
<div class="container py-4">
    <h1 class="h4 mb-4">Revisar solicitudes de insignia</h1>

    @if(session('exito'))
        <div class="alert alert-success">{{ session('exito') }}</div>
    @endif

    @if($solicitudes->isEmpty())
        <p class="text-muted">No hay solicitudes pendientes.</p>
    @else
        @foreach($solicitudes as $solicitud)
        <div class="card mb-3">
            <div class="card-body">
                <h6 class="card-title">{{ $solicitud->usuario->nombre }}</h6>
                <p class="text-muted" style="font-size:.85rem">{{ $solicitud->fecha_solicitud->format('d/m/Y') }}</p>
                <p>{{ $solicitud->motivo }}</p>

                <form method="POST" action="{{ route('insignia.resolver', $solicitud) }}" class="row g-2">
                    @csrf
                    <div class="col-12">
                        <textarea name="observacion" class="form-control form-control-sm" rows="2"
                                  placeholder="Observación (opcional)" maxlength="500"></textarea>
                    </div>
                    <div class="col-auto">
                        <button type="submit" name="accion" value="aprobar" class="btn btn-success btn-sm">Aprobar</button>
                    </div>
                    <div class="col-auto">
                        <button type="submit" name="accion" value="rechazar" class="btn btn-outline-danger btn-sm">Rechazar</button>
                    </div>
                </form>
            </div>
        </div>
        @endforeach
    @endif
</div>
@endsection
```

- [ ] **Paso 5: Ejecutar tests — deben pasar**

```bash
php artisan test tests/Feature/InsigniaControllerTest.php
```
Esperado: todos pasan.

- [ ] **Paso 6: Commit**

```bash
git add app/Http/Controllers/InsigniaController.php resources/views/insignia/revisar.blade.php tests/Feature/InsigniaControllerTest.php
git commit -m "feat(ins): revisar/resolver con transacción y actualización de insignia_barista"
```

---

## Tarea 5: Menú y verificación manual en navegador

**Files:**
- Modify: `resources/views/partials/menu.blade.php`

- [ ] **Paso 1: Agregar links en `menu.blade.php`**

Agregar justo después del bloque de OPI (el `@endif` que cierra el link de
"Moderación de opiniones", gateado por `OPI_MODERAR`) y antes del bloque de
"Reportes":

```blade
@if (\App\Support\Autorizacion::tienePermiso('INS_SOLICITAR'))
    <li class="nav-item"><a class="nav-link" href="{{ route('insignia.solicitar') }}">Solicitar insignia</a></li>
    <li class="nav-item"><a class="nav-link" href="{{ route('insignia.mi-solicitud') }}">Mi solicitud</a></li>
@endif
@if (\App\Support\Autorizacion::tienePermiso('INS_APROBAR'))
    <li class="nav-item"><a class="nav-link" href="{{ route('insignia.revisar') }}">Revisar solicitudes</a></li>
@endif
```

- [ ] **Paso 2: Ejecutar toda la suite para verificar que no se rompió nada**

```bash
php artisan test
```
Esperado: todos los tests del proyecto pasan (los existentes + los de INS).

- [ ] **Paso 3: Levantar el servidor y verificar en el navegador**

```bash
php artisan serve
```

- [ ] **Paso 4: Recorrido manual**

- Login como admin → confirmar que NO aparecen "Solicitar insignia" ni "Mi
  solicitud" (admin no tiene `INS_SOLICITAR`), pero sí "Revisar solicitudes".
- Cerrar sesión, crear/loguear un Cliente → confirmar que ve "Solicitar
  insignia" y "Mi solicitud", pero no "Revisar solicitudes".
- Ir a `/insignia/solicitar`, enviar un motivo válido → confirmar
  redirección a "Mi solicitud" mostrando el estado "pendiente".
- Intentar entrar de nuevo a `/insignia/solicitar` → confirmar redirección
  automática a "Mi solicitud" con el mensaje de bloqueo.
- Loguear como admin, ir a "Revisar solicitudes" → confirmar que aparece la
  solicitud del Cliente. Aprobarla con una observación.
- Volver a loguear como ese Cliente → confirmar que "Mi solicitud" ahora
  muestra "aprobada" con la observación del admin.
- **Cerrar el ciclo con OPI:** con ese mismo Cliente, ir a `/catalogo`,
  entrar a la ficha de cualquier producto, publicar una opinión (requiere
  `OPI_PUBLICAR` — si el Cliente no la tiene, usar/crear uno que la tenga,
  o el mismo si el seeder se la da). Confirmar que la ficha pública ahora
  muestra el badge "Barista verificado" junto a esa opinión — era el
  hallazgo de contexto que motivó este módulo: antes de INS, esa bandera
  era inalcanzable.
- Confirmar que un segundo Cliente sin solicitud ve "Mi solicitud" con el
  estado vacío y el botón "Solicitar insignia".
- Confirmar que un Cliente navegando directo a `/insignia/revisar` por URL
  recibe 403.

- [ ] **Paso 5: Registrar hallazgos**

Si surge algún hallazgo no obvio durante la verificación manual, agregarlo
como una nueva sección en `docs/bitacora-2026-12-04.md` (o una bitácora
nueva con la fecha del día de ejecución si es distinta).
