<?php
// app/Models/TipoDocumento.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TipoDocumento extends Model
{
    protected $table = 'tipos_documento';
    public $timestamps = false;
    protected $fillable = ['codigo', 'nombre'];
}
