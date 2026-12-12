{{-- resources/views/catalogo/index.blade.php --}}
@extends('layouts.publico')

@section('titulo', $finca ? "Cafés de {$finca->nombre} — Cafe Tales" : 'Nuestros cafés — Cafe Tales')

@include('catalogo._estilos')

@php
    use Illuminate\Support\Facades\Storage;

    $r2 = Storage::disk('r2');
    $sinFoto = $r2->url('comunes/catalogo/sin-foto.jpg');
@endphp

@section('contenido')

<header class="catalogo-cabecera">
    @include('partials.publico-nav')
    <div class="wrap" style="padding-top: 56px; padding-bottom: 104px">
        <div style="max-width: 600px">
            @if($finca)
                <p style="margin: 0 0 8px"><a href="{{ route('productores.index') }}" style="text-decoration: none">← Productores</a></p>
                <h1 class="serif" style="margin: 0 0 12px; font-weight: 600; font-size: clamp(36px, 4.4vw, 58px); line-height: 1.06; color: #FFFBF6">Cafés de <span style="color: #E9B97C">{{ $finca->nombre }}</span></h1>
                <p style="margin: 0 0 18px; font-size: 19px; color: #F1E6D8">Cultivados por {{ $finca->vendedor?->nombre ?? 'nuestros caficultores' }}.</p>
                <a href="{{ route('catalogo.index') }}" class="btn-borde" style="padding: 11px 22px; font-size: 15px">Ver todos los cafés</a>
            @else
                <h1 class="serif" style="margin: 0 0 12px; font-weight: 600; font-size: clamp(36px, 4.4vw, 58px); line-height: 1.06; color: #FFFBF6">Nuestros <span style="color: #E9B97C">cafés</span></h1>
                <p style="margin: 0; font-size: 19px; color: #F1E6D8">Cada bolsa viene de una finca colombiana con nombre propio. Elige tu café y conoce la historia de quien lo cultivó.</p>
            @endif
        </div>
    </div>
</header>

<main class="wrap" style="padding-top: 56px; padding-bottom: 88px">
    @if($productos->isEmpty())
        <div class="tarjeta" style="padding: 40px; text-align: center">
            <p class="serif" style="margin: 0 0 8px; font-size: 22px; color: #FFFBF6">No hay productos disponibles.</p>
            <p style="margin: 0; color: #D9CBB9">Pronto tendremos nuevos cafés de nuestras fincas.</p>
        </div>
    @else
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 22px">
            @foreach($productos as $producto)
                <article class="cafe">
                    <a href="{{ route('catalogo.show', $producto) }}" class="cafe-foto{{ $producto->imagen ? '' : ' sin-foto' }}" tabindex="-1" aria-hidden="true">
                        <img src="{{ $producto->imagen ? $r2->url($producto->imagen) : $sinFoto }}" alt="" loading="lazy">
                        <span class="cafe-unidad">{{ $producto->unidad_medida }}</span>
                    </a>
                    <div class="cafe-cuerpo">
                        <h2 class="cafe-nombre"><a href="{{ route('catalogo.show', $producto) }}">{{ $producto->nombre }}</a></h2>
                        <span class="cafe-calificacion">
                            @if($producto->promedio)
                                <span class="estrella" aria-hidden="true">★</span> {{ number_format($producto->promedio, 1) }}
                            @else
                                Sin calificaciones aún
                            @endif
                        </span>
                        @if($producto->etiquetas->isNotEmpty())
                            <div class="catalogo-tag-row etiquetas">
                                @foreach($producto->etiquetas as $etiqueta)
                                    <span class="catalogo-tag">{{ $etiqueta->nombre }}</span>
                                @endforeach
                            </div>
                        @endif
                        <p class="cafe-precio">
                            <span class="catalogo-price">${{ number_format($producto->precio_venta, 0, ',', '.') }}</span>
                            <span class="catalogo-unit">/ {{ $producto->unidad_medida }}</span>
                        </p>
                        <a href="{{ route('catalogo.show', $producto) }}" class="btn-borde" style="justify-content: center; padding: 10px 18px; font-size: 15px">Ver detalle</a>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</main>

@endsection
