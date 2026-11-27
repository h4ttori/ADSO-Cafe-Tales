<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    private const MENSAJE_GENERICO = 'Usuario o contraseña incorrectos.';

    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credenciales = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $usuario = Usuario::where('email', $credenciales['email'])->first();

        if (! $usuario
            || ! Hash::check($credenciales['password'], $usuario->getAuthPassword())
            || $usuario->estado !== 'activo'
        ) {
            throw ValidationException::withMessages(['email' => self::MENSAJE_GENERICO]);
        }

        Auth::login($usuario);
        $request->session()->regenerate();
        $request->session()->put('permisos', $usuario->codigosPermiso());

        return redirect('/');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
