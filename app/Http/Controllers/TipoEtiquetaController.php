<?php
// app/Http/Controllers/TipoEtiquetaController.php

namespace App\Http\Controllers;

use App\Models\TipoEtiqueta;
use App\Support\Autorizacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TipoEtiquetaController extends Controller
{
    public function index(): View
    {
        $this->requierePermiso('ETQ_ADMINISTRAR');

        return view('etiquetas.tipos.listar', [
            'tipos' => TipoEtiqueta::orderBy('orden')->get(),
        ]);
    }

    public function create(): View
    {
        $this->requierePermiso('ETQ_ADMINISTRAR');

        return view('etiquetas.tipos.formulario', ['tipo' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->requierePermiso('ETQ_ADMINISTRAR');

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:60', 'unique:tipos_etiqueta,nombre'],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'orden' => ['required', 'integer', 'min:0'],
        ]);
        $datos['seleccion_multiple'] = $request->boolean('seleccion_multiple');

        TipoEtiqueta::create($datos + ['estado' => 'activo']);

        return redirect()->route('etiquetas.tipos.index')->with('exito', 'Tipo de etiqueta creado.');
    }

    public function edit(TipoEtiqueta $tipoEtiqueta): View
    {
        $this->requierePermiso('ETQ_ADMINISTRAR');

        return view('etiquetas.tipos.formulario', ['tipo' => $tipoEtiqueta]);
    }

    public function update(Request $request, TipoEtiqueta $tipoEtiqueta): RedirectResponse
    {
        $this->requierePermiso('ETQ_ADMINISTRAR');

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:60', 'unique:tipos_etiqueta,nombre,' . $tipoEtiqueta->id],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'orden' => ['required', 'integer', 'min:0'],
        ]);
        $datos['seleccion_multiple'] = $request->boolean('seleccion_multiple');

        $tipoEtiqueta->update($datos);

        return redirect()->route('etiquetas.tipos.index')->with('exito', 'Tipo de etiqueta actualizado.');
    }

    public function toggleEstado(TipoEtiqueta $tipoEtiqueta): RedirectResponse
    {
        $this->requierePermiso('ETQ_ADMINISTRAR');

        $tipoEtiqueta->update([
            'estado' => $tipoEtiqueta->estado === 'activo' ? 'inactivo' : 'activo',
        ]);

        return redirect()->route('etiquetas.tipos.index')->with('exito', 'Estado actualizado.');
    }

    private function requierePermiso(string $codigo): void
    {
        abort_unless(Autorizacion::tienePermiso($codigo), 403);
    }
}
