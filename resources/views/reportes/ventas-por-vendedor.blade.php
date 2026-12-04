{{-- resources/views/reportes/ventas-por-vendedor.blade.php --}}
@extends('layouts.app')
@section('titulo', 'Ventas por vendedor')
@section('contenido')
<div class="container py-4">
    <h1 class="h4 mb-4">Ventas por vendedor</h1>

    <form method="GET" class="row g-2 align-items-end mb-4">
        @include('partials.filtro-fechas', ['desde' => $desde, 'hasta' => $hasta])
        <div class="col-auto">
            <button type="submit" class="btn btn-outline-secondary">Filtrar</button>
        </div>
    </form>

    @if($filas->isEmpty())
        <p class="text-muted">No hay resultados para el rango seleccionado.</p>
    @else
        <table class="table table-sm table-bordered">
            <thead class="table-light">
                <tr><th>Vendedor</th><th class="text-end">N° ventas</th><th class="text-end">Total vendido</th></tr>
            </thead>
            <tbody>
                @foreach($filas as $fila)
                <tr>
                    <td>{{ $fila->etiqueta }}</td>
                    <td class="text-end">{{ $fila->numero_ventas }}</td>
                    <td class="text-end">${{ number_format($fila->monto, 0, ',', '.') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <a href="{{ route('reportes.index') }}" class="btn btn-outline-secondary btn-sm">← Volver a reportes</a>
</div>
@endsection
