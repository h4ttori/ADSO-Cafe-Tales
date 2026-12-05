# Catálogo — Estilo Bloom — Spec de Diseño

**Fecha de aprobación:** 2026-12-05
**Inspiración visual:** [Bloom](https://preview.themewagon.com/bloomtpl/) (ThemeWagon) — plantilla de
comercio electrónico. Solo se adopta el lenguaje visual de la tarjeta de producto
y la ficha (imagen protagonista, tipografía editorial, espacio generoso); no se
instala el template ni ningún paquete nuevo.

## Contexto

El catálogo público (`catalogo/index` y `catalogo/ficha`) nunca mostró la imagen
del producto, aunque `ProductoController` ya la sube al disco `r2` desde hace
tiempo. Tampoco muestra la unidad de venta (`unidad_medida`) ni las etiquetas
del módulo ETQ (`producto_etiquetas`), aunque ambos datos ya existen en el
modelo. Esta spec cierra esa brecha visual, con el estilo validado en el
companion visual de brainstorming: tarjeta con imagen grande, insignia de
tamaño sobre la imagen, tags como píldoras, precio en terracota, y botón "Ver
producto" que aparece al pasar el mouse sobre la imagen.

**Se descartó explícitamente** adoptar un template externo completo (se evaluó
AdminLTE 4 primero — demasiado costoso para el alcance real que se necesitaba,
y el repositorio `mdbootstrap/adminlte-laravel` que se investigó usa Bootstrap
3, incompatible con este proyecto). El alcance final es mucho más acotado:
recrear a mano, con Bootstrap 5 + `marca.css`, el lenguaje visual de un
template de referencia — sin instalar nada nuevo.

## Hallazgo incidental ya corregido (fuera de esta spec)

Al preparar este trabajo se encontró que `ventas/nueva.blade.php` referenciaba
la imagen del producto con `asset('storage/...')` (disco local), cuando
`ProductoController` la sube al disco `r2` (remoto) — la imagen nunca cargaba
en esa vista. Ya corregido y pusheado (commit `286b609`) antes de esta spec;
se menciona aquí porque esta spec reutiliza el mismo patrón correcto
(`Storage::disk('r2')->url($producto->imagen)`) que ese fix estableció.

## Arquitectura

Sin dependencias nuevas. Cambios sobre lo que ya existe:

- **`CatalogoController::index()`**: agregar `->with('etiquetas')` al query de
  `Producto` (hoy no las carga — causaría una consulta N+1 por tarjeta en la
  grilla si se accede a `$producto->etiquetas` sin eager load).
- **`CatalogoController::show()`**: agregar `'etiquetas'` al
  `$producto->load(['categoria', 'finca'])` existente, que pasa a ser
  `$producto->load(['categoria', 'finca', 'etiquetas'])`.
- **Imagen**: `Storage::disk('r2')->url($producto->imagen)` si
  `$producto->imagen` no es null; si lo es, el mismo fallback visual ☕ que ya
  usa `ventas/nueva.blade.php` — mismo patrón en los tres lugares del
  proyecto que muestran una imagen de producto, no un cuarto patrón distinto.
- **Tamaño**: `$producto->unidad_medida` (ya existe, `UND`/`LB`/`KG`/`GR`/
  `BOLSA`) — se muestra como insignia discreta sobre la imagen y junto al
  precio (`$48.000 / BOLSA`).
- **Tags**: `$producto->etiquetas` (relación `belongsToMany` ya existente,
  tabla `producto_etiquetas`) — se listan como píldoras bajo el nombre del
  producto. Si la colección está vacía, la fila de tags no se renderiza (sin
  `<div>` vacío).
- **Estilo nuevo**: se agrega un bloque nuevo al final de `resources/css/
  marca.css` (no un archivo CSS separado — es la misma superficie de marca
  ya establecida, con las mismas variables de color). El hover del botón
  "Ver producto" es CSS puro (`opacity`/`transform` en `:hover`), sin
  JavaScript nuevo.

Sin tablas nuevas, sin migraciones, sin rutas nuevas.

## Vistas

### `resources/views/catalogo/index.blade.php`

Grilla de tarjetas (se mantiene `row row-cols-2 row-cols-md-3 row-cols-lg-4`).
Cada tarjeta:

- Imagen cuadrada (`aspect-ratio: 1/1`), con la insignia de `unidad_medida`
  en la esquina superior derecha y el botón "Ver producto" centrado abajo,
  visible solo en `:hover` (en móvil/táctil, donde no hay hover, el botón
  queda siempre visible — ver sección de Accesibilidad más abajo).
- Insignia de calificación (⭐ promedio o "Sin calificaciones aún") sobre el
  nombre.
- Nombre del producto en Lora.
- Fila de tags (etiquetas), solo si el producto tiene alguna.
- Precio en terracota + unidad de medida al lado.
- Enlace "Ver detalle" a `catalogo.show` — siempre visible (no depende del
  botón flotante de la imagen; ese es un acceso adicional, no el único).

### `resources/views/catalogo/ficha.blade.php`

Layout de dos columnas en pantallas medianas/grandes (`row`, imagen en una
columna, info en la otra; se apilan en móvil con las clases de Bootstrap ya
usadas en el resto del proyecto, `col-12 col-md-5`/`col-12 col-md-7`):

- Imagen grande con la insignia de tamaño, mismo tratamiento que la tarjeta.
- Categoría + finca (como ya existe), nombre en Lora, fila de tags.
- Descripción (como ya existe).
- Precio en terracota + unidad de medida.
- Insignia de calificación.
- Botón "Opinar sobre este café" / "Editar mi opinión" (como ya existe,
  gateado por `OPI_PUBLICAR`, sin cambios de lógica).
- Opiniones debajo (como ya existen, con el badge "Barista verificado" sin
  cambios).

## Accesibilidad y responsive

- El botón "Ver producto" que aparece solo al `:hover` sobre la imagen NO es
  la única forma de llegar a la ficha — el enlace "Ver detalle" bajo el
  precio siempre está visible y es el que realmente navega en la tarjeta
  actual (evita depender de hover en pantallas táctiles sin puntero).
- Las insignias de tamaño y calificación usan suficiente contraste sobre sus
  fondos (texto crema sobre overlay oscuro semitransparente para el tamaño;
  texto `--bs-body-color` sobre fondo crema para la calificación) — mismo
  criterio de contraste ya verificado y documentado en `docs/MARCA.md`.

## Testing

`tests/Feature/CatalogoControllerTest.php` (ya existe, se amplía):

- Un producto con `imagen` asignada muestra la URL de `Storage::disk('r2')`
  en el listado y en la ficha (no `asset('storage/...')`).
- Un producto sin `imagen` muestra el fallback ☕ en ambas vistas.
- Un producto con etiquetas asignadas las muestra como tags en el listado y
  en la ficha.
- Un producto sin ninguna etiqueta no rompe la vista (no hay `<div>` de tags
  vacío ni error) — caso de regresión directa visto en el mockup aprobado.
- `unidad_medida` aparece junto al precio en ambas vistas.
- Las pruebas ya existentes (calificación promedio, "Sin calificaciones
  aún", opiniones, badge "Barista verificado", `OPI_PUBLICAR`) siguen
  pasando sin cambios de comportamiento — esta spec es puramente de
  presentación, no toca ninguna regla de negocio de OPI ni de PRO/ETQ.

## Decisiones de alcance explícitas

- No se toca ningún otro catálogo o listado de productos del sistema
  (`productos/index.blade.php` del panel administrativo, `ventas/nueva.
  blade.php` del punto de venta) — esta spec es solo del catálogo público
  que ve el Cliente.
- No se agrega filtro ni búsqueda por etiqueta en esta spec — los tags son
  solo informativos por ahora. Si se quisiera filtrar por etiqueta en el
  futuro, es una spec nueva, no una ampliación de esta.
- No se cambia la lógica de `OpinionController` ni la de `ProductoController`
  — solo cómo `CatalogoController` consulta y cómo las vistas renderizan.
