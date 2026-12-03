<?php
// app/Models/Lote.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Lote extends Model
{
    protected $table = 'lotes';
    public $timestamps = false;
    protected $fillable = [
        'producto_id', 'codigo', 'fecha_vencimiento', 'fecha_ingreso',
        'cantidad_disponible', 'estado',
    ];
    protected $casts = [
        'fecha_vencimiento' => 'date',
        'fecha_ingreso' => 'date',
    ];

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    public function estaVencido(): bool
    {
        return $this->fecha_vencimiento->isPast();
    }
}
