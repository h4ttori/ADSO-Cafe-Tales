{{-- resources/views/catalogo/index.blade.php --}}
@extends('layouts.app')
@section('titulo', 'Catálogo')
@section('contenido')
<div class="container py-4">
    <h1 class="h4 mb-4">Catálogo de cafés</h1>

    @if($productos->isEmpty())
        <p class="text-muted">No hay productos disponibles.</p>
    @else
        <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3">
            @foreach($productos as $producto)
            <div class="col">
                <div class="card h-100 border-0">
                    <div class="catalogo-img-wrap">
                        @if($producto->imagen)
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('r2')->url($producto->imagen) }}"
                                 alt="{{ $producto->nombre }}">
                        @else
                            ☕
                        @endif
                        <span class="catalogo-size-badge">{{ $producto->unidad_medida }}</span>
                        <a href="{{ route('catalogo.show', $producto) }}" class="catalogo-overlay-btn">Ver producto</a>
                    </div>
                    <div class="card-body text-center">
                        <span class="catalogo-rating-badge">
                            @if($producto->promedio)
                                ⭐ {{ number_format($producto->promedio, 1) }}
                            @else
                                Sin calificaciones aún
                            @endif
                        </span>
                        <h6 class="card-title mt-2 mb-2">{{ $producto->nombre }}</h6>
                        @if($producto->etiquetas->isNotEmpty())
                            <div class="catalogo-tag-row justify-content-center mb-2">
                                @foreach($producto->etiquetas as $etiqueta)
                                    <span class="catalogo-tag">{{ $etiqueta->nombre }}</span>
                                @endforeach
                            </div>
                        @endif
                        <p class="mb-2">
                            <span class="catalogo-price">${{ number_format($producto->precio_venta, 0, ',', '.') }}</span>
                            <span class="catalogo-unit">/ {{ $producto->unidad_medida }}</span>
                        </p>
                        <a href="{{ route('catalogo.show', $producto) }}" class="btn btn-outline-primary btn-sm w-100">Ver detalle</a>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
