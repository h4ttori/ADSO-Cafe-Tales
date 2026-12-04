@extends('layouts.app')
@section('titulo', 'Mis compras')
@section('contenido')
<div class="container py-4">
    <h1 class="h4 mb-4">Mis compras</h1>

    @if($ventas->isEmpty())
        <p class="text-muted">Aún no tienes compras registradas.</p>
    @else
        @foreach($ventas as $venta)
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <strong>{{ $venta->numero_factura }}</strong>
                <span class="text-muted small">{{ $venta->fecha->format('d/m/Y') }}</span>
                <span class="badge {{ $venta->estado === 'confirmada' ? 'bg-success' : 'bg-danger' }}">{{ $venta->estado }}</span>
                <a href="{{ route('ventas.factura', $venta) }}" class="btn btn-outline-secondary btn-sm" target="_blank">Ver factura</a>
            </div>
            <div class="card-body p-2">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Producto</th><th class="text-center">Cant.</th><th class="text-end">Subtotal</th></tr></thead>
                    <tbody>
                        @foreach($venta->detalles as $det)
                        <tr>
                            <td>{{ $det->producto->nombre }}</td>
                            <td class="text-center">{{ $det->cantidad }}</td>
                            <td class="text-end">${{ number_format($det->subtotal, 0, ',', '.') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="2" class="text-end fw-semibold">Total:</td>
                            <td class="text-end fw-bold">${{ number_format($venta->total, 0, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
        @endforeach
        {{ $ventas->links() }}
    @endif
</div>
@endsection
