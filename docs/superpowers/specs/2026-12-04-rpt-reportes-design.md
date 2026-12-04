# RPT — Reportes — Spec de Diseño

**Fecha de aprobación:** 2026-12-04
**RT funcional de referencia:** `../DevAI_nw/APP-CafeSIGEV-Laravel/07-RPT-Reportes/RT-Reportes.md`

## Contexto

Último módulo del núcleo evaluado (junto con FAC, que ya no es opcional). Según
`Dependencias-Modulos.md`, RPT solo consume datos de otros módulos (lectura),
ninguno depende de él, y es el más fácil de recortar o ampliar sin romper nada.

Módulos ya implementados de los que RPT lee: USR, CAT (taxonomía), FIN,
PRO, CLI, INV, VTA+FAC. El permiso `RPT_VER` ya existe en
`RolesPermisosSeeder` y hoy solo está asignado al rol Administrador — este
spec no toca USR ni el seeder.

## Alcance v1

El RT original solo exige "productos más vendidos" como obligatorio. Para
esta implementación se amplía el alcance a 5 reportes, decidido con el
usuario:

1. Productos más vendidos (obligatorio del RT)
2. Ventas por vendedor
3. Total de ingresos por periodo
4. Próximos a vencer (no está en el RT original — ampliación de este spec)
5. Ventas vs. entradas por producto (no está en el RT original — ampliación)

Cafés mejor calificados (RT, ampliación) **queda fuera**: depende de OPI, que
no está implementado todavía.

## Arquitectura

Un único `ReporteController`, sin modelo propio (el módulo no tiene tablas).
Cada acción construye su agregación con el query builder (`DB::table`)
directamente sobre `ventas`, `detalle_ventas`, `productos`, `lotes`,
`movimientos_inventario` y `usuarios` — réplica del patrón que el RT original
declara como excepción al contrato de acceso por DAO ("nunca escribe, nunca
pasa por el DAO de otro módulo fila por fila"). Solo lectura, en todos los
casos.

Todas las rutas van bajo `zona:personal`, con `$this->requierePermiso('RPT_VER')`
al inicio de cada método del controlador — no existe un middleware
`permiso:` registrado en este proyecto (`bootstrap/app.php` solo registra el
alias `zona`); el guardado de permisos siempre vive en el controlador, igual
que en `FacturacionController`, `VentaController` e `InventarioController`.
Como
`RPT_VER` hoy solo lo tiene el rol Administrador, los reportes tienen
visión global (no hay que filtrar por `vendedor_id`/propietario como en otros
módulos).

Cinco reportes, cada uno con su propia vista — no se fuerza una vista
"resultado" genérica (como el `resultado.jsp` del RT original) porque las 5
tablas tienen columnas distintas; forzar una estructura común sería una
abstracción prematura. Se comparte un partial `partials/filtro-fechas.blade.php`
para el formulario de rango de fechas (`desde`/`hasta`), usado por 4 de los 5
reportes.

## Hallazgo importante: `tipo='entrada'` tiene dos orígenes

`movimientos_inventario.tipo = 'entrada'` se inserta en dos flujos distintos:

- **Recepción real de mercancía** (`LoteController::registrarEntrada` o
  similar): `motivo` queda `NULL`.
- **Reversión de stock por anulación de venta** (`VentaController::anular`):
  `motivo = 'Anulación ' . numero_factura`.

El reporte "Ventas vs. entradas" (#5) necesita distinguir ambos casos — de lo
contrario, anular una venta se vería como si hubiera llegado café nuevo.
**Criterio adoptado:** filtrar `tipo='entrada' AND motivo IS NULL` para contar
solo recepciones reales. Confirmado con el usuario; no requiere tocar código
de VTA ni de INV.

## Los 5 reportes

### 1. Productos más vendidos — `GET /reportes/mas-vendidos`

- **Filtros (opcionales):** `desde`, `hasta` (fecha), `limite` (entero, default 10).
- **Query:** `detalle_ventas` JOIN `ventas` (`estado = 'confirmada'`) JOIN `productos`,
  `GROUP BY producto`, `SUM(detalle_ventas.cantidad)` como unidades,
  `SUM(detalle_ventas.subtotal)` como monto, `ORDER BY unidades DESC LIMIT :limite`.
- **Columnas:** Producto, Unidades, Monto.

### 2. Ventas por vendedor — `GET /reportes/ventas-por-vendedor`

- **Filtros:** `desde`, `hasta`.
- **Query:** `ventas` (`estado = 'confirmada'`) JOIN `usuarios`, `GROUP BY usuario`,
  `COUNT(*)` número de ventas, `SUM(total)` monto.
- **Columnas:** Vendedor, N° ventas, Total vendido.

### 3. Total de ingresos por periodo — `GET /reportes/ingresos`

- **Filtros:** `desde`, `hasta`.
- **Query:** una sola fila-resumen (no tabla) sobre `ventas` `estado = 'confirmada'`
  en el rango: `SUM(subtotal)`, `SUM(total_iva)`, `SUM(total)`.
- **Vista:** 3 tarjetas (Base, IVA, Total), sin tabla.

### 4. Próximos a vencer — `GET /reportes/proximos-vencer`

- **Filtro:** `dias` (entero, default 30).
- **Query:** `lotes` `estado = 'activo'`, `cantidad_disponible > 0`,
  `fecha_vencimiento BETWEEN hoy AND hoy + dias`, JOIN `productos`,
  `ORDER BY fecha_vencimiento ASC`.
- **Sin filtro de vendedor** (visión global, ver Arquitectura).
- **Columnas:** Producto, Lote, Disponible, Vence, Días restantes.

### 5. Ventas vs. entradas por producto — `GET /reportes/ventas-vs-entradas`

- **Filtros:** `desde`, `hasta`.
- **Vendido:** `SUM(detalle_ventas.cantidad)` vía `ventas` `estado = 'confirmada'`,
  agrupado por `producto_id`, en el rango.
- **Recibido:** `SUM(movimientos_inventario.cantidad)` donde
  `tipo = 'entrada' AND motivo IS NULL`, agrupado por `producto_id`, en el
  rango (ver hallazgo arriba).
- Se combinan por `producto_id` sobre todos los productos activos (LEFT JOIN
  o merge en PHP), mostrando 0 donde no hubo movimiento de un lado.
- **Columnas:** Producto, Vendido, Recibido, Diferencia (Recibido − Vendido).

Todos los filtros de fecha usan el patrón ya existente en
`InventarioController::movimientos`: `whereDate('fecha', '>=', $desde)` /
`whereDate('fecha', '<=', $hasta)` solo cuando el parámetro viene presente.
**No se valida `hasta >= desde`** — mismo criterio que `InventarioController`:
si el rango viene invertido, simplemente no hay filas, sin error.

## Rutas

```php
Route::middleware(['auth', 'zona:personal'])
    ->prefix('reportes')->name('reportes.')->group(function () {
        Route::get('/', [ReporteController::class, 'index'])->name('index');
        Route::get('mas-vendidos', [ReporteController::class, 'masVendidos'])->name('mas-vendidos');
        Route::get('ventas-por-vendedor', [ReporteController::class, 'ventasPorVendedor'])->name('ventas-por-vendedor');
        Route::get('ingresos', [ReporteController::class, 'ingresos'])->name('ingresos');
        Route::get('proximos-vencer', [ReporteController::class, 'proximosVencer'])->name('proximos-vencer');
        Route::get('ventas-vs-entradas', [ReporteController::class, 'ventasVsEntradas'])->name('ventas-vs-entradas');
    });
```

## Vistas

`resources/views/reportes/`:

- `index.blade.php` — menú con 5 tarjetas/links, una por reporte.
- `mas-vendidos.blade.php`, `ventas-por-vendedor.blade.php`,
  `proximos-vencer.blade.php`, `ventas-vs-entradas.blade.php` — filtro +
  tabla de resultados + mensaje "sin resultados" si la colección viene vacía.
- `ingresos.blade.php` — filtro de fechas + 3 tarjetas resumen, sin tabla.

Partial compartido: `partials/filtro-fechas.blade.php` (campos `desde`/`hasta`,
`type="date"`, ambos opcionales), usado por los 4 reportes con rango de
fechas. `proximos-vencer` usa su propio campo `dias` en vez de este partial.

**Menú principal:** el link "Reportes" condicionado a `RPT_VER` ya existe en
`resources/views/partials/menu.blade.php:17-19`, apuntando a `url('/reportes')`
— coincide con la ruta `GET /` de este módulo (prefijo `reportes` +
`name('index')`). No requiere cambios; no se listan los 5 sub-reportes en el
nav, solo dentro de la página de menú.

## Testing

`tests/Feature/ReporteControllerTest.php` (login como admin en `beforeEach`
vía `$this->seed()`):

- Guard de permiso: un vendedor (sin `RPT_VER`) recibe 403 en las 6 rutas.
- `index`: admin ve las 5 tarjetas del menú.
- **Productos más vendidos:** venta activa de 2 unidades de producto A y 1 de
  producto B → A primero, unidades/monto correctos; una venta anulada no
  cuenta; `limite` respeta el parámetro.
- **Ventas por vendedor:** dos vendedores con ventas distintas → cada fila
  con su propio total; venta anulada no suma.
- **Ingresos:** suma de `subtotal`/`total_iva`/`total` coincide con lo
  esperado en un rango; fuera del rango da 0, no error.
- **Próximos a vencer:** lote que vence en 10 días aparece con `dias=30`
  (default) pero no con `dias=5`; lote vencido o con
  `cantidad_disponible=0` no aparece; lote `estado='inactivo'` no aparece.
- **Ventas vs. entradas (caso central):** crear producto con una entrada real
  (`motivo IS NULL`), venderlo, anular la venta (inserta `tipo='entrada'`
  con `motivo='Anulación ...'`) → el reporte debe mostrar la entrada real
  pero **no** sumar la reversión de la anulación a "Recibido". Este test
  protege el hallazgo de esta sesión.
- Fechas invertidas (`desde > hasta`): no explota, simplemente no hay filas —
  sin validación adicional, mismo criterio que `InventarioController`.
