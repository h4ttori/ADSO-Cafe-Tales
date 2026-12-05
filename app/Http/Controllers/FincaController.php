<?php
// app/Http/Controllers/FincaController.php

namespace App\Http\Controllers;

use App\Models\Finca;
use App\Support\Autorizacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class FincaController extends Controller
{
    public function index(): View
    {
        $this->requierePermiso('FIN_ADMINISTRAR');

        $query = Finca::with('vendedor')->orderBy('nombre');

        $fincas = Autorizacion::tienePermiso('FIN_VER_TODAS')
            ? $query->get()
            : $query->where('usuario_id', Auth::id())->get();

        return view('fincas.listar', ['fincas' => $fincas]);
    }

    public function create(): View
    {
        $this->requierePermiso('FIN_ADMINISTRAR');

        return view('fincas.formulario', ['finca' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->requierePermiso('FIN_ADMINISTRAR');

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:120', 'unique:fincas,nombre'],
            'latitud' => ['required', 'numeric', 'between:-90,90'],
            'longitud' => ['required', 'numeric', 'between:-180,180'],
        ]);

        Finca::create($datos + [
            'usuario_id' => Auth::id(),
            'estado' => 'activo',
        ]);

        return redirect()->route('fincas.index')->with('exito', 'Finca creada.');
    }

    public function edit(int $fincaId): View
    {
        // FIN_ADMINISTRAR primero, como siempre. La finca se resuelve con
        // resolverPropietario() en vez de binding implícito + findOrFail
        // directo: un Vendedor sin FIN_VER_TODAS que pide un id ajeno o
        // inexistente debe recibir 403 en ambos casos — findOrFail() a
        // secas 404earía sobre un id inexistente antes de poder comparar
        // el dueño, reabriendo el mismo oráculo.
        $this->requierePermiso('FIN_ADMINISTRAR');

        $finca = $this->resolverPropietario(Finca::class, $fincaId, 'usuario_id', 'FIN_VER_TODAS');

        return view('fincas.formulario', ['finca' => $finca]);
    }

    public function update(Request $request, int $fincaId): RedirectResponse
    {
        $this->requierePermiso('FIN_ADMINISTRAR');

        $finca = $this->resolverPropietario(Finca::class, $fincaId, 'usuario_id', 'FIN_VER_TODAS');

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:120', 'unique:fincas,nombre,' . $finca->id],
            'latitud' => ['required', 'numeric', 'between:-90,90'],
            'longitud' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $finca->update($datos);

        return redirect()->route('fincas.index')->with('exito', 'Finca actualizada.');
    }

    public function toggleEstado(int $fincaId): RedirectResponse
    {
        $this->requierePermiso('FIN_ADMINISTRAR');

        $finca = $this->resolverPropietario(Finca::class, $fincaId, 'usuario_id', 'FIN_VER_TODAS');

        $finca->update([
            'estado' => $finca->estado === 'activo' ? 'inactivo' : 'activo',
        ]);

        return redirect()->route('fincas.index')->with('exito', 'Estado actualizado.');
    }
}
