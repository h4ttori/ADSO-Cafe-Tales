<?php
// database/migrations/2026_12_01_000001_alter_fincas_usuario_id_not_null.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared('ALTER TABLE fincas MODIFY usuario_id INT NOT NULL;');
    }

    public function down(): void
    {
        DB::unprepared('ALTER TABLE fincas MODIFY usuario_id INT NULL;');
    }
};
