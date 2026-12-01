{{-- resources/views/etiquetas/tipos/listar.blade.php --}}
@extends('layouts.app')

@section('titulo', 'Tipos de etiqueta')

@section('contenido')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">Tipos de etiqueta</h1>
        <a href="{{ route('etiquetas.tipos.create') }}" class="btn btn-primary btn-sm">Nuevo tipo</a>
    </div>

    @if (session('exito'))
        <div class="alert alert-success">{{ session('exito') }}</div>
    @endif

    <table class="table table-striped">
        <thead>
            <tr>
                <th>Orden</th>
                <th>Nombre</th>
                <th>Selección múltiple</th>
                <th>Estado</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($tipos as $tipo)
                <tr>
                    <td>{{ $tipo->orden }}</td>
                    <td>{{ $tipo->nombre }}</td>
                    <td>{{ $tipo->seleccion_multiple ? 'Sí' : 'No' }}</td>
                    <td>{{ $tipo->estado }}</td>
                    <td class="text-end">
                        <a href="{{ route('etiquetas.tipos.edit', $tipo) }}" class="btn btn-outline-secondary btn-sm">Editar</a>
                        <form method="POST" action="{{ route('etiquetas.tipos.estado', $tipo) }}" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-outline-danger btn-sm">
                                {{ $tipo->estado === 'activo' ? 'Desactivar' : 'Activar' }}
                            </button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endsection
