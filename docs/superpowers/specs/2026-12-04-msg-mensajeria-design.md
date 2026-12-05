# MSG — Mensajería — Spec de Diseño

**Fecha de aprobación:** 2026-12-04
**RT funcional de referencia:** `../DevAI_nw/APP-CafeSIGEV-Laravel/11-MSG-Mensajeria/RT-Mensajeria.md`
**BR funcional de referencia:** `../DevAI_nw/APP-CafeSIGEV-Laravel/11-MSG-Mensajeria/BR-Mensajeria.md`

## Contexto

Último módulo diferenciador pendiente (no exigido por el requerimiento
original, ya aprobado por la instructora) y el de **menor prioridad** si
falta tiempo — el propio RT lo dice explícitamente: "ningún otro módulo
depende de este. Por eso es el candidato natural a recortar si falta
tiempo." Los permisos `MSG_ESCRIBIR` (solo Cliente) y `MSG_ATENDER`
(Admin y Vendedor) ya existen en `RolesPermisosSeeder` — este spec no
toca el seeder.

Comunicación asíncrona pura entre un cliente y "la tienda" (cualquier
Admin o Vendedor). Sin tiempo real: ni WebSockets ni polling — decisión
de alcance ya documentada en el RT, no de incapacidad.

## Hallazgo: la tabla `mensajes` ya existe

Igual que `opiniones` y `solicitudes_insignia`, la tabla `mensajes` ya
existe desde el esqueleto inicial
(`database/migrations/2026_11_27_000020_create_mensajes_table.php`), con
las columnas `remitente_id`, `destinatario_id` (nullable — `NULL` =
dirigido a la tienda), `hilo_usuario_id`, `contenido`, `fecha`, `leido`,
los índices `idx_mensajes_hilo_fecha` / `idx_mensajes_destinatario_leido`
y los CHECK `ck_mensajes_destinatario` / `ck_mensajes_contenido`. **No se
crea ninguna migración nueva** — solo el modelo Eloquent `Mensaje`.

**Por qué `hilo_usuario_id` y no `cliente_id`:** apunta a `usuarios.id`
(no a `clientes.id`, que es lo que usa `ventas.cliente_id`) y agrupa la
conversación completa "tienda ↔ este cliente" sin importar qué
comerciante participó en cada respuesta. En los mensajes del cliente,
`hilo_usuario_id = remitente_id` y `destinatario_id = null`; en las
respuestas de un comerciante, `hilo_usuario_id = destinatario_id`
(el cliente), y `remitente_id` es el comerciante que contesta.

## Arquitectura

Un único `MensajeController` nuevo, bajo `zona:cliente` (permite
Cliente/Vendedor/Administrador — el guard real va por permiso dentro de
cada método, igual que en OPI/INS):

- **`bandeja()`** (GET, `MSG_ATENDER`) — lista de clientes con su último
  mensaje y no leídos (bandeja compartida de la tienda, RN-MSG-004),
  usando la consulta de ventana del RT (`ROW_NUMBER()` particionado por
  `hilo_usuario_id`, ordenado por `fecha DESC, id DESC` para desempate).
- **`miConversacion()`** (GET, `MSG_ESCRIBIR`) — el hilo propio del
  cliente autenticado (`hilo_usuario_id = Auth::id()`, sin id en la URL).
  Marca como leídos los mensajes de ese hilo con
  `destinatario_id = Auth::id()`.
- **`conversacion(Usuario $usuario)`** (GET, `MSG_ATENDER`) — un
  comerciante abre el hilo de un cliente específico
  (`hilo_usuario_id = $usuario->id`). 404 si `$usuario` no tiene rol
  Cliente. Marca como leídos los mensajes de ese hilo con
  `destinatario_id IS NULL` (dirigidos a la tienda, no a un comerciante
  en particular). **Esta ruta es la prueba de seguridad obligatoria del
  RT (RN-MSG-003):** el guard es `requierePermiso('MSG_ATENDER')`, así
  que un Cliente sin ese permiso recibe 403 sin importar qué `{usuario}`
  pase en la URL — nunca puede ver el hilo de otro cliente.
- **`enviar(Request)`** (POST) — bifurca por permiso de quien envía:
  - Si tiene `MSG_ESCRIBIR` (Cliente): `remitente_id = Auth::id()`,
    `hilo_usuario_id = Auth::id()`, `destinatario_id = null`, siempre —
    ignora cualquier campo del formulario que intente cambiar esto
    (RN-MSG-002: un cliente no puede escribirle a otro cliente ni
    elegir destinatario).
  - Si tiene `MSG_ATENDER` (comerciante): `remitente_id = Auth::id()`,
    `hilo_usuario_id` viene de un campo oculto del formulario
    (`hilo_usuario_id`), validado contra un usuario existente con rol
    Cliente (422 si no lo es), `destinatario_id = hilo_usuario_id`
    (nunca otro comerciante, nunca otro cliente distinto del hilo).
  - Si no tiene ninguno de los dos permisos → 403.

Sin tablas nuevas. El modelo `Mensaje` mapea `mensajes` sin exponer nada
fuera del dominio (no hay columnas técnicas ocultas como en INS).

### Badge de no leídos en el menú

Un método estático `Mensaje::noLeidosPara(int $usuarioId): int` —
cuenta, para un usuario con `MSG_ESCRIBIR`, los mensajes de su propio
hilo con `destinatario_id = $usuarioId`; para uno con `MSG_ATENDER`,
los mensajes con `destinatario_id IS NULL` en cualquier hilo (toda la
bandeja compartida). El rol determina cuál de las dos cuentas corre —
mismo criterio que `marcarLeidos`. Se llama directamente desde
`menu.blade.php`, igual que `Autorizacion::tienePermiso()`, solo cuando
el usuario tiene el permiso correspondiente (para no consultar la BD de
más en cada request de alguien sin acceso a este módulo).

## Rutas

```php
Route::middleware(['auth', 'zona:cliente'])->group(function () {
    Route::get('mensajes', [MensajeController::class, 'bandeja'])->name('mensajes.bandeja');
    Route::get('mi-conversacion', [MensajeController::class, 'miConversacion'])->name('mensajes.mi-conversacion');
    Route::get('mensajes/{usuario}', [MensajeController::class, 'conversacion'])->name('mensajes.conversacion');
    Route::post('mensajes/enviar', [MensajeController::class, 'enviar'])->name('mensajes.enviar');
});
```

`{usuario}` usa route model binding estándar (`Usuario $usuario`). Se
declara después de `mi-conversacion` en el archivo de rutas para
mantener el orden explícito (no hay colisión real por los literales
distintos, pero es más legible así).

## Vistas

| Archivo | Contenido |
|---|---|
| `resources/views/mensajes/bandeja.blade.php` | Lista de clientes: nombre, último mensaje, fecha, badge de no leídos, link a `mensajes.conversacion` |
| `resources/views/mensajes/conversacion.blade.php` | Hilo cronológico (remitente, contenido, fecha) + formulario de respuesta. Reutilizada por `miConversacion()` y `conversacion()`: la vista recibe el hilo de mensajes y, solo cuando la abre un comerciante, un campo oculto `hilo_usuario_id` en el formulario de envío |

**Menú:** "Mensajes" (gateado por `MSG_ATENDER`) y "Mi conversación"
(gateado por `MSG_ESCRIBIR`), cada uno con el contador de no leídos
entre paréntesis si es mayor a cero (ej. "Mensajes (3)"), justo después
del bloque de INS en `menu.blade.php`.

## Validaciones

| Campo | Regla |
|---|---|
| `contenido` | `required`, `string`, `max:1000`, y rechazar si al hacer `trim()` queda vacío (replica en servidor el CHECK `ck_mensajes_contenido` de la BD) |
| `remitente_id` | **nunca del request** — siempre `Auth::id()` |
| `hilo_usuario_id`/`destinatario_id` (remitente con `MSG_ESCRIBIR`) | Se ignoran los campos del formulario: `hilo_usuario_id = Auth::id()`, `destinatario_id = null`, siempre |
| `hilo_usuario_id`/`destinatario_id` (remitente con `MSG_ATENDER`) | `hilo_usuario_id` viene del campo oculto; debe ser un usuario existente con rol Cliente → 422 si no lo es; `destinatario_id = hilo_usuario_id` |
| Acceso a `conversacion($usuario)` | `requierePermiso('MSG_ATENDER')` en el controlador — nunca solo ocultando el link; 404 si `$usuario` no es Cliente (defensa adicional, no el guard principal) |
| Acceso a `miConversacion()` | `requierePermiso('MSG_ESCRIBIR')` — no hay id manipulable en la URL, por diseño no por validación extra |

`contenido` se renderiza con `{{ }}` (Blade escapa por defecto), nunca
`{!! !!}`.

## Testing

`tests/Feature/MensajeControllerTest.php`:

- Cliente sin `MSG_ESCRIBIR` recibe 403 en `/mi-conversacion`.
- Comerciante sin `MSG_ATENDER` recibe 403 en `/mensajes` y en
  `/mensajes/{usuario}`.
- Cliente que envía un mensaje: queda `hilo_usuario_id=Auth::id()`,
  `destinatario_id=null`, `remitente_id=Auth::id()` aunque el POST
  intente mandar otros valores (test explícito del hallazgo de
  seguridad del RT/BR — RN-MSG-002).
- Comerciante que responde desde `/mensajes/{cliente}`: queda
  `remitente_id=Auth::id()` (el comerciante), `hilo_usuario_id` y
  `destinatario_id` iguales al cliente del hilo.
- Comerciante que intenta enviar con `hilo_usuario_id` apuntando a un
  usuario que no es Cliente (ej. otro comerciante) → 422, no se inserta
  nada.
- **Prueba de seguridad obligatoria (RN-MSG-003):** un Cliente
  autenticado que navega directo a `/mensajes/{otroClienteId}` por URL
  recibe 403 — nunca ve el hilo de otro cliente, sin importar el id en
  la ruta.
- `bandeja()` muestra solo el último mensaje de cada hilo (no todos) y
  el conteo de no leídos correcto por cliente, con dos clientes y
  mensajes intercalados para forzar el `ROW_NUMBER()`/desempate por
  `id DESC`.
- Abrir `/mi-conversacion` marca como leídos los mensajes con
  `destinatario_id=Auth::id()` de ese hilo, pero no los que el propio
  cliente envió.
- Abrir `/mensajes/{cliente}` marca como leídos los
  `destinatario_id IS NULL` de ese hilo (dirigidos a la tienda), sin
  tocar mensajes ya dirigidos a un comerciante específico.
- `contenido` vacío, solo espacios, o de más de 1000 caracteres → 422.
- El badge de no leídos en el menú muestra el conteo correcto y no
  aparece (sin paréntesis) cuando es cero.

## Decisiones de alcance explícitas

- **Sin paginación** en `bandeja()` ni en el hilo de `conversacion()`/
  `miConversacion()` — consistente con la deuda ya aceptada y
  documentada en OPI (`mias()`/`moderacion()` tampoco paginan). Aceptable
  al volumen actual del proyecto.
- **Sin tiempo real** (ni WebSockets ni polling) — decisión de alcance
  del RT original, no de incapacidad: Servlets/JSP puro no era terreno
  para eso, y Laravel aquí mantiene el mismo alcance por consistencia
  funcional con el sistema original, no por limitación técnica.
- Los mensajes **no se editan ni se eliminan** (RN-MSG-006) — no hay
  rutas de `update`/`destroy` en este controlador.
