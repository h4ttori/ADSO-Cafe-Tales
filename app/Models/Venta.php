<?php
// app/Models/Venta.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Venta extends Model
{
    protected $table = 'ventas';
    public $timestamps = false;
    protected $fillable = [
        'cliente_id', 'usuario_id', 'resolucion_id',
        'prefijo', 'consecutivo', 'fecha',
        'subtotal', 'total_iva', 'total',
        'medio_pago', 'estado', 'motivo_anulacion',
    ];
    protected $casts = [
        'fecha' => 'datetime',
    ];

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class);
    }

    public function resolucion(): BelongsTo
    {
        return $this->belongsTo(Resolucion::class);
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleVenta::class);
    }

    public function getNumeroFacturaAttribute(): string
    {
        return $this->prefijo . '-' . str_pad($this->consecutivo, 5, '0', STR_PAD_LEFT);
    }
}
