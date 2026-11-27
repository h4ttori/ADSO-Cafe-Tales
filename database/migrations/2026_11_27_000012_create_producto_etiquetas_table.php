<?php
// database/migrations/2026_11_27_000012_create_producto_etiquetas_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<SQL
            CREATE TABLE producto_etiquetas (
                producto_id INT NOT NULL,
                etiqueta_id INT NOT NULL,
                PRIMARY KEY (producto_id, etiqueta_id),
                INDEX idx_pe_etiqueta (etiqueta_id),
                CONSTRAINT fk_pe_producto FOREIGN KEY (producto_id) REFERENCES productos (id) ON DELETE CASCADE,
                CONSTRAINT fk_pe_etiqueta FOREIGN KEY (etiqueta_id) REFERENCES etiquetas (id) ON DELETE RESTRICT
            ) ENGINE=InnoDB;
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('producto_etiquetas');
    }
};
