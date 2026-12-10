# Acceso público a home y catálogo — diseño

Fecha de aprobación: 2026-12-10

## Contexto

Hoy toda la aplicación exige sesión: la ruta `/` (home, con el "Quiénes
somos" y los tres pilares de marca) y `catalogo.*` viven bajo
`middleware(['auth', 'zona:cliente'])`. Un visitante sin cuenta no puede ver
ni la home ni un solo producto antes de registrarse.

El objetivo es que un comprador pueda conocer la marca y navegar el
catálogo (listado y ficha de producto) sin loguearse, y que el login solo
se le pida cuando intente una acción que requiere cuenta: opinar, escribir
mensajes, solicitar insignia, ver "mis compras" o editar su perfil.

## 1. Rutas públicas

- `/` (home) deja de tener `middleware('auth')`. Pasa a ser una ruta
  totalmente pública.
- `catalogo.index` (`GET /catalogo`) y `catalogo.show`
  (`GET /catalogo/{producto}`) se sacan del grupo
  `middleware(['auth', 'zona:cliente'])` y pasan a declararse sin
  middleware de sesión.
- Todo lo demás que hoy vive bajo `zona:cliente` (opinar, mis-compras,
  insignia, mensajes, mi-perfil, moderación de opiniones) **no cambia**:
  sigue exigiendo `auth` + `zona:cliente`.
- `CatalogoController::show()` no necesita cambios de código: ya calcula
  `miOpinion` con `Auth::id()`, que es `null` para un guest — la consulta
  `where('usuario_id', null)` simplemente no encuentra fila y el guest ve el
  estado "Opinar" (que al hacer clic lo manda a login, ver sección 3).

## 2. Navbar — estado invitado

`resources/views/partials/menu.blade.php` asume hoy sesión activa sin
chequeo (`auth()->user()->nombre`, `auth()->user()->rol->nombre` en el
bloque final). Con home/catálogo públicos, esto rompe para un guest.

Cambio: envolver el bloque final de "usuario + salir" en `@auth` / `@guest`:

- **`@guest`**: barra simple — marca "Cafe Tales" (ya presente a la
  izquierda), link a "Catálogo", y a la derecha dos botones: "Iniciar
  sesión" (→ `route('login')`) y "Registrarse" (→ `route('registro')`).
  Los dropdowns de Comercial/Inventario/Comunidad/Configuración/
  Administración no se muestran: ya dependen de
  `Autorizacion::tienePermiso()`, que usa `session('permisos', [])` y es
  `false` para un guest, así que desaparecen solos sin tocar esa lógica.
- **`@auth`**: el bloque actual (`{{ auth()->user()->nombre }}`, link a "Mi
  perfil", botón "Salir"), sin cambios.

El resto del navbar no necesita más condicionales — ya es null-safe para
guests.

## 3. Redirect post-login

`LoginController::store()` hace hoy `return redirect('/');` de forma fija.
Se cambia a `return redirect()->intended('/');`.

Comportamiento resultante:

- Un guest que hace clic en "Opinar" en una ficha de producto es
  interceptado por el middleware `auth` en `opiniones.formulario`, que
  guarda esa URL en `session('url.intended')` antes de mandarlo a
  `/login`. Tras loguearse, `intended('/')` lo regresa exactamente ahí.
- Un usuario que entra a `/login` directamente (sin intento previo) cae en
  `/` como hoy — `'/'` sigue siendo el fallback.

No se toca `RegistroController` — al registrarse, el flujo actual ya decide
a dónde redirige; este diseño solo cubre el login.

## 4. Fuera de alcance

- No se cambia qué puede hacer un guest más allá de ver listado y ficha
  (sección acordada en brainstorming: "solo ver listado y ficha").
- No se agregan botones de "comprar" ni carrito para guests — la compra
  sigue siendo un flujo de `zona:personal` (vendedor la registra).
- No se toca la moderación de opiniones, mensajería, insignias ni perfil.

## 5. Testing

- `ZonaAccesoTest`: sin cambios — sigue cubriendo las zonas que continúan
  protegidas.
- `CatalogoControllerTest`: agregar casos de que un cliente HTTP sin
  autenticar recibe 200 en `catalogo.index` y `catalogo.show` (y no una
  redirección a login), y que `opiniones.formulario` sobre el mismo
  producto sigue redirigiendo a login para un guest.
- `LoginTest`: agregar caso donde, tras un intento de acceso a una ruta
  protegida (ej. `opiniones.formulario`) seguido de login exitoso, la
  respuesta redirige a la URL original en vez de `/`.
