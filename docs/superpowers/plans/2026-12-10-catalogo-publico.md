# Acceso público a home y catálogo — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Permitir que un visitante sin sesión vea la home ("Quiénes somos") y el catálogo (listado y ficha de producto) sin loguearse, mientras todo lo demás (opinar, comprar, mensajería, insignias, perfil) sigue exigiendo cuenta.

**Architecture:** Se sacan `/` y las dos rutas de catálogo del middleware `auth`; el navbar compartido se divide en una rama `@auth`/`@guest` para no romper cuando no hay usuario; y `LoginController::store()` pasa de un `redirect('/')` fijo a `redirect()->intended('/')` para que un guest que fue interceptado en una ruta protegida vuelva ahí tras loguearse.

**Tech Stack:** Laravel 11, Blade, Pest (tests), SQLite/MySQL vía `RefreshDatabase`.

Spec de referencia: `docs/superpowers/specs/2026-12-10-catalogo-publico-design.md`

---

## Nota de implementación sobre el navbar (ajuste menor frente a la spec)

La spec dice que los dropdowns (Comercial, Inventario, Comunidad, etc.) "ya
dependen de `Autorizacion::tienePermiso()` ... así que desaparecen solos".
Al revisar `partials/menu.blade.php` esto es cierto para todos los dropdowns
**excepto "Comercial"**, que se renderiza sin ningún `@if` — solo sus items
internos (Ventas, Clientes) son condicionales; "Catálogo" y "Mis compras"
son incondicionales. Si se dejara así, un guest vería un dropdown
"Comercial" con un link a "Mis compras" que lo manda a login — no es la
"barra simple" que pide la spec.

El resultado visual pedido (link directo a "Catálogo", sin dropdowns, sin
"Mis compras") es el mismo; el Task 3 envuelve **todo** el bloque de
dropdowns (`<ul class="navbar-nav me-auto">`) en `@auth`, con una rama
`@else` que solo pone un link "Catálogo" — en vez de confiar en que cada
dropdown se oculte por separado.

---

### Task 1: Rutas públicas para home y catálogo

**Files:**
- Modify: `routes/web.php:30` (línea de `/`)
- Modify: `routes/web.php` (bloque `OPI — Catálogo público y Opiniones`)
- Test: `tests/Feature/CatalogoControllerTest.php`
- Test: `tests/Feature/MenuTest.php`

- [ ] **Step 1: Escribir los tests que fallan (guest puede ver catálogo, pero no opinar)**

Al final de `tests/Feature/CatalogoControllerTest.php` (después del último
`it(...)`, antes del cierre del archivo):

```php
it('un guest sin sesión puede ver el listado del catálogo', function () {
    $this->post('/logout');
    crearProductoParaCatalogo(['nombre' => 'Café Público']);

    $this->get('/catalogo')->assertOk()->assertSee('Café Público');
});

it('un guest sin sesión puede ver la ficha de un producto', function () {
    $this->post('/logout');
    $producto = crearProductoParaCatalogo();

    $this->get("/catalogo/{$producto->id}")->assertOk();
});

it('un guest sin sesión es redirigido a login al intentar opinar', function () {
    $this->post('/logout');
    $producto = crearProductoParaCatalogo();

    $this->get("/catalogo/{$producto->id}/opinar")->assertRedirect('/login');
});
```

- [ ] **Step 2: Correr los tests y verificar que fallan**

Run: `php artisan test --filter=CatalogoControllerTest`
Expected: las tres pruebas nuevas FALLAN con un redirect a `/login` en
vez de 200 (porque `catalogo.index`/`catalogo.show` todavía exigen
`auth`).

- [ ] **Step 3: Sacar `/` del middleware `auth`**

En `routes/web.php`, reemplazar:

```php
Route::get('/', fn () => view('inicio'))->middleware('auth');
```

por:

```php
Route::get('/', fn () => view('inicio'));
```

- [ ] **Step 4: Sacar `catalogo.index`/`catalogo.show` del grupo `auth` + `zona:cliente`**

En `routes/web.php`, reemplazar el bloque:

```php
// OPI — Catálogo público y Opiniones (zona:cliente)
Route::middleware(['auth', 'zona:cliente'])->group(function () {
    Route::get('catalogo', [CatalogoController::class, 'index'])->name('catalogo.index');
    Route::get('catalogo/{producto}', [CatalogoController::class, 'show'])->name('catalogo.show');

    Route::get('catalogo/{producto}/opinar', [OpinionController::class, 'formulario'])->name('opiniones.formulario');
    Route::post('catalogo/{producto}/opinar', [OpinionController::class, 'guardar'])->name('opiniones.guardar');
    Route::get('mis-opiniones', [OpinionController::class, 'mias'])->name('opiniones.mias');
    Route::post('opiniones/{opinion}/desactivar', [OpinionController::class, 'desactivar'])->name('opiniones.desactivar');
    Route::post('opiniones/{opinion}/reactivar', [OpinionController::class, 'reactivar'])->name('opiniones.reactivar');
    Route::get('opiniones/moderacion', [OpinionController::class, 'moderacion'])->name('opiniones.moderacion');
});
```

por:

```php
// Catálogo público — sin login
Route::get('catalogo', [CatalogoController::class, 'index'])->name('catalogo.index');
Route::get('catalogo/{producto}', [CatalogoController::class, 'show'])->name('catalogo.show');

// OPI — Opiniones (zona:cliente)
Route::middleware(['auth', 'zona:cliente'])->group(function () {
    Route::get('catalogo/{producto}/opinar', [OpinionController::class, 'formulario'])->name('opiniones.formulario');
    Route::post('catalogo/{producto}/opinar', [OpinionController::class, 'guardar'])->name('opiniones.guardar');
    Route::get('mis-opiniones', [OpinionController::class, 'mias'])->name('opiniones.mias');
    Route::post('opiniones/{opinion}/desactivar', [OpinionController::class, 'desactivar'])->name('opiniones.desactivar');
    Route::post('opiniones/{opinion}/reactivar', [OpinionController::class, 'reactivar'])->name('opiniones.reactivar');
    Route::get('opiniones/moderacion', [OpinionController::class, 'moderacion'])->name('opiniones.moderacion');
});
```

(Los nombres de ruta no cambian — ningún `route('catalogo.index')` ni
`route('opiniones.*')` en vistas o controladores necesita tocarse.)

- [ ] **Step 5: Correr los tests y verificar que pasan**

Run: `php artisan test --filter=CatalogoControllerTest`
Expected: PASS — las tres pruebas nuevas y las existentes (que siguen
logueadas vía `beforeEach`) pasan.

- [ ] **Step 6: Correr la suite de catálogo y zona de acceso completa para detectar regresiones**

Run: `php artisan test --filter=CatalogoControllerTest --filter=ZonaAccesoTest`
Expected: PASS en ambos archivos (ZonaAccesoTest no debería verse
afectado — solo prueba rutas que siguen protegidas).

- [ ] **Step 7: Commit**

```bash
git add routes/web.php tests/Feature/CatalogoControllerTest.php
git commit -m "feat(catalogo): acceso público al listado y ficha de producto"
```

---

### Task 2: Redirigir al login con `intended()`

**Files:**
- Modify: `app/Http/Controllers/Auth/LoginController.php:49`
- Test: `tests/Feature/LoginTest.php`

- [ ] **Step 1: Escribir el test que falla**

Al final de `tests/Feature/LoginTest.php`:

```php
test('a guest redirected to login from a protected route returns there after logging in', function () {
    $this->get('/mi-perfil'); // guarda '/mi-perfil' en session('url.intended')

    $response = $this->post('/login', [
        'email' => 'admin@cafesigev.com',
        'password' => 'CafeSigev2026!',
    ]);

    $response->assertRedirect('/mi-perfil');
});
```

- [ ] **Step 2: Correr el test y verificar que falla**

Run: `php artisan test --filter=LoginTest`
Expected: FAIL — la nueva prueba espera un redirect a `/mi-perfil` pero
`LoginController::store()` siempre redirige a `/`.

- [ ] **Step 3: Cambiar el redirect fijo por `intended()`**

En `app/Http/Controllers/Auth/LoginController.php`, dentro de `store()`,
reemplazar:

```php
        return redirect('/');
```

por:

```php
        return redirect()->intended('/');
```

- [ ] **Step 4: Correr los tests y verificar que pasan**

Run: `php artisan test --filter=LoginTest`
Expected: PASS — incluyendo el test existente `'correct credentials log in
and load the role permission codes into session'`, que sigue esperando
`assertRedirect('/')` (no hay `url.intended` guardado en ese test, así que
`intended('/')` cae en el fallback `'/'`).

- [ ] **Step 5: Commit**

```bash
git add app/Http/Controllers/Auth/LoginController.php tests/Feature/LoginTest.php
git commit -m "fix(login): volver a la ruta protegida original tras loguearse"
```

---

### Task 3: Navbar con estado de invitado

**Files:**
- Modify: `resources/views/partials/menu.blade.php:44-259`
- Test: `tests/Feature/MenuTest.php`

- [ ] **Step 1: Escribir los tests que fallan**

Al final de `tests/Feature/MenuTest.php`:

```php
test('a guest sees a simple Catálogo link and no dropdowns', function () {
    $response = $this->get('/');

    $response->assertSee('Catálogo');
    $response->assertDontSee('Comercial');
    $response->assertDontSee('Mi perfil');
});

test('a guest sees Iniciar sesión and Registrarse buttons instead of the user block', function () {
    $this->get('/')
        ->assertSee('Iniciar sesión')
        ->assertSee('Registrarse');
});

test('an authenticated user does not see the guest buttons', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $this->get('/')->assertDontSee('Registrarse');
});
```

- [ ] **Step 2: Correr los tests y verificar que fallan**

Run: `php artisan test --filter=MenuTest`
Expected: FAIL — hoy un guest en `/` provoca un error 500 (`Call to a
member function on null` en `auth()->user()->nombre`), así que ninguna de
las tres pruebas nuevas pasa.

- [ ] **Step 3: Envolver el bloque de dropdowns en `@auth`/`@else`**

En `resources/views/partials/menu.blade.php`, el archivo actual tiene (a
partir de la línea 44):

```blade
        <div class="collapse navbar-collapse" id="navMain">
            <ul class="navbar-nav me-auto">

                {{-- ── Comercial ──────────────────────────────────────── --}}
                <li class="nav-item dropdown">
```

y cierra ese `<ul>` en la línea 239 con:

```blade
            </ul>

            {{-- ── Usuario + Salir ─────────────────────────────────────── --}}
            <ul class="navbar-nav align-items-center gap-2">
```

Reemplazar desde `<div class="collapse navbar-collapse" id="navMain">`
hasta el `<ul class="navbar-nav align-items-center gap-2">` (sin tocar el
contenido interno del `<ul class="navbar-nav me-auto">` con los
dropdowns — ese bloque completo, líneas 46-238, se mueve intacto dentro
del `@auth`) por:

```blade
        <div class="collapse navbar-collapse" id="navMain">
            @auth
                <ul class="navbar-nav me-auto">

                {{-- ── Comercial ──────────────────────────────────────── --}}
                <li class="nav-item dropdown">
```

... (todo el contenido original de los dropdowns, sin cambios) ...

```blade
                @endif

            </ul>
            @else
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link{{ request()->routeIs('catalogo.*') ? ' active' : '' }}"
                           href="{{ route('catalogo.index') }}">Catálogo</a>
                    </li>
                </ul>
            @endauth

            {{-- ── Usuario + Salir ─────────────────────────────────────── --}}
            <ul class="navbar-nav align-items-center gap-2">
```

- [ ] **Step 4: Envolver el bloque "Usuario + Salir" en `@auth`/`@else`**

Reemplazar (líneas ~241-258 del archivo original):

```blade
            {{-- ── Usuario + Salir ─────────────────────────────────────── --}}
            <ul class="navbar-nav align-items-center gap-2">
                <li class="nav-item">
                    <span class="navbar-text" style="font-size:.8rem;opacity:.7">
                        {{ auth()->user()->nombre }} · {{ auth()->user()->rol->nombre }}
                    </span>
                </li>
                <li class="nav-item">
                    <a class="nav-link{{ request()->routeIs('perfil.*') ? ' active' : '' }}"
                       href="{{ route('perfil.show') }}">Mi perfil</a>
                </li>
                <li class="nav-item">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-outline-secondary btn-sm">Salir</button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</nav>
```

por:

```blade
            {{-- ── Usuario + Salir ─────────────────────────────────────── --}}
            @auth
                <ul class="navbar-nav align-items-center gap-2">
                    <li class="nav-item">
                        <span class="navbar-text" style="font-size:.8rem;opacity:.7">
                            {{ auth()->user()->nombre }} · {{ auth()->user()->rol->nombre }}
                        </span>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link{{ request()->routeIs('perfil.*') ? ' active' : '' }}"
                           href="{{ route('perfil.show') }}">Mi perfil</a>
                    </li>
                    <li class="nav-item">
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="btn btn-outline-secondary btn-sm">Salir</button>
                        </form>
                    </li>
                </ul>
            @else
                <ul class="navbar-nav align-items-center gap-2">
                    <li class="nav-item">
                        <a class="btn btn-outline-light btn-sm" href="{{ route('login') }}">Iniciar sesión</a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-light btn-sm" href="{{ route('registro') }}">Registrarse</a>
                    </li>
                </ul>
            @endauth
        </div>
    </div>
</nav>
```

El resultado final del archivo debe tener esta estructura (resumida):

```blade
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container-fluid">
        <a class="navbar-brand" href="{{ url('/') }}">Cafe Tales</a>
        <button class="navbar-toggler" ...>...</button>

        <div class="collapse navbar-collapse" id="navMain">
            @auth
                <ul class="navbar-nav me-auto">
                    {{-- ...todos los dropdowns existentes, sin cambios... --}}
                </ul>
            @else
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link{{ request()->routeIs('catalogo.*') ? ' active' : '' }}"
                           href="{{ route('catalogo.index') }}">Catálogo</a>
                    </li>
                </ul>
            @endauth

            @auth
                <ul class="navbar-nav align-items-center gap-2">
                    {{-- ...bloque usuario + salir, sin cambios... --}}
                </ul>
            @else
                <ul class="navbar-nav align-items-center gap-2">
                    <li class="nav-item">
                        <a class="btn btn-outline-light btn-sm" href="{{ route('login') }}">Iniciar sesión</a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-light btn-sm" href="{{ route('registro') }}">Registrarse</a>
                    </li>
                </ul>
            @endauth
        </div>
    </div>
</nav>
```

- [ ] **Step 5: Correr los tests y verificar que pasan**

Run: `php artisan test --filter=MenuTest`
Expected: PASS — las tres pruebas nuevas y todas las existentes (que
siguen logueadas y entran por la rama `@auth`).

- [ ] **Step 6: Commit**

```bash
git add resources/views/partials/menu.blade.php tests/Feature/MenuTest.php
git commit -m "feat(navbar): estado de invitado con botones de login/registro"
```

---

### Task 4: Verificación final de la suite completa

**Files:** ninguno (solo verificación)

- [ ] **Step 1: Correr toda la suite de tests**

Run: `php artisan test`
Expected: PASS en todos los archivos — sin regresiones en
`ZonaAccesoTest`, `LoginTest`, `CatalogoControllerTest`, `MenuTest`, ni en
el resto de la suite.

- [ ] **Step 2: Si todo pasa, no hay commit adicional — Task 4 es solo verificación.**
