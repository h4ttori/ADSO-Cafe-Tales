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

    // Hash de relleno sin usuario real detrás — solo para igualar el tiempo
    // de Hash::check cuando el correo no existe.
    private const HASH_RELLENO = '$2y$12$mgGObEuyzCgnCi.qMH5X/eWVznpyfRsSlI4gtyRf/e8/LNe9rRNy.';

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

        // Hash::check corre siempre, incluso sin usuario, contra un hash de
        // relleno: evita que la ausencia de bcrypt delate por tiempo de
        // respuesta si el correo existe o no.
        $claveValida = Hash::check(
            $credenciales['password'],
            $usuario?->getAuthPassword() ?? self::HASH_RELLENO
        );

        if (! $usuario || ! $claveValida || $usuario->estado !== 'activo') {
            throw ValidationException::withMessages(['email' => self::MENSAJE_GENERICO]);
        }

        Auth::login($usuario);
        $request->session()->regenerate();
        $request->session()->put('permisos', $usuario->codigosPermiso());

        return redirect()->intended('/');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
