# Marca Aplicada — Cafe Tales — Plan de Implementación

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Aplicar al código real (CSS + texto en Blade) la identidad de marca "Cafe Tales" ya definida en `docs/MARCA.md` — navbar terracota, fondo crema, títulos en serif, y el nombre "Cafe Tales" en las pantallas visibles.

**Architecture:** Un archivo CSS nuevo (`resources/css/marca.css`) con overrides de variables y clases de Bootstrap 5.3, importado una sola vez desde `app.css`. Como todas las vistas de los módulos de negocio ya usan clases Bootstrap estándar, el cambio se propaga sin tocarlas. Solo se editan los 3 partials del layout compartido y las pantallas de autenticación/inicio para el texto de marca.

**Tech Stack:** Bootstrap 5.3.9 (CSS precompilado, sin Sass), Vite, Google Fonts por CDN.

**Spec de referencia:** `docs/superpowers/specs/2026-12-04-marca-aplicada-design.md`

---

## Nota sobre verificación

Este plan **no tiene tests automatizados** — es un cambio de CSS/texto puro, ya confirmado en la spec que no rompe la suite de Pest existente (ningún test hace `assertSee('CaféSIGEV')`). Cada tarea reemplaza el ciclo TDD por un paso de **verificación visual explícita**: levantar `php artisan serve` (o usar uno ya corriendo) y confirmar en el navegador lo que el paso describe.

---

## Mapa de archivos

### Nuevos
| Archivo | Responsabilidad |
|---|---|
| `resources/css/marca.css` | Overrides de variables/clases de Bootstrap para la paleta e tipografía de marca |

### Modificados
| Archivo | Qué cambia |
|---|---|
| `resources/css/app.css` | Importa `marca.css` después de Bootstrap |
| `resources/views/layouts/app.blade.php` | `<link>` a Google Fonts (Lora); `<title>` default → "Cafe Tales" |
| `resources/views/partials/cabecera.blade.php` | Texto "CaféSIGEV" → "Cafe Tales" |
| `resources/views/partials/menu.blade.php` | Clases del `<nav>` → `navbar-dark bg-primary`; texto del `navbar-brand` → "Cafe Tales" |
| `resources/views/partials/pie.blade.php` | Texto "CaféSIGEV" → "Cafe Tales" |
| `resources/views/auth/login.blade.php` | `<link>` a Google Fonts; `<title>` y `<h1>` → "Cafe Tales" |
| `resources/views/auth/registro.blade.php` | `<link>` a Google Fonts; `<title>` → "Cafe Tales" |
| `resources/views/inicio.blade.php` | `<h1>` → "Cafe Tales" |

### Sin cambios (decisión explícita de la spec)
- `resources/views/ventas/factura.blade.php` — mantiene "CaféSIGEV" (nombre técnico interno en un documento legal).
- Ninguna vista de los módulos de negocio (`ventas/*`, `productos/*`, `clientes/*`, `inventario/*`, `facturacion/*`, `reportes/*`).

---

## Tarea 1: Crear `resources/css/marca.css` e importarlo

**Files:**
- Create: `resources/css/marca.css`
- Modify: `resources/css/app.css`

- [ ] **Paso 1: Crear `resources/css/marca.css`**

```css
/* resources/css/marca.css */

/* Bootstrap 5.3 lee estas variables globales solo en utilidades
   (bg-primary, text-primary, el selector `a`). Componentes como
   .btn-primary y .table-light traen su color horneado dentro de la
   propia clase compilada — por eso además de los overrides de :root
   hay bloques específicos para esas clases más abajo. */
:root {
  --bs-primary: #8B4F3A;
  --bs-primary-rgb: 139, 79, 58;
  --bs-link-color-rgb: 139, 79, 58;
  --bs-link-hover-color-rgb: 109, 61, 44;
  --bs-body-bg: #F2E8DC;
  --bs-body-color: #2B211C;
  --bs-light: #F2E8DC;
  --bs-light-rgb: 242, 232, 220;
}

/* .card hereda --bs-card-bg de --bs-body-bg por defecto — sin este
   override las tarjetas se volverían crema junto con el fondo general. */
.card {
  --bs-card-bg: #fff;
}

.btn-primary {
  --bs-btn-bg: #8B4F3A;
  --bs-btn-border-color: #8B4F3A;
  --bs-btn-hover-bg: #6d3c2c;
  --bs-btn-hover-border-color: #6d3c2c;
  --bs-btn-active-bg: #5c3225;
  --bs-btn-active-border-color: #5c3225;
}

.table-light {
  --bs-table-bg: #F2E8DC;
  --bs-table-striped-bg: #ECE0D1;
  --bs-table-border-color: #E6D4BF;
}

h1, h2, h3, h4, h5, h6, .navbar-brand {
  font-family: 'Lora', Georgia, serif;
}
```

- [ ] **Paso 2: Importar `marca.css` en `resources/css/app.css`**

Contenido completo del archivo (reemplaza el actual):

```css
@import "bootstrap/dist/css/bootstrap.min.css";
@import "./marca.css";
```

- [ ] **Paso 3: Verificación visual**

```bash
php artisan serve
```

Abrir `http://localhost:8000/login`. **Esperado:** el botón "Entrar" ya se ve
terracota (`#8B4F3A`), no azul — esto confirma que `marca.css` se está
cargando, aunque todavía no hay navbar ni fuente Lora visibles (eso llega en
la Tarea 2). Si el botón sigue azul, revisar que Vite esté compilando
(`npm run dev` o `npm run build`) y que `app.css` realmente importe
`marca.css`.

- [ ] **Paso 4: Commit**

```bash
git add resources/css/marca.css resources/css/app.css
git commit -m "feat(marca): crear overrides de Bootstrap para paleta de marca Cafe Tales"
```

---

## Tarea 2: Layout compartido y partials (navbar, cabecera, pie)

**Files:**
- Modify: `resources/views/layouts/app.blade.php`
- Modify: `resources/views/partials/cabecera.blade.php`
- Modify: `resources/views/partials/menu.blade.php`
- Modify: `resources/views/partials/pie.blade.php`

- [ ] **Paso 1: Agregar Google Fonts y cambiar el título default en `layouts/app.blade.php`**

Archivo completo (reemplaza el actual):

```blade
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>@yield('titulo', 'Cafe Tales')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lora:wght@400;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="d-flex flex-column" style="min-height: 100vh;">
    @include('partials.cabecera')
    @include('partials.menu')

    <main class="container-fluid flex-grow-1 py-4">
        @yield('contenido')
    </main>

    @include('partials.pie')
    @stack('scripts')
</body>
</html>
```

- [ ] **Paso 2: Cambiar el texto en `partials/cabecera.blade.php`**

Archivo completo (reemplaza el actual):

```blade
<header class="container-fluid bg-dark text-white py-2">
    <span>Cafe Tales — Sesión: {{ auth()->user()->nombre }} ({{ auth()->user()->rol->nombre }})</span>
</header>
```

- [ ] **Paso 3: Cambiar clases y texto del navbar en `partials/menu.blade.php`**

Reemplazar solo la línea de apertura del `<nav>` y el `navbar-brand` (el resto
del archivo, todos los `@if` de permisos, queda exactamente igual — no
tocar):

```blade
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container-fluid">
        <a class="navbar-brand" href="{{ url('/') }}">Cafe Tales</a>
```

- [ ] **Paso 4: Cambiar el texto en `partials/pie.blade.php`**

Archivo completo (reemplaza el actual):

```blade
<footer class="container-fluid text-center text-muted py-3 mt-auto">
    <small>Cafe Tales &copy; {{ date('Y') }}</small>
</footer>
```

- [ ] **Paso 5: Verificación visual**

Con el servidor corriendo, iniciar sesión como admin
(`admin@cafesigev.com` / `CafeSigev2026!`) y navegar a cualquier pantalla
protegida (p. ej. `/ventas`). **Esperado:**

- El navbar principal (el de los links de módulos) es terracota sólido
  (`#8B4F3A`), con texto claro — no el gris claro de antes.
- El título "Cafe Tales" en el navbar se ve en una fuente serif
  (Lora) distinta del resto del texto sans-serif de la página.
- La franja superior de sesión ("Cafe Tales — Sesión: ...") sigue oscura
  (`bg-dark`, sin cambios de color) pero con el texto actualizado.
- El pie de página dice "Cafe Tales © 2026".
- El título de la pestaña del navegador dice "Cafe Tales" (o el título
  específico de cada vista con `@section('titulo', ...)`, que sigue
  funcionando igual).

- [ ] **Paso 6: Commit**

```bash
git add resources/views/layouts/app.blade.php resources/views/partials/cabecera.blade.php resources/views/partials/menu.blade.php resources/views/partials/pie.blade.php
git commit -m "feat(marca): navbar terracota, tipografía Lora y texto Cafe Tales en el layout"
```

---

## Tarea 3: Pantallas de autenticación e inicio

**Files:**
- Modify: `resources/views/auth/login.blade.php`
- Modify: `resources/views/auth/registro.blade.php`
- Modify: `resources/views/inicio.blade.php`

Estas dos pantallas de auth tienen su propio `<head>` (no usan
`layouts.app`), así que cada una necesita su propio `<link>` de Google
Fonts para que el `<h1>` realmente cargue Lora — si se omite, el `<h1>` cae
a la serif del sistema (`Georgia, serif`) sin romper nada, pero no se vería
igual que el resto de la app.

- [ ] **Paso 1: Actualizar `auth/login.blade.php`**

Archivo completo (reemplaza el actual):

```blade
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Cafe Tales — Iniciar sesión</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lora:wght@400;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="d-flex align-items-center justify-content-center" style="min-height: 100vh;">
    <div class="card shadow-sm" style="width: 24rem;">
        <div class="card-body">
            <h1 class="h4 card-title mb-3">Cafe Tales</h1>

            @if ($errors->any())
                <div class="alert alert-danger">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('login.store') }}">
                @csrf
                <div class="mb-3">
                    <label for="email" class="form-label">Correo</label>
                    <input type="email" name="email" id="email" class="form-control" value="{{ old('email') }}" required autofocus>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Contraseña</label>
                    <input type="password" name="password" id="password" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">Entrar</button>
            </form>
        </div>
    </div>
</body>
</html>
```

- [ ] **Paso 2: Actualizar `auth/registro.blade.php`**

Reemplazar solo las líneas del `<head>` (el resto del formulario, el
`<h1>` que dice "Crear cuenta", y todo lo demás quedan exactamente igual —
no tocar):

```blade
{{-- resources/views/auth/registro.blade.php --}}
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Cafe Tales — Crear cuenta</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lora:wght@400;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
```

- [ ] **Paso 3: Actualizar `inicio.blade.php`**

Archivo completo (reemplaza el actual):

```blade
@extends('layouts.app')

@section('titulo', 'Inicio')

@section('contenido')
    <h1>Cafe Tales — esqueleto en pie.</h1>
@endsection
```

- [ ] **Paso 4: Verificación visual**

- Cerrar sesión y abrir `http://localhost:8000/login`. **Esperado:** la
  pestaña dice "Cafe Tales — Iniciar sesión"; el `<h1>` "Cafe Tales" dentro
  de la tarjeta se ve en Lora (serif); el botón "Entrar" es terracota.
- Abrir `http://localhost:8000/registro`. **Esperado:** mismo tratamiento
  de fuente/título; el formulario y el `<h1>` "Crear cuenta" quedan
  intactos (solo cambió el `<title>` de la pestaña y la fuente cargada).
- Iniciar sesión y verificar `http://localhost:8000/` (inicio).
  **Esperado:** el `<h1>` dice "Cafe Tales — esqueleto en pie." y se ve en
  Lora porque hereda la regla `h1{font-family:'Lora',...}` de
  `marca.css` a través de `layouts.app`.

- [ ] **Paso 5: Commit**

```bash
git add resources/views/auth/login.blade.php resources/views/auth/registro.blade.php resources/views/inicio.blade.php
git commit -m "feat(marca): texto Cafe Tales en login, registro e inicio"
```

---

## Tarea 4: Verificación manual de cierre

**Files:** ninguno (solo verificación)

Esta tarea recorre los casos de riesgo identificados en la spec que las
Tareas 1-3 no verifican directamente: componentes que *no* debían
cambiar de color, y la caja que usa `bg-light`.

- [ ] **Paso 1: Confirmar que los colores semánticos (no de marca) quedaron intactos**

Con sesión de admin, ir a `/ventas` y anular cualquier venta existente (o
crear una y anularla). **Esperado:**

- El botón de anular usa `btn-outline-danger` — debe verse con el rojo
  estándar de Bootstrap (`#dc3545`-ish), **no** terracota ni ningún color
  de la paleta de marca.
- Si la anulación muestra un `alert-danger` o similar, debe verse con el
  rojo/rosa estándar de Bootstrap, sin cambios.

Si cualquiera de estos se ve terracota o crema, algo en `marca.css` quedó
demasiado amplio (revisar que no se haya tocado `--bs-danger`/
`--bs-danger-rgb` por error — el plan nunca los menciona, así que no
deberían aparecer en `marca.css`).

- [ ] **Paso 2: Confirmar la caja placeholder de `ventas/nueva.blade.php`**

Ir a `/ventas/nueva`. Si existe algún producto sin imagen, debe mostrar la
caja "☕" que usa `bg-light`. **Esperado:** la caja se ve con el mismo tono
crema que el resto del fondo de página (`--bs-light` ahora es igual a
`--bs-body-bg`), sin contraste roto ni texto illegible.

- [ ] **Paso 3: Confirmar que la factura impresa no cambió**

Generar o abrir una factura existente en `/ventas/{id}/factura`.
**Esperado:** el documento se ve exactamente igual que antes — sigue
diciendo "Documento generado por CaféSIGEV" al pie, sin navbar ni fondo
crema (ese layout, `layouts/factura.blade.php`, nunca se tocó en este
plan).

- [ ] **Paso 4: Confirmar las tablas con `table-light`**

Ir a cualquier pantalla con tabla (p. ej. `/clientes`, `/productos`, o
cualquiera de `/reportes/*`). **Esperado:** la cabecera de la tabla
(`thead.table-light`) se ve en tono crema, no en el gris claro de
Bootstrap por defecto.

- [ ] **Paso 5: Confirmar el comportamiento sin Google Fonts (fallback)**

Con las herramientas de desarrollador del navegador, bloquear
`fonts.googleapis.com` (o simplemente desconectar la red y recargar).
**Esperado:** los títulos (`h1`-`h6`, `navbar-brand`) caen a `Georgia,
serif` — se ven en una serif distinta a Lora pero el layout no se rompe,
no hay texto invisible ni saltos de diseño.

- [ ] **Paso 6: Ejecutar la suite de Pest para confirmar que nada se rompió**

```bash
php artisan test
```

Esperado: los mismos tests que pasaban antes de este plan siguen pasando
(166 tests) — este plan no modifica ningún controlador, ruta, modelo ni
migración, solo CSS y texto estático en vistas.

- [ ] **Paso 7: Registrar hallazgos**

Si surge algún hallazgo no obvio durante esta verificación (p. ej. algún
componente que resultó más difícil de recolorear de lo esperado, o un
caso de contraste no anticipado), agregarlo como una nueva sección
append-only en `docs/bitacora-2026-12-04.md`.
