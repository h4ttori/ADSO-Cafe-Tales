{{-- resources/views/reportes/mas-vendidos.blade.php --}}
@extends('layouts.app')
@section('titulo', 'Productos más vendidos')
@section('contenido')
<div class="container py-4">
    <h1 class="h4 mb-4">Productos más vendidos</h1>

    <form method="GET" class="row g-2 align-items-end mb-4">
        @include('partials.filtro-fechas', ['desde' => $desde, 'hasta' => $hasta])
        <div class="col-auto">
            <label class="form-label">Límite</label>
            <input type="number" name="limite" min="1" value="{{ $limite }}" class="form-control" style="width:100px">
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-outline-secondary">Filtrar</button>
        </div>
    </form>

    @if($filas->isEmpty())
        <p class="text-muted">No hay resultados para el rango seleccionado.</p>
    @else
        <table class="table table-sm table-bordered">
            <thead class="table-light">
                <tr><th>Producto</th><th class="text-end">Unidades</th><th class="text-end">Monto</th></tr>
            </thead>
            <tbody>
                @foreach($filas as $fila)
                <tr>
                    <td>{{ $fila->etiqueta }}</td>
                    <td class="text-end">{{ $fila->unidades }}</td>
                    <td class="text-end">${{ number_format($fila->monto, 0, ',', '.') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <a href="{{ route('reportes.index') }}" class="btn btn-outline-secondary btn-sm">← Volver a reportes</a>
</div>
@endsection
