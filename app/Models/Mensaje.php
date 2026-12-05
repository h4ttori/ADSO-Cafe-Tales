<?php
// app/Models/Mensaje.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Mensaje extends Model
{
    protected $table = 'mensajes';
    public $timestamps = false;
    protected $fillable = [
        'remitente_id', 'destinatario_id', 'hilo_usuario_id', 'contenido', 'leido',
    ];
    protected $casts = [
        'fecha' => 'datetime',
        'leido' => 'boolean',
    ];

    public function remitente(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'remitente_id');
    }

    public function destinatario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'destinatario_id');
    }

    public static function noLeidosPara(int $usuarioId, bool $esComerciante): int
    {
        $query = static::where('leido', false);

        if ($esComerciante) {
            // Toda la bandeja compartida: mensajes dirigidos "a la tienda"
            // (destinatario_id NULL) sin importar de qué hilo vienen.
            $query->whereNull('destinatario_id');
        } else {
            // Todo lo que falta por leer dentro del propio hilo del cliente
            // (sus preguntas y las respuestas de la tienda).
            $query->where('hilo_usuario_id', $usuarioId);
        }

        return $query->count();
    }
}
