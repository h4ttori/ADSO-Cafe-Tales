{{-- resources/views/etiquetas/listar.blade.php --}}
@extends('layouts.app')

@section('titulo', 'Etiquetas')

@section('contenido')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">Etiquetas</h1>
        @if ($tipoSeleccionado)
            <a href="{{ route('etiquetas.create', ['tipo' => $tipoSeleccionado->id]) }}" class="btn btn-primary btn-sm">Nueva etiqueta</a>
        @endif
    </div>

    @if (session('exito'))
        <div class="alert alert-success">{{ session('exito') }}</div>
    @endif

    <form method="GET" action="{{ route('etiquetas.index') }}" class="mb-4" style="max-width: 20rem;">
        <label for="tipo" class="form-label">Tipo de etiqueta</label>
        <select name="tipo" id="tipo" class="form-select" onchange="this.form.submit()">
            @foreach ($tipos as $tipo)
                <option value="{{ $tipo->id }}" @selected($tipoSeleccionado && $tipo->id === $tipoSeleccionado->id)>{{ $tipo->nombre }}</option>
            @endforeach
        </select>
    </form>

    @if ($tipoSeleccionado)
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Descripción</th>
                    <th>Estado</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($etiquetas as $etiqueta)
                    <tr>
                        <td>{{ $etiqueta->nombre }}</td>
                        <td>{{ $etiqueta->descripcion }}</td>
                        <td>{{ $etiqueta->estado }}</td>
                        <td class="text-end">
                            <a href="{{ route('etiquetas.edit', $etiqueta) }}" class="btn btn-outline-secondary btn-sm">Editar</a>
                            <form method="POST" action="{{ route('etiquetas.estado', $etiqueta) }}" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-outline-danger btn-sm">
                                    {{ $etiqueta->estado === 'activo' ? 'Desactivar' : 'Activar' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p>No hay tipos de etiqueta registrados todavía.</p>
    @endif
@endsection
