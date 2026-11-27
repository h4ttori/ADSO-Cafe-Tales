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
