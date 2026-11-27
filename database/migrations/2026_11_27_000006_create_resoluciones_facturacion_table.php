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
