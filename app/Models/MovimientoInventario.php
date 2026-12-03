<?php
// app/Models/MovimientoInventario.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MovimientoInventario extends Model
{
    protected $table = 'movimientos_inventario';
    public $timestamps = false;
    protected $fillable = [
        'producto_id', 'lote_id', 'tipo', 'cantidad', 'fecha', 'motivo', 'usuario_id',
    ];
}
