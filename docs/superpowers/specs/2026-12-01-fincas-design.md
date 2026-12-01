# 03-FIN-Fincas — CRUD de fincas con dueño por Vendedor

> Cuarto sub-proyecto de la migración a Laravel 12. El esqueleto, `01-USR-Usuarios`
> y `02-TAX-Taxonomía` ya están construidos y aprobados — ver
> `docs/superpowers/specs/2026-11-27-esqueleto-laravel-design.md`,
> `docs/superpowers/specs/2026-11-28-usr-usuarios-design.md` y
> `docs/superpowers/specs/2026-11-30-taxonomia-design.md`. Este documento cubre
> el primero de los dos módulos que reemplazan lo que originalmente se planteó
> como un único módulo "Catálogo" tras descubrir, durante el brainstorming de
> Taxonomía, que CaféSIGEV es un **marketplace** (cada usuario con rol Vendedor
> es una tienda independiente) y no un negocio único. El segundo módulo,
> `04-PRO-Productos` (con subida de imágenes a Cloudflare R2), depende de que
> este exista y se diseña aparte.

## 1. Contexto

La tabla `fincas` ya existe en el esquema (migración `2026_11_27_000010`), sin
modelo Eloquent ni controlador. `fincas.usuario_id` es hoy una FK opcional a
`usuarios`; con el modelo de marketplace, pasa a ser **obligatoria**: cada
finca es el origen de café de una tienda (Vendedor) específica, no un dato
administrativo genérico.

## 2. Modelo de permisos (decisión de diseño clave)

El proyecto tiene una regla explícita (comentario `RN-USR-007` en
`RolPermisoController`): la autorización se decide **por permiso**, nunca
comparando el nombre o el id del rol, salvo las dos excepciones ya sancionadas
(`ZonaAcceso`, y el candado de `ROL_ADMINISTRAR` sobre el rol Administrador).
Este módulo introduce el primer caso de "el dueño puede, cualquier otro
necesita un permiso adicional" — y ya existe precedente de esta forma exacta
de resolverlo sin tocar roles: `VTA_CONSULTAR_PROPIAS` (Vendedor, solo las
suyas) vs. `VTA_CONSULTAR_TODAS` (alcance ampliado). Se sigue ese mismo
patrón:

| Permiso | Alcance | Asignado a |
|---|---|---|
| `FIN_ADMINISTRAR` (ya existe) | Crear/editar/desactivar **las fincas propias** | Administrador y Vendedor |
| `FIN_VER_TODAS` (nuevo) | Ver/editar/desactivar **las fincas de cualquier Vendedor** | Administrador únicamente |

`RolesPermisosSeeder` se actualiza: se agrega el permiso `FIN_VER_TODAS`
(módulo "Fincas"), se asigna a Vendedor el permiso `FIN_ADMINISTRAR` (ya
existía, solo lo tenía Administrador), y Administrador recibe `FIN_VER_TODAS`
automáticamente por la regla ya existente del seeder ("todos los permisos
excepto los tres exclusivos de Cliente").

**Chequeo de propiedad (nuevo, reutilizable):** ningún código compara rol. La
regla es: si el usuario autenticado es el dueño de la fila (`finca.usuario_id
=== Auth::id()`), puede operar con solo `FIN_ADMINISTRAR`; si no es el dueño,
se exige además `FIN_VER_TODAS`. Como esta forma se repetirá en
`04-PRO-Productos`, se sube a la clase base `App\Http\Controllers\Controller`
junto con `requierePermiso()` (hoy duplicado literalmente en
`UsuarioController`, `CategoriaController`, `TipoEtiquetaController` y
`EtiquetaController` — este módulo aprovecha para dejar de duplicarlo):

```php
// app/Http/Controllers/Controller.php
abstract class Controller
{
    protected function requierePermiso(string $codigo): void
    {
        abort_unless(Autorizacion::tienePermiso($codigo), 403);
    }

    protected function autorizarPropietario(int $usuarioIdPropietario, string $permisoVerTodos): void
    {
        if (Auth::id() === $usuarioIdPropietario) {
            return;
        }
        abort_unless(Autorizacion::tienePermiso($permisoVerTodos), 403);
    }
}
```

Los cuatro controladores existentes que ya tienen su propio `requierePermiso()`
privado se simplifican para usar el de la clase base (eliminando la
duplicación), sin cambiar su comportamiento ni sus tests.

## 3. CRUD de fincas (zona `personal`: Administrador + Vendedor)

**Rutas:**

| Ruta | Método | Acción |
|---|---|---|
| `/fincas` | GET | Listar — Vendedor ve solo las propias; Administrador ve todas |
| `/fincas/crear` | GET | Formulario de alta |
| `/fincas` | POST | Guardar (crear) |
| `/fincas/{finca}/editar` | GET | Formulario de edición |
| `/fincas/{finca}` | PUT | Actualizar |
| `/fincas/{finca}/estado` | POST | Activar/desactivar |

**Protección (tres capas):**
1. Middleware `zona:personal` (ya existe) — filtro grueso: Administrador o Vendedor.
2. `requierePermiso('FIN_ADMINISTRAR')` — permiso base.
3. `autorizarPropietario($finca->usuario_id, 'FIN_VER_TODAS')` en `edit`/`update`/`toggleEstado` (no aplica a `index`/`create`/`store`, que no operan sobre una fila ajena).

**Campos del formulario:** `nombre` (único, máx 120), `latitud` (decimal,
-90..90), `longitud` (decimal, -180..180). `usuario_id` **no es un campo del
formulario**: en `store()` se fuerza siempre a `Auth::id()` — ningún
Vendedor puede crear una finca a nombre de otro, y (decisión de diseño) el
Administrador tampoco crea fincas a nombre de un Vendedor; solo puede
editar/desactivar las que ya existen.

**Listado (`index`):** si el usuario tiene `FIN_VER_TODAS`, ve todas las
fincas (de cualquier Vendedor); si no, ve solo `Finca::where('usuario_id',
Auth::id())`.

**Regla dura:** nunca se borra una finca (la tabla `productos`, cuando exista
en `04-PRO-Productos`, referenciará `finca_id` con `ON DELETE RESTRICT`); la
acción de "estado" alterna `activo`/`inactivo`.

## 4. Migración de esquema

`fincas.usuario_id` pasa de `INT NULL` a `INT NOT NULL`. La tabla está vacía
hoy (no se sembró ninguna finca en `DatosArranqueSeeder`), así que no hay
datos que migrar ni riesgo de romper filas existentes.

## 5. Modelo `Finca`

```php
class Finca extends Model
{
    protected $table = 'fincas';
    public $timestamps = false;
    protected $fillable = ['nombre', 'latitud', 'longitud', 'usuario_id', 'estado'];

    public function vendedor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }
}
```

## 6. Testing (Pest)

- Un Vendedor crea una finca (queda asignada a sí mismo aunque no exista un
  campo para elegir dueño), la ve en su listado, la edita, la desactiva.
- Un segundo Vendedor **no puede** ver/editar/actualizar/desactivar la finca
  del primero (403), aunque use un id válido.
- Un Administrador **sí puede** editar/desactivar la finca de un Vendedor que
  no es él (gracias a `FIN_VER_TODAS`), y su listado muestra fincas de varios
  Vendedores.
- Un Cliente no puede acceder a ninguna ruta de `/fincas` (zona `personal` lo
  excluye).
- Nombre duplicado falla validación.
- Latitud/longitud fuera de rango fallan validación en la app (antes de
  llegar al `CHECK` de la base de datos).

## 7. Fuera de alcance

- `productos` — modelo, controlador, migración de `vendedor_id`, selección de
  finca propia, etiquetas y subida de imágenes a R2: todo esto es
  `04-PRO-Productos`, que depende de que `Finca` ya exista.
- Que el Administrador cree una finca a nombre de un Vendedor — decidido
  explícitamente en contra (§3): la creación es autoservicio puro.
- Reasignar la finca a otro Vendedor tras creada — no hay caso de uso para
  esto en el RT actual; `usuario_id` es efectivamente inmutable después de
  `store()`.
