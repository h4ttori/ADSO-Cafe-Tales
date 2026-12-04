<?php
// app/Models/DetalleVenta.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetalleVenta extends Model
{
    protected $table = 'detalle_ventas';
    public $timestamps = false;
    protected $fillable = [
        'venta_id', 'producto_id', 'lote_id',
        'cantidad', 'precio_unitario', 'porcentaje_iva',
        'base_gravable', 'valor_iva', 'subtotal',
    ];

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    public function lote(): BelongsTo
    {
        return $this->belongsTo(Lote::class);
    }
}
