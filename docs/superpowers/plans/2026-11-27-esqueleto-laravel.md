# Esqueleto Laravel 12 — CaféSIGEV Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Stand up a Laravel 12 project that compiles, connects to a MySQL database with the full 20-table CaféSIGEV schema, and serves a working login with permission-based, zone-restricted access — with zero business CRUDs.

**Architecture:** Laravel 12 MVC (Eloquent + Controllers + Blade). Migrations transcribe the frozen DDL (`MySQL/cafesigev-mysql.sql`) verbatim via `DB::unprepared()` so every type, CHECK, generated column, and index matches exactly. A custom `Usuario` `Authenticatable` model backs Laravel's native session guard; a `ZonaAcceso` middleware enforces the four access zones from `RT-Usuarios.md`; an `Autorizacion` helper reads permission codes cached in the session.

**Tech Stack:** Laravel 12, PHP 8.4, MySQL 8, Blade, Bootstrap 5 (via Vite), Pest.

**Spec:** `docs/superpowers/specs/2026-11-27-esqueleto-laravel-design.md`

---

## Note on migration tasks (TDD deviation)

Tasks 2–9 transcribe a frozen, already-validated DDL (`MySQL/cafesigev-mysql.sql`, passed 40 integrity tests) 1:1 into migrations. There is no new behavior to red/green test — the "test" for each migration task is running `php artisan migrate:fresh` and confirming it completes with no SQL errors, then spot-checking one constraint per table via `php artisan tinker` or a quick `DB::select`. Genuine TDD (failing test → code → passing test) resumes at Task 10 (seeders) and beyond, where there's real application behavior to verify.

---

### Task 1: Create the Laravel 12 project and install dependencies

**Files:**
- Create: entire Laravel skeleton at repo root (`cafe-tales/`)
- Create: `.env`, `.env.example`
- Modify: `resources/css/app.css`, `resources/js/app.js`, `vite.config.js`
- Create: `tests/Pest.php` (via `pest:install`)

- [ ] **Step 1: Scaffold the project in the repo root**

The repo root is currently empty except `.git/`. Run:

```bash
composer create-project laravel/laravel . "^12.0"
```

- [ ] **Step 2: Install Bootstrap 5 and wire it into Vite**

```bash
npm install bootstrap@^5.3 @popperjs/core
```

Replace the contents of `resources/css/app.css`:

```css
@import "bootstrap/dist/css/bootstrap.min.css";
```

Replace the contents of `resources/js/app.js`:

```js
import 'bootstrap/dist/js/bootstrap.bundle.min.js';
```

- [ ] **Step 3: Install Pest**

```bash
composer require pestphp/pest --dev --with-all-dependencies
php artisan pest:install
```

- [ ] **Step 4: Configure `.env` and `.env.example` for MySQL**

Edit `.env` (created by `create-project`) and replace the `DB_*` block and add the timezone:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cafesigev
DB_USERNAME=cafesigev_app
DB_PASSWORD=

APP_TIMEZONE=America/Bogota

SESSION_DRIVER=file
QUEUE_CONNECTION=sync
CACHE_STORE=file
```

**Why not the Laravel 12 defaults (`SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database`):** those need a `sessions`/`cache`/`jobs` table that doesn't exist until migrations run, so the app 500s on every request before Task 2. Reglas-Tecnicas.md is also explicit that this project uses neither queues nor cache — `file`/`sync` isn't a workaround, it's the actual intended configuration.

Create `.env.example` with the same keys but `DB_PASSWORD=` empty and no other secret:

```env
APP_NAME=CafeSIGEV
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_TIMEZONE=America/Bogota
APP_URL=http://localhost

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cafesigev
DB_USERNAME=cafesigev_app
DB_PASSWORD=

SESSION_DRIVER=file
QUEUE_CONNECTION=sync
CACHE_STORE=file
```

- [ ] **Step 5: Verify the app boots**

```bash
php artisan serve &
curl -s -o /dev/null -w "%{http_code}" http://127.0.0.1:8000
```

Expected: `200`. Stop the server after checking (`kill %1` or Ctrl+C).

- [ ] **Step 6: Commit**

```bash
git add -A
git commit -m "chore: scaffold Laravel 12 project with Bootstrap 5 and Pest"
```

---

### Task 2: Migrations — roles, permisos, rol_permisos, usuarios

**Files:**
- Create: `database/migrations/2026_11_27_000001_create_roles_table.php`
- Create: `database/migrations/2026_11_27_000002_create_permisos_table.php`
- Create: `database/migrations/2026_11_27_000003_create_rol_permisos_table.php`
- Create: `database/migrations/2026_11_27_000004_create_usuarios_table.php`

- [ ] **Step 1: `roles`**

```php
<?php
// database/migrations/2026_11_27_000001_create_roles_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<SQL
            CREATE TABLE roles (
                id     INT AUTO_INCREMENT PRIMARY KEY,
                nombre VARCHAR(30) NOT NULL UNIQUE
            ) ENGINE=InnoDB;
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('roles');
    }
};
```

- [ ] **Step 2: `permisos`**

```php
<?php
// database/migrations/2026_11_27_000002_create_permisos_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<SQL
            CREATE TABLE permisos (
                id          INT AUTO_INCREMENT PRIMARY KEY,
                codigo      VARCHAR(40)  NOT NULL UNIQUE,
                modulo      VARCHAR(30)  NOT NULL,
                descripcion VARCHAR(255) NOT NULL,
                INDEX idx_permisos_modulo (modulo)
            ) ENGINE=InnoDB;
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('permisos');
    }
};
```

- [ ] **Step 3: `rol_permisos`**

```php
<?php
// database/migrations/2026_11_27_000003_create_rol_permisos_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<SQL
            CREATE TABLE rol_permisos (
                rol_id     INT NOT NULL,
                permiso_id INT NOT NULL,
                PRIMARY KEY (rol_id, permiso_id),
                INDEX idx_rp_permiso (permiso_id),
                CONSTRAINT fk_rp_rol     FOREIGN KEY (rol_id)     REFERENCES roles (id)    ON DELETE CASCADE,
                CONSTRAINT fk_rp_permiso FOREIGN KEY (permiso_id) REFERENCES permisos (id) ON DELETE RESTRICT
            ) ENGINE=InnoDB;
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('rol_permisos');
    }
};
```

- [ ] **Step 4: `usuarios`**

```php
<?php
// database/migrations/2026_11_27_000004_create_usuarios_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<SQL
            CREATE TABLE usuarios (
                id               INT AUTO_INCREMENT PRIMARY KEY,
                nombre           VARCHAR(120) NOT NULL,
                email            VARCHAR(120) NOT NULL UNIQUE,
                password_hash    VARCHAR(255) NOT NULL,
                rol_id           INT          NOT NULL,
                insignia_barista BOOLEAN      NOT NULL DEFAULT FALSE,
                estado           VARCHAR(20)  NOT NULL DEFAULT 'activo',
                created_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT fk_usuarios_rol    FOREIGN KEY (rol_id) REFERENCES roles (id) ON DELETE RESTRICT,
                CONSTRAINT ck_usuarios_estado CHECK (estado IN ('activo', 'inactivo'))
            ) ENGINE=InnoDB;
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('usuarios');
    }
};
```

- [ ] **Step 5: Run and verify**

```bash
php artisan migrate:fresh
```

Expected: all four tables created, no errors. Spot-check the CHECK constraint:

```bash
php artisan tinker --execute="DB::statement(\"INSERT INTO usuarios (nombre, email, password_hash, rol_id, estado) SELECT 'x','x@x.com','h',1,'invalido'\");"
```

Expected: throws a `QueryException` naming `ck_usuarios_estado`.

- [ ] **Step 6: Commit**

```bash
git add database/migrations
git commit -m "feat(db): add roles, permisos, rol_permisos, usuarios migrations"
```

---

### Task 3: Migrations — empresa, resoluciones_facturacion

**Files:**
- Create: `database/migrations/2026_11_27_000005_create_empresa_table.php`
- Create: `database/migrations/2026_11_27_000006_create_resoluciones_facturacion_table.php`

- [ ] **Step 1: `empresa`**

```php
<?php
// database/migrations/2026_11_27_000005_create_empresa_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<SQL
            CREATE TABLE empresa (
                id               INT AUTO_INCREMENT PRIMARY KEY,
                nit              VARCHAR(20)  NOT NULL,
                digito_verificacion CHAR(1)   NOT NULL,
                razon_social     VARCHAR(160) NOT NULL,
                nombre_comercial VARCHAR(160),
                direccion        VARCHAR(255) NOT NULL,
                telefono         VARCHAR(30),
                email            VARCHAR(120),
                municipio        VARCHAR(80)  NOT NULL,
                departamento     VARCHAR(80)  NOT NULL,
                regimen          VARCHAR(40)  NOT NULL,
                responsable_iva  BOOLEAN      NOT NULL DEFAULT TRUE,
                logo             VARCHAR(255),
                fila_unica       TINYINT      NOT NULL DEFAULT 1 UNIQUE,
                CONSTRAINT ck_empresa_fila CHECK (fila_unica = 1),
                CONSTRAINT ck_empresa_dv   CHECK (digito_verificacion BETWEEN '0' AND '9')
            ) ENGINE=InnoDB;
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('empresa');
    }
};
```

- [ ] **Step 2: `resoluciones_facturacion`**

```php
<?php
// database/migrations/2026_11_27_000006_create_resoluciones_facturacion_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<SQL
            CREATE TABLE resoluciones_facturacion (
                id                 INT AUTO_INCREMENT PRIMARY KEY,
                numero             VARCHAR(30) NOT NULL UNIQUE,
                vendedor_id        INT         NOT NULL,
                prefijo            VARCHAR(10) NOT NULL,
                rango_desde        INT         NOT NULL,
                rango_hasta        INT         NOT NULL,
                consecutivo_actual INT         NOT NULL,
                fecha_desde        DATE        NOT NULL,
                fecha_hasta        DATE        NOT NULL,
                estado             VARCHAR(20) NOT NULL DEFAULT 'activa',
                UNIQUE KEY uq_resoluciones_vendedor_prefijo (vendedor_id, prefijo),
                CONSTRAINT fk_resoluciones_vendedor FOREIGN KEY (vendedor_id) REFERENCES usuarios (id) ON DELETE RESTRICT,
                CONSTRAINT ck_resoluciones_estado CHECK (estado IN ('activa', 'inactiva')),
                CONSTRAINT ck_resoluciones_rango  CHECK (rango_desde > 0 AND rango_hasta >= rango_desde),
                CONSTRAINT ck_resoluciones_fechas CHECK (fecha_hasta >= fecha_desde),
                CONSTRAINT ck_resoluciones_consec CHECK (consecutivo_actual >= rango_desde - 1
                                                     AND consecutivo_actual <= rango_hasta)
            ) ENGINE=InnoDB;
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('resoluciones_facturacion');
    }
};
```

- [ ] **Step 3: Run and verify**

```bash
php artisan migrate:fresh
```

Expected: six tables created in order, no FK errors (resoluciones_facturacion depends on usuarios, created in Task 2).

- [ ] **Step 4: Commit**

```bash
git add database/migrations
git commit -m "feat(db): add empresa, resoluciones_facturacion migrations"
```

---

### Task 4: Migrations — categorias, tipos_etiqueta, etiquetas

**Files:**
- Create: `database/migrations/2026_11_27_000007_create_categorias_table.php`
- Create: `database/migrations/2026_11_27_000008_create_tipos_etiqueta_table.php`
- Create: `database/migrations/2026_11_27_000009_create_etiquetas_table.php`

- [ ] **Step 1: `categorias`**

```php
<?php
// database/migrations/2026_11_27_000007_create_categorias_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<SQL
            CREATE TABLE categorias (
                id          INT AUTO_INCREMENT PRIMARY KEY,
                nombre      VARCHAR(60)  NOT NULL UNIQUE,
                descripcion VARCHAR(255),
                estado      VARCHAR(20)  NOT NULL DEFAULT 'activo',
                CONSTRAINT ck_categorias_estado CHECK (estado IN ('activo', 'inactivo'))
            ) ENGINE=InnoDB;
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('categorias');
    }
};
```

- [ ] **Step 2: `tipos_etiqueta`**

```php
<?php
// database/migrations/2026_11_27_000008_create_tipos_etiqueta_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<SQL
            CREATE TABLE tipos_etiqueta (
                id                 INT AUTO_INCREMENT PRIMARY KEY,
                nombre             VARCHAR(60)  NOT NULL UNIQUE,
                descripcion        VARCHAR(255),
                seleccion_multiple BOOLEAN      NOT NULL DEFAULT TRUE,
                orden              INT          NOT NULL DEFAULT 0,
                estado             VARCHAR(20)  NOT NULL DEFAULT 'activo',
                CONSTRAINT ck_tipos_etiqueta_estado CHECK (estado IN ('activo', 'inactivo'))
            ) ENGINE=InnoDB;
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('tipos_etiqueta');
    }
};
```

- [ ] **Step 3: `etiquetas`**

```php
<?php
// database/migrations/2026_11_27_000009_create_etiquetas_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<SQL
            CREATE TABLE etiquetas (
                id               INT AUTO_INCREMENT PRIMARY KEY,
                tipo_etiqueta_id INT          NOT NULL,
                nombre           VARCHAR(80)  NOT NULL,
                descripcion      VARCHAR(255),
                estado           VARCHAR(20)  NOT NULL DEFAULT 'activo',
                UNIQUE KEY uq_etiquetas_tipo_nombre (tipo_etiqueta_id, nombre),
                CONSTRAINT fk_etiquetas_tipo   FOREIGN KEY (tipo_etiqueta_id) REFERENCES tipos_etiqueta (id) ON DELETE RESTRICT,
                CONSTRAINT ck_etiquetas_estado CHECK (estado IN ('activo', 'inactivo'))
            ) ENGINE=InnoDB;
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('etiquetas');
    }
};
```

- [ ] **Step 4: Run and verify**

```bash
php artisan migrate:fresh
```

Expected: nine tables created, no errors.

- [ ] **Step 5: Commit**

```bash
git add database/migrations
git commit -m "feat(db): add categorias, tipos_etiqueta, etiquetas migrations"
```

---

### Task 5: Migration — fincas

**Files:**
- Create: `database/migrations/2026_11_27_000010_create_fincas_table.php`

- [ ] **Step 1: `fincas`**

```php
<?php
// database/migrations/2026_11_27_000010_create_fincas_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<SQL
            CREATE TABLE fincas (
                id         INT AUTO_INCREMENT PRIMARY KEY,
                nombre     VARCHAR(120)  NOT NULL UNIQUE,
                latitud    DECIMAL(9,6)  NOT NULL,
                longitud   DECIMAL(9,6)  NOT NULL,
                usuario_id INT,
                estado     VARCHAR(20)   NOT NULL DEFAULT 'activo',
                INDEX idx_fincas_usuario (usuario_id),
                CONSTRAINT fk_fincas_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE RESTRICT,
                CONSTRAINT ck_fincas_estado  CHECK (estado IN ('activo', 'inactivo')),
                CONSTRAINT ck_fincas_lat     CHECK (latitud  BETWEEN  -90 AND  90),
                CONSTRAINT ck_fincas_lon     CHECK (longitud BETWEEN -180 AND 180)
            ) ENGINE=InnoDB;
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('fincas');
    }
};
```

- [ ] **Step 2: Run and verify**

```bash
php artisan migrate:fresh
```

Expected: ten tables created, no errors.

- [ ] **Step 3: Commit**

```bash
git add database/migrations
git commit -m "feat(db): add fincas migration"
```

---

### Task 6: Migrations — productos, producto_etiquetas

**Files:**
- Create: `database/migrations/2026_11_27_000011_create_productos_table.php`
- Create: `database/migrations/2026_11_27_000012_create_producto_etiquetas_table.php`

- [ ] **Step 1: `productos`**

```php
<?php
// database/migrations/2026_11_27_000011_create_productos_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<SQL
            CREATE TABLE productos (
                id                  INT AUTO_INCREMENT PRIMARY KEY,
                codigo              VARCHAR(30)   NOT NULL UNIQUE,
                nombre              VARCHAR(120)  NOT NULL,
                descripcion         VARCHAR(500),
                categoria_id        INT           NOT NULL,
                finca_id            INT,
                precio_compra       DECIMAL(12,2) NOT NULL,
                precio_venta        DECIMAL(12,2) NOT NULL,
                porcentaje_iva      DECIMAL(5,2)  NOT NULL DEFAULT 19.00,
                unidad_medida       VARCHAR(20)   NOT NULL DEFAULT 'UND',
                cantidad_disponible INT           NOT NULL DEFAULT 0,
                cantidad_minima     INT           NOT NULL DEFAULT 0,
                imagen              VARCHAR(255),
                estado              VARCHAR(20)   NOT NULL DEFAULT 'activo',
                INDEX idx_productos_categoria (categoria_id),
                INDEX idx_productos_finca (finca_id),
                CONSTRAINT fk_productos_categoria FOREIGN KEY (categoria_id) REFERENCES categorias (id) ON DELETE RESTRICT,
                CONSTRAINT fk_productos_finca     FOREIGN KEY (finca_id)     REFERENCES fincas (id)     ON DELETE RESTRICT,
                CONSTRAINT ck_productos_estado    CHECK (estado IN ('activo', 'inactivo')),
                CONSTRAINT ck_productos_iva       CHECK (porcentaje_iva IN (0.00, 5.00, 19.00)),
                CONSTRAINT ck_productos_valores   CHECK (precio_compra >= 0
                                                     AND precio_venta  >= 0
                                                     AND cantidad_disponible >= 0
                                                     AND cantidad_minima     >= 0)
            ) ENGINE=InnoDB;
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('productos');
    }
};
```

- [ ] **Step 2: `producto_etiquetas`**

```php
<?php
// database/migrations/2026_11_27_000012_create_producto_etiquetas_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<SQL
            CREATE TABLE producto_etiquetas (
                producto_id INT NOT NULL,
                etiqueta_id INT NOT NULL,
                PRIMARY KEY (producto_id, etiqueta_id),
                INDEX idx_pe_etiqueta (etiqueta_id),
                CONSTRAINT fk_pe_producto FOREIGN KEY (producto_id) REFERENCES productos (id) ON DELETE CASCADE,
                CONSTRAINT fk_pe_etiqueta FOREIGN KEY (etiqueta_id) REFERENCES etiquetas (id) ON DELETE RESTRICT
            ) ENGINE=InnoDB;
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('producto_etiquetas');
    }
};
```

- [ ] **Step 3: Run and verify**

```bash
php artisan migrate:fresh
```

Expected: twelve tables created, no errors.

- [ ] **Step 4: Commit**

```bash
git add database/migrations
git commit -m "feat(db): add productos, producto_etiquetas migrations"
```

---

### Task 7: Migration — lotes

**Files:**
- Create: `database/migrations/2026_11_27_000013_create_lotes_table.php`

- [ ] **Step 1: `lotes`**

```php
<?php
// database/migrations/2026_11_27_000013_create_lotes_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<SQL
            CREATE TABLE lotes (
                id                  INT AUTO_INCREMENT PRIMARY KEY,
                producto_id         INT         NOT NULL,
                codigo              VARCHAR(30) NOT NULL,
                fecha_vencimiento   DATE        NOT NULL,
                fecha_ingreso       DATE        NOT NULL,
                cantidad_disponible INT         NOT NULL DEFAULT 0,
                estado              VARCHAR(20) NOT NULL DEFAULT 'activo',
                UNIQUE KEY uq_lotes_producto_codigo (producto_id, codigo),
                INDEX idx_lotes_vencimiento (fecha_vencimiento),
                CONSTRAINT fk_lotes_producto FOREIGN KEY (producto_id) REFERENCES productos (id) ON DELETE RESTRICT,
                CONSTRAINT ck_lotes_estado   CHECK (estado IN ('activo', 'inactivo')),
                CONSTRAINT ck_lotes_cantidad CHECK (cantidad_disponible >= 0),
                CONSTRAINT ck_lotes_fechas   CHECK (fecha_vencimiento >= fecha_ingreso)
            ) ENGINE=InnoDB;
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('lotes');
    }
};
```

- [ ] **Step 2: Run and verify**

```bash
php artisan migrate:fresh
```

Expected: thirteen tables created, no errors.

- [ ] **Step 3: Commit**

```bash
git add database/migrations
git commit -m "feat(db): add lotes migration"
```

---

### Task 8: Migrations — clientes, ventas, detalle_ventas, movimientos_inventario

**Files:**
- Create: `database/migrations/2026_11_27_000014_create_clientes_table.php`
- Create: `database/migrations/2026_11_27_000015_create_ventas_table.php`
- Create: `database/migrations/2026_11_27_000016_create_detalle_ventas_table.php`
- Create: `database/migrations/2026_11_27_000017_create_movimientos_inventario_table.php`

- [ ] **Step 1: `clientes`**

```php
<?php
// database/migrations/2026_11_27_000014_create_clientes_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<SQL
            CREATE TABLE clientes (
                id              INT AUTO_INCREMENT PRIMARY KEY,
                tipo_documento  VARCHAR(10)  NOT NULL DEFAULT 'CC',
                documento       VARCHAR(20)  NOT NULL UNIQUE,
                nombre          VARCHAR(120) NOT NULL,
                telefono        VARCHAR(20),
                email           VARCHAR(120) UNIQUE,
                direccion       VARCHAR(255),
                usuario_id      INT UNIQUE,
                estado          VARCHAR(20)  NOT NULL DEFAULT 'activo',
                CONSTRAINT fk_clientes_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE RESTRICT,
                CONSTRAINT ck_clientes_estado  CHECK (estado IN ('activo', 'inactivo')),
                CONSTRAINT ck_clientes_tipodoc CHECK (tipo_documento IN ('CC', 'CE', 'NIT', 'PP', 'TI'))
            ) ENGINE=InnoDB;
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('clientes');
    }
};
```

- [ ] **Step 2: `ventas`**

```php
<?php
// database/migrations/2026_11_27_000015_create_ventas_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<SQL
            CREATE TABLE ventas (
                id              INT AUTO_INCREMENT PRIMARY KEY,
                cliente_id      INT           NOT NULL,
                usuario_id      INT           NOT NULL,
                resolucion_id   INT           NOT NULL,
                prefijo         VARCHAR(10)   NOT NULL,
                consecutivo     INT           NOT NULL,
                fecha           DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
                subtotal        DECIMAL(12,2) NOT NULL,
                total_iva       DECIMAL(12,2) NOT NULL,
                total           DECIMAL(12,2) NOT NULL,
                medio_pago      VARCHAR(30)   NOT NULL,
                estado          VARCHAR(20)   NOT NULL DEFAULT 'confirmada',
                motivo_anulacion VARCHAR(255),
                UNIQUE KEY uq_ventas_factura (usuario_id, prefijo, consecutivo),
                INDEX idx_ventas_fecha (fecha),
                INDEX idx_ventas_cliente (cliente_id),
                INDEX idx_ventas_usuario (usuario_id),
                CONSTRAINT fk_ventas_cliente    FOREIGN KEY (cliente_id)    REFERENCES clientes (id) ON DELETE RESTRICT,
                CONSTRAINT fk_ventas_usuario    FOREIGN KEY (usuario_id)    REFERENCES usuarios (id) ON DELETE RESTRICT,
                CONSTRAINT fk_ventas_resolucion FOREIGN KEY (resolucion_id) REFERENCES resoluciones_facturacion (id) ON DELETE RESTRICT,
                CONSTRAINT ck_ventas_estado     CHECK (estado IN ('confirmada', 'anulada')),
                CONSTRAINT ck_ventas_medio      CHECK (medio_pago IN ('efectivo', 'tarjeta', 'transferencia')),
                CONSTRAINT ck_ventas_consec     CHECK (consecutivo > 0),
                CONSTRAINT ck_ventas_valores    CHECK (subtotal >= 0 AND total_iva >= 0 AND total >= 0),
                CONSTRAINT ck_ventas_anulacion  CHECK ((estado = 'anulada') = (motivo_anulacion IS NOT NULL))
            ) ENGINE=InnoDB;
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('ventas');
    }
};
```

- [ ] **Step 3: `detalle_ventas`**

```php
<?php
// database/migrations/2026_11_27_000016_create_detalle_ventas_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<SQL
            CREATE TABLE detalle_ventas (
                id              INT AUTO_INCREMENT PRIMARY KEY,
                venta_id        INT           NOT NULL,
                producto_id     INT           NOT NULL,
                lote_id         INT           NOT NULL,
                cantidad        INT           NOT NULL,
                precio_unitario DECIMAL(12,2) NOT NULL,
                porcentaje_iva  DECIMAL(5,2)  NOT NULL,
                base_gravable   DECIMAL(12,2) NOT NULL,
                valor_iva       DECIMAL(12,2) NOT NULL,
                subtotal        DECIMAL(12,2) NOT NULL,
                INDEX idx_detalle_venta (venta_id),
                INDEX idx_detalle_producto (producto_id),
                INDEX idx_detalle_lote (lote_id),
                CONSTRAINT fk_detalle_venta    FOREIGN KEY (venta_id)    REFERENCES ventas (id)    ON DELETE RESTRICT,
                CONSTRAINT fk_detalle_producto FOREIGN KEY (producto_id) REFERENCES productos (id) ON DELETE RESTRICT,
                CONSTRAINT fk_detalle_lote     FOREIGN KEY (lote_id)     REFERENCES lotes (id)     ON DELETE RESTRICT,
                CONSTRAINT ck_detalle_cantidad CHECK (cantidad > 0),
                CONSTRAINT ck_detalle_valores  CHECK (precio_unitario >= 0 AND base_gravable >= 0
                                                  AND valor_iva >= 0 AND subtotal >= 0)
            ) ENGINE=InnoDB;
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('detalle_ventas');
    }
};
```

- [ ] **Step 4: `movimientos_inventario`**

```php
<?php
// database/migrations/2026_11_27_000017_create_movimientos_inventario_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<SQL
            CREATE TABLE movimientos_inventario (
                id          INT AUTO_INCREMENT PRIMARY KEY,
                producto_id INT         NOT NULL,
                lote_id     INT         NOT NULL,
                tipo        VARCHAR(20) NOT NULL,
                cantidad    INT         NOT NULL,
                fecha       DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
                motivo      VARCHAR(255),
                usuario_id  INT         NOT NULL,
                INDEX idx_movimientos_producto (producto_id),
                INDEX idx_movimientos_lote (lote_id),
                INDEX idx_movimientos_fecha (fecha),
                CONSTRAINT fk_movimientos_producto FOREIGN KEY (producto_id) REFERENCES productos (id) ON DELETE RESTRICT,
                CONSTRAINT fk_movimientos_lote     FOREIGN KEY (lote_id)     REFERENCES lotes (id)     ON DELETE RESTRICT,
                CONSTRAINT fk_movimientos_usuario  FOREIGN KEY (usuario_id)  REFERENCES usuarios (id)  ON DELETE RESTRICT,
                CONSTRAINT ck_movimientos_tipo     CHECK (tipo IN ('entrada', 'salida',
                                                                   'ajuste_positivo', 'ajuste_negativo',
                                                                   'baja_vencimiento', 'devolucion')),
                CONSTRAINT ck_movimientos_cantidad CHECK (cantidad > 0),
                CONSTRAINT ck_movimientos_motivo   CHECK (tipo IN ('entrada', 'salida') OR motivo IS NOT NULL)
            ) ENGINE=InnoDB;
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('movimientos_inventario');
    }
};
```

- [ ] **Step 5: Run and verify**

```bash
php artisan migrate:fresh
```

Expected: seventeen tables created, no errors.

- [ ] **Step 6: Commit**

```bash
git add database/migrations
git commit -m "feat(db): add clientes, ventas, detalle_ventas, movimientos_inventario migrations"
```

---

### Task 9: Migrations — opiniones, solicitudes_insignia, mensajes

**Files:**
- Create: `database/migrations/2026_11_27_000018_create_opiniones_table.php`
- Create: `database/migrations/2026_11_27_000019_create_solicitudes_insignia_table.php`
- Create: `database/migrations/2026_11_27_000020_create_mensajes_table.php`

- [ ] **Step 1: `opiniones`**

```php
<?php
// database/migrations/2026_11_27_000018_create_opiniones_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<SQL
            CREATE TABLE opiniones (
                id           INT AUTO_INCREMENT PRIMARY KEY,
                producto_id  INT           NOT NULL,
                usuario_id   INT           NOT NULL,
                calificacion SMALLINT      NOT NULL,
                comentario   VARCHAR(1000) NOT NULL,
                fecha        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
                estado       VARCHAR(20)   NOT NULL DEFAULT 'activo',
                UNIQUE KEY uq_opiniones_producto_usuario (producto_id, usuario_id),
                CONSTRAINT fk_opiniones_producto FOREIGN KEY (producto_id) REFERENCES productos (id) ON DELETE RESTRICT,
                CONSTRAINT fk_opiniones_usuario  FOREIGN KEY (usuario_id)  REFERENCES usuarios (id)  ON DELETE RESTRICT,
                CONSTRAINT ck_opiniones_estado   CHECK (estado IN ('activo', 'inactivo')),
                CONSTRAINT ck_opiniones_califica CHECK (calificacion BETWEEN 1 AND 5)
            ) ENGINE=InnoDB;
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('opiniones');
    }
};
```

- [ ] **Step 2: `solicitudes_insignia`**

```php
<?php
// database/migrations/2026_11_27_000019_create_solicitudes_insignia_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<SQL
            CREATE TABLE solicitudes_insignia (
                id               INT AUTO_INCREMENT PRIMARY KEY,
                usuario_id       INT           NOT NULL,
                motivo           VARCHAR(1000) NOT NULL,
                estado           VARCHAR(20)   NOT NULL DEFAULT 'pendiente',
                fecha_solicitud  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
                revisado_por     INT,
                fecha_resolucion DATETIME,
                observacion      VARCHAR(500),
                usuario_pendiente INT GENERATED ALWAYS AS
                    (CASE WHEN estado = 'pendiente' THEN usuario_id ELSE NULL END) STORED,
                UNIQUE KEY uq_solicitud_pendiente (usuario_pendiente),
                INDEX idx_solicitudes_usuario (usuario_id),
                INDEX idx_solicitudes_estado (estado),
                CONSTRAINT fk_solicitudes_usuario  FOREIGN KEY (usuario_id)   REFERENCES usuarios (id) ON DELETE RESTRICT,
                CONSTRAINT fk_solicitudes_revisor  FOREIGN KEY (revisado_por) REFERENCES usuarios (id) ON DELETE RESTRICT,
                CONSTRAINT ck_solicitudes_estado   CHECK (estado IN ('pendiente', 'aprobada', 'rechazada')),
                CONSTRAINT ck_solicitudes_resuelta CHECK (
                    (estado =  'pendiente' AND revisado_por IS NULL     AND fecha_resolucion IS NULL)
                 OR (estado <> 'pendiente' AND revisado_por IS NOT NULL AND fecha_resolucion IS NOT NULL)
                )
            ) ENGINE=InnoDB;
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('solicitudes_insignia');
    }
};
```

- [ ] **Step 3: `mensajes`**

```php
<?php
// database/migrations/2026_11_27_000020_create_mensajes_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<SQL
            CREATE TABLE mensajes (
                id              INT AUTO_INCREMENT PRIMARY KEY,
                remitente_id    INT           NOT NULL,
                destinatario_id INT,
                hilo_usuario_id INT           NOT NULL,
                contenido       VARCHAR(1000) NOT NULL,
                fecha           DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
                leido           BOOLEAN       NOT NULL DEFAULT FALSE,
                INDEX idx_mensajes_hilo_fecha (hilo_usuario_id, fecha),
                INDEX idx_mensajes_destinatario_leido (destinatario_id, leido),
                CONSTRAINT fk_mensajes_remitente    FOREIGN KEY (remitente_id)    REFERENCES usuarios (id) ON DELETE RESTRICT,
                CONSTRAINT fk_mensajes_destinatario FOREIGN KEY (destinatario_id) REFERENCES usuarios (id) ON DELETE RESTRICT,
                CONSTRAINT fk_mensajes_hilo         FOREIGN KEY (hilo_usuario_id) REFERENCES usuarios (id) ON DELETE RESTRICT,
                CONSTRAINT ck_mensajes_destinatario CHECK (destinatario_id IS NULL OR destinatario_id <> remitente_id),
                CONSTRAINT ck_mensajes_contenido    CHECK (CHAR_LENGTH(TRIM(contenido)) > 0)
            ) ENGINE=InnoDB;
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('mensajes');
    }
};
```

- [ ] **Step 4: Run and verify — all 20 tables**

```bash
php artisan migrate:fresh
php artisan tinker --execute="echo count(DB::select('SHOW TABLES'));"
```

Expected: `20` tables (21 counting Laravel's own `migrations` table — confirm with `SHOW TABLES` if the count looks off, the extra one is `migrations`).

- [ ] **Step 5: Commit**

```bash
git add database/migrations
git commit -m "feat(db): add opiniones, solicitudes_insignia, mensajes migrations — schema complete (20 tables)"
```

---

### Task 10: Seeders — roles, permisos, rol_permisos, admin user, minimal seed data

**Files:**
- Create: `database/seeders/RolesPermisosSeeder.php`
- Create: `database/seeders/UsuarioAdminSeeder.php`
- Create: `database/seeders/DatosArranqueSeeder.php`
- Modify: `database/seeders/DatabaseSeeder.php`
- Test: `tests/Feature/SeedersTest.php`

- [ ] **Step 1: Write the failing test**

```php
<?php
// tests/Feature/SeedersTest.php

use App\Models\Usuario;
use Illuminate\Support\Facades\Hash;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('seeding creates 3 roles, 29 permisos and the admin user with a working password', function () {
    $this->seed();

    expect(DB::table('roles')->count())->toBe(3);
    expect(DB::table('permisos')->count())->toBe(29);
    expect(DB::table('rol_permisos')->where('rol_id', 1)->count())->toBe(26);
    expect(DB::table('rol_permisos')->where('rol_id', 2)->count())->toBe(8);
    expect(DB::table('rol_permisos')->where('rol_id', 3)->count())->toBe(3);

    $admin = Usuario::where('email', 'admin@cafesigev.com')->first();
    expect($admin)->not->toBeNull();
    expect(Hash::check('CafeSigev2026!', $admin->password_hash))->toBeTrue();
    expect($admin->estado)->toBe('activo');
});
```

Note: this test references `App\Models\Usuario`, created in Task 11. Skip running this test until Task 11 is done — write it now so Task 11's model lands with a test already waiting for it.

- [ ] **Step 2: `RolesPermisosSeeder`**

```php
<?php
// database/seeders/RolesPermisosSeeder.php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RolesPermisosSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('roles')->insert([
            ['id' => 1, 'nombre' => 'Administrador'],
            ['id' => 2, 'nombre' => 'Vendedor'],
            ['id' => 3, 'nombre' => 'Cliente'],
        ]);

        $permisos = [
            ['codigo' => 'USR_ADMINISTRAR',       'modulo' => 'Usuarios',    'descripcion' => 'Crear, editar y desactivar usuarios y asignar sus roles'],
            ['codigo' => 'ROL_ADMINISTRAR',       'modulo' => 'Usuarios',    'descripcion' => 'Modificar los permisos de cada rol'],
            ['codigo' => 'EMP_ADMINISTRAR',       'modulo' => 'Facturación', 'descripcion' => 'Editar los datos del emisor que salen en la factura'],
            ['codigo' => 'RES_ADMINISTRAR',       'modulo' => 'Facturación', 'descripcion' => 'Registrar y activar resoluciones de facturación'],
            ['codigo' => 'CAT_ADMINISTRAR',       'modulo' => 'Categorías',  'descripcion' => 'Administrar las líneas comerciales'],
            ['codigo' => 'ETQ_ADMINISTRAR',       'modulo' => 'Etiquetas',   'descripcion' => 'Administrar tipos de etiqueta y etiquetas'],
            ['codigo' => 'PRO_CREAR',             'modulo' => 'Productos',   'descripcion' => 'Registrar cafés nuevos'],
            ['codigo' => 'PRO_EDITAR',            'modulo' => 'Productos',   'descripcion' => 'Modificar cafés existentes y sus etiquetas'],
            ['codigo' => 'PRO_DESACTIVAR',        'modulo' => 'Productos',   'descripcion' => 'Retirar un café del catálogo'],
            ['codigo' => 'PRO_VER_COSTOS',        'modulo' => 'Productos',   'descripcion' => 'Ver el precio de compra y los márgenes'],
            ['codigo' => 'FIN_ADMINISTRAR',       'modulo' => 'Fincas',      'descripcion' => 'Administrar fincas y asignarles su caficultor'],
            ['codigo' => 'CLI_CREAR',             'modulo' => 'Clientes',    'descripcion' => 'Registrar clientes'],
            ['codigo' => 'CLI_EDITAR',            'modulo' => 'Clientes',    'descripcion' => 'Modificar datos de clientes'],
            ['codigo' => 'CLI_DESACTIVAR',        'modulo' => 'Clientes',    'descripcion' => 'Desactivar un cliente'],
            ['codigo' => 'INV_CONSULTAR',         'modulo' => 'Inventario',  'descripcion' => 'Consultar existencias, lotes y movimientos'],
            ['codigo' => 'INV_ENTRADA',           'modulo' => 'Inventario',  'descripcion' => 'Registrar entrada de mercancía y crear lotes'],
            ['codigo' => 'INV_AJUSTAR',           'modulo' => 'Inventario',  'descripcion' => 'Registrar ajustes, bajas por vencimiento y devoluciones'],
            ['codigo' => 'VTA_REGISTRAR',         'modulo' => 'Ventas',      'descripcion' => 'Registrar una venta y emitir su factura'],
            ['codigo' => 'VTA_CONSULTAR_PROPIAS', 'modulo' => 'Ventas',      'descripcion' => 'Consultar las ventas registradas por uno mismo'],
            ['codigo' => 'VTA_CONSULTAR_TODAS',   'modulo' => 'Ventas',      'descripcion' => 'Consultar las ventas de todos los vendedores'],
            ['codigo' => 'VTA_ANULAR',            'modulo' => 'Ventas',      'descripcion' => 'Anular una venta y devolver el café a su lote'],
            ['codigo' => 'VTA_REIMPRIMIR',        'modulo' => 'Ventas',      'descripcion' => 'Reimprimir o descargar una factura ya emitida'],
            ['codigo' => 'RPT_VER',               'modulo' => 'Reportes',    'descripcion' => 'Consultar los reportes del sistema'],
            ['codigo' => 'OPI_PUBLICAR',          'modulo' => 'Opiniones',   'descripcion' => 'Publicar y editar opiniones propias'],
            ['codigo' => 'OPI_MODERAR',           'modulo' => 'Opiniones',   'descripcion' => 'Desactivar opiniones de cualquier cliente'],
            ['codigo' => 'INS_SOLICITAR',         'modulo' => 'Insignias',   'descripcion' => 'Solicitar la insignia de barista'],
            ['codigo' => 'INS_APROBAR',           'modulo' => 'Insignias',   'descripcion' => 'Aprobar o rechazar solicitudes de insignia'],
            ['codigo' => 'MSG_ESCRIBIR',          'modulo' => 'Mensajería',  'descripcion' => 'Escribir a la tienda desde la cuenta de cliente'],
            ['codigo' => 'MSG_ATENDER',           'modulo' => 'Mensajería',  'descripcion' => 'Leer y responder la bandeja de mensajes de los clientes'],
        ];
        DB::table('permisos')->insert($permisos);

        $idsExcluidosAdmin = DB::table('permisos')
            ->whereIn('codigo', ['OPI_PUBLICAR', 'INS_SOLICITAR', 'MSG_ESCRIBIR'])
            ->pluck('id');
        DB::table('permisos')
            ->whereNotIn('id', $idsExcluidosAdmin)
            ->pluck('id')
            ->each(fn ($permisoId) => DB::table('rol_permisos')->insert(['rol_id' => 1, 'permiso_id' => $permisoId]));

        $codigosVendedor = ['PRO_VER_COSTOS', 'CLI_CREAR', 'CLI_EDITAR', 'INV_CONSULTAR',
            'VTA_REGISTRAR', 'VTA_CONSULTAR_PROPIAS', 'VTA_REIMPRIMIR', 'MSG_ATENDER'];
        DB::table('permisos')
            ->whereIn('codigo', $codigosVendedor)
            ->pluck('id')
            ->each(fn ($permisoId) => DB::table('rol_permisos')->insert(['rol_id' => 2, 'permiso_id' => $permisoId]));

        $codigosCliente = ['OPI_PUBLICAR', 'INS_SOLICITAR', 'MSG_ESCRIBIR'];
        DB::table('permisos')
            ->whereIn('codigo', $codigosCliente)
            ->pluck('id')
            ->each(fn ($permisoId) => DB::table('rol_permisos')->insert(['rol_id' => 3, 'permiso_id' => $permisoId]));
    }
}
```

- [ ] **Step 3: `UsuarioAdminSeeder`**

```php
<?php
// database/seeders/UsuarioAdminSeeder.php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UsuarioAdminSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('usuarios')->insert([
            'nombre'        => 'Administrador del sistema',
            'email'         => 'admin@cafesigev.com',
            'password_hash' => Hash::make('CafeSigev2026!'),
            'rol_id'        => 1,
            'estado'        => 'activo',
            'created_at'    => now(),
        ]);
    }
}
```

- [ ] **Step 4: `DatosArranqueSeeder`** (empresa, resolución, cliente genérico, categorías, etiquetas)

```php
<?php
// database/seeders/DatosArranqueSeeder.php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatosArranqueSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('empresa')->insert([
            'nit' => '901234567',
            'digito_verificacion' => '8',
            'razon_social' => 'Cafés Tradición S.A.S.',
            'nombre_comercial' => 'Cafés Tradición',
            'direccion' => 'Calle 5 # 38-25',
            'telefono' => '3155551234',
            'email' => 'facturacion@cafestradicion.com',
            'municipio' => 'Cali',
            'departamento' => 'Valle del Cauca',
            'regimen' => 'Responsable de IVA',
            'responsable_iva' => true,
            'fila_unica' => 1,
        ]);

        $adminId = DB::table('usuarios')->where('email', 'admin@cafesigev.com')->value('id');
        DB::table('resoluciones_facturacion')->insert([
            'numero' => '18764000001234',
            'vendedor_id' => $adminId,
            'prefijo' => 'FE',
            'rango_desde' => 1,
            'rango_hasta' => 5000,
            'consecutivo_actual' => 0,
            'fecha_desde' => '2026-01-01',
            'fecha_hasta' => '2027-12-31',
            'estado' => 'activa',
        ]);

        DB::table('clientes')->insert([
            'tipo_documento' => 'CC',
            'documento' => '222222222',
            'nombre' => 'Consumidor final',
            'estado' => 'activo',
        ]);

        DB::table('categorias')->insert([
            ['nombre' => 'Café en grano',        'descripcion' => 'Grano entero, sin moler'],
            ['nombre' => 'Café molido',          'descripcion' => 'Molido listo para preparar'],
            ['nombre' => 'Cápsulas',             'descripcion' => 'Café en cápsulas monodosis'],
            ['nombre' => 'Insumos y accesorios', 'descripcion' => 'Filtros, tazas y equipos de preparación'],
        ]);

        $tiposEtiqueta = [
            ['nombre' => 'Especie',            'descripcion' => 'Especie botánica del café',                          'seleccion_multiple' => false, 'orden' => 1],
            ['nombre' => 'Variedad',           'descripcion' => 'Variedad o cultivar dentro de la especie',           'seleccion_multiple' => true,  'orden' => 2],
            ['nombre' => 'Origen',             'descripcion' => 'Región o finca de procedencia',                      'seleccion_multiple' => true,  'orden' => 3],
            ['nombre' => 'Altitud',            'descripcion' => 'Franja de altura del cultivo',                       'seleccion_multiple' => false, 'orden' => 4],
            ['nombre' => 'Proceso',            'descripcion' => 'Método de beneficio y fermentación tras la cosecha', 'seleccion_multiple' => true,  'orden' => 5],
            ['nombre' => 'Perfil de tueste',   'descripcion' => 'Grado de tueste aplicado por el tostador',           'seleccion_multiple' => false, 'orden' => 6],
            ['nombre' => 'Notas de cata',      'descripcion' => 'Descriptores sensoriales percibidos en taza',        'seleccion_multiple' => true,  'orden' => 7],
            ['nombre' => 'Puntaje',            'descripcion' => 'Banda de puntuación según la escala de la SCA',      'seleccion_multiple' => false, 'orden' => 8],
            ['nombre' => 'Certificación',      'descripcion' => 'Sellos y certificaciones del lote o del productor',  'seleccion_multiple' => true,  'orden' => 9],
            ['nombre' => 'Método recomendado', 'descripcion' => 'Preparaciones en las que este café se luce',         'seleccion_multiple' => true,  'orden' => 10],
        ];
        DB::table('tipos_etiqueta')->insert($tiposEtiqueta);
    }
}
```

- [ ] **Step 5: Wire up `DatabaseSeeder`**

```php
<?php
// database/seeders/DatabaseSeeder.php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesPermisosSeeder::class,
            UsuarioAdminSeeder::class,
            DatosArranqueSeeder::class,
        ]);
    }
}
```

- [ ] **Step 6: Run and verify (after Task 11's `Usuario` model exists)**

```bash
php artisan test tests/Feature/SeedersTest.php
```

Expected: PASS (1 test, 8 assertions).

- [ ] **Step 7: Commit**

```bash
git add database/seeders tests/Feature/SeedersTest.php
git commit -m "feat(db): add seeders for roles, permisos, admin user and bootstrap data"
```

---

### Task 11: `Usuario`, `Rol`, `Permiso` Eloquent models

**Files:**
- Create: `app/Models/Usuario.php`
- Create: `app/Models/Rol.php`
- Create: `app/Models/Permiso.php`
- Modify: `config/auth.php`
- Test: `tests/Feature/UsuarioModelTest.php`

- [ ] **Step 1: Write the failing test**

```php
<?php
// tests/Feature/UsuarioModelTest.php

use App\Models\Usuario;
use Illuminate\Support\Facades\Hash;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('usuario authenticates against password_hash and exposes its role permission codes', function () {
    $this->seed();

    $admin = Usuario::where('email', 'admin@cafesigev.com')->first();

    expect($admin->getAuthPassword())->toBe($admin->password_hash);
    expect(Hash::check('CafeSigev2026!', $admin->getAuthPassword()))->toBeTrue();
    expect($admin->rol->nombre)->toBe('Administrador');
    expect($admin->rol->permisos()->pluck('codigo'))->toHaveCount(26);
    expect($admin->timestamps)->toBeFalse();
});
```

- [ ] **Step 2: Run test to verify it fails**

```bash
php artisan test tests/Feature/UsuarioModelTest.php
```

Expected: FAIL with `Class "App\Models\Usuario" not found`.

- [ ] **Step 3: `Rol` model**

```php
<?php
// app/Models/Rol.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Rol extends Model
{
    protected $table = 'roles';
    public $timestamps = false;
    protected $fillable = ['nombre'];

    public function permisos(): BelongsToMany
    {
        return $this->belongsToMany(Permiso::class, 'rol_permisos', 'rol_id', 'permiso_id');
    }
}
```

- [ ] **Step 4: `Permiso` model**

```php
<?php
// app/Models/Permiso.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Permiso extends Model
{
    protected $table = 'permisos';
    public $timestamps = false;
    protected $fillable = ['codigo', 'modulo', 'descripcion'];
}
```

- [ ] **Step 5: `Usuario` model**

```php
<?php
// app/Models/Usuario.php

namespace App\Models;

use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Usuario extends Authenticatable implements AuthenticatableContract
{
    protected $table = 'usuarios';
    public $timestamps = false;
    protected $fillable = ['nombre', 'email', 'password_hash', 'rol_id', 'estado'];
    protected $hidden = ['password_hash'];

    public function rol(): BelongsTo
    {
        return $this->belongsTo(Rol::class, 'rol_id');
    }

    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    public function codigosPermiso(): array
    {
        return $this->rol->permisos()->pluck('codigo')->all();
    }
}
```

- [ ] **Step 6: Point the auth guard at the new model**

In `config/auth.php`, change the `users` provider:

```php
'providers' => [
    'users' => [
        'driver' => 'eloquent',
        'model' => App\Models\Usuario::class,
    ],
],
```

- [ ] **Step 7: Run test to verify it passes**

```bash
php artisan test tests/Feature/UsuarioModelTest.php tests/Feature/SeedersTest.php
```

Expected: both PASS.

- [ ] **Step 8: Commit**

```bash
git add app/Models config/auth.php tests/Feature/UsuarioModelTest.php
git commit -m "feat(auth): add Usuario, Rol, Permiso models and point the guard at Usuario"
```

---

### Task 12: `Autorizacion` helper (session-based permission check)

**Files:**
- Create: `app/Support/Autorizacion.php`
- Test: `tests/Unit/AutorizacionTest.php`

- [ ] **Step 1: Write the failing test**

```php
<?php
// tests/Unit/AutorizacionTest.php

use App\Support\Autorizacion;

test('tienePermiso reads the session permission set, never the role name', function () {
    session(['permisos' => ['VTA_REGISTRAR', 'VTA_CONSULTAR_PROPIAS']]);

    expect(Autorizacion::tienePermiso('VTA_REGISTRAR'))->toBeTrue();
    expect(Autorizacion::tienePermiso('VTA_ANULAR'))->toBeFalse();
});

test('tienePermiso is false with no session permissions set', function () {
    expect(Autorizacion::tienePermiso('VTA_REGISTRAR'))->toBeFalse();
});
```

- [ ] **Step 2: Run test to verify it fails**

```bash
php artisan test tests/Unit/AutorizacionTest.php
```

Expected: FAIL with `Class "App\Support\Autorizacion" not found`.

- [ ] **Step 3: Implement the helper**

```php
<?php
// app/Support/Autorizacion.php

namespace App\Support;

class Autorizacion
{
    public static function tienePermiso(string $codigo): bool
    {
        return in_array($codigo, session('permisos', []), true);
    }
}
```

- [ ] **Step 4: Run test to verify it passes**

```bash
php artisan test tests/Unit/AutorizacionTest.php
```

Expected: PASS (2 tests).

- [ ] **Step 5: Commit**

```bash
git add app/Support tests/Unit/AutorizacionTest.php
git commit -m "feat(auth): add Autorizacion::tienePermiso session helper"
```

---

### Task 13: `LoginController` and auth routes

**Files:**
- Create: `app/Http/Controllers/Auth/LoginController.php`
- Create: `resources/views/auth/login.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/LoginTest.php`

- [ ] **Step 1: Write the failing tests**

```php
<?php
// tests/Feature/LoginTest.php

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed());

test('GET /login shows the form', function () {
    $this->get('/login')->assertStatus(200)->assertSee('form', escape: false);
});

test('correct credentials log in and load the role permission codes into session', function () {
    $response = $this->post('/login', [
        'email' => 'admin@cafesigev.com',
        'password' => 'CafeSigev2026!',
    ]);

    $response->assertRedirect('/');
    $this->assertAuthenticated();
    expect(session('permisos'))->toHaveCount(26);
});

test('wrong password shows a generic error and leaves no session', function () {
    $response = $this->post('/login', [
        'email' => 'admin@cafesigev.com',
        'password' => 'contraseña-equivocada',
    ]);

    $response->assertSessionHasErrors('email');
    expect(session('errors')->first('email'))->toBe('Usuario o contraseña incorrectos.');
    $this->assertGuest();
});

test('inactive user with correct password gets the same generic error', function () {
    Usuario::where('email', 'admin@cafesigev.com')->update(['estado' => 'inactivo']);

    $response = $this->post('/login', [
        'email' => 'admin@cafesigev.com',
        'password' => 'CafeSigev2026!',
    ]);

    expect(session('errors')->first('email'))->toBe('Usuario o contraseña incorrectos.');
    $this->assertGuest();
});

test('session id changes after authenticating', function () {
    $this->get('/login');
    $idAntes = session()->getId();

    $this->post('/login', [
        'email' => 'admin@cafesigev.com',
        'password' => 'CafeSigev2026!',
    ]);

    expect(session()->getId())->not->toBe($idAntes);
});

test('logout invalidates the session', function () {
    $this->post('/login', [
        'email' => 'admin@cafesigev.com',
        'password' => 'CafeSigev2026!',
    ]);
    $this->assertAuthenticated();

    $this->post('/logout');

    $this->assertGuest();
});
```

- [ ] **Step 2: Run tests to verify they fail**

```bash
php artisan test tests/Feature/LoginTest.php
```

Expected: FAIL — route `/login` does not exist (404s).

- [ ] **Step 3: Implement `LoginController`**

```php
<?php
// app/Http/Controllers/Auth/LoginController.php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    private const MENSAJE_GENERICO = 'Usuario o contraseña incorrectos.';

    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credenciales = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $usuario = Usuario::where('email', $credenciales['email'])->first();

        if (! $usuario
            || ! Hash::check($credenciales['password'], $usuario->getAuthPassword())
            || $usuario->estado !== 'activo'
        ) {
            throw ValidationException::withMessages(['email' => self::MENSAJE_GENERICO]);
        }

        Auth::login($usuario);
        $request->session()->regenerate();
        $request->session()->put('permisos', $usuario->codigosPermiso());

        return redirect('/');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
```

- [ ] **Step 4: Login view**

```blade
{{-- resources/views/auth/login.blade.php --}}
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>CaféSIGEV — Iniciar sesión</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="d-flex align-items-center justify-content-center" style="min-height: 100vh;">
    <div class="card shadow-sm" style="width: 24rem;">
        <div class="card-body">
            <h1 class="h4 card-title mb-3">CaféSIGEV</h1>

            @if ($errors->any())
                <div class="alert alert-danger">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('login.store') }}">
                @csrf
                <div class="mb-3">
                    <label for="email" class="form-label">Correo</label>
                    <input type="email" name="email" id="email" class="form-control" value="{{ old('email') }}" required autofocus>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Contraseña</label>
                    <input type="password" name="password" id="password" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">Entrar</button>
            </form>
        </div>
    </div>
</body>
</html>
```

- [ ] **Step 5: Routes**

```php
<?php
// routes/web.php

use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [LoginController::class, 'create'])->name('login')->middleware('guest');
Route::post('/login', [LoginController::class, 'store'])->name('login.store')->middleware('guest');
Route::post('/logout', [LoginController::class, 'destroy'])->name('logout')->middleware('auth');

Route::get('/', fn () => 'CaféSIGEV — esqueleto en pie.')->middleware('auth');
```

- [ ] **Step 6: Run tests to verify they pass**

```bash
php artisan test tests/Feature/LoginTest.php
```

Expected: PASS (6 tests).

- [ ] **Step 7: Commit**

```bash
git add app/Http/Controllers/Auth resources/views/auth routes/web.php tests/Feature/LoginTest.php
git commit -m "feat(auth): add LoginController, login view and auth routes"
```

---

### Task 14: `ZonaAcceso` middleware (the four access zones)

**Files:**
- Create: `app/Http/Middleware/ZonaAcceso.php`
- Modify: `bootstrap/app.php` (register the middleware alias)
- Modify: `routes/web.php` (add placeholder routes to prove the zones — removed/replaced when each real module lands)
- Test: `tests/Feature/ZonaAccesoTest.php`

- [ ] **Step 1: Write the failing tests**

```php
<?php
// tests/Feature/ZonaAccesoTest.php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed());

test('a protected route redirects a guest to /login', function () {
    $this->get('/productos')->assertRedirect('/login');
});

test('personal zone is reachable by Vendedor', function () {
    $this->postJson('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/logout');

    $this->post('/login', ['email' => 'vendedor@cafesigev.com', 'password' => 'Vendedor2026!']);

    $this->get('/productos')->assertOk();
});

test('administrador-only zone returns 403 for a Vendedor session, not 404', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'vendedor@cafesigev.com', 'password' => 'Vendedor2026!']);

    $this->get('/usuarios')->assertForbidden();
});

test('administrador-only zone is reachable by Administrador', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $this->get('/usuarios')->assertOk();
});
```

- [ ] **Step 2: Run tests to verify they fail**

```bash
php artisan test tests/Feature/ZonaAccesoTest.php
```

Expected: FAIL — `/productos` and `/usuarios` don't exist yet (404s).

- [ ] **Step 3: Implement the middleware**

```php
<?php
// app/Http/Middleware/ZonaAcceso.php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ZonaAcceso
{
    private const ROLES_POR_ZONA = [
        'cliente' => ['Administrador', 'Vendedor', 'Cliente'],
        'personal' => ['Administrador', 'Vendedor'],
        'administrador' => ['Administrador'],
    ];

    public function handle(Request $request, Closure $next, string $zona): Response
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $rolesPermitidos = self::ROLES_POR_ZONA[$zona] ?? [];

        if (! in_array(Auth::user()->rol->nombre, $rolesPermitidos, true)) {
            abort(403);
        }

        return $next($request);
    }
}
```

- [ ] **Step 4: Register the middleware alias**

```php
<?php
// bootstrap/app.php — inside ->withMiddleware(function (Middleware $middleware) { ... })

$middleware->alias([
    'zona' => \App\Http\Middleware\ZonaAcceso::class,
]);
```

- [ ] **Step 5: Add placeholder zone routes**

These are **temporary stand-ins** to prove the middleware works, per the skeleton's acceptance criteria — they return plain text, not real pages, and get replaced by real controllers when `01-USR-Usuarios` and `03-PRO-Productos` are built.

```php
<?php
// routes/web.php — append

Route::get('/productos', fn () => 'Zona personal: OK')->middleware(['auth', 'zona:personal']);
Route::get('/usuarios', fn () => 'Zona administrador: OK')->middleware(['auth', 'zona:administrador']);
```

- [ ] **Step 6: Run tests to verify they pass**

```bash
php artisan test tests/Feature/ZonaAccesoTest.php
```

Expected: PASS (4 tests).

- [ ] **Step 7: Create the 403 error view** (so `abort(403)` renders something other than Laravel's default debug page in production)

```blade
{{-- resources/views/errors/403.blade.php --}}
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>403 — Acceso denegado</title>
    @vite(['resources/css/app.css'])
</head>
<body class="d-flex align-items-center justify-content-center" style="min-height: 100vh;">
    <div class="text-center">
        <h1 class="display-4">403</h1>
        <p class="lead">No tienes permiso para acceder a esta página.</p>
        <a href="{{ url('/') }}" class="btn btn-outline-secondary">Volver al inicio</a>
    </div>
</body>
</html>
```

- [ ] **Step 8: Commit**

```bash
git add app/Http/Middleware bootstrap/app.php routes/web.php resources/views/errors/403.blade.php tests/Feature/ZonaAccesoTest.php
git commit -m "feat(auth): add ZonaAcceso middleware enforcing the four access zones"
```

---

### Task 15: Layout with permission-aware menu

**Files:**
- Create: `resources/views/layouts/app.blade.php`
- Create: `resources/views/partials/cabecera.blade.php`
- Create: `resources/views/partials/menu.blade.php`
- Create: `resources/views/partials/pie.blade.php`
- Modify: `routes/web.php` (`/` renders the layout instead of a plain string)
- Test: `tests/Feature/MenuTest.php`

- [ ] **Step 1: Write the failing tests**

```php
<?php
// tests/Feature/MenuTest.php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed());

test('the menu shows Reportes for an Administrador, who has RPT_VER', function () {
    $this->post('/login', ['email' => 'admin@cafesigev.com', 'password' => 'CafeSigev2026!']);

    $this->get('/')->assertSee('Reportes');
});

test('the menu hides Reportes for a Vendedor, who lacks RPT_VER', function () {
    DB::table('usuarios')->insert([
        'nombre' => 'Vendedor Uno', 'email' => 'vendedor@cafesigev.com',
        'password_hash' => bcrypt('Vendedor2026!'), 'rol_id' => 2, 'estado' => 'activo', 'created_at' => now(),
    ]);
    $this->post('/login', ['email' => 'vendedor@cafesigev.com', 'password' => 'Vendedor2026!']);

    $this->get('/')->assertDontSee('Reportes');
});
```

- [ ] **Step 2: Run tests to verify they fail**

```bash
php artisan test tests/Feature/MenuTest.php
```

Expected: FAIL — `/` currently returns the plain-text placeholder from Task 13, no "Reportes" anywhere.

- [ ] **Step 3: `menu.blade.php`** (hides exactly what the middleware blocks — one source of truth, per Reglas-Tecnicas.md)

```blade
{{-- resources/views/partials/menu.blade.php --}}
<nav class="navbar navbar-expand-lg navbar-light bg-light">
    <div class="container-fluid">
        <a class="navbar-brand" href="{{ url('/') }}">CaféSIGEV</a>
        <ul class="navbar-nav">
            @if (\App\Support\Autorizacion::tienePermiso('VTA_REGISTRAR'))
                <li class="nav-item"><a class="nav-link" href="{{ url('/ventas') }}">Ventas</a></li>
            @endif
            @if (\App\Support\Autorizacion::tienePermiso('RPT_VER'))
                <li class="nav-item"><a class="nav-link" href="{{ url('/reportes') }}">Reportes</a></li>
            @endif
            @if (\App\Support\Autorizacion::tienePermiso('USR_ADMINISTRAR'))
                <li class="nav-item"><a class="nav-link" href="{{ url('/usuarios') }}">Usuarios</a></li>
            @endif
        </ul>
        <form method="POST" action="{{ route('logout') }}" class="ms-auto">
            @csrf
            <button type="submit" class="btn btn-outline-secondary btn-sm">Salir</button>
        </form>
    </div>
</nav>
```

- [ ] **Step 4: `cabecera.blade.php` and `pie.blade.php`**

```blade
{{-- resources/views/partials/cabecera.blade.php --}}
<header class="container-fluid bg-dark text-white py-2">
    <span>CaféSIGEV — Sesión: {{ auth()->user()->nombre }} ({{ auth()->user()->rol->nombre }})</span>
</header>
```

```blade
{{-- resources/views/partials/pie.blade.php --}}
<footer class="container-fluid text-center text-muted py-3 mt-auto">
    <small>CaféSIGEV &copy; {{ date('Y') }}</small>
</footer>
```

- [ ] **Step 5: `layouts/app.blade.php`**

```blade
{{-- resources/views/layouts/app.blade.php --}}
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>@yield('titulo', 'CaféSIGEV')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="d-flex flex-column" style="min-height: 100vh;">
    @include('partials.cabecera')
    @include('partials.menu')

    <main class="container-fluid flex-grow-1 py-4">
        @yield('contenido')
    </main>

    @include('partials.pie')
</body>
</html>
```

- [ ] **Step 6: A minimal home view and the updated route**

```blade
{{-- resources/views/inicio.blade.php --}}
@extends('layouts.app')

@section('titulo', 'Inicio')

@section('contenido')
    <h1>CaféSIGEV — esqueleto en pie.</h1>
@endsection
```

```php
<?php
// routes/web.php — replace the closure for '/'

Route::get('/', fn () => view('inicio'))->middleware('auth');
```

- [ ] **Step 7: Run tests to verify they pass**

```bash
php artisan test tests/Feature/MenuTest.php
```

Expected: PASS (2 tests).

- [ ] **Step 8: Commit**

```bash
git add resources/views routes/web.php tests/Feature/MenuTest.php
git commit -m "feat(ui): add Blade layout with permission-aware menu"
```

---

### Task 16: 404 and 500 error views

**Files:**
- Create: `resources/views/errors/404.blade.php`
- Create: `resources/views/errors/500.blade.php`

- [ ] **Step 1: `404.blade.php`**

```blade
{{-- resources/views/errors/404.blade.php --}}
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>404 — No encontrado</title>
    @vite(['resources/css/app.css'])
</head>
<body class="d-flex align-items-center justify-content-center" style="min-height: 100vh;">
    <div class="text-center">
        <h1 class="display-4">404</h1>
        <p class="lead">Esta página no existe.</p>
        <a href="{{ url('/') }}" class="btn btn-outline-secondary">Volver al inicio</a>
    </div>
</body>
</html>
```

- [ ] **Step 2: `500.blade.php`**

```blade
{{-- resources/views/errors/500.blade.php --}}
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>500 — Error del servidor</title>
    @vite(['resources/css/app.css'])
</head>
<body class="d-flex align-items-center justify-content-center" style="min-height: 100vh;">
    <div class="text-center">
        <h1 class="display-4">500</h1>
        <p class="lead">Algo salió mal. Intenta de nuevo más tarde.</p>
    </div>
</body>
</html>
```

- [ ] **Step 3: Manual verification**

```bash
php artisan serve &
curl -s http://127.0.0.1:8000/ruta-inexistente | grep -o "Esta página no existe"
kill %1
```

Expected: prints the matched text (confirms the custom 404 view renders, `APP_DEBUG=false` would be required to see it outside local — note this for the README).

- [ ] **Step 4: Commit**

```bash
git add resources/views/errors
git commit -m "feat(ui): add custom 404 and 500 error views"
```

---

### Task 17: Config error message for a missing database (CA-2 equivalent)

**Files:**
- Test: `tests/Feature/ConfiguracionBaseDatosTest.php`

- [ ] **Step 1: Write the test**

A wrong `DB_DATABASE` must fail with a message that names the problem, not a bare `PDOException` trace. Laravel already does this by default — this test documents and locks that behavior for the skeleton instead of leaving it as a manual check.

```php
<?php
// tests/Feature/ConfiguracionBaseDatosTest.php

test('connecting to a non-existent database fails with a message naming the database', function () {
    config(['database.connections.mysql.database' => 'cafesigev_inexistente']);
    \Illuminate\Support\Facades\DB::purge('mysql');

    try {
        \Illuminate\Support\Facades\DB::connection('mysql')->select('SELECT 1');
        $this->fail('Expected a connection failure.');
    } catch (\Illuminate\Database\QueryException $e) {
        expect($e->getMessage())->toContain('cafesigev_inexistente');
    }
});
```

- [ ] **Step 2: Run and verify**

```bash
php artisan test tests/Feature/ConfiguracionBaseDatosTest.php
```

Expected: PASS — confirms Laravel's own `QueryException` message already names the missing database (`Unknown database 'cafesigev_inexistente'`), satisfying the original CA-2 requirement ("falla con un mensaje claro, no un NPE a mitad de consulta") without custom code.

- [ ] **Step 3: Commit**

```bash
git add tests/Feature/ConfiguracionBaseDatosTest.php
git commit -m "test(db): lock in that a missing database fails with a clear message"
```

---

### Task 18: README with setup instructions

**Files:**
- Modify: `README.md`

- [ ] **Step 1: Write the setup section**

```markdown
# CaféSIGEV (Laravel)

Reconstrucción en Laravel 12 del proyecto de grado CaféSIGEV. Este README cubre
el **esqueleto**: proyecto, base de datos, login. La documentación de negocio
vive en `../DevAI_nw/APP-CafeSIGEV-Laravel/`.

## Levantar el proyecto

1. `composer install`
2. `npm install`
3. Copiar `.env.example` a `.env` y ajustar `DB_PASSWORD` con la clave real de
   `cafesigev_app` (ver `MySQL/usuario-mcp.sql` en DevAI para cómo se crean los
   usuarios de base de datos).
4. `php artisan key:generate`
5. Crear la base de datos vacía: `CREATE DATABASE cafesigev CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;`
6. `php artisan migrate --seed`
7. `npm run build` (o `npm run dev` en desarrollo)
8. `php artisan serve`

Usuario administrador semilla: `admin@cafesigev.com` / `CafeSigev2026!` —
**cambiar esta contraseña antes de cualquier entorno distinto a desarrollo
local.**

## Pruebas

```bash
php artisan test
```

Requiere una base de datos de pruebas (`.env.testing` o `DB_DATABASE` separada)
porque las migraciones ejecutan `CREATE TABLE` reales, no fábricas en memoria.

## Qué NO incluye este esqueleto

Ningún CRUD de negocio (usuarios, productos, ventas, facturación, etc.). Ver
`docs/superpowers/specs/2026-11-27-esqueleto-laravel-design.md` para el alcance
exacto y el orden de los siguientes sub-proyectos.
```

- [ ] **Step 2: Commit**

```bash
git add README.md
git commit -m "docs: add setup instructions for the Laravel skeleton"
```

---

### Task 19: Full suite verification

- [ ] **Step 1: Run everything**

```bash
php artisan test
```

Expected: all tests across Tasks 10–17 pass (SeedersTest, UsuarioModelTest, AutorizacionTest, LoginTest, ZonaAccesoTest, MenuTest, ConfiguracionBaseDatosTest).

- [ ] **Step 2: Fresh-install smoke test**

```bash
php artisan migrate:fresh --seed
php artisan serve &
curl -s -o /dev/null -w "%{http_code}\n" http://127.0.0.1:8000/login
kill %1
```

Expected: `200`.

- [ ] **Step 3: No further commit needed** — this task is verification-only. If any test fails, fix the relevant task's code and re-commit there, not here.

---

## Plan Self-Review

**Spec coverage:**
- §4 Base de datos (20 tablas, seeders, `.env`) → Tasks 2–10, 18.
- §5 Autenticación (`Usuario`, `LoginController`, mensaje genérico, regeneración de sesión) → Tasks 11, 13.
- §6 Autorización (`tienePermiso`, `ZonaAcceso`, 403 no 404) → Tasks 12, 14.
- §7 Layout y vistas (Bootstrap, menú permission-aware, errores) → Tasks 1, 15, 16.
- §8 Testing (10 CAs) → CA-1/CA-3..CA-9 in Task 13–15 (`LoginTest`, `ZonaAccesoTest`, `MenuTest`); CA-2 (config error) in Task 17; CA-10 (menu hides options) in Task 15.
- §9 Fuera de alcance → respected: no business controllers, only two placeholder zone routes explicitly called out as temporary in Task 14.

**Placeholder scan:** no `TBD`/`TODO` in any step; every code block is complete and self-contained.

**Type consistency:** `Autorizacion::tienePermiso(string $codigo): bool` (Task 12) matches every call site in Task 15's menu partial. `Usuario::codigosPermiso(): array` (Task 11) matches its use in `LoginController::store()` (Task 13). `ZonaAcceso` middleware parameter name `zona` (Task 14) matches route definitions `zona:personal` / `zona:administrador`.
