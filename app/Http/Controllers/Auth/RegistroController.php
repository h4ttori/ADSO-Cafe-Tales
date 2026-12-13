<?php
// app/Http/Controllers/Auth/RegistroController.php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RegistroController extends Controller
{
    /** Tipo de cuenta elegido en /registro → nombre del rol. El Administrador nunca es alcanzable aquí. */
    private const ROL_POR_TIPO = [
        'comprador' => 'Cliente',
        'vendedor' => 'Vendedor',
    ];

    public function create(): View
    {
        return view('auth.registro');
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:120', 'unique:usuarios,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'tipo_cuenta' => ['required', Rule::in(array_keys(self::ROL_POR_TIPO))],
        ]);

        $rol = Rol::where('nombre', self::ROL_POR_TIPO[$datos['tipo_cuenta']])->firstOrFail();

        Usuario::create([
            'nombre' => $datos['nombre'],
            'email' => $datos['email'],
            'password_hash' => Hash::make($datos['password']),
            'rol_id' => $rol->id,
            'estado' => 'activo',
        ]);

        return redirect()->route('login')->with('exito', 'Cuenta creada. Ya puedes iniciar sesión.');
    }
}
