<?php
// database/migrations/2026_11_27_000003_create_rol_permisos_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<SQL
            CREATE TABLE rol_permisos (
                rol_id     INT NOT NULL,
                permiso_id INT NOT NULL,
                PRIMARY KEY (rol_id, permiso_id),
                INDEX idx_rp_permiso (permiso_id),
                CONSTRAINT fk_rp_rol     FOREIGN KEY (rol_id)     REFERENCES roles (id)    ON DELETE CASCADE,
                CONSTRAINT fk_rp_permiso FOREIGN KEY (permiso_id) REFERENCES permisos (id) ON DELETE RESTRICT
            ) ENGINE=InnoDB;
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('rol_permisos');
    }
};
