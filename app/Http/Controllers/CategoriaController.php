<?php
// app/Http/Controllers/CategoriaController.php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Support\Autorizacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoriaController extends Controller
{
    public function index(): View
    {
        $this->requierePermiso('CAT_ADMINISTRAR');

        return view('categorias.listar', [
            'categorias' => Categoria::orderBy('nombre')->get(),
        ]);
    }

    public function create(): View
    {
        $this->requierePermiso('CAT_ADMINISTRAR');

        return view('categorias.formulario', ['categoria' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->requierePermiso('CAT_ADMINISTRAR');

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:60', 'unique:categorias,nombre'],
            'descripcion' => ['nullable', 'string', 'max:255'],
        ]);

        Categoria::create($datos + ['estado' => 'activo']);

        return redirect()->route('categorias.index')->with('exito', 'Categoría creada.');
    }

    public function edit(Categoria $categoria): View
    {
        $this->requierePermiso('CAT_ADMINISTRAR');

        return view('categorias.formulario', ['categoria' => $categoria]);
    }

    public function update(Request $request, Categoria $categoria): RedirectResponse
    {
        $this->requierePermiso('CAT_ADMINISTRAR');

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:60', 'unique:categorias,nombre,' . $categoria->id],
            'descripcion' => ['nullable', 'string', 'max:255'],
        ]);

        $categoria->update($datos);

        return redirect()->route('categorias.index')->with('exito', 'Categoría actualizada.');
    }

    public function toggleEstado(Categoria $categoria): RedirectResponse
    {
        $this->requierePermiso('CAT_ADMINISTRAR');

        $categoria->update([
            'estado' => $categoria->estado === 'activo' ? 'inactivo' : 'activo',
        ]);

        return redirect()->route('categorias.index')->with('exito', 'Estado actualizado.');
    }

    private function requierePermiso(string $codigo): void
    {
        abort_unless(Autorizacion::tienePermiso($codigo), 403);
    }
}
