{{-- resources/views/ventas/factura.blade.php --}}
@extends('layouts.factura')
@section('titulo', 'Factura ' . $venta->numero_factura)
@section('contenido')

<div class="no-print mb-3 d-flex gap-2">
    <button onclick="window.print()" class="btn btn-primary btn-sm">Imprimir</button>
    <a href="{{ route('ventas.index') }}" class="btn btn-outline-secondary btn-sm">← Volver a ventas</a>
    @if($venta->estado === 'confirmada')
    <form method="POST" action="{{ route('ventas.anular', $venta) }}" class="d-inline"
          onsubmit="return confirm('¿Anular esta factura? Esta acción no se puede deshacer.')">
        @csrf
        <input type="text" name="motivo_anulacion" placeholder="Motivo de anulación"
               class="form-control form-control-sm d-inline-block" style="width:220px" required>
        <button type="submit" class="btn btn-danger btn-sm">Anular</button>
    </form>
    @endif
</div>

<div style="max-width:720px;margin:0 auto;border:1px solid #ccc;padding:24px;">
    <div class="d-flex justify-content-between align-items-start mb-4">
        <div>
            <h2 class="h5 mb-0">{{ $empresa?->nombre ?? 'Empresa no configurada' }}</h2>
            <small class="text-muted">NIT: {{ $empresa?->nit ?? '-' }}</small><br>
            <small class="text-muted">{{ $empresa?->direccion }} · {{ $empresa?->ciudad }}, {{ $empresa?->departamento }}</small><br>
            <small class="text-muted">{{ $empresa?->telefono }} · {{ $empresa?->correo }}</small>
        </div>
        <div class="text-end">
            <div class="fs-4 fw-bold">FACTURA</div>
            <div class="text-primary fs-5">{{ $venta->numero_factura }}</div>
            <small class="text-muted">{{ $venta->fecha->format('d/m/Y H:i') }}</small>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-md-6">
            <strong>Cliente:</strong> {{ $venta->cliente->nombre }}<br>
            <strong>Documento:</strong> {{ $venta->cliente->documento }}<br>
        </div>
        <div class="col-md-6 text-end">
            <strong>Resolución:</strong> {{ $venta->resolucion->numero }}<br>
            <strong>Vendedor:</strong> {{ $venta->usuario->nombre }}<br>
            <strong>Medio de pago:</strong> {{ ucfirst($venta->medio_pago) }}<br>
        </div>
    </div>

    @if($venta->estado === 'anulada')
    <div class="alert alert-danger text-center fs-5 fw-bold">FACTURA ANULADA — {{ $venta->motivo_anulacion }}</div>
    @endif

    <table class="table table-sm table-bordered mb-3">
        <thead class="table-light">
            <tr>
                <th>Producto</th><th class="text-center">Cant.</th>
                <th class="text-end">Precio unit.</th><th class="text-end">Base gravable</th>
                <th class="text-end">IVA</th>
                <th class="text-end">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($venta->detalles as $detalle)
            <tr>
                <td>{{ $detalle->producto->nombre }}</td>
                <td class="text-center">{{ $detalle->cantidad }}</td>
                <td class="text-end">${{ number_format($detalle->precio_unitario, 0, ',', '.') }}</td>
                <td class="text-end">${{ number_format($detalle->base_gravable, 0, ',', '.') }}</td>
                <td class="text-end">${{ number_format($detalle->valor_iva, 0, ',', '.') }}</td>
                <td class="text-end fw-bold">${{ number_format($detalle->subtotal, 0, ',', '.') }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot class="table-light">
            <tr>
                <td colspan="3" class="text-end fw-semibold">Total</td>
                <td class="text-end fw-semibold">${{ number_format($venta->subtotal, 0, ',', '.') }}</td>
                <td class="text-end fw-semibold">${{ number_format($venta->total_iva, 0, ',', '.') }}</td>
                <td class="text-end fw-bold fs-6">${{ number_format($venta->total, 0, ',', '.') }}</td>
            </tr>
        </tfoot>
    </table>

    <p class="text-muted text-center small mt-4">
        Documento generado por CaféSIGEV · Resolución DIAN {{ $venta->resolucion->numero }}
        vigente {{ $venta->resolucion->fecha_desde->format('d/m/Y') }} – {{ $venta->resolucion->fecha_hasta->format('d/m/Y') }}
    </p>
</div>
@endsection
