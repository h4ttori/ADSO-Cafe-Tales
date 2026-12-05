# OPI — Opiniones — Spec de Diseño

**Fecha de aprobación:** 2026-12-04
**RT funcional de referencia:** `../DevAI_nw/APP-CafeSIGEV-Laravel/09-OPI-Opiniones/RT-Opiniones.md`

## Contexto

Primer módulo diferenciador (no exigido por el requerimiento original, pero
ya aprobado por la instructora — ver `Dependencias-Modulos.md`). Depende
fuerte de PRO y USR, leve de INS (bandera `insignia_barista`, ya existe en
`Usuario`). Los permisos `OPI_PUBLICAR` (Cliente) y `OPI_MODERAR` (Admin) ya
existen en `RolesPermisosSeeder` — este spec no toca el seeder.

## Hallazgo de alcance: no existe ficha pública de producto

En el Java original las opiniones se renderizan dentro de
`catalogo/ficha.jsp`, una vista pública del módulo PRO. Este rebuild Laravel
no tiene ninguna vista pública de producto: `ProductoController` solo sirve
`zona:personal` (Vendedor/Admin administrando el catálogo); las únicas rutas
`zona:cliente` existentes son `/mis-compras` y `/mi-perfil`. Decidido con el
usuario: **OPI incluye una ficha pública mínima de producto y un listado
público simple**, como parte de este mismo módulo — sin eso, las opiniones
no tendrían dónde mostrarse.

## Simplificación respecto al RT original

El RT tiene `/opiniones/nueva` y `/opiniones/editar` como dos endpoints
separados. Como el índice único `(producto_id, usuario_id)` ya garantiza que
un usuario no puede tener dos opiniones sobre el mismo producto, se
consolida en un solo formulario: `GET /catalogo/{producto}/opinar` resuelve
si el usuario ya opinó (pre-llena) o no (vacío), y el `POST` hace
`Opinion::updateOrCreate(['producto_id' => ..., 'usuario_id' => Auth::id()], [...])`
— un solo flujo en vez de dos, sin perder ninguna regla de negocio.

## Arquitectura

Dos controladores nuevos, ambos bajo `zona:cliente` (que, por diseño ya
existente en `ZonaAcceso`, permite Cliente/Vendedor/Administrador, igual
que `/mis-compras`):

- **`CatalogoController`** (`index`, `show`) — solo lectura, sin guard de
  permiso adicional más allá de la zona (mismo patrón que
  `VentaController::misCompras()`, que tampoco llama `requierePermiso`).
  Es el único lugar del sitio donde se renderizan las opiniones.
- **`OpinionController`** (`formulario`, `guardar`, `mias`, `desactivar`,
  `moderacion`) — `formulario`/`guardar` requieren `OPI_PUBLICAR`;
  `moderacion` requiere `OPI_MODERAR`; `desactivar` usa
  `autorizarPropietario($opinion->usuario_id, 'OPI_MODERAR')` (mismo patrón
  que `VentaController::anular`).

Sin tablas nuevas más allá de `opiniones`, ya descrita completa en el RT
(sin cambios de columnas).

## Migración `opiniones`

```sql
CREATE TABLE opiniones (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    producto_id   INT           NOT NULL,
    usuario_id    INT           NOT NULL,
    calificacion  SMALLINT      NOT NULL,
    comentario    VARCHAR(1000) NOT NULL,
    fecha         DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    estado        VARCHAR(20)   NOT NULL DEFAULT 'activo',
    UNIQUE KEY uq_opiniones_producto_usuario (producto_id, usuario_id),
    CONSTRAINT fk_opiniones_producto FOREIGN KEY (producto_id) REFERENCES productos (id) ON DELETE RESTRICT,
    CONSTRAINT fk_opiniones_usuario  FOREIGN KEY (usuario_id)  REFERENCES usuarios (id)  ON DELETE RESTRICT,
    CONSTRAINT ck_opiniones_calificacion CHECK (calificacion BETWEEN 1 AND 5),
    CONSTRAINT ck_opiniones_estado CHECK (estado IN ('activo', 'inactivo'))
) ENGINE=InnoDB;
```

El índice único es la misma red de seguridad real que ya usa el proyecto en
`uq_ventas_factura`/`uq_resoluciones_vendedor_prefijo` — con
`updateOrCreate` nunca se dispara en el camino feliz, pero cubre una
condición de carrera (dos envíos casi simultáneos del mismo usuario).

## Modelo `Opinion`

```php
class Opinion extends Model
{
    protected $table = 'opiniones';
    public $timestamps = false;
    protected $fillable = ['producto_id', 'usuario_id', 'calificacion', 'comentario', 'estado'];
    protected $casts = ['fecha' => 'datetime'];

    public function producto(): BelongsTo { return $this->belongsTo(Producto::class); }
    public function usuario(): BelongsTo { return $this->belongsTo(Usuario::class); }
}
```

## Rutas

```php
Route::middleware(['auth', 'zona:cliente'])->group(function () {
    Route::get('catalogo', [CatalogoController::class, 'index'])->name('catalogo.index');
    Route::get('catalogo/{producto}', [CatalogoController::class, 'show'])->name('catalogo.show');

    Route::get('catalogo/{producto}/opinar', [OpinionController::class, 'formulario'])->name('opiniones.formulario');
    Route::post('catalogo/{producto}/opinar', [OpinionController::class, 'guardar'])->name('opiniones.guardar');
    Route::get('mis-opiniones', [OpinionController::class, 'mias'])->name('opiniones.mias');
    Route::post('opiniones/{opinion}/desactivar', [OpinionController::class, 'desactivar'])->name('opiniones.desactivar');
    Route::get('opiniones/moderacion', [OpinionController::class, 'moderacion'])->name('opiniones.moderacion');
});
```

`{producto}` e `{opinion}` usan route model binding estándar de Laravel
(`Producto $producto`, `Opinion $opinion`).

## Vistas

| Archivo | Contenido |
|---|---|
| `resources/views/catalogo/index.blade.php` | Grid de productos `estado='activo'`: nombre, precio, promedio ⭐ o "Sin calificaciones aún", link a la ficha |
| `resources/views/catalogo/ficha.blade.php` | Detalle (nombre, descripción, precio, categoría, finca) + promedio + lista de opiniones `estado='activo'` (autor, "Barista verificado" si `insignia_barista`, calificación, comentario, fecha) + botón "Opinar"/"Editar mi opinión" según si `Auth::user()` ya tiene una fila en `opiniones` para ese producto |
| `resources/views/opiniones/formulario.blade.php` | Select 1-5 + textarea comentario, reusado para crear/editar vía el mismo `updateOrCreate` |
| `resources/views/opiniones/mias.blade.php` | Listado propio con link a editar y botón desactivar |
| `resources/views/opiniones/moderacion.blade.php` | Listado completo (activas e inactivas) para Admin, con botón desactivar/reactivar |

**Menú:** "Catálogo" (sin gate de permiso, visible para cualquier sesión
`zona:cliente`, igual que "Mi perfil"); "Mis opiniones" (gate
`OPI_PUBLICAR`); "Moderación de opiniones" (gate `OPI_MODERAR`).

## Validaciones

| Campo | Regla |
|---|---|
| `calificacion` | `required`, `integer`, `between:1,5` |
| `comentario` | `required`, `string`, `min:10`, `max:1000` |
| `producto` (binding) | debe existir y `estado='activo'` — si no, 404 |
| `usuario_id` | **nunca del request** — siempre `Auth::id()` (hallazgo de seguridad explícito del RT: aceptarlo del formulario permitiría opinar a nombre de otro) |

`comentario` se renderiza con `{{ }}` (Blade escapa por defecto), nunca
`{!! !!}`.

`promedioPorProducto` puede no tener filas (café sin opiniones): la ficha
muestra "Sin calificaciones aún", nunca `NULL`/0 roto.

## Testing

`tests/Feature/CatalogoControllerTest.php`:
- Lista solo productos `activo`.
- Ficha muestra promedio correcto; "Sin calificaciones aún" sin opiniones.
- Opiniones `inactivo` no aparecen en la ficha.

`tests/Feature/OpinionControllerTest.php`:
- Cliente sin opinión previa ve formulario vacío; con opinión previa, el
  formulario viene pre-llenado.
- El autor guardado es siempre `Auth::id()` aunque el POST intente mandar
  otro `usuario_id` (test explícito del hallazgo de seguridad del RT).
- Segundo intento de opinar sobre el mismo producto actualiza en vez de
  duplicar (`updateOrCreate`) — la tabla sigue con una sola fila para ese
  par `(producto_id, usuario_id)`.
- Calificación fuera de 1-5 → 422; comentario de menos de 10 caracteres →
  422.
- El autor puede desactivar su propia opinión; otro Cliente sin
  `OPI_MODERAR` no puede desactivar la ajena → 403; Admin con
  `OPI_MODERAR` sí puede.
- `/opiniones/moderacion` requiere `OPI_MODERAR` — un Cliente sin ese
  permiso recibe 403.
- Opinión de usuario con `insignia_barista=true` muestra "Barista
  verificado" en la ficha; sin la insignia, no.
- `GET /catalogo/{producto}/opinar` sobre un producto `inactivo` → 404.

---

## Corrección post-aprobación (2026-12-04)

> Este documento ya fue aprobado; esta sección se **agrega**, no reemplaza
> nada del cuerpo original.

Al ejecutar la Tarea 1 del plan se encontró que la tabla `opiniones`
descrita arriba (sección "Migración `opiniones`") **ya existía** desde el
esqueleto inicial del proyecto:
`database/migrations/2026_11_27_000018_create_opiniones_table.php` (commit
`7647de0`, "schema complete — 20 tables"). El esquema coincide columna por
columna, FK por FK, con el mismo índice único `(producto_id, usuario_id)`
descrito aquí — solo difiere el nombre del CHECK de calificación
(`ck_opiniones_califica` en la migración real vs. `ck_opiniones_calificacion`
en este documento), sin impacto funcional. No se crea ninguna migración
nueva; el plan de implementación se ajustó para reflejarlo.

## Corrección post-aprobación — revisión final (2026-12-04)

> Este documento ya fue aprobado; esta sección se **agrega**, no reemplaza
> nada del cuerpo original.

La revisión final de todo el módulo (tras las 6 tareas) encontró que la
spec prometía un botón "reactivar" en moderación (ver sección "Vistas")
que nunca se implementó — un Administrador que desactivaba una opinión no
tenía forma de deshacerlo. **Corregido**: se agregó
`OpinionController::reactivar()` (solo `OPI_MODERAR`, sin
`autorizarPropietario`, porque es exclusivamente una acción de moderador —
el camino del autor para "reactivar" sigue siendo editar su opinión, que
ya la reactiva vía `updateOrCreate`) y el botón correspondiente en
`moderacion.blade.php`.

Dos límites quedan deliberadamente diferidos, documentados aquí para que
una sesión futura no los confunda con un olvido:

1. **Sin paginación en `mias()` y `moderacion()`**: ambos usan `get()`,
   no `paginate()`, a diferencia de `VentaController::index()` y
   `misCompras()`, que sí paginan listados análogos. Aceptable hoy (una
   sola cafetería, volumen bajo de opiniones); si el volumen crece,
   agregar paginación a estos dos métodos en una spec/plan nuevo con
   fecha posterior — no reabrir este documento.
2. **Sin auditoría de quién desactivó/reactivó una opinión ni por qué**:
   `opiniones` no tiene columnas `desactivado_por`/`motivo`. Un
   Administrador revisando moderación no puede distinguir una opinión que
   el propio autor desactivó de una que un moderador retiró por contenido
   inapropiado. Si se necesita ese rastro, agregarlo también vía una
   spec/plan nuevo (columnas nullable + registrar `Auth::id()` en
   `desactivar()`/`reactivar()`), no reabriendo este documento.
