{{-- resources/views/lotes/por-vencer.blade.php --}}
@extends('layouts.app')

@section('titulo', 'Lotes próximos a vencer')

@section('contenido')
    <h1 class="h4 mb-3">Lotes próximos a vencer ({{ $dias }} días)</h1>

    <table class="table table-striped">
        <thead>
            <tr>
                <th>Producto</th>
                <th>Lote</th>
                <th>Vencimiento</th>
                <th>Cantidad disponible</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($lotes as $lote)
                <tr class="{{ $lote->estaVencido() ? 'table-danger' : 'table-warning' }}">
                    <td>{{ $lote->producto->codigo }} — {{ $lote->producto->nombre }}</td>
                    <td>{{ $lote->codigo }}</td>
                    <td>{{ $lote->fecha_vencimiento->toDateString() }}</td>
                    <td>{{ $lote->cantidad_disponible }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endsection
