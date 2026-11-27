<?php
// database/migrations/2026_11_27_000002_create_permisos_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<SQL
            CREATE TABLE permisos (
                id          INT AUTO_INCREMENT PRIMARY KEY,
                codigo      VARCHAR(40)  NOT NULL UNIQUE,
                modulo      VARCHAR(30)  NOT NULL,
                descripcion VARCHAR(255) NOT NULL,
                INDEX idx_permisos_modulo (modulo)
            ) ENGINE=InnoDB;
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('permisos');
    }
};
