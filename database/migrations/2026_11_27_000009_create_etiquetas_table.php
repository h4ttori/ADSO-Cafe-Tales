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
