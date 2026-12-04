<?php
// app/Models/Empresa.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Empresa extends Model
{
    protected $table = 'empresa';
    public $timestamps = false;
    protected $fillable = [
        'fila_unica', 'nombre', 'nit', 'direccion', 'telefono', 'correo',
        'ciudad', 'departamento',
    ];

    public static function obtener(): ?static
    {
        return static::where('fila_unica', 1)->first();
    }
}
