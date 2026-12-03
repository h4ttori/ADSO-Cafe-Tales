{{-- resources/views/clientes/listar.blade.php --}}
@extends('layouts.app')

@section('titulo', 'Clientes')

@section('contenido')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">Clientes</h1>
        @if (\App\Support\Autorizacion::tienePermiso('CLI_CREAR'))
            <a href="{{ route('clientes.create') }}" class="btn btn-primary btn-sm">Nuevo cliente</a>
        @endif
    </div>

    @if (session('exito'))
        <div class="alert alert-success">{{ session('exito') }}</div>
    @endif

    <search class="mb-3">
        <form method="GET" action="{{ route('clientes.index') }}" class="d-flex gap-2" style="max-width: 24rem;">
            <input type="text" name="q" class="form-control" placeholder="Buscar por nombre, documento o email" value="{{ $q }}">
            <button type="submit" class="btn btn-outline-secondary">Buscar</button>
        </form>
    </search>

    <table class="table table-striped">
        <thead>
            <tr>
                <th>Documento</th>
                <th>Nombre</th>
                <th>Teléfono</th>
                <th>Email</th>
                <th>Estado</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($clientes as $cliente)
                <tr>
                    <td>{{ $cliente->tipoDocumento->codigo }} {{ $cliente->documento }}</td>
                    <td>{{ $cliente->nombre }}</td>
                    <td>{{ $cliente->telefono }}</td>
                    <td>{{ $cliente->email }}</td>
                    <td>{{ $cliente->estado }}</td>
                    <td class="text-end">
                        @if (\App\Support\Autorizacion::tienePermiso('CLI_EDITAR'))
                            <a href="{{ route('clientes.edit', $cliente) }}" class="btn btn-outline-secondary btn-sm">Editar</a>
                        @endif
                        @if (\App\Support\Autorizacion::tienePermiso('CLI_DESACTIVAR'))
                            <form method="POST" action="{{ route('clientes.estado', $cliente) }}" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-outline-danger btn-sm">
                                    {{ $cliente->estado === 'activo' ? 'Desactivar' : 'Activar' }}
                                </button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endsection
