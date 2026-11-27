<?php
// database/migrations/2026_11_27_000005_create_empresa_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<SQL
            CREATE TABLE empresa (
                id               INT AUTO_INCREMENT PRIMARY KEY,
                nit              VARCHAR(20)  NOT NULL,
                digito_verificacion CHAR(1)   NOT NULL,
                razon_social     VARCHAR(160) NOT NULL,
                nombre_comercial VARCHAR(160),
                direccion        VARCHAR(255) NOT NULL,
                telefono         VARCHAR(30),
                email            VARCHAR(120),
                municipio        VARCHAR(80)  NOT NULL,
                departamento     VARCHAR(80)  NOT NULL,
                regimen          VARCHAR(40)  NOT NULL,
                responsable_iva  BOOLEAN      NOT NULL DEFAULT TRUE,
                logo             VARCHAR(255),
                fila_unica       TINYINT      NOT NULL DEFAULT 1 UNIQUE,
                CONSTRAINT ck_empresa_fila CHECK (fila_unica = 1),
                CONSTRAINT ck_empresa_dv   CHECK (digito_verificacion BETWEEN '0' AND '9')
            ) ENGINE=InnoDB;
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('empresa');
    }
};
