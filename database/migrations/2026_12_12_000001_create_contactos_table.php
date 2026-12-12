<?php
// database/migrations/2026_12_12_000001_create_contactos_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<SQL
            CREATE TABLE contactos (
                id           INT AUTO_INCREMENT PRIMARY KEY,
                nombre       VARCHAR(100)  NOT NULL,
                email        VARCHAR(150)  NOT NULL,
                telefono     VARCHAR(30),
                tipo         VARCHAR(30)   NOT NULL,
                mensaje      VARCHAR(2000) NOT NULL,
                estado       VARCHAR(20)   NOT NULL DEFAULT 'pendiente',
                fecha        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
                atendido_por INT,
                atendido_en  DATETIME,
                INDEX idx_contactos_estado_fecha (estado, fecha),
                CONSTRAINT fk_contactos_atendido_por FOREIGN KEY (atendido_por) REFERENCES usuarios (id) ON DELETE RESTRICT,
                CONSTRAINT ck_contactos_tipo   CHECK (tipo IN ('vender_cafe', 'mayorista', 'alianza', 'otro')),
                CONSTRAINT ck_contactos_estado CHECK (estado IN ('pendiente', 'atendido')),
                CONSTRAINT ck_contactos_atendido CHECK (
                    (estado = 'pendiente' AND atendido_por IS NULL AND atendido_en IS NULL)
                    OR (estado = 'atendido' AND atendido_por IS NOT NULL AND atendido_en IS NOT NULL)
                )
            ) ENGINE=InnoDB;
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('contactos');
    }
};
