<?php

namespace App\Models;

use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Usuario extends Authenticatable implements AuthenticatableContract
{
    protected $table = 'usuarios';
    public $timestamps = false;
    protected $fillable = ['nombre', 'email', 'password_hash', 'rol_id', 'estado', 'insignia_barista'];
    protected $hidden = ['password_hash'];

    public function rol(): BelongsTo
    {
        return $this->belongsTo(Rol::class, 'rol_id');
    }

    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    public function codigosPermiso(): array
    {
        return $this->rol->permisos()->pluck('codigo')->all();
    }

    public function esCliente(): bool
    {
        return $this->rol->nombre === 'Cliente';
    }
}
