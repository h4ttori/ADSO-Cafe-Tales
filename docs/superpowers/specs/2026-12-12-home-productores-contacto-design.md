# Home pública, Productores y Contacto — diseño

Fecha de aprobación: 2026-12-12

## Contexto

La home (`/`) ya es pública desde `2026-12-10-catalogo-publico-design.md`, pero
seguía usando el layout administrativo (navbar Bootstrap + tarjetas). Luis
aprobó un diseño nuevo hecho en un canvas de diseño (artefacto "Inicio — Cafe
Tales"): fondo oscuro, fotografía de caficultores, tipografías Lora + Source
Sans 3 y acento miel `#E9B97C`. La cabecera del diseño enlaza a
"Productores" y "Contacto", que no existían. Luis definió:

- **Productores**: listado de las fincas que tienen productos en el aplicativo.
- **Contacto**: formulario para recibir información de otros tipos (no
  clientes con cuenta, que ya tienen la mensajería MSG).

## 1. Layout público

- Nuevo `layouts/publico.blade.php` con la cabecera, estilos y pie del
  diseño. Lo usan la home, `/productores` y `/contacto`.
- La cabecera (`partials/publico-nav.blade.php`) enlaza: Inicio, Nuestra
  historia (`/#historia`), Cafés (catálogo), Productores, Del cafeto a tu taza
  (`/#proceso`), Contacto, búsqueda (catálogo), "Iniciar sesión" (solo
  invitados) y el botón "Comprar café" (catálogo).
- Un usuario autenticado ve además, arriba, el menú de módulos
  (`partials.menu`), para no perder la navegación del sistema.

## 2. Imágenes

Las fotografías del diseño no se versionan en el repo: viven en el disco
`r2` bajo `comunes/home/` (regla de Luis: imágenes comunes en una carpeta
"comunes" de R2). La vista arma la URL con `Storage::disk('r2')->url()`.

## 3. Productores (`GET /productores`, público)

- Fincas con `estado = 'activo'` que tengan al menos un producto con
  `estado = 'activo'`, ordenadas por nombre.
- Tarjeta: nombre de la finca, caficultor (`vendedor.nombre`), número de
  cafés activos, enlace "Ver en el mapa" (Google Maps con latitud/longitud,
  solo si ambas existen) y "Ver sus cafés" → `catalogo.index?finca={id}`.
- Sin foto: la tabla `fincas` no tiene imagen ni descripción. Queda como
  mejora futura (foto en R2).
- `CatalogoController::index` acepta `?finca=` (entero): filtra los
  productos activos de esa finca y muestra "Cafés de la finca X" con un
  enlace para quitar el filtro. Una finca inexistente o inactiva → 404.

## 4. Contacto (`GET|POST /contacto`, público)

- Campos: nombre (req., ≤100), correo (req., email, ≤150), teléfono (opc.,
  ≤30), tipo (req.: `vender_cafe`, `mayorista`, `alianza`, `otro`), mensaje
  (req., 10–2000).
- Anti-spam: `throttle:5,1` en el POST y un campo trampa oculto
  `sitio_web`; si llega lleno se responde como éxito sin guardar.
- Tabla nueva `contactos` (SQL crudo como el resto de migraciones):
  `estado` en (`pendiente`, `atendido`), `fecha`, `atendido_por` (FK
  usuarios, nulo) y `atendido_en`.
- No se envía correo (decisión aprobada; se puede agregar después).

## 5. Bandeja de contacto (personal)

- Permiso nuevo `CON_ATENDER` (módulo "Contacto"), asignado solo al
  Administrador. Se inserta con una migración para las bases existentes;
  en una base nueva el seeder lo hereda porque el Administrador recibe todo
  permiso no excluido.
- `GET /contactos` (`auth` + `zona:personal` + `CON_ATENDER`): pendientes
  primero, luego atendidos, más recientes arriba; filtro opcional por estado.
- `POST /contactos/{contacto}/atender`: marca atendido con quién y cuándo.
- Menú: ítem "Contacto" dentro de Comunidad, con insignia de pendientes.

## 6. Catálogo público con el estilo de la home

Aprobado por Luis el mismo día, después de ver Productores y Contacto.

- `catalogo.index` y `catalogo.show` pasan a `layouts.publico`. Un invitado
  ya no ve el menú de módulos en ninguna página pública; la cabecera
  pública muestra "Iniciar sesión" y "Registrarse".
- Cabecera del catálogo: foto del saco "Product of Colombia" (sobrante del
  diseño de la home), en R2 `comunes/catalogo/cabecera-saco.jpg`, a la
  derecha con degradado; título "Nuestros cafés" o "Cafés de {finca}".
- Un café sin imagen muestra `comunes/catalogo/sin-foto.jpg` (granos de
  café) en lugar del emoji ☕.
- La ficha agrega un bloque "Origen" con la finca, enlace a sus cafés y a
  Productores. Opinar y las opiniones no cambian de lógica.

## Fuera de alcance

Fotos y descripción por finca, página de detalle de productor, aviso por
correo de nuevos contactos, responder desde el sistema.
