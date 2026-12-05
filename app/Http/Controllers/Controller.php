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

    /**
     * Resuelve un modelo por id y aplica autorizarPropietario() sin dejar
     * que la propia resolución delate si el registro existe. findOrFail()
     * directo filtraría eso: con el permiso "ver todos" ausente, buscar el
     * modelo primero y lanzar su propio 404 antes de poder comparar el
     * dueño reabriría el mismo oráculo que esta ronda de fixes cierra — un
     * no-propietario sin el permiso no debe poder distinguir "no existe"
     * de "existe pero no es mío". Por eso: con el permiso, 404 normal
     * (quien puede ver todos, legítimamente puede saber si el id existe);
     * sin el permiso, se busca sin lanzar y el 403 cubre tanto "no existe"
     * como "existe pero es ajeno".
     */
    protected function resolverPropietario(string $modeloClase, int $id, string $columnaPropietario, string $permisoVerTodos)
    {
        if (Autorizacion::tienePermiso($permisoVerTodos)) {
            return $modeloClase::findOrFail($id);
        }

        $modelo = $modeloClase::find($id);

        abort_if($modelo === null || $modelo->{$columnaPropietario} !== Auth::id(), 403);

        return $modelo;
    }

    protected function requiereAlgunPermiso(array $codigos): void
    {
        $tienePermiso = collect($codigos)->contains(fn (string $codigo) => Autorizacion::tienePermiso($codigo));

        abort_unless($tienePermiso, 403);
    }
}
