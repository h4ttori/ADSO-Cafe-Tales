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
