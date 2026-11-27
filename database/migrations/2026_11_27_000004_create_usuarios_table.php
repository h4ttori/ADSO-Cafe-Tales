<?php
// database/migrations/2026_11_27_000004_create_usuarios_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<SQL
            CREATE TABLE usuarios (
                id               INT AUTO_INCREMENT PRIMARY KEY,
                nombre           VARCHAR(120) NOT NULL,
                email            VARCHAR(120) NOT NULL UNIQUE,
                password_hash    VARCHAR(255) NOT NULL,
                rol_id           INT          NOT NULL,
                insignia_barista BOOLEAN      NOT NULL DEFAULT FALSE,
                estado           VARCHAR(20)  NOT NULL DEFAULT 'activo',
                created_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT fk_usuarios_rol    FOREIGN KEY (rol_id) REFERENCES roles (id) ON DELETE RESTRICT,
                CONSTRAINT ck_usuarios_estado CHECK (estado IN ('activo', 'inactivo'))
            ) ENGINE=InnoDB;
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('usuarios');
    }
};
