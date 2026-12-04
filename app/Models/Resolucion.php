<?php
// app/Models/Resolucion.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Resolucion extends Model
{
    protected $table = 'resoluciones_facturacion';
    public $timestamps = false;
    protected $fillable = [
        'numero', 'vendedor_id', 'prefijo',
        'rango_desde', 'rango_hasta', 'consecutivo_actual',
        'fecha_desde', 'fecha_hasta', 'estado',
    ];
    protected $casts = [
        'fecha_desde' => 'date',
        'fecha_hasta' => 'date',
    ];

    public function vendedor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'vendedor_id');
    }

    public function getDisponiblesAttribute(): int
    {
        return $this->rango_hasta - $this->consecutivo_actual;
    }

    public function estaVigente(): bool
    {
        $hoy = now()->startOfDay();
        return $this->fecha_desde->lte($hoy) && $this->fecha_hasta->gte($hoy);
    }

    public function estaAgotada(): bool
    {
        return $this->consecutivo_actual >= $this->rango_hasta;
    }

    public function estaUtilizable(): bool
    {
        return $this->estado === 'activa'
            && $this->estaVigente()
            && !$this->estaAgotada();
    }
}
