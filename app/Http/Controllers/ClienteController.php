<?php
// app/Http/Controllers/ClienteController.php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\TipoDocumento;
use App\Support\Autorizacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ClienteController extends Controller
{
    public function index(Request $request): View
    {
        $this->requiereAlgunPermiso(['CLI_CREAR', 'CLI_EDITAR', 'CLI_DESACTIVAR']);

        $q = $request->query('q');

        $query = Cliente::with('tipoDocumento')->orderBy('nombre');

        if ($q) {
            $query->where(function ($w) use ($q) {
                $w->where('nombre', 'like', "%{$q}%")
                    ->orWhere('documento', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%");
            });
        }

        return view('clientes.listar', [
            'clientes' => $query->get(),
            'q' => $q,
        ]);
    }

    public function create(): View
    {
        $this->requierePermiso('CLI_CREAR');

        return view('clientes.formulario', [
            'cliente' => null,
            'tiposDocumento' => TipoDocumento::orderBy('id')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->requierePermiso('CLI_CREAR');

        $datos = $request->validate([
            'tipo_documento_id' => ['required', 'exists:tipos_documento,id'],
            'documento' => ['required', 'string', 'max:20', 'unique:clientes,documento'],
            'nombre' => ['required', 'string', 'max:120'],
            'telefono' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:120', 'unique:clientes,email'],
            'direccion' => ['nullable', 'string', 'max:255'],
        ]);

        Cliente::create($datos + ['estado' => 'activo']);

        return redirect()->route('clientes.index')->with('exito', 'Cliente creado.');
    }

    public function edit(Cliente $cliente): View
    {
        $this->requierePermiso('CLI_EDITAR');

        return view('clientes.formulario', [
            'cliente' => $cliente->load(['tipoDocumento', 'usuario']),
            'tiposDocumento' => TipoDocumento::orderBy('id')->get(),
        ]);
    }

    public function update(Request $request, Cliente $cliente): RedirectResponse
    {
        $this->requierePermiso('CLI_EDITAR');

        $reglas = [
            'nombre' => ['required', 'string', 'max:120'],
            'telefono' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:120', Rule::unique('clientes', 'email')->ignore($cliente->id)],
            'direccion' => ['nullable', 'string', 'max:255'],
        ];

        if (Autorizacion::tienePermiso('CLI_EDITAR_DOCUMENTO')) {
            $reglas['tipo_documento_id'] = ['required', 'exists:tipos_documento,id'];
            $reglas['documento'] = ['required', 'string', 'max:20', Rule::unique('clientes', 'documento')->ignore($cliente->id)];
        }

        $datos = $request->validate($reglas);

        $cliente->update($datos);

        return redirect()->route('clientes.index')->with('exito', 'Cliente actualizado.');
    }

    public function toggleEstado(int $clienteId): RedirectResponse
    {
        // $clienteId llega como id, no como binding implícito: el binding
        // dispararía su propio 404 antes de que el guard de CLI_DESACTIVAR
        // corra, dejando a quien no tiene el permiso adivinar si el id
        // existe o no. Primero el permiso, luego se busca el cliente.
        $this->requierePermiso('CLI_DESACTIVAR');

        $cliente = Cliente::findOrFail($clienteId);

        $cliente->update([
            'estado' => $cliente->estado === 'activo' ? 'inactivo' : 'activo',
        ]);

        return redirect()->route('clientes.index')->with('exito', 'Estado actualizado.');
    }
}
