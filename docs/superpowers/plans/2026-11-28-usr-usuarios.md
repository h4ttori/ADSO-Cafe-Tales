# 01-USR-Usuarios Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Build the three pieces of the Usuarios module left after the skeleton's login: an Administrador-only CRUD for personal accounts, a per-role permission matrix, and public Cliente self-registration — all on top of the already-built `Autorizacion`/`ZonaAcceso` system, no new tables.

**Architecture:** Three Laravel resource-style controllers (`UsuarioController`, `RolPermisoController`, a new `RegistroController` alongside the existing `LoginController`), each gated by `zona:administrador` (or `guest` for registration) at the route level and `Autorizacion::tienePermiso('CODIGO')` inside the controller. No schema changes — `usuarios`/`roles`/`permisos`/`rol_permisos` already exist and are seeded.

**Tech Stack:** Laravel 12, Eloquent, Blade + Bootstrap 5, Pest — same as the skeleton.

**Spec:** `docs/superpowers/specs/2026-11-28-usr-usuarios-design.md`

---

### Task 1: `UsuarioController` — CRUD de usuarios (Administrador)

**Files:**
- Create: `app/Http/Controllers/UsuarioController.php`
- Create: `resources/views/usuarios/listar.blade.php`
- Create: `resources/views/usuarios/formulario.blade.php`
- Modify: `routes/web.php` (remove the Task 14 placeholder `/usuarios` route, add the real CRUD routes)
- Test: `tests/Feature/UsuarioControllerTest.php`

- [ ] **Step 1: Write the failing tests**

```php
<?php
// tests/Feature/UsuarioControllerTest.php

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed());

test('an Administrador can list, create, edit, and deactivate a usuario', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $this->get('/usuarios')->assertOk();

    $this->post('/usuarios', [
        'nombre' => 'Nuevo Vendedor',
        'email' => 'nuevo.vendedor@cafesigev.com',
        'password' => 'Secreto123',
        'rol_id' => 2,
    ])->assertRedirect('/usuarios');

    $creado = Usuario::where('email', 'nuevo.vendedor@cafesigev.com')->first();
    expect($creado)->not->toBeNull();
    expect($creado->estado)->toBe('activo');

    $this->get("/usuarios/{$creado->id}/editar")->assertOk();

    $this->put("/usuarios/{$creado->id}", [
        'nombre' => 'Vendedor Renombrado',
        'email' => 'nuevo.vendedor@cafesigev.com',
        'rol_id' => 2,
    ])->assertRedirect('/usuarios');

    expect($creado->refresh()->nombre)->toBe('Vendedor Renombrado');

    $this->post("/usuarios/{$creado->id}/estado")->assertRedirect('/usuarios');
    expect($creado->refresh()->estado)->toBe('inactivo');
});

test('creating a usuario never stores or exposes the plain password', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $this->post('/usuarios', [
        'nombre' => 'Otro Usuario',
        'email' => 'otro@cafesigev.com',
        'password' => 'Secreto123',
        'rol_id' => 2,
    ]);

    $creado = Usuario::where('email', 'otro@cafesigev.com')->first();
    expect($creado->password_hash)->not->toBe('Secreto123');
    expect(Hash::check('Secreto123', $creado->password_hash))->toBeTrue();

    $this->get("/usuarios/{$creado->id}/editar")->assertDontSee('Secreto123');
});

test('creating a usuario with a duplicate email fails validation', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $response = $this->post('/usuarios', [
        'nombre' => 'Duplicado',
        'email' => 'admin@cafesigev.com',
        'password' => 'Secreto123',
        'rol_id' => 2,
    ]);

    $response->assertSessionHasErrors('email');
});

test('a Vendedor cannot reach any usuarios route, even with a valid id', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'vendedor@cafesigev.com', 'password' => 'Vendedor2026!']);

    $admin = Usuario::where('email', 'admin@cafesigev.com')->first();

    $this->get('/usuarios')->assertForbidden();
    $this->get("/usuarios/{$admin->id}/editar")->assertForbidden();
    $this->put("/usuarios/{$admin->id}", ['nombre' => 'x', 'email' => 'x@x.com', 'rol_id' => 1])->assertForbidden();
    $this->post("/usuarios/{$admin->id}/estado")->assertForbidden();
});
```

- [ ] **Step 2: Run tests to verify they fail**

```bash
php artisan test tests/Feature/UsuarioControllerTest.php
```

Expected: FAIL — `/usuarios` currently resolves to the Task 14 placeholder closure (`'Zona administrador: OK'`), not a real controller; POST/PUT/the edit route don't exist (404/405).

- [ ] **Step 3: Remove the Task 14 placeholder and add real routes**

In `routes/web.php`, delete this line (added in Task 14 of the skeleton plan):

```php
Route::get('/usuarios', fn () => 'Zona administrador: OK')->middleware(['auth', 'zona:administrador']);
```

Add in its place:

```php
use App\Http\Controllers\UsuarioController;

Route::middleware(['auth', 'zona:administrador'])->group(function () {
    Route::get('/usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
    Route::get('/usuarios/crear', [UsuarioController::class, 'create'])->name('usuarios.create');
    Route::post('/usuarios', [UsuarioController::class, 'store'])->name('usuarios.store');
    Route::get('/usuarios/{usuario}/editar', [UsuarioController::class, 'edit'])->name('usuarios.edit');
    Route::put('/usuarios/{usuario}', [UsuarioController::class, 'update'])->name('usuarios.update');
    Route::post('/usuarios/{usuario}/estado', [UsuarioController::class, 'toggleEstado'])->name('usuarios.estado');
});
```

- [ ] **Step 4: `UsuarioController`**

```php
<?php
// app/Http/Controllers/UsuarioController.php

namespace App\Http\Controllers;

use App\Models\Rol;
use App\Models\Usuario;
use App\Support\Autorizacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UsuarioController extends Controller
{
    public function index(): View
    {
        $this->requierePermiso('USR_ADMINISTRAR');

        return view('usuarios.listar', [
            'usuarios' => Usuario::with('rol')->orderBy('nombre')->get(),
        ]);
    }

    public function create(): View
    {
        $this->requierePermiso('USR_ADMINISTRAR');

        return view('usuarios.formulario', [
            'usuario' => null,
            'roles' => Rol::orderBy('nombre')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->requierePermiso('USR_ADMINISTRAR');

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:120', 'unique:usuarios,email'],
            'password' => ['required', 'string', 'min:8'],
            'rol_id' => ['required', 'integer', 'exists:roles,id'],
        ]);

        Usuario::create([
            'nombre' => $datos['nombre'],
            'email' => $datos['email'],
            'password_hash' => Hash::make($datos['password']),
            'rol_id' => $datos['rol_id'],
            'estado' => 'activo',
        ]);

        return redirect()->route('usuarios.index')->with('exito', 'Usuario creado.');
    }

    public function edit(Usuario $usuario): View
    {
        $this->requierePermiso('USR_ADMINISTRAR');

        return view('usuarios.formulario', [
            'usuario' => $usuario,
            'roles' => Rol::orderBy('nombre')->get(),
        ]);
    }

    public function update(Request $request, Usuario $usuario): RedirectResponse
    {
        $this->requierePermiso('USR_ADMINISTRAR');

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:120', 'unique:usuarios,email,' . $usuario->id],
            'rol_id' => ['required', 'integer', 'exists:roles,id'],
        ]);

        $usuario->update($datos);

        return redirect()->route('usuarios.index')->with('exito', 'Usuario actualizado.');
    }

    public function toggleEstado(Usuario $usuario): RedirectResponse
    {
        $this->requierePermiso('USR_ADMINISTRAR');

        $usuario->update([
            'estado' => $usuario->estado === 'activo' ? 'inactivo' : 'activo',
        ]);

        return redirect()->route('usuarios.index')->with('exito', 'Estado actualizado.');
    }

    private function requierePermiso(string $codigo): void
    {
        abort_unless(Autorizacion::tienePermiso($codigo), 403);
    }
}
```

- [ ] **Step 5: `usuarios/listar.blade.php`**

```blade
{{-- resources/views/usuarios/listar.blade.php --}}
@extends('layouts.app')

@section('titulo', 'Usuarios')

@section('contenido')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">Usuarios</h1>
        <a href="{{ route('usuarios.create') }}" class="btn btn-primary btn-sm">Nuevo usuario</a>
    </div>

    @if (session('exito'))
        <div class="alert alert-success">{{ session('exito') }}</div>
    @endif

    <table class="table table-striped">
        <thead>
            <tr>
                <th>Nombre</th>
                <th>Correo</th>
                <th>Rol</th>
                <th>Estado</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($usuarios as $usuario)
                <tr>
                    <td>{{ $usuario->nombre }}</td>
                    <td>{{ $usuario->email }}</td>
                    <td>{{ $usuario->rol->nombre }}</td>
                    <td>{{ $usuario->estado }}</td>
                    <td class="text-end">
                        <a href="{{ route('usuarios.edit', $usuario) }}" class="btn btn-outline-secondary btn-sm">Editar</a>
                        <form method="POST" action="{{ route('usuarios.estado', $usuario) }}" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-outline-danger btn-sm">
                                {{ $usuario->estado === 'activo' ? 'Desactivar' : 'Activar' }}
                            </button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endsection
```

- [ ] **Step 6: `usuarios/formulario.blade.php`**

```blade
{{-- resources/views/usuarios/formulario.blade.php --}}
@extends('layouts.app')

@section('titulo', $usuario ? 'Editar usuario' : 'Nuevo usuario')

@section('contenido')
    <h1 class="h4 mb-3">{{ $usuario ? 'Editar usuario' : 'Nuevo usuario' }}</h1>

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ $usuario ? route('usuarios.update', $usuario) : route('usuarios.store') }}" style="max-width: 32rem;">
        @csrf
        @if ($usuario)
            @method('PUT')
        @endif

        <div class="mb-3">
            <label for="nombre" class="form-label">Nombre</label>
            <input type="text" name="nombre" id="nombre" class="form-control" value="{{ old('nombre', $usuario->nombre ?? '') }}" required>
        </div>

        <div class="mb-3">
            <label for="email" class="form-label">Correo</label>
            <input type="email" name="email" id="email" class="form-control" value="{{ old('email', $usuario->email ?? '') }}" required>
        </div>

        @unless ($usuario)
            <div class="mb-3">
                <label for="password" class="form-label">Contraseña</label>
                <input type="password" name="password" id="password" class="form-control" required minlength="8">
            </div>
        @endunless

        <div class="mb-3">
            <label for="rol_id" class="form-label">Rol</label>
            <select name="rol_id" id="rol_id" class="form-select" required>
                @foreach ($roles as $rol)
                    <option value="{{ $rol->id }}" @selected(old('rol_id', $usuario->rol_id ?? null) == $rol->id)>{{ $rol->nombre }}</option>
                @endforeach
            </select>
        </div>

        <button type="submit" class="btn btn-primary">Guardar</button>
        <a href="{{ route('usuarios.index') }}" class="btn btn-outline-secondary">Cancelar</a>
    </form>
@endsection
```

- [ ] **Step 7: Run tests to verify they pass**

```bash
php artisan test tests/Feature/UsuarioControllerTest.php
```

Expected: PASS (4 tests).

- [ ] **Step 8: Run the full suite to confirm no regressions**

```bash
php artisan test
```

Expected: all previous tests (skeleton, 22 tests) plus these 4 pass — 26 total.

- [ ] **Step 9: Commit**

```bash
git add app/Http/Controllers/UsuarioController.php resources/views/usuarios routes/web.php tests/Feature/UsuarioControllerTest.php
git commit -m "feat(usr): add UsuarioController CRUD for Administrador"
```

---

### Task 2: `RolPermisoController` — matriz de permisos por rol

**Files:**
- Create: `app/Http/Controllers/RolPermisoController.php`
- Create: `resources/views/roles/permisos.blade.php`
- Modify: `routes/web.php` (add the two routes)
- Test: `tests/Feature/RolPermisoControllerTest.php`

- [ ] **Step 1: Write the failing tests**

```php
<?php
// tests/Feature/RolPermisoControllerTest.php

use App\Models\Permiso;
use App\Models\Rol;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed());

test('an Administrador can view and replace the permisos of a rol', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $vendedor = Rol::where('nombre', 'Vendedor')->first();

    $this->get("/roles/permisos?rol={$vendedor->id}")->assertOk()->assertSee('VTA_REGISTRAR');

    $codigosNuevos = ['VTA_REGISTRAR', 'VTA_CONSULTAR_PROPIAS'];
    $idsNuevos = Permiso::whereIn('codigo', $codigosNuevos)->pluck('id')->all();

    $this->post('/roles/permisos', [
        'rol_id' => $vendedor->id,
        'permisos' => $idsNuevos,
    ])->assertRedirect();

    expect($vendedor->permisos()->pluck('codigo')->sort()->values()->all())
        ->toBe(collect($codigosNuevos)->sort()->values()->all());
});

test('removing ROL_ADMINISTRAR from Administrador is rejected', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $admin = Rol::where('nombre', 'Administrador')->first();
    $idsSinRolAdministrar = Permiso::where('codigo', '!=', 'ROL_ADMINISTRAR')->pluck('id')->all();

    $response = $this->post('/roles/permisos', [
        'rol_id' => $admin->id,
        'permisos' => $idsSinRolAdministrar,
    ]);

    $response->assertSessionHasErrors('permisos');
    expect($admin->permisos()->where('codigo', 'ROL_ADMINISTRAR')->exists())->toBeTrue();
});

test('a Vendedor cannot reach the permisos matrix', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'vendedor@cafesigev.com', 'password' => 'Vendedor2026!']);

    $this->get('/roles/permisos')->assertForbidden();
    $this->post('/roles/permisos', ['rol_id' => 2, 'permisos' => []])->assertForbidden();
});
```

- [ ] **Step 2: Run tests to verify they fail**

```bash
php artisan test tests/Feature/RolPermisoControllerTest.php
```

Expected: FAIL — `/roles/permisos` doesn't exist yet (404).

- [ ] **Step 3: Add routes**

In `routes/web.php`, inside the same `['auth', 'zona:administrador']` group added in Task 1:

```php
use App\Http\Controllers\RolPermisoController;

Route::get('/roles/permisos', [RolPermisoController::class, 'edit'])->name('roles.permisos.edit');
Route::post('/roles/permisos', [RolPermisoController::class, 'update'])->name('roles.permisos.update');
```

- [ ] **Step 4: `RolPermisoController`**

```php
<?php
// app/Http/Controllers/RolPermisoController.php

namespace App\Http\Controllers;

use App\Models\Permiso;
use App\Models\Rol;
use App\Support\Autorizacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RolPermisoController extends Controller
{
    public function edit(Request $request): View
    {
        abort_unless(Autorizacion::tienePermiso('ROL_ADMINISTRAR'), 403);

        $roles = Rol::orderBy('nombre')->get();
        $rolId = (int) $request->query('rol', $roles->first()->id);
        $rolSeleccionado = Rol::findOrFail($rolId);

        return view('roles.permisos', [
            'roles' => $roles,
            'rolSeleccionado' => $rolSeleccionado,
            'permisosPorModulo' => Permiso::orderBy('modulo')->orderBy('codigo')->get()->groupBy('modulo'),
            'permisosAsignados' => $rolSeleccionado->permisos()->pluck('permisos.id')->all(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless(Autorizacion::tienePermiso('ROL_ADMINISTRAR'), 403);

        $datos = $request->validate([
            'rol_id' => ['required', 'integer', 'exists:roles,id'],
            'permisos' => ['array'],
            'permisos.*' => ['integer', 'exists:permisos,id'],
        ]);

        $rol = Rol::findOrFail($datos['rol_id']);
        $permisoIds = $datos['permisos'] ?? [];

        if ($rol->nombre === 'Administrador') {
            $idRolAdministrar = Permiso::where('codigo', 'ROL_ADMINISTRAR')->value('id');

            if (! in_array($idRolAdministrar, $permisoIds, true)) {
                return back()->withErrors([
                    'permisos' => 'El rol Administrador no puede quedar sin el permiso ROL_ADMINISTRAR.',
                ])->withInput();
            }
        }

        DB::transaction(function () use ($rol, $permisoIds) {
            $rol->permisos()->sync($permisoIds);
        });

        return redirect()->route('roles.permisos.edit', ['rol' => $rol->id])->with('exito', 'Permisos actualizados.');
    }
}
```

- [ ] **Step 5: `roles/permisos.blade.php`**

```blade
{{-- resources/views/roles/permisos.blade.php --}}
@extends('layouts.app')

@section('titulo', 'Permisos por rol')

@section('contenido')
    <h1 class="h4 mb-3">Permisos por rol</h1>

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

    <form method="GET" action="{{ route('roles.permisos.edit') }}" class="mb-4" style="max-width: 20rem;">
        <label for="rol" class="form-label">Rol</label>
        <select name="rol" id="rol" class="form-select" onchange="this.form.submit()">
            @foreach ($roles as $rol)
                <option value="{{ $rol->id }}" @selected($rol->id === $rolSeleccionado->id)>{{ $rol->nombre }}</option>
            @endforeach
        </select>
    </form>

    <form method="POST" action="{{ route('roles.permisos.update') }}">
        @csrf
        <input type="hidden" name="rol_id" value="{{ $rolSeleccionado->id }}">

        @foreach ($permisosPorModulo as $modulo => $permisos)
            <h2 class="h6 mt-4">{{ $modulo }}</h2>
            @foreach ($permisos as $permiso)
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="permisos[]" value="{{ $permiso->id }}"
                           id="permiso-{{ $permiso->id }}"
                           @checked(in_array($permiso->id, $permisosAsignados))>
                    <label class="form-check-label" for="permiso-{{ $permiso->id }}">
                        {{ $permiso->codigo }} — {{ $permiso->descripcion }}
                    </label>
                </div>
            @endforeach
        @endforeach

        <button type="submit" class="btn btn-primary mt-4">Guardar</button>
    </form>
@endsection
```

- [ ] **Step 6: Run tests to verify they pass**

```bash
php artisan test tests/Feature/RolPermisoControllerTest.php
```

Expected: PASS (3 tests).

- [ ] **Step 7: Run the full suite**

```bash
php artisan test
```

Expected: 29 total (26 from Task 1 + 3 new).

- [ ] **Step 8: Commit**

```bash
git add app/Http/Controllers/RolPermisoController.php resources/views/roles routes/web.php tests/Feature/RolPermisoControllerTest.php
git commit -m "feat(usr): add permission matrix per role, lock ROL_ADMINISTRAR on Administrador"
```

---

### Task 3: `RegistroController` — auto-registro público de Clientes

**Files:**
- Create: `app/Http/Controllers/Auth/RegistroController.php`
- Create: `resources/views/auth/registro.blade.php`
- Modify: `routes/web.php` (add the two public routes)
- Test: `tests/Feature/RegistroControllerTest.php`

- [ ] **Step 1: Write the failing tests**

```php
<?php
// tests/Feature/RegistroControllerTest.php

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed());

test('GET /registro shows the form', function () {
    $this->get('/registro')->assertOk()->assertSee('form', escape: false);
});

test('a guest can self-register and always gets the Cliente role', function () {
    $response = $this->post('/registro', [
        'nombre' => 'Cliente Nuevo',
        'email' => 'cliente.nuevo@cafesigev.com',
        'password' => 'Secreto123',
        'password_confirmation' => 'Secreto123',
        'rol_id' => 1,
    ]);

    $response->assertRedirect('/login');
    $this->assertGuest();

    $creado = Usuario::where('email', 'cliente.nuevo@cafesigev.com')->first();
    expect($creado)->not->toBeNull();
    expect($creado->rol->nombre)->toBe('Cliente');
});

test('registering with a duplicate email fails validation', function () {
    $response = $this->post('/registro', [
        'nombre' => 'Duplicado',
        'email' => 'admin@cafesigev.com',
        'password' => 'Secreto123',
        'password_confirmation' => 'Secreto123',
    ]);

    $response->assertSessionHasErrors('email');
});

test('registering with mismatched password confirmation fails', function () {
    $response = $this->post('/registro', [
        'nombre' => 'Mismatch',
        'email' => 'mismatch@cafesigev.com',
        'password' => 'Secreto123',
        'password_confirmation' => 'Otra12345',
    ]);

    $response->assertSessionHasErrors('password');
});

test('an authenticated user cannot access /registro', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $this->get('/registro')->assertRedirect('/');
});
```

- [ ] **Step 2: Run tests to verify they fail**

```bash
php artisan test tests/Feature/RegistroControllerTest.php
```

Expected: FAIL — `/registro` doesn't exist yet (404).

- [ ] **Step 3: Add routes**

In `routes/web.php`:

```php
use App\Http\Controllers\Auth\RegistroController;

Route::get('/registro', [RegistroController::class, 'create'])->name('registro')->middleware('guest');
Route::post('/registro', [RegistroController::class, 'store'])->name('registro.store')->middleware('guest');
```

- [ ] **Step 4: `RegistroController`**

```php
<?php
// app/Http/Controllers/Auth/RegistroController.php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class RegistroController extends Controller
{
    public function create(): View
    {
        return view('auth.registro');
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:120', 'unique:usuarios,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $rolCliente = Rol::where('nombre', 'Cliente')->firstOrFail();

        Usuario::create([
            'nombre' => $datos['nombre'],
            'email' => $datos['email'],
            'password_hash' => Hash::make($datos['password']),
            'rol_id' => $rolCliente->id,
            'estado' => 'activo',
        ]);

        return redirect()->route('login')->with('exito', 'Cuenta creada. Ya puedes iniciar sesión.');
    }
}
```

Note: `rol_id` is deliberately never read from `$request` — even though the test above submits `'rol_id' => 1` to simulate tampering, `$datos` (from `validate()`) only contains `nombre`/`email`/`password`, and the `Usuario::create()` call always uses `$rolCliente->id` resolved by name, not whatever the client sent.

- [ ] **Step 5: `auth/registro.blade.php`**

```blade
{{-- resources/views/auth/registro.blade.php --}}
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>CaféSIGEV — Crear cuenta</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="d-flex align-items-center justify-content-center" style="min-height: 100vh;">
    <div class="card shadow-sm" style="width: 24rem;">
        <div class="card-body">
            <h1 class="h4 card-title mb-3">Crear cuenta</h1>

            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('registro.store') }}">
                @csrf
                <div class="mb-3">
                    <label for="nombre" class="form-label">Nombre</label>
                    <input type="text" name="nombre" id="nombre" class="form-control" value="{{ old('nombre') }}" required autofocus>
                </div>
                <div class="mb-3">
                    <label for="email" class="form-label">Correo</label>
                    <input type="email" name="email" id="email" class="form-control" value="{{ old('email') }}" required>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Contraseña</label>
                    <input type="password" name="password" id="password" class="form-control" required minlength="8">
                </div>
                <div class="mb-3">
                    <label for="password_confirmation" class="form-label">Confirmar contraseña</label>
                    <input type="password" name="password_confirmation" id="password_confirmation" class="form-control" required minlength="8">
                </div>
                <button type="submit" class="btn btn-primary w-100">Crear cuenta</button>
            </form>

            <p class="text-center mt-3 mb-0"><a href="{{ route('login') }}">Ya tengo cuenta</a></p>
        </div>
    </div>
</body>
</html>
```

- [ ] **Step 6: Run tests to verify they pass**

```bash
php artisan test tests/Feature/RegistroControllerTest.php
```

Expected: PASS (5 tests).

- [ ] **Step 7: Run the full suite**

```bash
php artisan test
```

Expected: 34 total (29 from Tasks 1-2 + 5 new).

- [ ] **Step 8: Commit**

```bash
git add app/Http/Controllers/Auth/RegistroController.php resources/views/auth/registro.blade.php routes/web.php tests/Feature/RegistroControllerTest.php
git commit -m "feat(usr): add public self-registration, always forcing the Cliente role"
```

---

### Task 4: Full-suite verification

- [ ] **Step 1: Run everything**

```bash
php artisan test
```

Expected: all 34 tests pass (skeleton's 22 + this module's 12).

- [ ] **Step 2: Fresh-install smoke test**

```bash
php artisan migrate:fresh --seed
php artisan serve &
curl -s -o /dev/null -w "%{http_code}\n" http://127.0.0.1:8000/login
curl -s -o /dev/null -w "%{http_code}\n" http://127.0.0.1:8000/registro
kill %1
```

Expected: `200` for both.

- [ ] **Step 3: No further commit needed** — verification-only. If anything fails, fix it in the relevant task and re-commit there.

---

## Plan Self-Review

**Spec coverage:**
- §3 CRUD de usuarios → Task 1 (routes, controller, both views, tests covering create/edit/toggle/duplicate-email/403-with-valid-id).
- §4 Matriz de permisos → Task 2 (routes, controller, view, tests covering replace/RN-USR-007 lock/403).
- §5 Auto-registro → Task 3 (routes, controller, view, tests covering role-forcing/duplicate-email/password-confirmation/guest-only).
- §2 decisions (no Spatie, same-home redirect, no auto-login after registro, no self-lockout restriction, INT id unchanged, UUID deferred) → respected: no new package, no role-based redirect logic added, `RegistroController::store()` redirects to `/login` not auto-login, no guard against an Administrador editing/deactivating their own account, no schema migration in this plan.
- §6 Testing → each task's own test file matches the spec's described coverage exactly.

**Placeholder scan:** no `TBD`/`TODO`; every step has complete, runnable code.

**Type consistency:** `Autorizacion::tienePermiso(string $codigo): bool` (already existing, from the skeleton) is called identically in `UsuarioController` and `RolPermisoController`. `Usuario::create([...])` and `Rol::where('nombre', ...)` match the `Usuario`/`Rol` models' actual `$fillable`/table names from the skeleton (Task 11) — `insignia_barista` is correctly never written here. Route names (`usuarios.index`, `usuarios.edit`, `roles.permisos.edit`, `registro`, `login`) are consistent between where they're defined (Tasks 1-3) and where they're referenced (controllers' `redirect()->route(...)` calls and Blade views' `route(...)` calls).
