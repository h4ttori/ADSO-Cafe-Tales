# 13-FAC + 05-VTA — Facturación y Ventas

> Octavo sub-proyecto de la migración a Laravel 12. El esqueleto,
> `01-USR-Usuarios`, `02-TAX-Taxonomía`, `03-FIN-Fincas`, `04-PRO-Productos`,
> `05-CLI-Clientes` y `06-INV-Inventario` ya están construidos y aprobados —
> ver los specs correspondientes en `docs/superpowers/specs/`.
>
> FAC y VTA se construyen en un solo ciclo porque VTA depende directamente de
> FAC: sin una resolución activa y vigente no es posible confirmar ninguna
> venta. Referencia funcional original:
> `../DevAI_nw/APP-CafeSIGEV-Laravel/13-FAC-Facturacion/RT-Facturacion.md` y
> `../DevAI_nw/APP-CafeSIGEV-Laravel/05-VTA-Ventas/RT-Ventas.md`.

## 1. Contexto

Las tablas `empresa`, `resoluciones_facturacion`, `ventas` y `detalle_ventas`
ya existen en el esquema (migraciones `2026_11_27_000005` a `000016`, parte
del esqueleto), sin modelos Eloquent ni controladores. Los cinco permisos VTA
y los dos permisos FAC también están sembrados en `RolesPermisosSeeder`.

**FAC** es el prerequisito: gestiona los datos del emisor y las resoluciones
de facturación que VTA consume en cada venta. Se construye primero.

**VTA** es el módulo de mayor peso en la evaluación. La venta *es* la
factura: al confirmar el carrito, el sistema toma el siguiente consecutivo de
la resolución, calcula el IVA, descuenta el inventario y emite el comprobante
imprimible, todo en una transacción atómica.

## 2. Modelo de permisos

Permisos ya sembrados y asignados por defecto:

| Permiso | Módulo | Administrador | Vendedor | Cliente |
|---|---|:---:|:---:|:---:|
| `EMP_ADMINISTRAR` | FAC | ✓ | — | — |
| `RES_ADMINISTRAR` | FAC | ✓ | — | — |
| `VTA_REGISTRAR` | VTA | ✓ | ✓ | — |
| `VTA_CONSULTAR_PROPIAS` | VTA | ✓ | ✓ | — |
| `VTA_CONSULTAR_TODAS` | VTA | ✓ | — | — |
| `VTA_REIMPRIMIR` | VTA | ✓ | ✓ | — |
| `VTA_ANULAR` | VTA | ✓ | — | — |

`/mis-compras` no usa un permiso del sistema: lo protege el middleware `auth`
más la comprobación de que el usuario autenticado tiene rol Cliente. Ningún
Vendedor ni Administrador puede ver el historial de otro usuario por esa ruta.

**Resolución por vendedor:** cada usuario que factura necesita su propia
resolución activa, vigente y con números disponibles. El Administrador las
crea desde FAC y asigna el `vendedor_id` al momento de crearlas. Si el
vendedor activo no tiene resolución utilizable, el botón Facturar del modal
muestra un aviso y bloquea el envío del formulario.

## 3. Modelos

### `Empresa`

```php
class Empresa extends Model
{
    protected $table = 'empresa';
    public $timestamps = false;
    protected $fillable = [
        'nit', 'digito_verificacion', 'razon_social', 'nombre_comercial',
        'direccion', 'telefono', 'email', 'municipio', 'departamento',
        'regimen', 'responsable_iva', 'logo',
    ];

    public static function obtener(): ?self
    {
        return self::first();
    }
}
```

Una sola fila garantizada por `fila_unica = 1 UNIQUE` en la BD. `obtener()`
devuelve `null` cuando todavía no se han registrado los datos del emisor.

### `Resolucion`

```php
class Resolucion extends Model
{
    protected $table = 'resoluciones_facturacion';
    public $timestamps = false;
    protected $fillable = [
        'numero', 'vendedor_id', 'prefijo',
        'rango_desde', 'rango_hasta', 'consecutivo_actual',
        'fecha_desde', 'fecha_hasta', 'estado',
    ];
    protected $casts = [
        'fecha_desde' => 'date',
        'fecha_hasta' => 'date',
    ];

    public function vendedor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'vendedor_id');
    }

    public function getDisponiblesAttribute(): int
    {
        return $this->rango_hasta - $this->consecutivo_actual;
    }

    public function estaAgotada(): bool
    {
        return $this->consecutivo_actual >= $this->rango_hasta;
    }

    public function estaVigente(): bool
    {
        return today()->between($this->fecha_desde, $this->fecha_hasta);
    }

    public function estaUtilizable(): bool
    {
        return $this->estado === 'activa' && $this->estaVigente() && !$this->estaAgotada();
    }
}
```

### `Venta`

```php
class Venta extends Model
{
    protected $table = 'ventas';
    public $timestamps = false;
    protected $fillable = [
        'cliente_id', 'usuario_id', 'resolucion_id',
        'prefijo', 'consecutivo', 'fecha',
        'subtotal', 'total_iva', 'total',
        'medio_pago', 'estado', 'motivo_anulacion',
    ];
    protected $casts = [
        'fecha'    => 'datetime',
        'subtotal' => 'decimal:2',
        'total_iva'=> 'decimal:2',
        'total'    => 'decimal:2',
    ];

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function vendedor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function resolucion(): BelongsTo
    {
        return $this->belongsTo(Resolucion::class);
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleVenta::class);
    }

    public function getNumeroFacturaAttribute(): string
    {
        return $this->prefijo . '-' . str_pad($this->consecutivo, 5, '0', STR_PAD_LEFT);
    }
}
```

### `DetalleVenta`

```php
class DetalleVenta extends Model
{
    protected $table = 'detalle_ventas';
    public $timestamps = false;
    protected $fillable = [
        'venta_id', 'producto_id', 'lote_id', 'cantidad',
        'precio_unitario', 'porcentaje_iva',
        'base_gravable', 'valor_iva', 'subtotal',
    ];

    public function venta(): BelongsTo   { return $this->belongsTo(Venta::class); }
    public function producto(): BelongsTo { return $this->belongsTo(Producto::class); }
    public function lote(): BelongsTo     { return $this->belongsTo(Lote::class); }
}
```

## 4. Rutas

Todas bajo el middleware `personal` (zona autenticada).

```php
// FAC — FacturacionController
Route::middleware('permiso:EMP_ADMINISTRAR')->group(function () {
    Route::get('/facturacion/empresa',  [FacturacionController::class, 'empresa']);
    Route::post('/facturacion/empresa', [FacturacionController::class, 'guardarEmpresa']);
});

Route::middleware('permiso:RES_ADMINISTRAR')->group(function () {
    Route::get('/facturacion/resoluciones',         [FacturacionController::class, 'resoluciones']);
    Route::get('/facturacion/resoluciones/crear',   [FacturacionController::class, 'crearResolucion']);
    Route::post('/facturacion/resoluciones',        [FacturacionController::class, 'guardarResolucion']);
    Route::post('/facturacion/resoluciones/{resolucion}/estado',
                                                    [FacturacionController::class, 'toggleEstado']);
});

// VTA — VentaController
Route::middleware('permiso:VTA_REGISTRAR')->group(function () {
    Route::get('/ventas/nueva',               [VentaController::class, 'nueva']);
    Route::post('/ventas/carrito/agregar',    [VentaController::class, 'agregarAlCarrito']);
    Route::post('/ventas/carrito/quitar',     [VentaController::class, 'quitarDelCarrito']);
    Route::get('/ventas/lotes/{producto}',    [VentaController::class, 'lotesDelProducto']);
    Route::post('/ventas/facturar',           [VentaController::class, 'facturar']);
});

Route::middleware('permiso:VTA_CONSULTAR_PROPIAS')->group(function () {
    Route::get('/ventas', [VentaController::class, 'listar']);
});

Route::middleware('permiso:VTA_REIMPRIMIR')->group(function () {
    Route::get('/ventas/{venta}/factura', [VentaController::class, 'factura']);
});

Route::middleware('permiso:VTA_ANULAR')->group(function () {
    Route::post('/ventas/{venta}/anular', [VentaController::class, 'anular']);
});

// /mis-compras — solo rol Cliente autenticado
Route::get('/mis-compras', [VentaController::class, 'misCompras']);
```

## 5. Sesión del carrito

```php
// Estructura de session('carrito') — array de renglones
[
    [
        'producto_id'       => 3,
        'lote_id'           => 7,
        'cantidad'          => 2,
        // snapshot visual; no se confía al facturar — se revalida contra BD
        'nombre_cafe'       => 'Excelso Supremo',
        'codigo_lote'       => 'A-23',
        'fecha_vencimiento' => '2027-03-15',
        'precio_unitario'   => 48000.00,
    ],
]
```

**`agregarAlCarrito()`** valida en BD que el lote exista, esté activo, no esté
vencido y que `cantidad ≤ lotes.cantidad_disponible`. Guarda el snapshot en
sesión y redirige al catálogo.

**`quitarDelCarrito()`** elimina el renglón por `lote_id` y redirige.

**`lotesDelProducto()`** devuelve JSON con los lotes activos, no vencidos y con
existencia del producto pedido. Alimenta el mini-modal de selección de lote en
Alpine.js cuando un producto tiene más de un lote disponible.

## 6. Transacción de facturación

```php
// VentaController@facturar
DB::transaction(function () use ($request) {
    // 1. SELECT … FOR UPDATE sobre la resolución activa del vendedor autenticado
    //    → lanza excepción si no hay resolución utilizable
    $resolucion = Resolucion::lockForUpdate()
        ->where('vendedor_id', Auth::id())
        ->where('estado', 'activa')
        ->whereDate('fecha_desde', '<=', today())
        ->whereDate('fecha_hasta', '>=', today())
        ->whereRaw('consecutivo_actual < rango_hasta')
        ->firstOrFail();

    // 2. Revalidar CADA renglón contra BD con SELECT … FOR UPDATE
    //    (lote activo, no vencido, stock suficiente)
    foreach (session('carrito') as $item) {
        $lote = Lote::lockForUpdate()->findOrFail($item['lote_id']);
        // validar activo, no vencido, cantidad disponible
    }

    // 3. Recalcular precios, base gravable e IVA desde BD
    //    base = round(subtotal / (1 + tasa/100), 2)   HALF_UP
    //    iva  = subtotal − base                        (por diferencia)

    // 4. INSERT ventas → $ventaId = DB::table('ventas')->insertGetId([...])

    // 5. INSERT detalle_ventas por renglón

    // 6. UPDATE resoluciones_facturacion
    //    SET consecutivo_actual = consecutivo_actual + 1 WHERE id = ?

    // 7. UPDATE lotes SET cantidad_disponible = cantidad_disponible − ? (por renglón)

    // 8. UPDATE productos SET cantidad_disponible = cantidad_disponible − ? (derivado)

    // 9. INSERT movimientos_inventario tipo 'salida', motivo "Factura FE-00001"
});

// Éxito: session()->forget('carrito') + redirect a /ventas/{id}/factura
// Fallo: redirect back con $errors (mensaje en el modal)
```

**El orden importa.** El `SELECT … FOR UPDATE` sobre la resolución (paso 1)
es el punto de serialización de las cajas concurrentes. Tomarlo al final
permitiría que dos transacciones paralelas avancen hasta el INSERT y una
muera con violación de unicidad tras haber descontado existencias.

**El IVA sale por diferencia**, no por multiplicación. `base + iva = subtotal`
exacto al peso en cada renglón, sin error de redondeo.

### Anulación

```php
DB::transaction(function () use ($venta, $motivo) {
    // 1. UPDATE ventas SET estado = 'anulada', motivo_anulacion = ? WHERE id = ?
    // 2. Por cada detalle:
    //    UPDATE lotes SET cantidad_disponible + cantidad
    //    UPDATE productos SET cantidad_disponible + cantidad
    //    INSERT movimientos_inventario tipo 'devolucion', motivo "Anulación factura FE-00001"
});
```

El número de la factura anulada queda quemado y no se reutiliza.

## 7. Vistas

### `ventas/nueva.blade.php` — catálogo + carrito modal

```html
<div x-data="{ modalCarrito: false, modalLote: false, productoSeleccionado: null }">

  {{-- Barra superior: buscador + select categoría + botón carrito --}}
  {{-- Botón carrito: ícono SVG + contador de ítems; hover → tooltip con
       subtotal/IVA/total; @click="modalCarrito = true" --}}

  {{-- Grid 3 columnas de tarjetas de producto --}}
  {{-- Cada tarjeta: imagen (productos.imagen), nombre, finca, precio/kg,
       lote/vencimiento/existencia --}}
  {{-- 1 lote → botón "Agregar" → POST /ventas/carrito/agregar --}}
  {{-- Varios lotes → botón "Elegir lote…" → fetch /ventas/lotes/{id}
       + modalLote = true --}}
  {{-- Ya en carrito → controles − cantidad + --}}

  {{-- Modal carrito (x-show="modalCarrito", @click.outside="modalCarrito=false") --}}
  {{-- Tabla renglones: nombre/lote/vencimiento, cantidad, base, IVA, subtotal, ✕ --}}
  {{-- Selects: cliente (default "Consumidor final"), medio_pago --}}
  {{-- Totales: base gravable, IVA total, total a pagar --}}
  {{-- Botón Facturar → POST /ventas/facturar --}}
  {{-- Si carrito vacío: aviso y botón Facturar deshabilitado --}}
  {{-- Si vendedor sin resolución utilizable: aviso y botón deshabilitado --}}

  {{-- Mini-modal de lote (x-show="modalLote") --}}
  {{-- Lista de lotes con existencia y vencimiento --}}
  {{-- Input cantidad + botón "Agregar al carrito" → POST /ventas/carrito/agregar --}}

</div>
```

El buscador y el filtro de categoría filtran las tarjetas visibles con
`x-show` en Alpine.js — sin AJAX, sobre los productos ya renderizados.

### `ventas/listar.blade.php`

Tabla con filtros opcionales `?desde=&hasta=&numero=`. Administrador ve todas
las ventas (`VTA_CONSULTAR_TODAS`); Vendedor solo las suyas
(`VTA_CONSULTAR_PROPIAS`). Columnas: número factura, fecha, cliente, vendedor
(solo Admin), total, estado (chip color), acciones (ver factura en nueva
pestaña / anular si tiene `VTA_ANULAR` y estado `confirmada`). Sin
paginación — criterio YAGNI del proyecto.

### `ventas/factura.blade.php`

Layout sin navbar ni sidebar, `@media print` oculta controles de pantalla.
Secciones: encabezado con logo y datos del emisor (empresa), datos de la
resolución (número, prefijo, rango), datos del adquiriente (cliente), tabla
de renglones con código, descripción, unidad, cantidad, precio unitario,
tarifa IVA, base gravable, valor IVA, subtotal. Pie: base total, IVA total,
total a pagar. Botón "Imprimir" (solo pantalla). Botón "Anular" visible si
`Auth::user()->tienePermiso('VTA_ANULAR')` y estado `confirmada` — abre form
inline con campo `motivo` (mínimo 10 caracteres).

Ruta de acceso: `GET /ventas/{venta}/factura` con `target="_blank"` desde
todos los puntos del sistema que enlazan a la factura (listar, mis-compras,
redirección post-facturación).

### `mis-compras/index.blade.php`

Misma estructura que `listar` pero restringida al cliente autenticado. Sin
columna vendedor. Sin acciones de anulación. Enlace a factura en nueva
pestaña.

### `facturacion/empresa.blade.php`

Si `Empresa::obtener()` devuelve `null` → título "Registrar datos del
emisor"; si no → "Editar datos del emisor". Campos: NIT, dígito de
verificación, razón social, nombre comercial, dirección, municipio,
departamento, teléfono, email, régimen, responsable IVA (checkbox), logo
(input file — se guarda en `storage/app/public/empresa/`). Mismo endpoint
para crear y actualizar.

### `facturacion/resoluciones/index.blade.php`

Tabla: número resolución, vendedor, prefijo, rango (desde–hasta), vigencia
(desde–hasta), disponibles (`rango_hasta − consecutivo_actual`), estado
(chip). Acciones: activar/inactivar. Botón "Nueva resolución". Alerta
visible si ninguna resolución del sistema está utilizable hoy.

### `facturacion/resoluciones/crear.blade.php`

Campos: número DIAN, vendedor (select de usuarios con rol Vendedor o
Administrador), prefijo, rango desde, rango hasta, fecha desde, fecha hasta.
`consecutivo_actual` lo calcula el servidor (`rango_desde − 1`) — no es un
campo del formulario. `estado` arranca en `activa`.

## 8. Validaciones clave

| Campo / Regla | Dónde se valida |
|---|---|
| Carrito no vacío al facturar | Servidor (`agregarAlCarrito` y `facturar`) |
| Lote activo, no vencido, con stock al agregar | Servidor — `agregarAlCarrito` |
| Revalidación de lote y stock al facturar | Servidor — `facturar` paso 2 (SELECT FOR UPDATE) |
| Resolución utilizable al facturar | Servidor — `facturar` paso 1 |
| Totales calculados en servidor | `facturar` paso 3; nunca del request |
| IVA por diferencia (`iva = subtotal − base`) | `facturar` paso 3 |
| Motivo de anulación ≥ 10 caracteres | Formulario (JS) + servidor |
| Venta no anulable si ya está anulada | Servidor — `anular` |
| `empresa.fila_unica` = 1 | Restricción en BD + `Empresa::obtener()` |
| `consecutivo_actual = rango_desde − 1` al crear resolución | Servidor — `guardarResolucion` |
| Único `(vendedor_id, prefijo)` por resolución | Restricción en BD + regla unique en validación |

## 9. Testing (Pest)

### `FacturacionControllerTest.php`

- Admin crea empresa → fila única en BD con los datos enviados
- Admin edita empresa existente → actualiza sin crear segunda fila
- Admin crea resolución → `consecutivo_actual = rango_desde − 1`
- `rango_hasta < rango_desde` falla validación
- Admin activa/inactiva resolución → alterna `estado`
- Vendedor sin `RES_ADMINISTRAR` recibe 403 en todos los endpoints FAC

### `VentaControllerTest.php`

- Agregar ítem válido → queda en sesión con snapshot correcto
- Agregar ítem con lote vencido → falla validación
- Agregar ítem con `cantidad > stock del lote` → falla validación
- `facturar()` completa los 9 pasos: venta insertada, detalle insertado,
  consecutivo incrementado, lote y producto decrementados, movimiento
  `salida` creado, sesión vaciada
- `facturar()` con stock insuficiente (race condition simulada) → rollback
  completo, ninguna tabla modificada
- `facturar()` sin resolución utilizable → rollback + error
- IVA por diferencia: `base + iva = subtotal` exacto en cada renglón
- Admin anula venta confirmada con motivo → `estado = 'anulada'`,
  existencias devueltas, movimiento `devolucion` creado
- Anular venta ya anulada → falla (400)
- Anular sin motivo → falla validación
- Vendedor sin `VTA_ANULAR` → 403 al intentar anular
- `listar()` con `VTA_CONSULTAR_PROPIAS` solo ve las propias; con
  `VTA_CONSULTAR_TODAS` ve todas
- Cliente autenticado ve `/mis-compras` con sus ventas; otro cliente no ve
  las ajenas (403)
- `factura()` abre la vista sin navbar para cualquier venta a la que el
  usuario tenga acceso

## 10. Fuera de alcance

- Emisión del XML UBL 2.1, firma digital y transmisión a la DIAN. El sistema
  emite factura impresa con numeración autorizada, no factura electrónica.
- Notas crédito. Una factura anulada deja el consecutivo quemado; en un
  escenario real se corregiría con una nota crédito, pero el sistema no las
  emite.
- Pago mixto (efectivo + tarjeta en la misma venta).
- Descuentos por línea o globales.
- Devoluciones parciales (solo anulación total).
- Reportes de ventas — módulo RPT, aparte.
