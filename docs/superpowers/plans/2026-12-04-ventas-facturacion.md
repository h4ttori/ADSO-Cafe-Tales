# FAC + VTA — Facturación y Ventas — Plan de Implementación

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Implementar el ciclo completo de venta: configuración de empresa/resolución (FAC), catálogo de productos con carrito de sesión PHP, transacción de facturación con control de concurrencia, factura imprimible, listado y anulación de ventas, y vista del cliente `/mis-compras`.

**Architecture:** Dos controladores (`FacturacionController`, `VentaController`) más un layout separado para la factura imprimible. El carrito vive en sesión PHP; las acciones de agregar/quitar son POST→redirect (sin AJAX). La transacción de `facturar()` usa `SELECT … FOR UPDATE` sobre la resolución como punto de serialización. El catálogo usa Bootstrap modal nativo (Bootstrap 5 ya instalado) para el carrito; la búsqueda/filtro de productos es un GET server-side. No se requiere instalar Alpine.js.

**Tech Stack:** Laravel 12, Pest, Bootstrap 5.3.9 (ya instalado), PHP session, DB::transaction con lockForUpdate().

---

## Mapa de archivos

### Nuevos
| Archivo | Responsabilidad |
|---|---|
| `app/Models/Empresa.php` | Singleton de empresa (fila_unica), `obtener()` static |
| `app/Models/Resolucion.php` | Resolución activa por vendedor; getters de estado y consecutivos |
| `app/Models/Venta.php` | Venta con relaciones y `getNumeroFacturaAttribute()` |
| `app/Models/DetalleVenta.php` | Renglón de factura |
| `app/Http/Controllers/FacturacionController.php` | empresa (GET/POST) + resoluciones (index/crear/guardar/toggle) |
| `app/Http/Controllers/VentaController.php` | nueva/agregar/quitar/lotes/facturar/index/factura/anular/misCompras |
| `resources/views/layouts/factura.blade.php` | Layout sin nav (sólo header y `@yield('contenido')`) |
| `resources/views/facturacion/empresa.blade.php` | Formulario de datos de empresa |
| `resources/views/facturacion/resoluciones/index.blade.php` | Listado de resoluciones del vendedor logueado |
| `resources/views/facturacion/resoluciones/crear.blade.php` | Formulario nueva resolución |
| `resources/views/ventas/nueva.blade.php` | Catálogo de productos + modal carrito Bootstrap |
| `resources/views/ventas/lotes.blade.php` | Modal (parcial) para elegir lote cuando hay varios |
| `resources/views/ventas/factura.blade.php` | Factura imprimible en layout factura |
| `resources/views/ventas/index.blade.php` | Listado de ventas (propias o todas) |
| `resources/views/ventas/mis-compras.blade.php` | Historial de compras del cliente |
| `tests/Feature/FacturacionControllerTest.php` | Tests empresa + resoluciones |
| `tests/Feature/VentaControllerTest.php` | Tests carrito, facturar(), listar, anular, mis-compras |

### Modificados
| Archivo | Qué cambia |
|---|---|
| `routes/web.php` | Bloque FAC (zona:personal, permiso:EMP_ADMINISTRAR/RES_ADMINISTRAR) + bloque VTA (zona:personal, VTA_*) + ruta /mis-compras (zona:cliente) |
| `resources/views/partials/menu.blade.php` | Links para EMP_ADMINISTRAR y RES_ADMINISTRAR en el menú de personal |

---

## Tarea 1: Modelos

**Files:**
- Create: `app/Models/Empresa.php`
- Create: `app/Models/Resolucion.php`
- Create: `app/Models/Venta.php`
- Create: `app/Models/DetalleVenta.php`

- [ ] **Paso 1: Crear `Empresa`**

```php
<?php
// app/Models/Empresa.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Empresa extends Model
{
    protected $table = 'empresa';
    public $timestamps = false;
    protected $fillable = [
        'nombre', 'nit', 'direccion', 'telefono', 'correo',
        'ciudad', 'departamento',
    ];

    public static function obtener(): ?static
    {
        return static::where('fila_unica', 1)->first();
    }
}
```

- [ ] **Paso 2: Crear `Resolucion`**

```php
<?php
// app/Models/Resolucion.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Resolucion extends Model
{
    protected $table = 'resoluciones_facturacion';
    public $timestamps = false;
    protected $fillable = [
        'numero', 'vendedor_id', 'prefijo',
        'rango_desde', 'rango_hasta', 'consecutivo_actual',
        'fecha_desde', 'fecha_hasta', 'estado',
    ];
    protected $casts = [
        'fecha_desde' => 'date',
        'fecha_hasta' => 'date',
    ];

    public function vendedor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'vendedor_id');
    }

    public function getDisponiblesAttribute(): int
    {
        return $this->rango_hasta - $this->consecutivo_actual;
    }

    public function estaVigente(): bool
    {
        $hoy = now()->startOfDay();
        return $this->fecha_desde->lte($hoy) && $this->fecha_hasta->gte($hoy);
    }

    public function estaAgotada(): bool
    {
        return $this->consecutivo_actual >= $this->rango_hasta;
    }

    public function estaUtilizable(): bool
    {
        return $this->estado === 'activa'
            && $this->estaVigente()
            && !$this->estaAgotada();
    }
}
```

- [ ] **Paso 3: Crear `Venta`**

```php
<?php
// app/Models/Venta.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Venta extends Model
{
    protected $table = 'ventas';
    public $timestamps = false;
    protected $fillable = [
        'cliente_id', 'usuario_id', 'resolucion_id',
        'prefijo', 'consecutivo', 'fecha',
        'subtotal', 'total_iva', 'total',
        'medio_pago', 'estado', 'motivo_anulacion',
    ];
    protected $casts = [
        'fecha' => 'datetime',
    ];

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class);
    }

    public function resolucion(): BelongsTo
    {
        return $this->belongsTo(Resolucion::class);
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleVenta::class);
    }

    public function getNumeroFacturaAttribute(): string
    {
        return $this->prefijo . '-' . str_pad($this->consecutivo, 5, '0', STR_PAD_LEFT);
    }
}
```

- [ ] **Paso 4: Crear `DetalleVenta`**

```php
<?php
// app/Models/DetalleVenta.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetalleVenta extends Model
{
    protected $table = 'detalle_ventas';
    public $timestamps = false;
    protected $fillable = [
        'venta_id', 'producto_id', 'lote_id',
        'cantidad', 'precio_unitario', 'porcentaje_iva',
        'base_gravable', 'valor_iva', 'subtotal',
    ];

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    public function lote(): BelongsTo
    {
        return $this->belongsTo(Lote::class);
    }
}
```

- [ ] **Paso 5: Commit**

```bash
git add app/Models/Empresa.php app/Models/Resolucion.php app/Models/Venta.php app/Models/DetalleVenta.php
git commit -m "feat(fac-vta): add Empresa, Resolucion, Venta, DetalleVenta models"
```

---

## Tarea 2: FAC — Empresa (GET/POST /facturacion/empresa)

**Files:**
- Create: `tests/Feature/FacturacionControllerTest.php`
- Create: `app/Http/Controllers/FacturacionController.php`
- Modify: `routes/web.php`
- Create: `resources/views/facturacion/empresa.blade.php`

- [ ] **Paso 1: Escribir el test que falla**

```php
<?php
// tests/Feature/FacturacionControllerTest.php
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    $this->post('/login', ['email' => 'admin@cafetales.com', 'password' => 'password']);
});

it('admin puede ver el formulario de empresa vacío', function () {
    $this->get('/facturacion/empresa')
        ->assertOk()
        ->assertSee('Datos de la empresa');
});

it('admin puede guardar empresa nueva', function () {
    $this->post('/facturacion/empresa', [
        'nombre'      => 'Finca El Vergel S.A.S',
        'nit'         => '900123456-1',
        'direccion'   => 'Calle 10 # 5-20',
        'telefono'    => '3101234567',
        'correo'      => 'info@vergel.co',
        'ciudad'      => 'Manizales',
        'departamento' => 'Caldas',
    ])->assertRedirect('/facturacion/empresa');

    expect(DB::table('empresa')->count())->toBe(1);
});

it('admin puede actualizar empresa existente (sigue siendo una fila)', function () {
    DB::table('empresa')->insert([
        'fila_unica' => 1, 'nombre' => 'Viejo', 'nit' => '0',
        'direccion' => '-', 'telefono' => '0', 'correo' => 'x@x.co',
        'ciudad' => 'x', 'departamento' => 'x',
    ]);

    $this->post('/facturacion/empresa', [
        'nombre'      => 'Nuevo Nombre',
        'nit'         => '900999999-9',
        'direccion'   => 'Carrera 1',
        'telefono'    => '3009999999',
        'correo'      => 'nuevo@co.co',
        'ciudad'      => 'Bogotá',
        'departamento' => 'Cundinamarca',
    ])->assertRedirect('/facturacion/empresa');

    expect(DB::table('empresa')->count())->toBe(1);
    expect(DB::table('empresa')->first()->nombre)->toBe('Nuevo Nombre');
});

it('vendedor sin permiso EMP_ADMINISTRAR ve 403', function () {
    $this->post('/login', ['email' => 'vendedor@cafetales.com', 'password' => 'password']);
    $this->get('/facturacion/empresa')->assertForbidden();
});
```

- [ ] **Paso 2: Ejecutar — debe fallar (ruta no existe)**

```bash
php artisan test tests/Feature/FacturacionControllerTest.php --stop-on-failure
```
Esperado: `FAIL` — route not found.

- [ ] **Paso 3: Agregar rutas FAC en `routes/web.php`**

Dentro del bloque `zona:personal` existente, añadir un nuevo grupo al final:

```php
// FAC — Facturación
Route::middleware(['auth', 'zona:personal'])->prefix('facturacion')->name('facturacion.')->group(function () {
    Route::middleware('permiso:EMP_ADMINISTRAR')->group(function () {
        Route::get('empresa', [\App\Http\Controllers\FacturacionController::class, 'empresa'])->name('empresa');
        Route::post('empresa', [\App\Http\Controllers\FacturacionController::class, 'guardarEmpresa'])->name('empresa.guardar');
    });

    Route::middleware('permiso:RES_ADMINISTRAR')->group(function () {
        Route::get('resoluciones', [\App\Http\Controllers\FacturacionController::class, 'resoluciones'])->name('resoluciones.index');
        Route::get('resoluciones/crear', [\App\Http\Controllers\FacturacionController::class, 'crearResolucion'])->name('resoluciones.crear');
        Route::post('resoluciones', [\App\Http\Controllers\FacturacionController::class, 'guardarResolucion'])->name('resoluciones.guardar');
        Route::post('resoluciones/{resolucion}/estado', [\App\Http\Controllers\FacturacionController::class, 'toggleEstadoResolucion'])->name('resoluciones.estado');
    });
});
```

- [ ] **Paso 4: Crear `FacturacionController` con sólo `empresa` y `guardarEmpresa`**

```php
<?php
// app/Http/Controllers/FacturacionController.php
namespace App\Http\Controllers;

use App\Models\Empresa;
use App\Models\Resolucion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class FacturacionController extends Controller
{
    public function empresa(): View
    {
        $this->requierePermiso('EMP_ADMINISTRAR');
        return view('facturacion.empresa', ['empresa' => Empresa::obtener()]);
    }

    public function guardarEmpresa(Request $request): RedirectResponse
    {
        $this->requierePermiso('EMP_ADMINISTRAR');

        $datos = $request->validate([
            'nombre'       => ['required', 'string', 'max:255'],
            'nit'          => ['required', 'string', 'max:30'],
            'direccion'    => ['required', 'string', 'max:255'],
            'telefono'     => ['required', 'string', 'max:20'],
            'correo'       => ['required', 'email', 'max:255'],
            'ciudad'       => ['required', 'string', 'max:100'],
            'departamento' => ['required', 'string', 'max:100'],
        ]);

        $empresa = Empresa::obtener() ?? new Empresa(['fila_unica' => 1]);
        $empresa->fill($datos)->save();

        return redirect()->route('facturacion.empresa')->with('exito', 'Datos de empresa guardados.');
    }

    // resoluciones — se completan en Tarea 3
    public function resoluciones(): View { abort(501); }
    public function crearResolucion(): View { abort(501); }
    public function guardarResolucion(Request $request): RedirectResponse { abort(501); }
    public function toggleEstadoResolucion(Request $request, Resolucion $resolucion): RedirectResponse { abort(501); }
}
```

- [ ] **Paso 5: Crear `resources/views/facturacion/empresa.blade.php`**

```blade
{{-- resources/views/facturacion/empresa.blade.php --}}
@extends('layouts.app')
@section('titulo', 'Datos de la empresa')
@section('contenido')
<div class="container py-4" style="max-width:640px">
    <h1 class="h4 mb-4">Datos de la empresa</h1>

    @if(session('exito'))
        <div class="alert alert-success">{{ session('exito') }}</div>
    @endif

    <form method="POST" action="{{ route('facturacion.empresa.guardar') }}">
        @csrf
        <div class="mb-3">
            <label class="form-label">Nombre / Razón social</label>
            <input type="text" name="nombre" class="form-control @error('nombre') is-invalid @enderror"
                   value="{{ old('nombre', $empresa?->nombre) }}" required>
            @error('nombre')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label class="form-label">NIT</label>
            <input type="text" name="nit" class="form-control @error('nit') is-invalid @enderror"
                   value="{{ old('nit', $empresa?->nit) }}" required>
            @error('nit')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label class="form-label">Dirección</label>
            <input type="text" name="direccion" class="form-control @error('direccion') is-invalid @enderror"
                   value="{{ old('direccion', $empresa?->direccion) }}" required>
            @error('direccion')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="row">
            <div class="col mb-3">
                <label class="form-label">Teléfono</label>
                <input type="text" name="telefono" class="form-control @error('telefono') is-invalid @enderror"
                       value="{{ old('telefono', $empresa?->telefono) }}" required>
                @error('telefono')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col mb-3">
                <label class="form-label">Correo</label>
                <input type="email" name="correo" class="form-control @error('correo') is-invalid @enderror"
                       value="{{ old('correo', $empresa?->correo) }}" required>
                @error('correo')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="row">
            <div class="col mb-3">
                <label class="form-label">Ciudad</label>
                <input type="text" name="ciudad" class="form-control @error('ciudad') is-invalid @enderror"
                       value="{{ old('ciudad', $empresa?->ciudad) }}" required>
                @error('ciudad')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col mb-3">
                <label class="form-label">Departamento</label>
                <input type="text" name="departamento" class="form-control @error('departamento') is-invalid @enderror"
                       value="{{ old('departamento', $empresa?->departamento) }}" required>
                @error('departamento')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Guardar</button>
    </form>
</div>
@endsection
```

- [ ] **Paso 6: Ejecutar test — debe pasar**

```bash
php artisan test tests/Feature/FacturacionControllerTest.php --filter="empresa"
```
Esperado: 4 tests, `PASS`.

- [ ] **Paso 7: Commit**

```bash
git add routes/web.php app/Http/Controllers/FacturacionController.php resources/views/facturacion/empresa.blade.php tests/Feature/FacturacionControllerTest.php
git commit -m "feat(fac): empresa form GET/POST with EMP_ADMINISTRAR guard"
```

---

## Tarea 3: FAC — Resoluciones (index / crear / guardar / toggle estado)

**Files:**
- Modify: `app/Http/Controllers/FacturacionController.php`
- Modify: `tests/Feature/FacturacionControllerTest.php`
- Create: `resources/views/facturacion/resoluciones/index.blade.php`
- Create: `resources/views/facturacion/resoluciones/crear.blade.php`

- [ ] **Paso 1: Agregar tests de resoluciones**

Añadir al final de `tests/Feature/FacturacionControllerTest.php`:

```php
// ── Resoluciones ──────────────────────────────────────────
it('admin puede ver listado de resoluciones', function () {
    $this->get('/facturacion/resoluciones')->assertOk()->assertSee('Resoluciones');
});

it('admin puede crear resolución válida', function () {
    $vendedorId = DB::table('usuarios')->where('email', 'admin@cafetales.com')->value('id');

    $this->post('/facturacion/resoluciones', [
        'numero'      => 'RES-001',
        'prefijo'     => 'FE',
        'rango_desde' => 1,
        'rango_hasta' => 1000,
        'fecha_desde' => '2026-01-01',
        'fecha_hasta' => '2026-12-31',
    ])->assertRedirect('/facturacion/resoluciones');

    expect(DB::table('resoluciones_facturacion')
        ->where('numero', 'RES-001')
        ->where('vendedor_id', $vendedorId)
        ->where('consecutivo_actual', 0)
        ->exists()
    )->toBeTrue();
});

it('no se puede crear resolución con rango_hasta menor que rango_desde', function () {
    $this->post('/facturacion/resoluciones', [
        'numero'      => 'RES-002',
        'prefijo'     => 'FE',
        'rango_desde' => 500,
        'rango_hasta' => 100,
        'fecha_desde' => '2026-01-01',
        'fecha_hasta' => '2026-12-31',
    ])->assertSessionHasErrors('rango_hasta');
});

it('admin puede activar/desactivar resolución', function () {
    $id = DB::table('resoluciones_facturacion')->insertGetId([
        'numero' => 'RES-TGL', 'vendedor_id' => DB::table('usuarios')
            ->where('email', 'admin@cafetales.com')->value('id'),
        'prefijo' => 'FE', 'rango_desde' => 1, 'rango_hasta' => 100,
        'consecutivo_actual' => 0, 'fecha_desde' => '2026-01-01',
        'fecha_hasta' => '2026-12-31', 'estado' => 'activa',
    ]);

    $this->post("/facturacion/resoluciones/{$id}/estado")
        ->assertRedirect('/facturacion/resoluciones');

    expect(DB::table('resoluciones_facturacion')->find($id)->estado)->toBe('inactiva');
});
```

- [ ] **Paso 2: Ejecutar — deben fallar (métodos retornan 501)**

```bash
php artisan test tests/Feature/FacturacionControllerTest.php --filter="resoluc"
```
Esperado: `FAIL`.

- [ ] **Paso 3: Implementar métodos en `FacturacionController`**

Reemplazar los 4 métodos stub con:

```php
public function resoluciones(): View
{
    $this->requierePermiso('RES_ADMINISTRAR');
    $resoluciones = Resolucion::where('vendedor_id', Auth::id())
        ->orderByDesc('id')
        ->get();
    return view('facturacion.resoluciones.index', compact('resoluciones'));
}

public function crearResolucion(): View
{
    $this->requierePermiso('RES_ADMINISTRAR');
    return view('facturacion.resoluciones.crear');
}

public function guardarResolucion(Request $request): RedirectResponse
{
    $this->requierePermiso('RES_ADMINISTRAR');

    $datos = $request->validate([
        'numero'      => ['required', 'string', 'max:50', 'unique:resoluciones_facturacion,numero'],
        'prefijo'     => ['required', 'string', 'max:10'],
        'rango_desde' => ['required', 'integer', 'min:1'],
        'rango_hasta' => ['required', 'integer', 'min:1', 'gte:rango_desde'],
        'fecha_desde' => ['required', 'date'],
        'fecha_hasta' => ['required', 'date', 'after_or_equal:fecha_desde'],
    ]);

    Resolucion::create([
        ...$datos,
        'vendedor_id'       => Auth::id(),
        'consecutivo_actual' => $datos['rango_desde'] - 1,
        'estado'            => 'activa',
    ]);

    return redirect()->route('facturacion.resoluciones.index')
        ->with('exito', 'Resolución creada.');
}

public function toggleEstadoResolucion(Request $request, Resolucion $resolucion): RedirectResponse
{
    $this->requierePermiso('RES_ADMINISTRAR');
    $this->autorizarPropietario($resolucion->vendedor_id, 'EMP_ADMINISTRAR');

    $resolucion->estado = $resolucion->estado === 'activa' ? 'inactiva' : 'activa';
    $resolucion->save();

    return redirect()->route('facturacion.resoluciones.index')
        ->with('exito', 'Estado de resolución actualizado.');
}
```

- [ ] **Paso 4: Crear `resources/views/facturacion/resoluciones/index.blade.php`**

```blade
{{-- resources/views/facturacion/resoluciones/index.blade.php --}}
@extends('layouts.app')
@section('titulo', 'Resoluciones de facturación')
@section('contenido')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h4 mb-0">Resoluciones de facturación</h1>
        <a href="{{ route('facturacion.resoluciones.crear') }}" class="btn btn-primary btn-sm">Nueva resolución</a>
    </div>

    @if(session('exito'))
        <div class="alert alert-success">{{ session('exito') }}</div>
    @endif

    @if($resoluciones->isEmpty())
        <p class="text-muted">No hay resoluciones registradas.</p>
    @else
        <table class="table table-sm table-bordered">
            <thead class="table-light">
                <tr>
                    <th>Número</th><th>Prefijo</th><th>Rango</th>
                    <th>Usados / Disponibles</th><th>Vigencia</th>
                    <th>Estado</th><th></th>
                </tr>
            </thead>
            <tbody>
                @foreach($resoluciones as $res)
                <tr>
                    <td>{{ $res->numero }}</td>
                    <td><code>{{ $res->prefijo }}</code></td>
                    <td>{{ $res->rango_desde }} – {{ $res->rango_hasta }}</td>
                    <td>{{ $res->consecutivo_actual - $res->rango_desde + 1 }} / {{ $res->disponibles }}</td>
                    <td>{{ $res->fecha_desde->format('d/m/Y') }} – {{ $res->fecha_hasta->format('d/m/Y') }}</td>
                    <td>
                        <span class="badge {{ $res->estado === 'activa' ? 'bg-success' : 'bg-secondary' }}">
                            {{ $res->estado }}
                        </span>
                        @if(!$res->estaVigente()) <span class="badge bg-warning text-dark">vencida</span> @endif
                        @if($res->estaAgotada()) <span class="badge bg-danger">agotada</span> @endif
                    </td>
                    <td>
                        <form method="POST" action="{{ route('facturacion.resoluciones.estado', $res) }}">
                            @csrf
                            <button type="submit" class="btn btn-outline-secondary btn-sm">
                                {{ $res->estado === 'activa' ? 'Desactivar' : 'Activar' }}
                            </button>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
@endsection
```

- [ ] **Paso 5: Crear `resources/views/facturacion/resoluciones/crear.blade.php`**

```blade
{{-- resources/views/facturacion/resoluciones/crear.blade.php --}}
@extends('layouts.app')
@section('titulo', 'Nueva resolución')
@section('contenido')
<div class="container py-4" style="max-width:580px">
    <h1 class="h4 mb-4">Nueva resolución de facturación</h1>

    <form method="POST" action="{{ route('facturacion.resoluciones.guardar') }}">
        @csrf
        <div class="mb-3">
            <label class="form-label">Número de resolución DIAN</label>
            <input type="text" name="numero" class="form-control @error('numero') is-invalid @enderror"
                   value="{{ old('numero') }}" required>
            @error('numero')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label class="form-label">Prefijo</label>
            <input type="text" name="prefijo" class="form-control @error('prefijo') is-invalid @enderror"
                   value="{{ old('prefijo', 'FE') }}" required maxlength="10">
            @error('prefijo')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="row">
            <div class="col mb-3">
                <label class="form-label">Rango desde</label>
                <input type="number" name="rango_desde" min="1"
                       class="form-control @error('rango_desde') is-invalid @enderror"
                       value="{{ old('rango_desde', 1) }}" required>
                @error('rango_desde')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col mb-3">
                <label class="form-label">Rango hasta</label>
                <input type="number" name="rango_hasta" min="1"
                       class="form-control @error('rango_hasta') is-invalid @enderror"
                       value="{{ old('rango_hasta') }}" required>
                @error('rango_hasta')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="row">
            <div class="col mb-3">
                <label class="form-label">Fecha desde</label>
                <input type="date" name="fecha_desde"
                       class="form-control @error('fecha_desde') is-invalid @enderror"
                       value="{{ old('fecha_desde') }}" required>
                @error('fecha_desde')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col mb-3">
                <label class="form-label">Fecha hasta</label>
                <input type="date" name="fecha_hasta"
                       class="form-control @error('fecha_hasta') is-invalid @enderror"
                       value="{{ old('fecha_hasta') }}" required>
                @error('fecha_hasta')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">Crear resolución</button>
            <a href="{{ route('facturacion.resoluciones.index') }}" class="btn btn-outline-secondary">Cancelar</a>
        </div>
    </form>
</div>
@endsection
```

- [ ] **Paso 6: Ejecutar todos los tests de FAC**

```bash
php artisan test tests/Feature/FacturacionControllerTest.php
```
Esperado: todos pasan.

- [ ] **Paso 7: Commit**

```bash
git add app/Http/Controllers/FacturacionController.php resources/views/facturacion/ tests/Feature/FacturacionControllerTest.php
git commit -m "feat(fac): resoluciones index/crear/guardar/toggle con tests"
```

---

## Tarea 4: FAC — Links en el menú

**Files:**
- Modify: `resources/views/partials/menu.blade.php`

- [ ] **Paso 1: Agregar links FAC en `menu.blade.php`**

Buscar el bloque del menú de personal (donde está el link de Inventario, Productos, etc.) y agregar después del bloque de Inventario:

```blade
@if (\App\Support\Autorizacion::tienePermiso('EMP_ADMINISTRAR'))
<li class="nav-item"><a class="nav-link" href="{{ route('facturacion.empresa') }}">Empresa</a></li>
@endif
@if (\App\Support\Autorizacion::tienePermiso('RES_ADMINISTRAR'))
<li class="nav-item"><a class="nav-link" href="{{ route('facturacion.resoluciones.index') }}">Resoluciones</a></li>
@endif
```

- [ ] **Paso 2: Verificar manualmente en el navegador**

```bash
php artisan serve
```
Abrir http://localhost:8000, login como admin — verificar que "Empresa" y "Resoluciones" aparecen en el menú.

- [ ] **Paso 3: Commit**

```bash
git add resources/views/partials/menu.blade.php
git commit -m "feat(fac): add Empresa and Resoluciones nav links"
```

---

## Tarea 5: VTA — Rutas y controlador esqueleto

**Files:**
- Create: `app/Http/Controllers/VentaController.php`
- Modify: `routes/web.php`
- Create: `tests/Feature/VentaControllerTest.php` (esqueleto)

- [ ] **Paso 1: Agregar rutas VTA en `routes/web.php`**

```php
// VTA — Ventas (zona:personal)
Route::middleware(['auth', 'zona:personal'])->group(function () {
    // IMPORTANTE: rutas específicas ANTES que {venta}
    Route::get('ventas/nueva', [\App\Http\Controllers\VentaController::class, 'nueva'])->name('ventas.nueva');
    Route::post('ventas/carrito/agregar', [\App\Http\Controllers\VentaController::class, 'agregarAlCarrito'])->name('ventas.carrito.agregar');
    Route::post('ventas/carrito/quitar', [\App\Http\Controllers\VentaController::class, 'quitarDelCarrito'])->name('ventas.carrito.quitar');
    Route::get('ventas/lotes/{producto}', [\App\Http\Controllers\VentaController::class, 'lotesDeProducto'])->name('ventas.lotes');
    Route::post('ventas/facturar', [\App\Http\Controllers\VentaController::class, 'facturar'])->name('ventas.facturar');
    Route::get('ventas', [\App\Http\Controllers\VentaController::class, 'index'])->name('ventas.index');
    Route::get('ventas/{venta}/factura', [\App\Http\Controllers\VentaController::class, 'factura'])->name('ventas.factura');
    Route::post('ventas/{venta}/anular', [\App\Http\Controllers\VentaController::class, 'anular'])->name('ventas.anular');
});

// /mis-compras (zona:cliente)
Route::middleware(['auth', 'zona:cliente'])->group(function () {
    Route::get('mis-compras', [\App\Http\Controllers\VentaController::class, 'misCompras'])->name('mis-compras.index');
});
```

- [ ] **Paso 2: Crear `VentaController` con stubs**

```php
<?php
// app/Http/Controllers/VentaController.php
namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Lote;
use App\Models\Producto;
use App\Models\Venta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class VentaController extends Controller
{
    public function nueva(Request $request): View
    {
        $this->requierePermiso('VTA_REGISTRAR');

        $buscar     = $request->input('buscar');
        $categoriaId = $request->input('categoria_id');

        $productos = Producto::where('vendedor_id', Auth::id())
            ->where('estado', 'activo')
            ->whereHas('lotes', fn($q) => $q
                ->where('estado', 'activo')
                ->where('fecha_vencimiento', '>=', today())
                ->where('cantidad_disponible', '>', 0)
            )
            ->when($buscar, fn($q) => $q->where('nombre', 'like', "%{$buscar}%"))
            ->when($categoriaId, fn($q) => $q->where('categoria_id', $categoriaId))
            ->with(['categoria', 'lotes' => fn($q) => $q
                ->where('estado', 'activo')
                ->where('fecha_vencimiento', '>=', today())
                ->where('cantidad_disponible', '>', 0)
                ->orderBy('fecha_vencimiento')
            ])
            ->get();

        $categorias = \App\Models\Categoria::orderBy('nombre')->get();
        $clientes   = Cliente::orderBy('nombre')->get();
        $carrito    = session('carrito', []);

        return view('ventas.nueva', compact('productos', 'categorias', 'clientes', 'carrito', 'buscar', 'categoriaId'));
    }

    public function agregarAlCarrito(Request $request): RedirectResponse
    {
        $this->requierePermiso('VTA_REGISTRAR');

        $datos = $request->validate([
            'lote_id'  => ['required', 'integer', 'exists:lotes,id'],
            'cantidad' => ['required', 'integer', 'min:1'],
        ]);

        $lote = Lote::where('id', $datos['lote_id'])
            ->where('estado', 'activo')
            ->where('fecha_vencimiento', '>=', today())
            ->firstOrFail();

        abort_if($datos['cantidad'] > $lote->cantidad_disponible, 422, 'Stock insuficiente.');

        $carrito = session('carrito', []);
        $key = $datos['lote_id'];

        $carrito[$key] = [
            'lote_id'          => $lote->id,
            'producto_id'      => $lote->producto_id,
            'nombre_producto'  => $lote->producto->nombre,
            'codigo_lote'      => $lote->codigo,
            'fecha_vencimiento' => $lote->fecha_vencimiento->toDateString(),
            'precio_unitario'  => (float) $lote->producto->precio_venta,
            'porcentaje_iva'   => (float) $lote->producto->porcentaje_iva,
            'cantidad'         => $datos['cantidad'],
        ];

        session(['carrito' => $carrito]);

        return redirect()->route('ventas.nueva', ['buscar' => $request->input('buscar'), 'categoria_id' => $request->input('categoria_id')]);
    }

    public function quitarDelCarrito(Request $request): RedirectResponse
    {
        $this->requierePermiso('VTA_REGISTRAR');

        $loteId = $request->validate(['lote_id' => ['required', 'integer']])['lote_id'];

        $carrito = session('carrito', []);
        unset($carrito[$loteId]);
        session(['carrito' => $carrito]);

        return redirect()->route('ventas.nueva');
    }

    public function lotesDeProducto(Producto $producto): View
    {
        $this->requierePermiso('VTA_REGISTRAR');
        $this->autorizarPropietario($producto->vendedor_id, 'VTA_CONSULTAR_TODAS');

        $lotes = Lote::where('producto_id', $producto->id)
            ->where('estado', 'activo')
            ->where('fecha_vencimiento', '>=', today())
            ->where('cantidad_disponible', '>', 0)
            ->orderBy('fecha_vencimiento')
            ->get();

        return view('ventas.lotes', compact('producto', 'lotes'));
    }

    public function facturar(Request $request): RedirectResponse { abort(501); }
    public function index(Request $request): View { abort(501); }
    public function factura(Venta $venta): View { abort(501); }
    public function anular(Request $request, Venta $venta): RedirectResponse { abort(501); }
    public function misCompras(): View { abort(501); }
}
```

- [ ] **Paso 3: Escribir tests del catálogo y carrito**

```php
<?php
// tests/Feature/VentaControllerTest.php
use App\Models\Lote;
use App\Models\Producto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    $this->post('/login', ['email' => 'vendedor@cafetales.com', 'password' => 'password']);
});

function crearProductoConLote(array $overrideProducto = [], array $overrideLote = []): array
{
    $vendedorId = DB::table('usuarios')->where('email', 'vendedor@cafetales.com')->value('id');
    $categoriaId = DB::table('categorias')->first()->id;

    $productoId = DB::table('productos')->insertGetId(array_merge([
        'codigo'              => 'TEST-' . uniqid(),
        'nombre'              => 'Café Test',
        'descripcion'         => 'desc',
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
    ], $overrideProducto));

    $loteId = DB::table('lotes')->insertGetId(array_merge([
        'codigo'              => 'LOTE-' . uniqid(),
        'producto_id'         => $productoId,
        'cantidad_inicial'    => 20,
        'cantidad_disponible' => 20,
        'fecha_entrada'       => now()->toDateString(),
        'fecha_vencimiento'   => now()->addYear()->toDateString(),
        'precio_compra_lote'  => 20000,
        'estado'              => 'activo',
    ], $overrideLote));

    return compact('productoId', 'loteId');
}

it('vendedor puede ver el catálogo de ventas', function () {
    $this->get('/ventas/nueva')->assertOk()->assertSee('Registrar venta');
});

it('vendedor puede agregar producto al carrito', function () {
    ['loteId' => $loteId] = crearProductoConLote();

    $this->post('/ventas/carrito/agregar', ['lote_id' => $loteId, 'cantidad' => 2])
        ->assertRedirect();

    expect(session('carrito'))->toHaveKey($loteId);
    expect(session('carrito')[$loteId]['cantidad'])->toBe(2);
});

it('no se puede agregar más cantidad que el stock disponible', function () {
    ['loteId' => $loteId] = crearProductoConLote([], ['cantidad_disponible' => 5]);

    $this->post('/ventas/carrito/agregar', ['lote_id' => $loteId, 'cantidad' => 10])
        ->assertStatus(422);
});

it('vendedor puede quitar producto del carrito', function () {
    ['loteId' => $loteId] = crearProductoConLote();
    session(['carrito' => [$loteId => ['lote_id' => $loteId, 'cantidad' => 1]]]);

    $this->post('/ventas/carrito/quitar', ['lote_id' => $loteId])
        ->assertRedirect();

    expect(session('carrito'))->not->toHaveKey($loteId);
});

it('no se puede agregar lote vencido', function () {
    ['loteId' => $loteId] = crearProductoConLote([], [
        'fecha_vencimiento' => now()->subDay()->toDateString(),
    ]);

    $this->post('/ventas/carrito/agregar', ['lote_id' => $loteId, 'cantidad' => 1])
        ->assertStatus(404);
});

it('cliente no puede ver el catálogo de ventas (zona:personal)', function () {
    $this->post('/login', ['email' => 'cliente@cafetales.com', 'password' => 'password']);
    $this->get('/ventas/nueva')->assertRedirect();
});
```

- [ ] **Paso 4: Ejecutar tests**

```bash
php artisan test tests/Feature/VentaControllerTest.php
```
Esperado: todos pasan.

- [ ] **Paso 5: Crear `resources/views/ventas/lotes.blade.php`**

```blade
{{-- resources/views/ventas/lotes.blade.php --}}
@extends('layouts.app')
@section('titulo', 'Elegir lote — ' . $producto->nombre)
@section('contenido')
<div class="container py-4" style="max-width:640px">
    <h1 class="h4 mb-4">Elegir lote: {{ $producto->nombre }}</h1>

    <table class="table table-sm table-bordered">
        <thead class="table-light">
            <tr><th>Código</th><th>Disponible</th><th>Vence</th><th>Precio</th><th></th></tr>
        </thead>
        <tbody>
            @foreach($lotes as $lote)
            <tr>
                <td><code>{{ $lote->codigo }}</code></td>
                <td>{{ $lote->cantidad_disponible }} {{ $producto->unidad_medida }}</td>
                <td>{{ $lote->fecha_vencimiento->format('d/m/Y') }}</td>
                <td>${{ number_format($producto->precio_venta, 0, ',', '.') }}</td>
                <td>
                    <form method="POST" action="{{ route('ventas.carrito.agregar') }}">
                        @csrf
                        <input type="hidden" name="lote_id" value="{{ $lote->id }}">
                        <div class="input-group input-group-sm">
                            <input type="number" name="cantidad" value="1" min="1"
                                   max="{{ $lote->cantidad_disponible }}" class="form-control" style="width:70px">
                            <button type="submit" class="btn btn-success btn-sm">+ Agregar</button>
                        </div>
                    </form>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
    <a href="{{ route('ventas.nueva') }}" class="btn btn-outline-secondary btn-sm">← Volver al catálogo</a>
</div>
@endsection
```

- [ ] **Paso 6: Commit**

```bash
git add routes/web.php app/Http/Controllers/VentaController.php resources/views/ventas/lotes.blade.php tests/Feature/VentaControllerTest.php
git commit -m "feat(vta): routes, VentaController skeleton, carrito agregar/quitar con tests"
```

---

## Tarea 6: VTA — Vista del catálogo `ventas/nueva.blade.php`

**Files:**
- Create: `resources/views/ventas/nueva.blade.php`

La vista usa Bootstrap 5 modal nativo (ya instalado). No requiere Alpine.js. El carrito se muestra en un modal estándar. El hover del botón usa Bootstrap Popover.

- [ ] **Paso 1: Crear la vista**

```blade
{{-- resources/views/ventas/nueva.blade.php --}}
@extends('layouts.app')
@section('titulo', 'Registrar venta')
@section('contenido')
<div class="container-fluid py-3">

    {{-- Barra superior: título + botón carrito --}}
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">Registrar venta</h1>

        @php
            $totalCarrito = collect($carrito)->sum(fn($i) => $i['precio_unitario'] * $i['cantidad']);
            $cantidadItems = count($carrito);
        @endphp

        <button type="button"
                class="btn btn-success d-flex align-items-center gap-2"
                data-bs-toggle="modal" data-bs-target="#modalCarrito"
                data-bs-toggle-tooltip
                title="Base: ${{ number_format(collect($carrito)->sum(fn($i) => round($i['precio_unitario']*$i['cantidad']/(1+$i['porcentaje_iva']/100),2)), 0, ',', '.') }} | IVA: ... | Total: ${{ number_format($totalCarrito, 0, ',', '.') }}">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
                <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
            </svg>
            Ver carrito
            <span class="badge bg-white text-success rounded-pill">{{ $cantidadItems }}</span>
        </button>
    </div>

    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    {{-- Búsqueda y filtro --}}
    <form method="GET" action="{{ route('ventas.nueva') }}" class="d-flex gap-2 mb-4">
        <input type="text" name="buscar" value="{{ $buscar }}"
               class="form-control" placeholder="Buscar café..." style="max-width:300px">
        <select name="categoria_id" class="form-select" style="max-width:200px">
            <option value="">Todas las categorías</option>
            @foreach($categorias as $cat)
                <option value="{{ $cat->id }}" {{ $categoriaId == $cat->id ? 'selected' : '' }}>{{ $cat->nombre }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-outline-secondary">Filtrar</button>
        @if($buscar || $categoriaId)
            <a href="{{ route('ventas.nueva') }}" class="btn btn-outline-danger">✕</a>
        @endif
    </form>

    {{-- Tarjetas de productos --}}
    @if($productos->isEmpty())
        <p class="text-muted">No hay productos disponibles con los filtros actuales.</p>
    @else
        <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3">
            @foreach($productos as $producto)
                @php
                    $enCarrito = collect($carrito)->where('producto_id', $producto->id)->first();
                    $lotesActivos = $producto->lotes;
                    $loteUnico = $lotesActivos->count() === 1 ? $lotesActivos->first() : null;
                @endphp
                <div class="col">
                    <div class="card h-100 {{ $enCarrito ? 'border-success border-2' : '' }}">
                        {{-- Imagen del producto --}}
                        @if($producto->imagen)
                            <img src="{{ asset('storage/' . $producto->imagen) }}"
                                 class="card-img-top" style="height:120px;object-fit:cover"
                                 alt="{{ $producto->nombre }}">
                        @else
                            <div class="card-img-top d-flex align-items-center justify-content-center bg-light"
                                 style="height:120px;font-size:2rem;">☕</div>
                        @endif

                        <div class="card-body p-2">
                            <h6 class="card-title mb-1" style="font-size:.85rem">{{ $producto->nombre }}</h6>
                            <p class="text-muted mb-2" style="font-size:.75rem">
                                {{ $producto->categoria->nombre }}
                                · {{ $lotesActivos->sum('cantidad_disponible') }} {{ $producto->unidad_medida }} disp.
                                @if($lotesActivos->count() > 1)
                                    · <strong>{{ $lotesActivos->count() }} lotes</strong>
                                @endif
                            </p>
                            <p class="mb-2 fw-bold text-success" style="font-size:.9rem">
                                ${{ number_format($producto->precio_venta, 0, ',', '.') }}/{{ $producto->unidad_medida }}
                            </p>

                            @if($enCarrito)
                                <div class="d-flex align-items-center gap-1">
                                    <form method="POST" action="{{ route('ventas.carrito.quitar') }}">
                                        @csrf
                                        <input type="hidden" name="lote_id" value="{{ $enCarrito['lote_id'] }}">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">✕ Quitar</button>
                                    </form>
                                    <span class="badge bg-success">× {{ $enCarrito['cantidad'] }}</span>
                                </div>
                            @elseif($loteUnico)
                                <form method="POST" action="{{ route('ventas.carrito.agregar') }}">
                                    @csrf
                                    <input type="hidden" name="lote_id" value="{{ $loteUnico->id }}">
                                    <div class="input-group input-group-sm">
                                        <input type="number" name="cantidad" value="1" min="1"
                                               max="{{ $loteUnico->cantidad_disponible }}"
                                               class="form-control" style="width:60px">
                                        <button type="submit" class="btn btn-success btn-sm">+ Agregar</button>
                                    </div>
                                </form>
                            @else
                                <a href="{{ route('ventas.lotes', $producto) }}" class="btn btn-outline-success btn-sm w-100">
                                    Elegir lote ({{ $lotesActivos->count() }})
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

{{-- Modal Carrito (Bootstrap 5 nativo) --}}
<div class="modal fade" id="modalCarrito" tabindex="-1" aria-labelledby="modalCarritoLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalCarritoLabel">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="me-2">
                        <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
                        <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
                    </svg>
                    Carrito de venta
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                @if(empty($carrito))
                    <p class="text-muted text-center py-3">El carrito está vacío.</p>
                @else
                    <table class="table table-sm table-bordered mb-3">
                        <thead class="table-light">
                            <tr>
                                <th>Café / Lote</th><th class="text-center">Cant.</th>
                                <th class="text-end">Precio</th><th class="text-end">Base</th>
                                <th class="text-end">IVA</th><th class="text-end">Subtotal</th><th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @php $totalBase = 0; $totalIva = 0; $totalVenta = 0; @endphp
                            @foreach($carrito as $item)
                                @php
                                    $subtotal = round($item['precio_unitario'] * $item['cantidad'], 2);
                                    $base = round($subtotal / (1 + $item['porcentaje_iva'] / 100), 2, PHP_ROUND_HALF_UP);
                                    $iva  = round($subtotal - $base, 2);
                                    $totalBase += $base;
                                    $totalIva  += $iva;
                                    $totalVenta += $subtotal;
                                @endphp
                                <tr>
                                    <td>
                                        <strong>{{ $item['nombre_producto'] }}</strong><br>
                                        <small class="text-muted">{{ $item['codigo_lote'] }} · vence {{ $item['fecha_vencimiento'] }}</small>
                                    </td>
                                    <td class="text-center">{{ $item['cantidad'] }}</td>
                                    <td class="text-end">${{ number_format($item['precio_unitario'], 0, ',', '.') }}</td>
                                    <td class="text-end">${{ number_format($base, 0, ',', '.') }}</td>
                                    <td class="text-end">${{ number_format($iva, 0, ',', '.') }}</td>
                                    <td class="text-end fw-bold">${{ number_format($subtotal, 0, ',', '.') }}</td>
                                    <td class="text-center">
                                        <form method="POST" action="{{ route('ventas.carrito.quitar') }}">
                                            @csrf
                                            <input type="hidden" name="lote_id" value="{{ $item['lote_id'] }}">
                                            <button type="submit" class="btn btn-link btn-sm text-danger p-0">✕</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <form method="POST" action="{{ route('ventas.facturar') }}">
                        @csrf
                        <div class="row align-items-end">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Cliente</label>
                                    <select name="cliente_id" class="form-select" required>
                                        <option value="">— Seleccione —</option>
                                        @foreach($clientes as $cl)
                                            <option value="{{ $cl->id }}">{{ $cl->nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Medio de pago</label>
                                    <select name="medio_pago" class="form-select" required>
                                        <option value="efectivo">Efectivo</option>
                                        <option value="tarjeta">Tarjeta</option>
                                        <option value="transferencia">Transferencia</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6 text-end">
                                <div class="text-muted small mb-1">Base gravable: <strong>${{ number_format($totalBase, 0, ',', '.') }}</strong></div>
                                <div class="text-muted small mb-2">IVA: <strong>${{ number_format($totalIva, 0, ',', '.') }}</strong></div>
                                <div class="fs-4 fw-bold mb-3">Total: ${{ number_format($totalVenta, 0, ',', '.') }}</div>
                                <button type="submit" class="btn btn-success btn-lg">Facturar →</button>
                            </div>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
// Inicializar Bootstrap Popover en el botón del carrito para el hover
document.addEventListener('DOMContentLoaded', function () {
    const btn = document.querySelector('[data-bs-toggle-tooltip]');
    if (btn) {
        new bootstrap.Popover(btn, { trigger: 'hover focus', html: false });
    }
});
</script>
@endpush
@endsection
```

- [ ] **Paso 2: Verificar que el layout tenga `@stack('scripts')`**

Revisar `resources/views/layouts/app.blade.php`. Si no tiene `@stack('scripts')` antes del `</body>`, agregarlo.

- [ ] **Paso 3: Verificar manualmente en navegador**

```bash
php artisan serve
```
Ir a http://localhost:8000/ventas/nueva como vendedor. Verificar tarjetas, agregar producto, abrir modal carrito.

- [ ] **Paso 4: Commit**

```bash
git add resources/views/ventas/nueva.blade.php
git commit -m "feat(vta): catálogo de ventas con modal carrito Bootstrap nativo"
```

---

## Tarea 7: VTA — `facturar()` transacción

**Files:**
- Modify: `app/Http/Controllers/VentaController.php`
- Modify: `tests/Feature/VentaControllerTest.php`

- [ ] **Paso 1: Agregar tests de `facturar()`**

Añadir al final de `VentaControllerTest.php`:

```php
// ── facturar() ────────────────────────────────────────────
function crearResolucionParaVendedor(): int
{
    $vendedorId = DB::table('usuarios')->where('email', 'vendedor@cafetales.com')->value('id');
    return DB::table('resoluciones_facturacion')->insertGetId([
        'numero'              => 'RES-TEST-' . uniqid(),
        'vendedor_id'         => $vendedorId,
        'prefijo'             => 'FE',
        'rango_desde'         => 1,
        'rango_hasta'         => 1000,
        'consecutivo_actual'  => 0,
        'fecha_desde'         => now()->subDay()->toDateString(),
        'fecha_hasta'         => now()->addYear()->toDateString(),
        'estado'              => 'activa',
    ]);
}

it('facturar crea venta y descuenta stock', function () {
    ['loteId' => $loteId, 'productoId' => $productoId] = crearProductoConLote([], ['cantidad_disponible' => 10]);
    crearResolucionParaVendedor();

    $clienteId = DB::table('clientes')->insertGetId([
        'nombre' => 'Cliente Test', 'identificacion' => '99999', 'tipo_identificacion' => 'CC',
        'email' => null, 'telefono' => null, 'direccion' => null,
    ]);

    session(['carrito' => [
        $loteId => [
            'lote_id' => $loteId, 'producto_id' => $productoId,
            'nombre_producto' => 'Café Test', 'codigo_lote' => 'L-01',
            'fecha_vencimiento' => now()->addYear()->toDateString(),
            'precio_unitario' => 48000.00, 'porcentaje_iva' => 19.0,
            'cantidad' => 2,
        ],
    ]]);

    $this->post('/ventas/facturar', [
        'cliente_id' => $clienteId,
        'medio_pago' => 'efectivo',
    ])->assertRedirect();

    expect(DB::table('ventas')->count())->toBe(1);
    expect(DB::table('detalle_ventas')->count())->toBe(1);
    expect(DB::table('movimientos_inventario')->where('tipo', 'salida')->count())->toBe(1);
    expect(DB::table('lotes')->where('id', $loteId)->value('cantidad_disponible'))->toBe(8);
    expect(DB::table('resoluciones_facturacion')->value('consecutivo_actual'))->toBe(1);
    expect(session('carrito'))->toBeEmpty();
});

it('facturar falla si el carrito está vacío', function () {
    $clienteId = DB::table('clientes')->insertGetId([
        'nombre' => 'C', 'identificacion' => '1', 'tipo_identificacion' => 'CC',
        'email' => null, 'telefono' => null, 'direccion' => null,
    ]);
    session(['carrito' => []]);

    $this->post('/ventas/facturar', ['cliente_id' => $clienteId, 'medio_pago' => 'efectivo'])
        ->assertStatus(422);
});

it('facturar falla sin resolución activa del vendedor', function () {
    ['loteId' => $loteId, 'productoId' => $productoId] = crearProductoConLote();
    $clienteId = DB::table('clientes')->insertGetId([
        'nombre' => 'C', 'identificacion' => '2', 'tipo_identificacion' => 'CC',
        'email' => null, 'telefono' => null, 'direccion' => null,
    ]);

    session(['carrito' => [
        $loteId => ['lote_id' => $loteId, 'producto_id' => $productoId,
            'nombre_producto' => 'X', 'codigo_lote' => 'L',
            'fecha_vencimiento' => now()->addYear()->toDateString(),
            'precio_unitario' => 48000.0, 'porcentaje_iva' => 19.0, 'cantidad' => 1],
    ]]);

    $this->post('/ventas/facturar', ['cliente_id' => $clienteId, 'medio_pago' => 'efectivo'])
        ->assertRedirect();

    // la sesión debe mantener el carrito intacto y tener mensaje de error
    expect(session()->has('error'))->toBeTrue();
    expect(DB::table('ventas')->count())->toBe(0);
});
```

- [ ] **Paso 2: Ejecutar — test de facturar debe fallar (501)**

```bash
php artisan test tests/Feature/VentaControllerTest.php --filter="facturar"
```
Esperado: `FAIL`.

- [ ] **Paso 3: Implementar `facturar()` en `VentaController`**

Reemplazar el método stub `facturar()`:

```php
public function facturar(Request $request): RedirectResponse
{
    $this->requierePermiso('VTA_REGISTRAR');

    $carrito = session('carrito', []);
    abort_if(empty($carrito), 422, 'El carrito está vacío.');

    $validated = $request->validate([
        'cliente_id' => ['required', 'integer', 'exists:clientes,id'],
        'medio_pago' => ['required', 'in:efectivo,tarjeta,transferencia'],
    ]);

    $ventaId = null;

    try {
        DB::transaction(function () use ($validated, $carrito, &$ventaId) {
            // 1. Bloquear y validar resolución activa del vendedor
            $resolucion = \App\Models\Resolucion::lockForUpdate()
                ->where('vendedor_id', Auth::id())
                ->where('estado', 'activa')
                ->whereDate('fecha_desde', '<=', today())
                ->whereDate('fecha_hasta', '>=', today())
                ->whereRaw('consecutivo_actual < rango_hasta')
                ->firstOrFail();

            $consecutivo = $resolucion->consecutivo_actual + 1;

            // 2-3. Revalidar stock y recalcular desde BD
            $renglones = [];
            foreach ($carrito as $item) {
                $lote = Lote::lockForUpdate()
                    ->where('id', $item['lote_id'])
                    ->where('estado', 'activo')
                    ->where('fecha_vencimiento', '>=', today())
                    ->where('cantidad_disponible', '>=', $item['cantidad'])
                    ->firstOrFail();

                $producto = Producto::findOrFail($lote->producto_id);

                $cantidad  = $item['cantidad'];
                $precio    = (float) $producto->precio_venta;
                $pct       = (float) $producto->porcentaje_iva;
                $subtotal  = round($precio * $cantidad, 2);
                $base      = round($subtotal / (1 + $pct / 100), 2, PHP_ROUND_HALF_UP);
                $valorIva  = round($subtotal - $base, 2);

                $renglones[] = compact('lote', 'producto', 'cantidad', 'precio', 'pct', 'subtotal', 'base', 'valorIva');
            }

            // 4. Totales
            $totalBase = round(array_sum(array_column($renglones, 'base')), 2);
            $totalIva  = round(array_sum(array_column($renglones, 'valorIva')), 2);
            $total     = round(array_sum(array_column($renglones, 'subtotal')), 2);

            // 5. INSERT ventas
            $ventaId = DB::table('ventas')->insertGetId([
                'cliente_id'   => $validated['cliente_id'],
                'usuario_id'   => Auth::id(),
                'resolucion_id' => $resolucion->id,
                'prefijo'      => $resolucion->prefijo,
                'consecutivo'  => $consecutivo,
                'fecha'        => now(),
                'subtotal'     => $totalBase,
                'total_iva'    => $totalIva,
                'total'        => $total,
                'medio_pago'   => $validated['medio_pago'],
                'estado'       => 'confirmada',
            ]);

            // 6. INSERT detalle_ventas + 7-9. stock y movimientos
            foreach ($renglones as $r) {
                DB::table('detalle_ventas')->insert([
                    'venta_id'       => $ventaId,
                    'producto_id'    => $r['producto']->id,
                    'lote_id'        => $r['lote']->id,
                    'cantidad'       => $r['cantidad'],
                    'precio_unitario' => $r['precio'],
                    'porcentaje_iva'  => $r['pct'],
                    'base_gravable'  => $r['base'],
                    'valor_iva'      => $r['valorIva'],
                    'subtotal'       => $r['subtotal'],
                ]);

                DB::table('lotes')
                    ->where('id', $r['lote']->id)
                    ->decrement('cantidad_disponible', $r['cantidad']);

                DB::table('productos')
                    ->where('id', $r['producto']->id)
                    ->decrement('cantidad_disponible', $r['cantidad']);

                DB::table('movimientos_inventario')->insert([
                    'producto_id' => $r['producto']->id,
                    'lote_id'     => $r['lote']->id,
                    'tipo'        => 'salida',
                    'cantidad'    => $r['cantidad'],
                    'fecha'       => now(),
                    'motivo'      => 'Factura ' . $resolucion->prefijo . '-' . str_pad($consecutivo, 5, '0', STR_PAD_LEFT),
                    'usuario_id'  => Auth::id(),
                ]);
            }

            // 10. Incrementar consecutivo_actual
            DB::table('resoluciones_facturacion')
                ->where('id', $resolucion->id)
                ->increment('consecutivo_actual');
        });
    } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
        return redirect()->route('ventas.nueva')
            ->with('error', 'No se pudo facturar: sin resolución activa o stock insuficiente. Revise el carrito.');
    }

    session()->forget('carrito');

    return redirect()->route('ventas.factura', $ventaId);
}
```

- [ ] **Paso 4: Ejecutar tests de facturar**

```bash
php artisan test tests/Feature/VentaControllerTest.php --filter="facturar"
```
Esperado: 3 tests, `PASS`.

- [ ] **Paso 5: Commit**

```bash
git add app/Http/Controllers/VentaController.php tests/Feature/VentaControllerTest.php
git commit -m "feat(vta): facturar() con DB::transaction, lockForUpdate, IVA por resta"
```

---

## Tarea 8: VTA — Layout factura + vista factura imprimible

**Files:**
- Create: `resources/views/layouts/factura.blade.php`
- Create: `resources/views/ventas/factura.blade.php`
- Modify: `app/Http/Controllers/VentaController.php`
- Modify: `tests/Feature/VentaControllerTest.php`

- [ ] **Paso 1: Agregar test de factura**

```php
it('vendedor puede ver la factura de una venta propia', function () {
    ['loteId' => $loteId, 'productoId' => $productoId] = crearProductoConLote();
    crearResolucionParaVendedor();

    $clienteId = DB::table('clientes')->insertGetId([
        'nombre' => 'C', 'identificacion' => '3', 'tipo_identificacion' => 'CC',
        'email' => null, 'telefono' => null, 'direccion' => null,
    ]);

    $ventaId = DB::table('ventas')->insertGetId([
        'cliente_id' => $clienteId,
        'usuario_id' => DB::table('usuarios')->where('email', 'vendedor@cafetales.com')->value('id'),
        'resolucion_id' => DB::table('resoluciones_facturacion')->value('id'),
        'prefijo' => 'FE', 'consecutivo' => 1, 'fecha' => now(),
        'subtotal' => 80672, 'total_iva' => 15328, 'total' => 96000,
        'medio_pago' => 'efectivo', 'estado' => 'confirmada',
    ]);

    $this->get("/ventas/{$ventaId}/factura")
        ->assertOk()
        ->assertSee('FE-00001');
});

it('vendedor sin VTA_CONSULTAR_TODAS no puede ver factura ajena', function () {
    $otroVendedorId = DB::table('usuarios')->where('email', 'admin@cafetales.com')->value('id');
    $clienteId = DB::table('clientes')->insertGetId([
        'nombre' => 'C', 'identificacion' => '4', 'tipo_identificacion' => 'CC',
        'email' => null, 'telefono' => null, 'direccion' => null,
    ]);
    $resoId = DB::table('resoluciones_facturacion')->insertGetId([
        'numero' => 'RES-ADM', 'vendedor_id' => $otroVendedorId,
        'prefijo' => 'FE', 'rango_desde' => 1, 'rango_hasta' => 100,
        'consecutivo_actual' => 1, 'fecha_desde' => now()->subDay()->toDateString(),
        'fecha_hasta' => now()->addYear()->toDateString(), 'estado' => 'activa',
    ]);
    $ventaId = DB::table('ventas')->insertGetId([
        'cliente_id' => $clienteId, 'usuario_id' => $otroVendedorId,
        'resolucion_id' => $resoId,
        'prefijo' => 'FE', 'consecutivo' => 1, 'fecha' => now(),
        'subtotal' => 1, 'total_iva' => 0, 'total' => 1,
        'medio_pago' => 'efectivo', 'estado' => 'confirmada',
    ]);

    $this->get("/ventas/{$ventaId}/factura")->assertForbidden();
});
```

- [ ] **Paso 2: Implementar `factura()` en `VentaController`**

```php
public function factura(Venta $venta): View
{
    $this->requiereAlgunPermiso(['VTA_CONSULTAR_PROPIAS', 'VTA_CONSULTAR_TODAS', 'VTA_REIMPRIMIR']);
    $this->autorizarPropietario($venta->usuario_id, 'VTA_CONSULTAR_TODAS');

    $venta->load(['cliente', 'usuario', 'resolucion', 'detalles.producto']);
    $empresa = Empresa::obtener();

    return view('ventas.factura', compact('venta', 'empresa'));
}
```

- [ ] **Paso 3: Crear `resources/views/layouts/factura.blade.php`**

```blade
{{-- resources/views/layouts/factura.blade.php --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('titulo', 'Factura')</title>
    @vite(['resources/css/app.css'])
    <style>
        @media print {
            .no-print { display: none !important; }
            body { margin: 0; }
        }
        body { font-family: Arial, sans-serif; font-size: 13px; }
    </style>
</head>
<body class="p-4">
    @yield('contenido')
</body>
</html>
```

- [ ] **Paso 4: Crear `resources/views/ventas/factura.blade.php`**

```blade
{{-- resources/views/ventas/factura.blade.php --}}
@extends('layouts.factura')
@section('titulo', 'Factura ' . $venta->numero_factura)
@section('contenido')

<div class="no-print mb-3 d-flex gap-2">
    <button onclick="window.print()" class="btn btn-primary btn-sm">🖨 Imprimir</button>
    <a href="{{ route('ventas.index') }}" class="btn btn-outline-secondary btn-sm">← Volver a ventas</a>
    @if($venta->estado === 'confirmada')
    <form method="POST" action="{{ route('ventas.anular', $venta) }}" class="d-inline"
          onsubmit="return confirm('¿Anular esta factura? Esta acción no se puede deshacer.')">
        @csrf
        <input type="text" name="motivo_anulacion" placeholder="Motivo de anulación" class="form-control form-control-sm d-inline-block" style="width:220px" required>
        <button type="submit" class="btn btn-danger btn-sm">Anular</button>
    </form>
    @endif
</div>

<div style="max-width:720px;margin:0 auto;border:1px solid #ccc;padding:24px;">
    {{-- Encabezado empresa + número factura --}}
    <div class="d-flex justify-content-between align-items-start mb-4">
        <div>
            <h2 class="h5 mb-0">{{ $empresa?->nombre ?? 'Empresa no configurada' }}</h2>
            <small class="text-muted">NIT: {{ $empresa?->nit ?? '-' }}</small><br>
            <small class="text-muted">{{ $empresa?->direccion }} · {{ $empresa?->ciudad }}, {{ $empresa?->departamento }}</small><br>
            <small class="text-muted">{{ $empresa?->telefono }} · {{ $empresa?->correo }}</small>
        </div>
        <div class="text-end">
            <div class="fs-4 fw-bold">FACTURA</div>
            <div class="text-primary fs-5">{{ $venta->numero_factura }}</div>
            <small class="text-muted">{{ $venta->fecha->format('d/m/Y H:i') }}</small>
        </div>
    </div>

    {{-- Datos del cliente + resolución --}}
    <div class="row mb-4">
        <div class="col-md-6">
            <strong>Cliente:</strong> {{ $venta->cliente->nombre }}<br>
            <strong>Identificación:</strong> {{ $venta->cliente->identificacion }}<br>
        </div>
        <div class="col-md-6 text-end">
            <strong>Resolución:</strong> {{ $venta->resolucion->numero }}<br>
            <strong>Vendedor:</strong> {{ $venta->usuario->nombre }}<br>
            <strong>Medio de pago:</strong> {{ ucfirst($venta->medio_pago) }}<br>
        </div>
    </div>

    @if($venta->estado === 'anulada')
    <div class="alert alert-danger text-center fs-5 fw-bold">FACTURA ANULADA — {{ $venta->motivo_anulacion }}</div>
    @endif

    {{-- Tabla de detalle --}}
    <table class="table table-sm table-bordered mb-3">
        <thead class="table-light">
            <tr>
                <th>Producto</th><th class="text-center">Cant.</th>
                <th class="text-end">Precio unit.</th><th class="text-end">Base gravable</th>
                <th class="text-end">IVA {{ $venta->detalles->first()?->porcentaje_iva ?? '' }}%</th>
                <th class="text-end">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($venta->detalles as $detalle)
            <tr>
                <td>{{ $detalle->producto->nombre }}</td>
                <td class="text-center">{{ $detalle->cantidad }}</td>
                <td class="text-end">${{ number_format($detalle->precio_unitario, 0, ',', '.') }}</td>
                <td class="text-end">${{ number_format($detalle->base_gravable, 0, ',', '.') }}</td>
                <td class="text-end">${{ number_format($detalle->valor_iva, 0, ',', '.') }}</td>
                <td class="text-end fw-bold">${{ number_format($detalle->subtotal, 0, ',', '.') }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot class="table-light">
            <tr>
                <td colspan="3" class="text-end fw-semibold">Base gravable total</td>
                <td class="text-end fw-semibold">${{ number_format($venta->subtotal, 0, ',', '.') }}</td>
                <td class="text-end fw-semibold">${{ number_format($venta->total_iva, 0, ',', '.') }}</td>
                <td class="text-end fw-bold fs-6">${{ number_format($venta->total, 0, ',', '.') }}</td>
            </tr>
        </tfoot>
    </table>

    <p class="text-muted text-center small mt-4">
        Documento generado por CaféSIGEV · Resolución DIAN {{ $venta->resolucion->numero }}
        vigente {{ $venta->resolucion->fecha_desde->format('d/m/Y') }} – {{ $venta->resolucion->fecha_hasta->format('d/m/Y') }}
    </p>
</div>
@endsection
```

- [ ] **Paso 5: Ejecutar tests de factura**

```bash
php artisan test tests/Feature/VentaControllerTest.php --filter="factura"
```
Esperado: 2 tests, `PASS`.

- [ ] **Paso 6: Commit**

```bash
git add resources/views/layouts/factura.blade.php resources/views/ventas/factura.blade.php app/Http/Controllers/VentaController.php tests/Feature/VentaControllerTest.php
git commit -m "feat(vta): layout factura imprimible y vista factura con guard de propietario"
```

---

## Tarea 9: VTA — Listar ventas

**Files:**
- Modify: `app/Http/Controllers/VentaController.php`
- Create: `resources/views/ventas/index.blade.php`
- Modify: `tests/Feature/VentaControllerTest.php`

- [ ] **Paso 1: Agregar test de listado**

```php
it('vendedor ve sólo sus propias ventas por defecto', function () {
    $otroId = DB::table('usuarios')->where('email', 'admin@cafetales.com')->value('id');
    $propioId = DB::table('usuarios')->where('email', 'vendedor@cafetales.com')->value('id');
    $clienteId = DB::table('clientes')->insertGetId([
        'nombre' => 'C', 'identificacion' => '5', 'tipo_identificacion' => 'CC',
        'email' => null, 'telefono' => null, 'direccion' => null,
    ]);
    $resoId = DB::table('resoluciones_facturacion')->insertGetId([
        'numero' => 'R1', 'vendedor_id' => $propioId, 'prefijo' => 'FE',
        'rango_desde' => 1, 'rango_hasta' => 100, 'consecutivo_actual' => 1,
        'fecha_desde' => now()->subDay()->toDateString(),
        'fecha_hasta' => now()->addYear()->toDateString(), 'estado' => 'activa',
    ]);

    DB::table('ventas')->insert([
        ['cliente_id' => $clienteId, 'usuario_id' => $propioId, 'resolucion_id' => $resoId,
         'prefijo' => 'FE', 'consecutivo' => 1, 'fecha' => now(),
         'subtotal' => 1, 'total_iva' => 0, 'total' => 1, 'medio_pago' => 'efectivo', 'estado' => 'confirmada'],
        ['cliente_id' => $clienteId, 'usuario_id' => $otroId, 'resolucion_id' => $resoId,
         'prefijo' => 'FE', 'consecutivo' => 2, 'fecha' => now(),
         'subtotal' => 1, 'total_iva' => 0, 'total' => 1, 'medio_pago' => 'efectivo', 'estado' => 'confirmada'],
    ]);

    $response = $this->get('/ventas')->assertOk();
    $response->assertSee('FE-00001');
    $response->assertDontSee('FE-00002');
});
```

- [ ] **Paso 2: Implementar `index()` en `VentaController`**

```php
public function index(Request $request): View
{
    $this->requiereAlgunPermiso(['VTA_CONSULTAR_PROPIAS', 'VTA_CONSULTAR_TODAS']);

    $verTodas = \App\Support\Autorizacion::tienePermiso('VTA_CONSULTAR_TODAS');

    $ventas = Venta::with(['cliente', 'usuario'])
        ->when(!$verTodas, fn($q) => $q->where('usuario_id', Auth::id()))
        ->orderByDesc('fecha')
        ->paginate(20);

    return view('ventas.index', compact('ventas', 'verTodas'));
}
```

- [ ] **Paso 3: Crear `resources/views/ventas/index.blade.php`**

```blade
{{-- resources/views/ventas/index.blade.php --}}
@extends('layouts.app')
@section('titulo', 'Ventas')
@section('contenido')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h4 mb-0">{{ $verTodas ? 'Todas las ventas' : 'Mis ventas' }}</h1>
        <a href="{{ route('ventas.nueva') }}" class="btn btn-success btn-sm">+ Nueva venta</a>
    </div>

    @if($ventas->isEmpty())
        <p class="text-muted">No hay ventas registradas.</p>
    @else
        <table class="table table-sm table-bordered">
            <thead class="table-light">
                <tr>
                    <th>Factura</th><th>Fecha</th><th>Cliente</th>
                    @if($verTodas)<th>Vendedor</th>@endif
                    <th class="text-end">Total</th><th>Estado</th><th></th>
                </tr>
            </thead>
            <tbody>
                @foreach($ventas as $venta)
                <tr>
                    <td><code>{{ $venta->numero_factura }}</code></td>
                    <td>{{ $venta->fecha->format('d/m/Y H:i') }}</td>
                    <td>{{ $venta->cliente->nombre }}</td>
                    @if($verTodas)<td>{{ $venta->usuario->nombre }}</td>@endif
                    <td class="text-end">${{ number_format($venta->total, 0, ',', '.') }}</td>
                    <td>
                        <span class="badge {{ $venta->estado === 'confirmada' ? 'bg-success' : 'bg-danger' }}">
                            {{ $venta->estado }}
                        </span>
                    </td>
                    <td>
                        <a href="{{ route('ventas.factura', $venta) }}" class="btn btn-outline-secondary btn-sm"
                           target="_blank">Ver factura</a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        {{ $ventas->links() }}
    @endif
</div>
@endsection
```

- [ ] **Paso 4: Ejecutar test de listado**

```bash
php artisan test tests/Feature/VentaControllerTest.php --filter="vendedor ve"
```
Esperado: `PASS`.

- [ ] **Paso 5: Commit**

```bash
git add app/Http/Controllers/VentaController.php resources/views/ventas/index.blade.php tests/Feature/VentaControllerTest.php
git commit -m "feat(vta): listado de ventas con guard propias/todas"
```

---

## Tarea 10: VTA — Anular venta

**Files:**
- Modify: `app/Http/Controllers/VentaController.php`
- Modify: `tests/Feature/VentaControllerTest.php`

- [ ] **Paso 1: Agregar test de anulación**

```php
it('vendedor puede anular su propia venta', function () {
    $propioId = DB::table('usuarios')->where('email', 'vendedor@cafetales.com')->value('id');
    $clienteId = DB::table('clientes')->insertGetId([
        'nombre' => 'C', 'identificacion' => '6', 'tipo_identificacion' => 'CC',
        'email' => null, 'telefono' => null, 'direccion' => null,
    ]);
    $resoId = DB::table('resoluciones_facturacion')->insertGetId([
        'numero' => 'R-ANU', 'vendedor_id' => $propioId, 'prefijo' => 'FE',
        'rango_desde' => 1, 'rango_hasta' => 100, 'consecutivo_actual' => 1,
        'fecha_desde' => now()->subDay()->toDateString(),
        'fecha_hasta' => now()->addYear()->toDateString(), 'estado' => 'activa',
    ]);
    $ventaId = DB::table('ventas')->insertGetId([
        'cliente_id' => $clienteId, 'usuario_id' => $propioId,
        'resolucion_id' => $resoId,
        'prefijo' => 'FE', 'consecutivo' => 1, 'fecha' => now(),
        'subtotal' => 1, 'total_iva' => 0, 'total' => 1,
        'medio_pago' => 'efectivo', 'estado' => 'confirmada',
    ]);

    $this->post("/ventas/{$ventaId}/anular", ['motivo_anulacion' => 'Error de precio'])
        ->assertRedirect();

    expect(DB::table('ventas')->where('id', $ventaId)->value('estado'))->toBe('anulada');
    expect(DB::table('ventas')->where('id', $ventaId)->value('motivo_anulacion'))->toBe('Error de precio');
});

it('vendedor sin VTA_ANULAR no puede anular', function () {
    // El rol Vendedor estándar no tiene VTA_ANULAR según el seeder
    $propioId = DB::table('usuarios')->where('email', 'vendedor@cafetales.com')->value('id');
    $clienteId = DB::table('clientes')->insertGetId([
        'nombre' => 'C', 'identificacion' => '7', 'tipo_identificacion' => 'CC',
        'email' => null, 'telefono' => null, 'direccion' => null,
    ]);
    $resoId = DB::table('resoluciones_facturacion')->insertGetId([
        'numero' => 'R-ANU2', 'vendedor_id' => $propioId, 'prefijo' => 'FE',
        'rango_desde' => 1, 'rango_hasta' => 100, 'consecutivo_actual' => 1,
        'fecha_desde' => now()->subDay()->toDateString(),
        'fecha_hasta' => now()->addYear()->toDateString(), 'estado' => 'activa',
    ]);
    $ventaId = DB::table('ventas')->insertGetId([
        'cliente_id' => $clienteId, 'usuario_id' => $propioId,
        'resolucion_id' => $resoId,
        'prefijo' => 'FE', 'consecutivo' => 2, 'fecha' => now(),
        'subtotal' => 1, 'total_iva' => 0, 'total' => 1,
        'medio_pago' => 'efectivo', 'estado' => 'confirmada',
    ]);

    $this->post("/ventas/{$ventaId}/anular", ['motivo_anulacion' => 'test'])
        ->assertForbidden();
});
```

> **Nota:** Si el seeder le da VTA_ANULAR al rol Vendedor, ajusta el primer test para usar admin y el segundo para usar un rol sin ese permiso. Consulta `database/seeders/RolesPermisosSeeder.php` para verificar.

- [ ] **Paso 2: Implementar `anular()` en `VentaController`**

```php
public function anular(Request $request, Venta $venta): RedirectResponse
{
    $this->requierePermiso('VTA_ANULAR');
    $this->autorizarPropietario($venta->usuario_id, 'VTA_ANULAR');

    abort_if($venta->estado === 'anulada', 422, 'La venta ya está anulada.');

    $datos = $request->validate([
        'motivo_anulacion' => ['required', 'string', 'max:255'],
    ]);

    $venta->update([
        'estado'           => 'anulada',
        'motivo_anulacion' => $datos['motivo_anulacion'],
    ]);

    return redirect()->route('ventas.factura', $venta)
        ->with('exito', 'Venta anulada.');
}
```

- [ ] **Paso 3: Ejecutar tests de anulación**

```bash
php artisan test tests/Feature/VentaControllerTest.php --filter="anular"
```
Esperado: 2 tests, `PASS`.

- [ ] **Paso 4: Commit**

```bash
git add app/Http/Controllers/VentaController.php tests/Feature/VentaControllerTest.php
git commit -m "feat(vta): anular venta con guard VTA_ANULAR y propietario"
```

---

## Tarea 11: VTA — `/mis-compras` (zona:cliente)

**Files:**
- Modify: `app/Http/Controllers/VentaController.php`
- Create: `resources/views/ventas/mis-compras.blade.php`
- Modify: `tests/Feature/VentaControllerTest.php`

- [ ] **Paso 1: Agregar test de mis-compras**

```php
it('cliente autenticado puede ver sus compras', function () {
    $this->post('/login', ['email' => 'cliente@cafetales.com', 'password' => 'password']);
    $this->get('/mis-compras')->assertOk()->assertSee('Mis compras');
});

it('personal no puede entrar a /mis-compras (zona:cliente)', function () {
    // ya logueado como vendedor desde beforeEach
    $this->get('/mis-compras')->assertRedirect();
});
```

- [ ] **Paso 2: Implementar `misCompras()` en `VentaController`**

```php
public function misCompras(): View
{
    // zona:cliente middleware garantiza que es un usuario-cliente
    $clienteId = DB::table('clientes')
        ->where('email', Auth::user()->email)
        ->value('id');

    $ventas = $clienteId
        ? Venta::with(['detalles.producto'])
            ->where('cliente_id', $clienteId)
            ->orderByDesc('fecha')
            ->paginate(15)
        : collect();

    return view('ventas.mis-compras', compact('ventas'));
}
```

- [ ] **Paso 3: Crear `resources/views/ventas/mis-compras.blade.php`**

```blade
{{-- resources/views/ventas/mis-compras.blade.php --}}
@extends('layouts.app')
@section('titulo', 'Mis compras')
@section('contenido')
<div class="container py-4">
    <h1 class="h4 mb-4">Mis compras</h1>

    @if($ventas->isEmpty())
        <p class="text-muted">Aún no tienes compras registradas.</p>
    @else
        @foreach($ventas as $venta)
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <strong>{{ $venta->numero_factura }}</strong>
                <span class="text-muted small">{{ $venta->fecha->format('d/m/Y') }}</span>
                <span class="badge {{ $venta->estado === 'confirmada' ? 'bg-success' : 'bg-danger' }}">{{ $venta->estado }}</span>
                <a href="{{ route('ventas.factura', $venta) }}" class="btn btn-outline-secondary btn-sm" target="_blank">Ver factura</a>
            </div>
            <div class="card-body p-2">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Producto</th><th class="text-center">Cant.</th><th class="text-end">Subtotal</th></tr></thead>
                    <tbody>
                        @foreach($venta->detalles as $det)
                        <tr>
                            <td>{{ $det->producto->nombre }}</td>
                            <td class="text-center">{{ $det->cantidad }}</td>
                            <td class="text-end">${{ number_format($det->subtotal, 0, ',', '.') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="2" class="text-end fw-semibold">Total:</td>
                            <td class="text-end fw-bold">${{ number_format($venta->total, 0, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
        @endforeach
        {{ $ventas->links() }}
    @endif
</div>
@endsection
```

- [ ] **Paso 4: Ejecutar todos los tests del módulo**

```bash
php artisan test tests/Feature/FacturacionControllerTest.php tests/Feature/VentaControllerTest.php
```
Esperado: todos pasan.

- [ ] **Paso 5: Commit**

```bash
git add app/Http/Controllers/VentaController.php resources/views/ventas/mis-compras.blade.php tests/Feature/VentaControllerTest.php
git commit -m "feat(vta): /mis-compras para zona:cliente"
```

---

## Tarea 12: Integración final y verificación manual

- [ ] **Paso 1: Correr la suite completa**

```bash
php artisan test
```
Esperado: `PASS` para toda la suite (sin regresiones en módulos anteriores).

- [ ] **Paso 2: Verificar flujo completo en navegador**

```bash
php artisan serve
```

Checklist manual:
1. Login como admin → Empresa → guardar datos
2. Admin → Resoluciones → nueva resolución activa
3. Login como vendedor → Ventas → catálogo carga con tarjetas
4. Agregar 2 productos al carrito (uno con lote único, uno con varios lotes)
5. Abrir modal carrito → verificar totales → Facturar
6. Factura se abre en nueva pestaña con `window.open` o target="_blank" ← verificar que `ventas.factura` route no tiene zona guard de POST
7. Ir a `/ventas` → ver factura listada
8. Login como cliente → `/mis-compras` → compra aparece

> La factura abre en la misma pestaña por el `redirect()->route('ventas.factura', $ventaId)`. Para abrir en nueva pestaña, en `ventas/index.blade.php` y `ventas/nueva.blade.php` los links usan `target="_blank"`. El flujo POST→redirect a factura es correcto.

- [ ] **Paso 3: Commit de verificación (sólo si hay fixes)**

```bash
git add .
git commit -m "fix(vta): ajustes post-integración"
```

---

## Checklist de spec coverage

| Requisito spec | Tarea |
|---|---|
| Empresa singleton (fila_unica) con `obtener()` | Tarea 1 + 2 |
| Resolución con `estaUtilizable()`, `estaVigente()`, `estaAgotada()`, `disponibles` | Tarea 1 |
| FAC routes con `permiso:EMP_ADMINISTRAR` / `permiso:RES_ADMINISTRAR` | Tarea 2-3 |
| `consecutivo_actual = rango_desde - 1` al crear resolución | Tarea 3 |
| Nav links EMP_ADMINISTRAR / RES_ADMINISTRAR | Tarea 4 |
| Catálogo de ventas: imagen, lote único vs varios, búsqueda/filtro server-side | Tarea 5-6 |
| Carrito en sesión PHP: agregar/quitar con POST→redirect | Tarea 5 |
| IVA por resta: `base = round(sub/(1+pct/100), 2, HALF_UP)`, `iva = sub - base` | Tarea 7 |
| `SELECT … FOR UPDATE` sobre resolución (paso 1 de la transacción) | Tarea 7 |
| Revalidar stock dentro de la transacción | Tarea 7 |
| Incrementar `consecutivo_actual` dentro de la transacción | Tarea 7 |
| `movimientos_inventario` tipo `salida` con motivo "Factura FE-00001" | Tarea 7 |
| Layout `factura.blade.php` sin nav + `@media print` | Tarea 8 |
| `Venta::getNumeroFacturaAttribute()` → "FE-00001" | Tarea 1 |
| Factura con empresa, resolución, detalles con IVA discriminado | Tarea 8 |
| Anulación con `motivo_anulacion` + guard `VTA_ANULAR` | Tarea 10 |
| Listado ventas: propias vs todas con `VTA_CONSULTAR_TODAS` | Tarea 9 |
| `/mis-compras` zona:cliente | Tarea 11 |
