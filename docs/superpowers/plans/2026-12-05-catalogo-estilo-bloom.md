# Catálogo — Estilo Bloom Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Rediseñar las dos vistas del catálogo público (`catalogo/index` y
`catalogo/ficha`) con el lenguaje visual aprobado (inspirado en el template
Bloom, en la paleta de marca ya existente): imagen de producto, tamaño
(`unidad_medida`), tags (etiquetas ETQ) y una tarjeta con botón flotante al
hacer hover.

**Architecture:** Sin dependencias nuevas. Se agrega un eager-load de
`etiquetas` al controlador, un bloque nuevo de clases CSS al final de
`marca.css`, y se reescribe el markup de las dos vistas Blade para usar esas
clases y los datos que ya existen en el modelo (`imagen`, `unidad_medida`,
`etiquetas`).

**Tech Stack:** Laravel 12, Blade, Bootstrap 5.3.9, CSS puro (sin JS nuevo),
Pest.

---

## Convenciones ya verificadas (no volver a derivar)

- `CatalogoController::index()` actual:
  ```php
  public function index(): View
  {
      $promedios = DB::table('opiniones')
          ->where('estado', 'activo')
          ->groupBy('producto_id')
          ->selectRaw('producto_id, AVG(calificacion) as promedio')
          ->pluck('promedio', 'producto_id');

      $productos = Producto::where('estado', 'activo')
          ->orderBy('nombre')
          ->get()
          ->each(fn (Producto $producto) => $producto->promedio = $promedios->get($producto->id));

      return view('catalogo.index', compact('productos'));
  }
  ```
- `CatalogoController::show()` actual:
  ```php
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
  ```
- `app/Models/Producto.php` ya tiene `etiquetas(): BelongsToMany` (tabla
  pivote `producto_etiquetas`, sin columnas extra), `categoria()`, `finca()`.
  Columna `unidad_medida` (VARCHAR libre, valores usados en el proyecto:
  `UND`/`LB`/`KG`/`GR`/`BOLSA`, pero el dato real en BD puede venir en
  cualquier mayúscula/minúscula — **no normalizar el casing en esta spec**,
  mostrar tal cual viene).
- `etiquetas.nombre` es un `VARCHAR(80)` simple; `tipos_etiqueta.nombre`
  identifica el grupo (ej. "Origen", "Proceso", "Perfil de tueste"). Para
  esta spec solo se muestra `etiqueta.nombre`, no el nombre del tipo.
- Patrón correcto de imagen de producto, ya aplicado en
  `resources/views/ventas/nueva.blade.php` (commit `286b609`, misma sesión):
  ```blade
  @if($producto->imagen)
      <img src="{{ \Illuminate\Support\Facades\Storage::disk('r2')->url($producto->imagen) }}"
           ...>
  @else
      <div class="... d-flex align-items-center justify-content-center bg-light" style="...">☕</div>
  @endif
  ```
  Usar el mismo patrón (clase `Storage` completa inline, sin `use` nuevo en
  Blade) en ambas vistas de catálogo — no inventar una variante distinta.
- `resources/css/marca.css` (69 líneas) ya define `:root { --bs-primary:
  #8B4F3A; ... }`, fondo crema `#F2E8DC`, texto `#2B211C`, borde
  `#E6D4BF`, texto secundario `#6B5B4F`, acento miel `#C98A3E`. El bloque
  nuevo de esta spec se **agrega al final de este archivo**, no se crea un
  archivo CSS separado.
- `tests/Feature/CatalogoControllerTest.php` ya existe con el helper
  `crearProductoParaCatalogo(array $overrides = []): Producto` — reutilizar,
  no redefinir. Login de `beforeEach` ya deja una sesión de Administrador.
- **Lección de esta misma sesión:** `POST /login` tiene middleware `guest` —
  cambiar de usuario dentro de un test requiere `$this->post('/logout');`
  antes de volver a loguear (ya aplicado correctamente en el test existente
  `'GET /catalogo/{producto}/opinar sobre un producto inactivo da 404'`,
  seguir ese mismo patrón si una tarea nueva lo necesita).
- No existe en este proyecto un patrón de test de "¿compiló el asset
  app.css?" — el único test de ese estilo (`'la factura usa su propia hoja
  de estilos, aislada de marca.css'` en `VentaControllerTest.php`) prueba
  **aislamiento** entre `factura.css` y `app.css`, algo que no aplica aquí
  (las vistas de catálogo ya usan `app.css` como todo el resto del sitio).
  Por eso la Tarea 2 de este plan no incluye un test de compilación — sería
  inventar un patrón sin precedente real en el proyecto.

---

### Task 1: Eager-load de `etiquetas` en `CatalogoController`

**Files:**
- Modify: `app/Http/Controllers/CatalogoController.php`
- Modify: `tests/Feature/CatalogoControllerTest.php`

- [ ] **Paso 1: Agregar los tests que fallan**

```php
it('el listado del catálogo carga las etiquetas de varios productos en una sola consulta (sin N+1)', function () {
    // Dos productos a propósito: con un solo producto, una consulta por
    // producto y una consulta eager-load dan el mismo conteo (1) — el test
    // no distinguiría N+1 de un eager load real. Con dos, lazy-load
    // produciría 2 consultas a producto_etiquetas y eager-load solo 1.
    $tipoId = DB::table('tipos_etiqueta')->insertGetId([
        'nombre' => 'Proceso', 'seleccion_multiple' => true, 'orden' => 1, 'estado' => 'activo',
    ]);
    $etiquetaId = DB::table('etiquetas')->insertGetId([
        'tipo_etiqueta_id' => $tipoId, 'nombre' => 'Lavado', 'estado' => 'activo',
    ]);

    $producto1 = crearProductoParaCatalogo(['codigo' => 'CAT-N1']);
    $producto2 = crearProductoParaCatalogo(['codigo' => 'CAT-N2', 'nombre' => 'Café Catálogo 2']);
    DB::table('producto_etiquetas')->insert([
        ['producto_id' => $producto1->id, 'etiqueta_id' => $etiquetaId],
        ['producto_id' => $producto2->id, 'etiqueta_id' => $etiquetaId],
    ]);

    DB::enableQueryLog();
    $this->get('/catalogo')->assertOk();
    $consultas = DB::getQueryLog();
    DB::disableQueryLog();

    $consultasEtiquetas = collect($consultas)->filter(fn ($q) => str_contains($q['query'], 'producto_etiquetas'));
    expect($consultasEtiquetas)->toHaveCount(1);
});

it('la ficha carga las etiquetas del producto', function () {
    $producto = crearProductoParaCatalogo();
    $tipoId = DB::table('tipos_etiqueta')->insertGetId([
        'nombre' => 'Perfil de tueste', 'seleccion_multiple' => false, 'orden' => 1, 'estado' => 'activo',
    ]);
    $etiquetaId = DB::table('etiquetas')->insertGetId([
        'tipo_etiqueta_id' => $tipoId, 'nombre' => 'Tueste medio', 'estado' => 'activo',
    ]);
    DB::table('producto_etiquetas')->insert(['producto_id' => $producto->id, 'etiqueta_id' => $etiquetaId]);

    $response = $this->get("/catalogo/{$producto->id}");
    $response->assertOk();
    expect($response->viewData('producto')->etiquetas->pluck('nombre')->all())->toBe(['Tueste medio']);
});
```

- [ ] **Paso 2: Ejecutar — deben fallar**

```bash
php artisan test tests/Feature/CatalogoControllerTest.php --filter="etiquetas"
```
Esperado: `FAIL` en ambos tests — el primero porque sin eager load
`Producto::where(...)->get()` dispara una consulta a `producto_etiquetas`
por cada uno de los 2 productos al acceder a `$producto->etiquetas` en la
vista (2 consultas, no 1); el segundo porque `$producto->load([...])` en
`show()` todavía no incluye `'etiquetas'`.

- [ ] **Paso 3: Implementar el eager load**

```php
    public function index(): View
    {
        $promedios = DB::table('opiniones')
            ->where('estado', 'activo')
            ->groupBy('producto_id')
            ->selectRaw('producto_id, AVG(calificacion) as promedio')
            ->pluck('promedio', 'producto_id');

        $productos = Producto::with('etiquetas')
            ->where('estado', 'activo')
            ->orderBy('nombre')
            ->get()
            ->each(fn (Producto $producto) => $producto->promedio = $promedios->get($producto->id));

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

        $producto->load(['categoria', 'finca', 'etiquetas']);

        return view('catalogo.ficha', compact('producto', 'opiniones', 'promedio', 'miOpinion'));
    }
```

(Solo cambian la línea de `Producto::with('etiquetas')->where(...)` en
`index()` y el array de `load([...])` en `show()` — el resto del método
queda idéntico.)

- [ ] **Paso 4: Ejecutar — deben pasar**

```bash
php artisan test tests/Feature/CatalogoControllerTest.php
```
Esperado: `PASS`, todos los tests de este archivo (los nuevos + los 5 ya
existentes).

- [ ] **Paso 5: Commit**

```bash
git add app/Http/Controllers/CatalogoController.php tests/Feature/CatalogoControllerTest.php
git commit -m "feat(catalogo): eager-load de etiquetas en index() y show()"
```

---

### Task 2: Bloque de estilos nuevo en `marca.css`

**Files:**
- Modify: `resources/css/marca.css`

No hay vista todavía que use estas clases — se agregan primero, verificando
solo que el build no se rompe, y se consumen en las Tareas 3 y 4.

- [ ] **Paso 1: Agregar el bloque al final de `resources/css/marca.css`**

```css
/* ── Catálogo — estilo "Bloom" (ver docs/superpowers/specs/
   2026-12-05-catalogo-estilo-bloom-design.md) ──────────────────────── */

.catalogo-img-wrap {
  position: relative;
  aspect-ratio: 1 / 1;
  overflow: hidden;
  border-radius: .5rem .5rem 0 0;
  background: linear-gradient(135deg, #C98A3E 0%, #8B4F3A 100%);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 2.5rem;
}

.catalogo-img-wrap img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.catalogo-size-badge {
  position: absolute;
  top: 10px;
  right: 10px;
  background: rgba(43, 33, 28, .65);
  color: #FFFBF6;
  font-size: .7rem;
  font-weight: 600;
  padding: .2rem .55rem;
  border-radius: 999px;
  letter-spacing: .02em;
}

.catalogo-overlay-btn {
  position: absolute;
  left: 50%;
  bottom: 14px;
  transform: translate(-50%, 10px);
  background: #FFFBF6;
  color: #2B211C;
  border: none;
  border-radius: 999px;
  padding: .4rem 1rem;
  font-size: .8rem;
  font-weight: 600;
  opacity: 0;
  transition: all .2s ease;
  box-shadow: 0 2px 8px rgba(0, 0, 0, .15);
  text-decoration: none;
}

.catalogo-img-wrap:hover .catalogo-overlay-btn {
  opacity: 1;
  transform: translate(-50%, 0);
}

.catalogo-rating-badge {
  display: inline-block;
  background: #F2E8DC;
  color: #6B5B4F;
  font-size: .72rem;
  padding: .15rem .5rem;
  border-radius: 999px;
}

.catalogo-tag-row {
  display: flex;
  gap: .35rem;
  flex-wrap: wrap;
}

.catalogo-tag {
  font-size: .68rem;
  border: 1px solid #E6D4BF;
  color: #6B5B4F;
  padding: .12rem .5rem;
  border-radius: 999px;
  background: #fff;
}

.catalogo-price {
  color: #8B4F3A;
  font-weight: 700;
}

.catalogo-unit {
  color: #6B5B4F;
  font-size: .78rem;
}
```

- [ ] **Paso 2: Verificar que el build sigue compilando**

```bash
npm run build
```
Esperado: termina sin errores, genera `public/build/manifest.json` con la
entrada de `resources/css/app.css` igual que antes (el bloque nuevo es CSS
plano sin sintaxis especial, no debería fallar, pero confirmar).

- [ ] **Paso 3: Commit**

```bash
git add resources/css/marca.css
git commit -m "feat(catalogo): clases CSS para el estilo Bloom (tarjeta, badges, hover)"
```

---

### Task 3: Rediseño de `catalogo/index.blade.php`

**Files:**
- Modify: `resources/views/catalogo/index.blade.php`
- Modify: `tests/Feature/CatalogoControllerTest.php`

- [ ] **Paso 1: Agregar los tests que fallan**

```php
it('el listado muestra la imagen del producto desde el disco r2 cuando existe', function () {
    $producto = crearProductoParaCatalogo(['imagen' => 'productos/catalogo-test.jpg']);
    $urlEsperada = \Illuminate\Support\Facades\Storage::disk('r2')->url('productos/catalogo-test.jpg');

    $response = $this->get('/catalogo')->assertOk();
    $response->assertSee($urlEsperada, false);
});

it('el listado muestra el fallback ☕ cuando el producto no tiene imagen', function () {
    crearProductoParaCatalogo(['imagen' => null]);

    $response = $this->get('/catalogo')->assertOk();
    $response->assertSee('☕', false);
});

it('el listado muestra la unidad de medida junto al precio', function () {
    crearProductoParaCatalogo(['unidad_medida' => 'BOLSA']);

    $this->get('/catalogo')->assertOk()->assertSee('/ BOLSA', false);
});

it('el listado muestra las etiquetas del producto como tags', function () {
    $producto = crearProductoParaCatalogo();
    $tipoId = DB::table('tipos_etiqueta')->insertGetId([
        'nombre' => 'Proceso', 'seleccion_multiple' => true, 'orden' => 1, 'estado' => 'activo',
    ]);
    $etiquetaId = DB::table('etiquetas')->insertGetId([
        'tipo_etiqueta_id' => $tipoId, 'nombre' => 'Lavado', 'estado' => 'activo',
    ]);
    DB::table('producto_etiquetas')->insert(['producto_id' => $producto->id, 'etiqueta_id' => $etiquetaId]);

    $this->get('/catalogo')->assertOk()->assertSee('Lavado');
});

it('el listado no muestra la fila de tags cuando el producto no tiene etiquetas', function () {
    crearProductoParaCatalogo();

    $response = $this->get('/catalogo')->assertOk();
    $response->assertDontSee('catalogo-tag-row', false);
});
```

- [ ] **Paso 2: Ejecutar — deben fallar**

```bash
php artisan test tests/Feature/CatalogoControllerTest.php --filter="listado muestra|fallback|tags"
```
Esperado: `FAIL` — el markup actual no tiene imagen, badge de unidad, ni
tags.

- [ ] **Paso 3: Reescribir la vista**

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
                <div class="card h-100 border-0">
                    <div class="catalogo-img-wrap">
                        @if($producto->imagen)
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('r2')->url($producto->imagen) }}"
                                 alt="{{ $producto->nombre }}">
                        @else
                            ☕
                        @endif
                        <span class="catalogo-size-badge">{{ $producto->unidad_medida }}</span>
                        <a href="{{ route('catalogo.show', $producto) }}" class="catalogo-overlay-btn">Ver producto</a>
                    </div>
                    <div class="card-body text-center">
                        <span class="catalogo-rating-badge">
                            @if($producto->promedio)
                                ⭐ {{ number_format($producto->promedio, 1) }}
                            @else
                                Sin calificaciones aún
                            @endif
                        </span>
                        <h6 class="card-title mt-2 mb-2">{{ $producto->nombre }}</h6>
                        @if($producto->etiquetas->isNotEmpty())
                            <div class="catalogo-tag-row justify-content-center mb-2">
                                @foreach($producto->etiquetas as $etiqueta)
                                    <span class="catalogo-tag">{{ $etiqueta->nombre }}</span>
                                @endforeach
                            </div>
                        @endif
                        <p class="mb-2">
                            <span class="catalogo-price">${{ number_format($producto->precio_venta, 0, ',', '.') }}</span>
                            <span class="catalogo-unit">/ {{ $producto->unidad_medida }}</span>
                        </p>
                        <a href="{{ route('catalogo.show', $producto) }}" class="btn btn-outline-primary btn-sm w-100">Ver detalle</a>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
```

- [ ] **Paso 4: Ejecutar — deben pasar**

```bash
php artisan test tests/Feature/CatalogoControllerTest.php
```
Esperado: `PASS`, todos los tests del archivo. En particular, confirmar que
`'el catálogo lista solo productos activos'` (test ya existente) sigue
pasando — el cambio de markup no debe afectar la visibilidad por estado.

- [ ] **Paso 5: Commit**

```bash
git add resources/views/catalogo/index.blade.php tests/Feature/CatalogoControllerTest.php
git commit -m "feat(catalogo): rediseño del listado con imagen, tamaño y tags (estilo Bloom)"
```

---

### Task 4: Rediseño de `catalogo/ficha.blade.php`

**Files:**
- Modify: `resources/views/catalogo/ficha.blade.php`
- Modify: `tests/Feature/CatalogoControllerTest.php`

- [ ] **Paso 1: Agregar los tests que fallan**

```php
it('la ficha muestra la imagen del producto desde el disco r2 cuando existe', function () {
    $producto = crearProductoParaCatalogo(['imagen' => 'productos/ficha-test.jpg']);
    $urlEsperada = \Illuminate\Support\Facades\Storage::disk('r2')->url('productos/ficha-test.jpg');

    $response = $this->get("/catalogo/{$producto->id}")->assertOk();
    $response->assertSee($urlEsperada, false);
});

it('la ficha muestra el fallback ☕ cuando el producto no tiene imagen', function () {
    $producto = crearProductoParaCatalogo(['imagen' => null]);

    $response = $this->get("/catalogo/{$producto->id}")->assertOk();
    $response->assertSee('☕', false);
});

it('la ficha muestra la unidad de medida junto al precio', function () {
    $producto = crearProductoParaCatalogo(['unidad_medida' => 'BOLSA']);

    $this->get("/catalogo/{$producto->id}")->assertOk()->assertSee('/ BOLSA', false);
});

it('la ficha muestra las etiquetas del producto como tags', function () {
    $producto = crearProductoParaCatalogo();
    $tipoId = DB::table('tipos_etiqueta')->insertGetId([
        'nombre' => 'Perfil de tueste', 'seleccion_multiple' => false, 'orden' => 1, 'estado' => 'activo',
    ]);
    $etiquetaId = DB::table('etiquetas')->insertGetId([
        'tipo_etiqueta_id' => $tipoId, 'nombre' => 'Tueste medio', 'estado' => 'activo',
    ]);
    DB::table('producto_etiquetas')->insert(['producto_id' => $producto->id, 'etiqueta_id' => $etiquetaId]);

    $this->get("/catalogo/{$producto->id}")->assertOk()->assertSee('Tueste medio');
});

it('la ficha no muestra la fila de tags cuando el producto no tiene etiquetas', function () {
    $producto = crearProductoParaCatalogo();

    $response = $this->get("/catalogo/{$producto->id}")->assertOk();
    $response->assertDontSee('catalogo-tag-row', false);
});
```

- [ ] **Paso 2: Ejecutar — deben fallar**

```bash
php artisan test tests/Feature/CatalogoControllerTest.php --filter="ficha muestra la imagen|ficha muestra el fallback|ficha muestra la unidad|ficha muestra las etiquetas|ficha no muestra"
```
Esperado: `FAIL`.

- [ ] **Paso 3: Reescribir la vista**

```blade
{{-- resources/views/catalogo/ficha.blade.php --}}
@extends('layouts.app')
@section('titulo', $producto->nombre)
@section('contenido')
<div class="container py-4">
    <a href="{{ route('catalogo.index') }}" class="btn btn-outline-secondary btn-sm mb-3">← Volver al catálogo</a>

    <div class="row g-4">
        <div class="col-12 col-md-5">
            <div class="catalogo-img-wrap" style="border-radius:.5rem;">
                @if($producto->imagen)
                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('r2')->url($producto->imagen) }}"
                         alt="{{ $producto->nombre }}">
                @else
                    ☕
                @endif
                <span class="catalogo-size-badge">{{ $producto->unidad_medida }}</span>
            </div>
        </div>
        <div class="col-12 col-md-7">
            <p class="text-muted mb-1">
                {{ $producto->categoria->nombre }}@if($producto->finca) · {{ $producto->finca->nombre }}@endif
            </p>
            <h1 class="h4">{{ $producto->nombre }}</h1>

            @if($producto->etiquetas->isNotEmpty())
                <div class="catalogo-tag-row mb-3">
                    @foreach($producto->etiquetas as $etiqueta)
                        <span class="catalogo-tag">{{ $etiqueta->nombre }}</span>
                    @endforeach
                </div>
            @endif

            <p>{{ $producto->descripcion }}</p>

            <p class="h5 mb-3">
                <span class="catalogo-price">${{ number_format($producto->precio_venta, 0, ',', '.') }}</span>
                <span class="catalogo-unit">/ {{ $producto->unidad_medida }}</span>
            </p>

            <p class="mb-4">
                <span class="catalogo-rating-badge">
                    @if($promedio)
                        ⭐ {{ number_format($promedio, 1) }} ({{ $opiniones->count() }} opinión{{ $opiniones->count() === 1 ? '' : 'es' }})
                    @else
                        Sin calificaciones aún
                    @endif
                </span>
            </p>

            @if(\App\Support\Autorizacion::tienePermiso('OPI_PUBLICAR'))
                <a href="{{ route('opiniones.formulario', $producto) }}" class="btn btn-primary btn-sm mb-4">
                    {{ $miOpinion ? 'Editar mi opinión' : 'Opinar sobre este café' }}
                </a>
            @endif
        </div>
    </div>

    <h2 class="h6 mt-4">Opiniones</h2>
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

- [ ] **Paso 4: Ejecutar — deben pasar**

```bash
php artisan test tests/Feature/CatalogoControllerTest.php
```
Esperado: `PASS`, todos los tests del archivo. En particular, confirmar que
`'la ficha muestra "Sin calificaciones aún"...'`,
`'la ficha muestra el promedio correcto...'`, y
`'la ficha muestra "Barista verificado"...'` (los tres ya existentes) siguen
pasando sin cambios — el rediseño no debe tocar la lógica de opiniones.

- [ ] **Paso 5: Ejecutar la suite completa**

```bash
php artisan test
```
Esperado: todos los tests del proyecto pasan (no solo los de catálogo).

- [ ] **Paso 6: Commit**

```bash
git add resources/views/catalogo/ficha.blade.php tests/Feature/CatalogoControllerTest.php
git commit -m "feat(catalogo): rediseño de la ficha de producto con imagen, tamaño y tags (estilo Bloom)"
```

---

### Task 5: Verificación manual en navegador

**Files:**
- Ninguno (solo verificación)

- [ ] **Paso 1: Levantar el servidor**

```bash
php artisan serve
```

- [ ] **Paso 2: Preparar datos de prueba variados**

Como Administrador (`admin@cafesigev.com` / `CafeSigev2026!`), en
`/productos/crear`:
- Un producto **con imagen subida, con al menos 2 etiquetas, y con
  opiniones existentes** (para ver la tarjeta completa).
- Un producto **sin imagen** (para confirmar el fallback ☕).
- Un producto **sin ninguna etiqueta** (para confirmar que no aparece una
  fila de tags vacía).
- Un producto **sin opiniones** (para confirmar "Sin calificaciones aún").

- [ ] **Paso 3: Recorrido visual en `/catalogo`**

- Confirmar que la tarjeta del producto con imagen muestra la foto real
  (no el emoji), con la insignia de unidad arriba a la derecha.
- Pasar el mouse sobre la imagen → confirmar que aparece el botón "Ver
  producto" con la transición suave.
- Confirmar que el producto sin imagen muestra ☕ en vez de una imagen
  rota.
- Confirmar que las etiquetas aparecen como píldoras bajo el nombre, y que
  el producto sin etiquetas no deja un espacio vacío raro donde irían.
- Confirmar que el precio aparece en terracota con la unidad al lado
  (ej. "$48.000 / BOLSA").
- Redimensionar la ventana a un ancho de celular (~375px) → confirmar que
  la grilla se reduce a 2 columnas (`row-cols-2`, ya existente) sin que el
  contenido de la tarjeta se desborde.

- [ ] **Paso 4: Recorrido visual en la ficha (`/catalogo/{id}`)**

- Confirmar el layout de dos columnas en desktop (imagen grande a la
  izquierda, info a la derecha).
- Redimensionar a ancho de celular → confirmar que las columnas se apilan
  verticalmente (imagen arriba, info abajo) sin overlap ni texto cortado.
- Confirmar que las etiquetas, el precio+unidad, la insignia de
  calificación y el botón de opinar se ven en el mismo lenguaje visual que
  la tarjeta del listado.
- Confirmar que las opiniones existentes (incluyendo una de un autor con
  insignia de barista) se siguen viendo exactamente igual que antes del
  rediseño.

- [ ] **Paso 5: Registrar hallazgos**

Si surge algún hallazgo no obvio durante la verificación manual (por
ejemplo, algo que se vea distinto a los mockups aprobados, o un caso límite
no cubierto por los tests), agregarlo como una nueva sección en
`docs/bitacora-2026-12-04.md` (o una bitácora nueva con la fecha del día de
ejecución si es distinta).
