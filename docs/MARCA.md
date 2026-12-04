# Identidad de marca — Cafe Tales

> Documento de referencia para la sustentación académica y el portafolio.
> No reemplaza `Reglas-Tecnicas.md` ni ningún RT de `DevAI_nw` — es la capa de
> marca por encima de la documentación técnica existente.

## Nombres y su relación

| Nombre | Qué es | Dónde aparece |
|---|---|---|
| **Cafe Tales** | Marca/título del proyecto de grado | Portada de sustentación, README, GitHub |
| **CaféSIGEV** | Sigla técnica interna del sistema | Menciones técnicas, código (`com.cafesigev` histórico), documentación de requerimientos en `DevAI_nw` |
| **Relatos de Finca** | La cafetería ficticia que el sistema administra (reemplaza "Cafés Tradición" en los datos semilla) | Tabla `empresa`, facturas impresas, catálogo público dentro de la aplicación |

La relación es la misma que entre una marca comercial y el nombre de sistema de
un producto real: "Cafe Tales" es cómo se presenta el proyecto hacia afuera;
"CaféSIGEV" es cómo se llama el sistema por dentro; "Relatos de Finca" es el
negocio ficticio que ese sistema gestiona.

## Eslogan

**"Cada taza tiene su historia."**

Funciona en dos niveles: literal (el origen del café — finca, proceso, altitud,
catador, todo lo que ya modelan los módulos `08-FIN-Fincas` y `12-ETQ-Etiquetas`)
y narrativo (el juego de palabras con "Tales").

## Tono de voz

Cálido, cercano, en primera persona del productor o barista — nunca corporativo
ni distante. Al presentar el sistema, preferir:

> "Cafe Tales es el sistema detrás de cada historia de café: desde que el
> caficultor registra su finca hasta que el cliente deja su opinión sobre la
> taza que se tomó."

en vez de la descripción puramente técnica ("Sistema de Gestión Empresarial de
Ventas e Inventario"). La descripción técnica no se elimina — se usa como
subtítulo o en contexto académico formal, nunca como la frase de apertura.

## Paleta de colores

Validada con la skill `ui-ux-pro-max` (búsqueda de dominio `color` para
"coffee cafe restaurant food", resultado de referencia "Bakery/Cafe": primario
marrón cálido + fondo crema) y con contraste WCAG calculado con la fórmula
real de luminancia relativa, no estimado. Se probó una variante en vino tinto
(`#6E2A38`) y se descartó: se vuelve al terracota tostado original.

| Token | Hex | Contraste con su pareja | Uso |
|---|---|---|---|
| `primary` | `#8B4F3A` (terracota tostado) | — | Botones principales, encabezados, marca |
| `on-primary` | `#FFFBF6` (blanco cálido) | 6.2:1 sobre `primary` (AA texto normal) | Texto/íconos sobre fondo `primary` |
| `secondary` | `#F2E8DC` (crema) | — | Fondos de sección, tarjetas secundarias |
| `on-secondary` | `#2B211C` (texto) | 13.0:1 sobre `secondary` (AAA) | Texto sobre fondo `secondary` |
| `accent` | `#C98A3E` (miel/caramelo) | — | Llamados a la acción secundarios, íconos de detalle |
| `on-accent` | `#2B211C` (texto, **no blanco**) | 5.4:1 sobre `accent` (AA) | Texto/íconos sobre fondo `accent` — el blanco solo da 2.9:1 y **no pasa** AA |
| `background` | `#FFFBF6` (blanco cálido) | — | Fondo general de página |
| `foreground` | `#2B211C` (casi negro cálido) | 15.2:1 sobre `background` (AAA) | Texto de cuerpo |
| `card` | `#FFFFFF` | — | Tarjetas elevadas sobre `background` |
| `card-foreground` | `#2B211C` | 15.3:1 sobre `card` (AAA) | Texto dentro de tarjetas |
| `muted` | `#F2E8DC` (crema) | — | Superficies de baja énfasis |
| `muted-foreground` | `#6B5B4F` | 5.4:1 sobre `muted` (AA) | Texto secundario/metadatos |
| `border` | `#E6D4BF` | 1.4:1 sobre `background` (bajo a propósito) | Divisores sutiles — no es para texto, es decorativo |
| `destructive` | `#DC2626` (rojo estándar) | 4.7:1 sobre `background` (AA) | Errores, anulaciones, acciones destructivas |
| `on-destructive` | `#FFFFFF` | 4.8:1 sobre `destructive` (AA) | Texto sobre fondo `destructive` |
| `ring` | `#8B4F3A` (= `primary`) | — | Anillo de foco en elementos interactivos |

**Hallazgo importante de la verificación:** el texto blanco sobre el color de
acento (miel) **no cumple contraste accesible** (2.9:1, por debajo del mínimo
4.5:1 de WCAG AA) — hay que usar siempre texto oscuro (`#2B211C`) sobre
`accent`, nunca blanco. La versión anterior de este documento no había
verificado esto y asumía que podía funcionar cualquier combinación.

## Tipografía

- **Títulos:** Lora o Merriweather (serif cálida, con personalidad editorial —
  refuerza el concepto "libro de historias").
- **Texto y UI:** Inter o Source Sans 3 (sans neutra, muy legible en pantalla).

Ejemplo de aplicación:
> # Cafe Tales *(Lora Bold)*
> Cada taza tiene su historia. *(Inter Regular)*

**Actualización 2026-12-04 — ya aplicado al código real.** La aplicación
usaba Bootstrap 5 sin personalizar; se decidió explícitamente aplicar la
paleta y la tipografía de esta página al código (spec:
`docs/superpowers/specs/2026-12-04-marca-aplicada-design.md`, plan:
`docs/superpowers/plans/2026-12-04-marca-aplicada.md`). El mecanismo:
`resources/css/marca.css` sobrescribe las variables CSS de Bootstrap 5.3 y
algunas clases puntuales (`.btn-primary`, `.table-light` traen su color
horneado dentro de la propia clase compilada, no leen la variable global),
importado desde `resources/css/app.css`. Lora se carga por Google Fonts
(CDN), con fallback a `Georgia, serif` si no hay internet. El navbar, la
cabecera de sesión, el pie, y las pantallas de login/registro/inicio ya
muestran "Cafe Tales" con esta paleta. **Excepción deliberada:** la factura
impresa (`layouts/factura.blade.php`) usa su propia hoja de estilos
(`resources/css/factura.css`, solo Bootstrap) para quedar visualmente
neutra — ahí se mantiene "CaféSIGEV" como nombre técnico del documento.
Detalle completo en `docs/bitacora-2026-12-04.md`, secciones 6 en adelante.

## Qué falta actualizar para que la marca quede consistente

- [x] Código real (Bootstrap/CSS): aplicado — ver actualización arriba.
      El texto blanco sobre `accent` sigue sin usarse en ningún lado del
      código (el hallazgo de contraste de esta página nunca se violó).
- [x] `README.md` de este repo: ya presenta el proyecto como "Cafe Tales".
- [x] Seed data (`DatosArranqueSeeder`): no aplica — el seeder no siembra
      ninguna fila de `empresa` (el admin la registra desde el formulario
      FAC en su primera sesión), así que no hay "Cafés Tradición" que
      renombrar. Verificado por grep: ninguna vista ni seeder de este repo
      menciona "Cafés Tradición".
- [ ] `Cambio-Tecnologico.md` y `Reglas-Tecnicas.md` en `DevAI_nw`:
      actualizar las menciones de "Cafés Tradición" si las hay (archivo
      fuera de este repo, pendiente — no tocado en esta sesión).
