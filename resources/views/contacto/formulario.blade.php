{{-- resources/views/contacto/formulario.blade.php --}}
@extends('layouts.publico')

@section('titulo', 'Contacto — Cafe Tales')

@push('estilos')
<style>
    .publico .campo { display: flex; flex-direction: column; gap: 6px; }
    .publico .campo label { font-weight: 600; color: #F1E6D8; font-size: 16px; }
    .publico .campo .opcional { font-weight: 400; color: #BFAF9C; }
    .publico .campo input, .publico .campo select, .publico .campo textarea {
        background: #120E0A; color: #FFFBF6; border: 1.5px solid rgba(233,185,124,.35); border-radius: 12px;
        padding: 12px 14px; font: inherit; font-size: 16px; width: 100%; box-sizing: border-box;
    }
    .publico .campo input:focus, .publico .campo select:focus, .publico .campo textarea:focus { outline: 2px solid #E9B97C; outline-offset: 1px; border-color: #E9B97C; }
    .publico .campo .error { color: #FFB4A8; font-size: 15px; margin: 0; }
    .publico .trampa { position: absolute; left: -9999px; width: 1px; height: 1px; overflow: hidden; }
</style>
@endpush

@section('contenido')

<header class="titulo-pagina">
    @include('partials.publico-nav')
    <div class="wrap" style="padding-top: 40px; padding-bottom: 56px">
        <h1 class="serif" style="margin: 0 0 10px; font-weight: 600; font-size: clamp(36px, 4.4vw, 56px); line-height: 1.08; color: #FFFBF6">Escríbenos</h1>
        <p style="margin: 0; font-size: 19px; color: #D9CBB9; max-width: 620px">¿Tienes una finca y quieres vender tu café, necesitas comprar al por mayor o te interesa una alianza? Cuéntanos y te respondemos.</p>
    </div>
</header>

<main class="wrap" style="padding-top: 56px; padding-bottom: 88px">
    <div class="tarjeta" style="max-width: 720px; padding: 32px">
        @if(session('exito'))
            <div role="status" style="background: rgba(233,185,124,.14); border: 1px solid #E9B97C; border-radius: 12px; padding: 14px 18px; margin-bottom: 24px; color: #FFFBF6">
                {{ session('exito') }}
            </div>
        @endif

        <form method="POST" action="{{ route('contacto.enviar') }}" style="display: flex; flex-direction: column; gap: 20px" novalidate>
            @csrf

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px">
                <div class="campo">
                    <label for="nombre">Nombre</label>
                    <input id="nombre" name="nombre" type="text" maxlength="100" required autocomplete="name" value="{{ old('nombre') }}" @error('nombre') aria-invalid="true" aria-describedby="error-nombre" @enderror>
                    @error('nombre')<p class="error" id="error-nombre">{{ $message }}</p>@enderror
                </div>
                <div class="campo">
                    <label for="email">Correo electrónico</label>
                    <input id="email" name="email" type="email" maxlength="150" required autocomplete="email" value="{{ old('email') }}" @error('email') aria-invalid="true" aria-describedby="error-email" @enderror>
                    @error('email')<p class="error" id="error-email">{{ $message }}</p>@enderror
                </div>
                <div class="campo">
                    <label for="telefono">Teléfono <span class="opcional">(opcional)</span></label>
                    <input id="telefono" name="telefono" type="tel" maxlength="30" autocomplete="tel" value="{{ old('telefono') }}" @error('telefono') aria-invalid="true" aria-describedby="error-telefono" @enderror>
                    @error('telefono')<p class="error" id="error-telefono">{{ $message }}</p>@enderror
                </div>
                <div class="campo">
                    <label for="tipo">¿Sobre qué nos escribes?</label>
                    <select id="tipo" name="tipo" required @error('tipo') aria-invalid="true" aria-describedby="error-tipo" @enderror>
                        <option value="" disabled @selected(! old('tipo'))>Elige una opción</option>
                        @foreach($tipos as $valor => $etiqueta)
                            <option value="{{ $valor }}" @selected(old('tipo') === $valor)>{{ $etiqueta }}</option>
                        @endforeach
                    </select>
                    @error('tipo')<p class="error" id="error-tipo">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="campo">
                <label for="mensaje">Mensaje</label>
                <textarea id="mensaje" name="mensaje" rows="6" minlength="10" maxlength="2000" required @error('mensaje') aria-invalid="true" aria-describedby="error-mensaje" @enderror>{{ old('mensaje') }}</textarea>
                @error('mensaje')<p class="error" id="error-mensaje">{{ $message }}</p>@enderror
            </div>

            {{-- Campo trampa contra bots: oculto para personas y lectores de pantalla --}}
            <div class="trampa" aria-hidden="true">
                <label for="sitio_web">No llenes este campo</label>
                <input id="sitio_web" name="sitio_web" type="text" tabindex="-1" autocomplete="off">
            </div>

            <div>
                <button type="submit" class="btn-miel" style="padding: 14px 28px; font-size: 16px; cursor: pointer">
                    Enviar mensaje
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </button>
            </div>
        </form>
    </div>
</main>

@endsection
