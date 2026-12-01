# 02-TAX-Taxonomía Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Build CRUD management for the platform-wide product taxonomy — Categorías, Tipos de etiqueta, and Etiquetas — all Administrador-only, matching the pattern already established by `01-USR-Usuarios`.

**Architecture:** Three Laravel resource-style controllers (`CategoriaController`, `TipoEtiquetaController`, `EtiquetaController`), each gated by `zona:administrador` at the route level and `Autorizacion::tienePermiso('CODIGO')` inside the controller (`CAT_ADMINISTRAR` for categorías, `ETQ_ADMINISTRAR` for both tipos de etiqueta and etiquetas). No schema changes — `categorias`/`tipos_etiqueta`/`etiquetas` already exist and are seeded (4 categorías, 10 tipos de etiqueta, 0 etiquetas).

**Tech Stack:** Laravel 12, Eloquent, Blade + Bootstrap 5, Pest — same as the skeleton and `01-USR-Usuarios`.

**Spec:** `docs/superpowers/specs/2026-11-30-taxonomia-design.md`

---

### Task 1: `Categoria` — modelo y CRUD (Administrador)

**Files:**
- Create: `app/Models/Categoria.php`
- Create: `app/Http/Controllers/CategoriaController.php`
- Create: `resources/views/categorias/listar.blade.php`
- Create: `resources/views/categorias/formulario.blade.php`
- Modify: `routes/web.php` (add CRUD routes inside the existing `['auth', 'zona:administrador']` group)
- Test: `tests/Feature/CategoriaControllerTest.php`

- [ ] **Step 1: Write the failing tests**

```php
<?php
// tests/Feature/CategoriaControllerTest.php

use App\Models\Categoria;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed());

test('an Administrador can list, create, edit, and deactivate a categoria', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $this->get('/categorias')->assertOk()->assertSee('Café en grano');

    $this->post('/categorias', [
        'nombre' => 'Café liofilizado',
        'descripcion' => 'Soluble de alta gama',
    ])->assertRedirect('/categorias');

    $creada = Categoria::where('nombre', 'Café liofilizado')->first();
    expect($creada)->not->toBeNull();
    expect($creada->estado)->toBe('activo');

    $this->get("/categorias/{$creada->id}/editar")->assertOk();

    $this->put("/categorias/{$creada->id}", [
        'nombre' => 'Café liofilizado premium',
        'descripcion' => 'Soluble de alta gama',
    ])->assertRedirect('/categorias');

    expect($creada->refresh()->nombre)->toBe('Café liofilizado premium');

    $this->post("/categorias/{$creada->id}/estado")->assertRedirect('/categorias');
    expect($creada->refresh()->estado)->toBe('inactivo');
});

test('creating a categoria with a duplicate nombre fails validation', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $response = $this->post('/categorias', [
        'nombre' => 'Café en grano',
        'descripcion' => 'Duplicado',
    ]);

    $response->assertSessionHasErrors('nombre');
});

test('a Vendedor cannot reach any categorias route, even with a valid id', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'vendedor@cafesigev.com', 'password' => 'Vendedor2026!']);

    $categoria = Categoria::first();

    $this->get('/categorias')->assertForbidden();
    $this->get("/categorias/{$categoria->id}/editar")->assertForbidden();
    $this->put("/categorias/{$categoria->id}", ['nombre' => 'x'])->assertForbidden();
    $this->post("/categorias/{$categoria->id}/estado")->assertForbidden();
});
```

- [ ] **Step 2: Run tests to verify they fail**

```bash
php artisan test tests/Feature/CategoriaControllerTest.php
```

Expected: FAIL — `/categorias` doesn't exist yet (404), and `App\Models\Categoria` doesn't exist.

- [ ] **Step 3: `Categoria` model**

```php
<?php
// app/Models/Categoria.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Categoria extends Model
{
    protected $table = 'categorias';
    public $timestamps = false;
    protected $fillable = ['nombre', 'descripcion', 'estado'];
}
```

- [ ] **Step 4: Add routes**

In `routes/web.php`, inside the existing `Route::middleware(['auth', 'zona:administrador'])->group(...)` block (after the `roles.permisos.*` routes added by `01-USR-Usuarios`), add:

```php
use App\Http\Controllers\CategoriaController;

Route::get('/categorias', [CategoriaController::class, 'index'])->name('categorias.index');
Route::get('/categorias/crear', [CategoriaController::class, 'create'])->name('categorias.create');
Route::post('/categorias', [CategoriaController::class, 'store'])->name('categorias.store');
Route::get('/categorias/{categoria}/editar', [CategoriaController::class, 'edit'])->name('categorias.edit');
Route::put('/categorias/{categoria}', [CategoriaController::class, 'update'])->name('categorias.update');
Route::post('/categorias/{categoria}/estado', [CategoriaController::class, 'toggleEstado'])->name('categorias.estado');
```

- [ ] **Step 5: `CategoriaController`**

```php
<?php
// app/Http/Controllers/CategoriaController.php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Support\Autorizacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoriaController extends Controller
{
    public function index(): View
    {
        $this->requierePermiso('CAT_ADMINISTRAR');

        return view('categorias.listar', [
            'categorias' => Categoria::orderBy('nombre')->get(),
        ]);
    }

    public function create(): View
    {
        $this->requierePermiso('CAT_ADMINISTRAR');

        return view('categorias.formulario', ['categoria' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->requierePermiso('CAT_ADMINISTRAR');

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:60', 'unique:categorias,nombre'],
            'descripcion' => ['nullable', 'string', 'max:255'],
        ]);

        Categoria::create($datos + ['estado' => 'activo']);

        return redirect()->route('categorias.index')->with('exito', 'Categoría creada.');
    }

    public function edit(Categoria $categoria): View
    {
        $this->requierePermiso('CAT_ADMINISTRAR');

        return view('categorias.formulario', ['categoria' => $categoria]);
    }

    public function update(Request $request, Categoria $categoria): RedirectResponse
    {
        $this->requierePermiso('CAT_ADMINISTRAR');

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:60', 'unique:categorias,nombre,' . $categoria->id],
            'descripcion' => ['nullable', 'string', 'max:255'],
        ]);

        $categoria->update($datos);

        return redirect()->route('categorias.index')->with('exito', 'Categoría actualizada.');
    }

    public function toggleEstado(Categoria $categoria): RedirectResponse
    {
        $this->requierePermiso('CAT_ADMINISTRAR');

        $categoria->update([
            'estado' => $categoria->estado === 'activo' ? 'inactivo' : 'activo',
        ]);

        return redirect()->route('categorias.index')->with('exito', 'Estado actualizado.');
    }

    private function requierePermiso(string $codigo): void
    {
        abort_unless(Autorizacion::tienePermiso($codigo), 403);
    }
}
```

- [ ] **Step 6: `categorias/listar.blade.php`**

```blade
{{-- resources/views/categorias/listar.blade.php --}}
@extends('layouts.app')

@section('titulo', 'Categorías')

@section('contenido')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">Categorías</h1>
        <a href="{{ route('categorias.create') }}" class="btn btn-primary btn-sm">Nueva categoría</a>
    </div>

    @if (session('exito'))
        <div class="alert alert-success">{{ session('exito') }}</div>
    @endif

    <table class="table table-striped">
        <thead>
            <tr>
                <th>Nombre</th>
                <th>Descripción</th>
                <th>Estado</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($categorias as $categoria)
                <tr>
                    <td>{{ $categoria->nombre }}</td>
                    <td>{{ $categoria->descripcion }}</td>
                    <td>{{ $categoria->estado }}</td>
                    <td class="text-end">
                        <a href="{{ route('categorias.edit', $categoria) }}" class="btn btn-outline-secondary btn-sm">Editar</a>
                        <form method="POST" action="{{ route('categorias.estado', $categoria) }}" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-outline-danger btn-sm">
                                {{ $categoria->estado === 'activo' ? 'Desactivar' : 'Activar' }}
                            </button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endsection
```

- [ ] **Step 7: `categorias/formulario.blade.php`**

```blade
{{-- resources/views/categorias/formulario.blade.php --}}
@extends('layouts.app')

@section('titulo', $categoria ? 'Editar categoría' : 'Nueva categoría')

@section('contenido')
    <h1 class="h4 mb-3">{{ $categoria ? 'Editar categoría' : 'Nueva categoría' }}</h1>

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ $categoria ? route('categorias.update', $categoria) : route('categorias.store') }}" style="max-width: 32rem;">
        @csrf
        @if ($categoria)
            @method('PUT')
        @endif

        <div class="mb-3">
            <label for="nombre" class="form-label">Nombre</label>
            <input type="text" name="nombre" id="nombre" class="form-control" value="{{ old('nombre', $categoria->nombre ?? '') }}" required maxlength="60">
        </div>

        <div class="mb-3">
            <label for="descripcion" class="form-label">Descripción</label>
            <textarea name="descripcion" id="descripcion" class="form-control" maxlength="255">{{ old('descripcion', $categoria->descripcion ?? '') }}</textarea>
        </div>

        <button type="submit" class="btn btn-primary">Guardar</button>
        <a href="{{ route('categorias.index') }}" class="btn btn-outline-secondary">Cancelar</a>
    </form>
@endsection
```

- [ ] **Step 8: Run tests to verify they pass**

```bash
php artisan test tests/Feature/CategoriaControllerTest.php
```

Expected: PASS (3 tests).

- [ ] **Step 9: Run the full suite to confirm no regressions**

```bash
php artisan test
```

Expected: all previous tests (34 from `01-USR-Usuarios`) plus these 3 pass — 37 total.

- [ ] **Step 10: Commit**

```bash
git add app/Models/Categoria.php app/Http/Controllers/CategoriaController.php resources/views/categorias routes/web.php tests/Feature/CategoriaControllerTest.php
git commit -m "feat(tax): add Categoria CRUD for Administrador"
```

---

### Task 2: `TipoEtiqueta` — modelo y CRUD (Administrador)

**Files:**
- Create: `app/Models/TipoEtiqueta.php`
- Create: `app/Http/Controllers/TipoEtiquetaController.php`
- Create: `resources/views/etiquetas/tipos/listar.blade.php`
- Create: `resources/views/etiquetas/tipos/formulario.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/TipoEtiquetaControllerTest.php`

- [ ] **Step 1: Write the failing tests**

```php
<?php
// tests/Feature/TipoEtiquetaControllerTest.php

use App\Models\TipoEtiqueta;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed());

test('an Administrador can list, create, edit, and deactivate a tipo de etiqueta', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $this->get('/etiquetas/tipos')->assertOk()->assertSee('Especie');

    $this->post('/etiquetas/tipos', [
        'nombre' => 'Empaque',
        'descripcion' => 'Tipo de empaque del producto',
        'orden' => 11,
        'seleccion_multiple' => '1',
    ])->assertRedirect('/etiquetas/tipos');

    $creado = TipoEtiqueta::where('nombre', 'Empaque')->first();
    expect($creado)->not->toBeNull();
    expect($creado->seleccion_multiple)->toBeTrue();
    expect($creado->estado)->toBe('activo');

    $this->get("/etiquetas/tipos/{$creado->id}/editar")->assertOk();

    $this->put("/etiquetas/tipos/{$creado->id}", [
        'nombre' => 'Tipo de empaque',
        'descripcion' => 'Tipo de empaque del producto',
        'orden' => 11,
    ])->assertRedirect('/etiquetas/tipos');

    $creado->refresh();
    expect($creado->nombre)->toBe('Tipo de empaque');
    expect($creado->seleccion_multiple)->toBeFalse();

    $this->post("/etiquetas/tipos/{$creado->id}/estado")->assertRedirect('/etiquetas/tipos');
    expect($creado->refresh()->estado)->toBe('inactivo');
});

test('creating a tipo de etiqueta with a duplicate nombre fails validation', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $response = $this->post('/etiquetas/tipos', [
        'nombre' => 'Especie',
        'orden' => 1,
    ]);

    $response->assertSessionHasErrors('nombre');
});

test('a Vendedor cannot reach any tipos de etiqueta route, even with a valid id', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'vendedor@cafesigev.com', 'password' => 'Vendedor2026!']);

    $tipo = TipoEtiqueta::first();

    $this->get('/etiquetas/tipos')->assertForbidden();
    $this->get("/etiquetas/tipos/{$tipo->id}/editar")->assertForbidden();
    $this->put("/etiquetas/tipos/{$tipo->id}", ['nombre' => 'x', 'orden' => 1])->assertForbidden();
    $this->post("/etiquetas/tipos/{$tipo->id}/estado")->assertForbidden();
});
```

- [ ] **Step 2: Run tests to verify they fail**

```bash
php artisan test tests/Feature/TipoEtiquetaControllerTest.php
```

Expected: FAIL — `/etiquetas/tipos` doesn't exist yet (404), and `App\Models\TipoEtiqueta` doesn't exist.

- [ ] **Step 3: `TipoEtiqueta` model**

```php
<?php
// app/Models/TipoEtiqueta.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TipoEtiqueta extends Model
{
    protected $table = 'tipos_etiqueta';
    public $timestamps = false;
    protected $fillable = ['nombre', 'descripcion', 'seleccion_multiple', 'orden', 'estado'];
    protected $casts = ['seleccion_multiple' => 'boolean'];

    public function etiquetas(): HasMany
    {
        return $this->hasMany(Etiqueta::class, 'tipo_etiqueta_id');
    }
}
```

- [ ] **Step 4: Add routes**

In `routes/web.php`, inside the same `['auth', 'zona:administrador']` group:

```php
use App\Http\Controllers\TipoEtiquetaController;

Route::get('/etiquetas/tipos', [TipoEtiquetaController::class, 'index'])->name('etiquetas.tipos.index');
Route::get('/etiquetas/tipos/crear', [TipoEtiquetaController::class, 'create'])->name('etiquetas.tipos.create');
Route::post('/etiquetas/tipos', [TipoEtiquetaController::class, 'store'])->name('etiquetas.tipos.store');
Route::get('/etiquetas/tipos/{tipoEtiqueta}/editar', [TipoEtiquetaController::class, 'edit'])->name('etiquetas.tipos.edit');
Route::put('/etiquetas/tipos/{tipoEtiqueta}', [TipoEtiquetaController::class, 'update'])->name('etiquetas.tipos.update');
Route::post('/etiquetas/tipos/{tipoEtiqueta}/estado', [TipoEtiquetaController::class, 'toggleEstado'])->name('etiquetas.tipos.estado');
```

**Important:** this block must be added **before** the `/etiquetas` routes added in Task 3, since Laravel matches routes in declaration order and `/etiquetas/tipos` must not be swallowed by a later `/etiquetas/{etiqueta}`-shaped route.

- [ ] **Step 5: `TipoEtiquetaController`**

```php
<?php
// app/Http/Controllers/TipoEtiquetaController.php

namespace App\Http\Controllers;

use App\Models\TipoEtiqueta;
use App\Support\Autorizacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TipoEtiquetaController extends Controller
{
    public function index(): View
    {
        $this->requierePermiso('ETQ_ADMINISTRAR');

        return view('etiquetas.tipos.listar', [
            'tipos' => TipoEtiqueta::orderBy('orden')->get(),
        ]);
    }

    public function create(): View
    {
        $this->requierePermiso('ETQ_ADMINISTRAR');

        return view('etiquetas.tipos.formulario', ['tipo' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->requierePermiso('ETQ_ADMINISTRAR');

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:60', 'unique:tipos_etiqueta,nombre'],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'orden' => ['required', 'integer', 'min:0'],
        ]);
        $datos['seleccion_multiple'] = $request->boolean('seleccion_multiple');

        TipoEtiqueta::create($datos + ['estado' => 'activo']);

        return redirect()->route('etiquetas.tipos.index')->with('exito', 'Tipo de etiqueta creado.');
    }

    public function edit(TipoEtiqueta $tipoEtiqueta): View
    {
        $this->requierePermiso('ETQ_ADMINISTRAR');

        return view('etiquetas.tipos.formulario', ['tipo' => $tipoEtiqueta]);
    }

    public function update(Request $request, TipoEtiqueta $tipoEtiqueta): RedirectResponse
    {
        $this->requierePermiso('ETQ_ADMINISTRAR');

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:60', 'unique:tipos_etiqueta,nombre,' . $tipoEtiqueta->id],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'orden' => ['required', 'integer', 'min:0'],
        ]);
        $datos['seleccion_multiple'] = $request->boolean('seleccion_multiple');

        $tipoEtiqueta->update($datos);

        return redirect()->route('etiquetas.tipos.index')->with('exito', 'Tipo de etiqueta actualizado.');
    }

    public function toggleEstado(TipoEtiqueta $tipoEtiqueta): RedirectResponse
    {
        $this->requierePermiso('ETQ_ADMINISTRAR');

        $tipoEtiqueta->update([
            'estado' => $tipoEtiqueta->estado === 'activo' ? 'inactivo' : 'activo',
        ]);

        return redirect()->route('etiquetas.tipos.index')->with('exito', 'Estado actualizado.');
    }

    private function requierePermiso(string $codigo): void
    {
        abort_unless(Autorizacion::tienePermiso($codigo), 403);
    }
}
```

- [ ] **Step 6: `etiquetas/tipos/listar.blade.php`**

```blade
{{-- resources/views/etiquetas/tipos/listar.blade.php --}}
@extends('layouts.app')

@section('titulo', 'Tipos de etiqueta')

@section('contenido')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">Tipos de etiqueta</h1>
        <a href="{{ route('etiquetas.tipos.create') }}" class="btn btn-primary btn-sm">Nuevo tipo</a>
    </div>

    @if (session('exito'))
        <div class="alert alert-success">{{ session('exito') }}</div>
    @endif

    <table class="table table-striped">
        <thead>
            <tr>
                <th>Orden</th>
                <th>Nombre</th>
                <th>Selección múltiple</th>
                <th>Estado</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($tipos as $tipo)
                <tr>
                    <td>{{ $tipo->orden }}</td>
                    <td>{{ $tipo->nombre }}</td>
                    <td>{{ $tipo->seleccion_multiple ? 'Sí' : 'No' }}</td>
                    <td>{{ $tipo->estado }}</td>
                    <td class="text-end">
                        <a href="{{ route('etiquetas.tipos.edit', $tipo) }}" class="btn btn-outline-secondary btn-sm">Editar</a>
                        <form method="POST" action="{{ route('etiquetas.tipos.estado', $tipo) }}" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-outline-danger btn-sm">
                                {{ $tipo->estado === 'activo' ? 'Desactivar' : 'Activar' }}
                            </button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endsection
```

- [ ] **Step 7: `etiquetas/tipos/formulario.blade.php`**

```blade
{{-- resources/views/etiquetas/tipos/formulario.blade.php --}}
@extends('layouts.app')

@section('titulo', $tipo ? 'Editar tipo de etiqueta' : 'Nuevo tipo de etiqueta')

@section('contenido')
    <h1 class="h4 mb-3">{{ $tipo ? 'Editar tipo de etiqueta' : 'Nuevo tipo de etiqueta' }}</h1>

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ $tipo ? route('etiquetas.tipos.update', $tipo) : route('etiquetas.tipos.store') }}" style="max-width: 32rem;">
        @csrf
        @if ($tipo)
            @method('PUT')
        @endif

        <div class="mb-3">
            <label for="nombre" class="form-label">Nombre</label>
            <input type="text" name="nombre" id="nombre" class="form-control" value="{{ old('nombre', $tipo->nombre ?? '') }}" required maxlength="60">
        </div>

        <div class="mb-3">
            <label for="descripcion" class="form-label">Descripción</label>
            <textarea name="descripcion" id="descripcion" class="form-control" maxlength="255">{{ old('descripcion', $tipo->descripcion ?? '') }}</textarea>
        </div>

        <div class="mb-3">
            <label for="orden" class="form-label">Orden</label>
            <input type="number" name="orden" id="orden" class="form-control" value="{{ old('orden', $tipo->orden ?? 0) }}" required min="0">
        </div>

        <div class="form-check mb-3">
            <input type="checkbox" name="seleccion_multiple" id="seleccion_multiple" class="form-check-input" value="1"
                   @checked(old('seleccion_multiple', $tipo->seleccion_multiple ?? false))>
            <label for="seleccion_multiple" class="form-check-label">Permite selección múltiple</label>
        </div>

        <button type="submit" class="btn btn-primary">Guardar</button>
        <a href="{{ route('etiquetas.tipos.index') }}" class="btn btn-outline-secondary">Cancelar</a>
    </form>
@endsection
```

- [ ] **Step 8: Run tests to verify they pass**

```bash
php artisan test tests/Feature/TipoEtiquetaControllerTest.php
```

Expected: PASS (3 tests).

- [ ] **Step 9: Run the full suite**

```bash
php artisan test
```

Expected: 40 total (37 from Task 1 + 3 new).

- [ ] **Step 10: Commit**

```bash
git add app/Models/TipoEtiqueta.php app/Http/Controllers/TipoEtiquetaController.php resources/views/etiquetas/tipos routes/web.php tests/Feature/TipoEtiquetaControllerTest.php
git commit -m "feat(tax): add TipoEtiqueta CRUD for Administrador"
```

---

### Task 3: `Etiqueta` — modelo y CRUD anidado por tipo (Administrador)

**Files:**
- Create: `app/Models/Etiqueta.php`
- Create: `app/Http/Controllers/EtiquetaController.php`
- Create: `resources/views/etiquetas/listar.blade.php`
- Create: `resources/views/etiquetas/formulario.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/EtiquetaControllerTest.php`

- [ ] **Step 1: Write the failing tests**

```php
<?php
// tests/Feature/EtiquetaControllerTest.php

use App\Models\Etiqueta;
use App\Models\TipoEtiqueta;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed());

test('an Administrador can list, create, edit, and deactivate an etiqueta within its tipo', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $tipoEspecie = TipoEtiqueta::where('nombre', 'Especie')->first();

    $this->get("/etiquetas?tipo={$tipoEspecie->id}")->assertOk();

    $this->post('/etiquetas', [
        'tipo_etiqueta_id' => $tipoEspecie->id,
        'nombre' => 'Arábica',
        'descripcion' => 'Coffea arabica',
    ])->assertRedirect("/etiquetas?tipo={$tipoEspecie->id}");

    $creada = Etiqueta::where('nombre', 'Arábica')->first();
    expect($creada)->not->toBeNull();
    expect($creada->tipo_etiqueta_id)->toBe($tipoEspecie->id);
    expect($creada->estado)->toBe('activo');

    $this->get("/etiquetas/{$creada->id}/editar")->assertOk();

    $this->put("/etiquetas/{$creada->id}", [
        'tipo_etiqueta_id' => $tipoEspecie->id,
        'nombre' => 'Arábica typica',
        'descripcion' => 'Coffea arabica, variedad typica',
    ])->assertRedirect("/etiquetas?tipo={$tipoEspecie->id}");

    expect($creada->refresh()->nombre)->toBe('Arábica typica');

    $this->post("/etiquetas/{$creada->id}/estado")->assertRedirect("/etiquetas?tipo={$tipoEspecie->id}");
    expect($creada->refresh()->estado)->toBe('inactivo');
});

test('the same nombre is rejected within the same tipo but allowed in a different tipo', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $tipoEspecie = TipoEtiqueta::where('nombre', 'Especie')->first();
    $tipoVariedad = TipoEtiqueta::where('nombre', 'Variedad')->first();

    $this->post('/etiquetas', [
        'tipo_etiqueta_id' => $tipoEspecie->id,
        'nombre' => 'Arábica',
    ])->assertRedirect();

    $duplicadaMismoTipo = $this->post('/etiquetas', [
        'tipo_etiqueta_id' => $tipoEspecie->id,
        'nombre' => 'Arábica',
    ]);
    $duplicadaMismoTipo->assertSessionHasErrors('nombre');

    $mismoNombreOtroTipo = $this->post('/etiquetas', [
        'tipo_etiqueta_id' => $tipoVariedad->id,
        'nombre' => 'Arábica',
    ]);
    $mismoNombreOtroTipo->assertRedirect();

    expect(Etiqueta::where('nombre', 'Arábica')->count())->toBe(2);
});

test('a Vendedor cannot reach any etiquetas route, even with a valid id', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'vendedor@cafesigev.com', 'password' => 'Vendedor2026!']);

    $tipoEspecie = TipoEtiqueta::where('nombre', 'Especie')->first();
    DB::table('etiquetas')->insert([
        'tipo_etiqueta_id' => $tipoEspecie->id, 'nombre' => 'Arábica', 'estado' => 'activo',
    ]);
    $etiqueta = Etiqueta::first();

    $this->get('/etiquetas')->assertForbidden();
    $this->get("/etiquetas/{$etiqueta->id}/editar")->assertForbidden();
    $this->put("/etiquetas/{$etiqueta->id}", ['tipo_etiqueta_id' => $tipoEspecie->id, 'nombre' => 'x'])->assertForbidden();
    $this->post("/etiquetas/{$etiqueta->id}/estado")->assertForbidden();
});
```

- [ ] **Step 2: Run tests to verify they fail**

```bash
php artisan test tests/Feature/EtiquetaControllerTest.php
```

Expected: FAIL — `/etiquetas` doesn't exist yet (404), and `App\Models\Etiqueta` doesn't exist.

- [ ] **Step 3: `Etiqueta` model**

```php
<?php
// app/Models/Etiqueta.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Etiqueta extends Model
{
    protected $table = 'etiquetas';
    public $timestamps = false;
    protected $fillable = ['tipo_etiqueta_id', 'nombre', 'descripcion', 'estado'];

    public function tipoEtiqueta(): BelongsTo
    {
        return $this->belongsTo(TipoEtiqueta::class, 'tipo_etiqueta_id');
    }
}
```

- [ ] **Step 4: Add routes**

In `routes/web.php`, inside the same `['auth', 'zona:administrador']` group, **after** the `etiquetas.tipos.*` routes from Task 2:

```php
use App\Http\Controllers\EtiquetaController;

Route::get('/etiquetas', [EtiquetaController::class, 'index'])->name('etiquetas.index');
Route::get('/etiquetas/crear', [EtiquetaController::class, 'create'])->name('etiquetas.create');
Route::post('/etiquetas', [EtiquetaController::class, 'store'])->name('etiquetas.store');
Route::get('/etiquetas/{etiqueta}/editar', [EtiquetaController::class, 'edit'])->name('etiquetas.edit');
Route::put('/etiquetas/{etiqueta}', [EtiquetaController::class, 'update'])->name('etiquetas.update');
Route::post('/etiquetas/{etiqueta}/estado', [EtiquetaController::class, 'toggleEstado'])->name('etiquetas.estado');
```

- [ ] **Step 5: `EtiquetaController`**

```php
<?php
// app/Http/Controllers/EtiquetaController.php

namespace App\Http\Controllers;

use App\Models\Etiqueta;
use App\Models\TipoEtiqueta;
use App\Support\Autorizacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EtiquetaController extends Controller
{
    public function index(Request $request): View
    {
        $this->requierePermiso('ETQ_ADMINISTRAR');

        $tipos = TipoEtiqueta::orderBy('orden')->get();
        $tipoSeleccionadoId = (int) $request->query('tipo', $tipos->first()->id ?? 0);
        $tipoSeleccionado = $tipos->firstWhere('id', $tipoSeleccionadoId);

        return view('etiquetas.listar', [
            'tipos' => $tipos,
            'tipoSeleccionado' => $tipoSeleccionado,
            'etiquetas' => $tipoSeleccionado ? $tipoSeleccionado->etiquetas()->orderBy('nombre')->get() : collect(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->requierePermiso('ETQ_ADMINISTRAR');

        return view('etiquetas.formulario', [
            'etiqueta' => null,
            'tipos' => TipoEtiqueta::orderBy('orden')->get(),
            'tipoSeleccionadoId' => (int) $request->query('tipo'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->requierePermiso('ETQ_ADMINISTRAR');

        $datos = $request->validate([
            'tipo_etiqueta_id' => ['required', 'integer', 'exists:tipos_etiqueta,id'],
            'nombre' => [
                'required', 'string', 'max:80',
                Rule::unique('etiquetas')->where('tipo_etiqueta_id', $request->input('tipo_etiqueta_id')),
            ],
            'descripcion' => ['nullable', 'string', 'max:255'],
        ]);

        Etiqueta::create($datos + ['estado' => 'activo']);

        return redirect()->route('etiquetas.index', ['tipo' => $datos['tipo_etiqueta_id']])->with('exito', 'Etiqueta creada.');
    }

    public function edit(Etiqueta $etiqueta): View
    {
        $this->requierePermiso('ETQ_ADMINISTRAR');

        return view('etiquetas.formulario', [
            'etiqueta' => $etiqueta,
            'tipos' => TipoEtiqueta::orderBy('orden')->get(),
            'tipoSeleccionadoId' => $etiqueta->tipo_etiqueta_id,
        ]);
    }

    public function update(Request $request, Etiqueta $etiqueta): RedirectResponse
    {
        $this->requierePermiso('ETQ_ADMINISTRAR');

        $datos = $request->validate([
            'tipo_etiqueta_id' => ['required', 'integer', 'exists:tipos_etiqueta,id'],
            'nombre' => [
                'required', 'string', 'max:80',
                Rule::unique('etiquetas')->where('tipo_etiqueta_id', $request->input('tipo_etiqueta_id'))->ignore($etiqueta->id),
            ],
            'descripcion' => ['nullable', 'string', 'max:255'],
        ]);

        $etiqueta->update($datos);

        return redirect()->route('etiquetas.index', ['tipo' => $datos['tipo_etiqueta_id']])->with('exito', 'Etiqueta actualizada.');
    }

    public function toggleEstado(Etiqueta $etiqueta): RedirectResponse
    {
        $this->requierePermiso('ETQ_ADMINISTRAR');

        $etiqueta->update([
            'estado' => $etiqueta->estado === 'activo' ? 'inactivo' : 'activo',
        ]);

        return redirect()->route('etiquetas.index', ['tipo' => $etiqueta->tipo_etiqueta_id])->with('exito', 'Estado actualizado.');
    }

    private function requierePermiso(string $codigo): void
    {
        abort_unless(Autorizacion::tienePermiso($codigo), 403);
    }
}
```

- [ ] **Step 6: `etiquetas/listar.blade.php`**

```blade
{{-- resources/views/etiquetas/listar.blade.php --}}
@extends('layouts.app')

@section('titulo', 'Etiquetas')

@section('contenido')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">Etiquetas</h1>
        @if ($tipoSeleccionado)
            <a href="{{ route('etiquetas.create', ['tipo' => $tipoSeleccionado->id]) }}" class="btn btn-primary btn-sm">Nueva etiqueta</a>
        @endif
    </div>

    @if (session('exito'))
        <div class="alert alert-success">{{ session('exito') }}</div>
    @endif

    <form method="GET" action="{{ route('etiquetas.index') }}" class="mb-4" style="max-width: 20rem;">
        <label for="tipo" class="form-label">Tipo de etiqueta</label>
        <select name="tipo" id="tipo" class="form-select" onchange="this.form.submit()">
            @foreach ($tipos as $tipo)
                <option value="{{ $tipo->id }}" @selected($tipoSeleccionado && $tipo->id === $tipoSeleccionado->id)>{{ $tipo->nombre }}</option>
            @endforeach
        </select>
    </form>

    @if ($tipoSeleccionado)
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Descripción</th>
                    <th>Estado</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($etiquetas as $etiqueta)
                    <tr>
                        <td>{{ $etiqueta->nombre }}</td>
                        <td>{{ $etiqueta->descripcion }}</td>
                        <td>{{ $etiqueta->estado }}</td>
                        <td class="text-end">
                            <a href="{{ route('etiquetas.edit', $etiqueta) }}" class="btn btn-outline-secondary btn-sm">Editar</a>
                            <form method="POST" action="{{ route('etiquetas.estado', $etiqueta) }}" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-outline-danger btn-sm">
                                    {{ $etiqueta->estado === 'activo' ? 'Desactivar' : 'Activar' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p>No hay tipos de etiqueta registrados todavía.</p>
    @endif
@endsection
```

- [ ] **Step 7: `etiquetas/formulario.blade.php`**

```blade
{{-- resources/views/etiquetas/formulario.blade.php --}}
@extends('layouts.app')

@section('titulo', $etiqueta ? 'Editar etiqueta' : 'Nueva etiqueta')

@section('contenido')
    <h1 class="h4 mb-3">{{ $etiqueta ? 'Editar etiqueta' : 'Nueva etiqueta' }}</h1>

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ $etiqueta ? route('etiquetas.update', $etiqueta) : route('etiquetas.store') }}" style="max-width: 32rem;">
        @csrf
        @if ($etiqueta)
            @method('PUT')
        @endif

        <div class="mb-3">
            <label for="tipo_etiqueta_id" class="form-label">Tipo de etiqueta</label>
            <select name="tipo_etiqueta_id" id="tipo_etiqueta_id" class="form-select" required>
                @foreach ($tipos as $tipo)
                    <option value="{{ $tipo->id }}" @selected(old('tipo_etiqueta_id', $etiqueta->tipo_etiqueta_id ?? $tipoSeleccionadoId) == $tipo->id)>{{ $tipo->nombre }}</option>
                @endforeach
            </select>
        </div>

        <div class="mb-3">
            <label for="nombre" class="form-label">Nombre</label>
            <input type="text" name="nombre" id="nombre" class="form-control" value="{{ old('nombre', $etiqueta->nombre ?? '') }}" required maxlength="80">
        </div>

        <div class="mb-3">
            <label for="descripcion" class="form-label">Descripción</label>
            <textarea name="descripcion" id="descripcion" class="form-control" maxlength="255">{{ old('descripcion', $etiqueta->descripcion ?? '') }}</textarea>
        </div>

        <button type="submit" class="btn btn-primary">Guardar</button>
        <a href="{{ route('etiquetas.index') }}" class="btn btn-outline-secondary">Cancelar</a>
    </form>
@endsection
```

- [ ] **Step 8: Run tests to verify they pass**

```bash
php artisan test tests/Feature/EtiquetaControllerTest.php
```

Expected: PASS (3 tests).

- [ ] **Step 9: Run the full suite**

```bash
php artisan test
```

Expected: 43 total (40 from Task 2 + 3 new).

- [ ] **Step 10: Commit**

```bash
git add app/Models/Etiqueta.php app/Http/Controllers/EtiquetaController.php resources/views/etiquetas/listar.blade.php resources/views/etiquetas/formulario.blade.php routes/web.php tests/Feature/EtiquetaControllerTest.php
git commit -m "feat(tax): add Etiqueta CRUD nested under its tipo, for Administrador"
```

---

### Task 4: Enlaces de menú para Categorías y Etiquetas

**Files:**
- Modify: `resources/views/partials/menu.blade.php`
- Modify: `tests/Feature/MenuTest.php`

- [ ] **Step 1: Write the failing tests**

Add these two tests to the existing `tests/Feature/MenuTest.php` (same file, same seeded setup already in place):

```php
test('the menu shows Categorías and Etiquetas for an Administrador, who has CAT_ADMINISTRAR and ETQ_ADMINISTRAR', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $this->get('/')->assertSee('Categorías')->assertSee('Etiquetas');
});

test('the menu hides Categorías and Etiquetas for a Vendedor, who lacks both permisos', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'vendedor@cafesigev.com', 'password' => 'Vendedor2026!']);

    $this->get('/')->assertDontSee('Categorías')->assertDontSee('Etiquetas');
});
```

- [ ] **Step 2: Run tests to verify they fail**

```bash
php artisan test tests/Feature/MenuTest.php
```

Expected: FAIL — the menu doesn't have "Categorías" or "Etiquetas" links yet.

- [ ] **Step 3: Add the menu links**

In `resources/views/partials/menu.blade.php`, add these two `@if` blocks right after the `RPT_VER` block and before the `USR_ADMINISTRAR` block:

```blade
            @if (\App\Support\Autorizacion::tienePermiso('CAT_ADMINISTRAR'))
                <li class="nav-item"><a class="nav-link" href="{{ route('categorias.index') }}">Categorías</a></li>
            @endif
            @if (\App\Support\Autorizacion::tienePermiso('ETQ_ADMINISTRAR'))
                <li class="nav-item"><a class="nav-link" href="{{ route('etiquetas.tipos.index') }}">Etiquetas</a></li>
            @endif
```

- [ ] **Step 4: Run tests to verify they pass**

```bash
php artisan test tests/Feature/MenuTest.php
```

Expected: PASS (4 tests — the 2 existing Reportes tests plus the 2 new ones).

- [ ] **Step 5: Run the full suite**

```bash
php artisan test
```

Expected: 45 total (43 from Task 3 + 2 new menu tests).

- [ ] **Step 6: Commit**

```bash
git add resources/views/partials/menu.blade.php tests/Feature/MenuTest.php
git commit -m "feat(tax): add menu links to Categorias and Etiquetas"
```

---

### Task 5: Full-suite verification

- [ ] **Step 1: Run everything**

```bash
php artisan test
```

Expected: all tests pass (34 from `01-USR-Usuarios` + 9 new controller tests + 2 new menu tests = 45 total).

- [ ] **Step 2: Fresh-install smoke test**

```bash
php artisan migrate:fresh --seed
php artisan serve &
curl -s -o /dev/null -w "%{http_code}\n" http://127.0.0.1:8000/login
kill %1
```

Expected: `200`. (No new migrations in this module — this just confirms the seeded `categorias`/`tipos_etiqueta` data and the new routes don't break a clean install.)

- [ ] **Step 3: No further commit needed** — verification-only. If anything fails, fix it in the relevant task and re-commit there.

---

## Plan Self-Review

**Spec coverage:**
- §3 Categorías → Task 1 (routes, model, controller, both views, tests covering create/edit/toggle/duplicate-name/403-with-valid-id).
- §4 Tipos de etiqueta y Etiquetas → Tasks 2-3 (routes, models, controllers, views, tests covering create/edit/toggle/duplicate-name scoped per tipo/403).
- §5 Protección (dos capas) → every controller method in Tasks 1-3 calls `requierePermiso()` before touching the route-bound model, matching the `01-USR-Usuarios` pattern exactly.
- §2 decisions (facturación centralizada, taxonomía global sin dueño) → respected: no changes to `empresa`/`resoluciones_facturacion`, no `vendedor_id` column added to `categorias`/`tipos_etiqueta`/`etiquetas` in this plan.
- §6 Testing → each task's test file matches the spec's described coverage (including the composite-uniqueness test for `etiquetas` within a `tipo`).

**Placeholder scan:** no `TBD`/`TODO`; every step has complete, runnable code.

**Type consistency:** `Autorizacion::tienePermiso(string $codigo): bool` is called identically across `CategoriaController`, `TipoEtiquetaController`, and `EtiquetaController`. Route param names (`{categoria}`, `{tipoEtiqueta}`, `{etiqueta}`) match the Eloquent model type-hints used in each controller method (`Categoria $categoria`, `TipoEtiqueta $tipoEtiqueta`, `Etiqueta $etiqueta`) — implicit route-model binding resolves correctly. Route names referenced in redirects/views (`categorias.index`, `etiquetas.tipos.index`, `etiquetas.index`) match exactly where they're defined in Tasks 1-3. `TipoEtiqueta::etiquetas()` (defined in Task 2) is called in `EtiquetaController::index()` (Task 3) with the same name.
