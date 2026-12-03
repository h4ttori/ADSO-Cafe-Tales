# 05-CLI-Clientes — Directorio compartido + autoservicio `/mi-perfil`

> Sexto sub-proyecto de la migración a Laravel 12. El esqueleto, `01-USR-Usuarios`,
> `02-TAX-Taxonomía`, `03-FIN-Fincas` y `04-PRO-Productos` ya están construidos y
> aprobados — ver `docs/superpowers/specs/2026-11-27-esqueleto-laravel-design.md`,
> `docs/superpowers/specs/2026-11-28-usr-usuarios-design.md`,
> `docs/superpowers/specs/2026-11-30-taxonomia-design.md`,
> `docs/superpowers/specs/2026-12-01-fincas-design.md` y
> `docs/superpowers/specs/2026-12-02-productos-design.md`. Referencia funcional
> original: `../DevAI_nw/APP-CafeSIGEV-Laravel/04-CLI-Clientes/RT-Clientes.md`
> (Java/JSP, traducido aquí a las convenciones Laravel ya establecidas).

## 1. Contexto

La tabla `clientes` ya existe en el esquema (migración `2026_11_27_000014`, parte
del esqueleto), sin modelo Eloquent ni controlador. A diferencia de Fincas y
Productos, `clientes` **no tiene dueño**: es un directorio compartido entre
Administrador y Vendedor, sin `vendedor_id` ni chequeo de propiedad en ninguna
acción.

El módulo cubre dos superficies distintas:

1. **CRUD administrativo** (zona `personal`: Administrador + Vendedor) — alta,
   edición y desactivación de fichas, igual que los demás catálogos.
2. **Autoservicio `/mi-perfil`** (zona `cliente`: los tres roles) — cualquier
   usuario autenticado gestiona su propia ficha de cliente, independiente de
   su rol.

Una ficha de cliente puede o no tener cuenta de usuario asociada
(`usuario_id` nullable y único): clientes "de mostrador" (creados solo desde
el CRUD administrativo, sin cuenta) conviven con clientes que se registraron
y crearon su propia ficha. El registro "Consumidor final" (`documento`
`222222222`) ya está sembrado en `DatosArranqueSeeder` como cliente de
mostrador genérico.

**Fuera de alcance** (ver §9): `enlazarUsuario()` — asociar una ficha de
mostrador preexistente a una cuenta nueva. `/mi-perfil` siempre crea una fila
nueva; nunca busca una coincidencia por documento/email con una ficha
existente.

## 2. Tabla de tipos de documento (en vez de `CHECK`)

La migración original de `clientes` valida `tipo_documento` con un `CHECK
(tipo_documento IN ('CC','CE','NIT','PP','TI'))`. Este módulo lo reemplaza por
una tabla de catálogo, más fácil de referenciar desde selects y de extender a
futuro sin tocar una constraint:

**Migración nueva A — `create_tipos_documento_table`:**

```sql
CREATE TABLE tipos_documento (
    id      INT AUTO_INCREMENT PRIMARY KEY,
    codigo  VARCHAR(10) NOT NULL UNIQUE,
    nombre  VARCHAR(40) NOT NULL
) ENGINE=InnoDB;
```

Sembrada en `DatosArranqueSeeder` (junto a categorías y tipos de etiqueta) con
las cinco filas fijas:

| codigo | nombre |
|---|---|
| CC | Cédula de ciudadanía |
| CE | Cédula de extranjería |
| NIT | NIT |
| PP | Pasaporte |
| TI | Tarjeta de identidad |

**Es un catálogo fijo, sin pantalla de administración ni permiso nuevo** — no
hay `DOC_ADMINISTRAR` ni CRUD para esta tabla. Se gestiona únicamente vía
seeder, igual de estático que el `CHECK` que reemplaza, pero ahora como FK
referenciable.

**Migración nueva B — `add_tipo_documento_id_to_clientes_table`:**

- Agrega `tipo_documento_id INT NULL` a `clientes`.
- Backfill: `UPDATE clientes SET tipo_documento_id = (SELECT id FROM
  tipos_documento WHERE codigo = clientes.tipo_documento)` (cubre el
  "Consumidor final" ya sembrado, que usa `tipo_documento = 'CC'`).
- Vuelve la columna `NOT NULL` y agrega
  `CONSTRAINT fk_clientes_tipo_documento FOREIGN KEY (tipo_documento_id)
  REFERENCES tipos_documento (id) ON DELETE RESTRICT`.
- Elimina el `CHECK ck_clientes_tipodoc` y la columna vieja `tipo_documento`.

No se edita la migración original del esqueleto (ya mergeada) — se agregan
migraciones nuevas, mismo criterio usado en Fincas/Productos sobre el
esqueleto.

`DatosArranqueSeeder` se actualiza: el insert de "Consumidor final" resuelve
`tipo_documento_id` buscando `codigo = 'CC'` en vez de escribir el string
directo.

## 3. Modelo de permisos

Ya sembrados en `RolesPermisosSeeder` (sesión de Productos):

| Permiso (ya existe) | Alcance | Asignado a |
|---|---|---|
| `CLI_CREAR` | Registrar clientes | Administrador y Vendedor |
| `CLI_EDITAR` | Modificar datos de un cliente | Administrador y Vendedor |
| `CLI_DESACTIVAR` | Desactivar un cliente | Administrador únicamente |

**Permiso nuevo:**

| Permiso (nuevo) | Alcance | Asignado a |
|---|---|---|
| `CLI_EDITAR_DOCUMENTO` | Modificar `tipo_documento_id`/`documento` de una ficha **existente** | Administrador únicamente |

`CLI_EDITAR_DOCUMENTO` solo gatea **modificar** un documento ya existente
(`update()`), no asignarlo al **crear** (`store()`): el campo es obligatorio
para dar de alta cualquier ficha, así que cualquier usuario con `CLI_CREAR`
lo escribe la primera vez sin restricción adicional.

No hay chequeo de propiedad en ninguna acción del CRUD administrativo
(`autorizarPropietario` no se usa aquí) — es un directorio compartido, no un
recurso con dueño.

## 4. CRUD administrativo (`ClienteController`, zona `personal`)

**Rutas** (mismo patrón que Fincas/Productos):

| Ruta | Método | Acción |
|---|---|---|
| `/clientes` | GET | Listar (con búsqueda, ver §6) |
| `/clientes/crear` | GET | Formulario de alta |
| `/clientes` | POST | Guardar (crear) |
| `/clientes/{cliente}/editar` | GET | Formulario de edición |
| `/clientes/{cliente}` | PUT | Actualizar |
| `/clientes/{cliente}/estado` | POST | Activar/desactivar |

**Reglas de autorización por acción:**

| Acción | Permiso base | Regla adicional |
|---|---|---|
| `index` | `requiereAlgunPermiso(['CLI_CREAR','CLI_EDITAR','CLI_DESACTIVAR'])` | — |
| `create` / `store` | `CLI_CREAR` | — |
| `edit` / `update` | `CLI_EDITAR` | `tipo_documento_id`/`documento` solo se validan/aplican si `Autorizacion::tienePermiso('CLI_EDITAR_DOCUMENTO')` |
| `toggleEstado` | `CLI_DESACTIVAR` | Aplica igual con o sin `usuario_id` vinculado |

**Campos del formulario:**

| Campo | Regla |
|---|---|
| `tipo_documento_id` | Requerido, debe existir en `tipos_documento`. Select poblado con `TipoDocumento::orderBy('id')->get()`. En `edit()`, solo editable con `CLI_EDITAR_DOCUMENTO`; sin ese permiso se muestra como texto plano (no input) |
| `documento` | Requerido, máx 20, único. Misma regla de edición que `tipo_documento_id` |
| `nombre` | Requerido, máx 120 |
| `telefono` | Opcional, máx 20 |
| `email` | Opcional, formato email, máx 120, único si tiene valor |
| `direccion` | Opcional, máx 255 |

`usuario_id` **no es un campo del formulario administrativo**: en `store()`
queda siempre `null` (cliente de mostrador). En `edit()`, si el registro
tiene `usuario_id`, se muestra una línea de solo lectura: "Cuenta vinculada:
`{email del usuario}`" (join a `usuarios.email`), sin posibilidad de editarla
ni quitarla.

**`update()` — enforcement del lado del servidor:**

```php
$datos = $request->validate([
    'nombre' => ['required', 'string', 'max:120'],
    'telefono' => ['nullable', 'string', 'max:20'],
    'email' => ['nullable', 'email', 'max:120', 'unique:clientes,email,' . $cliente->id],
    'direccion' => ['nullable', 'string', 'max:255'],
    'tipo_documento_id' => ['sometimes', 'required', 'exists:tipos_documento,id'],
    'documento' => ['sometimes', 'required', 'string', 'max:20', 'unique:clientes,documento,' . $cliente->id],
]);

if (! Autorizacion::tienePermiso('CLI_EDITAR_DOCUMENTO')) {
    unset($datos['tipo_documento_id'], $datos['documento']);
}

$cliente->update($datos);
```

Esto garantiza que, aunque alguien manipule el formulario y envíe esos dos
campos sin tener el permiso, el servidor los descarta antes del `update()`.

**Regla dura:** nunca se borra un cliente; "estado" alterna
`activo`/`inactivo`.

## 5. Autoservicio `/mi-perfil` (`PerfilClienteController`, zona `cliente`)

Un único recurso (sin `index`, como `RolPermisoController`), accesible a los
tres roles vía `middleware(['auth', 'zona:cliente'])`:

| Ruta | Nombre | Método | Acción |
|---|---|---|---|
| `/mi-perfil` | `perfil.show` | GET | `show()` — crear o editar según exista ficha propia |
| `/mi-perfil` | `perfil.store` | POST | `store()` — crear la ficha propia |
| `/mi-perfil` | `perfil.update` | PUT | `update()` — actualizar la ficha propia |

**`show()`:** busca `Cliente::where('usuario_id', Auth::id())->first()`.

- Si no existe → vista en modo "crear tu ficha": pide `tipo_documento_id`,
  `documento`, `nombre`, `telefono`, `email`, `direccion` (los seis campos).
- Si existe → vista en modo "editar": `tipo_documento_id`/`documento` se
  muestran como texto plano, **nunca editables aquí** — no hay forma de
  obtener ese permiso en `/mi-perfil`, es exclusivo del CRUD administrativo.
  Funciona igual sin importar el `estado` de la ficha (una ficha `inactivo`
  se edita sin restricción).

**`store()`:** solo si el usuario autenticado aún no tiene ficha — si ya
tiene una, `abort(409)` (no debería ocurrir vía UI, pero se valida en
servidor por si se reenvía el formulario). Crea con `usuario_id =
Auth::id()`, `estado = 'activo'`, y valida los seis campos con las mismas
reglas que `ClienteController@store`.

**`update()`:** opera solo sobre `Cliente::where('usuario_id',
Auth::id())->firstOrFail()` — implícitamente "solo tu propia fila", sin
necesidad de comparar ids explícitamente. Acepta únicamente `nombre`,
`telefono`, `email`, `direccion`; cualquier `tipo_documento_id`/`documento`/
`estado` que llegue en el request se ignora (mismo patrón de `unset()` que en
el CRUD administrativo, aunque aquí la condición es simplemente "siempre").

No hay gate de permisos en este controlador — los permisos `CLI_*` son del
CRUD administrativo. El único control de acceso es la zona `cliente` +
operar siempre sobre la fila del propio `Auth::id()`.

## 6. Búsqueda en el listado administrativo

- Elemento semántico `<search>` envolviendo un único
  `<input type="text" name="q">` + botón "Buscar" en
  `clientes/listar.blade.php`.
- `index(Request $request)`: si viene `q`, filtra con:

```php
$query->where(function ($w) use ($q) {
    $w->where('nombre', 'like', "%{$q}%")
        ->orWhere('documento', 'like', "%{$q}%")
        ->orWhere('email', 'like', "%{$q}%");
});
```

- Sin paginación (igual que Fincas/Productos) — la búsqueda ya acota el
  listado; agregar paginación sin evidencia de que el directorio la necesite
  sería anticipar un problema que no existe todavía.
- El valor de `q` se conserva en el input tras buscar (`value="{{ $q }}"`).

## 7. Modelos

```php
class TipoDocumento extends Model
{
    protected $table = 'tipos_documento';
    public $timestamps = false;
    protected $fillable = ['codigo', 'nombre'];
}

class Cliente extends Model
{
    protected $table = 'clientes';
    public $timestamps = false;
    protected $fillable = [
        'tipo_documento_id', 'documento', 'nombre', 'telefono', 'email',
        'direccion', 'usuario_id', 'estado',
    ];

    public function tipoDocumento(): BelongsTo
    {
        return $this->belongsTo(TipoDocumento::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class);
    }
}
```

## 8. Menú

En `resources/views/partials/menu.blade.php`:

```blade
@if (\App\Support\Autorizacion::tienePermiso('CLI_CREAR') || \App\Support\Autorizacion::tienePermiso('CLI_EDITAR') || \App\Support\Autorizacion::tienePermiso('CLI_DESACTIVAR'))
    <li class="nav-item"><a class="nav-link" href="{{ route('clientes.index') }}">Clientes</a></li>
@endif
```

Y un enlace "Mi perfil" visible para **cualquier usuario autenticado**, sin
condición de permiso (zona `cliente` ya cubre los tres roles):

```blade
<li class="nav-item"><a class="nav-link" href="{{ route('perfil.show') }}">Mi perfil</a></li>
```

## 9. Testing (Pest)

**`ClienteControllerTest.php`:**

- Un Vendedor con `CLI_CREAR` crea un cliente; `usuario_id` queda `null`.
- Un Vendedor con `CLI_EDITAR` (sin `CLI_EDITAR_DOCUMENTO`) edita
  `nombre`/`telefono`/`email`/`direccion`; si además envía
  `tipo_documento_id`/`documento` distintos, el registro conserva los
  originales tras el `update()`.
- Un Administrador (con `CLI_EDITAR_DOCUMENTO`) sí puede cambiar
  `tipo_documento_id` y `documento`.
- Un Administrador desactiva (`CLI_DESACTIVAR`) un cliente con y sin
  `usuario_id` vinculado — ambos casos funcionan igual.
- Un usuario sin ninguno de los tres permisos recibe 403 en `index()`.
- La búsqueda (`?q=`) filtra correctamente por nombre, documento y email por
  separado.
- `documento` y `email` duplicados son rechazados al crear; al editar, la
  validación de unicidad excluye la fila actual (puedo guardar mi propio
  email sin que falle).

**`PerfilClienteControllerTest.php`:**

- Un Cliente sin ficha ve el formulario de creación en `GET /mi-perfil`; tras
  `POST /mi-perfil` con los seis campos, la ficha queda con `usuario_id` =
  su propio id.
- Un Cliente con ficha ve el formulario de edición con
  `tipo_documento`/`documento` en texto plano.
- `PUT /mi-perfil` actualiza los cuatro campos editables; si se envían
  `tipo_documento_id`/`documento`/`estado` en el payload, se ignoran.
- Un Cliente con ficha `inactivo` igual puede editarla vía `PUT /mi-perfil`.
- Un Administrador/Vendedor que entra a `/mi-perfil` también puede
  crear/editar su propia ficha (zona `cliente` incluye los tres roles).
- `POST /mi-perfil` teniendo ya una ficha falla (409), no crea una segunda.

Ambos archivos usan `beforeEach(fn () => $this->seed())`, que corre
`DatosArranqueSeeder` y por tanto siembra `tipos_documento` y "Consumidor
final".

## 10. Fuera de alcance

- `enlazarUsuario()` — asociar una ficha de mostrador preexistente a una
  cuenta nueva por coincidencia de documento/email. `/mi-perfil` siempre
  crea una fila nueva.
- Pantalla de administración para `tipos_documento` — catálogo fijo,
  sembrado una sola vez, sin CRUD ni permiso nuevo.
- Cambio de contraseña o gestión de la cuenta de usuario desde
  `/mi-perfil` — este módulo gestiona solo la ficha de `clientes`, no
  `usuarios`.
- Restringir la edición de una ficha `inactivo` desde `/mi-perfil` — se
  decidió explícitamente que el estado de la ficha no afecta el
  autoservicio.
- Búsqueda avanzada (filtros separados por campo, rangos, exportar) — un
  solo campo de texto libre cubre el caso de uso real hoy.
- Integración con Ventas (`ventas.cliente_id`, búsqueda rápida por
  documento al vender) — se diseñará junto con el módulo de Ventas, que aún
  no existe.
