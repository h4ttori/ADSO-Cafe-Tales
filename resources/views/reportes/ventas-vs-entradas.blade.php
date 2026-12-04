{{-- resources/views/reportes/ventas-vs-entradas.blade.php --}}
@extends('layouts.app')
@section('titulo', 'Ventas vs. entradas')
@section('contenido')
<div class="container py-4">
    <h1 class="h4 mb-4">Ventas vs. entradas por producto</h1>

    <form method="GET" class="row g-2 align-items-end mb-4">
        @include('partials.filtro-fechas', ['desde' => $desde, 'hasta' => $hasta])
        <div class="col-auto">
            <button type="submit" class="btn btn-outline-secondary">Filtrar</button>
        </div>
    </form>

    @if($filas->isEmpty())
        <p class="text-muted">No hay ventas ni entradas registradas en el rango seleccionado.</p>
    @else
        <table class="table table-sm table-bordered">
            <thead class="table-light">
                <tr>
                    <th>Producto</th><th class="text-end">Vendido</th>
                    <th class="text-end">Recibido</th><th class="text-end">Diferencia</th>
                </tr>
            </thead>
            <tbody>
                @foreach($filas as $fila)
                <tr>
                    <td>{{ $fila->etiqueta }}</td>
                    <td class="text-end">{{ $fila->vendido }}</td>
                    <td class="text-end">{{ $fila->recibido }}</td>
                    <td class="text-end {{ $fila->diferencia < 0 ? 'text-danger' : 'text-success' }}">
                        {{ $fila->diferencia }}
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <a href="{{ route('reportes.index') }}" class="btn btn-outline-secondary btn-sm">← Volver a reportes</a>
</div>
@endsection
