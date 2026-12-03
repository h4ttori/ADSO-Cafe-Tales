<?php
// app/Http/Controllers/PerfilClienteController.php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\TipoDocumento;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PerfilClienteController extends Controller
{
    public function show(): View
    {
        return view('perfil.formulario', [
            'cliente' => Cliente::with('tipoDocumento')->where('usuario_id', Auth::id())->first(),
            'tiposDocumento' => TipoDocumento::orderBy('id')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_if(Cliente::where('usuario_id', Auth::id())->exists(), 409);

        $datos = $request->validate([
            'tipo_documento_id' => ['required', 'exists:tipos_documento,id'],
            'documento' => ['required', 'string', 'max:20', 'unique:clientes,documento'],
            'nombre' => ['required', 'string', 'max:120'],
            'telefono' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:120', 'unique:clientes,email'],
            'direccion' => ['nullable', 'string', 'max:255'],
        ]);

        Cliente::create($datos + [
            'usuario_id' => Auth::id(),
            'estado' => 'activo',
        ]);

        return redirect()->route('perfil.show')->with('exito', 'Ficha creada.');
    }

    public function update(Request $request): RedirectResponse
    {
        $cliente = Cliente::where('usuario_id', Auth::id())->firstOrFail();

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'telefono' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:120', Rule::unique('clientes', 'email')->ignore($cliente->id)],
            'direccion' => ['nullable', 'string', 'max:255'],
        ]);

        $cliente->update($datos);

        return redirect()->route('perfil.show')->with('exito', 'Ficha actualizada.');
    }
}
