<?php
// database/migrations/2026_11_27_000016_create_detalle_ventas_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<SQL
            CREATE TABLE detalle_ventas (
                id              INT AUTO_INCREMENT PRIMARY KEY,
                venta_id        INT           NOT NULL,
                producto_id     INT           NOT NULL,
                lote_id         INT           NOT NULL,
                cantidad        INT           NOT NULL,
                precio_unitario DECIMAL(12,2) NOT NULL,
                porcentaje_iva  DECIMAL(5,2)  NOT NULL,
                base_gravable   DECIMAL(12,2) NOT NULL,
                valor_iva       DECIMAL(12,2) NOT NULL,
                subtotal        DECIMAL(12,2) NOT NULL,
                INDEX idx_detalle_venta (venta_id),
                INDEX idx_detalle_producto (producto_id),
                INDEX idx_detalle_lote (lote_id),
                CONSTRAINT fk_detalle_venta    FOREIGN KEY (venta_id)    REFERENCES ventas (id)    ON DELETE RESTRICT,
                CONSTRAINT fk_detalle_producto FOREIGN KEY (producto_id) REFERENCES productos (id) ON DELETE RESTRICT,
                CONSTRAINT fk_detalle_lote     FOREIGN KEY (lote_id)     REFERENCES lotes (id)     ON DELETE RESTRICT,
                CONSTRAINT ck_detalle_cantidad CHECK (cantidad > 0),
                CONSTRAINT ck_detalle_valores  CHECK (precio_unitario >= 0 AND base_gravable >= 0
                                                  AND valor_iva >= 0 AND subtotal >= 0)
            ) ENGINE=InnoDB;
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('detalle_ventas');
    }
};
