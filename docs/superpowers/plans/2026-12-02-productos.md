# 04-PRO-Productos Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Build a CRUD for `Producto`, owned by the Vendedor who registers it (mirroring `Finca`), with category/finca selection, a código auto-suggestion, Cloudflare-R2 image upload, and etiqueta tagging that respects each `TipoEtiqueta`'s `seleccion_multiple` flag.

**Architecture:** One `ProductoController`, gated by `zona:personal` at the route level, three granular base permissions (`PRO_CREAR`/`PRO_EDITAR`/`PRO_DESACTIVAR`) instead of Fincas' single `FIN_ADMINISTRAR`, a new `PRO_VER_TODAS` row-level permission reusing the already-hoisted `autorizarPropietario()` helper, and a new `requiereAlgunPermiso()` helper on the base `Controller` for the index's "any one of three" gate. `productos.vendedor_id` is added as `NOT NULL` (table is empty, no backfill). Images go to a new `r2` filesystem disk (S3-compatible); etiqueta assignment uses the existing `producto_etiquetas` pivot table.

**Tech Stack:** Laravel 12, Eloquent, Blade + Bootstrap 5, Pest, `league/flysystem-aws-s3-v3` (new dependency for the `s3`-driver `r2` disk).

**Spec:** `docs/superpowers/specs/2026-12-02-productos-design.md`

---

### Task 1: Permission seeding — `PRO_VER_TODAS` and Vendedor gets `PRO_CREAR`/`PRO_EDITAR`/`PRO_DESACTIVAR`

**Files:**
- Modify: `database/seeders/RolesPermisosSeeder.php`
- Modify: `tests/Feature/SeedersTest.php`
- Modify: `tests/Feature/LoginTest.php`
- Modify: `tests/Feature/UsuarioModelTest.php`

- [ ] **Step 1: Update the test expectations first (red)**

In `tests/Feature/SeedersTest.php`, update the counts (31 total permisos; Administrador 28; Vendedor 12; Cliente unchanged at 3), and rename the test:

```php
test('seeding creates 3 roles, 31 permisos and the admin user with a working password', function () {
    $this->seed();

    expect(DB::table('roles')->count())->toBe(3);
    expect(DB::table('permisos')->count())->toBe(31);
    expect(DB::table('rol_permisos')->where('rol_id', 1)->count())->toBe(28);
    expect(DB::table('rol_permisos')->where('rol_id', 2)->count())->toBe(12);
    expect(DB::table('rol_permisos')->where('rol_id', 3)->count())->toBe(3);

    $admin = Usuario::where('email', 'admin@cafesigev.com')->first();
    expect($admin)->not->toBeNull();
    expect(Hash::check('CafeSigev2026!', $admin->password_hash))->toBeTrue();
    expect($admin->estado)->toBe('activo');
});
```

In `tests/Feature/LoginTest.php`, find `expect(session('permisos'))->toHaveCount(27);` and change it to:

```php
    expect(session('permisos'))->toHaveCount(28);
```

In `tests/Feature/UsuarioModelTest.php`, find `expect($admin->rol->permisos()->pluck('codigo'))->toHaveCount(27);` and change it to:

```php
    expect($admin->rol->permisos()->pluck('codigo'))->toHaveCount(28);
```

- [ ] **Step 2: Run tests to verify they fail**

```bash
php artisan test tests/Feature/SeedersTest.php tests/Feature/LoginTest.php tests/Feature/UsuarioModelTest.php
```

Expected: FAIL — the seeder still produces the old counts (30/27/9/3).

- [ ] **Step 3: Update the seeder**

In `database/seeders/RolesPermisosSeeder.php`, add a new entry right after the existing `PRO_VER_COSTOS` line:

```php
            ['codigo' => 'PRO_VER_COSTOS',        'modulo' => 'Productos',   'descripcion' => 'Ver el precio de compra y los márgenes'],
            ['codigo' => 'PRO_VER_TODAS',         'modulo' => 'Productos',   'descripcion' => 'Ver, editar y desactivar los productos de cualquier Vendedor'],
```

Then update the `$codigosVendedor` array to add the three new codes:

```php
        $codigosVendedor = ['PRO_CREAR', 'PRO_EDITAR', 'PRO_DESACTIVAR', 'PRO_VER_COSTOS', 'CLI_CREAR', 'CLI_EDITAR',
            'INV_CONSULTAR', 'FIN_ADMINISTRAR', 'VTA_REGISTRAR', 'VTA_CONSULTAR_PROPIAS', 'VTA_REIMPRIMIR', 'MSG_ATENDER'];
```

Administrador receives `PRO_VER_TODAS` automatically through the existing `$idsAdmin` rule — no other change needed.

- [ ] **Step 4: Run tests to verify they pass**

```bash
php artisan test tests/Feature/SeedersTest.php tests/Feature/LoginTest.php tests/Feature/UsuarioModelTest.php
```

Expected: PASS (all 3 files).

- [ ] **Step 5: Run the full suite**

```bash
php artisan test
```

Expected: all 54 existing tests still pass.

- [ ] **Step 6: Commit**

```bash
git add database/seeders/RolesPermisosSeeder.php tests/Feature/SeedersTest.php tests/Feature/LoginTest.php tests/Feature/UsuarioModelTest.php
git commit -m "feat(pro): seed PRO_VER_TODAS and grant Vendedor product-management permisos"
```

---

### Task 2: Migration — `productos.vendedor_id`

**Files:**
- Create: `database/migrations/2026_12_02_000001_add_vendedor_id_to_productos_table.php`

- [ ] **Step 1: Write the migration**

```php
<?php
// database/migrations/2026_12_02_000001_add_vendedor_id_to_productos_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<SQL
            ALTER TABLE productos
                ADD COLUMN vendedor_id INT NOT NULL AFTER finca_id,
                ADD CONSTRAINT fk_productos_vendedor FOREIGN KEY (vendedor_id) REFERENCES usuarios (id) ON DELETE RESTRICT,
                ADD INDEX idx_productos_vendedor (vendedor_id);
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<SQL
            ALTER TABLE productos
                DROP FOREIGN KEY fk_productos_vendedor,
                DROP INDEX idx_productos_vendedor,
                DROP COLUMN vendedor_id;
        SQL);
    }
};
```

- [ ] **Step 2: Run the migration**

```bash
php artisan migrate
```

Expected: succeeds — `productos` is empty in every environment so far, so adding a `NOT NULL` column with no default is safe.

- [ ] **Step 3: Run the full suite**

```bash
php artisan test
```

Expected: 54 passed (no test currently touches `productos`; Pest's `RefreshDatabase` re-runs every migration for the test database).

- [ ] **Step 4: Commit**

```bash
git add database/migrations/2026_12_02_000001_add_vendedor_id_to_productos_table.php
git commit -m "feat(pro): add vendedor_id to productos"
```

---

### Task 3: `requiereAlgunPermiso()` on the base `Controller`

**Files:**
- Modify: `app/Http/Controllers/Controller.php`

This is a pure addition (no removal, no existing behavior changed) — the 54-test suite is the regression safety net. This method has no caller yet; Task 4 is its first consumer, same way `autorizarPropietario()` had no caller until Fincas' Task 4.

- [ ] **Step 1: Add the method**

Current file:

```php
<?php

namespace App\Http\Controllers;

use App\Support\Autorizacion;
use Illuminate\Support\Facades\Auth;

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

Add a third method after `autorizarPropietario()`, right before the closing `}`:

```php
    protected function requiereAlgunPermiso(array $codigos): void
    {
        $tienePermiso = collect($codigos)->contains(fn (string $codigo) => Autorizacion::tienePermiso($codigo));

        abort_unless($tienePermiso, 403);
    }
```

- [ ] **Step 2: Run the full suite**

```bash
php artisan test
```

Expected: all 54 tests still pass, unchanged.

- [ ] **Step 3: Commit**

```bash
git add app/Http/Controllers/Controller.php
git commit -m "feat: add requiereAlgunPermiso() helper to base Controller"
```

---

### Task 4: `Producto` model + core CRUD (no imagen, no etiquetas yet)

**Files:**
- Create: `app/Models/Producto.php`
- Create: `app/Http/Controllers/ProductoController.php`
- Create: `resources/views/productos/listar.blade.php`
- Create: `resources/views/productos/formulario.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/ProductoControllerTest.php`

This task covers every field except `imagen` (Task 6) and `etiquetas` (Task 7) — those two extend the same controller/views/tests in later tasks.

- [ ] **Step 1: Write the failing tests**

```php
<?php
// tests/Feature/ProductoControllerTest.php

use App\Models\Finca;
use App\Models\Producto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    $this->categoriaId = DB::table('categorias')->where('nombre', 'Café en grano')->value('id');
});

function crearVendedor(string $email): Usuario
{
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor ' . $email, 'email' => $email,
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);

    return Usuario::where('email', $email)->first();
}

function datosProducto(int $categoriaId, array $overrides = []): array
{
    return array_merge([
        'codigo' => 'CAF-100',
        'nombre' => 'Café Especial',
        'descripcion' => 'Lote de prueba',
        'categoria_id' => $categoriaId,
        'finca_id' => '',
        'precio_compra' => 10000,
        'precio_venta' => 15000,
        'porcentaje_iva' => 19,
        'unidad_medida' => 'LB',
        'cantidad_disponible' => 50,
        'cantidad_minima' => 5,
    ], $overrides);
}

test('a Vendedor can create, list, edit, and deactivate their own producto', function () {
    crearVendedor('vendedor.uno@cafesigev.com');
    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);
    $vendedor = Usuario::where('email', 'vendedor.uno@cafesigev.com')->first();

    $this->get('/productos')->assertOk();

    $this->post('/productos', datosProducto($this->categoriaId))->assertRedirect('/productos');

    $creado = Producto::where('codigo', 'CAF-100')->first();
    expect($creado)->not->toBeNull();
    expect($creado->vendedor_id)->toBe($vendedor->id);
    expect($creado->estado)->toBe('activo');

    $this->get("/productos/{$creado->id}/editar")->assertOk();

    $this->put("/productos/{$creado->id}", datosProducto($this->categoriaId, ['nombre' => 'Café Especial Reserva']))
        ->assertRedirect('/productos');
    expect($creado->refresh()->nombre)->toBe('Café Especial Reserva');

    $this->post("/productos/{$creado->id}/estado")->assertRedirect('/productos');
    expect($creado->refresh()->estado)->toBe('inactivo');
});

test('a second Vendedor cannot view, edit, update, or deactivate another Vendedors producto', function () {
    $vendedorUno = crearVendedor('vendedor.uno@cafesigev.com');
    DB::table('productos')->insert(datosProducto($this->categoriaId, [
        'codigo' => 'CAF-200', 'nombre' => 'Producto Ajeno', 'vendedor_id' => $vendedorUno->id,
        'finca_id' => null, 'estado' => 'activo',
    ]));
    $productoAjeno = Producto::where('codigo', 'CAF-200')->first();

    crearVendedor('vendedor.dos@cafesigev.com');
    $this->post('/login', ['email' => 'vendedor.dos@cafesigev.com', 'password' => 'Vendedor2026!']);

    $this->get("/productos/{$productoAjeno->id}/editar")->assertForbidden();
    $this->put("/productos/{$productoAjeno->id}", datosProducto($this->categoriaId))->assertForbidden();
    $this->post("/productos/{$productoAjeno->id}/estado")->assertForbidden();

    $this->get('/productos')->assertOk()->assertDontSee('Producto Ajeno');
});

test('an Administrador can edit and deactivate any Vendedors producto, and sees all of them in the list', function () {
    $vendedorUno = crearVendedor('vendedor.uno@cafesigev.com');
    DB::table('productos')->insert(datosProducto($this->categoriaId, [
        'codigo' => 'CAF-300', 'nombre' => 'Producto Ajeno', 'vendedor_id' => $vendedorUno->id,
        'finca_id' => null, 'estado' => 'activo',
    ]));
    $productoAjeno = Producto::where('codigo', 'CAF-300')->first();

    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $this->get('/productos')->assertOk()->assertSee('Producto Ajeno');

    $this->put("/productos/{$productoAjeno->id}", datosProducto($this->categoriaId, ['nombre' => 'Producto Renombrado']))
        ->assertRedirect('/productos');
    expect($productoAjeno->refresh()->nombre)->toBe('Producto Renombrado');

    $this->post("/productos/{$productoAjeno->id}/estado")->assertRedirect('/productos');
    expect($productoAjeno->refresh()->estado)->toBe('inactivo');
});

test('a Cliente cannot reach any productos route', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Cliente Uno', 'email' => 'cliente.uno@cafesigev.com',
        'password_hash' => bcrypt('Cliente2026!'), 'rol_id' => 3, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'cliente.uno@cafesigev.com', 'password' => 'Cliente2026!']);

    $this->get('/productos')->assertForbidden();
    $this->get('/productos/crear')->assertForbidden();
});

test('a Vendedor cannot assign a finca that belongs to another Vendedor', function () {
    $vendedorUno = crearVendedor('vendedor.uno@cafesigev.com');
    DB::table('fincas')->insert([
        'nombre' => 'Finca Ajena', 'latitud' => 4.0, 'longitud' => -74.0,
        'usuario_id' => $vendedorUno->id, 'estado' => 'activo',
    ]);
    $fincaAjena = Finca::where('nombre', 'Finca Ajena')->first();

    crearVendedor('vendedor.dos@cafesigev.com');
    $this->post('/login', ['email' => 'vendedor.dos@cafesigev.com', 'password' => 'Vendedor2026!']);

    $response = $this->post('/productos', datosProducto($this->categoriaId, ['finca_id' => $fincaAjena->id]));

    $response->assertSessionHasErrors('finca_id');
});

test('an inactive or nonexistent categoria fails validation', function () {
    crearVendedor('vendedor.uno@cafesigev.com');
    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    DB::table('categorias')->insert(['nombre' => 'Inactiva', 'estado' => 'inactivo']);
    $categoriaInactivaId = DB::table('categorias')->where('nombre', 'Inactiva')->value('id');

    $response = $this->post('/productos', datosProducto($categoriaInactivaId));

    $response->assertSessionHasErrors('categoria_id');
});

test('creating a producto with a duplicate codigo fails validation', function () {
    $vendedor = crearVendedor('vendedor.uno@cafesigev.com');
    DB::table('productos')->insert(datosProducto($this->categoriaId, [
        'codigo' => 'CAF-400', 'nombre' => 'Original', 'vendedor_id' => $vendedor->id,
        'finca_id' => null, 'estado' => 'activo',
    ]));
    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $response = $this->post('/productos', datosProducto($this->categoriaId, ['codigo' => 'CAF-400']));

    $response->assertSessionHasErrors('codigo');
});

test('a precio_venta lower than precio_compra fails validation', function () {
    crearVendedor('vendedor.uno@cafesigev.com');
    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $response = $this->post('/productos', datosProducto($this->categoriaId, [
        'precio_compra' => 20000, 'precio_venta' => 15000,
    ]));

    $response->assertSessionHasErrors('precio_venta');
});

test('an invalid porcentaje_iva or unidad_medida fails validation', function () {
    crearVendedor('vendedor.uno@cafesigev.com');
    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $response = $this->post('/productos', datosProducto($this->categoriaId, [
        'porcentaje_iva' => 7, 'unidad_medida' => 'TONELADA',
    ]));

    $response->assertSessionHasErrors(['porcentaje_iva', 'unidad_medida']);
});
```

- [ ] **Step 2: Run tests to verify they fail**

```bash
php artisan test tests/Feature/ProductoControllerTest.php
```

Expected: FAIL — `/productos` management routes and `App\Models\Producto` don't exist yet.

- [ ] **Step 3: `Producto` model**

```php
<?php
// app/Models/Producto.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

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
        return $this->belongsToMany(Etiqueta::class, 'producto_etiquetas', 'producto_id', 'etiqueta_id');
    }
}
```

- [ ] **Step 4: Replace the placeholder route and add the `productos` group**

In `routes/web.php`, remove this line:

```php
// Ruta de prueba de zona — provisional, se reemplaza cuando aterrice
// 03-PRO-Productos.
Route::get('/productos', fn () => 'Zona personal: OK')->middleware(['auth', 'zona:personal']);
```

Add the import:

```php
use App\Http\Controllers\ProductoController;
```

And add a new route group, right after the existing `fincas` group (inside the same `zona:personal` middleware block, or as its own adjacent block — use a separate block to keep it readable):

```php
Route::middleware(['auth', 'zona:personal'])->group(function () {
    Route::get('/productos', [ProductoController::class, 'index'])->name('productos.index');
    Route::get('/productos/crear', [ProductoController::class, 'create'])->name('productos.create');
    Route::post('/productos', [ProductoController::class, 'store'])->name('productos.store');
    Route::get('/productos/{producto}/editar', [ProductoController::class, 'edit'])->name('productos.edit');
    Route::put('/productos/{producto}', [ProductoController::class, 'update'])->name('productos.update');
    Route::post('/productos/{producto}/estado', [ProductoController::class, 'toggleEstado'])->name('productos.estado');
});
```

- [ ] **Step 5: `ProductoController`**

```php
<?php
// app/Http/Controllers/ProductoController.php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Finca;
use App\Models\Producto;
use App\Support\Autorizacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductoController extends Controller
{
    private const UNIDADES_MEDIDA = ['UND', 'LB', 'KG', 'GR', 'BOLSA'];
    private const PORCENTAJES_IVA = [0, 5, 19];

    public function index(): View
    {
        $this->requiereAlgunPermiso(['PRO_CREAR', 'PRO_EDITAR', 'PRO_DESACTIVAR']);

        $query = Producto::with(['categoria', 'finca', 'vendedor'])->orderBy('nombre');

        $productos = Autorizacion::tienePermiso('PRO_VER_TODAS')
            ? $query->get()
            : $query->where('vendedor_id', Auth::id())->get();

        return view('productos.listar', ['productos' => $productos]);
    }

    public function create(): View
    {
        $this->requierePermiso('PRO_CREAR');

        return view('productos.formulario', [
            'producto' => null,
            'categorias' => Categoria::where('estado', 'activo')->orderBy('nombre')->get(),
            'fincas' => $this->fincasDisponibles(),
            'unidadesMedida' => self::UNIDADES_MEDIDA,
            'porcentajesIva' => self::PORCENTAJES_IVA,
            'sugerenciasCodigo' => $this->calcularSugerenciasCodigo(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->requierePermiso('PRO_CREAR');

        $datos = $this->validarDatos($request);

        Producto::create($datos + [
            'vendedor_id' => Auth::id(),
            'estado' => 'activo',
        ]);

        return redirect()->route('productos.index')->with('exito', 'Producto creado.');
    }

    public function edit(Producto $producto): View
    {
        $this->requierePermiso('PRO_EDITAR');
        $this->autorizarPropietario($producto->vendedor_id, 'PRO_VER_TODAS');

        return view('productos.formulario', [
            'producto' => $producto,
            'categorias' => Categoria::where('estado', 'activo')->orderBy('nombre')->get(),
            'fincas' => $this->fincasDisponibles(),
            'unidadesMedida' => self::UNIDADES_MEDIDA,
            'porcentajesIva' => self::PORCENTAJES_IVA,
            'sugerenciasCodigo' => [],
        ]);
    }

    public function update(Request $request, Producto $producto): RedirectResponse
    {
        $this->requierePermiso('PRO_EDITAR');
        $this->autorizarPropietario($producto->vendedor_id, 'PRO_VER_TODAS');

        $datos = $this->validarDatos($request, $producto);

        $producto->update($datos);

        return redirect()->route('productos.index')->with('exito', 'Producto actualizado.');
    }

    public function toggleEstado(Producto $producto): RedirectResponse
    {
        $this->requierePermiso('PRO_DESACTIVAR');
        $this->autorizarPropietario($producto->vendedor_id, 'PRO_VER_TODAS');

        $producto->update([
            'estado' => $producto->estado === 'activo' ? 'inactivo' : 'activo',
        ]);

        return redirect()->route('productos.index')->with('exito', 'Estado actualizado.');
    }

    private function fincasDisponibles()
    {
        $query = Finca::where('estado', 'activo');

        if (! Autorizacion::tienePermiso('FIN_VER_TODAS')) {
            $query->where('usuario_id', Auth::id());
        }

        return $query->orderBy('nombre')->get();
    }

    private function validarDatos(Request $request, ?Producto $producto = null): array
    {
        $validator = Validator::make($request->all(), [
            'codigo' => ['required', 'string', 'max:30', Rule::unique('productos', 'codigo')->ignore($producto?->id)],
            'nombre' => ['required', 'string', 'max:120'],
            'descripcion' => ['nullable', 'string', 'max:500'],
            'categoria_id' => ['required', 'integer', Rule::exists('categorias', 'id')->where('estado', 'activo')],
            'finca_id' => ['nullable', 'integer', 'exists:fincas,id'],
            'precio_compra' => ['required', 'numeric', 'min:0'],
            'precio_venta' => ['required', 'numeric', 'min:0'],
            'porcentaje_iva' => ['required', 'numeric', Rule::in(self::PORCENTAJES_IVA)],
            'unidad_medida' => ['required', 'string', Rule::in(self::UNIDADES_MEDIDA)],
            'cantidad_disponible' => ['required', 'integer', 'min:0'],
            'cantidad_minima' => ['required', 'integer', 'min:0'],
        ]);

        $validator->after(function ($validator) use ($request) {
            if ($request->filled('finca_id')) {
                $finca = Finca::find($request->input('finca_id'));

                if ($finca && $finca->usuario_id !== Auth::id() && ! Autorizacion::tienePermiso('FIN_VER_TODAS')) {
                    $validator->errors()->add('finca_id', 'La finca seleccionada no te pertenece.');
                }
            }

            if ($request->filled('precio_compra') && $request->filled('precio_venta')
                && (float) $request->input('precio_venta') < (float) $request->input('precio_compra')) {
                $validator->errors()->add('precio_venta', 'El precio de venta debe ser mayor o igual al precio de compra.');
            }
        });

        return $validator->validate();
    }

    private function calcularSugerenciasCodigo(): array
    {
        return Categoria::where('estado', 'activo')->orderBy('nombre')->get()
            ->mapWithKeys(function (Categoria $categoria) {
                $sinEspacios = str_replace(' ', '', Str::ascii($categoria->nombre));
                $prefijo = Str::upper(Str::substr($sinEspacios, 0, 3));
                $siguiente = Producto::where('codigo', 'like', $prefijo . '-%')->count() + 1;

                return [$categoria->id => sprintf('%s-%03d', $prefijo, $siguiente)];
            })
            ->toArray();
    }
}
```

- [ ] **Step 6: `productos/listar.blade.php`**

```blade
{{-- resources/views/productos/listar.blade.php --}}
@extends('layouts.app')

@section('titulo', 'Productos')

@section('contenido')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">Productos</h1>
        @if (\App\Support\Autorizacion::tienePermiso('PRO_CREAR'))
            <a href="{{ route('productos.create') }}" class="btn btn-primary btn-sm">Nuevo producto</a>
        @endif
    </div>

    @if (session('exito'))
        <div class="alert alert-success">{{ session('exito') }}</div>
    @endif

    <table class="table table-striped">
        <thead>
            <tr>
                <th>Código</th>
                <th>Nombre</th>
                <th>Categoría</th>
                <th>Finca</th>
                <th>Vendedor</th>
                @if (\App\Support\Autorizacion::tienePermiso('PRO_VER_COSTOS'))
                    <th>Precio compra</th>
                @endif
                <th>Precio venta</th>
                <th>Estado</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($productos as $producto)
                <tr>
                    <td>{{ $producto->codigo }}</td>
                    <td>{{ $producto->nombre }}</td>
                    <td>{{ $producto->categoria->nombre }}</td>
                    <td>{{ $producto->finca?->nombre ?? '—' }}</td>
                    <td>{{ $producto->vendedor->nombre }}</td>
                    @if (\App\Support\Autorizacion::tienePermiso('PRO_VER_COSTOS'))
                        <td>{{ $producto->precio_compra }}</td>
                    @endif
                    <td>{{ $producto->precio_venta }}</td>
                    <td>{{ $producto->estado }}</td>
                    <td class="text-end">
                        @if (\App\Support\Autorizacion::tienePermiso('PRO_EDITAR'))
                            <a href="{{ route('productos.edit', $producto) }}" class="btn btn-outline-secondary btn-sm">Editar</a>
                        @endif
                        @if (\App\Support\Autorizacion::tienePermiso('PRO_DESACTIVAR'))
                            <form method="POST" action="{{ route('productos.estado', $producto) }}" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-outline-danger btn-sm">
                                    {{ $producto->estado === 'activo' ? 'Desactivar' : 'Activar' }}
                                </button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endsection
```

- [ ] **Step 7: `productos/formulario.blade.php`**

```blade
{{-- resources/views/productos/formulario.blade.php --}}
@extends('layouts.app')

@section('titulo', $producto ? 'Editar producto' : 'Nuevo producto')

@section('contenido')
    <h1 class="h4 mb-3">{{ $producto ? 'Editar producto' : 'Nuevo producto' }}</h1>

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ $producto ? route('productos.update', $producto) : route('productos.store') }}" style="max-width: 40rem;">
        @csrf
        @if ($producto)
            @method('PUT')
        @endif

        <div class="mb-3">
            <label for="categoria_id" class="form-label">Categoría</label>
            <select name="categoria_id" id="categoria_id" class="form-select" required>
                <option value="">Seleccione…</option>
                @foreach ($categorias as $categoria)
                    <option value="{{ $categoria->id }}" @selected(old('categoria_id', $producto->categoria_id ?? '') == $categoria->id)>
                        {{ $categoria->nombre }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="mb-3">
            <label for="codigo" class="form-label">Código</label>
            <input type="text" name="codigo" id="codigo" class="form-control" maxlength="30" required
                value="{{ old('codigo', $producto->codigo ?? '') }}"
                data-sugerido="{{ old('codigo', $producto->codigo ?? '') }}">
        </div>

        <div class="mb-3">
            <label for="nombre" class="form-label">Nombre</label>
            <input type="text" name="nombre" id="nombre" class="form-control" maxlength="120" required
                value="{{ old('nombre', $producto->nombre ?? '') }}">
        </div>

        <div class="mb-3">
            <label for="descripcion" class="form-label">Descripción</label>
            <textarea name="descripcion" id="descripcion" class="form-control" maxlength="500">{{ old('descripcion', $producto->descripcion ?? '') }}</textarea>
        </div>

        <div class="mb-3">
            <label for="finca_id" class="form-label">Finca</label>
            <select name="finca_id" id="finca_id" class="form-select">
                <option value="">Ninguna</option>
                @foreach ($fincas as $finca)
                    <option value="{{ $finca->id }}" @selected(old('finca_id', $producto->finca_id ?? '') == $finca->id)>
                        {{ $finca->nombre }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="mb-3">
            <label for="precio_compra" class="form-label">Precio de compra</label>
            <input type="number" step="0.01" name="precio_compra" id="precio_compra" class="form-control" min="0" required
                value="{{ old('precio_compra', $producto->precio_compra ?? '') }}">
        </div>

        <div class="mb-3">
            <label for="precio_venta" class="form-label">Precio de venta</label>
            <input type="number" step="0.01" name="precio_venta" id="precio_venta" class="form-control" min="0" required
                value="{{ old('precio_venta', $producto->precio_venta ?? '') }}">
        </div>

        <div class="mb-3">
            <label for="porcentaje_iva" class="form-label">IVA</label>
            <select name="porcentaje_iva" id="porcentaje_iva" class="form-select" required>
                @foreach ($porcentajesIva as $porcentaje)
                    <option value="{{ $porcentaje }}" @selected((float) old('porcentaje_iva', $producto->porcentaje_iva ?? 19) === (float) $porcentaje)>
                        {{ $porcentaje }}%
                    </option>
                @endforeach
            </select>
        </div>

        <div class="mb-3">
            <label for="unidad_medida" class="form-label">Unidad de medida</label>
            <select name="unidad_medida" id="unidad_medida" class="form-select" required>
                @foreach ($unidadesMedida as $unidad)
                    <option value="{{ $unidad }}" @selected(old('unidad_medida', $producto->unidad_medida ?? 'UND') === $unidad)>
                        {{ $unidad }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="mb-3">
            <label for="cantidad_disponible" class="form-label">Cantidad disponible</label>
            <input type="number" name="cantidad_disponible" id="cantidad_disponible" class="form-control" min="0" required
                value="{{ old('cantidad_disponible', $producto->cantidad_disponible ?? 0) }}">
        </div>

        <div class="mb-3">
            <label for="cantidad_minima" class="form-label">Cantidad mínima</label>
            <input type="number" name="cantidad_minima" id="cantidad_minima" class="form-control" min="0" required
                value="{{ old('cantidad_minima', $producto->cantidad_minima ?? 0) }}">
        </div>

        <button type="submit" class="btn btn-primary">Guardar</button>
        <a href="{{ route('productos.index') }}" class="btn btn-outline-secondary">Cancelar</a>
    </form>

    @if (! empty($sugerenciasCodigo))
        <script>
            const sugerenciasCodigo = @json($sugerenciasCodigo);
            document.getElementById('categoria_id').addEventListener('change', function () {
                const campoCodigo = document.getElementById('codigo');
                if (campoCodigo.value === (campoCodigo.dataset.sugerido || '')) {
                    const nuevaSugerencia = sugerenciasCodigo[this.value] || '';
                    campoCodigo.value = nuevaSugerencia;
                    campoCodigo.dataset.sugerido = nuevaSugerencia;
                }
            });
        </script>
    @endif
@endsection
```

- [ ] **Step 8: Run tests to verify they pass**

```bash
php artisan test tests/Feature/ProductoControllerTest.php
```

Expected: PASS (9 tests).

- [ ] **Step 9: Run the full suite**

```bash
php artisan test
```

Expected: 63 total (54 existing + 9 new).

- [ ] **Step 10: Commit**

```bash
git add app/Models/Producto.php app/Http/Controllers/ProductoController.php resources/views/productos routes/web.php tests/Feature/ProductoControllerTest.php
git commit -m "feat(pro): add Producto CRUD scoped to its owning Vendedor"
```

---

### Task 5: Cloudflare R2 filesystem disk

**Files:**
- Modify: `composer.json` / `composer.lock` (new dependency)
- Modify: `config/filesystems.php`
- Modify: `.env.example`
- Test: `tests/Feature/FilesystemR2ConfigTest.php`

- [ ] **Step 1: Install the S3-compatible Flysystem adapter**

```bash
composer require league/flysystem-aws-s3-v3
```

Expected: `composer.json` and `composer.lock` both update; the package is required for Laravel's `s3` filesystem driver to work with any real disk (R2 is S3-compatible). It is **not** required for tests, since `Storage::fake()` bypasses the driver entirely — but it is required for the feature to work outside of tests, so it goes in now rather than being discovered missing at deploy time.

- [ ] **Step 2: Write the failing test**

```php
<?php
// tests/Feature/FilesystemR2ConfigTest.php

use Illuminate\Support\Facades\Storage;

test('the r2 disk is configured with the s3 driver and can store and retrieve a file when faked', function () {
    expect(config('filesystems.disks.r2.driver'))->toBe('s3');

    Storage::fake('r2');

    Storage::disk('r2')->put('productos/ejemplo.txt', 'contenido de prueba');

    expect(Storage::disk('r2')->exists('productos/ejemplo.txt'))->toBeTrue();
    expect(Storage::disk('r2')->get('productos/ejemplo.txt'))->toBe('contenido de prueba');
});
```

- [ ] **Step 3: Run the test to verify it fails**

```bash
php artisan test tests/Feature/FilesystemR2ConfigTest.php
```

Expected: FAIL — `config('filesystems.disks.r2.driver')` is `null`, there is no `r2` disk yet.

- [ ] **Step 4: Add the `r2` disk**

In `config/filesystems.php`, add a new disk entry inside `'disks' => [...]`, right after the existing `'s3' => [...]` entry:

```php
        'r2' => [
            'driver' => 's3',
            'key' => env('R2_KEY'),
            'secret' => env('R2_SECRET'),
            'region' => 'auto',
            'bucket' => env('R2_BUCKET'),
            'url' => env('R2_URL'),
            'endpoint' => env('R2_ENDPOINT'),
            'use_path_style_endpoint' => env('R2_USE_PATH_STYLE_ENDPOINT', true),
            'throw' => false,
            'report' => false,
        ],
```

- [ ] **Step 5: Document the env vars**

In `.env.example`, add a new section at the end of the file:

```
# Cloudflare R2 (subida de imágenes de productos) — ver docs/superpowers/specs/2026-12-02-productos-design.md §5
R2_KEY=
R2_SECRET=
R2_BUCKET=cafesigev-imagenes
R2_ENDPOINT=https://<id-de-cuenta>.r2.cloudflarestorage.com
R2_URL=https://<dominio-publico-del-bucket>
R2_USE_PATH_STYLE_ENDPOINT=true
```

- [ ] **Step 6: Run the test to verify it passes**

```bash
php artisan test tests/Feature/FilesystemR2ConfigTest.php
```

Expected: PASS.

- [ ] **Step 7: Run the full suite**

```bash
php artisan test
```

Expected: 64 total (63 existing + 1 new).

- [ ] **Step 8: Commit**

```bash
git add composer.json composer.lock config/filesystems.php .env.example tests/Feature/FilesystemR2ConfigTest.php
git commit -m "feat(pro): add r2 filesystem disk for product images"
```

---

### Task 6: Imagen upload (Cloudflare R2)

**Files:**
- Modify: `app/Http/Controllers/ProductoController.php`
- Modify: `resources/views/productos/formulario.blade.php`
- Modify: `tests/Feature/ProductoControllerTest.php`

- [ ] **Step 1: Write the failing tests**

Add these to `tests/Feature/ProductoControllerTest.php` (add `use Illuminate\Http\UploadedFile;` and `use Illuminate\Support\Facades\Storage;` to the top of the file alongside the existing `use` statements):

```php
test('uploading a valid image stores it on the r2 disk and persists its path', function () {
    Storage::fake('r2');
    crearVendedor('vendedor.uno@cafesigev.com');
    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $imagen = UploadedFile::fake()->image('cafe.jpg', 600, 600)->size(500);

    $this->post('/productos', datosProducto($this->categoriaId, ['imagen' => $imagen]))->assertRedirect('/productos');

    $creado = Producto::where('codigo', 'CAF-100')->first();
    expect($creado->imagen)->not->toBeNull();
    Storage::disk('r2')->assertExists($creado->imagen);
});

test('an image with an invalid mime type or oversized file is rejected', function () {
    Storage::fake('r2');
    crearVendedor('vendedor.uno@cafesigev.com');
    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $archivoInvalido = UploadedFile::fake()->create('documento.pdf', 100, 'application/pdf');

    $response = $this->post('/productos', datosProducto($this->categoriaId, ['imagen' => $archivoInvalido]));

    $response->assertSessionHasErrors('imagen');
});

test('replacing a producto image deletes the old file and stores the new one', function () {
    Storage::fake('r2');
    $vendedor = crearVendedor('vendedor.uno@cafesigev.com');
    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $this->post('/productos', datosProducto($this->categoriaId, [
        'imagen' => UploadedFile::fake()->image('original.jpg')->size(300),
    ]));
    $creado = Producto::where('codigo', 'CAF-100')->first();
    $rutaOriginal = $creado->imagen;

    $this->put("/productos/{$creado->id}", datosProducto($this->categoriaId, [
        'imagen' => UploadedFile::fake()->image('nueva.jpg')->size(300),
    ]));

    $creado->refresh();
    Storage::disk('r2')->assertMissing($rutaOriginal);
    Storage::disk('r2')->assertExists($creado->imagen);
});

test('checking remove-imagen on update deletes the file and clears the field', function () {
    Storage::fake('r2');
    crearVendedor('vendedor.uno@cafesigev.com');
    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $this->post('/productos', datosProducto($this->categoriaId, [
        'imagen' => UploadedFile::fake()->image('original.jpg')->size(300),
    ]));
    $creado = Producto::where('codigo', 'CAF-100')->first();
    $rutaOriginal = $creado->imagen;

    $this->put("/productos/{$creado->id}", datosProducto($this->categoriaId, ['quitar_imagen' => '1']));

    $creado->refresh();
    expect($creado->imagen)->toBeNull();
    Storage::disk('r2')->assertMissing($rutaOriginal);
});
```

- [ ] **Step 2: Run tests to verify they fail**

```bash
php artisan test tests/Feature/ProductoControllerTest.php
```

Expected: FAIL — `imagen` is not yet accepted/validated/stored anywhere.

- [ ] **Step 3: Extend `validarDatos()` and add image handling to `store()`/`update()`**

In `app/Http/Controllers/ProductoController.php`, add `'imagen' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],` to the validation rules array inside `validarDatos()`, right after `'cantidad_minima'`:

```php
            'cantidad_minima' => ['required', 'integer', 'min:0'],
            'imagen' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
```

Add `use Illuminate\Support\Facades\Storage;` and `use Illuminate\Support\Str as StrHelper;` is unnecessary (already imported as `Str`) — just add `use Illuminate\Support\Facades\Storage;` to the top imports.

Replace `store()` with:

```php
    public function store(Request $request): RedirectResponse
    {
        $this->requierePermiso('PRO_CREAR');

        $datos = $this->validarDatos($request);

        if ($request->hasFile('imagen')) {
            $datos['imagen'] = $request->file('imagen')->store('productos', 'r2');
        }

        Producto::create($datos + [
            'vendedor_id' => Auth::id(),
            'estado' => 'activo',
        ]);

        return redirect()->route('productos.index')->with('exito', 'Producto creado.');
    }
```

Replace `update()` with:

```php
    public function update(Request $request, Producto $producto): RedirectResponse
    {
        $this->requierePermiso('PRO_EDITAR');
        $this->autorizarPropietario($producto->vendedor_id, 'PRO_VER_TODAS');

        $datos = $this->validarDatos($request, $producto);

        if ($request->hasFile('imagen')) {
            if ($producto->imagen) {
                Storage::disk('r2')->delete($producto->imagen);
            }
            $datos['imagen'] = $request->file('imagen')->store('productos', 'r2');
        } elseif ($request->boolean('quitar_imagen')) {
            if ($producto->imagen) {
                Storage::disk('r2')->delete($producto->imagen);
            }
            $datos['imagen'] = null;
        }

        $producto->update($datos);

        return redirect()->route('productos.index')->with('exito', 'Producto actualizado.');
    }
```

Note: `'imagen'` must NOT be added to `datosProducto()`'s base array in the test helper (it already isn't) — each test opts in explicitly via `['imagen' => ...]`, so existing Task 4 tests keep passing unchanged (no file means `$request->hasFile('imagen')` is `false`, `$datos['imagen']` is never set, and `Producto::create()`/`update()` leave the column untouched/null).

- [ ] **Step 4: Add the file input to the form**

In `resources/views/productos/formulario.blade.php`, change the opening `<form>` tag to include `enctype="multipart/form-data"`:

```blade
    <form method="POST" action="{{ $producto ? route('productos.update', $producto) : route('productos.store') }}" enctype="multipart/form-data" style="max-width: 40rem;">
```

Add this block right before the `<button type="submit">` line:

```blade
        <div class="mb-3">
            <label for="imagen" class="form-label">Imagen</label>
            @if ($producto?->imagen)
                <div class="mb-2">
                    <img src="{{ Illuminate\Support\Facades\Storage::disk('r2')->url($producto->imagen) }}" alt="{{ $producto->nombre }}" style="max-width: 150px;">
                </div>
                <div class="form-check mb-2">
                    <input type="checkbox" name="quitar_imagen" value="1" id="quitar_imagen" class="form-check-input">
                    <label for="quitar_imagen" class="form-check-label">Quitar imagen actual</label>
                </div>
            @endif
            <input type="file" name="imagen" id="imagen" class="form-control" accept=".jpg,.jpeg,.png,.webp">
        </div>
```

- [ ] **Step 5: Run tests to verify they pass**

```bash
php artisan test tests/Feature/ProductoControllerTest.php
```

Expected: PASS (13 tests).

- [ ] **Step 6: Run the full suite**

```bash
php artisan test
```

Expected: 68 total (64 existing + 4 new image tests).

- [ ] **Step 7: Commit**

```bash
git add app/Http/Controllers/ProductoController.php resources/views/productos/formulario.blade.php tests/Feature/ProductoControllerTest.php
git commit -m "feat(pro): add producto image upload to Cloudflare R2"
```

---

### Task 7: Etiquetas por producto

**Files:**
- Modify: `app/Http/Controllers/ProductoController.php`
- Modify: `resources/views/productos/formulario.blade.php`
- Modify: `tests/Feature/ProductoControllerTest.php`

- [ ] **Step 1: Write the failing tests**

Add these to `tests/Feature/ProductoControllerTest.php`:

```php
test('selecting two etiquetas of a single-selection tipo fails validation', function () {
    crearVendedor('vendedor.uno@cafesigev.com');
    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $tipoUnicoId = DB::table('tipos_etiqueta')->where('nombre', 'Perfil de tueste')->value('id');
    DB::table('etiquetas')->insert([
        ['tipo_etiqueta_id' => $tipoUnicoId, 'nombre' => 'Claro', 'estado' => 'activo'],
        ['tipo_etiqueta_id' => $tipoUnicoId, 'nombre' => 'Oscuro', 'estado' => 'activo'],
    ]);
    $idsEtiquetas = DB::table('etiquetas')->where('tipo_etiqueta_id', $tipoUnicoId)->pluck('id')->all();

    $response = $this->post('/productos', datosProducto($this->categoriaId, ['etiquetas' => $idsEtiquetas]));

    $response->assertSessionHasErrors('etiquetas');
});

test('selecting multiple etiquetas of a multi-selection tipo succeeds and syncs the pivot', function () {
    crearVendedor('vendedor.uno@cafesigev.com');
    $this->post('/login', ['email' => 'vendedor.uno@cafesigev.com', 'password' => 'Vendedor2026!']);

    $tipoMultipleId = DB::table('tipos_etiqueta')->where('nombre', 'Variedad')->value('id');
    DB::table('etiquetas')->insert([
        ['tipo_etiqueta_id' => $tipoMultipleId, 'nombre' => 'Caturra', 'estado' => 'activo'],
        ['tipo_etiqueta_id' => $tipoMultipleId, 'nombre' => 'Castillo', 'estado' => 'activo'],
    ]);
    $idsEtiquetas = DB::table('etiquetas')->where('tipo_etiqueta_id', $tipoMultipleId)->pluck('id')->all();

    $this->post('/productos', datosProducto($this->categoriaId, ['etiquetas' => $idsEtiquetas]))
        ->assertRedirect('/productos');

    $creado = Producto::where('codigo', 'CAF-100')->first();
    expect($creado->etiquetas()->pluck('etiquetas.id')->sort()->values()->all())->toBe(collect($idsEtiquetas)->sort()->values()->all());

    $this->put("/productos/{$creado->id}", datosProducto($this->categoriaId, ['etiquetas' => [$idsEtiquetas[0]]]))
        ->assertRedirect('/productos');

    expect($creado->etiquetas()->pluck('etiquetas.id')->all())->toBe([$idsEtiquetas[0]]);
});
```

- [ ] **Step 2: Run tests to verify they fail**

```bash
php artisan test tests/Feature/ProductoControllerTest.php
```

Expected: FAIL — `etiquetas` is not yet validated or synced anywhere.

- [ ] **Step 3: Extend `validarDatos()`'s validator with the etiquetas rules and cross-check**

In `app/Http/Controllers/ProductoController.php`, add to the rules array inside `validarDatos()`, right after `'imagen'`:

```php
            'imagen' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'etiquetas' => ['nullable', 'array'],
            'etiquetas.*' => ['integer', Rule::exists('etiquetas', 'id')->where('estado', 'activo')],
```

Add this block inside the existing `$validator->after(function ($validator) use ($request) { ... })` closure, right after the `precio_venta` check and before the closing `});`:

```php
            $idsEtiquetas = $request->input('etiquetas', []);
            if (! empty($idsEtiquetas)) {
                $tiposNoMultiplesConMasDeUna = \App\Models\Etiqueta::whereIn('id', $idsEtiquetas)
                    ->with('tipoEtiqueta')
                    ->get()
                    ->groupBy('tipo_etiqueta_id')
                    ->filter(fn ($grupo) => $grupo->count() > 1 && ! $grupo->first()->tipoEtiqueta->seleccion_multiple);

                if ($tiposNoMultiplesConMasDeUna->isNotEmpty()) {
                    $validator->errors()->add('etiquetas', 'Solo se permite una etiqueta por tipo de selección única.');
                }
            }
```

- [ ] **Step 4: Sync the pivot in `store()` and `update()`**

In `store()`, after `Producto::create(...)`, capture the created model and sync:

```php
        $producto = Producto::create($datos + [
            'vendedor_id' => Auth::id(),
            'estado' => 'activo',
        ]);

        $producto->etiquetas()->sync($request->input('etiquetas', []));
```

(replacing the bare `Producto::create($datos + [...]);` call — remove `$datos['etiquetas']` before creating, since `etiquetas` is not an Eloquent column; add this line right before the `Producto::create(...)` call inside `store()`:)

```php
        unset($datos['etiquetas']);
```

In `update()`, after `$producto->update($datos);`, add:

```php
        $producto->etiquetas()->sync($request->input('etiquetas', []));
```

and likewise add `unset($datos['etiquetas']);` right before `$producto->update($datos);`.

- [ ] **Step 5: Add etiqueta checkboxes/radios to the form, grouped by tipo**

In `app/Http/Controllers/ProductoController.php`, add `'tiposEtiqueta' => \App\Models\TipoEtiqueta::with(['etiquetas' => fn ($q) => $q->where('estado', 'activo')])->where('estado', 'activo')->orderBy('orden')->get(),` to the array returned by both `create()` and `edit()` (add it as a new key alongside `sugerenciasCodigo`).

Add `use App\Models\TipoEtiqueta;` to the top imports (optional — the fully-qualified `\App\Models\TipoEtiqueta::` used above works without it too; for consistency with the rest of the file's import style, add the `use` statement and drop the leading `\App\Models\` prefix in that line).

In `resources/views/productos/formulario.blade.php`, add this block right before the `<button type="submit">` line (after the imagen block added in Task 6):

```blade
        <div class="mb-3">
            <label class="form-label">Etiquetas</label>
            @php $etiquetasSeleccionadas = old('etiquetas', $producto?->etiquetas->pluck('id')->all() ?? []); @endphp
            @foreach ($tiposEtiqueta as $tipo)
                @if ($tipo->etiquetas->isNotEmpty())
                    <fieldset class="mb-2">
                        <legend class="h6">{{ $tipo->nombre }}</legend>
                        @if (! $tipo->seleccion_multiple)
                            <div class="form-check">
                                <input type="radio" name="etiquetas[]" value="" id="tipo_{{ $tipo->id }}_ninguna" class="form-check-input"
                                    @checked(! collect($tipo->etiquetas->pluck('id'))->intersect($etiquetasSeleccionadas)->count())>
                                <label for="tipo_{{ $tipo->id }}_ninguna" class="form-check-label">Ninguna</label>
                            </div>
                        @endif
                        @foreach ($tipo->etiquetas as $etiqueta)
                            <div class="form-check">
                                <input type="{{ $tipo->seleccion_multiple ? 'checkbox' : 'radio' }}" name="etiquetas[]"
                                    value="{{ $etiqueta->id }}" id="etiqueta_{{ $etiqueta->id }}" class="form-check-input"
                                    @checked(in_array($etiqueta->id, $etiquetasSeleccionadas))>
                                <label for="etiqueta_{{ $etiqueta->id }}" class="form-check-label">{{ $etiqueta->nombre }}</label>
                            </div>
                        @endforeach
                    </fieldset>
                @endif
            @endforeach
        </div>
```

Note: the empty-value radio button (`name="etiquetas[]" value=""`) submits an empty string into the array when "Ninguna" is chosen — this is harmless because the validator rule `'etiquetas.*' => ['integer', ...]` already requires each present entry to be an integer, and an empty string fails that silently-ignorable case only if non-empty; to keep this exactly correct, change `'etiquetas.*'` validation to also allow blank entries from being filtered before validation. Do this by adding one line at the very top of `validarDatos()`, before building `$validator`:

```php
    private function validarDatos(Request $request, ?Producto $producto = null): array
    {
        $request->merge(['etiquetas' => array_values(array_filter($request->input('etiquetas', []), fn ($v) => $v !== ''))]);

        $validator = Validator::make($request->all(), [
```

- [ ] **Step 6: Run tests to verify they pass**

```bash
php artisan test tests/Feature/ProductoControllerTest.php
```

Expected: PASS (15 tests).

- [ ] **Step 7: Run the full suite**

```bash
php artisan test
```

Expected: 70 total (68 existing + 2 new).

- [ ] **Step 8: Commit**

```bash
git add app/Http/Controllers/ProductoController.php resources/views/productos/formulario.blade.php tests/Feature/ProductoControllerTest.php
git commit -m "feat(pro): assign etiquetas to productos respecting seleccion_multiple"
```

---

### Task 8: Enlace de menú para Productos

**Files:**
- Modify: `resources/views/partials/menu.blade.php`
- Modify: `tests/Feature/MenuTest.php`

- [ ] **Step 1: Write the failing tests**

Add these to `tests/Feature/MenuTest.php`:

```php
test('the menu shows Productos for a Vendedor, who has PRO_CREAR', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor.productos@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'vendedor.productos@cafesigev.com', 'password' => 'Vendedor2026!']);

    $this->get('/')->assertSee('Productos');
});

test('the menu hides Productos for a Cliente, who lacks PRO_CREAR, PRO_EDITAR, and PRO_DESACTIVAR', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Cliente Uno', 'email' => 'cliente.productos@cafesigev.com',
        'password_hash' => bcrypt('Cliente2026!'), 'rol_id' => 3, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'cliente.productos@cafesigev.com', 'password' => 'Cliente2026!']);

    $this->get('/')->assertDontSee('Productos');
});
```

- [ ] **Step 2: Run tests to verify they fail**

```bash
php artisan test tests/Feature/MenuTest.php
```

Expected: FAIL — no "Productos" link in the menu yet.

- [ ] **Step 3: Add the menu link**

In `resources/views/partials/menu.blade.php`, add this block right after the `FIN_ADMINISTRAR`/"Fincas" block and before the `USR_ADMINISTRAR`/"Usuarios" block:

```blade
            @if (\App\Support\Autorizacion::tienePermiso('PRO_CREAR') || \App\Support\Autorizacion::tienePermiso('PRO_EDITAR') || \App\Support\Autorizacion::tienePermiso('PRO_DESACTIVAR'))
                <li class="nav-item"><a class="nav-link" href="{{ route('productos.index') }}">Productos</a></li>
            @endif
```

- [ ] **Step 4: Run tests to verify they pass**

```bash
php artisan test tests/Feature/MenuTest.php
```

Expected: PASS (8 tests — the 6 existing plus these 2).

- [ ] **Step 5: Run the full suite**

```bash
php artisan test
```

Expected: 72 total (70 existing + 2 new).

- [ ] **Step 6: Commit**

```bash
git add resources/views/partials/menu.blade.php tests/Feature/MenuTest.php
git commit -m "feat(pro): add menu link to Productos"
```

---

### Task 9: Full-suite verification

- [ ] **Step 1: Run everything**

```bash
php artisan test
```

Expected: all 72 tests pass.

- [ ] **Step 2: Fresh-install smoke test**

```bash
php artisan migrate:fresh --seed
php artisan serve &
curl -s -o /dev/null -w "%{http_code}\n" http://127.0.0.1:8000/login
kill %1
```

Expected: `200`. This specifically confirms the new `ALTER TABLE productos ADD COLUMN vendedor_id ...` migration (Task 2) runs cleanly on a brand-new database, and that `composer require league/flysystem-aws-s3-v3` (Task 5) didn't break the app boot.

- [ ] **Step 3: No further commit needed** — verification-only. If anything fails, fix it in the relevant task and re-commit there.

---

## Plan Self-Review

**Spec coverage:**
- §2 modelo de permisos → Task 1 (seeder: `PRO_VER_TODAS` nuevo, Vendedor gana `PRO_CREAR`/`PRO_EDITAR`/`PRO_DESACTIVAR`) and Task 3 (`requiereAlgunPermiso()`, reusing `autorizarPropietario()` from Fincas — zero role-name/role-id comparisons).
- §3 CRUD de productos (rutas, campos, validaciones cruzadas, regla de no-borrado, filtro de finca por dueño) → Task 4.
- §4 sugerencia de código → Task 4, Step 5 (`calcularSugerenciasCodigo()`) and Step 7 (embedded script).
- §5 imágenes R2 → Task 5 (disco) and Task 6 (subida/reemplazo/eliminación).
- §6 etiquetas → Task 7 (agrupación por tipo, validación cruzada de single/multi, sincronización del pivote).
- §7 migración de esquema → Task 2.
- §8 modelo `Producto` → Task 4, Step 3.
- §9 Testing → covered incrementally across Tasks 4, 6, 7, 8's test additions, matching every scenario listed.
- §10 fuera de alcance → respected: no vista de catálogo Cliente, no imagen en Finca, no integración con Inventario, no creación "a nombre de otro", no reasignación de dueño.

**Placeholder scan:** no `TBD`/`TODO`. Task 6's Step 6 originally miscalculated a running total inline — fixed to state the correct expected count (68) directly rather than leaving an arithmetic aside in the final text.

**Type consistency:** `requiereAlgunPermiso(array $codigos): void` (Task 3) is called in `ProductoController::index()` (Task 4) with the literal array `['PRO_CREAR', 'PRO_EDITAR', 'PRO_DESACTIVAR']`, matching its signature. `autorizarPropietario(int, string)` (already defined in Fincas' Task 3) is called identically in `edit()`/`update()`/`toggleEstado()` as `$this->autorizarPropietario($producto->vendedor_id, 'PRO_VER_TODAS')`. Route names (`productos.index/create/store/edit/update/estado`) are consistent between their definition (Task 4, Step 4), the controller's redirects, both Blade views, and the menu partial (Task 8). The `validarDatos(Request $request, ?Producto $producto = null): array` signature defined in Task 4 is extended (not replaced) in Tasks 6 and 7 — each task adds rules to the same array and clauses to the same `after()` closure, never redefining the method from scratch, so earlier tasks' behavior is preserved by construction.
