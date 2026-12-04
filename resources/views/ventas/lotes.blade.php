{{-- resources/views/ventas/lotes.blade.php --}}
@extends('layouts.app')
@section('titulo', 'Elegir lote — ' . $producto->nombre)
@section('contenido')
<div class="container py-4" style="max-width:640px">
    <h1 class="h4 mb-4">Elegir lote: {{ $producto->nombre }}</h1>

    <table class="table table-sm table-bordered">
        <thead class="table-light">
            <tr><th>Código</th><th>Disponible</th><th>Vence</th><th>Precio</th><th></th></tr>
        </thead>
        <tbody>
            @foreach($lotes as $lote)
            <tr>
                <td><code>{{ $lote->codigo }}</code></td>
                <td>{{ $lote->cantidad_disponible }} {{ $producto->unidad_medida }}</td>
                <td>{{ $lote->fecha_vencimiento->format('d/m/Y') }}</td>
                <td>${{ number_format($producto->precio_venta, 0, ',', '.') }}</td>
                <td>
                    <form method="POST" action="{{ route('ventas.carrito.agregar') }}">
                        @csrf
                        <input type="hidden" name="lote_id" value="{{ $lote->id }}">
                        <div class="input-group input-group-sm">
                            <input type="number" name="cantidad" value="1" min="1"
                                   max="{{ $lote->cantidad_disponible }}" class="form-control" style="width:70px">
                            <button type="submit" class="btn btn-success btn-sm">+ Agregar</button>
                        </div>
                    </form>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
    <a href="{{ route('ventas.nueva') }}" class="btn btn-outline-secondary btn-sm">← Volver al catálogo</a>
</div>
@endsection
