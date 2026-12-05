{{-- resources/views/catalogo/ficha.blade.php --}}
@extends('layouts.app')
@section('titulo', $producto->nombre)
@section('contenido')
<div class="container py-4">
    <a href="{{ route('catalogo.index') }}" class="btn btn-outline-secondary btn-sm mb-3">← Volver al catálogo</a>

    <div class="row g-4">
        <div class="col-12 col-md-5">
            <div class="catalogo-img-wrap" style="border-radius:.5rem;">
                @if($producto->imagen)
                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('r2')->url($producto->imagen) }}"
                         alt="{{ $producto->nombre }}">
                @else
                    ☕
                @endif
                <span class="catalogo-size-badge">{{ $producto->unidad_medida }}</span>
            </div>
        </div>
        <div class="col-12 col-md-7">
            <p class="text-muted mb-1">
                {{ $producto->categoria->nombre }}@if($producto->finca) · {{ $producto->finca->nombre }}@endif
            </p>
            <h1 class="h4">{{ $producto->nombre }}</h1>

            @if($producto->etiquetas->isNotEmpty())
                <div class="catalogo-tag-row mb-3">
                    @foreach($producto->etiquetas as $etiqueta)
                        <span class="catalogo-tag">{{ $etiqueta->nombre }}</span>
                    @endforeach
                </div>
            @endif

            <p>{{ $producto->descripcion }}</p>

            <p class="h5 mb-3">
                <span class="catalogo-price">${{ number_format($producto->precio_venta, 0, ',', '.') }}</span>
                <span class="catalogo-unit">/ {{ $producto->unidad_medida }}</span>
            </p>

            <p class="mb-4">
                <span class="catalogo-rating-badge">
                    @if($promedio)
                        ⭐ {{ number_format($promedio, 1) }} ({{ $opiniones->count() }} opinión{{ $opiniones->count() === 1 ? '' : 'es' }})
                    @else
                        Sin calificaciones aún
                    @endif
                </span>
            </p>

            @if(\App\Support\Autorizacion::tienePermiso('OPI_PUBLICAR'))
                <a href="{{ route('opiniones.formulario', $producto) }}" class="btn btn-primary btn-sm mb-4">
                    {{ $miOpinion ? 'Editar mi opinión' : 'Opinar sobre este café' }}
                </a>
            @endif
        </div>
    </div>

    <h2 class="h6 mt-4">Opiniones</h2>
    @if($opiniones->isEmpty())
        <p class="text-muted">Todavía no hay opiniones para este café.</p>
    @else
        @foreach($opiniones as $opinion)
        <div class="border-bottom py-2">
            <strong>{{ $opinion->autor_nombre }}</strong>
            @if($opinion->insignia_barista)
                <span class="badge bg-success">Barista verificado</span>
            @endif
            <span class="text-muted">· ⭐ {{ $opinion->calificacion }} · {{ \Illuminate\Support\Carbon::parse($opinion->fecha)->format('d/m/Y') }}</span>
            <p class="mb-0">{{ $opinion->comentario }}</p>
        </div>
        @endforeach
    @endif
</div>
@endsection
