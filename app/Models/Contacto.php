<?php
// app/Models/Contacto.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Contacto extends Model
{
    /** Tipos de mensaje del formulario público, con su etiqueta visible. */
    public const TIPOS = [
        'vender_cafe' => 'Quiero vender mi café',
        'mayorista' => 'Compras al por mayor',
        'alianza' => 'Alianzas y prensa',
        'otro' => 'Otro tema',
    ];

    protected $table = 'contactos';
    public $timestamps = false;
    protected $fillable = [
        'nombre', 'email', 'telefono', 'tipo', 'mensaje',
        'estado', 'atendido_por', 'atendido_en',
    ];
    protected $casts = [
        'fecha' => 'datetime',
        'atendido_en' => 'datetime',
    ];

    public function atendidoPor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'atendido_por');
    }

    public function etiquetaTipo(): string
    {
        return self::TIPOS[$this->tipo] ?? $this->tipo;
    }

    public static function pendientes(): int
    {
        return static::where('estado', 'pendiente')->count();
    }
}
