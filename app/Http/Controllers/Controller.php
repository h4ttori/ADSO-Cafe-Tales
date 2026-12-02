<?php

namespace App\Http\Controllers;

use App\Support\Autorizacion;
use Illuminate\Support\Facades\Auth;

abstract class Controller
{
    protected function requierePermiso(string $codigo): void
    {
        abort_unless(Autorizacion::tienePermiso($codigo), 403);
    }

    protected function autorizarPropietario(int $usuarioIdPropietario, string $permisoVerTodos): void
    {
        if (Auth::id() === $usuarioIdPropietario) {
            return;
        }

        abort_unless(Autorizacion::tienePermiso($permisoVerTodos), 403);
    }
}
