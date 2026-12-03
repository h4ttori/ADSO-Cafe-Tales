<?php
// database/migrations/2026_12_03_000002_add_tipo_documento_id_to_clientes_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<SQL
            ALTER TABLE clientes ADD COLUMN tipo_documento_id INT NULL AFTER tipo_documento;
        SQL);

        DB::unprepared(<<<SQL
            UPDATE clientes c
            JOIN tipos_documento td ON td.codigo = c.tipo_documento
            SET c.tipo_documento_id = td.id;
        SQL);

        DB::unprepared(<<<SQL
            ALTER TABLE clientes
                MODIFY COLUMN tipo_documento_id INT NOT NULL,
                ADD CONSTRAINT fk_clientes_tipo_documento FOREIGN KEY (tipo_documento_id) REFERENCES tipos_documento (id) ON DELETE RESTRICT,
                DROP CHECK ck_clientes_tipodoc,
                DROP COLUMN tipo_documento;
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<SQL
            ALTER TABLE clientes ADD COLUMN tipo_documento VARCHAR(10) NULL AFTER id;
        SQL);

        DB::unprepared(<<<SQL
            UPDATE clientes c
            JOIN tipos_documento td ON td.id = c.tipo_documento_id
            SET c.tipo_documento = td.codigo;
        SQL);

        DB::unprepared(<<<SQL
            ALTER TABLE clientes
                MODIFY COLUMN tipo_documento VARCHAR(10) NOT NULL DEFAULT 'CC',
                ADD CONSTRAINT ck_clientes_tipodoc CHECK (tipo_documento IN ('CC', 'CE', 'NIT', 'PP', 'TI')),
                DROP FOREIGN KEY fk_clientes_tipo_documento,
                DROP COLUMN tipo_documento_id;
        SQL);
    }
};
