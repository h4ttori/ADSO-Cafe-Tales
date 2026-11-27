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
