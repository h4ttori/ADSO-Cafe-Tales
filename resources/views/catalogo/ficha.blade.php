{{-- resources/views/catalogo/ficha.blade.php --}}
@extends('layouts.app')
@section('titulo', $producto->nombre)
@section('contenido')
<div class="container py-4" style="max-width:720px">
    <a href="{{ route('catalogo.index') }}" class="btn btn-outline-secondary btn-sm mb-3">← Volver al catálogo</a>

    <h1 class="h4">{{ $producto->nombre }}</h1>
    <p class="text-muted">{{ $producto->categoria->nombre }}@if($producto->finca) · {{ $producto->finca->nombre }}@endif</p>
    <p>{{ $producto->descripcion }}</p>
    <p class="h5 text-success">${{ number_format($producto->precio_venta, 0, ',', '.') }}</p>

    <p class="mb-4">
        @if($promedio)
            ⭐ {{ number_format($promedio, 1) }} ({{ $opiniones->count() }} opinión{{ $opiniones->count() === 1 ? '' : 'es' }})
        @else
            Sin calificaciones aún
        @endif
    </p>

    @if(\App\Support\Autorizacion::tienePermiso('OPI_PUBLICAR'))
        <a href="{{ route('opiniones.formulario', $producto) }}" class="btn btn-primary btn-sm mb-4">
            {{ $miOpinion ? 'Editar mi opinión' : 'Opinar sobre este café' }}
        </a>
    @endif

    <h2 class="h6">Opiniones</h2>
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
