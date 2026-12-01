# 02-TAX-Taxonomía — Categorías, Tipos de etiqueta y Etiquetas

> Tercer sub-proyecto de la migración a Laravel 12. El esqueleto (login,
> `ZonaAcceso`, `Autorizacion`, layout) y `01-USR-Usuarios` (CRUD de usuarios,
> matriz de permisos, auto-registro) ya están construidos y aprobados — ver
> `docs/superpowers/specs/2026-11-27-esqueleto-laravel-design.md` y
> `docs/superpowers/specs/2026-11-28-usr-usuarios-design.md`. Este documento
> cubre la primera mitad de lo que originalmente se planteó como un único
> módulo "Catálogo": la taxonomía global de la plataforma (categorías de
> producto, tipos de etiqueta y etiquetas). La segunda mitad — Fincas y
> Productos, con dueño por Vendedor y subida de imágenes a R2 — se diseña
> aparte en un módulo `03-FIN-PRO` porque depende de una decisión de modelo
> de negocio más grande (ver §2).

## 1. Contexto

Las tablas `categorias`, `tipos_etiqueta` y `etiquetas` ya existen en el
esquema (migraciones de `2026_11_27`), sin modelos Eloquent ni controladores.
Son datos de **catálogo global de la plataforma**: todas las tiendas
(usuarios con rol Vendedor) eligen entre las mismas categorías y etiquetas al
registrar sus productos — no son propiedad de ningún Vendedor individual.

## 2. Decisión de modelo de negocio que motivó separar este módulo

Durante el brainstorming surgió que CaféSIGEV no es un negocio único (como
asumía el esquema original de `empresa`, fila única) sino un **marketplace**:
cada usuario con rol Vendedor es una tienda independiente que vende sus
propios productos, con sus propias fincas de origen. Decisiones que afectan
al diseño de este módulo y del futuro `03-FIN-PRO`:

| Decisión | Elegido |
|---|---|
| Facturación | **Centralizada por ahora** — la plataforma (`empresa`, fila única) sigue siendo el único emisor fiscal; `resoluciones_facturacion.vendedor_id` ya reparte la numeración DIAN por tienda sin cambios de esquema. Facturar por tienda con NIT propio queda diferido a una fase futura. |
| Categorías y etiquetas | **Globales**, administradas por el Administrador — no llevan dueño. Es lo que cubre este módulo. |
| Fincas | Pertenecen a un Vendedor (`usuario_id` pasa de opcional a obligatorio) — cubierto en `03-FIN-PRO`, no aquí. |
| Productos | Pertenecen a un Vendedor (nueva columna `vendedor_id`) — cubierto en `03-FIN-PRO`, no aquí. |

Este módulo (`02-TAX`) **no toca** `fincas` ni `productos` — solo la
taxonomía global, que no se ve afectada por la decisión de ownership.

## 3. Categorías (permiso `CAT_ADMINISTRAR`)

**Rutas** (zona `administrador`):

| Ruta | Método | Acción |
|---|---|---|
| `/categorias` | GET | Listar |
| `/categorias/crear` | GET | Formulario de alta |
| `/categorias` | POST | Guardar (crear) |
| `/categorias/{categoria}/editar` | GET | Formulario de edición |
| `/categorias/{categoria}` | PUT | Actualizar |
| `/categorias/{categoria}/estado` | POST | Activar/desactivar |

**Campos:** `nombre` (único, máx 60), `descripcion` (opcional, máx 255),
`estado`.

**Regla dura:** nunca se borra una categoría (la tabla `productos`, cuando
exista en `03-FIN-PRO`, referenciará `categoria_id` con `ON DELETE
RESTRICT`); la acción de "estado" alterna `activo`/`inactivo`.

## 4. Tipos de etiqueta y Etiquetas (permiso `ETQ_ADMINISTRAR`)

Un tipo de etiqueta agrupa etiquetas relacionadas (p. ej. tipo "Tueste" con
etiquetas "Claro"/"Medio"/"Oscuro", tipo "Notas de sabor" con selección
múltiple). `seleccion_multiple` y `orden` ya existen en `tipos_etiqueta` y se
exponen en su formulario; `orden` controla en qué secuencia se mostrarán los
grupos de etiquetas en el futuro formulario de Productos (`03-FIN-PRO`).

**Rutas, Tipos de etiqueta** (zona `administrador`):

| Ruta | Método | Acción |
|---|---|---|
| `/etiquetas/tipos` | GET | Listar |
| `/etiquetas/tipos/crear` | GET | Formulario de alta |
| `/etiquetas/tipos` | POST | Guardar (crear) |
| `/etiquetas/tipos/{tipoEtiqueta}/editar` | GET | Formulario de edición |
| `/etiquetas/tipos/{tipoEtiqueta}` | PUT | Actualizar |
| `/etiquetas/tipos/{tipoEtiqueta}/estado` | POST | Activar/desactivar |

**Campos:** `nombre` (único, máx 60), `descripcion` (opcional),
`seleccion_multiple` (checkbox), `orden` (entero), `estado`.

**Rutas, Etiquetas** (zona `administrador`, anidadas bajo su tipo):

| Ruta | Método | Acción |
|---|---|---|
| `/etiquetas?tipo={id}` | GET | Listar etiquetas del tipo seleccionado (selector de tipo igual al patrón ya usado en `/roles/permisos?rol={id}`) |
| `/etiquetas/crear?tipo={id}` | GET | Formulario de alta |
| `/etiquetas` | POST | Guardar (crear; `tipo_etiqueta_id` viene del formulario, validado contra `tipos_etiqueta` real) |
| `/etiquetas/{etiqueta}/editar` | GET | Formulario de edición |
| `/etiquetas/{etiqueta}` | PUT | Actualizar |
| `/etiquetas/{etiqueta}/estado` | POST | Activar/desactivar |

**Campos:** `nombre` (único dentro de su tipo — ya forzado por la DB con
`uq_etiquetas_tipo_nombre`), `descripcion` (opcional), `estado`.

**Regla dura:** nunca se borran (la tabla `producto_etiquetas`, cuando exista
`03-FIN-PRO`, referencia `etiqueta_id` con `ON DELETE RESTRICT`); solo
`estado`.

## 5. Protección (mismo patrón ya establecido)

Dos capas en cada acción de los tres controladores:
- Middleware `zona:administrador` — filtro grueso por rol.
- `Autorizacion::tienePermiso('CAT_ADMINISTRAR')` o `'ETQ_ADMINISTRAR')` según
  corresponda, resuelto **antes** de leer el modelo de la ruta.

## 6. Testing (Pest)

Un archivo de test por controlador, calcado del patrón de
`UsuarioControllerTest`:

- `CategoriaControllerTest`: Administrador lista/crea/edita/desactiva; nombre
  duplicado falla validación; Vendedor/Cliente reciben 403 (incluyendo con un
  `id` válido de una categoría existente).
- `TipoEtiquetaControllerTest`: mismo patrón, incluyendo que
  `seleccion_multiple` y `orden` se guardan correctamente.
- `EtiquetaControllerTest`: mismo patrón; crear una etiqueta con nombre
  duplicado *dentro del mismo tipo* falla validación, pero el mismo nombre en
  un tipo distinto es válido (prueba directa de la constraint compuesta).

## 7. Fuera de alcance

- `fincas` y `productos` — modelos, controladores, migraciones de ownership
  (`vendedor_id`, `fincas.usuario_id` obligatorio) y subida de imágenes a R2:
  todo esto es `03-FIN-PRO`, que depende de la decisión de modelo de negocio
  (§2) y aún no está diseñado en detalle.
- Facturación por tienda con NIT propio — diferida (§2), no hay trabajo de
  esquema pendiente para este módulo.
- Taxonomía por tienda (que cada Vendedor defina sus propias categorías) —
  decidido explícitamente en contra (§2): la taxonomía es global.
