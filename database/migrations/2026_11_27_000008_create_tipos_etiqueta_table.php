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
