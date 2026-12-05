# INS — Insignias — Spec de Diseño

**Fecha de aprobación:** 2026-12-04
**RT funcional de referencia:** `../DevAI_nw/APP-CafeSIGEV-Laravel/10-INS-Insignias/RT-Insignias.md`

## Contexto

Segundo módulo diferenciador (no exigido por el requerimiento original, ya
aprobado por la instructora). Depende fuerte de USR. Los permisos
`INS_SOLICITAR` (solo Cliente) e `INS_APROBAR` (solo Admin) ya existen en
`RolesPermisosSeeder` — este spec no toca el seeder.

**Este módulo cierra un ciclo que OPI ya empezó:** OPI lee
`usuarios.insignia_barista` (vía JOIN) para mostrar "Barista verificado" en
la ficha pública del catálogo, pero hoy esa bandera es un campo inerte —
nadie puede activarla porque INS no existe. Este módulo es el único que
escribe esa bandera; ningún otro módulo la toca (contrato ya establecido en
el RT: "OPI la lee del JOIN con usuarios — no consulta solicitudes_insignia
para renderizar opiniones").

## Hallazgo: la tabla `solicitudes_insignia` ya existe

Igual que pasó con `opiniones` en la sesión de OPI, la tabla
`solicitudes_insignia` ya existe desde el esqueleto inicial del proyecto
(`database/migrations/2026_11_27_000019_create_solicitudes_insignia_table.php`),
con la columna generada `usuario_pendiente` + el `UNIQUE
uq_solicitud_pendiente` que implementa "una sola solicitud pendiente por
usuario" a nivel de base de datos (MySQL no tiene índices únicos parciales;
la columna generada vale `usuario_id` mientras `estado='pendiente'` y
`NULL` en cuanto se resuelve). **No se crea ninguna migración nueva** en
este módulo — solo el modelo Eloquent.

## Arquitectura

Un único `InsigniaController` nuevo, bajo `zona:cliente` (permite
Cliente/Vendedor/Administrador — el guard real va por permiso dentro de
cada método, igual que en OPI):

- **`solicitar()`** (GET, `INS_SOLICITAR`) — si el usuario ya tiene
  `insignia_barista=true` o ya tiene una solicitud `pendiente`, redirige a
  `mi-solicitud` con un mensaje explicando por qué no puede solicitar de
  nuevo. Si no, muestra el formulario vacío.
- **`enviar()`** (POST, `INS_SOLICITAR`) — repite la misma validación de
  bloqueo (nunca confiar en que el GET ya filtró), inserta
  `estado='pendiente'` con `usuario_id` siempre de `Auth::id()`. Si pese a
  la validación previa el `INSERT` choca contra `uq_solicitud_pendiente`
  (condición de carrera: dos pestañas enviando casi al tiempo), se captura
  la `QueryException` y se redirige igual a `mi-solicitud` con el mismo
  mensaje de bloqueo — nunca un 500.
- **`miSolicitud()`** (GET, `INS_SOLICITAR`) — estado de la solicitud
  vigente (si hay una `pendiente`) y el historial completo
  (aprobadas/rechazadas) del usuario autenticado.
- **`revisar()`** (GET, `INS_APROBAR`) — bandeja de solicitudes
  `pendiente`, para el Admin.
- **`resolver()`** (POST, `INS_APROBAR`) — dentro de una `DB::transaction`:
  `UPDATE solicitudes_insignia SET estado=?, revisado_por=?,
  fecha_resolucion=NOW(), observacion=? WHERE id=? AND estado='pendiente'`
  (si afecta 0 filas, otro admin ya la resolvió → 422 con mensaje, no
  excepción silenciosa); si `accion='aprobar'`, además
  `usuarios.insignia_barista = true` para el solicitante, en la misma
  transacción.

Sin tablas nuevas. El modelo `SolicitudInsignia` mapea
`solicitudes_insignia` (sin exponer `usuario_pendiente`, que es un detalle
de la tabla, no del dominio).

## Rutas

```php
Route::middleware(['auth', 'zona:cliente'])->group(function () {
    Route::get('insignia/solicitar', [InsigniaController::class, 'solicitar'])->name('insignia.solicitar');
    Route::post('insignia/solicitar', [InsigniaController::class, 'enviar'])->name('insignia.enviar');
    Route::get('mi-solicitud', [InsigniaController::class, 'miSolicitud'])->name('insignia.mi-solicitud');
    Route::get('insignia/revisar', [InsigniaController::class, 'revisar'])->name('insignia.revisar');
    Route::post('insignia/{solicitud}/resolver', [InsigniaController::class, 'resolver'])->name('insignia.resolver');
});
```

`{solicitud}` usa route model binding estándar (`SolicitudInsignia $solicitud`).

## Vistas

| Archivo | Contenido |
|---|---|
| `resources/views/insignia/solicitar.blade.php` | Textarea `motivo` (20-1000 chars) |
| `resources/views/insignia/mi-solicitud.blade.php` | Estado actual (badge pendiente/aprobada/rechazada, con `observacion` si fue rechazada) + historial completo + link a "Solicitar" si no tiene ninguna pendiente/aprobada |
| `resources/views/insignia/revisar.blade.php` | Listado de pendientes: solicitante, motivo, fecha, formulario inline con textarea `observacion` + botones Aprobar/Rechazar |

**Menú:** "Solicitar insignia" y "Mi solicitud" gateados por
`INS_SOLICITAR`; "Revisar solicitudes" gateado por `INS_APROBAR` — mismo
patrón que los links de OPI en `menu.blade.php`.

## Validaciones

| Campo | Regla |
|---|---|
| `motivo` | `required`, `string`, `min:20`, `max:1000` |
| `usuario_id` | **nunca del request** — siempre `Auth::id()` |
| Bloqueo de duplicado | Si `insignia_barista=true` o ya existe `pendiente` para este usuario → redirige a `mi-solicitud` con mensaje, no inserta nada |
| Condición de carrera | Si el `INSERT` choca contra `uq_solicitud_pendiente` pese a la validación previa, capturar la excepción y redirigir igual a `mi-solicitud` con el mismo mensaje — nunca un 500 |
| `observacion` (en `resolver`) | `nullable`, `string`, `max:500` |
| `accion` (en `resolver`) | viene del botón presionado (`aprobar`/`rechazar`), no de un campo libre |
| Rol del revisor | `requierePermiso('INS_APROBAR')` en el controlador, nunca solo ocultando el botón en la vista |

`motivo` y `observacion` se renderizan con `{{ }}` (Blade escapa por
defecto), nunca `{!! !!}`.

## Testing

`tests/Feature/InsigniaControllerTest.php`:

- Cliente sin solicitud ve el formulario vacío en `/insignia/solicitar`.
- Cliente con solicitud `pendiente` que entra a `/insignia/solicitar` es
  redirigido a `mi-solicitud` con mensaje, sin ver el formulario.
- Cliente con `insignia_barista=true` que entra a `/insignia/solicitar`
  también es redirigido.
- `enviar()` crea la solicitud con `usuario_id=Auth::id()` aunque el POST
  intente mandar otro `usuario_id` (test explícito del hallazgo de
  seguridad del RT).
- Un segundo `enviar()` mientras hay una `pendiente` no crea una segunda
  fila (verificar el conteo en la tabla) y redirige con el mismo mensaje
  de bloqueo.
- `motivo` de menos de 20 caracteres → 422.
- Vendedor sin `INS_SOLICITAR` recibe 403 en `/insignia/solicitar`.
- `/insignia/revisar` requiere `INS_APROBAR` — un Cliente sin ese permiso
  recibe 403.
- `resolver()` con `accion=aprobar`: la solicitud queda `aprobada`,
  `revisado_por`/`fecha_resolucion` se llenan, y
  `usuarios.insignia_barista` pasa a `true` para el solicitante.
- `resolver()` con `accion=rechazar`: la solicitud queda `rechazada` con la
  `observacion`, y `insignia_barista` **no** cambia.
- Resolver una solicitud que ya no está `pendiente` (doble resolución) →
  422, sin cambiar nada.
- `mi-solicitud` muestra el historial completo (pendiente/aprobada/
  rechazada) del usuario autenticado, no el de otros.
