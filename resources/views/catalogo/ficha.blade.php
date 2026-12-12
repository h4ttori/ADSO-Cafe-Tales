{{-- resources/views/catalogo/ficha.blade.php --}}
@extends('layouts.publico')

@section('titulo', "{$producto->nombre} — Cafe Tales")

@include('catalogo._estilos')

@php
    use Illuminate\Support\Carbon;
    use Illuminate\Support\Facades\Storage;

    $r2 = Storage::disk('r2');
@endphp

@push('estilos')
<style>
    .publico .ficha { display: grid; grid-template-columns: minmax(0, 5fr) minmax(0, 7fr); gap: 48px; align-items: start; }
    .publico .ficha .cafe-foto { border-radius: 18px; border: 1px solid rgba(233,185,124,.18); }
    .publico .origen { display: flex; align-items: center; gap: 14px; padding: 16px 18px; }
    .publico .opinion { border-top: 1px solid rgba(233,185,124,.18); padding: 18px 0; }
    .publico .badge-barista { font-size: 13px; font-weight: 600; color: #2B1D12; background: #E9B97C; border-radius: 999px; padding: 2px 10px; }
    @media (max-width: 860px) { .publico .ficha { grid-template-columns: 1fr; gap: 28px; } }
</style>
@endpush

@section('contenido')

<header class="catalogo-cabecera">
    @include('partials.publico-nav')
    <div class="wrap" style="padding-top: 16px; padding-bottom: 32px">
        <a href="{{ route('catalogo.index') }}" style="text-decoration: none; font-weight: 600">← Volver al catálogo</a>
    </div>
</header>

<main class="wrap" style="padding-top: 48px; padding-bottom: 88px">
    <div class="ficha">
        <div class="cafe-foto{{ $producto->imagen ? '' : ' sin-foto' }}">
            <img src="{{ $producto->imagen ? $r2->url($producto->imagen) : $r2->url('comunes/catalogo/sin-foto.jpg') }}"
                 alt="{{ $producto->imagen ? $producto->nombre : '' }}">
            <span class="cafe-unidad">{{ $producto->unidad_medida }}</span>
        </div>

        <div style="display: flex; flex-direction: column; gap: 16px">
            <p style="margin: 0; color: #BFAF9C; font-size: 15px; letter-spacing: .06em; text-transform: uppercase">{{ $producto->categoria->nombre }}</p>
            <h1 class="serif" style="margin: 0; font-weight: 600; font-size: clamp(32px, 3.6vw, 46px); line-height: 1.1; color: #FFFBF6">{{ $producto->nombre }}</h1>

            @if($producto->etiquetas->isNotEmpty())
                <div class="catalogo-tag-row etiquetas">
                    @foreach($producto->etiquetas as $etiqueta)
                        <span class="catalogo-tag">{{ $etiqueta->nombre }}</span>
                    @endforeach
                </div>
            @endif

            @if($producto->descripcion)
                <p class="serif" style="margin: 0; font-size: 18px; color: #EADDCC">{{ $producto->descripcion }}</p>
            @endif

            <p style="margin: 0">
                <span class="catalogo-price" style="font-size: 30px">${{ number_format($producto->precio_venta, 0, ',', '.') }}</span>
                <span class="catalogo-unit">/ {{ $producto->unidad_medida }}</span>
            </p>

            <p class="cafe-calificacion" style="margin: 0">
                @if($promedio)
                    <span class="estrella" aria-hidden="true">★</span> {{ number_format($promedio, 1) }} ({{ $opiniones->count() }} opinión{{ $opiniones->count() === 1 ? '' : 'es' }})
                @else
                    Sin calificaciones aún
                @endif
            </p>

            @if($producto->finca)
                <div class="tarjeta origen">
                    <span aria-hidden="true" style="width: 46px; height: 46px; border-radius: 50%; background: rgba(233,185,124,.14); display: flex; align-items: center; justify-content: center; flex-shrink: 0">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#E9B97C" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 20h18"/><path d="m4 20 6-11 4 6 2-3 4 8"/><circle cx="17" cy="6" r="2"/></svg>
                    </span>
                    <div style="flex-grow: 1; min-width: 0">
                        <p style="margin: 0; color: #BFAF9C; font-size: 14px">Origen</p>
                        <p class="serif" style="margin: 0; color: #FFFBF6; font-size: 19px; font-weight: 600">{{ $producto->finca->nombre }}</p>
                    </div>
                    <div style="display: flex; flex-direction: column; align-items: flex-end; gap: 2px; font-size: 15px">
                        <a href="{{ route('catalogo.index', ['finca' => $producto->finca->id]) }}">Más cafés de esta finca</a>
                        <a href="{{ route('productores.index') }}">Ver productores</a>
                    </div>
                </div>
            @endif

            @if(\App\Support\Autorizacion::tienePermiso('OPI_PUBLICAR'))
                <div>
                    <a href="{{ route('opiniones.formulario', $producto) }}" class="btn-miel" style="padding: 13px 24px">
                        {{ $miOpinion ? 'Editar mi opinión' : 'Opinar sobre este café' }}
                    </a>
                </div>
            @endif
        </div>
    </div>

    <section style="margin-top: 64px; max-width: 820px">
        <h2 class="serif" style="margin: 0 0 8px; font-size: 28px; font-weight: 600; color: #FFFBF6">Opiniones</h2>
        @if($opiniones->isEmpty())
            <p style="color: #D9CBB9">Todavía no hay opiniones para este café.</p>
        @else
            @foreach($opiniones as $opinion)
                <div class="opinion">
                    <p style="margin: 0 0 4px; display: flex; flex-wrap: wrap; align-items: center; gap: 8px">
                        <strong style="color: #FFFBF6">{{ $opinion->autor_nombre }}</strong>
                        @if($opinion->insignia_barista)
                            <span class="badge-barista">Barista verificado</span>
                        @endif
                        <span style="color: #BFAF9C">· <span class="estrella" aria-hidden="true">★</span> {{ $opinion->calificacion }} · {{ Carbon::parse($opinion->fecha)->format('d/m/Y') }}</span>
                    </p>
                    <p style="margin: 0; color: #EADDCC">{{ $opinion->comentario }}</p>
                </div>
            @endforeach
        @endif
    </section>
</main>

@endsection
