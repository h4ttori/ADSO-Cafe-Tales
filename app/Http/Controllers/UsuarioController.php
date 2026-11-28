<?php
// app/Http/Controllers/UsuarioController.php

namespace App\Http\Controllers;

use App\Models\Rol;
use App\Models\Usuario;
use App\Support\Autorizacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UsuarioController extends Controller
{
    public function index(): View
    {
        $this->requierePermiso('USR_ADMINISTRAR');

        return view('usuarios.listar', [
            'usuarios' => Usuario::with('rol')->orderBy('nombre')->get(),
        ]);
    }

    public function create(): View
    {
        $this->requierePermiso('USR_ADMINISTRAR');

        return view('usuarios.formulario', [
            'usuario' => null,
            'roles' => Rol::orderBy('nombre')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->requierePermiso('USR_ADMINISTRAR');

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:120', 'unique:usuarios,email'],
            'password' => ['required', 'string', 'min:8'],
            'rol_id' => ['required', 'integer', 'exists:roles,id'],
        ]);

        Usuario::create([
            'nombre' => $datos['nombre'],
            'email' => $datos['email'],
            'password_hash' => Hash::make($datos['password']),
            'rol_id' => $datos['rol_id'],
            'estado' => 'activo',
        ]);

        return redirect()->route('usuarios.index')->with('exito', 'Usuario creado.');
    }

    public function edit(Usuario $usuario): View
    {
        $this->requierePermiso('USR_ADMINISTRAR');

        return view('usuarios.formulario', [
            'usuario' => $usuario,
            'roles' => Rol::orderBy('nombre')->get(),
        ]);
    }

    public function update(Request $request, Usuario $usuario): RedirectResponse
    {
        $this->requierePermiso('USR_ADMINISTRAR');

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:120', 'unique:usuarios,email,' . $usuario->id],
            'rol_id' => ['required', 'integer', 'exists:roles,id'],
        ]);

        $usuario->update($datos);

        return redirect()->route('usuarios.index')->with('exito', 'Usuario actualizado.');
    }

    public function toggleEstado(Usuario $usuario): RedirectResponse
    {
        $this->requierePermiso('USR_ADMINISTRAR');

        $usuario->update([
            'estado' => $usuario->estado === 'activo' ? 'inactivo' : 'activo',
        ]);

        return redirect()->route('usuarios.index')->with('exito', 'Estado actualizado.');
    }

    private function requierePermiso(string $codigo): void
    {
        abort_unless(Autorizacion::tienePermiso($codigo), 403);
    }
}
