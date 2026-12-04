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
                <div class="card h-100">
                    <div class="card-body">
                        <h6 class="card-title">{{ $producto->nombre }}</h6>
                        <p class="text-success fw-bold mb-1">
                            ${{ number_format($producto->precio_venta, 0, ',', '.') }}
                        </p>
                        <p class="text-muted mb-2" style="font-size:.85rem">
                            @if($producto->promedio)
                                ⭐ {{ number_format($producto->promedio, 1) }}
                            @else
                                Sin calificaciones aún
                            @endif
                        </p>
                        <a href="{{ route('catalogo.show', $producto) }}" class="btn btn-outline-primary btn-sm w-100">Ver</a>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
