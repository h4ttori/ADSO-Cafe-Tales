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
                -- NULL salvo cuando estado='pendiente': MySQL no tiene índices
                -- únicos parciales, así que esta columna generada + el UNIQUE
                -- de abajo son el equivalente a "una sola solicitud pendiente
                -- por usuario".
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
