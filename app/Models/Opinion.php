<?php
// app/Models/Opinion.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Opinion extends Model
{
    protected $table = 'opiniones';
    public $timestamps = false;
    protected $fillable = ['producto_id', 'usuario_id', 'calificacion', 'comentario', 'estado'];
    protected $casts = [
        'fecha' => 'datetime',
    ];

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class);
    }
}
