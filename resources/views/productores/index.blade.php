{{-- resources/views/productores/index.blade.php --}}
@extends('layouts.publico')

@section('titulo', 'Productores — Cafe Tales')

@push('estilos')
<style>
    .publico .finca { padding: 26px; display: flex; flex-direction: column; gap: 14px; height: 100%; box-sizing: border-box; }
    .publico .finca-icono { width: 52px; height: 52px; border-radius: 50%; background: rgba(233,185,124,.14); display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
    .publico .finca-dato { display: flex; align-items: center; gap: 8px; color: #D9CBB9; font-size: 16px; }
</style>
@endpush

@section('contenido')

<header class="titulo-pagina">
    @include('partials.publico-nav')
    <div class="wrap" style="padding-top: 40px; padding-bottom: 56px">
        <h1 class="serif" style="margin: 0 0 10px; font-weight: 600; font-size: clamp(36px, 4.4vw, 56px); line-height: 1.08; color: #FFFBF6">Nuestros <span style="color: #E9B97C">productores</span></h1>
        <p style="margin: 0; font-size: 19px; color: #D9CBB9; max-width: 620px">Estas son las fincas que hoy tienen su café en Café Tales. Cada una tiene nombre, caficultor y un lugar en el mapa.</p>
    </div>
</header>

<main class="wrap" style="padding-top: 56px; padding-bottom: 88px">
    @if($fincas->isEmpty())
        <div class="tarjeta" style="padding: 40px; text-align: center">
            <p class="serif" style="margin: 0 0 8px; font-size: 22px; color: #FFFBF6">Pronto conocerás a nuestros productores</p>
            <p style="margin: 0 0 20px; color: #D9CBB9">Todavía no hay fincas con cafés publicados.</p>
            <a href="{{ route('contacto.formulario') }}" class="btn-borde" style="padding: 12px 22px">¿Eres caficultor? Escríbenos</a>
        </div>
    @else
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 22px">
            @foreach($fincas as $finca)
                <article class="tarjeta">
                    <div class="finca">
                        <div style="display: flex; align-items: center; gap: 14px">
                            <span class="finca-icono" aria-hidden="true">
                                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#E9B97C" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 20h18"/><path d="m4 20 6-11 4 6 2-3 4 8"/><circle cx="17" cy="6" r="2"/></svg>
                            </span>
                            <h2 class="serif" style="margin: 0; font-size: 23px; font-weight: 600; color: #FFFBF6; line-height: 1.2">{{ $finca->nombre }}</h2>
                        </div>

                        <p class="finca-dato" style="margin: 0">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c1-4 4-6 8-6s7 2 8 6"/></svg>
                            Caficultor: {{ $finca->vendedor?->nombre ?? 'Sin asignar' }}
                        </p>
                        <p class="finca-dato" style="margin: 0">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 9h13v5a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5z"/><path d="M17 10h1.5a2.5 2.5 0 0 1 0 5H17"/></svg>
                            {{ $finca->cafes_activos }} {{ $finca->cafes_activos === 1 ? 'café' : 'cafés' }} en el catálogo
                        </p>

                        <div style="display: flex; flex-wrap: wrap; gap: 12px; margin-top: auto; padding-top: 6px">
                            <a href="{{ route('catalogo.index', ['finca' => $finca->id]) }}" class="btn-miel" style="padding: 11px 20px; font-size: 15px">Ver sus cafés</a>
                            @if(! is_null($finca->latitud) && ! is_null($finca->longitud))
                                <a href="https://www.google.com/maps?q={{ $finca->latitud }},{{ $finca->longitud }}"
                                   class="btn-borde" style="padding: 10px 18px; font-size: 15px"
                                   target="_blank" rel="noopener">Ver en el mapa</a>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</main>

@endsection
