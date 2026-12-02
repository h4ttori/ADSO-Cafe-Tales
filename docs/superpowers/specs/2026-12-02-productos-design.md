# 04-PRO-Productos — CRUD de productos con dueño por Vendedor

> Quinto sub-proyecto de la migración a Laravel 12. El esqueleto,
> `01-USR-Usuarios`, `02-TAX-Taxonomía` y `03-FIN-Fincas` ya están construidos
> y aprobados — ver `docs/superpowers/specs/2026-11-27-esqueleto-laravel-design.md`,
> `docs/superpowers/specs/2026-11-28-usr-usuarios-design.md`,
> `docs/superpowers/specs/2026-11-30-taxonomia-design.md` y
> `docs/superpowers/specs/2026-12-01-fincas-design.md`. Este documento cubre
> el segundo de los dos módulos que reemplazan lo que originalmente se
> planteó como un único módulo "Catálogo", según quedó anotado en el spec de
> Fincas §7 (fuera de alcance). Depende de que `Finca` ya exista — y existe.

## 1. Contexto

La tabla `productos` ya existe en el esquema (migración `2026_11_27_000011`),
sin modelo Eloquent ni controlador. Con el modelo de marketplace confirmado
en Fincas (cada usuario con rol Vendedor es una tienda independiente), un
producto es el café que una tienda específica pone en venta — no un dato de
catálogo compartido. `productos.categoria_id` y `productos.finca_id` ya
existen; esta migración agrega `vendedor_id`, siguiendo el mismo patrón que
`fincas.usuario_id`.

## 2. Modelo de permisos

A diferencia de Fincas (un solo permiso `FIN_ADMINISTRAR`), Productos ya
tenía permisos separados por acción desde el seeder original:

| Permiso (ya existe) | Alcance |
|---|---|
| `PRO_CREAR` | Registrar productos nuevos |
| `PRO_EDITAR` | Modificar productos existentes y sus etiquetas |
| `PRO_DESACTIVAR` | Retirar un producto del catálogo (alternar estado) |
| `PRO_VER_COSTOS` | Ver `precio_compra` y el margen |

Hoy **solo Administrador** tiene `PRO_CREAR`/`PRO_EDITAR`/`PRO_DESACTIVAR`
(por la regla del seeder "todos los permisos excepto los tres exclusivos de
Cliente"); Vendedor únicamente tiene `PRO_VER_COSTOS`. Esto es incompatible
con el modelo de dueño-por-Vendedor: un Vendedor debe poder gestionar sus
propios productos. `RolesPermisosSeeder` se actualiza para agregar
`PRO_CREAR`, `PRO_EDITAR` y `PRO_DESACTIVAR` a `$codigosVendedor`.

Siguiendo el mismo patrón de Fincas (`FIN_VER_TODAS`), se agrega:

| Permiso (nuevo) | Alcance | Asignado a |
|---|---|---|
| `PRO_VER_TODAS` | Ver/editar/desactivar **los productos de cualquier Vendedor** | Administrador únicamente (vía la regla existente del seeder) |

**Chequeo de propiedad:** se reutiliza `autorizarPropietario()` (ya existe en
la clase base `Controller`, introducido en Fincas) — `$producto->vendedor_id
=== Auth::id()` permite operar con solo el permiso de la acción; si no es el
dueño, se exige además `PRO_VER_TODAS`. Ningún código compara rol.

**Gate del listado (nuevo, reutilizable):** como no hay un permiso único
tipo `FIN_ADMINISTRAR` que cubra las tres acciones, `index()` necesita "al
menos uno de los tres". Se agrega un segundo helper a la clase base:

```php
// app/Http/Controllers/Controller.php
protected function requiereAlgunPermiso(array $codigos): void
{
    $tienePermiso = collect($codigos)->contains(fn (string $codigo) => Autorizacion::tienePermiso($codigo));
    abort_unless($tienePermiso, 403);
}
```

Las reglas de autorización por acción quedan:

| Acción | Permiso base | Chequeo de propiedad |
|---|---|---|
| `index` | `requiereAlgunPermiso(['PRO_CREAR', 'PRO_EDITAR', 'PRO_DESACTIVAR'])` | listado filtrado por `PRO_VER_TODAS` |
| `create` / `store` | `PRO_CREAR` | — (no opera sobre fila ajena) |
| `edit` / `update` | `PRO_EDITAR` | `autorizarPropietario($producto->vendedor_id, 'PRO_VER_TODAS')` |
| `toggleEstado` | `PRO_DESACTIVAR` | `autorizarPropietario($producto->vendedor_id, 'PRO_VER_TODAS')` |

En el listado, los botones "Editar"/"Desactivar" de cada fila solo se
muestran si el usuario tiene el permiso de esa acción específica (plantilla
Blade), además de la protección real en el controlador.

## 3. CRUD de productos (zona `personal`: Administrador + Vendedor)

**Rutas:**

| Ruta | Método | Acción |
|---|---|---|
| `/productos` | GET | Listar — Vendedor ve solo los propios; con `PRO_VER_TODAS` ve todos |
| `/productos/crear` | GET | Formulario de alta |
| `/productos` | POST | Guardar (crear) |
| `/productos/{producto}/editar` | GET | Formulario de edición |
| `/productos/{producto}` | PUT | Actualizar |
| `/productos/{producto}/estado` | POST | Activar/desactivar |

Esto reemplaza la ruta provisional `Route::get('/productos', fn () => 'Zona
personal: OK')` que existe hoy en `routes/web.php` como marcador de posición.

**Campos del formulario:**

| Campo | Regla |
|---|---|
| `codigo` | Requerido, máx 30, único. Se **sugiere** automáticamente como `{PREFIJO}-{secuencial}` a partir de la categoría elegida (ver §4), pero es editable — el usuario puede escribir el suyo. |
| `nombre` | Requerido, máx 120 |
| `descripcion` | Opcional, máx 500 |
| `categoria_id` | Requerido, debe referenciar una `Categoria` activa |
| `finca_id` | Opcional. Opciones del selector: las fincas propias activas del usuario autenticado, o **todas** las fincas activas si tiene `FIN_VER_TODAS` (se reutiliza ese permiso existente de Fincas, no se crea uno nuevo). Si el usuario no tiene `FIN_VER_TODAS`, el `finca_id` enviado debe pertenecerle. |
| `precio_compra` | Requerido, numérico, ≥ 0 |
| `precio_venta` | Requerido, numérico, ≥ 0, y **≥ `precio_compra`** (validación cruzada en la app, antes del `CHECK` de la base de datos) |
| `porcentaje_iva` | Select de opciones fijas: `0.00`, `5.00`, `19.00` (coincide con el `CHECK` de la tabla) |
| `unidad_medida` | Select de opciones fijas: `UND`, `LB`, `KG`, `GR`, `BOLSA` (default `UND`) |
| `cantidad_disponible` | Requerido, entero, ≥ 0. Editable directamente desde este formulario (el módulo de Inventario, que aún no existe, no gestiona todavía este valor) |
| `cantidad_minima` | Requerido, entero, ≥ 0 |
| `imagen` | Opcional. Ver §5 |
| `etiquetas[]` | Ver §6 |

`vendedor_id` **no es un campo del formulario**: en `store()` se fuerza
siempre a `Auth::id()`, igual que en Fincas — ni un Vendedor ni un
Administrador crean un producto "a nombre de" otro Vendedor.

`precio_compra` (y cualquier cálculo de margen) se muestra en el listado y
en el formulario solo si `Autorizacion::tienePermiso('PRO_VER_COSTOS')`.

**Regla dura:** nunca se borra un producto; "estado" alterna
`activo`/`inactivo`.

## 4. Sugerencia de código

Al abrir el formulario de creación, el servidor calcula, para cada
categoría activa, un código sugerido: las primeras 3 letras del nombre de la
categoría, en mayúsculas y sin tildes/espacios (ej. "Café Molido" → `CAF`;
si el nombre tiene menos de 3 letras, se usa tal cual), más un secuencial de
3 dígitos basado en cuántos productos existentes ya usan ese prefijo (ej.
`CAF-004`). Este mapa `{categoria_id: "CAF-004", ...}` se incrusta en la
vista como JSON. Un script embebido actualiza el campo `codigo` cuando el
usuario cambia la categoría — pero **solo si el valor actual del campo
coincide con la última sugerencia que el propio script escribió**, para no
sobrescribir un código que el usuario ya editó a mano. No requiere ninguna
petición AJAX ni ruta nueva.

## 5. Imágenes (Cloudflare R2)

- Nuevo disco `r2` en `config/filesystems.php` (driver `s3`, compatible con
  R2), configurado vía variables de entorno nuevas: `R2_KEY`, `R2_SECRET`,
  `R2_BUCKET`, `R2_ENDPOINT`, `R2_URL`, `R2_USE_PATH_STYLE_ENDPOINT=true`.
  Documentadas en `.env.example` con valores de ejemplo — no se necesitan
  credenciales reales para implementar esto ni para los tests.
- Convención de ruta: `productos/{uuid}.{ext}`. La carpeta `fincas/` queda
  reservada para cuando ese módulo agregue soporte de imagen (fuera de
  alcance aquí, ver §8).
- La columna `imagen` guarda la ruta relativa (ej.
  `productos/3f2a...-c1.webp`), no una URL completa; las vistas la resuelven
  con `Storage::disk('r2')->url($producto->imagen)`.
- Validación: `image`, mimes `jpg,jpeg,png,webp`, máx 2048 KB.
- `store()`: si se sube un archivo, se guarda y se persiste la ruta.
  `update()`: si se sube un archivo nuevo, se borra el anterior del disco y
  se guarda el nuevo; si se marca el checkbox "quitar imagen", se borra el
  archivo y la columna queda `null`; si ninguna de las dos cosas ocurre, la
  imagen existente no se toca.
- Tests usan `Storage::fake('r2')` — ninguna llamada de red real.

## 6. Etiquetas por producto

Cada `TipoEtiqueta` tiene un flag `seleccion_multiple` que hasta ahora
ningún formulario usa. El formulario de producto es su primer consumidor
real:

- Las etiquetas activas se agrupan por `tipo_etiqueta_id` en el formulario.
- Un tipo con `seleccion_multiple = false` se renderiza como radio buttons
  (más una opción "ninguna"); un tipo con `seleccion_multiple = true` se
  renderiza como checkboxes.
- Validación en el backend: `etiquetas` es un array de ids que deben existir
  y estar activos; además, para cada tipo con `seleccion_multiple = false`,
  a lo sumo una etiqueta de ese tipo puede estar presente en el array
  enviado (regla cruzada, no expresable con las reglas nativas de Laravel —
  se valida con un closure en `Validator::after`).
- `producto_etiquetas` (tabla pivote ya existente) se sincroniza por
  completo (`sync`) en `store()` y en `update()`.

## 7. Migración de esquema

Nueva migración: agrega `vendedor_id INT NOT NULL` a `productos`, con FK a
`usuarios` y `ON DELETE RESTRICT` (mismo criterio que las demás FK de esta
tabla). La tabla está vacía hoy (no se sembró ningún producto en
`DatosArranqueSeeder`), así que se puede crear directamente como `NOT NULL`
sin backfill, igual que se hizo con `fincas.usuario_id`.

## 8. Modelo `Producto`

```php
class Producto extends Model
{
    protected $table = 'productos';
    public $timestamps = false;
    protected $fillable = [
        'codigo', 'nombre', 'descripcion', 'categoria_id', 'finca_id',
        'vendedor_id', 'precio_compra', 'precio_venta', 'porcentaje_iva',
        'unidad_medida', 'cantidad_disponible', 'cantidad_minima', 'imagen',
        'estado',
    ];

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class);
    }

    public function finca(): BelongsTo
    {
        return $this->belongsTo(Finca::class);
    }

    public function vendedor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'vendedor_id');
    }

    public function etiquetas(): BelongsToMany
    {
        return $this->belongsToMany(Etiqueta::class, 'producto_etiquetas');
    }
}
```

## 9. Testing (Pest)

- Un Vendedor crea un producto (con imagen y etiquetas respetando
  única/múltiple), lo ve en su listado, lo edita, lo desactiva.
- Un segundo Vendedor **no puede** ver/editar/actualizar/desactivar el
  producto del primero (403), y su listado no lo muestra.
- Un Administrador (`PRO_VER_TODAS`) ve todos los productos en el listado y
  puede editar/desactivar cualquiera; el selector de finca le muestra fincas
  de cualquier Vendedor.
- Un Cliente no puede acceder a ninguna ruta de `/productos` (zona
  `personal` lo excluye).
- Un Vendedor que envía un `finca_id` que pertenece a otro Vendedor falla
  validación.
- `categoria_id` inexistente o inactivo falla validación.
- Código duplicado falla al crear; al actualizar, la validación de unicidad
  excluye la fila actual.
- `precio_venta` menor que `precio_compra` falla validación.
- `porcentaje_iva`/`unidad_medida` fuera de las opciones permitidas fallan
  validación.
- Subir una imagen válida la guarda en el disco `r2` (fake) y persiste su
  ruta; un archivo con mime o tamaño inválido es rechazado.
- Reemplazar una imagen borra el archivo anterior y guarda el nuevo; marcar
  "quitar imagen" la limpia.
- Seleccionar dos etiquetas de un tipo sin `seleccion_multiple` falla
  validación; seleccionar varias de un tipo que sí lo permite funciona, y la
  tabla `producto_etiquetas` queda sincronizada correctamente tras crear y
  tras actualizar.
- "Estado" alterna `activo`/`inactivo` y nunca borra la fila.
- El menú muestra "Productos" para quien tenga al menos uno de
  `PRO_CREAR`/`PRO_EDITAR`/`PRO_DESACTIVAR`, oculto para Cliente.

## 10. Fuera de alcance

- Vista de catálogo pública para Cliente (precio de venta sin precio de
  compra, sin controles de edición) — se diseñará junto con
  Ventas/Tienda, que aún no existe.
- Soporte de imagen para `Finca` — la carpeta `fincas/` en R2 queda
  reservada sin usarse todavía.
- Integración con el módulo de Inventario (`lotes`, `INV_ENTRADA`,
  `INV_AJUSTAR`) — `cantidad_disponible` se edita directamente aquí, sin
  ninguna conexión todavía a un futuro sistema de movimientos de stock.
- Que el Administrador cree un producto "a nombre de" un Vendedor — igual
  que en Fincas, la creación es autoservicio puro (`vendedor_id =
  Auth::id()` siempre).
- Reasignar el producto a otro Vendedor tras creado — `vendedor_id` es
  efectivamente inmutable después de `store()`.
