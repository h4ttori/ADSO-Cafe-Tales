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
