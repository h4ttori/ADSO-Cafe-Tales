# 06-INV-Inventario — Lotes, movimientos y entrada de mercancía

> Séptimo sub-proyecto de la migración a Laravel 12. El esqueleto,
> `01-USR-Usuarios`, `02-TAX-Taxonomía`, `03-FIN-Fincas`, `04-PRO-Productos` y
> `05-CLI-Clientes` ya están construidos y aprobados — ver los specs
> correspondientes en `docs/superpowers/specs/`. Referencia funcional
> original: `../DevAI_nw/APP-CafeSIGEV-Laravel/06-INV-Inventario/RT-Inventario.md`
> (Java/JSP, traducido aquí a las convenciones Laravel ya establecidas).

## 1. Contexto

Las tablas `lotes` y `movimientos_inventario` ya existen en el esquema
(migraciones `2026_11_27_000013` y `2026_11_27_000017`, parte del esqueleto),
sin modelo Eloquent ni controlador. El café es perecedero: la existencia real
no vive en `productos.cantidad_disponible` sino en sus lotes, cada uno con su
propia fecha de vencimiento; el total del producto es una suma derivada que
se mantiene sincronizada en cada operación (doble contabilidad deliberada,
como señala el RT).

Con el modelo de marketplace ya confirmado en Fincas/Productos (cada
Vendedor es una tienda independiente), este módulo reutiliza el mismo patrón
de propiedad: un lote pertenece, a través de su producto, a un Vendedor.

## 2. Modelo de permisos

Ya sembrados en `RolesPermisosSeeder` (sesión de Productos):

| Permiso (ya existe) | Alcance |
|---|---|
| `INV_CONSULTAR` | Consultar existencias, lotes y movimientos |
| `INV_ENTRADA` | Registrar entrada de mercancía y crear lotes |
| `INV_AJUSTAR` | Registrar ajustes, bajas por vencimiento y devoluciones |

Hoy solo Administrador tiene `INV_ENTRADA`/`INV_AJUSTAR` (por la regla del
seeder "todos los permisos excepto los tres exclusivos de Cliente"); Vendedor
solo tiene `INV_CONSULTAR`. `RolesPermisosSeeder` se actualiza para agregar
`INV_ENTRADA` a `$codigosVendedor` — un Vendedor gestiona la entrada de
mercancía de sus propios productos, igual que ya crea/edita el producto
mismo. `INV_AJUSTAR` se mantiene exclusivo de Administrador por defecto,
siguiendo el criterio del RT original (ajustes y bajas son correcciones de
inventario más sensibles que una entrada). Los roles son solo agrupadores de
permisos reasignables desde `/roles/permisos` — esta es la asignación por
defecto, no una regla de código.

**No se crea ningún permiso nuevo de "ver todas".** Se reutiliza
`PRO_VER_TODAS` (ya existe desde Productos) para el chequeo de propiedad,
exactamente con el mismo mecanismo que `ProductoController`:

| Acción | Permiso base | Chequeo de propiedad |
|---|---|---|
| `GET /inventario`, `GET /inventario/movimientos`, `GET /lotes`, `GET /lotes/por-vencer` | `INV_CONSULTAR` | listado filtrado por `PRO_VER_TODAS` |
| `GET`/`POST /lotes/entrada` | `INV_ENTRADA` | `autorizarPropietario($producto->vendedor_id, 'PRO_VER_TODAS')` |
| `POST /lotes/{lote}/estado` | `INV_ENTRADA` | igual — activar/desactivar es parte del ciclo de vida del lote, no una corrección de existencia |
| `POST /inventario/movimiento` | `INV_AJUSTAR` | `autorizarPropietario($lote->producto->vendedor_id, 'PRO_VER_TODAS')` |

## 3. Lotes (`LoteController`, zona `personal`)

**Rutas:**

| Ruta | Método | Acción |
|---|---|---|
| `/lotes` | GET | Listado de lotes de un producto (`?producto_id=`) — activos e inactivos, con vencimiento y existencia |
| `/lotes/entrada` | GET | Formulario de entrada de mercancía |
| `/lotes/entrada` | POST | Guardar entrada (crea o alimenta el lote) |
| `/lotes/{lote}/estado` | POST | Activar/desactivar |
| `/lotes/por-vencer` | GET | Lotes vencidos o próximos a vencer (`?dias=`, default 30) |

**Campos del formulario de entrada:**

| Campo | Regla |
|---|---|
| `producto_id` | Requerido, debe existir. Selector de productos propios activos, o todos si `PRO_VER_TODAS` (mismo patrón que el selector de finca en Productos) |
| `codigo` | Requerido, máx 30, único **dentro del producto** — `Rule::unique('lotes','codigo')->where('producto_id', $productoId)` |
| `fecha_vencimiento` | Requerida, fecha, `>= fecha_ingreso` (validación cruzada en la app, antes del `CHECK` de la base de datos) |
| `fecha_ingreso` | **No es un campo del formulario** — la pone el servidor (`today()`) al registrar la entrada, como indica el RT |
| `cantidad` | Requerida, entero, `> 0` — es la cantidad que **entra**, no `cantidad_disponible` directamente |

**`store()` — transaccional.** Si ya existe un lote con ese `código` para ese
producto, se le suma la cantidad (no se crea un segundo lote); si no existe,
se crea con esa cantidad como existencia inicial:

```php
DB::transaction(function () use ($productoId, $codigo, $fechaVencimiento, $cantidad) {
    $lote = Lote::firstOrCreate(
        ['producto_id' => $productoId, 'codigo' => $codigo],
        ['fecha_vencimiento' => $fechaVencimiento, 'fecha_ingreso' => today(), 'cantidad_disponible' => 0, 'estado' => 'activo']
    );

    $lote->increment('cantidad_disponible', $cantidad);
    Producto::where('id', $productoId)->increment('cantidad_disponible', $cantidad);

    MovimientoInventario::create([
        'producto_id' => $productoId,
        'lote_id' => $lote->id,
        'tipo' => 'entrada',
        'cantidad' => $cantidad,
        'usuario_id' => Auth::id(),
    ]);
});
```

`motivo` queda `null` en el movimiento — el `CHECK` de
`movimientos_inventario` ya lo permite para el tipo `entrada`.

**`toggleEstado()`:** alterna `activo`/`inactivo` del lote. No toca
`cantidad_disponible` de lote ni de producto, y no genera movimiento — es
"retirar el lote de la venta sin borrar su historial", como dice el RT.

**`index()`/`porVencer()`:** solo lectura, sin transacción. `porVencer($dias
= 30)` filtra lotes `activo` con `cantidad_disponible > 0` y
`fecha_vencimiento <= hoy + $dias` (incluye los ya vencidos), ordenados por
`fecha_vencimiento` ascendente — misma consulta de referencia del RT.

## 4. Movimientos e inventario (`InventarioController`, zona `personal`)

**Rutas:**

| Ruta | Método | Acción |
|---|---|---|
| `/inventario` | GET | Existencias por producto — resalta fila cuando `cantidad_disponible < cantidad_minima` |
| `/inventario/movimientos` | GET | Historial con filtros (`?producto_id=&tipo=&desde=&hasta=`) + el formulario de ajuste manual en la misma vista |
| `/inventario/movimiento` | POST | Registrar ajuste/baja manual sobre un lote |

**`index()`:** mismo patrón de filtrado que `ProductoController::index()` —
`Producto::where('vendedor_id', Auth::id())` salvo `PRO_VER_TODAS`. Cada fila
muestra `cantidad_disponible` y `cantidad_minima`; la vista le agrega una
clase CSS de alerta cuando la primera es menor que la segunda. Sin tabla ni
permiso nuevos — es una vista distinta sobre `productos`.

**`movimientos()`:** lista `MovimientoInventario::with(['producto', 'lote'])`,
filtrada a productos propios salvo `PRO_VER_TODAS`, más los filtros
opcionales de query string (`producto_id`, `tipo`, rango `desde`/`hasta`
sobre `fecha`). Sin paginación — mismo criterio YAGNI que el resto del
proyecto; se puede agregar si el historial lo amerita más adelante.

**`registrarMovimiento()` — formulario único para los tres tipos
manuales admitidos** (`ajuste_positivo`, `ajuste_negativo`,
`baja_vencimiento` — **nunca** `entrada`, `salida` ni `devolucion`; ver §7):

| Campo | Regla |
|---|---|
| `lote_id` | Requerido, `Rule::exists('lotes', 'id')->where('estado', 'activo')` |
| `tipo` | Requerido, `Rule::in(['ajuste_positivo', 'ajuste_negativo', 'baja_vencimiento'])` |
| `cantidad` | Requerido, entero, `> 0` |
| `motivo` | Requerido — el `CHECK` de la tabla ya lo exige para estos tres tipos |

**Validación cruzada** (`Validator::after`, mismo patrón ya usado en
Productos): si `tipo` es `ajuste_negativo` o `baja_vencimiento`, `cantidad`
no puede superar `$lote->cantidad_disponible` — ninguna operación puede
dejar el lote en negativo.

**Transaccional**, misma estructura que la entrada: `ajuste_positivo` suma,
`ajuste_negativo`/`baja_vencimiento` restan, tanto en `lotes.cantidad_disponible`
como en `productos.cantidad_disponible`, dentro de la misma transacción que
el `MovimientoInventario::create()`.

## 5. Integración con Productos — `cantidad_disponible` pasa a solo lectura

Este módulo modifica código ya existente y aprobado de `ProductoController`
y su vista, igual que sesiones anteriores extendieron la clase base
`Controller`:

- **`store()`:** se quita `cantidad_disponible` de las reglas de validación
  en `validarDatos()`. Al no venir en `$datos`, el `INSERT` usa el default de
  la columna (`0`) — un producto recién creado siempre empieza en `0` hasta
  que Inventario registre su primera entrada.
- **`update()`:** se quita `cantidad_disponible` de las reglas de
  validación. Al no estar en `$datos`, `$producto->update($datos)` nunca lo
  toca, sin importar qué venga en el request — mismo mecanismo de "campo
  ausente de las reglas de validación = intocable" ya usado en Clientes con
  `CLI_EDITAR_DOCUMENTO`.
- **`resources/views/productos/formulario.blade.php`:** el input numérico de
  `cantidad_disponible` se reemplaza por texto de solo lectura
  (`{{ $producto->cantidad_disponible ?? 0 }}`, con una nota "se gestiona
  desde Inventario"). `cantidad_minima` sigue siendo un campo editable
  normal — es un umbral de alerta, no una existencia real.
- **Pruebas existentes:** `tests/Feature/ProductoControllerTest.php` tiene un
  helper `datosProducto()` que hoy envía `cantidad_disponible` en el payload
  — se actualiza para quitarlo del payload de creación/edición, y se agregan
  dos pruebas nuevas: crear sin ese campo deja el producto en `0`, y
  enviarlo igual en una edición no lo modifica.

## 6. Modelos

```php
class Lote extends Model
{
    protected $table = 'lotes';
    public $timestamps = false;
    protected $fillable = [
        'producto_id', 'codigo', 'fecha_vencimiento', 'fecha_ingreso',
        'cantidad_disponible', 'estado',
    ];
    protected $casts = [
        'fecha_vencimiento' => 'date',
        'fecha_ingreso' => 'date',
    ];

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    public function estaVencido(): bool
    {
        return $this->fecha_vencimiento->isPast();
    }
}

class MovimientoInventario extends Model
{
    protected $table = 'movimientos_inventario';
    public $timestamps = false;
    protected $fillable = [
        'producto_id', 'lote_id', 'tipo', 'cantidad', 'fecha', 'motivo', 'usuario_id',
    ];

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    public function lote(): BelongsTo
    {
        return $this->belongsTo(Lote::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class);
    }
}
```

`Lote::estaVencido()` es el único método de comportamiento que el RT pide
(`estaVencido()`/`diasParaVencer()` en el POJO original); se implementa solo
el primero porque es el que usan las vistas de este módulo (resaltar
vencidos en `/lotes` y `/lotes/por-vencer`) — `diasParaVencer()` no tiene
consumidor todavía y se agrega cuando lo necesite (YAGNI).

## 7. Testing (Pest)

**`LoteControllerTest.php`:**
- Un Vendedor con `INV_ENTRADA` registra una entrada para un producto
  propio: crea el lote, `lote.cantidad_disponible` y
  `producto.cantidad_disponible` quedan en la cantidad ingresada, y queda un
  `MovimientoInventario` tipo `entrada`.
- Una segunda entrada con el mismo código de lote para el mismo producto
  **suma** a la cantidad existente en vez de crear un lote duplicado.
- El mismo código de lote en productos distintos no colisiona (único
  compuesto `producto_id` + `codigo`).
- Un Vendedor sin `PRO_VER_TODAS` no puede registrar entrada para un
  producto de otro Vendedor (403).
- Un Administrador (`PRO_VER_TODAS`) sí puede.
- `fecha_vencimiento` anterior a hoy falla validación.
- `cantidad <= 0` falla validación.
- Activar/desactivar un lote alterna `estado` sin tocar
  `cantidad_disponible` ni generar movimiento.
- `/lotes/por-vencer?dias=30` devuelve solo lotes activos con existencia que
  vencen dentro del rango (incluye ya vencidos), excluye agotados/inactivos.
- Un usuario sin `INV_ENTRADA`/`INV_CONSULTAR` recibe 403.

**`InventarioControllerTest.php`:**
- `index()` lista productos filtrados por Vendedor propio salvo
  `PRO_VER_TODAS`, y marca visualmente los que están bajo `cantidad_minima`.
- `movimientos()` filtra correctamente por `producto_id`, `tipo` y rango de
  fechas por separado.
- Un Administrador con `INV_AJUSTAR` registra un `ajuste_positivo`: suma a
  lote y producto, crea el movimiento con su `motivo`.
- Un `ajuste_negativo`/`baja_vencimiento` que dejaría el lote en negativo
  falla validación.
- `baja_vencimiento` válido resta correctamente de lote y producto.
- Enviar `tipo=entrada`, `tipo=salida` o `tipo=devolucion` al endpoint
  manual falla validación (fuera de las tres opciones permitidas).
- Un Vendedor sin `INV_AJUSTAR` recibe 403 al intentar registrar un ajuste.
- Un Vendedor al que sí se le asigna `INV_AJUSTAR` (vía Permisos) solo puede
  ajustar lotes de sus propios productos.

**`ProductoControllerTest.php` (modificado):**
- Crear un producto ya no acepta `cantidad_disponible` del request — queda
  en `0`.
- Editar un producto enviando `cantidad_disponible` en el payload no lo
  modifica (regresión sobre el valor que ya estableció Inventario).

## 8. Fuera de alcance

- Integración con Ventas (`salida` automática al vender, `devolucion`
  automática al anular una venta) — se construye junto con el módulo Ventas,
  que aún no existe. El `CHECK` de `movimientos_inventario.tipo` ya admite
  ambos valores desde el esqueleto; este módulo simplemente no los produce
  todavía.
- `devolucion` como ajuste manual sin una venta de origen real — no tiene
  sentido sin Ventas, descartado explícitamente.
- Reportes de mermas/vencimientos como pantalla dedicada — este módulo solo
  expone `/lotes/por-vencer` y el historial filtrado; un dashboard de
  reportes es el módulo RPT, aparte.
- Notificaciones proactivas (email, push) de stock bajo o vencimiento —
  solo resaltado visual en el listado, como pide el RT.
- Un trigger de base de datos que verifique que un lote dado de baja por
  vencimiento esté realmente vencido — lo valida la aplicación, no la base,
  como ya señala el RT.
- Reasignar `vendedor_id` de un producto, o mover un lote de un producto a
  otro.
- `Lote::diasParaVencer()` — sin consumidor todavía (ver §6).
