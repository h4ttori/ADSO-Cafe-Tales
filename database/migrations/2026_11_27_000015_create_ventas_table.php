<?php
// database/migrations/2026_11_27_000015_create_ventas_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<SQL
            CREATE TABLE ventas (
                id              INT AUTO_INCREMENT PRIMARY KEY,
                cliente_id      INT           NOT NULL,
                usuario_id      INT           NOT NULL,
                resolucion_id   INT           NOT NULL,
                prefijo         VARCHAR(10)   NOT NULL,
                consecutivo     INT           NOT NULL,
                fecha           DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
                subtotal        DECIMAL(12,2) NOT NULL,
                total_iva       DECIMAL(12,2) NOT NULL,
                total           DECIMAL(12,2) NOT NULL,
                medio_pago      VARCHAR(30)   NOT NULL,
                estado          VARCHAR(20)   NOT NULL DEFAULT 'confirmada',
                motivo_anulacion VARCHAR(255),
                UNIQUE KEY uq_ventas_factura (usuario_id, prefijo, consecutivo),
                INDEX idx_ventas_fecha (fecha),
                INDEX idx_ventas_cliente (cliente_id),
                INDEX idx_ventas_usuario (usuario_id),
                CONSTRAINT fk_ventas_cliente    FOREIGN KEY (cliente_id)    REFERENCES clientes (id) ON DELETE RESTRICT,
                CONSTRAINT fk_ventas_usuario    FOREIGN KEY (usuario_id)    REFERENCES usuarios (id) ON DELETE RESTRICT,
                CONSTRAINT fk_ventas_resolucion FOREIGN KEY (resolucion_id) REFERENCES resoluciones_facturacion (id) ON DELETE RESTRICT,
                CONSTRAINT ck_ventas_estado     CHECK (estado IN ('confirmada', 'anulada')),
                CONSTRAINT ck_ventas_medio      CHECK (medio_pago IN ('efectivo', 'tarjeta', 'transferencia')),
                CONSTRAINT ck_ventas_consec     CHECK (consecutivo > 0),
                CONSTRAINT ck_ventas_valores    CHECK (subtotal >= 0 AND total_iva >= 0 AND total >= 0),
                CONSTRAINT ck_ventas_anulacion  CHECK ((estado = 'anulada') = (motivo_anulacion IS NOT NULL))
            ) ENGINE=InnoDB;
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('ventas');
    }
};
