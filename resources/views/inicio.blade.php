@extends('layouts.app')

@section('titulo', 'Inicio — Cafe Tales')

@section('contenido')

{{-- ══ Hero ══════════════════════════════════════════════════════════════════ --}}
<section class="rounded-3 p-5 mb-5"
         style="background:#8B4F3A; color:#FFFBF6; min-height:52vh; display:flex; align-items:center;">
    <div class="row align-items-center g-4 w-100">

        <div class="col-lg-8">
            <p class="mb-2 fw-semibold"
               style="letter-spacing:.12em; text-transform:uppercase; font-size:.82rem; opacity:.75">
                Relatos de Finca &middot; Cafe Tales
            </p>

            <h1 class="display-4 fw-bold mb-3" style="line-height:1.1">
                Cada taza<br>tiene su historia.
            </h1>

            <p class="lead mb-4" style="max-width:52ch; opacity:.9; font-weight:400">
                Somos la plataforma que pone en el centro al caficultor campesino.
                Desde la finca hasta tu taza &mdash; con trazabilidad real, precios
                justos y la historia detrás de cada grano.
            </p>

            <a href="{{ route('catalogo.index') }}"
               class="btn btn-lg px-5 py-3 fw-semibold"
               style="background:#C98A3E; color:#2B211C; border:none; font-size:1rem;">
                Ver catálogo de productos
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none"
                     viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"
                     class="ms-2 align-text-bottom" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M17 8l4 4m0 0l-4 4m4-4H3"/>
                </svg>
            </a>
        </div>

        <div class="col-lg-4 d-none d-lg-flex justify-content-center" aria-hidden="true">
            <svg width="210" height="210" viewBox="0 0 210 210" fill="none"
                 xmlns="http://www.w3.org/2000/svg">
                <circle cx="105" cy="105" r="100" fill="#6d3c2c" opacity=".45"/>
                {{-- Steam --}}
                <path d="M68 72 Q73 60 78 72" stroke="#C98A3E" stroke-width="3.5"
                      fill="none" stroke-linecap="round"/>
                <path d="M88 65 Q93 52 98 65" stroke="#C98A3E" stroke-width="3.5"
                      fill="none" stroke-linecap="round"/>
                <path d="M108 70 Q113 58 118 70" stroke="#C98A3E" stroke-width="3.5"
                      fill="none" stroke-linecap="round"/>
                {{-- Cup body --}}
                <rect x="52" y="85" width="90" height="62" rx="10" fill="#FFFBF6" opacity=".92"/>
                {{-- Cup handle --}}
                <path d="M142 100 Q164 100 164 112 Q164 124 142 124"
                      stroke="#FFFBF6" stroke-width="5" fill="none"
                      stroke-linecap="round" opacity=".85"/>
                {{-- Liquid surface --}}
                <ellipse cx="97" cy="88" rx="45" ry="7" fill="#C98A3E" opacity=".75"/>
                {{-- Saucer --}}
                <ellipse cx="97" cy="150" rx="58" ry="9" fill="#FFFBF6" opacity=".55"/>
            </svg>
        </div>

    </div>
</section>

{{-- ══ Tres pilares ════════════════════════════════════════════════════════════ --}}
<section class="mb-5">
    <h2 class="text-center fw-bold mb-2">Nuestra propuesta</h2>
    <p class="text-center mb-4"
       style="color:#6B5B4F; max-width:60ch; margin-inline:auto;">
        Una cadena de valor construida desde el origen, transparente y justa para todos.
    </p>

    <div class="row g-4">

        {{-- Pilar 1: El caficultor --}}
        <div class="col-md-4">
            <div class="card h-100 border-0 p-4 text-center shadow-sm">
                <div class="mb-3 d-flex justify-content-center">
                    <svg width="64" height="64" viewBox="0 0 64 64" fill="none"
                         xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <circle cx="32" cy="32" r="32" fill="#F2E8DC"/>
                        {{-- Person --}}
                        <circle cx="30" cy="20" r="7" fill="#8B4F3A"/>
                        <path d="M18 46 Q18 32 30 32 Q42 32 42 46" fill="#8B4F3A"/>
                        {{-- Leaf / plant --}}
                        <path d="M38 28 Q46 22 48 30" stroke="#C98A3E" stroke-width="2.5"
                              fill="none" stroke-linecap="round"/>
                        <path d="M42 24 Q50 28 48 36" stroke="#C98A3E" stroke-width="2.5"
                              fill="none" stroke-linecap="round"/>
                        <line x1="45" y1="24" x2="47" y2="34" stroke="#C98A3E"
                              stroke-width="1.5" stroke-linecap="round"/>
                    </svg>
                </div>
                <h5 class="fw-bold mb-2">El caficultor campesino</h5>
                <p style="color:#6B5B4F; font-size:.92rem; line-height:1.6">
                    Cada producto tiene un productor detrás: una familia, una finca,
                    un proceso cuidado a mano. Damos nombre y rostro a quienes cultivan
                    el café.
                </p>
            </div>
        </div>

        {{-- Pilar 2: Origen trazable --}}
        <div class="col-md-4">
            <div class="card h-100 border-0 p-4 text-center shadow-sm">
                <div class="mb-3 d-flex justify-content-center">
                    <svg width="64" height="64" viewBox="0 0 64 64" fill="none"
                         xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <circle cx="32" cy="32" r="32" fill="#F2E8DC"/>
                        {{-- Mountain back --}}
                        <polygon points="32,12 52,46 12,46" fill="#C98A3E" opacity=".6"/>
                        {{-- Mountain front --}}
                        <polygon points="20,30 38,48 2,48" fill="#8B4F3A"/>
                        {{-- Snow cap --}}
                        <polygon points="32,12 38,24 26,24" fill="#FFFBF6" opacity=".85"/>
                        {{-- Sun dot --}}
                        <circle cx="50" cy="18" r="5" fill="#C98A3E" opacity=".8"/>
                    </svg>
                </div>
                <h5 class="fw-bold mb-2">Origen trazable</h5>
                <p style="color:#6B5B4F; font-size:.92rem; line-height:1.6">
                    Finca de origen, altitud, variedad y proceso de beneficio — toda la
                    información disponible para que sepas exactamente de dónde viene tu
                    café antes de comprarlo.
                </p>
            </div>
        </div>

        {{-- Pilar 3: Tu taza, su historia --}}
        <div class="col-md-4">
            <div class="card h-100 border-0 p-4 text-center shadow-sm">
                <div class="mb-3 d-flex justify-content-center">
                    <svg width="64" height="64" viewBox="0 0 64 64" fill="none"
                         xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <circle cx="32" cy="32" r="32" fill="#F2E8DC"/>
                        {{-- Steam --}}
                        <path d="M22 20 Q24 16 26 20" stroke="#C98A3E" stroke-width="2"
                              fill="none" stroke-linecap="round"/>
                        <path d="M30 18 Q32 14 34 18" stroke="#C98A3E" stroke-width="2"
                              fill="none" stroke-linecap="round"/>
                        <path d="M38 20 Q40 16 42 20" stroke="#C98A3E" stroke-width="2"
                              fill="none" stroke-linecap="round"/>
                        {{-- Cup body --}}
                        <rect x="16" y="28" width="30" height="20" rx="5" fill="#8B4F3A"/>
                        {{-- Handle --}}
                        <path d="M46 32 Q54 32 54 38 Q54 44 46 44"
                              stroke="#8B4F3A" stroke-width="3.5" fill="none"
                              stroke-linecap="round"/>
                        {{-- Saucer --}}
                        <ellipse cx="31" cy="50" rx="18" ry="4"
                                 fill="#C98A3E" opacity=".55"/>
                    </svg>
                </div>
                <h5 class="fw-bold mb-2">Tu taza, su historia</h5>
                <p style="color:#6B5B4F; font-size:.92rem; line-height:1.6">
                    Comercializamos directamente con el productor para que el precio justo
                    llegue a quien trabaja el campo y el sabor auténtico llegue a quien
                    disfruta la taza.
                </p>
            </div>
        </div>

    </div>
</section>

{{-- ══ Misión + segundo CTA ════════════════════════════════════════════════════ --}}
<section class="rounded-3 p-5 text-center mb-2" style="background:#F2E8DC;">
    <p class="fw-semibold mb-3"
       style="color:#8B4F3A; font-size:.82rem; letter-spacing:.12em; text-transform:uppercase;">
        Nuestra misión
    </p>
    <blockquote class="blockquote mb-4">
        <p class="fs-5 fw-normal"
           style="max-width:70ch; margin-inline:auto; font-style:italic; color:#2B211C; line-height:1.7">
            &ldquo;Cafe Tales es el sistema detrás de cada historia de café: desde que el
            caficultor registra su finca hasta que el cliente deja su opinión sobre
            la taza que se tomó.&rdquo;
        </p>
    </blockquote>
    <a href="{{ route('catalogo.index') }}" class="btn btn-primary btn-lg px-5">
        Explorar el catálogo
    </a>
</section>

@endsection
