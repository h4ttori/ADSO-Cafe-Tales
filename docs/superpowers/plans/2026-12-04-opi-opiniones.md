# OPI — Opiniones — Plan de Implementación

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Implementar el módulo de Opiniones completo: migración + modelo, catálogo público mínimo de productos (listado + ficha con promedio y opiniones), publicar/editar/desactivar la propia opinión, "mis opiniones", y moderación de Administrador.

**Architecture:** Dos controladores nuevos — `CatalogoController` (solo lectura, catálogo público) y `OpinionController` (mutaciones + moderación) — ambos bajo `zona:cliente`. Sin tablas nuevas más allá de `opiniones`. El formulario de opinar/editar se consolida en un único flujo (`updateOrCreate`) en vez de los dos endpoints separados del RT original, aprovechando el índice único `(producto_id, usuario_id)`.

**Tech Stack:** Laravel 12, Pest, Bootstrap 5.3.9 (ya instalado).

**Spec de referencia:** `docs/superpowers/specs/2026-12-04-opi-opiniones-design.md`

---

## Mapa de archivos

### Nuevos
| Archivo | Responsabilidad |
|---|---|
| `database/migrations/2026_12_04_000002_create_opiniones_table.php` | Tabla `opiniones` con el único compuesto `(producto_id, usuario_id)` |
| `app/Models/Opinion.php` | Modelo con relaciones `producto()`/`usuario()` |
| `app/Http/Controllers/CatalogoController.php` | `index` (listado público) + `show` (ficha con promedio y opiniones) |
| `app/Http/Controllers/OpinionController.php` | `formulario`/`guardar`/`mias`/`desactivar`/`moderacion` |
| `resources/views/catalogo/index.blade.php` | Grid de productos activos |
| `resources/views/catalogo/ficha.blade.php` | Detalle + promedio + opiniones + botón opinar/editar |
| `resources/views/opiniones/formulario.blade.php` | Formulario calificación + comentario (crear/editar) |
| `resources/views/opiniones/mias.blade.php` | Listado propio del Cliente |
| `resources/views/opiniones/moderacion.blade.php` | Listado completo para Admin |
| `tests/Feature/CatalogoControllerTest.php` | Tests de listado y ficha |
| `tests/Feature/OpinionControllerTest.php` | Tests de formulario/guardar/mias/desactivar/moderación |

### Modificados
| Archivo | Qué cambia |
|---|---|
| `routes/web.php` | Nuevo bloque `zona:cliente` con las 6 rutas de catálogo/opiniones |
| `resources/views/partials/menu.blade.php` | Links "Catálogo" (sin gate), "Mis opiniones" (`OPI_PUBLICAR`), "Moderación de opiniones" (`OPI_MODERAR`) |

### Sin cambios (decisión explícita de la spec)
- `database/seeders/RolesPermisosSeeder.php` — `OPI_PUBLICAR`/`OPI_MODERAR` ya existen y ya están asignados correctamente.
- `app/Http/Controllers/ProductoController.php` y sus vistas — siguen siendo la administración `zona:personal` del catálogo, sin relación con las vistas públicas nuevas.

---

## Convenciones verificadas del proyecto (para evitar suposiciones incorrectas)

- Login de pruebas admin: `admin@cafesigev.com` / `CafeSigev2026!` (rol_id 1). No hay Vendedor (rol_id 2) ni Cliente (rol_id 3) sembrado por defecto — se crean inline en cada test, como ya hacen `VentaControllerTest.php` y `PerfilClienteControllerTest.php`.
- `usuarios.insignia_barista` es `BOOLEAN NOT NULL DEFAULT FALSE`, ya existe en la migración de usuarios — no se toca.
- `zona:cliente` (en `ZonaAcceso`) permite los tres roles (Administrador, Vendedor, Cliente) — mismo patrón ya usado por `/mis-compras` y `/mi-perfil`.
- No existe middleware `permiso:` en este proyecto — el guard de permiso siempre es `$this->requierePermiso('CODIGO')` dentro del método del controlador (`Controller.php`).
- Las migraciones de este proyecto usan `DB::unprepared(<<<SQL ... SQL)` con SQL crudo, no `Schema::create` con el builder fluido — seguir ese estilo.
- `Opinion::updateOrCreate` es el mecanismo central: el "crear" y el "editar" del RT original se consolidan en un solo POST idempotente por `(producto_id, usuario_id)`.

---

## Tarea 1: Migración y modelo `Opinion`

**Files:**
- Create: `database/migrations/2026_12_04_000002_create_opiniones_table.php`
- Create: `app/Models/Opinion.php`
- Test: `tests/Feature/CatalogoControllerTest.php` (esqueleto, solo para verificar que la tabla migra)

- [ ] **Paso 1: Crear la migración**

```php
<?php
// database/migrations/2026_12_04_000002_create_opiniones_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<SQL
            CREATE TABLE opiniones (
                id            INT AUTO_INCREMENT PRIMARY KEY,
                producto_id   INT           NOT NULL,
                usuario_id    INT           NOT NULL,
                calificacion  SMALLINT      NOT NULL,
                comentario    VARCHAR(1000) NOT NULL,
                fecha         DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
                estado        VARCHAR(20)   NOT NULL DEFAULT 'activo',
                UNIQUE KEY uq_opiniones_producto_usuario (producto_id, usuario_id),
                CONSTRAINT fk_opiniones_producto FOREIGN KEY (producto_id) REFERENCES productos (id) ON DELETE RESTRICT,
                CONSTRAINT fk_opiniones_usuario  FOREIGN KEY (usuario_id)  REFERENCES usuarios (id)  ON DELETE RESTRICT,
                CONSTRAINT ck_opiniones_calificacion CHECK (calificacion BETWEEN 1 AND 5),
                CONSTRAINT ck_opiniones_estado CHECK (estado IN ('activo', 'inactivo'))
            ) ENGINE=InnoDB;
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('opiniones');
    }
};
```

- [ ] **Paso 2: Crear el modelo `Opinion`**

```php
<?php
// app/Models/Opinion.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Opinion extends Model
{
    protected $table = 'opiniones';
    public $timestamps = false;
    protected $fillable = ['producto_id', 'usuario_id', 'calificacion', 'comentario', 'estado'];
    protected $casts = [
        'fecha' => 'datetime',
    ];

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class);
    }
}
```

- [ ] **Paso 3: Ejecutar migraciones para verificar que corre sin errores**

```bash
php artisan migrate
```
Esperado: la migración `2026_12_04_000002_create_opiniones_table` aparece como `Ran` sin errores (CHECK/FK/UNIQUE válidos).

- [ ] **Paso 4: Commit**

```bash
git add database/migrations/2026_12_04_000002_create_opiniones_table.php app/Models/Opinion.php
git commit -m "feat(opi): add opiniones table and Opinion model"
```

---

## Tarea 2: `CatalogoController` — listado público y ficha

**Files:**
- Create: `app/Http/Controllers/CatalogoController.php`
- Create: `resources/views/catalogo/index.blade.php`
- Create: `resources/views/catalogo/ficha.blade.php`
- Modify: `routes/web.php`
- Create: `tests/Feature/CatalogoControllerTest.php`

- [ ] **Paso 1: Escribir los tests que fallan**

```php
<?php
// tests/Feature/CatalogoControllerTest.php
use App\Models\Producto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);
});

function crearProductoParaCatalogo(array $overrides = []): Producto
{
    $vendedorId  = DB::table('usuarios')->where('email', 'admin@cafesigev.com')->value('id');
    $categoriaId = DB::table('categorias')->first()->id;

    return Producto::create(array_merge([
        'codigo'              => 'CAT-' . uniqid(),
        'nombre'              => 'Café Catálogo',
        'descripcion'         => 'Un café de prueba',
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
    ], $overrides));
}

it('el catálogo lista solo productos activos', function () {
    $activo = crearProductoParaCatalogo(['nombre' => 'Café Activo']);
    crearProductoParaCatalogo(['nombre' => 'Café Inactivo', 'codigo' => 'CAT-INACTIVO', 'estado' => 'inactivo']);

    $response = $this->get('/catalogo')->assertOk();
    $response->assertSee('Café Activo');
    $response->assertDontSee('Café Inactivo');
});

it('la ficha muestra "Sin calificaciones aún" cuando no hay opiniones', function () {
    $producto = crearProductoParaCatalogo();

    $this->get("/catalogo/{$producto->id}")
        ->assertOk()
        ->assertSee('Sin calificaciones aún');
});

it('la ficha muestra el promedio correcto y excluye opiniones inactivas', function () {
    $producto = crearProductoParaCatalogo();
    $adminId  = DB::table('usuarios')->where('email', 'admin@cafesigev.com')->value('id');

    $clienteId = DB::table('usuarios')->insertGetId([
        'nombre' => 'Cliente Catálogo', 'email' => 'cliente.catalogo@test.com',
        'password_hash' => bcrypt('Cliente2026!'), 'rol_id' => 3,
        'estado' => 'activo', 'created_at' => now(),
    ]);

    DB::table('opiniones')->insert([
        'producto_id' => $producto->id, 'usuario_id' => $adminId,
        'calificacion' => 4, 'comentario' => 'Buen café, recomendado.',
        'fecha' => now(), 'estado' => 'activo',
    ]);
    DB::table('opiniones')->insert([
        'producto_id' => $producto->id, 'usuario_id' => $clienteId,
        'calificacion' => 2, 'comentario' => 'Opinión desactivada, no debe contar.',
        'fecha' => now(), 'estado' => 'inactivo',
    ]);

    $response = $this->get("/catalogo/{$producto->id}")->assertOk();
    $response->assertSee('Buen café, recomendado.');
    $response->assertDontSee('Opinión desactivada, no debe contar.');
    $response->assertSee('4.0'); // promedio: solo cuenta la activa (4), no el promedio con la inactiva (3.0)
});

it('GET /catalogo/{producto}/opinar sobre un producto inactivo da 404', function () {
    // El admin del beforeEach NO tiene OPI_PUBLICAR (solo el rol Cliente lo
    // tiene) — si se dejara la sesión de admin, el guard de permiso
    // respondería 403 antes de llegar al chequeo de producto inactivo. Se
    // loguea un Cliente explícitamente para probar el 404 que nos interesa.
    $this->post('/logout');
    DB::table('usuarios')->insert([
        'nombre' => 'Cliente Opinar 404', 'email' => 'cliente.opinar404@test.com',
        'password_hash' => bcrypt('Cliente2026!'), 'rol_id' => 3,
        'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'cliente.opinar404@test.com', 'password' => 'Cliente2026!']);

    $producto = crearProductoParaCatalogo(['estado' => 'inactivo']);

    $this->get("/catalogo/{$producto->id}/opinar")->assertNotFound();
});

it('la ficha muestra "Barista verificado" solo para autores con la insignia', function () {
    $producto = crearProductoParaCatalogo();

    $baristaId = DB::table('usuarios')->insertGetId([
        'nombre' => 'Barista Verificado', 'email' => 'barista@test.com',
        'password_hash' => bcrypt('Cliente2026!'), 'rol_id' => 3,
        'estado' => 'activo', 'insignia_barista' => true, 'created_at' => now(),
    ]);
    $clienteId = DB::table('usuarios')->insertGetId([
        'nombre' => 'Cliente Sin Insignia', 'email' => 'sininsignia@test.com',
        'password_hash' => bcrypt('Cliente2026!'), 'rol_id' => 3,
        'estado' => 'activo', 'insignia_barista' => false, 'created_at' => now(),
    ]);

    DB::table('opiniones')->insert([
        'producto_id' => $producto->id, 'usuario_id' => $baristaId,
        'calificacion' => 5, 'comentario' => 'Opinión del barista verificado.',
        'fecha' => now(), 'estado' => 'activo',
    ]);
    DB::table('opiniones')->insert([
        'producto_id' => $producto->id, 'usuario_id' => $clienteId,
        'calificacion' => 3, 'comentario' => 'Opinión de cliente sin insignia.',
        'fecha' => now(), 'estado' => 'activo',
    ]);

    $response = $this->get("/catalogo/{$producto->id}")->assertOk();
    $html = $response->getContent();

    // "Barista verificado" debe aparecer exactamente una vez (junto al autor que sí tiene la insignia)
    expect(substr_count($html, 'Barista verificado'))->toBe(1);
});
```

- [ ] **Paso 2: Ejecutar — debe fallar (rutas no existen)**

```bash
php artisan test tests/Feature/CatalogoControllerTest.php --stop-on-failure
```
Esperado: `FAIL` — 404 por ruta inexistente.

- [ ] **Paso 3: Agregar rutas en `routes/web.php`**

Agregar el `use` del controlador junto a los demás (orden alfabético):

```php
use App\Http\Controllers\CatalogoController;
use App\Http\Controllers\OpinionController;
```

Agregar el bloque de rutas después del bloque `// /mis-compras (zona:cliente)` y antes del bloque de `PerfilClienteController`:

```php
// OPI — Catálogo público y Opiniones (zona:cliente)
Route::middleware(['auth', 'zona:cliente'])->group(function () {
    Route::get('catalogo', [CatalogoController::class, 'index'])->name('catalogo.index');
    Route::get('catalogo/{producto}', [CatalogoController::class, 'show'])->name('catalogo.show');

    Route::get('catalogo/{producto}/opinar', [OpinionController::class, 'formulario'])->name('opiniones.formulario');
    Route::post('catalogo/{producto}/opinar', [OpinionController::class, 'guardar'])->name('opiniones.guardar');
    Route::get('mis-opiniones', [OpinionController::class, 'mias'])->name('opiniones.mias');
    Route::post('opiniones/{opinion}/desactivar', [OpinionController::class, 'desactivar'])->name('opiniones.desactivar');
    Route::get('opiniones/moderacion', [OpinionController::class, 'moderacion'])->name('opiniones.moderacion');
});
```

- [ ] **Paso 4: Crear `CatalogoController` con `index`/`show` reales y `OpinionController` con stubs 501**

```php
<?php
// app/Http/Controllers/CatalogoController.php
namespace App\Http\Controllers;

use App\Models\Producto;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CatalogoController extends Controller
{
    public function index(): View
    {
        $productos = Producto::where('estado', 'activo')
            ->orderBy('nombre')
            ->get()
            ->map(function (Producto $producto) {
                $producto->promedio = DB::table('opiniones')
                    ->where('producto_id', $producto->id)
                    ->where('estado', 'activo')
                    ->avg('calificacion');
                return $producto;
            });

        return view('catalogo.index', compact('productos'));
    }

    public function show(Producto $producto): View
    {
        abort_if($producto->estado !== 'activo', 404);

        $opiniones = DB::table('opiniones')
            ->join('usuarios', 'usuarios.id', '=', 'opiniones.usuario_id')
            ->where('opiniones.producto_id', $producto->id)
            ->where('opiniones.estado', 'activo')
            ->orderByDesc('opiniones.fecha')
            ->select('opiniones.*', 'usuarios.nombre as autor_nombre', 'usuarios.insignia_barista')
            ->get();

        $promedio = DB::table('opiniones')
            ->where('producto_id', $producto->id)
            ->where('estado', 'activo')
            ->avg('calificacion');

        $miOpinion = DB::table('opiniones')
            ->where('producto_id', $producto->id)
            ->where('usuario_id', Auth::id())
            ->first();

        $producto->load(['categoria', 'finca']);

        return view('catalogo.ficha', compact('producto', 'opiniones', 'promedio', 'miOpinion'));
    }
}
```

```php
<?php
// app/Http/Controllers/OpinionController.php
namespace App\Http\Controllers;

use App\Models\Opinion;
use App\Models\Producto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OpinionController extends Controller
{
    public function formulario(Producto $producto): View
    {
        $this->requierePermiso('OPI_PUBLICAR');
        abort_if($producto->estado !== 'activo', 404);
        abort(501);
    }

    public function guardar(Request $request, Producto $producto): RedirectResponse { abort(501); }
    public function mias(): View { abort(501); }
    public function desactivar(Request $request, Opinion $opinion): RedirectResponse { abort(501); }
    public function moderacion(): View { abort(501); }
}
```

- [ ] **Paso 5: Crear `resources/views/catalogo/index.blade.php`**

```blade
{{-- resources/views/catalogo/index.blade.php --}}
@extends('layouts.app')
@section('titulo', 'Catálogo')
@section('contenido')
<div class="container py-4">
    <h1 class="h4 mb-4">Catálogo de cafés</h1>

    @if($productos->isEmpty())
        <p class="text-muted">No hay productos disponibles.</p>
    @else
        <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3">
            @foreach($productos as $producto)
            <div class="col">
                <div class="card h-100">
                    <div class="card-body">
                        <h6 class="card-title">{{ $producto->nombre }}</h6>
                        <p class="text-success fw-bold mb-1">
                            ${{ number_format($producto->precio_venta, 0, ',', '.') }}
                        </p>
                        <p class="text-muted mb-2" style="font-size:.85rem">
                            @if($producto->promedio)
                                ⭐ {{ number_format($producto->promedio, 1) }}
                            @else
                                Sin calificaciones aún
                            @endif
                        </p>
                        <a href="{{ route('catalogo.show', $producto) }}" class="btn btn-outline-primary btn-sm w-100">Ver</a>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
```

- [ ] **Paso 6: Crear `resources/views/catalogo/ficha.blade.php`**

```blade
{{-- resources/views/catalogo/ficha.blade.php --}}
@extends('layouts.app')
@section('titulo', $producto->nombre)
@section('contenido')
<div class="container py-4" style="max-width:720px">
    <a href="{{ route('catalogo.index') }}" class="btn btn-outline-secondary btn-sm mb-3">← Volver al catálogo</a>

    <h1 class="h4">{{ $producto->nombre }}</h1>
    <p class="text-muted">{{ $producto->categoria->nombre }}@if($producto->finca) · {{ $producto->finca->nombre }}@endif</p>
    <p>{{ $producto->descripcion }}</p>
    <p class="h5 text-success">${{ number_format($producto->precio_venta, 0, ',', '.') }}</p>

    <p class="mb-4">
        @if($promedio)
            ⭐ {{ number_format($promedio, 1) }} ({{ $opiniones->count() }} opinión{{ $opiniones->count() === 1 ? '' : 'es' }})
        @else
            Sin calificaciones aún
        @endif
    </p>

    @if(\App\Support\Autorizacion::tienePermiso('OPI_PUBLICAR'))
        <a href="{{ route('opiniones.formulario', $producto) }}" class="btn btn-primary btn-sm mb-4">
            {{ $miOpinion ? 'Editar mi opinión' : 'Opinar sobre este café' }}
        </a>
    @endif

    <h2 class="h6">Opiniones</h2>
    @if($opiniones->isEmpty())
        <p class="text-muted">Todavía no hay opiniones para este café.</p>
    @else
        @foreach($opiniones as $opinion)
        <div class="border-bottom py-2">
            <strong>{{ $opinion->autor_nombre }}</strong>
            @if($opinion->insignia_barista)
                <span class="badge bg-success">Barista verificado</span>
            @endif
            <span class="text-muted">· ⭐ {{ $opinion->calificacion }} · {{ \Illuminate\Support\Carbon::parse($opinion->fecha)->format('d/m/Y') }}</span>
            <p class="mb-0">{{ $opinion->comentario }}</p>
        </div>
        @endforeach
    @endif
</div>
@endsection
```

- [ ] **Paso 7: Ejecutar tests — deben pasar**

```bash
php artisan test tests/Feature/CatalogoControllerTest.php
```
Esperado: 5 tests, `PASS`.

- [ ] **Paso 8: Commit**

```bash
git add app/Http/Controllers/CatalogoController.php app/Http/Controllers/OpinionController.php resources/views/catalogo/ routes/web.php tests/Feature/CatalogoControllerTest.php
git commit -m "feat(opi): catálogo público — listado y ficha con promedio de calificaciones"
```

---

## Tarea 3: `OpinionController` — formulario y guardar

**Files:**
- Modify: `app/Http/Controllers/OpinionController.php`
- Create: `resources/views/opiniones/formulario.blade.php`
- Create: `tests/Feature/OpinionControllerTest.php`

- [ ] **Paso 1: Escribir los tests**

```php
<?php
// tests/Feature/OpinionControllerTest.php
use App\Models\Producto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function crearProductoParaOpinion(array $overrides = []): Producto
{
    $adminId     = DB::table('usuarios')->where('email', 'admin@cafesigev.com')->value('id');
    $categoriaId = DB::table('categorias')->first()->id;

    return Producto::create(array_merge([
        'codigo'              => 'OPI-' . uniqid(),
        'nombre'              => 'Café Opinión',
        'descripcion'         => 'desc',
        'categoria_id'        => $categoriaId,
        'finca_id'            => null,
        'vendedor_id'         => $adminId,
        'precio_compra'       => 20000,
        'precio_venta'        => 48000,
        'porcentaje_iva'      => 19,
        'unidad_medida'       => 'kg',
        'cantidad_disponible' => 20,
        'cantidad_minima'     => 1,
        'imagen'              => null,
        'estado'              => 'activo',
    ], $overrides));
}

function loginComoClienteOpinion(string $email = 'cliente.opinion@test.com'): int
{
    $id = DB::table('usuarios')->insertGetId([
        'nombre' => 'Cliente Opinión', 'email' => $email,
        'password_hash' => bcrypt('Cliente2026!'), 'rol_id' => 3,
        'estado' => 'activo', 'created_at' => now(),
    ]);
    test()->post('/login', ['email' => $email, 'password' => 'Cliente2026!']);
    return $id;
}

beforeEach(fn () => $this->seed());

it('cliente sin opinión previa ve el formulario vacío', function () {
    loginComoClienteOpinion();
    $producto = crearProductoParaOpinion();

    $this->get(route('opiniones.formulario', $producto))
        ->assertOk()
        ->assertDontSee('value="5"', false);
});

it('cliente con opinión previa ve el formulario pre-llenado', function () {
    $clienteId = loginComoClienteOpinion();
    $producto  = crearProductoParaOpinion();

    DB::table('opiniones')->insert([
        'producto_id' => $producto->id, 'usuario_id' => $clienteId,
        'calificacion' => 5, 'comentario' => 'Excelente café de origen.',
        'fecha' => now(), 'estado' => 'activo',
    ]);

    $this->get(route('opiniones.formulario', $producto))
        ->assertOk()
        ->assertSee('Excelente café de origen.');
});

it('guardar crea la opinión con el autor de la sesión, ignorando usuario_id del request', function () {
    $clienteId = loginComoClienteOpinion();
    $otroId    = DB::table('usuarios')->insertGetId([
        'nombre' => 'Otro Usuario', 'email' => 'otro.opinion@test.com',
        'password_hash' => bcrypt('Cliente2026!'), 'rol_id' => 3,
        'estado' => 'activo', 'created_at' => now(),
    ]);
    $producto = crearProductoParaOpinion();

    $this->post(route('opiniones.guardar', $producto), [
        'usuario_id'   => $otroId, // intento de suplantación — debe ignorarse
        'calificacion' => 5,
        'comentario'   => 'Muy buen café, lo recomiendo totalmente.',
    ])->assertRedirect(route('catalogo.show', $producto));

    expect(DB::table('opiniones')->where('producto_id', $producto->id)->count())->toBe(1);
    expect(DB::table('opiniones')->where('producto_id', $producto->id)->value('usuario_id'))->toBe($clienteId);
});

it('un segundo guardar sobre el mismo producto actualiza en vez de duplicar', function () {
    $clienteId = loginComoClienteOpinion();
    $producto  = crearProductoParaOpinion();

    $this->post(route('opiniones.guardar', $producto), [
        'calificacion' => 3, 'comentario' => 'Comentario inicial de prueba.',
    ]);
    $this->post(route('opiniones.guardar', $producto), [
        'calificacion' => 5, 'comentario' => 'Comentario actualizado de prueba.',
    ]);

    expect(DB::table('opiniones')->where('producto_id', $producto->id)->where('usuario_id', $clienteId)->count())->toBe(1);
    expect(DB::table('opiniones')->where('producto_id', $producto->id)->value('calificacion'))->toBe(5);
});

it('calificacion fuera de 1-5 da 422', function () {
    loginComoClienteOpinion();
    $producto = crearProductoParaOpinion();

    $this->post(route('opiniones.guardar', $producto), [
        'calificacion' => 6, 'comentario' => 'Comentario válido en longitud.',
    ])->assertSessionHasErrors('calificacion');
});

it('comentario de menos de 10 caracteres da 422', function () {
    loginComoClienteOpinion();
    $producto = crearProductoParaOpinion();

    $this->post(route('opiniones.guardar', $producto), [
        'calificacion' => 4, 'comentario' => 'corto',
    ])->assertSessionHasErrors('comentario');
});

it('vendedor sin OPI_PUBLICAR recibe 403 al intentar opinar', function () {
    $vendedorId = DB::table('usuarios')->insertGetId([
        'nombre' => 'Vendedor Opinion', 'email' => 'vendedor.opinion@test.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2,
        'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'vendedor.opinion@test.com', 'password' => 'Vendedor2026!']);
    $producto = crearProductoParaOpinion();

    $this->get(route('opiniones.formulario', $producto))->assertForbidden();
});
```

- [ ] **Paso 2: Ejecutar — deben fallar (501/sin vista)**

```bash
php artisan test tests/Feature/OpinionControllerTest.php --stop-on-failure
```
Esperado: `FAIL`.

- [ ] **Paso 3: Implementar `formulario` y `guardar` en `OpinionController`**

Reemplazar los dos métodos stub:

```php
public function formulario(Producto $producto): View
{
    $this->requierePermiso('OPI_PUBLICAR');
    abort_if($producto->estado !== 'activo', 404);

    $opinion = Opinion::where('producto_id', $producto->id)
        ->where('usuario_id', Auth::id())
        ->first();

    return view('opiniones.formulario', compact('producto', 'opinion'));
}

public function guardar(Request $request, Producto $producto): RedirectResponse
{
    $this->requierePermiso('OPI_PUBLICAR');
    abort_if($producto->estado !== 'activo', 404);

    $datos = $request->validate([
        'calificacion' => ['required', 'integer', 'between:1,5'],
        'comentario'   => ['required', 'string', 'min:10', 'max:1000'],
    ]);

    Opinion::updateOrCreate(
        ['producto_id' => $producto->id, 'usuario_id' => Auth::id()],
        [...$datos, 'estado' => 'activo']
    );

    return redirect()->route('catalogo.show', $producto)->with('exito', 'Tu opinión fue guardada.');
}
```

Agregar los imports que falten al inicio del archivo:

```php
use App\Models\Opinion;
use App\Models\Producto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
```

- [ ] **Paso 4: Crear `resources/views/opiniones/formulario.blade.php`**

```blade
{{-- resources/views/opiniones/formulario.blade.php --}}
@extends('layouts.app')
@section('titulo', 'Opinar — ' . $producto->nombre)
@section('contenido')
<div class="container py-4" style="max-width:560px">
    <h1 class="h4 mb-4">{{ $opinion ? 'Editar mi opinión' : 'Opinar' }}: {{ $producto->nombre }}</h1>

    <form method="POST" action="{{ route('opiniones.guardar', $producto) }}">
        @csrf
        <div class="mb-3">
            <label class="form-label">Calificación</label>
            <select name="calificacion" class="form-select @error('calificacion') is-invalid @enderror" required>
                <option value="">— Seleccione —</option>
                @for($i = 1; $i <= 5; $i++)
                    <option value="{{ $i }}" {{ old('calificacion', $opinion?->calificacion) == $i ? 'selected' : '' }}>
                        {{ $i }} ⭐
                    </option>
                @endfor
            </select>
            @error('calificacion')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label class="form-label">Comentario</label>
            <textarea name="comentario" rows="4" minlength="10" maxlength="1000"
                      class="form-control @error('comentario') is-invalid @enderror"
                      required>{{ old('comentario', $opinion?->comentario) }}</textarea>
            @error('comentario')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <button type="submit" class="btn btn-primary">Guardar opinión</button>
        <a href="{{ route('catalogo.show', $producto) }}" class="btn btn-outline-secondary">Cancelar</a>
    </form>
</div>
@endsection
```

- [ ] **Paso 5: Ejecutar tests — deben pasar**

```bash
php artisan test tests/Feature/OpinionControllerTest.php
```
Esperado: todos pasan.

- [ ] **Paso 6: Commit**

```bash
git add app/Http/Controllers/OpinionController.php resources/views/opiniones/formulario.blade.php tests/Feature/OpinionControllerTest.php
git commit -m "feat(opi): formulario de opinar/editar con updateOrCreate, autor siempre de sesión"
```

---

## Tarea 4: `OpinionController` — mis opiniones y desactivar

**Files:**
- Modify: `app/Http/Controllers/OpinionController.php`
- Modify: `tests/Feature/OpinionControllerTest.php`
- Create: `resources/views/opiniones/mias.blade.php`

- [ ] **Paso 1: Agregar tests**

```php
it('mis opiniones lista solo las del cliente autenticado', function () {
    $clienteId = loginComoClienteOpinion();
    $otroId    = DB::table('usuarios')->insertGetId([
        'nombre' => 'Otro Cliente', 'email' => 'otro.mias@test.com',
        'password_hash' => bcrypt('Cliente2026!'), 'rol_id' => 3,
        'estado' => 'activo', 'created_at' => now(),
    ]);
    $productoA = crearProductoParaOpinion(['nombre' => 'Café Mío']);
    $productoB = crearProductoParaOpinion(['nombre' => 'Café Ajeno', 'codigo' => 'OPI-AJENO']);

    DB::table('opiniones')->insert([
        'producto_id' => $productoA->id, 'usuario_id' => $clienteId,
        'calificacion' => 4, 'comentario' => 'Mi propia opinión de prueba.',
        'fecha' => now(), 'estado' => 'activo',
    ]);
    DB::table('opiniones')->insert([
        'producto_id' => $productoB->id, 'usuario_id' => $otroId,
        'calificacion' => 2, 'comentario' => 'Opinión de otro cliente.',
        'fecha' => now(), 'estado' => 'activo',
    ]);

    $response = $this->get(route('opiniones.mias'))->assertOk();
    $response->assertSee('Café Mío');
    $response->assertDontSee('Café Ajeno');
});

it('el autor puede desactivar su propia opinión', function () {
    $clienteId = loginComoClienteOpinion();
    $producto  = crearProductoParaOpinion();

    $opinionId = DB::table('opiniones')->insertGetId([
        'producto_id' => $producto->id, 'usuario_id' => $clienteId,
        'calificacion' => 4, 'comentario' => 'Opinión a desactivar.',
        'fecha' => now(), 'estado' => 'activo',
    ]);

    $this->post(route('opiniones.desactivar', $opinionId))->assertRedirect();

    expect(DB::table('opiniones')->find($opinionId)->estado)->toBe('inactivo');
});

it('otro cliente sin OPI_MODERAR no puede desactivar una opinión ajena', function () {
    $autorId = DB::table('usuarios')->insertGetId([
        'nombre' => 'Autor Original', 'email' => 'autor.original@test.com',
        'password_hash' => bcrypt('Cliente2026!'), 'rol_id' => 3,
        'estado' => 'activo', 'created_at' => now(),
    ]);
    $producto = crearProductoParaOpinion();

    $opinionId = DB::table('opiniones')->insertGetId([
        'producto_id' => $producto->id, 'usuario_id' => $autorId,
        'calificacion' => 4, 'comentario' => 'Opinión ajena de prueba.',
        'fecha' => now(), 'estado' => 'activo',
    ]);

    loginComoClienteOpinion('intruso@test.com');

    $this->post(route('opiniones.desactivar', $opinionId))->assertForbidden();
    expect(DB::table('opiniones')->find($opinionId)->estado)->toBe('activo');
});

it('admin con OPI_MODERAR puede desactivar cualquier opinión', function () {
    $autorId = DB::table('usuarios')->insertGetId([
        'nombre' => 'Autor Original', 'email' => 'autor.moderada@test.com',
        'password_hash' => bcrypt('Cliente2026!'), 'rol_id' => 3,
        'estado' => 'activo', 'created_at' => now(),
    ]);
    $producto = crearProductoParaOpinion();

    $opinionId = DB::table('opiniones')->insertGetId([
        'producto_id' => $producto->id, 'usuario_id' => $autorId,
        'calificacion' => 4, 'comentario' => 'Opinión que modera el admin.',
        'fecha' => now(), 'estado' => 'activo',
    ]);

    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $this->post(route('opiniones.desactivar', $opinionId))->assertRedirect();
    expect(DB::table('opiniones')->find($opinionId)->estado)->toBe('inactivo');
});
```

- [ ] **Paso 2: Ejecutar — deben fallar (501)**

```bash
php artisan test tests/Feature/OpinionControllerTest.php --filter="mias|desactivar"
```
Esperado: `FAIL`.

- [ ] **Paso 3: Implementar `mias` y `desactivar`**

```php
public function mias(): View
{
    $this->requierePermiso('OPI_PUBLICAR');

    $opiniones = Opinion::with('producto')
        ->where('usuario_id', Auth::id())
        ->orderByDesc('fecha')
        ->get();

    return view('opiniones.mias', compact('opiniones'));
}

public function desactivar(Request $request, Opinion $opinion): RedirectResponse
{
    $this->autorizarPropietario($opinion->usuario_id, 'OPI_MODERAR');

    $opinion->update(['estado' => 'inactivo']);

    return redirect()->back()->with('exito', 'Opinión desactivada.');
}
```

- [ ] **Paso 4: Crear `resources/views/opiniones/mias.blade.php`**

```blade
{{-- resources/views/opiniones/mias.blade.php --}}
@extends('layouts.app')
@section('titulo', 'Mis opiniones')
@section('contenido')
<div class="container py-4">
    <h1 class="h4 mb-4">Mis opiniones</h1>

    @if(session('exito'))
        <div class="alert alert-success">{{ session('exito') }}</div>
    @endif

    @if($opiniones->isEmpty())
        <p class="text-muted">Todavía no has publicado ninguna opinión.</p>
    @else
        <table class="table table-sm table-bordered">
            <thead class="table-light">
                <tr><th>Producto</th><th>Calificación</th><th>Comentario</th><th>Estado</th><th></th></tr>
            </thead>
            <tbody>
                @foreach($opiniones as $opinion)
                <tr>
                    <td>{{ $opinion->producto->nombre }}</td>
                    <td>⭐ {{ $opinion->calificacion }}</td>
                    <td>{{ $opinion->comentario }}</td>
                    <td>
                        <span class="badge {{ $opinion->estado === 'activo' ? 'bg-success' : 'bg-secondary' }}">
                            {{ $opinion->estado }}
                        </span>
                    </td>
                    <td>
                        <a href="{{ route('opiniones.formulario', $opinion->producto_id) }}" class="btn btn-outline-primary btn-sm">Editar</a>
                        @if($opinion->estado === 'activo')
                        <form method="POST" action="{{ route('opiniones.desactivar', $opinion) }}" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-outline-danger btn-sm">Desactivar</button>
                        </form>
                        @endif
                    </td>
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
php artisan test tests/Feature/OpinionControllerTest.php
```
Esperado: todos pasan.

- [ ] **Paso 6: Commit**

```bash
git add app/Http/Controllers/OpinionController.php resources/views/opiniones/mias.blade.php tests/Feature/OpinionControllerTest.php
git commit -m "feat(opi): mis opiniones y desactivar con guard autor-o-moderador"
```

---

## Tarea 5: `OpinionController` — moderación

**Files:**
- Modify: `app/Http/Controllers/OpinionController.php`
- Modify: `tests/Feature/OpinionControllerTest.php`
- Create: `resources/views/opiniones/moderacion.blade.php`

- [ ] **Paso 1: Agregar tests**

```php
it('moderacion requiere OPI_MODERAR', function () {
    loginComoClienteOpinion();

    $this->get(route('opiniones.moderacion'))->assertForbidden();
});

it('admin ve en moderación tanto opiniones activas como inactivas', function () {
    $autorId = DB::table('usuarios')->insertGetId([
        'nombre' => 'Autor Moderacion', 'email' => 'autor.listado@test.com',
        'password_hash' => bcrypt('Cliente2026!'), 'rol_id' => 3,
        'estado' => 'activo', 'created_at' => now(),
    ]);
    $producto = crearProductoParaOpinion();

    DB::table('opiniones')->insert([
        'producto_id' => $producto->id, 'usuario_id' => $autorId,
        'calificacion' => 5, 'comentario' => 'Opinión activa en moderación.',
        'fecha' => now(), 'estado' => 'activo',
    ]);
    $productoB = crearProductoParaOpinion(['nombre' => 'Café Inactivo Mod', 'codigo' => 'OPI-MOD-INACT']);
    DB::table('opiniones')->insert([
        'producto_id' => $productoB->id, 'usuario_id' => $autorId,
        'calificacion' => 1, 'comentario' => 'Opinión inactiva en moderación.',
        'fecha' => now(), 'estado' => 'inactivo',
    ]);

    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $response = $this->get(route('opiniones.moderacion'))->assertOk();
    $response->assertSee('Opinión activa en moderación.');
    $response->assertSee('Opinión inactiva en moderación.');
});
```

- [ ] **Paso 2: Ejecutar — debe fallar (501)**

```bash
php artisan test tests/Feature/OpinionControllerTest.php --filter="moderacion|moderación"
```
Esperado: `FAIL`.

- [ ] **Paso 3: Implementar `moderacion`**

```php
public function moderacion(): View
{
    $this->requierePermiso('OPI_MODERAR');

    $opiniones = Opinion::with(['producto', 'usuario'])
        ->orderByDesc('fecha')
        ->get();

    return view('opiniones.moderacion', compact('opiniones'));
}
```

- [ ] **Paso 4: Crear `resources/views/opiniones/moderacion.blade.php`**

```blade
{{-- resources/views/opiniones/moderacion.blade.php --}}
@extends('layouts.app')
@section('titulo', 'Moderación de opiniones')
@section('contenido')
<div class="container py-4">
    <h1 class="h4 mb-4">Moderación de opiniones</h1>

    @if(session('exito'))
        <div class="alert alert-success">{{ session('exito') }}</div>
    @endif

    @if($opiniones->isEmpty())
        <p class="text-muted">No hay opiniones registradas.</p>
    @else
        <table class="table table-sm table-bordered">
            <thead class="table-light">
                <tr><th>Producto</th><th>Autor</th><th>Calificación</th><th>Comentario</th><th>Estado</th><th></th></tr>
            </thead>
            <tbody>
                @foreach($opiniones as $opinion)
                <tr>
                    <td>{{ $opinion->producto->nombre }}</td>
                    <td>{{ $opinion->usuario->nombre }}</td>
                    <td>⭐ {{ $opinion->calificacion }}</td>
                    <td>{{ $opinion->comentario }}</td>
                    <td>
                        <span class="badge {{ $opinion->estado === 'activo' ? 'bg-success' : 'bg-secondary' }}">
                            {{ $opinion->estado }}
                        </span>
                    </td>
                    <td>
                        @if($opinion->estado === 'activo')
                        <form method="POST" action="{{ route('opiniones.desactivar', $opinion) }}" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-outline-danger btn-sm">Desactivar</button>
                        </form>
                        @endif
                    </td>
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
php artisan test tests/Feature/OpinionControllerTest.php
```
Esperado: todos pasan.

- [ ] **Paso 6: Commit**

```bash
git add app/Http/Controllers/OpinionController.php resources/views/opiniones/moderacion.blade.php tests/Feature/OpinionControllerTest.php
git commit -m "feat(opi): moderación de opiniones para Administrador"
```

---

## Tarea 6: Menú y verificación manual en navegador

**Files:**
- Modify: `resources/views/partials/menu.blade.php`

- [ ] **Paso 1: Agregar links en `menu.blade.php`**

Agregar después del bloque de "Ventas" (línea con el `@if (\App\Support\Autorizacion::tienePermiso('VTA_REGISTRAR'))`), antes del bloque de "Reportes":

```blade
<li class="nav-item"><a class="nav-link" href="{{ route('catalogo.index') }}">Catálogo</a></li>
@if (\App\Support\Autorizacion::tienePermiso('OPI_PUBLICAR'))
    <li class="nav-item"><a class="nav-link" href="{{ route('opiniones.mias') }}">Mis opiniones</a></li>
@endif
@if (\App\Support\Autorizacion::tienePermiso('OPI_MODERAR'))
    <li class="nav-item"><a class="nav-link" href="{{ route('opiniones.moderacion') }}">Moderación de opiniones</a></li>
@endif
```

Nota: "Catálogo" va **sin** `@if` — es público para cualquier sesión `zona:cliente` (Cliente, Vendedor o Administrador), igual que "Mi perfil".

- [ ] **Paso 2: Ejecutar toda la suite para verificar que no se rompió nada**

```bash
php artisan test
```
Esperado: todos los tests del proyecto pasan (los existentes + los de OPI).

- [ ] **Paso 3: Levantar el servidor y verificar en el navegador**

```bash
php artisan serve
```

- [ ] **Paso 4: Recorrido manual**

- Login como admin (`admin@cafesigev.com` / `CafeSigev2026!`) → confirmar que "Catálogo" aparece en el nav.
- Ir a `/catalogo` → confirmar que lista productos activos con su promedio o "Sin calificaciones aún".
- Entrar a la ficha de un producto → confirmar botón "Opinar sobre este café" (admin no tiene `OPI_PUBLICAR`, así que el botón **no** debe aparecer — confirmar esto explícitamente).
- Cerrar sesión, crear/loguear un Cliente desde `/registro` (o usar uno existente) → confirmar que sí ve el botón "Opinar".
- Publicar una opinión, volver a la ficha → confirmar que aparece en la lista con el promedio actualizado.
- Ir a `/mis-opiniones` → confirmar que aparece la opinión recién creada.
- Editar la misma opinión desde el botón "Editar" → confirmar que el formulario viene pre-llenado y que no se crea una segunda fila (revisar con `php artisan tinker` o la tabla si hace falta).
- Desactivar la opinión desde "Mis opiniones" → confirmar que desaparece de la ficha pública.
- Loguear como admin y entrar a "Moderación de opiniones" → confirmar que ve la opinión desactivada en la lista.
- Confirmar que un Cliente sin ir a `/opiniones/moderacion` directo por URL recibe 403.

- [ ] **Paso 5: Registrar hallazgos**

Si surge algún hallazgo no obvio durante la verificación manual, agregarlo como una nueva sección en `docs/bitacora-2026-12-04.md` (o una bitácora nueva con la fecha del día de ejecución si es distinta).
