# 06-INV-Inventario Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Build the Inventario module: lotes con entrada transaccional de mercancía, ajustes/bajas manuales sobre lotes, existencias por producto con alerta de stock bajo, y el cierre de la doble contabilidad lotes↔producto que `productos.cantidad_disponible` dejó pendiente desde la sesión de Productos.

**Architecture:** Dos controladores nuevos — `LoteController` (ciclo de vida del lote: entrada, activar/desactivar, próximos a vencer) y `InventarioController` (existencias, historial de movimientos, ajuste manual) — ambos en zona `personal`, reutilizando `autorizarPropietario()`/`PRO_VER_TODAS` ya existentes de Productos para el chequeo de propiedad (sin permiso nuevo de "ver todas"). Toda escritura (`entrada`, ajuste manual) corre en `DB::transaction()` para mantener sincronizados `lotes.cantidad_disponible` y `productos.cantidad_disponible` — primera vez que el proyecto necesita una transacción multi-tabla real. `ProductoController` se modifica para que `cantidad_disponible` deje de ser editable directamente: pasa a ser un valor derivado que solo este módulo toca.

**Tech Stack:** Laravel 12, Eloquent, Blade + Bootstrap 5, Pest. Sin migraciones nuevas — `lotes` y `movimientos_inventario` ya existen desde el esqueleto.

**Spec:** `docs/superpowers/specs/2026-12-03-inventario-design.md`

---

### Task 1: Permission seeding — Vendedor gana `INV_ENTRADA`

**Files:**
- Modify: `database/seeders/RolesPermisosSeeder.php`
- Modify: `tests/Feature/SeedersTest.php`

- [ ] **Step 1: Update the test expectations first (red)**

In `tests/Feature/SeedersTest.php`, find the line
`expect(DB::table('rol_permisos')->where('rol_id', 2)->count())->toBe(12);`
and change it to:

```php
    expect(DB::table('rol_permisos')->where('rol_id', 2)->count())->toBe(13);
```

(`permisos` total stays `32` and Administrador's count stays `29` —
`INV_ENTRADA` ya existe como permiso, solo cambia a qué rol se le asigna por
defecto; Administrador lo recibe igual, vía la regla de exclusión existente,
independiente de este cambio.)

- [ ] **Step 2: Run the test to verify it fails**

```bash
php artisan test tests/Feature/SeedersTest.php
```

Expected: FAIL — el conteo real de `rol_id=2` sigue en 12.

- [ ] **Step 3: Update the seeder**

In `database/seeders/RolesPermisosSeeder.php`, find:

```php
        $codigosVendedor = ['PRO_CREAR', 'PRO_EDITAR', 'PRO_DESACTIVAR', 'PRO_VER_COSTOS', 'CLI_CREAR', 'CLI_EDITAR',
            'INV_CONSULTAR', 'FIN_ADMINISTRAR', 'VTA_REGISTRAR', 'VTA_CONSULTAR_PROPIAS', 'VTA_REIMPRIMIR', 'MSG_ATENDER'];
```

and change it to:

```php
        $codigosVendedor = ['PRO_CREAR', 'PRO_EDITAR', 'PRO_DESACTIVAR', 'PRO_VER_COSTOS', 'CLI_CREAR', 'CLI_EDITAR',
            'INV_CONSULTAR', 'INV_ENTRADA', 'FIN_ADMINISTRAR', 'VTA_REGISTRAR', 'VTA_CONSULTAR_PROPIAS', 'VTA_REIMPRIMIR', 'MSG_ATENDER'];
```

`INV_AJUSTAR` se mantiene fuera de esta lista — sigue siendo exclusivo de
Administrador por defecto, criterio ya acordado en el spec.

- [ ] **Step 4: Run the test to verify it passes**

```bash
php artisan test tests/Feature/SeedersTest.php
```

Expected: PASS.

- [ ] **Step 5: Run the full suite**

```bash
php artisan test
```

Expected: all 100 existing tests still pass.

- [ ] **Step 6: Commit**

```bash
git add database/seeders/RolesPermisosSeeder.php tests/Feature/SeedersTest.php
git commit -m "feat(inv): grant Vendedor the INV_ENTRADA permiso by default"
```

---

### Task 2: `Lote` model + `LoteController` — entrada, activar/desactivar, próximos a vencer

**Files:**
- Create: `app/Models/Lote.php`
- Create: `app/Http/Controllers/LoteController.php`
- Create: `resources/views/lotes/listar.blade.php`
- Create: `resources/views/lotes/formulario.blade.php`
- Create: `resources/views/lotes/por-vencer.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/LoteControllerTest.php`

- [ ] **Step 1: Write the failing tests**

```php
<?php
// tests/Feature/LoteControllerTest.php

use App\Models\Lote;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    $this->categoriaId = DB::table('categorias')->where('nombre', 'Café en grano')->value('id');
});

function crearProducto(int $categoriaId, int $vendedorId, string $codigo, array $overrides = []): Producto
{
    DB::table('productos')->insert(array_merge([
        'codigo' => $codigo,
        'nombre' => 'Café de Prueba',
        'categoria_id' => $categoriaId,
        'vendedor_id' => $vendedorId,
        'precio_compra' => 10000,
        'precio_venta' => 15000,
        'porcentaje_iva' => 19,
        'unidad_medida' => 'LB',
        'cantidad_disponible' => 0,
        'cantidad_minima' => 5,
        'estado' => 'activo',
    ], $overrides));

    return Producto::where('codigo', $codigo)->first();
}

test('a Vendedor with INV_ENTRADA registers an entrada for their own producto', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor.uno@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $vendedor = Usuario::where('email', 'vendedor.uno@cafesigev.com')->first();
    $producto = crearProducto($this->categoriaId, $vendedor->id, 'CAF-LOT-001');
    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $this->post('/lotes/entrada', [
        'producto_id' => $producto->id,
        'codigo' => 'LOTE-A',
        'fecha_vencimiento' => now()->addMonths(6)->toDateString(),
        'cantidad' => 20,
    ])->assertRedirect();

    $lote = Lote::where('producto_id', $producto->id)->where('codigo', 'LOTE-A')->first();
    expect($lote)->not->toBeNull();
    expect($lote->cantidad_disponible)->toBe(20);
    expect($producto->refresh()->cantidad_disponible)->toBe(20);

    $movimiento = MovimientoInventario::where('lote_id', $lote->id)->first();
    expect($movimiento->tipo)->toBe('entrada');
    expect($movimiento->cantidad)->toBe(20);
});

test('a second entrada with the same codigo sums to the existing lote instead of duplicating', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor.uno@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $vendedor = Usuario::where('email', 'vendedor.uno@cafesigev.com')->first();
    $producto = crearProducto($this->categoriaId, $vendedor->id, 'CAF-LOT-002');
    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $this->post('/lotes/entrada', [
        'producto_id' => $producto->id, 'codigo' => 'LOTE-A',
        'fecha_vencimiento' => now()->addMonths(6)->toDateString(), 'cantidad' => 20,
    ]);
    $this->post('/lotes/entrada', [
        'producto_id' => $producto->id, 'codigo' => 'LOTE-A',
        'fecha_vencimiento' => now()->addMonths(6)->toDateString(), 'cantidad' => 15,
    ]);

    expect(Lote::where('producto_id', $producto->id)->where('codigo', 'LOTE-A')->count())->toBe(1);
    $lote = Lote::where('producto_id', $producto->id)->where('codigo', 'LOTE-A')->first();
    expect($lote->cantidad_disponible)->toBe(35);
    expect($producto->refresh()->cantidad_disponible)->toBe(35);
});

test('the same lote codigo across different productos does not collide', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor.uno@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $vendedor = Usuario::where('email', 'vendedor.uno@cafesigev.com')->first();
    $productoUno = crearProducto($this->categoriaId, $vendedor->id, 'CAF-LOT-003');
    $productoDos = crearProducto($this->categoriaId, $vendedor->id, 'CAF-LOT-004');
    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $this->post('/lotes/entrada', [
        'producto_id' => $productoUno->id, 'codigo' => 'LOTE-X',
        'fecha_vencimiento' => now()->addMonths(6)->toDateString(), 'cantidad' => 10,
    ])->assertRedirect();
    $this->post('/lotes/entrada', [
        'producto_id' => $productoDos->id, 'codigo' => 'LOTE-X',
        'fecha_vencimiento' => now()->addMonths(6)->toDateString(), 'cantidad' => 5,
    ])->assertRedirect();

    expect(Lote::where('codigo', 'LOTE-X')->count())->toBe(2);
});

test('a Vendedor without PRO_VER_TODAS cannot register entrada for another Vendedors producto', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor.uno@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $vendedorUno = Usuario::where('email', 'vendedor.uno@cafesigev.com')->first();
    $productoAjeno = crearProducto($this->categoriaId, $vendedorUno->id, 'CAF-LOT-005');

    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Dos', 'email' => 'vendedor.dos@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'vendedor.dos@cafesigev.com', 'password' => 'Vendedor2026!']);

    $this->post('/lotes/entrada', [
        'producto_id' => $productoAjeno->id, 'codigo' => 'LOTE-A',
        'fecha_vencimiento' => now()->addMonths(6)->toDateString(), 'cantidad' => 10,
    ])->assertForbidden();
});

test('an Administrador can register entrada for any Vendedors producto', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor.uno@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $vendedor = Usuario::where('email', 'vendedor.uno@cafesigev.com')->first();
    $producto = crearProducto($this->categoriaId, $vendedor->id, 'CAF-LOT-006');

    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $this->post('/lotes/entrada', [
        'producto_id' => $producto->id, 'codigo' => 'LOTE-A',
        'fecha_vencimiento' => now()->addMonths(6)->toDateString(), 'cantidad' => 10,
    ])->assertRedirect();

    expect(Lote::where('producto_id', $producto->id)->count())->toBe(1);
});

test('a fecha_vencimiento before today fails validation', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor.uno@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $vendedor = Usuario::where('email', 'vendedor.uno@cafesigev.com')->first();
    $producto = crearProducto($this->categoriaId, $vendedor->id, 'CAF-LOT-007');
    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $response = $this->post('/lotes/entrada', [
        'producto_id' => $producto->id, 'codigo' => 'LOTE-A',
        'fecha_vencimiento' => now()->subDay()->toDateString(), 'cantidad' => 10,
    ]);

    $response->assertSessionHasErrors('fecha_vencimiento');
});

test('a cantidad of zero or less fails validation', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor.uno@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $vendedor = Usuario::where('email', 'vendedor.uno@cafesigev.com')->first();
    $producto = crearProducto($this->categoriaId, $vendedor->id, 'CAF-LOT-008');
    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $response = $this->post('/lotes/entrada', [
        'producto_id' => $producto->id, 'codigo' => 'LOTE-A',
        'fecha_vencimiento' => now()->addMonths(6)->toDateString(), 'cantidad' => 0,
    ]);

    $response->assertSessionHasErrors('cantidad');
});

test('toggling lote estado alternates without touching cantidad_disponible or creating a movimiento', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor.uno@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $vendedor = Usuario::where('email', 'vendedor.uno@cafesigev.com')->first();
    $producto = crearProducto($this->categoriaId, $vendedor->id, 'CAF-LOT-009');
    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $this->post('/lotes/entrada', [
        'producto_id' => $producto->id, 'codigo' => 'LOTE-A',
        'fecha_vencimiento' => now()->addMonths(6)->toDateString(), 'cantidad' => 20,
    ]);
    $lote = Lote::where('producto_id', $producto->id)->first();
    $movimientosAntes = MovimientoInventario::count();

    $this->post("/lotes/{$lote->id}/estado")->assertRedirect();

    $lote->refresh();
    expect($lote->estado)->toBe('inactivo');
    expect($lote->cantidad_disponible)->toBe(20);
    expect(MovimientoInventario::count())->toBe($movimientosAntes);
});

test('lotes por-vencer returns only active lotes with stock within range, including already expired', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor.uno@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $vendedor = Usuario::where('email', 'vendedor.uno@cafesigev.com')->first();
    $producto = crearProducto($this->categoriaId, $vendedor->id, 'CAF-LOT-010');

    DB::table('lotes')->insert([
        ['producto_id' => $producto->id, 'codigo' => 'DENTRO-RANGO', 'fecha_vencimiento' => now()->addDays(10)->toDateString(), 'fecha_ingreso' => now()->toDateString(), 'cantidad_disponible' => 5, 'estado' => 'activo'],
        ['producto_id' => $producto->id, 'codigo' => 'YA-VENCIDO', 'fecha_vencimiento' => now()->subDays(2)->toDateString(), 'fecha_ingreso' => now()->subDays(100)->toDateString(), 'cantidad_disponible' => 5, 'estado' => 'activo'],
        ['producto_id' => $producto->id, 'codigo' => 'SIN-STOCK', 'fecha_vencimiento' => now()->addDays(5)->toDateString(), 'fecha_ingreso' => now()->toDateString(), 'cantidad_disponible' => 0, 'estado' => 'activo'],
        ['producto_id' => $producto->id, 'codigo' => 'INACTIVO', 'fecha_vencimiento' => now()->addDays(5)->toDateString(), 'fecha_ingreso' => now()->toDateString(), 'cantidad_disponible' => 5, 'estado' => 'inactivo'],
        ['producto_id' => $producto->id, 'codigo' => 'FUERA-RANGO', 'fecha_vencimiento' => now()->addDays(60)->toDateString(), 'fecha_ingreso' => now()->toDateString(), 'cantidad_disponible' => 5, 'estado' => 'activo'],
    ]);

    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $response = $this->get('/lotes/por-vencer?dias=30');

    $response->assertOk()
        ->assertSee('DENTRO-RANGO')
        ->assertSee('YA-VENCIDO')
        ->assertDontSee('SIN-STOCK')
        ->assertDontSee('INACTIVO')
        ->assertDontSee('FUERA-RANGO');
});

test('a user without INV_ENTRADA or INV_CONSULTAR gets 403 on lotes routes', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Cliente Uno', 'email' => 'cliente.uno@cafesigev.com',
        'password_hash' => bcrypt('Cliente2026!'), 'rol_id' => 3, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'cliente.uno@cafesigev.com', 'password' => 'Cliente2026!']);

    $this->get('/lotes')->assertForbidden();
    $this->get('/lotes/entrada')->assertForbidden();
    $this->get('/lotes/por-vencer')->assertForbidden();
});
```

- [ ] **Step 2: Run tests to verify they fail**

```bash
php artisan test tests/Feature/LoteControllerTest.php
```

Expected: FAIL — route `/lotes` doesn't exist yet ("Class App\Models\Lote not found" / 404s).

- [ ] **Step 3: Write the `Lote` model**

```php
<?php
// app/Models/Lote.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Lote extends Model
{
    protected $table = 'lotes';
    public $timestamps = false;
    protected $fillable = [
        'producto_id', 'codigo', 'fecha_vencimiento', 'fecha_ingreso',
        'cantidad_disponible', 'estado',
    ];
    protected $casts = [
        'fecha_vencimiento' => 'date',
        'fecha_ingreso' => 'date',
    ];

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    public function estaVencido(): bool
    {
        return $this->fecha_vencimiento->isPast();
    }
}
```

- [ ] **Step 4: Write `LoteController`**

```php
<?php
// app/Http/Controllers/LoteController.php

namespace App\Http\Controllers;

use App\Models\Lote;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Support\Autorizacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LoteController extends Controller
{
    public function index(Request $request): View
    {
        $this->requierePermiso('INV_CONSULTAR');

        $productos = $this->productosDisponibles();
        $productoId = (int) $request->query('producto_id', $productos->first()->id ?? 0);
        $producto = $productos->firstWhere('id', $productoId);

        $lotes = $producto
            ? Lote::where('producto_id', $producto->id)->orderBy('fecha_vencimiento')->get()
            : collect();

        return view('lotes.listar', [
            'productos' => $productos,
            'producto' => $producto,
            'lotes' => $lotes,
        ]);
    }

    public function create(): View
    {
        $this->requierePermiso('INV_ENTRADA');

        return view('lotes.formulario', [
            'productos' => $this->productosDisponibles(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->requierePermiso('INV_ENTRADA');

        $datos = $request->validate([
            'producto_id' => ['required', 'integer', 'exists:productos,id'],
            'codigo' => ['required', 'string', 'max:30'],
            'fecha_vencimiento' => ['required', 'date', 'after_or_equal:today'],
            'cantidad' => ['required', 'integer', 'min:1'],
        ]);

        $producto = Producto::findOrFail($datos['producto_id']);
        $this->autorizarPropietario($producto->vendedor_id, 'PRO_VER_TODAS');

        DB::transaction(function () use ($datos, $producto) {
            $lote = Lote::firstOrCreate(
                ['producto_id' => $producto->id, 'codigo' => $datos['codigo']],
                ['fecha_vencimiento' => $datos['fecha_vencimiento'], 'fecha_ingreso' => today(), 'cantidad_disponible' => 0, 'estado' => 'activo']
            );

            $lote->increment('cantidad_disponible', $datos['cantidad']);
            $producto->increment('cantidad_disponible', $datos['cantidad']);

            MovimientoInventario::create([
                'producto_id' => $producto->id,
                'lote_id' => $lote->id,
                'tipo' => 'entrada',
                'cantidad' => $datos['cantidad'],
                'usuario_id' => Auth::id(),
            ]);
        });

        return redirect()->route('lotes.index', ['producto_id' => $producto->id])->with('exito', 'Entrada registrada.');
    }

    public function toggleEstado(Lote $lote): RedirectResponse
    {
        $this->requierePermiso('INV_ENTRADA');
        $this->autorizarPropietario($lote->producto->vendedor_id, 'PRO_VER_TODAS');

        $lote->update([
            'estado' => $lote->estado === 'activo' ? 'inactivo' : 'activo',
        ]);

        return redirect()->route('lotes.index', ['producto_id' => $lote->producto_id])->with('exito', 'Estado actualizado.');
    }

    public function porVencer(Request $request): View
    {
        $this->requierePermiso('INV_CONSULTAR');

        $dias = (int) $request->query('dias', 30);

        $query = Lote::with('producto')
            ->where('estado', 'activo')
            ->where('cantidad_disponible', '>', 0)
            ->where('fecha_vencimiento', '<=', today()->addDays($dias))
            ->orderBy('fecha_vencimiento');

        if (! Autorizacion::tienePermiso('PRO_VER_TODAS')) {
            $query->whereHas('producto', fn ($q) => $q->where('vendedor_id', Auth::id()));
        }

        return view('lotes.por-vencer', ['lotes' => $query->get(), 'dias' => $dias]);
    }

    private function productosDisponibles()
    {
        $query = Producto::where('estado', 'activo');

        if (! Autorizacion::tienePermiso('PRO_VER_TODAS')) {
            $query->where('vendedor_id', Auth::id());
        }

        return $query->orderBy('nombre')->get();
    }
}
```

`index()` filtra la lista de productos disponibles al propio Vendedor (salvo
`PRO_VER_TODAS`) y solo permite seleccionar un `producto_id` de esa lista —
si alguien manipula la URL con el id de un producto ajeno, simplemente no lo
encuentra en su propia colección (`firstWhere` devuelve `null`) y la vista
queda vacía, mismo patrón de "filtrar en vez de 403" que ya usa
`ProductoController::index()`. `store()` y `toggleEstado()`, al ser acciones
que escriben, sí usan `autorizarPropietario()` (403 explícito).

- [ ] **Step 5: Write `resources/views/lotes/listar.blade.php`**

```blade
{{-- resources/views/lotes/listar.blade.php --}}
@extends('layouts.app')

@section('titulo', 'Lotes')

@section('contenido')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">Lotes</h1>
        <div>
            @if (\App\Support\Autorizacion::tienePermiso('INV_ENTRADA'))
                <a href="{{ route('lotes.create') }}" class="btn btn-primary btn-sm">Registrar entrada</a>
            @endif
            <a href="{{ route('lotes.por-vencer') }}" class="btn btn-outline-secondary btn-sm">Próximos a vencer</a>
        </div>
    </div>

    @if (session('exito'))
        <div class="alert alert-success">{{ session('exito') }}</div>
    @endif

    <form method="GET" action="{{ route('lotes.index') }}" class="mb-4" style="max-width: 24rem;">
        <label for="producto_id" class="form-label">Producto</label>
        <select name="producto_id" id="producto_id" class="form-select" onchange="this.form.submit()">
            @foreach ($productos as $p)
                <option value="{{ $p->id }}" @selected($producto && $producto->id === $p->id)>{{ $p->codigo }} — {{ $p->nombre }}</option>
            @endforeach
        </select>
    </form>

    @if ($producto)
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>Código</th>
                    <th>Vencimiento</th>
                    <th>Cantidad disponible</th>
                    <th>Estado</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($lotes as $lote)
                    <tr class="{{ $lote->estaVencido() ? 'table-danger' : '' }}">
                        <td>{{ $lote->codigo }}</td>
                        <td>{{ $lote->fecha_vencimiento->toDateString() }}</td>
                        <td>{{ $lote->cantidad_disponible }}</td>
                        <td>{{ $lote->estado }}</td>
                        <td class="text-end">
                            @if (\App\Support\Autorizacion::tienePermiso('INV_ENTRADA'))
                                <form method="POST" action="{{ route('lotes.estado', $lote) }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-danger btn-sm">
                                        {{ $lote->estado === 'activo' ? 'Desactivar' : 'Activar' }}
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p>No hay productos disponibles.</p>
    @endif
@endsection
```

- [ ] **Step 6: Write `resources/views/lotes/formulario.blade.php`**

```blade
{{-- resources/views/lotes/formulario.blade.php --}}
@extends('layouts.app')

@section('titulo', 'Registrar entrada')

@section('contenido')
    <h1 class="h4 mb-3">Registrar entrada de mercancía</h1>

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('lotes.store') }}" style="max-width: 32rem;">
        @csrf

        <div class="mb-3">
            <label for="producto_id" class="form-label">Producto</label>
            <select name="producto_id" id="producto_id" class="form-select" required>
                <option value="">Seleccione…</option>
                @foreach ($productos as $producto)
                    <option value="{{ $producto->id }}" @selected(old('producto_id') == $producto->id)>{{ $producto->codigo }} — {{ $producto->nombre }}</option>
                @endforeach
            </select>
        </div>

        <div class="mb-3">
            <label for="codigo" class="form-label">Código de lote</label>
            <input type="text" name="codigo" id="codigo" class="form-control" value="{{ old('codigo') }}" required maxlength="30">
        </div>

        <div class="mb-3">
            <label for="fecha_vencimiento" class="form-label">Fecha de vencimiento</label>
            <input type="date" name="fecha_vencimiento" id="fecha_vencimiento" class="form-control" value="{{ old('fecha_vencimiento') }}" required min="{{ today()->toDateString() }}">
        </div>

        <div class="mb-3">
            <label for="cantidad" class="form-label">Cantidad</label>
            <input type="number" name="cantidad" id="cantidad" class="form-control" value="{{ old('cantidad') }}" required min="1">
        </div>

        <button type="submit" class="btn btn-primary">Guardar</button>
        <a href="{{ route('lotes.index') }}" class="btn btn-outline-secondary">Cancelar</a>
    </form>
@endsection
```

- [ ] **Step 7: Write `resources/views/lotes/por-vencer.blade.php`**

```blade
{{-- resources/views/lotes/por-vencer.blade.php --}}
@extends('layouts.app')

@section('titulo', 'Lotes próximos a vencer')

@section('contenido')
    <h1 class="h4 mb-3">Lotes próximos a vencer ({{ $dias }} días)</h1>

    <table class="table table-striped">
        <thead>
            <tr>
                <th>Producto</th>
                <th>Lote</th>
                <th>Vencimiento</th>
                <th>Cantidad disponible</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($lotes as $lote)
                <tr class="{{ $lote->estaVencido() ? 'table-danger' : 'table-warning' }}">
                    <td>{{ $lote->producto->codigo }} — {{ $lote->producto->nombre }}</td>
                    <td>{{ $lote->codigo }}</td>
                    <td>{{ $lote->fecha_vencimiento->toDateString() }}</td>
                    <td>{{ $lote->cantidad_disponible }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endsection
```

- [ ] **Step 8: Add the routes**

In `routes/web.php`, add the import right before
`use App\Http\Controllers\PerfilClienteController;`:

```php
use App\Http\Controllers\LoteController;
```

Then add a new route group right after the Clientes group (after the
closing `});` that follows `clientes.estado`) and before the `zona:cliente`
mi-perfil group:

```php
Route::middleware(['auth', 'zona:personal'])->group(function () {
    Route::get('/lotes', [LoteController::class, 'index'])->name('lotes.index');
    Route::get('/lotes/entrada', [LoteController::class, 'create'])->name('lotes.create');
    Route::post('/lotes/entrada', [LoteController::class, 'store'])->name('lotes.store');
    Route::post('/lotes/{lote}/estado', [LoteController::class, 'toggleEstado'])->name('lotes.estado');
    Route::get('/lotes/por-vencer', [LoteController::class, 'porVencer'])->name('lotes.por-vencer');
});
```

- [ ] **Step 9: Run tests to verify they pass**

```bash
php artisan test tests/Feature/LoteControllerTest.php
```

Expected: PASS (10 tests).

- [ ] **Step 10: Run the full suite**

```bash
php artisan test
```

Expected: 110 total (100 existing + 10 new).

- [ ] **Step 11: Commit**

```bash
git add app/Models/Lote.php app/Http/Controllers/LoteController.php resources/views/lotes routes/web.php tests/Feature/LoteControllerTest.php
git commit -m "feat(inv): add Lote model and LoteController with transactional entrada"
```

---

### Task 3: `MovimientoInventario` model + `InventarioController` — existencias, historial, ajuste manual

**Files:**
- Create: `app/Models/MovimientoInventario.php`
- Create: `app/Http/Controllers/InventarioController.php`
- Create: `resources/views/inventario/existencias.blade.php`
- Create: `resources/views/inventario/movimientos.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/InventarioControllerTest.php`

- [ ] **Step 1: Write the failing tests**

```php
<?php
// tests/Feature/InventarioControllerTest.php

use App\Models\Lote;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    $this->categoriaId = DB::table('categorias')->where('nombre', 'Café en grano')->value('id');
});

function crearProductoInventario(int $categoriaId, int $vendedorId, string $codigo, array $overrides = []): Producto
{
    DB::table('productos')->insert(array_merge([
        'codigo' => $codigo,
        'nombre' => 'Café de Inventario',
        'categoria_id' => $categoriaId,
        'vendedor_id' => $vendedorId,
        'precio_compra' => 10000,
        'precio_venta' => 15000,
        'porcentaje_iva' => 19,
        'unidad_medida' => 'LB',
        'cantidad_disponible' => 0,
        'cantidad_minima' => 5,
        'estado' => 'activo',
    ], $overrides));

    return Producto::where('codigo', $codigo)->first();
}

function crearLoteDirecto(int $productoId, string $codigo, array $overrides = []): int
{
    DB::table('lotes')->insert(array_merge([
        'producto_id' => $productoId,
        'codigo' => $codigo,
        'fecha_vencimiento' => now()->addMonths(6)->toDateString(),
        'fecha_ingreso' => now()->toDateString(),
        'cantidad_disponible' => 50,
        'estado' => 'activo',
    ], $overrides));

    return DB::table('lotes')->where('producto_id', $productoId)->where('codigo', $codigo)->value('id');
}

test('index lists only the Vendedors own productos and flags low stock', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor.uno@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $vendedorUno = Usuario::where('email', 'vendedor.uno@cafesigev.com')->first();
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Dos', 'email' => 'vendedor.dos@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $vendedorDos = Usuario::where('email', 'vendedor.dos@cafesigev.com')->first();

    crearProductoInventario($this->categoriaId, $vendedorUno->id, 'CAF-INV-001', ['nombre' => 'Producto Propio', 'cantidad_disponible' => 2]);
    crearProductoInventario($this->categoriaId, $vendedorDos->id, 'CAF-INV-002', ['nombre' => 'Producto Ajeno', 'cantidad_disponible' => 20]);

    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $response = $this->get('/inventario');

    $response->assertOk()->assertSee('Producto Propio')->assertDontSee('Producto Ajeno')->assertSee('table-danger', false);
});

test('movimientos filters by producto_id', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);
    $adminId = Usuario::where('email', 'admin@cafesigev.com')->value('id');

    $productoA = crearProductoInventario($this->categoriaId, $adminId, 'CAF-INV-030');
    $productoB = crearProductoInventario($this->categoriaId, $adminId, 'CAF-INV-031');
    $loteA = crearLoteDirecto($productoA->id, 'LOTE-A');
    $loteB = crearLoteDirecto($productoB->id, 'LOTE-B');

    DB::table('movimientos_inventario')->insert([
        'producto_id' => $productoA->id, 'lote_id' => $loteA, 'tipo' => 'entrada', 'cantidad' => 10, 'usuario_id' => $adminId, 'fecha' => now(),
    ]);
    DB::table('movimientos_inventario')->insert([
        'producto_id' => $productoB->id, 'lote_id' => $loteB, 'tipo' => 'entrada', 'cantidad' => 10, 'usuario_id' => $adminId, 'fecha' => now(),
    ]);

    $response = $this->get("/inventario/movimientos?producto_id={$productoA->id}");

    $response->assertOk()->assertSee('CAF-INV-030')->assertDontSee('CAF-INV-031');
});

test('movimientos filters by tipo', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);
    $adminId = Usuario::where('email', 'admin@cafesigev.com')->value('id');

    $producto = crearProductoInventario($this->categoriaId, $adminId, 'CAF-INV-032');
    $lote = crearLoteDirecto($producto->id, 'LOTE-C', ['cantidad_disponible' => 1000]);

    DB::table('movimientos_inventario')->insert([
        'producto_id' => $producto->id, 'lote_id' => $lote, 'tipo' => 'entrada', 'cantidad' => 777, 'usuario_id' => $adminId, 'fecha' => now(),
    ]);
    DB::table('movimientos_inventario')->insert([
        'producto_id' => $producto->id, 'lote_id' => $lote, 'tipo' => 'ajuste_negativo', 'cantidad' => 333, 'usuario_id' => $adminId, 'fecha' => now(), 'motivo' => 'Merma',
    ]);

    $response = $this->get('/inventario/movimientos?tipo=ajuste_negativo');

    $response->assertOk()->assertSee('333')->assertDontSee('777');
});

test('movimientos filters by date range', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);
    $adminId = Usuario::where('email', 'admin@cafesigev.com')->value('id');

    $producto = crearProductoInventario($this->categoriaId, $adminId, 'CAF-INV-033');
    $lote = crearLoteDirecto($producto->id, 'LOTE-D', ['cantidad_disponible' => 1000]);

    DB::table('movimientos_inventario')->insert([
        'producto_id' => $producto->id, 'lote_id' => $lote, 'tipo' => 'ajuste_positivo', 'cantidad' => 111, 'usuario_id' => $adminId, 'fecha' => now()->subDays(10), 'motivo' => 'Antiguo',
    ]);
    DB::table('movimientos_inventario')->insert([
        'producto_id' => $producto->id, 'lote_id' => $lote, 'tipo' => 'ajuste_positivo', 'cantidad' => 222, 'usuario_id' => $adminId, 'fecha' => now(), 'motivo' => 'Reciente',
    ]);

    $response = $this->get('/inventario/movimientos?desde=' . now()->subDays(2)->toDateString());

    $response->assertOk()->assertSee('222')->assertDontSee('111');
});

test('registering an ajuste_positivo sums to lote and producto and records the motivo', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);
    $adminId = Usuario::where('email', 'admin@cafesigev.com')->value('id');

    $producto = crearProductoInventario($this->categoriaId, $adminId, 'CAF-INV-040', ['cantidad_disponible' => 10]);
    $loteId = crearLoteDirecto($producto->id, 'LOTE-E', ['cantidad_disponible' => 10]);

    $this->post('/inventario/movimiento', [
        'lote_id' => $loteId, 'tipo' => 'ajuste_positivo', 'cantidad' => 5, 'motivo' => 'Conteo físico halló de más',
    ])->assertRedirect('/inventario/movimientos');

    expect(Lote::find($loteId)->cantidad_disponible)->toBe(15);
    expect($producto->refresh()->cantidad_disponible)->toBe(15);
    $movimiento = MovimientoInventario::where('lote_id', $loteId)->where('tipo', 'ajuste_positivo')->first();
    expect($movimiento->motivo)->toBe('Conteo físico halló de más');
});

test('an ajuste_negativo that would leave the lote negative fails validation', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);
    $adminId = Usuario::where('email', 'admin@cafesigev.com')->value('id');

    $producto = crearProductoInventario($this->categoriaId, $adminId, 'CAF-INV-041');
    $loteId = crearLoteDirecto($producto->id, 'LOTE-F', ['cantidad_disponible' => 5]);

    $response = $this->post('/inventario/movimiento', [
        'lote_id' => $loteId, 'tipo' => 'ajuste_negativo', 'cantidad' => 10, 'motivo' => 'Faltante',
    ]);

    $response->assertSessionHasErrors('cantidad');
    expect(Lote::find($loteId)->cantidad_disponible)->toBe(5);
});

test('a valid baja_vencimiento subtracts correctly from lote and producto', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);
    $adminId = Usuario::where('email', 'admin@cafesigev.com')->value('id');

    $producto = crearProductoInventario($this->categoriaId, $adminId, 'CAF-INV-042', ['cantidad_disponible' => 20]);
    $loteId = crearLoteDirecto($producto->id, 'LOTE-G', ['cantidad_disponible' => 20]);

    $this->post('/inventario/movimiento', [
        'lote_id' => $loteId, 'tipo' => 'baja_vencimiento', 'cantidad' => 8, 'motivo' => 'Lote vencido, se descarta',
    ])->assertRedirect('/inventario/movimientos');

    expect(Lote::find($loteId)->cantidad_disponible)->toBe(12);
    expect($producto->refresh()->cantidad_disponible)->toBe(12);
});

test('submitting tipo entrada, salida, or devolucion to the manual endpoint is rejected', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);
    $adminId = Usuario::where('email', 'admin@cafesigev.com')->value('id');

    $producto = crearProductoInventario($this->categoriaId, $adminId, 'CAF-INV-043');
    $loteId = crearLoteDirecto($producto->id, 'LOTE-H', ['cantidad_disponible' => 20]);

    foreach (['entrada', 'salida', 'devolucion'] as $tipoRechazado) {
        $response = $this->post('/inventario/movimiento', [
            'lote_id' => $loteId, 'tipo' => $tipoRechazado, 'cantidad' => 5, 'motivo' => 'Intento inválido',
        ]);
        $response->assertSessionHasErrors('tipo');
    }

    expect(MovimientoInventario::where('lote_id', $loteId)->count())->toBe(0);
});

test('a Vendedor without INV_AJUSTAR gets 403 when attempting to register a movimiento', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor.uno@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $vendedor = Usuario::where('email', 'vendedor.uno@cafesigev.com')->first();
    $producto = crearProductoInventario($this->categoriaId, $vendedor->id, 'CAF-INV-044');
    $loteId = crearLoteDirecto($producto->id, 'LOTE-I', ['cantidad_disponible' => 20]);

    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $this->post('/inventario/movimiento', [
        'lote_id' => $loteId, 'tipo' => 'ajuste_positivo', 'cantidad' => 5, 'motivo' => 'Conteo',
    ])->assertForbidden();
});

test('a Vendedor granted INV_AJUSTAR can only adjust lotes of their own productos', function () {
    $permisoAjustarId = DB::table('permisos')->where('codigo', 'INV_AJUSTAR')->value('id');
    DB::table('rol_permisos')->insert(['rol_id' => 2, 'permiso_id' => $permisoAjustarId]);

    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor.uno@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $vendedorUno = Usuario::where('email', 'vendedor.uno@cafesigev.com')->first();
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Dos', 'email' => 'vendedor.dos@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $vendedorDos = Usuario::where('email', 'vendedor.dos@cafesigev.com')->first();

    $productoUno = crearProductoInventario($this->categoriaId, $vendedorUno->id, 'CAF-INV-050');
    $loteUno = crearLoteDirecto($productoUno->id, 'LOTE-PROPIO', ['cantidad_disponible' => 20]);

    $this->post('/login', ['email' => 'vendedor.dos@cafesigev.com', 'password' => 'Vendedor2026!']);

    $this->post('/inventario/movimiento', [
        'lote_id' => $loteUno, 'tipo' => 'ajuste_positivo', 'cantidad' => 5, 'motivo' => 'Conteo físico',
    ])->assertForbidden();

    $this->post('/logout');
    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $this->post('/inventario/movimiento', [
        'lote_id' => $loteUno, 'tipo' => 'ajuste_positivo', 'cantidad' => 5, 'motivo' => 'Conteo físico',
    ])->assertRedirect();

    expect(Lote::find($loteUno)->cantidad_disponible)->toBe(25);
});
```

- [ ] **Step 2: Run tests to verify they fail**

```bash
php artisan test tests/Feature/InventarioControllerTest.php
```

Expected: FAIL — route `/inventario` doesn't exist yet.

- [ ] **Step 3: Write the `MovimientoInventario` model**

```php
<?php
// app/Models/MovimientoInventario.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MovimientoInventario extends Model
{
    protected $table = 'movimientos_inventario';
    public $timestamps = false;
    protected $fillable = [
        'producto_id', 'lote_id', 'tipo', 'cantidad', 'fecha', 'motivo', 'usuario_id',
    ];

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    public function lote(): BelongsTo
    {
        return $this->belongsTo(Lote::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class);
    }
}
```

- [ ] **Step 4: Write `InventarioController`**

```php
<?php
// app/Http/Controllers/InventarioController.php

namespace App\Http\Controllers;

use App\Models\Lote;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Support\Autorizacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InventarioController extends Controller
{
    private const TIPOS_AJUSTE_MANUAL = ['ajuste_positivo', 'ajuste_negativo', 'baja_vencimiento'];

    public function index(): View
    {
        $this->requierePermiso('INV_CONSULTAR');

        $query = Producto::where('estado', 'activo')->orderBy('nombre');

        if (! Autorizacion::tienePermiso('PRO_VER_TODAS')) {
            $query->where('vendedor_id', Auth::id());
        }

        return view('inventario.existencias', ['productos' => $query->get()]);
    }

    public function movimientos(Request $request): View
    {
        $this->requierePermiso('INV_CONSULTAR');

        $query = MovimientoInventario::with(['producto', 'lote']);

        if (! Autorizacion::tienePermiso('PRO_VER_TODAS')) {
            $query->whereHas('producto', fn ($q) => $q->where('vendedor_id', Auth::id()));
        }

        if ($request->filled('producto_id')) {
            $query->where('producto_id', $request->input('producto_id'));
        }
        if ($request->filled('tipo')) {
            $query->where('tipo', $request->input('tipo'));
        }
        if ($request->filled('desde')) {
            $query->whereDate('fecha', '>=', $request->input('desde'));
        }
        if ($request->filled('hasta')) {
            $query->whereDate('fecha', '<=', $request->input('hasta'));
        }

        $lotesDisponibles = Lote::with('producto')
            ->where('estado', 'activo')
            ->where('cantidad_disponible', '>', 0)
            ->when(
                ! Autorizacion::tienePermiso('PRO_VER_TODAS'),
                fn ($q) => $q->whereHas('producto', fn ($q2) => $q2->where('vendedor_id', Auth::id()))
            )
            ->orderBy('fecha_vencimiento')
            ->get();

        return view('inventario.movimientos', [
            'movimientos' => $query->orderByDesc('fecha')->get(),
            'lotesDisponibles' => $lotesDisponibles,
            'filtros' => $request->only(['producto_id', 'tipo', 'desde', 'hasta']),
        ]);
    }

    public function registrarMovimiento(Request $request): RedirectResponse
    {
        $this->requierePermiso('INV_AJUSTAR');

        $datos = $request->validate([
            'lote_id' => ['required', 'integer', Rule::exists('lotes', 'id')->where('estado', 'activo')],
            'tipo' => ['required', 'string', Rule::in(self::TIPOS_AJUSTE_MANUAL)],
            'cantidad' => ['required', 'integer', 'min:1'],
            'motivo' => ['required', 'string', 'max:255'],
        ]);

        $lote = Lote::findOrFail($datos['lote_id']);
        $this->autorizarPropietario($lote->producto->vendedor_id, 'PRO_VER_TODAS');

        if ($datos['tipo'] !== 'ajuste_positivo' && $datos['cantidad'] > $lote->cantidad_disponible) {
            return back()->withErrors(['cantidad' => 'La cantidad no puede superar la existencia disponible del lote.'])->withInput();
        }

        DB::transaction(function () use ($datos, $lote) {
            $direccion = $datos['tipo'] === 'ajuste_positivo' ? 1 : -1;

            $lote->increment('cantidad_disponible', $direccion * $datos['cantidad']);
            Producto::where('id', $lote->producto_id)->increment('cantidad_disponible', $direccion * $datos['cantidad']);

            MovimientoInventario::create([
                'producto_id' => $lote->producto_id,
                'lote_id' => $lote->id,
                'tipo' => $datos['tipo'],
                'cantidad' => $datos['cantidad'],
                'motivo' => $datos['motivo'],
                'usuario_id' => Auth::id(),
            ]);
        });

        return redirect()->route('inventario.movimientos')->with('exito', 'Movimiento registrado.');
    }
}
```

- [ ] **Step 5: Write `resources/views/inventario/existencias.blade.php`**

```blade
{{-- resources/views/inventario/existencias.blade.php --}}
@extends('layouts.app')

@section('titulo', 'Inventario')

@section('contenido')
    <h1 class="h4 mb-3">Existencias</h1>

    <table class="table table-striped">
        <thead>
            <tr>
                <th>Código</th>
                <th>Nombre</th>
                <th>Cantidad disponible</th>
                <th>Cantidad mínima</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($productos as $producto)
                <tr class="{{ $producto->cantidad_disponible < $producto->cantidad_minima ? 'table-danger' : '' }}">
                    <td>{{ $producto->codigo }}</td>
                    <td>{{ $producto->nombre }}</td>
                    <td>{{ $producto->cantidad_disponible }}</td>
                    <td>{{ $producto->cantidad_minima }}</td>
                    <td class="text-end">
                        <a href="{{ route('lotes.index', ['producto_id' => $producto->id]) }}" class="btn btn-outline-secondary btn-sm">Ver lotes</a>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endsection
```

- [ ] **Step 6: Write `resources/views/inventario/movimientos.blade.php`**

```blade
{{-- resources/views/inventario/movimientos.blade.php --}}
@extends('layouts.app')

@section('titulo', 'Movimientos de inventario')

@section('contenido')
    <h1 class="h4 mb-3">Movimientos de inventario</h1>

    @if (session('exito'))
        <div class="alert alert-success">{{ session('exito') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="GET" action="{{ route('inventario.movimientos') }}" class="row g-2 mb-4">
        <div class="col-auto">
            <input type="number" name="producto_id" class="form-control" placeholder="ID de producto" value="{{ $filtros['producto_id'] ?? '' }}">
        </div>
        <div class="col-auto">
            <select name="tipo" class="form-select">
                <option value="">Todos los tipos</option>
                @foreach (['entrada', 'salida', 'ajuste_positivo', 'ajuste_negativo', 'baja_vencimiento', 'devolucion'] as $tipo)
                    <option value="{{ $tipo }}" @selected(($filtros['tipo'] ?? '') === $tipo)>{{ $tipo }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-auto">
            <input type="date" name="desde" class="form-control" value="{{ $filtros['desde'] ?? '' }}">
        </div>
        <div class="col-auto">
            <input type="date" name="hasta" class="form-control" value="{{ $filtros['hasta'] ?? '' }}">
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-outline-secondary">Filtrar</button>
        </div>
    </form>

    <table class="table table-striped mb-5">
        <thead>
            <tr>
                <th>Fecha</th>
                <th>Producto</th>
                <th>Lote</th>
                <th>Tipo</th>
                <th>Cantidad</th>
                <th>Motivo</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($movimientos as $movimiento)
                <tr>
                    <td>{{ $movimiento->fecha }}</td>
                    <td>{{ $movimiento->producto->codigo }}</td>
                    <td>{{ $movimiento->lote->codigo }}</td>
                    <td>{{ $movimiento->tipo }}</td>
                    <td>{{ $movimiento->cantidad }}</td>
                    <td>{{ $movimiento->motivo }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if (\App\Support\Autorizacion::tienePermiso('INV_AJUSTAR'))
        <h2 class="h5 mb-3">Registrar ajuste</h2>
        <form method="POST" action="{{ route('inventario.movimiento') }}" style="max-width: 32rem;">
            @csrf

            <div class="mb-3">
                <label for="lote_id" class="form-label">Lote</label>
                <select name="lote_id" id="lote_id" class="form-select" required>
                    <option value="">Seleccione…</option>
                    @foreach ($lotesDisponibles as $lote)
                        <option value="{{ $lote->id }}" @selected(old('lote_id') == $lote->id)>
                            {{ $lote->producto->codigo }} — {{ $lote->codigo }} ({{ $lote->cantidad_disponible }} disp.)
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="mb-3">
                <label for="tipo" class="form-label">Tipo</label>
                <select name="tipo" id="tipo" class="form-select" required>
                    <option value="ajuste_positivo" @selected(old('tipo') === 'ajuste_positivo')>Ajuste positivo</option>
                    <option value="ajuste_negativo" @selected(old('tipo') === 'ajuste_negativo')>Ajuste negativo</option>
                    <option value="baja_vencimiento" @selected(old('tipo') === 'baja_vencimiento')>Baja por vencimiento</option>
                </select>
            </div>

            <div class="mb-3">
                <label for="cantidad" class="form-label">Cantidad</label>
                <input type="number" name="cantidad" id="cantidad" class="form-control" value="{{ old('cantidad') }}" required min="1">
            </div>

            <div class="mb-3">
                <label for="motivo" class="form-label">Motivo</label>
                <textarea name="motivo" id="motivo" class="form-control" required maxlength="255">{{ old('motivo') }}</textarea>
            </div>

            <button type="submit" class="btn btn-primary">Registrar</button>
        </form>
    @endif
@endsection
```

- [ ] **Step 7: Add the routes**

In `routes/web.php`, add the import right before
`use App\Http\Controllers\LoteController;` (added in Task 2):

```php
use App\Http\Controllers\InventarioController;
```

Then add a new route group right after the Lotes group (added in Task 2)
and before the `zona:cliente` mi-perfil group:

```php
Route::middleware(['auth', 'zona:personal'])->group(function () {
    Route::get('/inventario', [InventarioController::class, 'index'])->name('inventario.index');
    Route::get('/inventario/movimientos', [InventarioController::class, 'movimientos'])->name('inventario.movimientos');
    Route::post('/inventario/movimiento', [InventarioController::class, 'registrarMovimiento'])->name('inventario.movimiento');
});
```

- [ ] **Step 8: Run tests to verify they pass**

```bash
php artisan test tests/Feature/InventarioControllerTest.php
```

Expected: PASS (10 tests).

- [ ] **Step 9: Run the full suite**

```bash
php artisan test
```

Expected: 120 total (110 existing + 10 new).

- [ ] **Step 10: Commit**

```bash
git add app/Models/MovimientoInventario.php app/Http/Controllers/InventarioController.php resources/views/inventario routes/web.php tests/Feature/InventarioControllerTest.php
git commit -m "feat(inv): add existencias, historial de movimientos, and manual ajuste"
```

---

### Task 4: Integración con Productos — `cantidad_disponible` pasa a solo lectura

**Files:**
- Modify: `app/Http/Controllers/ProductoController.php`
- Modify: `resources/views/productos/formulario.blade.php`
- Modify: `tests/Feature/ProductoControllerTest.php`

- [ ] **Step 1: Write the failing tests first (red)**

In `tests/Feature/ProductoControllerTest.php`, find the `datosProducto()`
helper:

```php
function datosProducto(int $categoriaId, array $overrides = []): array
{
    return array_merge([
        'codigo' => 'CAF-100',
        'nombre' => 'Café Especial',
        'descripcion' => 'Lote de prueba',
        'categoria_id' => $categoriaId,
        'finca_id' => '',
        'precio_compra' => 10000,
        'precio_venta' => 15000,
        'porcentaje_iva' => 19,
        'unidad_medida' => 'LB',
        'cantidad_disponible' => 50,
        'cantidad_minima' => 5,
    ], $overrides);
}
```

and remove the `'cantidad_disponible' => 50,` line:

```php
function datosProducto(int $categoriaId, array $overrides = []): array
{
    return array_merge([
        'codigo' => 'CAF-100',
        'nombre' => 'Café Especial',
        'descripcion' => 'Lote de prueba',
        'categoria_id' => $categoriaId,
        'finca_id' => '',
        'precio_compra' => 10000,
        'precio_venta' => 15000,
        'porcentaje_iva' => 19,
        'unidad_medida' => 'LB',
        'cantidad_minima' => 5,
    ], $overrides);
}
```

Then append these two tests to the end of the file:

```php
test('creating a producto ignores any cantidad_disponible sent and defaults to 0', function () {
    crearVendedor('vendedor.uno@cafesigev.com');
    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $this->post('/productos', datosProducto($this->categoriaId, ['cantidad_disponible' => 999]))
        ->assertRedirect('/productos');

    $creado = Producto::where('codigo', 'CAF-100')->first();
    expect($creado->cantidad_disponible)->toBe(0);
});

test('updating a producto ignores any cantidad_disponible sent and keeps its current value', function () {
    $vendedor = crearVendedor('vendedor.uno@cafesigev.com');
    DB::table('productos')->insert(datosProducto($this->categoriaId, [
        'codigo' => 'CAF-500', 'nombre' => 'Original', 'vendedor_id' => $vendedor->id,
        'finca_id' => null, 'estado' => 'activo', 'cantidad_disponible' => 50,
    ]));
    $producto = Producto::where('codigo', 'CAF-500')->first();
    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $this->put("/productos/{$producto->id}", datosProducto($this->categoriaId, [
        'codigo' => 'CAF-500', 'cantidad_disponible' => 999,
    ]))->assertRedirect('/productos');

    expect($producto->refresh()->cantidad_disponible)->toBe(50);
});
```

- [ ] **Step 2: Run tests to verify they fail**

```bash
php artisan test tests/Feature/ProductoControllerTest.php
```

Expected: FAIL — `cantidad_disponible` is still `required` in
`validarDatos()`, so the two new tests get a validation error instead of the
behavior they check, and every other existing test in this file that relied
on the removed default value also breaks (`cantidad_disponible` is
`required`, and the helper no longer sends it).

- [ ] **Step 3: Remove `cantidad_disponible` from `ProductoController`'s validation**

In `app/Http/Controllers/ProductoController.php`, inside `validarDatos()`,
find:

```php
            'unidad_medida' => ['required', 'string', Rule::in(self::UNIDADES_MEDIDA)],
            'cantidad_disponible' => ['required', 'integer', 'min:0'],
            'cantidad_minima' => ['required', 'integer', 'min:0'],
```

and remove the middle line:

```php
            'unidad_medida' => ['required', 'string', Rule::in(self::UNIDADES_MEDIDA)],
            'cantidad_minima' => ['required', 'integer', 'min:0'],
```

- [ ] **Step 4: Make the field read-only in the form**

In `resources/views/productos/formulario.blade.php`, find:

```blade
        <div class="mb-3">
            <label for="cantidad_disponible" class="form-label">Cantidad disponible</label>
            <input type="number" name="cantidad_disponible" id="cantidad_disponible" class="form-control" min="0" required
                value="{{ old('cantidad_disponible', $producto->cantidad_disponible ?? 0) }}">
        </div>
```

and replace it with:

```blade
        <div class="mb-3">
            <label class="form-label">Cantidad disponible</label>
            <p class="form-control-plaintext">{{ $producto->cantidad_disponible ?? 0 }}</p>
            <div class="form-text">Se gestiona desde Inventario.</div>
        </div>
```

- [ ] **Step 5: Run tests to verify they pass**

```bash
php artisan test tests/Feature/ProductoControllerTest.php
```

Expected: PASS (20 tests — the 18 existing plus these 2).

- [ ] **Step 6: Run the full suite**

```bash
php artisan test
```

Expected: 122 total (120 existing + 2 new).

- [ ] **Step 7: Commit**

```bash
git add app/Http/Controllers/ProductoController.php resources/views/productos/formulario.blade.php tests/Feature/ProductoControllerTest.php
git commit -m "feat(inv): make productos.cantidad_disponible read-only, managed by Inventario"
```

---

### Task 5: Menu link — "Inventario"

**Files:**
- Modify: `resources/views/partials/menu.blade.php`
- Modify: `tests/Feature/MenuTest.php`

- [ ] **Step 1: Write the failing tests**

Add these to `tests/Feature/MenuTest.php`:

```php
test('the menu shows Inventario for a Vendedor, who has INV_CONSULTAR', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor.inventario@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'vendedor.inventario@cafesigev.com', 'password' => 'Vendedor2026!']);

    $this->get('/')->assertSee('Inventario');
});

test('the menu hides Inventario for a Cliente, who lacks INV_CONSULTAR, INV_ENTRADA, and INV_AJUSTAR', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Cliente Uno', 'email' => 'cliente.inventario@cafesigev.com',
        'password_hash' => bcrypt('Cliente2026!'), 'rol_id' => 3, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'cliente.inventario@cafesigev.com', 'password' => 'Cliente2026!']);

    $this->get('/')->assertDontSee('Inventario');
});
```

- [ ] **Step 2: Run tests to verify they fail**

```bash
php artisan test tests/Feature/MenuTest.php
```

Expected: FAIL — no "Inventario" link in the menu yet.

- [ ] **Step 3: Add the menu link**

In `resources/views/partials/menu.blade.php`, add this block right after
the `CLI_CREAR`/`CLI_EDITAR`/`CLI_DESACTIVAR`/"Clientes" block and before
the `USR_ADMINISTRAR`/"Usuarios" block:

```blade
            @if (\App\Support\Autorizacion::tienePermiso('INV_CONSULTAR') || \App\Support\Autorizacion::tienePermiso('INV_ENTRADA') || \App\Support\Autorizacion::tienePermiso('INV_AJUSTAR'))
                <li class="nav-item"><a class="nav-link" href="{{ route('inventario.index') }}">Inventario</a></li>
            @endif
```

- [ ] **Step 4: Run tests to verify they pass**

```bash
php artisan test tests/Feature/MenuTest.php
```

Expected: PASS (14 tests — the 12 existing plus these 2).

- [ ] **Step 5: Run the full suite**

```bash
php artisan test
```

Expected: 124 total (122 existing + 2 new).

- [ ] **Step 6: Commit**

```bash
git add resources/views/partials/menu.blade.php tests/Feature/MenuTest.php
git commit -m "feat(inv): add menu link for Inventario"
```

---

### Task 6: Full-suite verification

- [ ] **Step 1: Run everything**

```bash
php artisan test
```

Expected: all 124 tests pass.

- [ ] **Step 2: Fresh-install smoke test**

```bash
php artisan migrate:fresh --seed
php artisan serve &
curl -s -o /dev/null -w "%{http_code}\n" http://127.0.0.1:8000/login
kill %1
```

Expected: `200`. This module adds no migrations, so this mainly confirms
that nothing in the new controllers/views breaks app boot, and that the
seeder change from Task 1 doesn't break a fresh install.

- [ ] **Step 3: No further commit needed** — verification-only. If anything
  fails, fix it in the relevant task and re-commit there.

---

## Plan Self-Review

**Spec coverage:**
- §2 modelo de permisos → Task 1 (seeder: Vendedor gana `INV_ENTRADA`) y los
  chequeos de propiedad vía `autorizarPropietario()`/`PRO_VER_TODAS`
  reutilizados en Tasks 2 y 3 (sin permiso nuevo).
- §3 Lotes (rutas, campos, entrada transaccional, activar/desactivar,
  próximos a vencer) → Task 2.
- §4 Movimientos e inventario (existencias, historial con filtros, ajuste
  manual con validación cruzada) → Task 3.
- §5 integración con Productos (`cantidad_disponible` solo lectura) → Task 4.
- §6 modelos `Lote`/`MovimientoInventario` → Task 2 Step 3 y Task 3 Step 3.
- §7 Testing → cubierto incrementalmente en los archivos de prueba de
  Tasks 2, 3 y 4, calzando cada escenario listado en el spec.
- §8 fuera de alcance → respetado: no se producen movimientos `salida`ni
  `devolucion` automáticos, no se ofrece `devolucion` manual, no hay
  pantalla de reportes dedicada, no hay notificaciones proactivas, no hay
  trigger de base de datos para verificar vencimiento, no se reasigna
  `vendedor_id` ni se mueven lotes entre productos, y `Lote::diasParaVencer()`
  no se implementa (sin consumidor).
- Menú ("Inventario") → Task 5 — no estaba en una sección numerada del spec,
  pero sigue el mismo patrón ya establecido en todos los módulos anteriores
  (Fincas, Productos, Clientes), consistencia de UX esperada.

**Placeholder scan:** no `TBD`/`TODO`; cada paso muestra código completo, no
una descripción de qué código escribir.

**Type consistency:** `Lote::$fillable`/`$casts` (Task 2) incluyen
exactamente los campos que `LoteController::store()` escribe
(`producto_id`, `codigo`, `fecha_vencimiento`, `fecha_ingreso`,
`cantidad_disponible`, `estado`). `MovimientoInventario::$fillable`
(Task 3) incluye todo lo que tanto `LoteController::store()` (Task 2) como
`InventarioController::registrarMovimiento()` (Task 3) le pasan a
`MovimientoInventario::create()` — `producto_id`, `lote_id`, `tipo`,
`cantidad`, `motivo` (solo en Task 3; Task 2 lo omite, lo cual es válido
porque es nullable), `usuario_id`. Nombres de ruta
(`lotes.index/create/store/estado/por-vencer`,
`inventario.index/movimientos/movimiento`) son consistentes entre su
definición (Task 2 Step 8, Task 3 Step 7), ambos controladores, las cuatro
vistas nuevas, y el menú (Task 5). `autorizarPropietario(int, string)` —ya
existente desde Fincas— se invoca idénticamente en los tres puntos de
escritura (`LoteController::store()`/`toggleEstado()`,
`InventarioController::registrarMovimiento()`) con `'PRO_VER_TODAS'` como
segundo argumento, igual que en `ProductoController`.
