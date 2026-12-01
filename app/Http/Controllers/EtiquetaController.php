<?php
// app/Http/Controllers/EtiquetaController.php

namespace App\Http\Controllers;

use App\Models\Etiqueta;
use App\Models\TipoEtiqueta;
use App\Support\Autorizacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EtiquetaController extends Controller
{
    public function index(Request $request): View
    {
        $this->requierePermiso('ETQ_ADMINISTRAR');

        $tipos = TipoEtiqueta::orderBy('orden')->get();
        $tipoSeleccionadoId = (int) $request->query('tipo', $tipos->first()?->id ?? 0);
        $tipoSeleccionado = $tipos->firstWhere('id', $tipoSeleccionadoId);

        return view('etiquetas.listar', [
            'tipos' => $tipos,
            'tipoSeleccionado' => $tipoSeleccionado,
            'etiquetas' => $tipoSeleccionado ? $tipoSeleccionado->etiquetas()->orderBy('nombre')->get() : collect(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->requierePermiso('ETQ_ADMINISTRAR');

        return view('etiquetas.formulario', [
            'etiqueta' => null,
            'tipos' => TipoEtiqueta::orderBy('orden')->get(),
            'tipoSeleccionadoId' => (int) $request->query('tipo'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->requierePermiso('ETQ_ADMINISTRAR');

        $datos = $request->validate([
            'tipo_etiqueta_id' => ['required', 'integer', 'exists:tipos_etiqueta,id'],
            'nombre' => [
                'required', 'string', 'max:80',
                Rule::unique('etiquetas')->where('tipo_etiqueta_id', $request->input('tipo_etiqueta_id')),
            ],
            'descripcion' => ['nullable', 'string', 'max:255'],
        ]);

        Etiqueta::create($datos + ['estado' => 'activo']);

        return redirect()->route('etiquetas.index', ['tipo' => $datos['tipo_etiqueta_id']])->with('exito', 'Etiqueta creada.');
    }

    public function edit(Etiqueta $etiqueta): View
    {
        $this->requierePermiso('ETQ_ADMINISTRAR');

        return view('etiquetas.formulario', [
            'etiqueta' => $etiqueta,
            'tipos' => TipoEtiqueta::orderBy('orden')->get(),
            'tipoSeleccionadoId' => $etiqueta->tipo_etiqueta_id,
        ]);
    }

    public function update(Request $request, Etiqueta $etiqueta): RedirectResponse
    {
        $this->requierePermiso('ETQ_ADMINISTRAR');

        $datos = $request->validate([
            'tipo_etiqueta_id' => ['required', 'integer', 'exists:tipos_etiqueta,id'],
            'nombre' => [
                'required', 'string', 'max:80',
                Rule::unique('etiquetas')->where('tipo_etiqueta_id', $request->input('tipo_etiqueta_id'))->ignore($etiqueta->id),
            ],
            'descripcion' => ['nullable', 'string', 'max:255'],
        ]);

        $etiqueta->update($datos);

        return redirect()->route('etiquetas.index', ['tipo' => $datos['tipo_etiqueta_id']])->with('exito', 'Etiqueta actualizada.');
    }

    public function toggleEstado(Etiqueta $etiqueta): RedirectResponse
    {
        $this->requierePermiso('ETQ_ADMINISTRAR');

        $etiqueta->update([
            'estado' => $etiqueta->estado === 'activo' ? 'inactivo' : 'activo',
        ]);

        return redirect()->route('etiquetas.index', ['tipo' => $etiqueta->tipo_etiqueta_id])->with('exito', 'Estado actualizado.');
    }

    private function requierePermiso(string $codigo): void
    {
        abort_unless(Autorizacion::tienePermiso($codigo), 403);
    }
}
