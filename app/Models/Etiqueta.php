<?php
// app/Models/Etiqueta.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Etiqueta extends Model
{
    protected $table = 'etiquetas';
    public $timestamps = false;
    protected $fillable = ['tipo_etiqueta_id', 'nombre', 'descripcion', 'estado'];

    public function tipoEtiqueta(): BelongsTo
    {
        return $this->belongsTo(TipoEtiqueta::class, 'tipo_etiqueta_id');
    }
}
