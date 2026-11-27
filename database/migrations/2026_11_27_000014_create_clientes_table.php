<?php
// database/migrations/2026_11_27_000014_create_clientes_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<SQL
            CREATE TABLE clientes (
                id              INT AUTO_INCREMENT PRIMARY KEY,
                tipo_documento  VARCHAR(10)  NOT NULL DEFAULT 'CC',
                documento       VARCHAR(20)  NOT NULL UNIQUE,
                nombre          VARCHAR(120) NOT NULL,
                telefono        VARCHAR(20),
                email           VARCHAR(120) UNIQUE,
                direccion       VARCHAR(255),
                usuario_id      INT UNIQUE,
                estado          VARCHAR(20)  NOT NULL DEFAULT 'activo',
                CONSTRAINT fk_clientes_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE RESTRICT,
                CONSTRAINT ck_clientes_estado  CHECK (estado IN ('activo', 'inactivo')),
                CONSTRAINT ck_clientes_tipodoc CHECK (tipo_documento IN ('CC', 'CE', 'NIT', 'PP', 'TI'))
            ) ENGINE=InnoDB;
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('clientes');
    }
};
