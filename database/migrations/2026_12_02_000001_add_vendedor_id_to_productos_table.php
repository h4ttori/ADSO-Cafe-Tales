<?php
// database/migrations/2026_12_02_000001_add_vendedor_id_to_productos_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<SQL
            ALTER TABLE productos
                ADD COLUMN vendedor_id INT NOT NULL AFTER finca_id,
                ADD CONSTRAINT fk_productos_vendedor FOREIGN KEY (vendedor_id) REFERENCES usuarios (id) ON DELETE RESTRICT,
                ADD INDEX idx_productos_vendedor (vendedor_id);
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<SQL
            ALTER TABLE productos
                DROP FOREIGN KEY fk_productos_vendedor,
                DROP INDEX idx_productos_vendedor,
                DROP COLUMN vendedor_id;
        SQL);
    }
};
