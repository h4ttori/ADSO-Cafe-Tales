<?php
// app/Models/SolicitudInsignia.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SolicitudInsignia extends Model
{
    protected $table = 'solicitudes_insignia';
    public $timestamps = false;
    protected $fillable = [
        'usuario_id', 'motivo', 'estado',
        'revisado_por', 'fecha_resolucion', 'observacion',
    ];
    protected $casts = [
        'fecha_solicitud'  => 'datetime',
        'fecha_resolucion' => 'datetime',
    ];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class);
    }

    public function revisor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'revisado_por');
    }
}
