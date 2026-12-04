# RPT — Reportes — Plan de Implementación

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Implementar los 4 reportes de solo lectura del módulo RPT (productos más vendidos, ventas por vendedor, ingresos por periodo, ventas vs. entradas) con guard de permiso `RPT_VER`, sin tocar seeders ni crear modelos nuevos.

**Architecture:** Un único `ReporteController` sin modelo propio, agregaciones con el query builder (`DB::table`) directamente sobre `ventas`, `detalle_ventas`, `productos`, `movimientos_inventario`, `usuarios`. Rutas bajo `zona:personal`; el guard de permiso vive en el controlador (`$this->requierePermiso('RPT_VER')`) — no existe middleware `permiso:` en este proyecto. El link de menú "Reportes" ya existe y no requiere cambios.

**Tech Stack:** Laravel 12, Pest, Bootstrap 5.3.9 (ya instalado), query builder (`Illuminate\Support\Facades\DB`).

**Spec de referencia:** `docs/superpowers/specs/2026-12-04-rpt-reportes-design.md`

---

## Mapa de archivos

### Nuevos
| Archivo | Responsabilidad |
|---|---|
| `app/Http/Controllers/ReporteController.php` | `index` + 4 acciones de reporte, todas con guard `RPT_VER` |
| `resources/views/reportes/index.blade.php` | Menú con 4 tarjetas, una por reporte |
| `resources/views/partials/filtro-fechas.blade.php` | Campos `desde`/`hasta` compartidos por los 4 reportes |
| `resources/views/reportes/mas-vendidos.blade.php` | Tabla de productos más vendidos |
| `resources/views/reportes/ventas-por-vendedor.blade.php` | Tabla de ventas por vendedor |
| `resources/views/reportes/ingresos.blade.php` | 3 tarjetas resumen (Base/IVA/Total) |
| `resources/views/reportes/ventas-vs-entradas.blade.php` | Tabla de vendido vs. recibido por producto |
| `tests/Feature/ReporteControllerTest.php` | Tests de guard + los 4 reportes |

### Modificados
| Archivo | Qué cambia |
|---|---|
| `routes/web.php` | Nuevo bloque de rutas `reportes.*` bajo `zona:personal` |

### Sin cambios (verificado en brainstorming)
- `resources/views/partials/menu.blade.php` — el link "Reportes" ya existe (líneas 17-19), condicionado a `RPT_VER`, apuntando a `url('/reportes')`.
- `database/seeders/RolesPermisosSeeder.php` — `RPT_VER` ya existe y ya está asignado solo al rol Administrador.

---

## Convenciones verificadas del proyecto (para evitar suposiciones incorrectas)

- Login de pruebas: `admin@cafesigev.com` / `CafeSigev2026!` (sembrado por `UsuarioAdminSeeder`, `rol_id = 1`).
- `ventas.estado` válida es `'confirmada'`, no `'activa'` (ver `VentaController.php:180`, constraint `ck_ventas_estado` en la migración).
- `movimientos_inventario.tipo = 'entrada'` con `motivo IS NULL` es recepción real; con `motivo = 'Anulación ...'` es reversión por anulación.
- No existe middleware `permiso:` — el guard de permiso siempre es `$this->requierePermiso('CODIGO')` dentro del método del controlador (ver `Controller.php`).
- Nombres de helpers de test deben ser únicos entre archivos de `tests/Feature/` porque Pest declara funciones globales — por eso este plan usa `crearProductoParaReporte`, `crearResolucionParaReporte`, etc. (sufijo `ParaReporte`/`Reporte`), distintos de los que ya usan otros archivos (`crearProductoConLote`, `crearProducto`, etc.).

---

## Tarea 1: `ReporteController` esqueleto, rutas y vista índice

**Files:**
- Create: `app/Http/Controllers/ReporteController.php`
- Modify: `routes/web.php`
- Create: `resources/views/reportes/index.blade.php`
- Create: `tests/Feature/ReporteControllerTest.php`

- [ ] **Paso 1: Escribir el test que falla (guard + índice)**

```php
<?php
// tests/Feature/ReporteControllerTest.php
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);
});

it('admin ve el menú de reportes', function () {
    $this->get('/reportes')
        ->assertOk()
        ->assertSee('Productos más vendidos')
        ->assertSee('Ventas por vendedor')
        ->assertSee('Ingresos por periodo')
        ->assertSee('Ventas vs. entradas');
});

it('vendedor sin RPT_VER recibe 403 en el menú de reportes', function () {
    $this->post('/logout');
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Reportes', 'email' => 'vendedor.reportes@test.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2,
        'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'vendedor.reportes@test.com', 'password' => 'Vendedor2026!']);

    $this->get('/reportes')->assertForbidden();
});
```

> **Nota:** los 4 métodos de reporte todavía son stubs `abort(501)` en este
> paso — **no** llaman a `requierePermiso()` antes del `abort(501)`, así que
> probar su guard de 403 aquí fallaría (devolverían 501, no 403). El guard de
> cada reporte se prueba en su propia tarea (2-5), una vez implementado —
> mismo patrón que el resto del proyecto (ver `FacturacionController`, donde
> los stubs tampoco se prueban hasta que tienen cuerpo real).

- [ ] **Paso 2: Ejecutar — debe fallar (rutas no existen)**

```bash
php artisan test tests/Feature/ReporteControllerTest.php --stop-on-failure
```
Esperado: `FAIL` — route not found / 404.

- [ ] **Paso 3: Agregar rutas en `routes/web.php`**

Agregar el `use` del controlador junto a los demás (orden alfabético, antes de `use App\Http\Controllers\RolPermisoController;`):

```php
use App\Http\Controllers\ReporteController;
```

Agregar el bloque de rutas después del bloque `// /mis-compras (zona:cliente)` (línea 96) y antes del bloque de `PerfilClienteController`:

```php
// RPT — Reportes (zona:personal)
Route::middleware(['auth', 'zona:personal'])->prefix('reportes')->name('reportes.')->group(function () {
    Route::get('/', [ReporteController::class, 'index'])->name('index');
    Route::get('mas-vendidos', [ReporteController::class, 'masVendidos'])->name('mas-vendidos');
    Route::get('ventas-por-vendedor', [ReporteController::class, 'ventasPorVendedor'])->name('ventas-por-vendedor');
    Route::get('ingresos', [ReporteController::class, 'ingresos'])->name('ingresos');
    Route::get('ventas-vs-entradas', [ReporteController::class, 'ventasVsEntradas'])->name('ventas-vs-entradas');
});
```

- [ ] **Paso 4: Crear `ReporteController` con `index` real y stubs 501**

```php
<?php
// app/Http/Controllers/ReporteController.php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReporteController extends Controller
{
    public function index(): View
    {
        $this->requierePermiso('RPT_VER');

        return view('reportes.index');
    }

    public function masVendidos(Request $request): View { abort(501); }
    public function ventasPorVendedor(Request $request): View { abort(501); }
    public function ingresos(Request $request): View { abort(501); }
    public function ventasVsEntradas(Request $request): View { abort(501); }
}
```

- [ ] **Paso 5: Crear `resources/views/reportes/index.blade.php`**

```blade
{{-- resources/views/reportes/index.blade.php --}}
@extends('layouts.app')
@section('titulo', 'Reportes')
@section('contenido')
<div class="container py-4">
    <h1 class="h4 mb-4">Reportes</h1>
    <div class="row row-cols-1 row-cols-md-2 g-3">
        <div class="col">
            <a href="{{ route('reportes.mas-vendidos') }}" class="card text-decoration-none h-100">
                <div class="card-body">
                    <h5 class="card-title">Productos más vendidos</h5>
                    <p class="card-text text-muted">Ranking de cafés por unidades vendidas.</p>
                </div>
            </a>
        </div>
        <div class="col">
            <a href="{{ route('reportes.ventas-por-vendedor') }}" class="card text-decoration-none h-100">
                <div class="card-body">
                    <h5 class="card-title">Ventas por vendedor</h5>
                    <p class="card-text text-muted">Número de ventas y total vendido por cada vendedor.</p>
                </div>
            </a>
        </div>
        <div class="col">
            <a href="{{ route('reportes.ingresos') }}" class="card text-decoration-none h-100">
                <div class="card-body">
                    <h5 class="card-title">Ingresos por periodo</h5>
                    <p class="card-text text-muted">Base, IVA y total facturado en un rango de fechas.</p>
                </div>
            </a>
        </div>
        <div class="col">
            <a href="{{ route('reportes.ventas-vs-entradas') }}" class="card text-decoration-none h-100">
                <div class="card-body">
                    <h5 class="card-title">Ventas vs. entradas</h5>
                    <p class="card-text text-muted">Compara unidades vendidas contra unidades recibidas por producto.</p>
                </div>
            </a>
        </div>
    </div>
</div>
@endsection
```

- [ ] **Paso 6: Ejecutar test — debe pasar**

```bash
php artisan test tests/Feature/ReporteControllerTest.php
```
Esperado: 2 tests, `PASS`.

- [ ] **Paso 7: Commit**

```bash
git add app/Http/Controllers/ReporteController.php routes/web.php resources/views/reportes/index.blade.php tests/Feature/ReporteControllerTest.php
git commit -m "feat(rpt): esqueleto de ReporteController, rutas y menú de reportes"
```

---

## Tarea 2: Reporte "Productos más vendidos"

**Files:**
- Modify: `app/Http/Controllers/ReporteController.php`
- Modify: `tests/Feature/ReporteControllerTest.php`
- Create: `resources/views/partials/filtro-fechas.blade.php`
- Create: `resources/views/reportes/mas-vendidos.blade.php`

- [ ] **Paso 1: Agregar tests al final de `tests/Feature/ReporteControllerTest.php`**

```php
// ── Helpers compartidos por los reportes ──────────────────
function crearProductoParaReporte(array $overrides = []): array
{
    $vendedorId  = DB::table('usuarios')->where('email', 'admin@cafesigev.com')->value('id');
    $categoriaId = DB::table('categorias')->first()->id;

    $productoId = DB::table('productos')->insertGetId(array_merge([
        'codigo'              => 'RPT-' . uniqid(),
        'nombre'               => 'Café Reporte',
        'descripcion'          => 'desc',
        'categoria_id'         => $categoriaId,
        'finca_id'             => null,
        'vendedor_id'          => $vendedorId,
        'precio_compra'        => 20000,
        'precio_venta'         => 48000,
        'porcentaje_iva'       => 19,
        'unidad_medida'        => 'kg',
        'cantidad_disponible'  => 20,
        'cantidad_minima'      => 1,
        'imagen'               => null,
        'estado'               => 'activo',
    ], $overrides));

    $loteId = DB::table('lotes')->insertGetId([
        'codigo'              => 'LOTE-RPT-' . uniqid(),
        'producto_id'         => $productoId,
        'cantidad_disponible' => 20,
        'fecha_ingreso'       => now()->toDateString(),
        'fecha_vencimiento'   => now()->addYear()->toDateString(),
        'estado'              => 'activo',
    ]);

    return compact('productoId', 'loteId');
}

function crearResolucionParaReporte(int $vendedorId, string $prefijo): int
{
    return DB::table('resoluciones_facturacion')->insertGetId([
        'numero'             => 'RES-RPT-' . uniqid(),
        'vendedor_id'        => $vendedorId,
        'prefijo'            => $prefijo,
        'rango_desde'        => 1,
        'rango_hasta'        => 1000,
        'consecutivo_actual' => 0,
        'fecha_desde'        => now()->subDay()->toDateString(),
        'fecha_hasta'        => now()->addYear()->toDateString(),
        'estado'             => 'activa',
    ]);
}

function crearClienteParaReporte(): int
{
    $ccId = DB::table('tipos_documento')->where('codigo', 'CC')->value('id');
    return DB::table('clientes')->insertGetId([
        'nombre'            => 'Cliente Reporte',
        'tipo_documento_id' => $ccId,
        'documento'         => (string) random_int(10000000, 99999999),
        'estado'            => 'activo',
    ]);
}

function crearVentaConfirmada(array $datos): int
{
    return DB::table('ventas')->insertGetId(array_merge([
        'fecha'            => now(),
        'medio_pago'       => 'efectivo',
        'estado'           => 'confirmada',
        'motivo_anulacion' => null,
    ], $datos));
}

function crearDetalleVentaReporte(array $datos): void
{
    DB::table('detalle_ventas')->insert($datos);
}

function loginComoVendedorSinRpt(string $email): void
{
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Sin RPT', 'email' => $email,
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2,
        'estado' => 'activo', 'created_at' => now(),
    ]);
    test()->post('/logout');
    test()->post('/login', ['email' => $email, 'password' => 'Vendedor2026!']);
}

// ── Productos más vendidos ─────────────────────────────────
it('vendedor sin RPT_VER recibe 403 en mas-vendidos', function () {
    loginComoVendedorSinRpt('vendedor.rpt.masvendidos@test.com');
    $this->get('/reportes/mas-vendidos')->assertForbidden();
});

it('productos más vendidos ordena por unidades y excluye ventas anuladas', function () {
    $adminId = DB::table('usuarios')->where('email', 'admin@cafesigev.com')->value('id');
    $resoId  = crearResolucionParaReporte($adminId, 'FM');
    $clienteId = crearClienteParaReporte();

    ['productoId' => $productoA, 'loteId' => $loteA] = crearProductoParaReporte(['nombre' => 'Café A']);
    ['productoId' => $productoB, 'loteId' => $loteB] = crearProductoParaReporte(['nombre' => 'Café B']);

    $ventaId = crearVentaConfirmada([
        'cliente_id' => $clienteId, 'usuario_id' => $adminId, 'resolucion_id' => $resoId,
        'prefijo' => 'FM', 'consecutivo' => 1,
        'subtotal' => 80672, 'total_iva' => 15328, 'total' => 96000,
    ]);
    crearDetalleVentaReporte([
        'venta_id' => $ventaId, 'producto_id' => $productoA, 'lote_id' => $loteA,
        'cantidad' => 2, 'precio_unitario' => 48000, 'porcentaje_iva' => 19,
        'base_gravable' => 80672, 'valor_iva' => 15328, 'subtotal' => 96000,
    ]);
    crearDetalleVentaReporte([
        'venta_id' => $ventaId, 'producto_id' => $productoB, 'lote_id' => $loteB,
        'cantidad' => 1, 'precio_unitario' => 48000, 'porcentaje_iva' => 19,
        'base_gravable' => 40336, 'valor_iva' => 7664, 'subtotal' => 48000,
    ]);

    // Venta anulada con el mismo producto A — no debe contar
    $ventaAnuladaId = crearVentaConfirmada([
        'cliente_id' => $clienteId, 'usuario_id' => $adminId, 'resolucion_id' => $resoId,
        'prefijo' => 'FM', 'consecutivo' => 2,
        'subtotal' => 1, 'total_iva' => 0, 'total' => 1,
        'estado' => 'anulada', 'motivo_anulacion' => 'test',
    ]);
    crearDetalleVentaReporte([
        'venta_id' => $ventaAnuladaId, 'producto_id' => $productoA, 'lote_id' => $loteA,
        'cantidad' => 99, 'precio_unitario' => 48000, 'porcentaje_iva' => 19,
        'base_gravable' => 1, 'valor_iva' => 1, 'subtotal' => 1,
    ]);

    $response = $this->get('/reportes/mas-vendidos')->assertOk();
    $response->assertSeeInOrder(['Café A', 'Café B']);
    $response->assertDontSee('99'); // unidades de la venta anulada no deben aparecer
});

it('productos más vendidos respeta el parámetro limite', function () {
    $adminId = DB::table('usuarios')->where('email', 'admin@cafesigev.com')->value('id');
    $resoId  = crearResolucionParaReporte($adminId, 'FL');
    $clienteId = crearClienteParaReporte();

    ['productoId' => $productoA, 'loteId' => $loteA] = crearProductoParaReporte(['nombre' => 'Café Límite A']);
    ['productoId' => $productoB, 'loteId' => $loteB] = crearProductoParaReporte(['nombre' => 'Café Límite B']);

    $ventaId = crearVentaConfirmada([
        'cliente_id' => $clienteId, 'usuario_id' => $adminId, 'resolucion_id' => $resoId,
        'prefijo' => 'FL', 'consecutivo' => 1,
        'subtotal' => 1, 'total_iva' => 0, 'total' => 1,
    ]);
    crearDetalleVentaReporte([
        'venta_id' => $ventaId, 'producto_id' => $productoA, 'lote_id' => $loteA,
        'cantidad' => 5, 'precio_unitario' => 48000, 'porcentaje_iva' => 19,
        'base_gravable' => 1, 'valor_iva' => 1, 'subtotal' => 1,
    ]);
    crearDetalleVentaReporte([
        'venta_id' => $ventaId, 'producto_id' => $productoB, 'lote_id' => $loteB,
        'cantidad' => 3, 'precio_unitario' => 48000, 'porcentaje_iva' => 19,
        'base_gravable' => 1, 'valor_iva' => 1, 'subtotal' => 1,
    ]);

    $response = $this->get('/reportes/mas-vendidos?limite=1')->assertOk();
    $response->assertSee('Café Límite A');
    $response->assertDontSee('Café Límite B');
});
```

- [ ] **Paso 2: Ejecutar — deben fallar (501)**

```bash
php artisan test tests/Feature/ReporteControllerTest.php --filter="más vendidos"
```
Esperado: `FAIL`.

- [ ] **Paso 3: Implementar `masVendidos` en `ReporteController`**

Reemplazar el stub por:

```php
public function masVendidos(Request $request): View
{
    $this->requierePermiso('RPT_VER');

    $desde  = $request->query('desde');
    $hasta  = $request->query('hasta');
    $limite = (int) $request->query('limite', 10);

    $filas = DB::table('detalle_ventas as dv')
        ->join('ventas as v', 'v.id', '=', 'dv.venta_id')
        ->join('productos as p', 'p.id', '=', 'dv.producto_id')
        ->where('v.estado', 'confirmada')
        ->when($desde, fn ($q) => $q->whereDate('v.fecha', '>=', $desde))
        ->when($hasta, fn ($q) => $q->whereDate('v.fecha', '<=', $hasta))
        ->selectRaw('p.nombre as etiqueta, SUM(dv.cantidad) as unidades, SUM(dv.subtotal) as monto')
        ->groupBy('p.id', 'p.nombre')
        ->orderByDesc('unidades')
        ->limit($limite)
        ->get();

    return view('reportes.mas-vendidos', compact('filas', 'desde', 'hasta', 'limite'));
}
```

- [ ] **Paso 4: Crear `resources/views/partials/filtro-fechas.blade.php`**

```blade
{{-- resources/views/partials/filtro-fechas.blade.php --}}
<div class="col-auto">
    <label class="form-label">Desde</label>
    <input type="date" name="desde" value="{{ $desde }}" class="form-control">
</div>
<div class="col-auto">
    <label class="form-label">Hasta</label>
    <input type="date" name="hasta" value="{{ $hasta }}" class="form-control">
</div>
```

- [ ] **Paso 5: Crear `resources/views/reportes/mas-vendidos.blade.php`**

```blade
{{-- resources/views/reportes/mas-vendidos.blade.php --}}
@extends('layouts.app')
@section('titulo', 'Productos más vendidos')
@section('contenido')
<div class="container py-4">
    <h1 class="h4 mb-4">Productos más vendidos</h1>

    <form method="GET" class="row g-2 align-items-end mb-4">
        @include('partials.filtro-fechas', ['desde' => $desde, 'hasta' => $hasta])
        <div class="col-auto">
            <label class="form-label">Límite</label>
            <input type="number" name="limite" min="1" value="{{ $limite }}" class="form-control" style="width:100px">
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-outline-secondary">Filtrar</button>
        </div>
    </form>

    @if($filas->isEmpty())
        <p class="text-muted">No hay resultados para el rango seleccionado.</p>
    @else
        <table class="table table-sm table-bordered">
            <thead class="table-light">
                <tr><th>Producto</th><th class="text-end">Unidades</th><th class="text-end">Monto</th></tr>
            </thead>
            <tbody>
                @foreach($filas as $fila)
                <tr>
                    <td>{{ $fila->etiqueta }}</td>
                    <td class="text-end">{{ $fila->unidades }}</td>
                    <td class="text-end">${{ number_format($fila->monto, 0, ',', '.') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <a href="{{ route('reportes.index') }}" class="btn btn-outline-secondary btn-sm">← Volver a reportes</a>
</div>
@endsection
```

- [ ] **Paso 6: Ejecutar tests — deben pasar**

```bash
php artisan test tests/Feature/ReporteControllerTest.php
```
Esperado: todos pasan.

- [ ] **Paso 7: Commit**

```bash
git add app/Http/Controllers/ReporteController.php resources/views/partials/filtro-fechas.blade.php resources/views/reportes/mas-vendidos.blade.php tests/Feature/ReporteControllerTest.php
git commit -m "feat(rpt): reporte de productos más vendidos con filtro de fechas y límite"
```

---

## Tarea 3: Reporte "Ventas por vendedor"

**Files:**
- Modify: `app/Http/Controllers/ReporteController.php`
- Modify: `tests/Feature/ReporteControllerTest.php`
- Create: `resources/views/reportes/ventas-por-vendedor.blade.php`

- [ ] **Paso 1: Agregar tests**

```php
it('vendedor sin RPT_VER recibe 403 en ventas-por-vendedor', function () {
    loginComoVendedorSinRpt('vendedor.rpt.porvendedor@test.com');
    $this->get('/reportes/ventas-por-vendedor')->assertForbidden();
});

it('ventas por vendedor agrupa por usuario y excluye anuladas', function () {
    $adminId = DB::table('usuarios')->where('email', 'admin@cafesigev.com')->value('id');
    $vendedorId = DB::table('usuarios')->insertGetId([
        'nombre' => 'Vendedor Reporte Ventas', 'email' => 'vendedor.rpt.ventas@test.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2,
        'estado' => 'activo', 'created_at' => now(),
    ]);

    $resoAdminId    = crearResolucionParaReporte($adminId, 'FVA');
    $resoVendedorId = crearResolucionParaReporte($vendedorId, 'FVB');
    $clienteId = crearClienteParaReporte();

    crearVentaConfirmada([
        'cliente_id' => $clienteId, 'usuario_id' => $adminId, 'resolucion_id' => $resoAdminId,
        'prefijo' => 'FVA', 'consecutivo' => 1,
        'subtotal' => 1, 'total_iva' => 0, 'total' => 100000,
    ]);
    crearVentaConfirmada([
        'cliente_id' => $clienteId, 'usuario_id' => $vendedorId, 'resolucion_id' => $resoVendedorId,
        'prefijo' => 'FVB', 'consecutivo' => 1,
        'subtotal' => 1, 'total_iva' => 0, 'total' => 50000,
    ]);
    // Venta anulada del vendedor — no debe sumar a su total
    crearVentaConfirmada([
        'cliente_id' => $clienteId, 'usuario_id' => $vendedorId, 'resolucion_id' => $resoVendedorId,
        'prefijo' => 'FVB', 'consecutivo' => 2,
        'subtotal' => 1, 'total_iva' => 0, 'total' => 999999,
        'estado' => 'anulada', 'motivo_anulacion' => 'test',
    ]);

    $response = $this->get('/reportes/ventas-por-vendedor')->assertOk();
    $response->assertSee('Administrador del sistema');
    $response->assertSee('Vendedor Reporte Ventas');
    $response->assertDontSee('999999');
});
```

- [ ] **Paso 2: Ejecutar — debe fallar (501)**

```bash
php artisan test tests/Feature/ReporteControllerTest.php --filter="ventas por vendedor"
```
Esperado: `FAIL`.

- [ ] **Paso 3: Implementar `ventasPorVendedor`**

```php
public function ventasPorVendedor(Request $request): View
{
    $this->requierePermiso('RPT_VER');

    $desde = $request->query('desde');
    $hasta = $request->query('hasta');

    $filas = DB::table('ventas as v')
        ->join('usuarios as u', 'u.id', '=', 'v.usuario_id')
        ->where('v.estado', 'confirmada')
        ->when($desde, fn ($q) => $q->whereDate('v.fecha', '>=', $desde))
        ->when($hasta, fn ($q) => $q->whereDate('v.fecha', '<=', $hasta))
        ->selectRaw('u.nombre as etiqueta, COUNT(*) as numero_ventas, SUM(v.total) as monto')
        ->groupBy('u.id', 'u.nombre')
        ->orderByDesc('monto')
        ->get();

    return view('reportes.ventas-por-vendedor', compact('filas', 'desde', 'hasta'));
}
```

- [ ] **Paso 4: Crear `resources/views/reportes/ventas-por-vendedor.blade.php`**

```blade
{{-- resources/views/reportes/ventas-por-vendedor.blade.php --}}
@extends('layouts.app')
@section('titulo', 'Ventas por vendedor')
@section('contenido')
<div class="container py-4">
    <h1 class="h4 mb-4">Ventas por vendedor</h1>

    <form method="GET" class="row g-2 align-items-end mb-4">
        @include('partials.filtro-fechas', ['desde' => $desde, 'hasta' => $hasta])
        <div class="col-auto">
            <button type="submit" class="btn btn-outline-secondary">Filtrar</button>
        </div>
    </form>

    @if($filas->isEmpty())
        <p class="text-muted">No hay resultados para el rango seleccionado.</p>
    @else
        <table class="table table-sm table-bordered">
            <thead class="table-light">
                <tr><th>Vendedor</th><th class="text-end">N° ventas</th><th class="text-end">Total vendido</th></tr>
            </thead>
            <tbody>
                @foreach($filas as $fila)
                <tr>
                    <td>{{ $fila->etiqueta }}</td>
                    <td class="text-end">{{ $fila->numero_ventas }}</td>
                    <td class="text-end">${{ number_format($fila->monto, 0, ',', '.') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <a href="{{ route('reportes.index') }}" class="btn btn-outline-secondary btn-sm">← Volver a reportes</a>
</div>
@endsection
```

- [ ] **Paso 5: Ejecutar tests — deben pasar**

```bash
php artisan test tests/Feature/ReporteControllerTest.php
```
Esperado: todos pasan.

- [ ] **Paso 6: Commit**

```bash
git add app/Http/Controllers/ReporteController.php resources/views/reportes/ventas-por-vendedor.blade.php tests/Feature/ReporteControllerTest.php
git commit -m "feat(rpt): reporte de ventas por vendedor"
```

---

## Tarea 4: Reporte "Ingresos por periodo"

**Files:**
- Modify: `app/Http/Controllers/ReporteController.php`
- Modify: `tests/Feature/ReporteControllerTest.php`
- Create: `resources/views/reportes/ingresos.blade.php`

- [ ] **Paso 1: Agregar tests**

```php
it('vendedor sin RPT_VER recibe 403 en ingresos', function () {
    loginComoVendedorSinRpt('vendedor.rpt.ingresos@test.com');
    $this->get('/reportes/ingresos')->assertForbidden();
});

it('ingresos suma subtotal, iva y total solo de ventas confirmadas', function () {
    $adminId = DB::table('usuarios')->where('email', 'admin@cafesigev.com')->value('id');
    $resoId  = crearResolucionParaReporte($adminId, 'FI');
    $clienteId = crearClienteParaReporte();

    crearVentaConfirmada([
        'cliente_id' => $clienteId, 'usuario_id' => $adminId, 'resolucion_id' => $resoId,
        'prefijo' => 'FI', 'consecutivo' => 1,
        'subtotal' => 80672, 'total_iva' => 15328, 'total' => 96000,
    ]);
    crearVentaConfirmada([
        'cliente_id' => $clienteId, 'usuario_id' => $adminId, 'resolucion_id' => $resoId,
        'prefijo' => 'FI', 'consecutivo' => 2,
        'subtotal' => 999999, 'total_iva' => 999999, 'total' => 999999,
        'estado' => 'anulada', 'motivo_anulacion' => 'test',
    ]);

    $response = $this->get('/reportes/ingresos')->assertOk();
    $response->assertSee('80.672') // base, formateado con number_format ',', '.'
        ->assertSee('15.328')      // iva
        ->assertSee('96.000')      // total
        ->assertDontSee('999.999');
});

it('ingresos fuera del rango de fechas da cero sin error', function () {
    $adminId = DB::table('usuarios')->where('email', 'admin@cafesigev.com')->value('id');
    $resoId  = crearResolucionParaReporte($adminId, 'FIZ');
    $clienteId = crearClienteParaReporte();

    crearVentaConfirmada([
        'cliente_id' => $clienteId, 'usuario_id' => $adminId, 'resolucion_id' => $resoId,
        'prefijo' => 'FIZ', 'consecutivo' => 1,
        'subtotal' => 100, 'total_iva' => 19, 'total' => 119,
    ]);

    $this->get('/reportes/ingresos?desde=2000-01-01&hasta=2000-01-31')
        ->assertOk()
        ->assertSee('$0');
});
```

- [ ] **Paso 2: Ejecutar — debe fallar (501)**

```bash
php artisan test tests/Feature/ReporteControllerTest.php --filter="ingresos"
```
Esperado: `FAIL`.

- [ ] **Paso 3: Implementar `ingresos`**

```php
public function ingresos(Request $request): View
{
    $this->requierePermiso('RPT_VER');

    $desde = $request->query('desde');
    $hasta = $request->query('hasta');

    $resumen = DB::table('ventas')
        ->where('estado', 'confirmada')
        ->when($desde, fn ($q) => $q->whereDate('fecha', '>=', $desde))
        ->when($hasta, fn ($q) => $q->whereDate('fecha', '<=', $hasta))
        ->selectRaw('COALESCE(SUM(subtotal), 0) as base, COALESCE(SUM(total_iva), 0) as iva, COALESCE(SUM(total), 0) as total')
        ->first();

    return view('reportes.ingresos', compact('resumen', 'desde', 'hasta'));
}
```

- [ ] **Paso 4: Crear `resources/views/reportes/ingresos.blade.php`**

```blade
{{-- resources/views/reportes/ingresos.blade.php --}}
@extends('layouts.app')
@section('titulo', 'Ingresos por periodo')
@section('contenido')
<div class="container py-4">
    <h1 class="h4 mb-4">Ingresos por periodo</h1>

    <form method="GET" class="row g-2 align-items-end mb-4">
        @include('partials.filtro-fechas', ['desde' => $desde, 'hasta' => $hasta])
        <div class="col-auto">
            <button type="submit" class="btn btn-outline-secondary">Filtrar</button>
        </div>
    </form>

    <div class="row g-3">
        <div class="col-md-4">
            <div class="card text-center">
                <div class="card-body">
                    <h6 class="card-subtitle text-muted mb-2">Base</h6>
                    <p class="h4 mb-0">${{ number_format($resumen->base, 0, ',', '.') }}</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-center">
                <div class="card-body">
                    <h6 class="card-subtitle text-muted mb-2">IVA</h6>
                    <p class="h4 mb-0">${{ number_format($resumen->iva, 0, ',', '.') }}</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-center border-success">
                <div class="card-body">
                    <h6 class="card-subtitle text-muted mb-2">Total</h6>
                    <p class="h4 mb-0 text-success">${{ number_format($resumen->total, 0, ',', '.') }}</p>
                </div>
            </div>
        </div>
    </div>

    <a href="{{ route('reportes.index') }}" class="btn btn-outline-secondary btn-sm mt-4">← Volver a reportes</a>
</div>
@endsection
```

- [ ] **Paso 5: Ejecutar tests — deben pasar**

```bash
php artisan test tests/Feature/ReporteControllerTest.php
```
Esperado: todos pasan.

- [ ] **Paso 6: Commit**

```bash
git add app/Http/Controllers/ReporteController.php resources/views/reportes/ingresos.blade.php tests/Feature/ReporteControllerTest.php
git commit -m "feat(rpt): reporte de ingresos por periodo"
```

---

## Tarea 5: Reporte "Ventas vs. entradas por producto" (hallazgo central)

**Files:**
- Modify: `app/Http/Controllers/ReporteController.php`
- Modify: `tests/Feature/ReporteControllerTest.php`
- Create: `resources/views/reportes/ventas-vs-entradas.blade.php`

Este es el reporte que protege el hallazgo de la sesión de brainstorming:
`movimientos_inventario.tipo = 'entrada'` se inserta tanto en recepciones
reales de mercancía (`motivo IS NULL`) como en reversiones de stock por
anulación de venta (`motivo = 'Anulación ...'`). El reporte solo debe contar
las recepciones reales como "Recibido".

- [ ] **Paso 1: Agregar el test central**

```php
it('vendedor sin RPT_VER recibe 403 en ventas-vs-entradas', function () {
    loginComoVendedorSinRpt('vendedor.rpt.vsentradas@test.com');
    $this->get('/reportes/ventas-vs-entradas')->assertForbidden();
});

it('ventas vs entradas no cuenta la reversión de una anulación como recibido', function () {
    $adminId = DB::table('usuarios')->where('email', 'admin@cafesigev.com')->value('id');
    $resoId  = crearResolucionParaReporte($adminId, 'FVE');
    $clienteId = crearClienteParaReporte();

    ['productoId' => $productoId, 'loteId' => $loteId] = crearProductoParaReporte(['nombre' => 'Café VsEntradas']);

    // Entrada real (recepción de mercancía) — motivo NULL
    DB::table('movimientos_inventario')->insert([
        'producto_id' => $productoId, 'lote_id' => $loteId,
        'tipo' => 'entrada', 'cantidad' => 20, 'fecha' => now(),
        'motivo' => null, 'usuario_id' => $adminId,
    ]);

    // Venta confirmada de 5 unidades
    $ventaId = crearVentaConfirmada([
        'cliente_id' => $clienteId, 'usuario_id' => $adminId, 'resolucion_id' => $resoId,
        'prefijo' => 'FVE', 'consecutivo' => 1,
        'subtotal' => 1, 'total_iva' => 0, 'total' => 1,
    ]);
    crearDetalleVentaReporte([
        'venta_id' => $ventaId, 'producto_id' => $productoId, 'lote_id' => $loteId,
        'cantidad' => 5, 'precio_unitario' => 48000, 'porcentaje_iva' => 19,
        'base_gravable' => 1, 'valor_iva' => 1, 'subtotal' => 1,
    ]);

    // Venta anulada de 7 unidades — su reversión de stock inserta tipo='entrada'
    // con motivo='Anulación ...' y NO debe sumarse a "Recibido"
    $ventaAnuladaId = crearVentaConfirmada([
        'cliente_id' => $clienteId, 'usuario_id' => $adminId, 'resolucion_id' => $resoId,
        'prefijo' => 'FVE', 'consecutivo' => 2,
        'subtotal' => 1, 'total_iva' => 0, 'total' => 1,
        'estado' => 'anulada', 'motivo_anulacion' => 'test',
    ]);
    crearDetalleVentaReporte([
        'venta_id' => $ventaAnuladaId, 'producto_id' => $productoId, 'lote_id' => $loteId,
        'cantidad' => 7, 'precio_unitario' => 48000, 'porcentaje_iva' => 19,
        'base_gravable' => 1, 'valor_iva' => 1, 'subtotal' => 1,
    ]);
    DB::table('movimientos_inventario')->insert([
        'producto_id' => $productoId, 'lote_id' => $loteId,
        'tipo' => 'entrada', 'cantidad' => 7, 'fecha' => now(),
        'motivo' => 'Anulación FVE-00002', 'usuario_id' => $adminId,
    ]);

    $response = $this->get('/reportes/ventas-vs-entradas')->assertOk();
    $response->assertSee('Café VsEntradas');

    // Vendido = 5 (la venta anulada no cuenta); Recibido = 20 (solo la entrada real, no la reversión de 7)
    $html = $response->getContent();
    expect($html)->toContain('>5<');
    expect($html)->toContain('>20<');
    expect($html)->not->toContain('>27<'); // 20 + 7 sería el valor incorrecto si no se filtrara motivo
});

it('ventas vs entradas respeta el rango de fechas en ambos lados', function () {
    $adminId = DB::table('usuarios')->where('email', 'admin@cafesigev.com')->value('id');
    $resoId  = crearResolucionParaReporte($adminId, 'FVF');
    $clienteId = crearClienteParaReporte();

    ['productoId' => $productoId, 'loteId' => $loteId] = crearProductoParaReporte(['nombre' => 'Café Fuera Rango']);

    DB::table('movimientos_inventario')->insert([
        'producto_id' => $productoId, 'lote_id' => $loteId,
        'tipo' => 'entrada', 'cantidad' => 10, 'fecha' => now()->subYears(2),
        'motivo' => null, 'usuario_id' => $adminId,
    ]);

    $this->get('/reportes/ventas-vs-entradas?desde=' . now()->toDateString() . '&hasta=' . now()->toDateString())
        ->assertOk()
        ->assertDontSee('Café Fuera Rango');
});
```

- [ ] **Paso 2: Ejecutar — debe fallar (501)**

```bash
php artisan test tests/Feature/ReporteControllerTest.php --filter="ventas vs entradas"
```
Esperado: `FAIL`.

- [ ] **Paso 3: Implementar `ventasVsEntradas`**

```php
public function ventasVsEntradas(Request $request): View
{
    $this->requierePermiso('RPT_VER');

    $desde = $request->query('desde');
    $hasta = $request->query('hasta');

    $vendido = DB::table('detalle_ventas as dv')
        ->join('ventas as v', 'v.id', '=', 'dv.venta_id')
        ->where('v.estado', 'confirmada')
        ->when($desde, fn ($q) => $q->whereDate('v.fecha', '>=', $desde))
        ->when($hasta, fn ($q) => $q->whereDate('v.fecha', '<=', $hasta))
        ->groupBy('dv.producto_id')
        ->selectRaw('dv.producto_id, SUM(dv.cantidad) as total')
        ->pluck('total', 'producto_id');

    $recibido = DB::table('movimientos_inventario')
        ->where('tipo', 'entrada')
        ->whereNull('motivo')
        ->when($desde, fn ($q) => $q->whereDate('fecha', '>=', $desde))
        ->when($hasta, fn ($q) => $q->whereDate('fecha', '<=', $hasta))
        ->groupBy('producto_id')
        ->selectRaw('producto_id, SUM(cantidad) as total')
        ->pluck('total', 'producto_id');

    $productos = DB::table('productos')->where('estado', 'activo')->pluck('nombre', 'id');

    $filas = $productos->map(function ($nombre, $id) use ($vendido, $recibido) {
        $v = (int) ($vendido[$id] ?? 0);
        $r = (int) ($recibido[$id] ?? 0);
        return (object) [
            'etiqueta'   => $nombre,
            'vendido'    => $v,
            'recibido'   => $r,
            'diferencia' => $r - $v,
        ];
    })->values();

    return view('reportes.ventas-vs-entradas', compact('filas', 'desde', 'hasta'));
}
```

- [ ] **Paso 4: Crear `resources/views/reportes/ventas-vs-entradas.blade.php`**

```blade
{{-- resources/views/reportes/ventas-vs-entradas.blade.php --}}
@extends('layouts.app')
@section('titulo', 'Ventas vs. entradas')
@section('contenido')
<div class="container py-4">
    <h1 class="h4 mb-4">Ventas vs. entradas por producto</h1>

    <form method="GET" class="row g-2 align-items-end mb-4">
        @include('partials.filtro-fechas', ['desde' => $desde, 'hasta' => $hasta])
        <div class="col-auto">
            <button type="submit" class="btn btn-outline-secondary">Filtrar</button>
        </div>
    </form>

    @if($filas->isEmpty())
        <p class="text-muted">No hay productos activos para comparar.</p>
    @else
        <table class="table table-sm table-bordered">
            <thead class="table-light">
                <tr>
                    <th>Producto</th><th class="text-end">Vendido</th>
                    <th class="text-end">Recibido</th><th class="text-end">Diferencia</th>
                </tr>
            </thead>
            <tbody>
                @foreach($filas as $fila)
                <tr>
                    <td>{{ $fila->etiqueta }}</td>
                    <td class="text-end">{{ $fila->vendido }}</td>
                    <td class="text-end">{{ $fila->recibido }}</td>
                    <td class="text-end {{ $fila->diferencia < 0 ? 'text-danger' : 'text-success' }}">
                        {{ $fila->diferencia }}
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <a href="{{ route('reportes.index') }}" class="btn btn-outline-secondary btn-sm">← Volver a reportes</a>
</div>
@endsection
```

- [ ] **Paso 5: Ejecutar tests — deben pasar**

```bash
php artisan test tests/Feature/ReporteControllerTest.php
```
Esperado: todos pasan.

- [ ] **Paso 6: Ejecutar toda la suite para verificar que no se rompió nada**

```bash
php artisan test
```
Esperado: todos los tests del proyecto pasan.

- [ ] **Paso 7: Commit**

```bash
git add app/Http/Controllers/ReporteController.php resources/views/reportes/ventas-vs-entradas.blade.php tests/Feature/ReporteControllerTest.php
git commit -m "feat(rpt): reporte ventas vs. entradas, excluye reversión de anulación"
```

---

## Tarea 6: Verificación manual en el navegador

**Files:** ninguno (solo verificación)

- [ ] **Paso 1: Levantar el servidor**

```bash
php artisan serve
```

- [ ] **Paso 2: Iniciar sesión como Administrador**

Abrir `http://localhost:8000`, login con `admin@cafesigev.com` / `CafeSigev2026!`.

- [ ] **Paso 3: Verificar el link y el menú**

Confirmar que el link "Reportes" del nav lleva a `/reportes` y muestra las 4 tarjetas.

- [ ] **Paso 4: Probar cada reporte con datos reales**

- Registrar al menos una venta desde `/ventas/nueva` → `/reportes/mas-vendidos` debe mostrarla.
- Confirmar que `/reportes/ventas-por-vendedor` muestra al vendedor correcto.
- Confirmar que `/reportes/ingresos` muestra Base/IVA/Total coherentes con la venta.
- Anular esa venta desde `/ventas` → volver a `/reportes/ventas-vs-entradas` y confirmar que la reversión de stock **no** aparece sumada en "Recibido" (comparar contra `/inventario/movimientos` para la misma fecha).

- [ ] **Paso 5: Probar el guard de permiso**

Cerrar sesión, iniciar como un Vendedor (crear uno desde `/usuarios` si no existe) y confirmar que `/reportes` devuelve 403.

- [ ] **Paso 6: Registrar hallazgos**

Si surge algún hallazgo no obvio durante la verificación manual, agregarlo a una nueva bitácora `docs/bitacora-2026-12-04.md` (append) o a una bitácora nueva con fecha del día de ejecución, según corresponda.
