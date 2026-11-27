<?php
// app/Http/Middleware/ZonaAcceso.php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ZonaAcceso
{
    private const ROLES_POR_ZONA = [
        'cliente' => ['Administrador', 'Vendedor', 'Cliente'],
        'personal' => ['Administrador', 'Vendedor'],
        'administrador' => ['Administrador'],
    ];

    public function handle(Request $request, Closure $next, string $zona): Response
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $rolesPermitidos = self::ROLES_POR_ZONA[$zona] ?? [];

        if (! in_array(Auth::user()->rol->nombre, $rolesPermitidos, true)) {
            abort(403);
        }

        return $next($request);
    }
}
