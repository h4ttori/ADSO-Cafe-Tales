<?php
// app/Models/Finca.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Finca extends Model
{
    protected $table = 'fincas';
    public $timestamps = false;
    protected $fillable = ['nombre', 'latitud', 'longitud', 'usuario_id', 'estado'];

    public function vendedor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function productos(): HasMany
    {
        return $this->hasMany(Producto::class);
    }
}
