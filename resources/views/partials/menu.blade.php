<!--
    Oculta por el mismo código de permiso que cada módulo deberá exigir en su
    propio controlador (ej. el futuro controlador de /usuarios debe llamar
    Autorizacion::tienePermiso('USR_ADMINISTRAR') además del middleware de
    zona). El middleware ZonaAcceso filtra por ROL, no por permiso — es un
    filtro grueso distinto, no la misma fuente de verdad que este menú.
    Hoy coinciden porque la semilla asigna estos permisos solo a quien
    también cumple la zona, pero son dos mecanismos independientes.
-->
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container-fluid">
        <a class="navbar-brand" href="{{ url('/') }}">Cafe Tales</a>
        <ul class="navbar-nav">
            @if (\App\Support\Autorizacion::tienePermiso('VTA_REGISTRAR'))
                <li class="nav-item"><a class="nav-link" href="{{ url('/ventas') }}">Ventas</a></li>
            @endif
            <li class="nav-item"><a class="nav-link" href="{{ route('catalogo.index') }}">Catálogo</a></li>
            @if (\App\Support\Autorizacion::tienePermiso('OPI_PUBLICAR'))
                <li class="nav-item"><a class="nav-link" href="{{ route('opiniones.mias') }}">Mis opiniones</a></li>
            @endif
            @if (\App\Support\Autorizacion::tienePermiso('OPI_MODERAR'))
                <li class="nav-item"><a class="nav-link" href="{{ route('opiniones.moderacion') }}">Moderación de opiniones</a></li>
            @endif
            @if (\App\Support\Autorizacion::tienePermiso('INS_SOLICITAR'))
                <li class="nav-item"><a class="nav-link" href="{{ route('insignia.solicitar') }}">Solicitar insignia</a></li>
                <li class="nav-item"><a class="nav-link" href="{{ route('insignia.mi-solicitud') }}">Mi solicitud</a></li>
            @endif
            @if (\App\Support\Autorizacion::tienePermiso('INS_APROBAR'))
                <li class="nav-item"><a class="nav-link" href="{{ route('insignia.revisar') }}">Revisar solicitudes</a></li>
            @endif
            @if (\App\Support\Autorizacion::tienePermiso('MSG_ESCRIBIR'))
                @php($noLeidosCliente = \App\Models\Mensaje::noLeidosPara(auth()->id(), esComerciante: false))
                <li class="nav-item">
                    <a class="nav-link" href="{{ route('mensajes.mi-conversacion') }}">
                        Mi conversación @if($noLeidosCliente > 0)({{ $noLeidosCliente }})@endif
                    </a>
                </li>
            @endif
            @if (\App\Support\Autorizacion::tienePermiso('MSG_ATENDER'))
                @php($noLeidosTienda = \App\Models\Mensaje::noLeidosPara(auth()->id(), esComerciante: true))
                <li class="nav-item">
                    <a class="nav-link" href="{{ route('mensajes.bandeja') }}">
                        Mensajes @if($noLeidosTienda > 0)({{ $noLeidosTienda }})@endif
                    </a>
                </li>
            @endif
            @if (\App\Support\Autorizacion::tienePermiso('RPT_VER'))
                <li class="nav-item"><a class="nav-link" href="{{ url('/reportes') }}">Reportes</a></li>
            @endif
            @if (\App\Support\Autorizacion::tienePermiso('CAT_ADMINISTRAR'))
                <li class="nav-item"><a class="nav-link" href="{{ route('categorias.index') }}">Categorías</a></li>
            @endif
            @if (\App\Support\Autorizacion::tienePermiso('ETQ_ADMINISTRAR'))
                <li class="nav-item"><a class="nav-link" href="{{ route('etiquetas.tipos.index') }}">Etiquetas</a></li>
            @endif
            @if (\App\Support\Autorizacion::tienePermiso('FIN_ADMINISTRAR'))
                <li class="nav-item"><a class="nav-link" href="{{ route('fincas.index') }}">Fincas</a></li>
            @endif
            @if (\App\Support\Autorizacion::tienePermiso('PRO_CREAR') || \App\Support\Autorizacion::tienePermiso('PRO_EDITAR') || \App\Support\Autorizacion::tienePermiso('PRO_DESACTIVAR'))
                <li class="nav-item"><a class="nav-link" href="{{ route('productos.index') }}">Productos</a></li>
            @endif
            @if (\App\Support\Autorizacion::tienePermiso('CLI_CREAR') || \App\Support\Autorizacion::tienePermiso('CLI_EDITAR') || \App\Support\Autorizacion::tienePermiso('CLI_DESACTIVAR'))
                <li class="nav-item"><a class="nav-link" href="{{ route('clientes.index') }}">Clientes</a></li>
            @endif
            @if (\App\Support\Autorizacion::tienePermiso('INV_CONSULTAR') || \App\Support\Autorizacion::tienePermiso('INV_ENTRADA') || \App\Support\Autorizacion::tienePermiso('INV_AJUSTAR'))
                <li class="nav-item"><a class="nav-link" href="{{ route('inventario.index') }}">Inventario</a></li>
            @endif
            @if (\App\Support\Autorizacion::tienePermiso('EMP_ADMINISTRAR'))
                <li class="nav-item"><a class="nav-link" href="{{ route('facturacion.empresa') }}">Empresa</a></li>
            @endif
            @if (\App\Support\Autorizacion::tienePermiso('RES_ADMINISTRAR'))
                <li class="nav-item"><a class="nav-link" href="{{ route('facturacion.resoluciones.index') }}">Resoluciones</a></li>
            @endif
            @if (\App\Support\Autorizacion::tienePermiso('USR_ADMINISTRAR'))
                <li class="nav-item"><a class="nav-link" href="{{ url('/usuarios') }}">Usuarios</a></li>
            @endif
            @if (\App\Support\Autorizacion::tienePermiso('ROL_ADMINISTRAR'))
                <li class="nav-item"><a class="nav-link" href="{{ route('roles.permisos.edit') }}">Permisos</a></li>
            @endif
            <li class="nav-item"><a class="nav-link" href="{{ route('perfil.show') }}">Mi perfil</a></li>
        </ul>
        <form method="POST" action="{{ route('logout') }}" class="ms-auto">
            @csrf
            <button type="submit" class="btn btn-outline-secondary btn-sm">Salir</button>
        </form>
    </div>
</nav>
