{{-- resources/views/ventas/index.blade.php --}}
@extends('layouts.app')
@section('titulo', 'Ventas')
@section('contenido')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h4 mb-0">{{ $verTodas ? 'Todas las ventas' : 'Mis ventas' }}</h1>
        <a href="{{ route('ventas.nueva') }}" class="btn btn-success btn-sm">+ Nueva venta</a>
    </div>

    @if($ventas->isEmpty())
        <p class="text-muted">No hay ventas registradas.</p>
    @else
        <table class="table table-sm table-bordered">
            <thead class="table-light">
                <tr>
                    <th>Factura</th><th>Fecha</th><th>Cliente</th>
                    @if($verTodas)<th>Vendedor</th>@endif
                    <th class="text-end">Total</th><th>Estado</th><th></th>
                </tr>
            </thead>
            <tbody>
                @foreach($ventas as $venta)
                <tr>
                    <td><code>{{ $venta->numero_factura }}</code></td>
                    <td>{{ $venta->fecha->format('d/m/Y H:i') }}</td>
                    <td>{{ $venta->cliente->nombre }}</td>
                    @if($verTodas)<td>{{ $venta->usuario->nombre }}</td>@endif
                    <td class="text-end">${{ number_format($venta->total, 0, ',', '.') }}</td>
                    <td>
                        <span class="badge {{ $venta->estado === 'confirmada' ? 'bg-success' : 'bg-danger' }}">
                            {{ $venta->estado }}
                        </span>
                    </td>
                    <td>
                        <a href="{{ route('ventas.factura', $venta) }}" class="btn btn-outline-secondary btn-sm"
                           target="_blank">Ver factura</a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        {{ $ventas->links() }}
    @endif
</div>
@endsection
