@extends('layouts.publico')

@section('titulo', 'Inicio — Cafe Tales')

@php
    use Illuminate\Support\Facades\Storage;

    // Imágenes comunes de la Home, alojadas en R2 bajo comunes/home/
    $img = fn (string $nombre) => Storage::disk('r2')->url("comunes/home/{$nombre}");
    $catalogo = route('catalogo.index');
@endphp

@push('estilos')
<style>
        .publico .hero-bg {
            background-image:
                linear-gradient(90deg, rgba(18,13,9,.9) 0%, rgba(18,13,9,.72) 38%, rgba(18,13,9,.15) 72%, rgba(18,13,9,0) 100%),
                linear-gradient(180deg, rgba(18,13,9,.55) 0%, rgba(18,13,9,0) 22%),
                url('{{ $img('hero-caficultor.jpg') }}');
            background-size: cover; background-position: center 38%;
        }
        .publico .trad-bg {
            background-color: #1E160F;
            background-image:
                linear-gradient(90deg, rgba(30,22,15,0) 0%, rgba(30,22,15,0) 24%, rgba(30,22,15,.8) 36%, #1E160F 44%),
                url('{{ $img('tradicion-caficultor.jpg') }}');
            background-size: auto 100%, 46% auto; background-repeat: no-repeat; background-position: left center, left 30%;
        }
        .publico .cta-bg {
            background-image:
                linear-gradient(90deg, rgba(18,13,9,.1) 0%, rgba(18,13,9,.35) 55%, rgba(18,13,9,.8) 100%),
                url('{{ $img('cta-cafetal.jpg') }}');
            background-size: cover; background-position: center 55%;
        }

        .publico .paso { margin: 0; position: relative; border-radius: 18px; overflow: hidden; aspect-ratio: 3 / 4; }
        .publico .paso img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
        .publico .paso figcaption { position: absolute; left: 0; right: 0; bottom: 0; padding: 70px 22px 22px; background: linear-gradient(0deg, rgba(18,13,9,.92), rgba(18,13,9,0)); color: #F1E6D8; }
        .publico .paso strong { display: block; font-family: Lora, Georgia, serif; font-size: 22px; color: #E9B97C; }

        /* En pantallas angostas la foto de tradición pasa a ser un fondo atenuado */
        @media (max-width: 768px) {
            .publico .trad-bg { background-image: linear-gradient(rgba(30,22,15,.85), rgba(30,22,15,.85)), url('{{ $img('tradicion-caficultor.jpg') }}'); background-size: cover; background-position: center; }
        }
</style>
@endpush

@section('contenido')

{{-- ══ Hero ══════════════════════════════════════════════════════════════════ --}}
<header class="hero-bg" style="min-height: 720px; display: flex; flex-direction: column">
    @include('partials.publico-nav')

    <div class="wrap" style="flex-grow: 1; display: flex; align-items: center; padding-top: 40px; padding-bottom: 96px">
        <div style="max-width: 640px; display: flex; flex-direction: column; gap: 24px">
            <h1 class="serif" style="margin: 0; font-weight: 600; font-size: clamp(44px, 6vw, 76px); line-height: 1.04; color: #FFFBF6">Más que café…<br><span style="color: #E9B97C">es nuestra tradición</span></h1>
            <p style="margin: 0; font-size: 20px; line-height: 1.55; color: #F1E6D8; max-width: 540px">Apoyamos a los caficultores colombianos que, con amor y dedicación, nos regalan un café de calidad, lleno de historia y sabor.</p>
            <div style="display: flex; flex-wrap: wrap; gap: 14px; margin-top: 8px">
                <a href="{{ $catalogo }}" class="btn-miel" style="padding: 16px 28px">Comprar café<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
                <a href="#historia" class="btn-borde" style="padding: 15px 26px"><svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="11" fill="#FFFBF6"/><path d="M10 8v8l6-4z" fill="#2B1D12"/></svg>Conoce su historia</a>
            </div>
        </div>
    </div>
</header>

{{-- ══ Valores ═══════════════════════════════════════════════════════════════ --}}
<section style="background: #F1E8DA; color: #2B1D12">
    <div class="wrap" style="padding-top: 30px; padding-bottom: 30px; display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 24px">
        <div style="display: flex; align-items: center; gap: 16px">
            <svg width="44" height="44" viewBox="0 0 48 48" fill="none" stroke="#3A2618" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 18c4-2 28-2 32 0"/><path d="M14 18c0-6 4-10 10-10s10 4 10 10"/><circle cx="24" cy="25" r="6"/><path d="M12 42c1-7 6-10 12-10s11 3 12 10"/><path d="M24 32v10"/></svg>
            <p style="margin: 0; font-size: 17px; line-height: 1.3; font-weight: 600">Caficultores<br><span style="font-weight: 400">que inspiran</span></p>
        </div>
        <div style="display: flex; align-items: center; gap: 16px">
            <svg width="44" height="44" viewBox="0 0 48 48" aria-hidden="true"><ellipse cx="24" cy="24" rx="13" ry="18" transform="rotate(35 24 24)" fill="#3A2618"/><path d="M16 36c6-6 2-18 16-24" stroke="#F1E8DA" stroke-width="2.4" fill="none" stroke-linecap="round"/></svg>
            <p style="margin: 0; font-size: 17px; line-height: 1.3; font-weight: 600">Calidad<br><span style="font-weight: 400">que se siente</span></p>
        </div>
        <div style="display: flex; align-items: center; gap: 16px">
            <svg width="44" height="44" viewBox="0 0 48 48" fill="none" stroke="#3A2618" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 40C10 20 22 8 40 8c0 20-12 32-30 32z"/><path d="M10 40 30 18"/><path d="M18 31h8M22 26v-7"/></svg>
            <p style="margin: 0; font-size: 17px; line-height: 1.3; font-weight: 600">Cultivo responsable<br><span style="font-weight: 400">con el planeta</span></p>
        </div>
        <div style="display: flex; align-items: center; gap: 16px">
            <svg width="44" height="44" viewBox="0 0 48 48" fill="none" stroke="#3A2618" stroke-width="2.2" stroke-linejoin="round" aria-hidden="true"><path d="M24 40S7 30 7 18a8.5 8.5 0 0 1 17-2 8.5 8.5 0 0 1 17 2c0 12-17 22-17 22z"/></svg>
            <p style="margin: 0; font-size: 17px; line-height: 1.3; font-weight: 600">Tradición<br><span style="font-weight: 400">que se comparte</span></p>
        </div>
    </div>
</section>

{{-- ══ Tradición ═════════════════════════════════════════════════════════════ --}}
<section id="historia" class="trad-bg">
    <div class="wrap" style="padding-top: 96px; padding-bottom: 96px; display: flex; flex-wrap: wrap; align-items: center; justify-content: flex-end; gap: 48px; min-height: 420px">
        <div style="flex: 0 1 430px; min-width: 0; display: flex; flex-direction: column; gap: 20px">
            <h2 class="serif" style="margin: 0; font-weight: 600; font-size: clamp(32px, 3.6vw, 44px); line-height: 1.1; color: #FFFBF6">Una tradición<br><span style="font-size: .78em">que pasa de generación en generación</span></h2>
            <p class="serif" style="margin: 0; font-size: 18px; line-height: 1.6; color: #EADDCC">Detrás de cada taza de Café Tales hay familias caficultoras que han cuidado la tierra por generaciones. De padres a hijos se pasan el cuándo recoger, cómo fermentar y cuánto sol necesita el grano.</p>
            <a href="{{ route('productores.index') }}" class="btn-borde" style="align-self: flex-start; padding: 13px 24px">Conoce a los productores<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
        </div>
        <div style="flex: 0 1 330px; min-width: 0; position: relative; height: 320px">
            <div style="position: absolute; left: 30px; top: 0; width: 280px; max-width: 85%; background: #E8DCC6; padding: 12px 12px 34px; transform: rotate(5deg); box-shadow: 0 12px 30px rgba(0,0,0,.45)">
                <img src="{{ $img('polaroid-paisaje.jpg') }}" alt="" aria-hidden="true" loading="lazy" style="width: 100%; aspect-ratio: 4 / 3; object-fit: cover; display: block; filter: sepia(.85) grayscale(.35) contrast(1.05)">
            </div>
            <div style="position: absolute; left: 0; top: 54px; width: 300px; max-width: 90%; background: #EFE4D0; padding: 12px 12px 38px; transform: rotate(-4deg); box-shadow: 0 16px 34px rgba(0,0,0,.5)">
                <img src="{{ $img('polaroid-familia.jpg') }}" alt="Tres caficultores de distintas generaciones frente a la marquesina de secado" loading="lazy" style="width: 100%; aspect-ratio: 4 / 3; object-fit: cover; display: block; filter: sepia(.75) grayscale(.45) contrast(1.08)">
            </div>
        </div>
    </div>
</section>

{{-- ══ Del cafeto a tu taza ══════════════════════════════════════════════════ --}}
<section id="proceso" style="background: #120E0A">
    <div class="wrap" style="padding-top: 88px; padding-bottom: 88px">
        <div style="max-width: 620px; margin-bottom: 40px">
            <h2 class="serif" style="margin: 0 0 10px; font-weight: 600; font-size: clamp(32px, 3.6vw, 44px); line-height: 1.1; color: #FFFBF6">Del cafeto <span style="color: #E9B97C">a tu taza</span></h2>
            <p style="margin: 0; font-size: 19px; color: #D9CBB9">Meses de trabajo paciente caben en cada bolsa. Así cuidan los caficultores lo que llega a tu mesa.</p>
        </div>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 22px">
            @foreach ([
                ['proceso-cosecha.jpg',   'Manos recolectando cerezas de café en una canasta', 'Cosecha a mano',   'Grano a grano, solo cuando la cereza está en su punto.'],
                ['proceso-seleccion.jpg', 'Mano sosteniendo cerezas de café maduras',          'Selección',        'Se aparta lo verde y lo dañado: el sabor empieza en el ojo del caficultor.'],
                ['proceso-secado.jpg',    'Caficultor rastrillando café en el patio de secado', 'Secado al sol',    'Con paciencia, volteando el grano varias veces al día.'],
                ['proceso-origen.jpg',    'Manos de un caficultor con café pergamino',         'Origen trazable',  'Finca, altura, variedad y proceso de cada lote, a la vista.'],
            ] as [$foto, $alt, $titulo, $texto])
                <figure class="paso">
                    <img src="{{ $img($foto) }}" alt="{{ $alt }}" loading="lazy">
                    <figcaption><strong>{{ $titulo }}</strong>{{ $texto }}</figcaption>
                </figure>
            @endforeach
        </div>
    </div>
</section>

{{-- ══ Llamado a la acción ═══════════════════════════════════════════════════ --}}
<section class="cta-bg">
    <div class="wrap" style="padding-top: 120px; padding-bottom: 56px; min-height: 260px; display: flex; align-items: flex-end; justify-content: flex-end">
        <div style="background: rgba(30,36,24,.9); border: 1px solid rgba(233,185,124,.25); border-radius: 18px; padding: 26px 28px; display: flex; flex-wrap: wrap; align-items: center; gap: 22px; max-width: 520px">
            <svg width="36" height="36" viewBox="0 0 40 40" fill="none" stroke="#FFFBF6" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 34C8 18 18 8 34 6c0 16-10 26-26 28z"/><path d="M8 34 26 15"/></svg>
            <div style="flex: 1 1 220px; min-width: 0">
                <p class="serif" style="margin: 0; font-weight: 600; font-size: 21px; color: #FFFBF6">Apoya el campo colombiano</p>
                <p style="margin: 0; color: #E2D6C6">y disfruta un café con propósito.</p>
            </div>
            <a href="{{ $catalogo }}" class="btn-miel" style="padding: 14px 24px">Comprar café<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
        </div>
    </div>
</section>

@endsection
