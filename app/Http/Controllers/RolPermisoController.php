<?php
// app/Http/Controllers/RolPermisoController.php

namespace App\Http\Controllers;

use App\Models\Permiso;
use App\Models\Rol;
use App\Support\Autorizacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RolPermisoController extends Controller
{
    public function edit(Request $request): View
    {
        abort_unless(Autorizacion::tienePermiso('ROL_ADMINISTRAR'), 403);

        $roles = Rol::orderBy('nombre')->get();
        $rolId = (int) $request->query('rol', $roles->first()->id);
        $rolSeleccionado = Rol::findOrFail($rolId);

        return view('roles.permisos', [
            'roles' => $roles,
            'rolSeleccionado' => $rolSeleccionado,
            'permisosPorModulo' => Permiso::orderBy('modulo')->orderBy('codigo')->get()->groupBy('modulo'),
            'permisosAsignados' => $rolSeleccionado->permisos()->pluck('permisos.id')->all(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless(Autorizacion::tienePermiso('ROL_ADMINISTRAR'), 403);

        $datos = $request->validate([
            'rol_id' => ['required', 'integer', 'exists:roles,id'],
            'permisos' => ['array'],
            'permisos.*' => ['integer', 'exists:permisos,id'],
        ]);

        $rol = Rol::findOrFail($datos['rol_id']);
        $permisoIds = $datos['permisos'] ?? [];

        // RN-USR-007: única comparación por nombre de rol permitida en el
        // proyecto (misma excepción que ZonaAcceso) — es una regla
        // estructural sobre el rol Administrador en sí, no una
        // autorización general, que siempre se decide por permiso.
        if ($rol->nombre === 'Administrador') {
            $idRolAdministrar = Permiso::where('codigo', 'ROL_ADMINISTRAR')->value('id');

            if (! in_array($idRolAdministrar, $permisoIds, true)) {
                return back()->withErrors([
                    'permisos' => 'El rol Administrador no puede quedar sin el permiso ROL_ADMINISTRAR.',
                ])->withInput();
            }
        }

        DB::transaction(function () use ($rol, $permisoIds) {
            $rol->permisos()->sync($permisoIds);
        });

        return redirect()->route('roles.permisos.edit', ['rol' => $rol->id])->with('exito', 'Permisos actualizados.');
    }
}
