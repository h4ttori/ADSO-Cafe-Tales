{{-- resources/views/auth/registro.blade.php --}}
@extends('layouts.publico')

@section('titulo', 'Crear cuenta — Cafe Tales')

@include('auth._estilos')

@push('estilos')
<style>
    .publico .tipos { border: 0; margin: 0; padding: 0; min-width: 0; }
    .publico .tipos legend { font-weight: 600; color: #F1E6D8; font-size: 16px; margin-bottom: 10px; padding: 0; }
    .publico .opciones { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; }
    .publico .opcion { position: relative; display: flex; gap: 14px; align-items: flex-start; cursor: pointer;
        background: #120E0A; border: 1.5px solid rgba(233,185,124,.35); border-radius: 14px; padding: 18px; transition: border-color .15s, background .15s; }
    .publico .opcion:hover { border-color: #E9B97C; }
    .publico .opcion input { position: absolute; opacity: 0; width: 1px; height: 1px; }
    .publico .opcion .icono { flex: none; width: 44px; height: 44px; border-radius: 50%; display: grid; place-items: center;
        background: rgba(233,185,124,.14); color: #E9B97C; }
    .publico .opcion strong { display: block; color: #FFFBF6; font-size: 17px; }
    .publico .opcion span.detalle { display: block; color: #BFAF9C; font-size: 15px; line-height: 1.45; margin-top: 2px; }
    .publico .opcion:has(input:checked) { border-color: #E9B97C; background: rgba(233,185,124,.10); box-shadow: 0 0 0 1px #E9B97C inset; }
    .publico .opcion:has(input:focus-visible) { outline: 2px solid #E9B97C; outline-offset: 2px; }
</style>
@endpush

@section('contenido')

<header class="titulo-pagina">
    @include('partials.publico-nav')
    <div class="wrap" style="padding-top: 40px; padding-bottom: 56px">
        <h1 class="serif" style="margin: 0 0 10px; font-weight: 600; font-size: clamp(36px, 4.4vw, 56px); line-height: 1.08; color: #FFFBF6">Crea tu cuenta</h1>
        <p style="margin: 0; font-size: 19px; color: #D9CBB9; max-width: 620px">Únete a Cafe Tales para comprar café con historia o para vender el café de tu finca.</p>
    </div>
</header>

<main class="wrap" style="padding-top: 56px; padding-bottom: 88px">
    <div class="tarjeta" style="max-width: 720px; padding: 32px">
        @if ($errors->any())
            <div role="alert" style="border: 1px solid #FFB4A8; background: rgba(255,180,168,.08); border-radius: 12px; padding: 14px 18px; margin-bottom: 24px">
                <p class="error" style="font-weight: 600; margin-bottom: 4px">Revisa estos datos:</p>
                <ul class="error" style="margin: 0; padding-left: 20px">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('registro.store') }}" style="display: flex; flex-direction: column; gap: 24px">
            @csrf

            <fieldset class="tipos">
                <legend>¿Cómo quieres usar Cafe Tales?</legend>
                <div class="opciones">
                    <label class="opcion" for="tipo_comprador">
                        <input type="radio" name="tipo_cuenta" id="tipo_comprador" value="comprador" @checked(old('tipo_cuenta', 'comprador') === 'comprador') required>
                        <span class="icono" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 9h13v5a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5z"/><path d="M17 10h1.5a2.5 2.5 0 0 1 0 5H17"/><path d="M8 3v3M12 3v3"/></svg></span>
                        <span><strong>Quiero comprar café</strong><span class="detalle">Compra, opina sobre tus tazas y gana insignias.</span></span>
                    </label>
                    <label class="opcion" for="tipo_vendedor">
                        <input type="radio" name="tipo_cuenta" id="tipo_vendedor" value="vendedor" @checked(old('tipo_cuenta') === 'vendedor')>
                        <span class="icono" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 40 40" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><ellipse cx="20" cy="26" rx="8" ry="10"/><path d="M20 16c-2 4 2 8 0 20"/><path d="M20 14C14 14 10 9 10 3c6 0 10 5 10 11z"/><path d="M20 14c6 0 10-5 10-11-6 0-10 5-10 11z"/></svg></span>
                        <span><strong>Soy caficultor y quiero vender</strong><span class="detalle">Registra tu finca, tus cafés y tus ventas.</span></span>
                    </label>
                </div>
                @error('tipo_cuenta')<p class="error" style="margin-top: 8px">{{ $message }}</p>@enderror
            </fieldset>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px">
                <div class="campo">
                    <label for="nombre">Nombre</label>
                    <input type="text" name="nombre" id="nombre" maxlength="120" value="{{ old('nombre') }}" required autocomplete="name" @error('nombre') aria-invalid="true" @enderror>
                </div>
                <div class="campo">
                    <label for="email">Correo electrónico</label>
                    <input type="email" name="email" id="email" maxlength="120" value="{{ old('email') }}" required autocomplete="email" @error('email') aria-invalid="true" @enderror>
                </div>
                <div class="campo">
                    <label for="password">Contraseña</label>
                    <input type="password" name="password" id="password" required minlength="8" autocomplete="new-password" @error('password') aria-invalid="true" @enderror>
                </div>
                <div class="campo">
                    <label for="password_confirmation">Confirmar contraseña</label>
                    <input type="password" name="password_confirmation" id="password_confirmation" required minlength="8" autocomplete="new-password">
                </div>
            </div>

            <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 20px">
                <button type="submit" class="btn-miel" style="padding: 14px 28px; font-size: 16px; cursor: pointer">
                    Crear cuenta
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </button>
                <span style="color: #BFAF9C; font-size: 15px">¿Ya tienes cuenta? <a href="{{ route('login') }}">Inicia sesión</a></span>
            </div>
        </form>
    </div>
</main>

@endsection
