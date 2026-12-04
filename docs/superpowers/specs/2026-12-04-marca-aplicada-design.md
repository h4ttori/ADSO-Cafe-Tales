# Marca Aplicada — Cafe Tales — Spec de Diseño

**Fecha de aprobación:** 2026-12-04
**Referencia de marca:** `docs/MARCA.md`

## Contexto

`docs/MARCA.md` ya define la identidad de marca completa (paleta validada con
contraste WCAG, tipografía, nombres y tono), pero aclara que esa tipografía
"aplica a materiales de presentación... no reemplaza Bootstrap en el código
salvo que se decida explícitamente lo contrario". Esta sesión decide
explícitamente aplicarla al código real (vistas Blade + CSS).

Hoy `resources/css/app.css` solo importa Bootstrap sin personalizar, y el
nombre visible en toda la app sigue siendo "CaféSIGEV" (nombre técnico
interno según la tabla de nombres de MARCA.md) en vez de "Cafe Tales" (marca
externa).

## Alcance

**Shell global, no reskin módulo por módulo.** Como todas las ~15 vistas de
los módulos ya construidos (ventas, productos, clientes, inventario,
facturación, reportes, etc.) usan clases Bootstrap estándar (`btn-primary`,
`card`, `table-light`, `bg-light`), un cambio centralizado en
`resources/css/app.css` + los 3 partials de layout (`cabecera`, `menu`,
`pie`) se propaga automáticamente a todas sin tocarlas una por una.

Dirección visual elegida (de 2 opciones comparadas visualmente): **cálida y
editorial** — navbar terracota sólida, fondo de sección crema, títulos en
serif (Lora). No la alternativa minimal con navbar oscura neutra y sans-serif
en todo.

## Hallazgo técnico: Bootstrap 5.3 tiene dos capas de variables CSS

Las utilidades (`bg-primary`, `text-primary`, el selector `a` de los links)
leen la variable global (`--bs-primary-rgb`, `--bs-link-color-rgb`) y cambian
con solo un override en `:root`. Pero varios componentes "hornean" su color
dentro de la propia clase compilada, p. ej.:

```css
.btn-primary{--bs-btn-bg:#0d6efd; --bs-btn-border-color:#0d6efd; ...}
.table-light{--bs-table-bg:#f8f9fa; ...}
```

Un override en `:root` de `--bs-primary`/`--bs-primary-rgb` **no llega** a
`.btn-primary` ni a `.table-light` — hay que sobrescribir cada clase
puntualmente. Se mapeó con `grep` sobre todas las vistas qué clases
Bootstrap usa realmente el proyecto, para tocar solo esas.

**Caso especial `--bs-body-bg` / `.card`:** `.card` define
`--bs-card-bg:var(--bs-body-bg)` — si se cambia `--bs-body-bg` global a
crema sin más, las tarjetas se volverían crema también, rompiendo la
decisión de "fondo general crema, tarjetas blancas". Se fija
`.card{--bs-card-bg:#fff}` explícitamente para evitarlo.

## Qué se toca y qué no

**Se recolorea** (identidad de marca):
- `--bs-primary`/`--bs-primary-rgb` y `.btn-primary` → terracota `#8B4F3A`.
- `--bs-link-color-rgb`/`--bs-link-hover-color-rgb` → terracota (los links
  por defecto son azul Bootstrap, no coherente con la paleta cálida).
- `--bs-body-bg`/`--bs-body-color` → crema `#F2E8DC` / texto `#2B211C`.
- `--bs-light`/`--bs-light-rgb` → crema (afecta `bg-light`, usado en el
  navbar — ver más abajo — y en la caja placeholder "☕" de
  `ventas/nueva.blade.php`).
- `.table-light` → crema (cabeceras de tabla, 9 usos).
- `h1`-`h6` y `.navbar-brand` → `Lora` (serif), vía Google Fonts por CDN.

**Deliberadamente NO se toca** (colores semánticos funcionales, no de
marca — cambiarlos agrega riesgo de contraste sin beneficio de identidad):
`alert-danger`/`alert-success`, `table-danger`/`table-success`/
`table-warning`, `btn-outline-secondary`, `btn-outline-danger`,
`bg-success`/`bg-warning`/`bg-danger`, `text-danger`/`text-success`.

**Navbar:** `partials/menu.blade.php` cambia sus clases de
`navbar-light bg-light` a `navbar-dark bg-primary` — reusa el `--bs-primary`
ya definido (utilidad, no horneado) en vez de tocar `--bs-dark`/`--bs-light`
globales, que afectarían otros usos no relacionados.
`partials/cabecera.blade.php` (franja de sesión) se deja con `bg-dark` sin
cambios — ya es neutro y combina bien como franja superior sobre el navbar
terracota.

## Archivos

### Nuevo
| Archivo | Responsabilidad |
|---|---|
| `resources/css/marca.css` | Overrides de variables/clases Bootstrap descritos arriba |

### Modificados
| Archivo | Qué cambia |
|---|---|
| `resources/css/app.css` | `@import "./marca.css";` después del import de Bootstrap |
| `resources/views/layouts/app.blade.php` | `<link>` a Google Fonts (Lora) vía CDN; `<title>` default → "Cafe Tales" |
| `resources/views/partials/cabecera.blade.php` | Texto "CaféSIGEV" → "Cafe Tales" |
| `resources/views/partials/menu.blade.php` | Clases navbar → `navbar-dark bg-primary`; texto del `navbar-brand` → "Cafe Tales" |
| `resources/views/partials/pie.blade.php` | Texto "CaféSIGEV" → "Cafe Tales" |
| `resources/views/auth/login.blade.php` | `<title>` y `<h1>` → "Cafe Tales" |
| `resources/views/auth/registro.blade.php` | `<title>` → "Cafe Tales" |
| `resources/views/inicio.blade.php` | `<h1>` → "Cafe Tales" |

### Sin cambios (decisión explícita)
- `resources/views/ventas/factura.blade.php` — la nota "Documento generado
  por CaféSIGEV" se mantiene: es el nombre técnico interno del sistema en un
  documento legal/técnico (factura impresa), no la cara de marca externa.
  Coincide con la distinción que ya hace `docs/MARCA.md` entre "Cafe Tales"
  (marca) y "CaféSIGEV" (sigla técnica interna).
- Ninguna vista de los módulos (`ventas/*`, `productos/*`, `clientes/*`,
  `inventario/*`, `facturacion/*`, `reportes/*`) se modifica — el cambio de
  `resources/css/marca.css` + los 3 partials de layout se propaga solo por
  usar clases Bootstrap compartidas.

## Fuente

Google Fonts por CDN (`<link rel="preconnect">` + `<link href="...fonts.googleapis.com...">`
en `layouts/app.blade.php`), no self-hosted vía npm/Vite — una sola línea,
sin dependencia nueva que mantener. Si no hay internet, cae a la serif del
sistema (`Lora, Georgia, serif`) sin romper nada.

## Verificación (no hay tests automatizados — es CSS/texto puro)

- Confirmado por `grep` que ningún test en `tests/Feature/*.php` hace
  `assertSee('CaféSIGEV')` ni similar — el cambio de texto no rompe la
  suite existente (166 tests).
- Verificación manual en navegador tras implementar: recorrer al menos un
  módulo con cada tipo de componente tocado (un formulario con
  `btn-primary`, una tabla con `table-light`, el navbar en 2-3 pantallas
  distintas) y confirmar que `btn-outline-danger`/`alert-danger`
  (anulación de venta) siguen con sus colores Bootstrap originales, sin
  contaminarse por el override.
- Revisar específicamente la caja placeholder "☕" de `ventas/nueva.blade.php`
  (usa `bg-light`) tras el cambio de `--bs-light`.
- Confirmar que `ventas/factura.blade.php` (layout aparte, sin navbar/menu)
  no se ve afectado visualmente por los cambios del shell.

---

## Adenda post-implementación Tarea 1 (2026-12-04)

> Este documento ya fue aprobado; esta sección se **agrega**, no reemplaza
> nada del cuerpo original.

La revisión de calidad de la Tarea 1 encontró que `--bs-light-rgb` alimenta
más utilidades de Bootstrap de las que esta spec consideró: además de
`bg-light` (el único uso contemplado arriba), también `text-light`,
`border-light`, `link-light`, `text-bg-light` y `focus-ring-light` leen esa
misma variable. Ninguna vista del proyecto usa hoy esas otras utilidades
(verificado por grep), así que no hay bug vigente — pero si una tarea futura
agrega `text-light` o `border-light` a algún Blade, el texto/borde quedaría
en el mismo tono crema que el fondo, prácticamente invisible. Documentado
también como comentario en `resources/css/marca.css`.

## Adenda post-implementación Tarea 4 (2026-12-04)

> Este documento ya fue aprobado; esta sección se **agrega**, no reemplaza
> nada del cuerpo original.

La sección "Sin cambios" de este documento asumía que
`ventas/factura.blade.php` (y su layout, `layouts/factura.blade.php`)
quedaría visualmente intacto solo por no haber sido editado en ninguna
tarea del plan. Esa suposición era incorrecta: el layout carga
`@vite(['resources/css/app.css'])`, el mismo `app.css` que ahora importa
`marca.css` globalmente — así que la factura impresa sí heredaba fondo
crema, botón terracota y títulos en Lora, pese a que ningún Blade de
facturación fue tocado. Detectado en la verificación manual de la Tarea 4.

**Corrección aplicada:** `resources/css/factura.css` (solo el `@import` de
Bootstrap, sin `marca.css`) como entry point de Vite propio para
`layouts/factura.blade.php`, en vez de compartir `app.css` con el resto de
la app. Ver `docs/bitacora-2026-12-04.md`, sección 6, para el detalle
completo y la verificación.
