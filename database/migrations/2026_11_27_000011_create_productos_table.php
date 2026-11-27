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
