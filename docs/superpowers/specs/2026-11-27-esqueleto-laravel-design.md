# Esqueleto Laravel 12 — CaféSIGEV

> Primer sub-proyecto de la migración de Java/Jakarta EE a Laravel 12. Equivalente
> exacto, en alcance, a `DevAI_nw/APP-CafeSIGEV-Laravel/Fase3-Construccion/00-Esqueleto.md`:
> el andamiaje del que dependen todos los módulos, sin ningún CRUD de negocio.

## 1. Contexto

CaféSIGEV es un proyecto de grado (Tecnólogo ADSO, SENA) actualmente especificado
en Java 21 / Jakarta EE / Servlets + JDBC + JSP, documentado exhaustivamente en
`../DevAI_nw/APP-CafeSIGEV-Laravel/` (13 módulos de negocio, reglas técnicas,
esquema MySQL ya validado con 40 pruebas de integridad). La decisión de este
proyecto es reconstruir la aplicación en Laravel 12, módulo por módulo, empezando
por el esqueleto: instalación, conexión a BD, autenticación, autorización, layout
y login. Ningún módulo de negocio (usuarios, catálogo, ventas, facturación, etc.)
se construye en este sub-proyecto.

El repositorio `cafe-tales` tenía código Java de un commit anterior (`e99fdea`)
que fue borrado del disco sin confirmar el cambio; por decisión explícita del
usuario, ese código no se restaura ni se usa como referencia — el Laravel nuevo
reemplaza el proyecto Java en este mismo repositorio.

## 2. Decisiones ya tomadas (confirmadas con el usuario)

| Decisión | Elegido |
|---|---|
| Autenticación/autorización | Auth nativo de Laravel + tablas propias (`roles`, `permisos`, `rol_permisos`), **no** Spatie Permission ni Breeze/Fortify completo |
| Esquema de base de datos | Migraciones Laravel que recrean el DDL **exacto** de `MySQL/cafesigev-mysql.sql` — **las 20 tablas completas**, no solo las 4 de auth |
| Frontend | Bootstrap 5 (no CSS propio, no Tailwind) |
| Testing | Pest, replicando los 10 criterios de aceptación del esqueleto Java |
| Ubicación del nuevo proyecto | Este repositorio (`cafe-tales`), reemplazando el contenido Java |

## 3. Arquitectura

- **Stack:** Laravel 12, PHP 8.4, MySQL 8, Blade + Bootstrap 5 vía Vite, Pest.
- **Patrón:** MVC de Laravel — Eloquent (modelo), Controllers, Blade (vista). No
  hay capa DAO manual; Eloquent sustituye esa responsabilidad.
- **Autenticación:** guard de sesión nativo sobre un modelo `Usuario`
  (`Authenticatable`) respaldado por la tabla `usuarios` ya existente en el DDL.
- **Autorización:** por permiso, no por rol — se preserva la regla central del
  proyecto Java. Los códigos de permiso del rol autenticado se cargan una vez al
  iniciar sesión y se guardan en la sesión de Laravel.
- **Zonas de acceso:** middleware que distingue pública / cliente autenticado /
  personal / solo administrador, usando como única fuente de verdad la lista de
  rutas de `RT-Usuarios.md §Observaciones Técnicas`.

## 4. Base de datos

- Migraciones que recrean las **20 tablas** del esquema congelado: mismos
  nombres y tipos (`DECIMAL(9,6)` para lat/long, `DATETIME DEFAULT
  CURRENT_TIMESTAMP`, etc.), las mismas `CHECK` (vía `DB::statement` cuando el
  Schema Builder no las exprese nativamente), la columna generada
  `usuario_pendiente` de `solicitudes_insignia`, y todas las FK con su `ON
  DELETE` explícito (`RESTRICT` salvo las dos `CASCADE` documentadas).
- `$timestamps = false` en los modelos Eloquent cuyas tablas no tengan
  `created_at`/`updated_at` en el DDL original — se respeta el esquema exacto,
  no las convenciones por defecto de Eloquent.
- Collation `utf8mb4_0900_ai_ci`, todas las tablas `InnoDB`.
- `RolesPermisosSeeder`: 3 roles, los permisos del catálogo, y las asignaciones
  26/8/3 (Administrador/Vendedor/Cliente).
- `UsuarioAdminSeeder`: usuario administrador con `Hash::make()` real (sustituye
  el placeholder `$2a$10$REEMPLAZAR_POR_HASH_REAL` del script Java).
- `.env.example`: `DB_CONNECTION=mysql`, `DB_DATABASE=cafesigev`, usuario
  `cafesigev_app`, `APP_TIMEZONE=America/Bogota` (mismo cuidado de zona horaria
  documentado en `Reglas-Tecnicas.md`, relevante para facturación aunque ese
  módulo no se construya aquí).

## 5. Autenticación

- Modelo `Usuario extends Authenticatable`, tabla `usuarios`.
  `getAuthPassword()` sobreescrito para devolver `password_hash` (el DDL no usa
  el nombre de columna `password` que Laravel espera por defecto).
- `LoginController` propio (sin scaffolding de Breeze):
  - `create()`: muestra el formulario.
  - `store()`: `Auth::attempt()` contra email/password, verifica
    `estado = 'activo'` tras autenticar, y si falla cualquiera de las dos
    condiciones devuelve el mismo mensaje genérico — **"Usuario o contraseña
    incorrectos"** — sin distinguir cuál fue la causa.
  - Tras autenticar con éxito: `request()->session()->regenerate()` explícito
    (Laravel no lo hace automático fuera del trait de Breeze) y se guarda en
    sesión el set de códigos de permiso del rol.
- `LogoutController` o acción equivalente: invalida la sesión y regenera el
  token CSRF.

## 6. Autorización

- Helper/Gate `tienePermiso(string $codigo): bool` que lee el set de permisos
  de la sesión — nunca compara el nombre del rol. Mismo contrato que
  `Autorizacion.tienePermiso()` en Java.
- Middleware `ZonaAcceso` con las 4 zonas documentadas. Sin sesión en zona
  protegida → redirect a `/login`. Con sesión pero sin permiso de zona →
  `abort(403)`, nunca 404.
- El middleware filtra por zona (grueso); el permiso fino de cada acción (p.
  ej. `VTA_ANULAR`) se verifica en el controlador del módulo correspondiente
  **cuando ese módulo se construya** — no hay controladores de negocio en este
  sub-proyecto.

## 7. Layout y vistas

- `resources/views/layouts/app.blade.php`: cabecera, menú y pie como
  componentes/`@include` Blade. El menú oculta opciones según el mismo set de
  permisos de sesión que usa el middleware — una sola fuente evita que se
  desincronicen (ocultar sin bloquear es error de usabilidad; bloquear sin
  ocultar es error de seguridad).
- Bootstrap 5 vía Vite (`resources/css/app.css`, `resources/js/app.js`).
- `resources/views/auth/login.blade.php`.
- Vistas de error personalizadas `403`, `404`, `500`.
- Todo el contenido dinámico se renderiza con `{{ }}` (escape automático de
  Blade); no se usa `{!! !!}` sin justificación explícita.

## 8. Testing (Pest)

Un feature test por cada criterio de aceptación del esqueleto original,
adaptado a Laravel:

1. La aplicación arranca y `/login` muestra el formulario.
2. Falla con mensaje claro si falta `DB_DATABASE` en `.env` (equivalente al
   error de JNDI, sin un error genérico a mitad de la primera consulta).
3. Login correcto: quedan en sesión el usuario y los códigos de permiso de su
   rol.
4. Credenciales incorrectas → mensaje genérico, nada en sesión.
5. Usuario inactivo con credenciales correctas → mismo mensaje genérico.
6. Ruta protegida sin sesión → redirect a `/login`.
7. Ruta de zona administrador con sesión de vendedor → 403, no la página.
8. El `session_id` cambia tras autenticar.
9. Logout invalida la sesión; la ruta protegida vuelve a redirigir a `/login`.
10. El menú no muestra opciones para las que el usuario no tiene permiso
    (verificación de la vista, no solo del middleware).

## 9. Fuera de alcance

- Cualquier CRUD de negocio (usuarios, categorías, productos, clientes,
  ventas, inventario, reportes, fincas, opiniones, insignias, mensajería,
  etiquetas, facturación).
- El permiso fino por acción dentro de cada módulo.
- Cualquier decisión de despliegue (EC2, HTTPS, nginx) — se construye primero
  contra MySQL local, igual que el proyecto Java.

Orden de los sub-proyectos siguientes: `01-USR-Usuarios` (CRUD de usuarios y
matriz de permisos), luego `13-FAC-Facturacion` (deja de ser opcional — la
instructora pidió que el aplicativo facture), luego el resto de módulos según
`Dependencias-Modulos.md`.
