<?php
// database/migrations/2026_11_27_000007_create_categorias_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<SQL
            CREATE TABLE categorias (
                id          INT AUTO_INCREMENT PRIMARY KEY,
                nombre      VARCHAR(60)  NOT NULL UNIQUE,
                descripcion VARCHAR(255),
                estado      VARCHAR(20)  NOT NULL DEFAULT 'activo',
                CONSTRAINT ck_categorias_estado CHECK (estado IN ('activo', 'inactivo'))
            ) ENGINE=InnoDB;
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('categorias');
    }
};
