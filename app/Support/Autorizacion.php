<?php

namespace App\Support;

class Autorizacion
{
    public static function tienePermiso(string $codigo): bool
    {
        return in_array($codigo, session('permisos', []), true);
    }
}
