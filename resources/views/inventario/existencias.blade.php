{{-- resources/views/inventario/existencias.blade.php --}}
@extends('layouts.app')

@section('titulo', 'Inventario')

@section('contenido')
    <h1 class="h4 mb-3">Existencias</h1>

    <table class="table table-striped">
        <thead>
            <tr>
                <th>Código</th>
                <th>Nombre</th>
                <th>Cantidad disponible</th>
                <th>Cantidad mínima</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($productos as $producto)
                <tr class="{{ $producto->cantidad_disponible < $producto->cantidad_minima ? 'table-danger' : '' }}">
                    <td>{{ $producto->codigo }}</td>
                    <td>{{ $producto->nombre }}</td>
                    <td>{{ $producto->cantidad_disponible }}</td>
                    <td>{{ $producto->cantidad_minima }}</td>
                    <td class="text-end">
                        <a href="{{ route('lotes.index', ['producto_id' => $producto->id]) }}" class="btn btn-outline-secondary btn-sm">Ver lotes</a>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endsection
