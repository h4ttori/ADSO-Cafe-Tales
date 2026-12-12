{{-- resources/views/partials/publico-nav.blade.php — cabecera de las páginas públicas --}}
@php
    $catalogo = route('catalogo.index');
    $actual = fn (string $ruta) => request()->routeIs($ruta) ? 'aria-current=page' : '';
@endphp
<nav class="wrap" style="padding-top: 22px; padding-bottom: 22px; display: flex; flex-wrap: wrap; align-items: center; gap: 28px" aria-label="Principal">
    <a href="{{ url('/') }}" style="display: flex; align-items: center; gap: 10px; text-decoration: none; color: #FFFBF6">
        <svg width="38" height="38" viewBox="0 0 40 40" fill="none" stroke="#FFFBF6" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><ellipse cx="20" cy="26" rx="8" ry="10"/><path d="M20 16c-2 4 2 8 0 20"/><path d="M20 14C14 14 10 9 10 3c6 0 10 5 10 11z"/><path d="M20 14c6 0 10-5 10-11-6 0-10 5-10 11z"/></svg>
        <span class="serif" style="font-weight: 600; font-size: 25px; line-height: .95">Café<br>Tales</span>
    </a>
    <div class="nav-links" style="flex-grow: 1; display: flex; flex-wrap: wrap; justify-content: center; align-items: center; gap: 30px; font-size: 15px">
        <a href="{{ url('/') }}" aria-label="Inicio" style="display: flex"><svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 3 2 11h3v9h5v-6h4v6h5v-9h3z"/></svg></a>
        <a href="{{ url('/') }}#historia">Nuestra historia</a>
        <a href="{{ $catalogo }}">Cafés</a>
        <a href="{{ route('productores.index') }}" {{ $actual('productores.*') }}>Productores</a>
        <a href="{{ url('/') }}#proceso">Del cafeto a tu taza</a>
        <a href="{{ route('contacto.formulario') }}" {{ $actual('contacto.*') }}>Contacto</a>
    </div>
    <div class="nav-links" style="display: flex; align-items: center; gap: 18px">
        <a href="{{ $catalogo }}" aria-label="Buscar en el catálogo" style="display: flex"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg></a>
        @guest
            <a href="{{ route('login') }}" style="font-size: 15px; font-weight: 600">Iniciar sesión</a>
            <a href="{{ route('registro') }}" style="font-size: 15px">Registrarse</a>
        @endguest
        <a href="{{ $catalogo }}" class="btn-miel" style="font-size: 15px; padding: 11px 20px"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 9h13v5a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5z"/><path d="M17 10h1.5a2.5 2.5 0 0 1 0 5H17"/><path d="M8 3v3M12 3v3"/></svg>Comprar café</a>
    </div>
</nav>
