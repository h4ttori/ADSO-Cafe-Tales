<?php
// database/migrations/2026_11_27_000017_create_movimientos_inventario_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<SQL
            CREATE TABLE movimientos_inventario (
                id          INT AUTO_INCREMENT PRIMARY KEY,
                producto_id INT         NOT NULL,
                lote_id     INT         NOT NULL,
                tipo        VARCHAR(20) NOT NULL,
                cantidad    INT         NOT NULL,
                fecha       DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
                motivo      VARCHAR(255),
                usuario_id  INT         NOT NULL,
                INDEX idx_movimientos_producto (producto_id),
                INDEX idx_movimientos_lote (lote_id),
                INDEX idx_movimientos_fecha (fecha),
                CONSTRAINT fk_movimientos_producto FOREIGN KEY (producto_id) REFERENCES productos (id) ON DELETE RESTRICT,
                CONSTRAINT fk_movimientos_lote     FOREIGN KEY (lote_id)     REFERENCES lotes (id)     ON DELETE RESTRICT,
                CONSTRAINT fk_movimientos_usuario  FOREIGN KEY (usuario_id)  REFERENCES usuarios (id)  ON DELETE RESTRICT,
                CONSTRAINT ck_movimientos_tipo     CHECK (tipo IN ('entrada', 'salida',
                                                                   'ajuste_positivo', 'ajuste_negativo',
                                                                   'baja_vencimiento', 'devolucion')),
                CONSTRAINT ck_movimientos_cantidad CHECK (cantidad > 0),
                CONSTRAINT ck_movimientos_motivo   CHECK (tipo IN ('entrada', 'salida') OR motivo IS NOT NULL)
            ) ENGINE=InnoDB;
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('movimientos_inventario');
    }
};
