# 01-USR-Usuarios — CRUD, matriz de permisos y auto-registro

> Segundo sub-proyecto de la migración a Laravel 12. El esqueleto (login,
> `ZonaAcceso`, `Autorizacion`, layout) ya está construido y aprobado — ver
> `docs/superpowers/specs/2026-11-27-esqueleto-laravel-design.md`. Este
> documento cubre lo que falta del módulo `01-USR-Usuarios` según
> `DevAI_nw/APP-CafeSIGEV-Laravel/01-USR-Usuarios/RT-Usuarios.md` y
> `BR-Usuarios.md`: el único requerimiento formal del módulo (`USR-REQ-001`)
> es el login, que ya está satisfecho. Lo que sigue no tiene REQ escrito
> todavía, pero el RT exige el CRUD completo.

## 1. Contexto

Tres piezas pendientes del módulo de Usuarios, las tres protegidas por el
sistema de permisos ya construido (`Autorizacion::tienePermiso()`, sesión,
tablas `roles`/`permisos`/`rol_permisos` — **no** se introduce Spatie ni
ningún paquete de permisos; se evaluó explícitamente y se descartó porque el
esquema ya está congelado, migrado y probado):

1. CRUD de usuarios de personal (Administrador).
2. Matriz de permisos por rol (Administrador, permiso `ROL_ADMINISTRAR`).
3. Auto-registro público de Clientes.

## 2. Decisiones tomadas durante el diseño

| Decisión | Elegido |
|---|---|
| Sistema de permisos | El propio ya construido (sesión + tablas). No Spatie. |
| Redirección post-login/registro por rol | Todos al mismo `/` por ahora — el catálogo (03-PRO-Productos) no existe. Se separa cuando exista. |
| Tras auto-registro | Redirige a `/login` (sin auto-login). |
| Auto-bloqueo de Administrador (cambiarse su propio rol o desactivarse) | **No se restringe** — responsabilidad del Administrador. |
| `usuarios.id` | Sigue `INT AUTO_INCREMENT` — **no** se cambia a UUID v7. El esquema de 20 tablas está congelado y 8+ tablas lo referencian como FK `INT`. |
| Identificador público no-secuencial (UUID) | Diferido — ningún `id` de usuario se expone públicamente en este módulo (CRUD/matriz son solo-Administrador, el registro no expone IDs). Se agrega cuando un módulo futuro (ej. perfil público) lo necesite realmente. |

## 3. CRUD de usuarios (solo Administrador)

**Rutas** (reemplazan el placeholder `/usuarios` de la Task 14 del esqueleto):

| Ruta | Método | Acción |
|---|---|---|
| `/usuarios` | GET | Listar (con filtro simple por rol/estado) |
| `/usuarios/crear` | GET | Formulario de alta |
| `/usuarios` | POST | Guardar (crear) |
| `/usuarios/{usuario}/editar` | GET | Formulario de edición |
| `/usuarios/{usuario}` | PUT | Actualizar |
| `/usuarios/{usuario}/estado` | POST | Activar/desactivar |

**Protección (dos capas, igual que el patrón ya establecido):**
- Middleware `zona:administrador` (ya existe) — filtro grueso por rol.
- Dentro del controlador: `Autorizacion::tienePermiso('USR_ADMINISTRAR')` —
  permiso fino. La autorización se resuelve **antes** de leer el `{usuario}`
  de la ruta; un id ajeno en la URL no da acceso si el permiso no corresponde.

**Campos del formulario:** `nombre`, `email` (único — la colación
`utf8mb4_0900_ai_ci` ya lo hace insensible a mayúsculas), `password` (**solo
al crear**, mínimo 8 caracteres, se hashea con `Hash::make()`), `rol_id`
(select validado contra `roles` reales, `exists:roles,id`), `estado`.

**Reglas:**
- `password_hash` nunca se muestra en ninguna vista ni se expone en JSON.
- `insignia_barista` no es editable desde este formulario — la toca
  únicamente el futuro módulo `10-INS-Insignias`.
- Nunca se elimina un usuario (RN-USR-004): la acción de "estado" alterna
  `activo`/`inactivo`.
- Sin restricción de auto-edición: un Administrador puede cambiar su propio
  rol o desactivarse a sí mismo (decisión §2).

## 4. Matriz de permisos por rol (Administrador, permiso `ROL_ADMINISTRAR`)

**Rutas:**

| Ruta | Método | Acción |
|---|---|---|
| `/roles/permisos?rol={id}` | GET | Matriz de los 29 permisos agrupados por módulo, con casillas marcadas según el rol seleccionado |
| `/roles/permisos` | POST | Reemplaza (transaccional) las asignaciones de un rol |

**Protección:** `zona:administrador` + `Autorizacion::tienePermiso('ROL_ADMINISTRAR')`.

**Validación de entrada:** `rol_id` con `exists:roles,id`; cada `permiso_id`
enviado con `exists:permisos,id` — nunca se confía en que el valor venga
legítimo solo porque salió de un `<select>`/checkbox del formulario.

**Regla dura (RN-USR-007):** el guardado se rechaza (422, con mensaje claro)
si la combinación resultante deja al rol **Administrador** sin el permiso
`ROL_ADMINISTRAR` — evita quedar sin forma de volver a administrar permisos.

**Transacción:** `DB::transaction()` — borra las asignaciones previas del rol
e inserta las nuevas en la misma transacción (equivalente a
`reemplazarPermisosDeRol` del DAO Java).

## 5. Auto-registro público (Cliente)

**Rutas:** `GET /registro` + `POST /registro`, zona **pública**, middleware
`guest` (igual que `/login` — un usuario ya autenticado no debería ver el
formulario de registro).

**Campos:** `nombre`, `email` (único), `password` (mínimo 8), `password_confirmation`.

**Regla dura (BR-Usuarios, "la trampa clásica"):** el campo `rol` **no existe
en el formulario** y, aunque se enviara manipulado, el servidor **siempre**
asigna `rol_id` = id del rol `Cliente` (resuelto por nombre, no hardcodeado
como `3`, para no romper si el orden de siembra cambiara). Nunca se acepta
`rol_id` desde la petición en este endpoint.

**Tras crear la cuenta:** redirige a `/login` con un mensaje flash de éxito
(decisión §2 — sin auto-login).

## 6. Testing (Pest)

Siguiendo el patrón ya establecido (tests reales contra la BD de pruebas
`cafesigev_testing`, no mocks):

- CRUD: Administrador crea/edita/desactiva un usuario; Vendedor y Cliente
  reciben 403 en cualquier ruta de `/usuarios/*` (incluyendo con un `id`
  válido de otro usuario, para probar que el id no otorga acceso); crear con
  email duplicado falla con error de validación; `password_hash` nunca
  aparece en la respuesta de las vistas de listado/edición.
- Matriz de permisos: Administrador reemplaza los permisos de Vendedor
  correctamente (transacción); intentar quitar `ROL_ADMINISTRAR` al rol
  Administrador se rechaza; Vendedor/Cliente reciben 403 en `/roles/permisos`.
- Auto-registro: un invitado se registra y queda con rol Cliente aunque
  envíe `rol_id` manipulado en el POST; email duplicado falla; tras registrar
  redirige a `/login` sin sesión iniciada; un usuario ya autenticado no puede
  acceder a `/registro` (middleware `guest`).

## 7. Fuera de alcance

- Redirección post-login/registro diferenciada por rol (depende del catálogo,
  módulo `03-PRO-Productos`, que no existe).
- `/mi-perfil` (edición de perfil propio) — no está en el RT de este módulo.
- Reseteo de contraseña (olvidé mi contraseña) — no está en el RT.
- Columna UUID pública en `usuarios` — diferida hasta que un módulo futuro
  la necesite realmente (§2).
- Cualquier restricción de auto-bloqueo de Administrador — decidido no
  restringir (§2).
