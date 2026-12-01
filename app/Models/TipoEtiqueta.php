<?php
// app/Models/TipoEtiqueta.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TipoEtiqueta extends Model
{
    protected $table = 'tipos_etiqueta';
    public $timestamps = false;
    protected $fillable = ['nombre', 'descripcion', 'seleccion_multiple', 'orden', 'estado'];
    protected $casts = ['seleccion_multiple' => 'boolean'];

    public function etiquetas(): HasMany
    {
        return $this->hasMany(Etiqueta::class, 'tipo_etiqueta_id');
    }
}
