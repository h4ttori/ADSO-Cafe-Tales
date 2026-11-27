<nav class="navbar navbar-expand-lg navbar-light bg-light">
    <div class="container-fluid">
        <a class="navbar-brand" href="{{ url('/') }}">CaféSIGEV</a>
        <ul class="navbar-nav">
            @if (\App\Support\Autorizacion::tienePermiso('VTA_REGISTRAR'))
                <li class="nav-item"><a class="nav-link" href="{{ url('/ventas') }}">Ventas</a></li>
            @endif
            @if (\App\Support\Autorizacion::tienePermiso('RPT_VER'))
                <li class="nav-item"><a class="nav-link" href="{{ url('/reportes') }}">Reportes</a></li>
            @endif
            @if (\App\Support\Autorizacion::tienePermiso('USR_ADMINISTRAR'))
                <li class="nav-item"><a class="nav-link" href="{{ url('/usuarios') }}">Usuarios</a></li>
            @endif
        </ul>
        <form method="POST" action="{{ route('logout') }}" class="ms-auto">
            @csrf
            <button type="submit" class="btn btn-outline-secondary btn-sm">Salir</button>
        </form>
    </div>
</nav>
