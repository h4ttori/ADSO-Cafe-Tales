{{-- resources/views/auth/login.blade.php --}}
@extends('layouts.publico')

@section('titulo', 'Iniciar sesión — Cafe Tales')

@include('auth._estilos')

@section('contenido')

<header class="titulo-pagina">
    @include('partials.publico-nav')
    <div class="wrap" style="padding-top: 40px; padding-bottom: 56px">
        <h1 class="serif" style="margin: 0 0 10px; font-weight: 600; font-size: clamp(36px, 4.4vw, 56px); line-height: 1.08; color: #FFFBF6">Bienvenido de vuelta</h1>
        <p style="margin: 0; font-size: 19px; color: #D9CBB9; max-width: 620px">Entra a tu cuenta de Cafe Tales para seguir la historia de cada taza.</p>
    </div>
</header>

<main class="wrap" style="padding-top: 56px; padding-bottom: 88px">
    <div class="tarjeta" style="max-width: 480px; padding: 32px">
        @if (session('exito'))
            <div role="status" style="background: rgba(233,185,124,.14); border: 1px solid #E9B97C; border-radius: 12px; padding: 14px 18px; margin-bottom: 24px; color: #FFFBF6">
                {{ session('exito') }}
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" style="border: 1px solid #FFB4A8; background: rgba(255,180,168,.08); border-radius: 12px; padding: 14px 18px; margin-bottom: 24px">
                <p class="error">{{ $errors->first() }}</p>
            </div>
        @endif

        <form method="POST" action="{{ route('login.store') }}" style="display: flex; flex-direction: column; gap: 20px">
            @csrf
            <div class="campo">
                <label for="email">Correo electrónico</label>
                <input type="email" name="email" id="email" value="{{ old('email') }}" required autofocus autocomplete="email" @error('email') aria-invalid="true" @enderror>
            </div>
            <div class="campo">
                <label for="password">Contraseña</label>
                <input type="password" name="password" id="password" required autocomplete="current-password">
            </div>

            <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 20px">
                <button type="submit" class="btn-miel" style="padding: 14px 28px; font-size: 16px; cursor: pointer">
                    Entrar
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </button>
                <span style="color: #BFAF9C; font-size: 15px">¿No tienes cuenta? <a href="{{ route('registro') }}">Crea una</a></span>
            </div>
        </form>
    </div>
</main>

@endsection
