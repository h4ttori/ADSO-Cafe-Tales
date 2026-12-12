@php
    use App\Support\Autorizacion;

    $enComercial     = request()->routeIs('ventas.*', 'catalogo.*', 'clientes.*', 'mis-compras.*');
    $enInventario    = request()->routeIs('productos.*', 'fincas.*', 'inventario.*', 'lotes.*');
    $enComunidad     = request()->routeIs('opiniones.*', 'insignia.*', 'mensajes.*', 'contactos.*');
    $enConfiguracion = request()->routeIs('facturacion.*', 'categorias.*', 'etiquetas.*');
    $enAdmin         = request()->routeIs('usuarios.*', 'roles.*');

    $tieneInventario = Autorizacion::tienePermiso('PRO_CREAR')
        || Autorizacion::tienePermiso('PRO_EDITAR')
        || Autorizacion::tienePermiso('PRO_DESACTIVAR')
        || Autorizacion::tienePermiso('FIN_ADMINISTRAR')
        || Autorizacion::tienePermiso('INV_CONSULTAR')
        || Autorizacion::tienePermiso('INV_ENTRADA')
        || Autorizacion::tienePermiso('INV_AJUSTAR');

    $tieneComunidad = Autorizacion::tienePermiso('OPI_PUBLICAR')
        || Autorizacion::tienePermiso('OPI_MODERAR')
        || Autorizacion::tienePermiso('MSG_ESCRIBIR')
        || Autorizacion::tienePermiso('MSG_ATENDER')
        || Autorizacion::tienePermiso('INS_SOLICITAR')
        || Autorizacion::tienePermiso('INS_APROBAR')
        || Autorizacion::tienePermiso('CON_ATENDER');

    $tieneConfiguracion = Autorizacion::tienePermiso('EMP_ADMINISTRAR')
        || Autorizacion::tienePermiso('RES_ADMINISTRAR')
        || Autorizacion::tienePermiso('CAT_ADMINISTRAR')
        || Autorizacion::tienePermiso('ETQ_ADMINISTRAR');

    $tieneAdmin = Autorizacion::tienePermiso('USR_ADMINISTRAR')
        || Autorizacion::tienePermiso('ROL_ADMINISTRAR');
@endphp

<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container-fluid">
        <a class="navbar-brand" href="{{ url('/') }}">Cafe Tales</a>

        <button class="navbar-toggler" type="button"
                data-bs-toggle="collapse" data-bs-target="#navMain"
                aria-controls="navMain" aria-expanded="false" aria-label="Abrir menú">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navMain">
            @auth
                <ul class="navbar-nav me-auto">

                    {{-- ── Comercial ──────────────────────────────────────── --}}
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle{{ $enComercial ? ' active' : '' }}"
                           href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            Comercial
                        </a>
                        <ul class="dropdown-menu">
                            @if (Autorizacion::tienePermiso('VTA_REGISTRAR'))
                                <li>
                                    <a class="dropdown-item{{ request()->routeIs('ventas.*') ? ' active' : '' }}"
                                       href="{{ url('/ventas') }}">Ventas</a>
                                </li>
                            @endif
                            <li>
                                <a class="dropdown-item{{ request()->routeIs('catalogo.*') ? ' active' : '' }}"
                                   href="{{ route('catalogo.index') }}">Catálogo</a>
                            </li>
                            @if (Autorizacion::tienePermiso('CLI_CREAR') || Autorizacion::tienePermiso('CLI_EDITAR') || Autorizacion::tienePermiso('CLI_DESACTIVAR'))
                                <li>
                                    <a class="dropdown-item{{ request()->routeIs('clientes.*') ? ' active' : '' }}"
                                       href="{{ route('clientes.index') }}">Clientes</a>
                                </li>
                            @endif
                            <li>
                                <a class="dropdown-item{{ request()->routeIs('mis-compras.*') ? ' active' : '' }}"
                                   href="{{ route('mis-compras.index') }}">Mis compras</a>
                            </li>
                        </ul>
                    </li>

                    {{-- ── Inventario ──────────────────────────────────────── --}}
                    @if ($tieneInventario)
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle{{ $enInventario ? ' active' : '' }}"
                               href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                Inventario
                            </a>
                            <ul class="dropdown-menu">
                                @if (Autorizacion::tienePermiso('PRO_CREAR') || Autorizacion::tienePermiso('PRO_EDITAR') || Autorizacion::tienePermiso('PRO_DESACTIVAR'))
                                    <li>
                                        <a class="dropdown-item{{ request()->routeIs('productos.*') ? ' active' : '' }}"
                                           href="{{ route('productos.index') }}">Productos</a>
                                    </li>
                                @endif
                                @if (Autorizacion::tienePermiso('FIN_ADMINISTRAR'))
                                    <li>
                                        <a class="dropdown-item{{ request()->routeIs('fincas.*') ? ' active' : '' }}"
                                           href="{{ route('fincas.index') }}">Fincas</a>
                                    </li>
                                @endif
                                @if (Autorizacion::tienePermiso('INV_CONSULTAR') || Autorizacion::tienePermiso('INV_ENTRADA') || Autorizacion::tienePermiso('INV_AJUSTAR'))
                                    <li>
                                        <a class="dropdown-item{{ request()->routeIs('inventario.*') ? ' active' : '' }}"
                                           href="{{ route('inventario.index') }}">Inventario</a>
                                    </li>
                                @endif
                            </ul>
                        </li>
                    @endif

                    {{-- ── Comunidad ───────────────────────────────────────── --}}
                    @if ($tieneComunidad)
                        @php
                            $noLeidosCliente = Autorizacion::tienePermiso('MSG_ESCRIBIR')
                                ? \App\Models\Mensaje::noLeidosPara(auth()->id(), esComerciante: false)
                                : 0;
                            $noLeidosTienda = Autorizacion::tienePermiso('MSG_ATENDER')
                                ? \App\Models\Mensaje::noLeidosPara(auth()->id(), esComerciante: true)
                                : 0;
                            $contactosPendientes = Autorizacion::tienePermiso('CON_ATENDER')
                                ? \App\Models\Contacto::pendientes()
                                : 0;
                            $totalNoLeidos = $noLeidosCliente + $noLeidosTienda + $contactosPendientes;
                        @endphp
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle{{ $enComunidad ? ' active' : '' }}"
                               href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                Comunidad @if ($totalNoLeidos > 0)
                                    <span class="badge bg-danger rounded-pill ms-1">{{ $totalNoLeidos }}</span>
                                @endif
                            </a>
                            <ul class="dropdown-menu">
                                @if (Autorizacion::tienePermiso('OPI_PUBLICAR'))
                                    <li>
                                        <a class="dropdown-item" href="{{ route('opiniones.mias') }}">Mis opiniones</a>
                                    </li>
                                @endif
                                @if (Autorizacion::tienePermiso('OPI_MODERAR'))
                                    <li>
                                        <a class="dropdown-item" href="{{ route('opiniones.moderacion') }}">Moderación de opiniones</a>
                                    </li>
                                @endif
                                @if (Autorizacion::tienePermiso('INS_SOLICITAR'))
                                    <li>
                                        <a class="dropdown-item" href="{{ route('insignia.solicitar') }}">Solicitar insignia</a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item" href="{{ route('insignia.mi-solicitud') }}">Mi solicitud</a>
                                    </li>
                                @endif
                                @if (Autorizacion::tienePermiso('INS_APROBAR'))
                                    <li>
                                        <a class="dropdown-item" href="{{ route('insignia.revisar') }}">Revisar solicitudes</a>
                                    </li>
                                @endif
                                @if (Autorizacion::tienePermiso('MSG_ESCRIBIR'))
                                    <li>
                                        <a class="dropdown-item" href="{{ route('mensajes.mi-conversacion') }}">
                                            Mi conversación @if ($noLeidosCliente > 0)
                                                <span class="badge bg-danger rounded-pill ms-1">{{ $noLeidosCliente }}</span>
                                            @endif
                                        </a>
                                    </li>
                                @endif
                                @if (Autorizacion::tienePermiso('MSG_ATENDER'))
                                    <li>
                                        <a class="dropdown-item" href="{{ route('mensajes.bandeja') }}">
                                            Mensajes @if ($noLeidosTienda > 0)
                                                <span class="badge bg-danger rounded-pill ms-1">{{ $noLeidosTienda }}</span>
                                            @endif
                                        </a>
                                    </li>
                                @endif
                                @if (Autorizacion::tienePermiso('CON_ATENDER'))
                                    <li>
                                        <a class="dropdown-item{{ request()->routeIs('contactos.*') ? ' active' : '' }}" href="{{ route('contactos.bandeja') }}">
                                            Contacto @if ($contactosPendientes > 0)
                                                <span class="badge bg-danger rounded-pill ms-1" aria-label="{{ $contactosPendientes }} contactos pendientes">{{ $contactosPendientes }}</span>
                                            @endif
                                        </a>
                                    </li>
                                @endif
                            </ul>
                        </li>
                    @endif

                    {{-- ── Reportes ─────────────────────────────────────────── --}}
                    @if (Autorizacion::tienePermiso('RPT_VER'))
                        <li class="nav-item">
                            <a class="nav-link{{ request()->is('reportes*') ? ' active' : '' }}"
                               href="{{ url('/reportes') }}">Reportes</a>
                        </li>
                    @endif

                    {{-- ── Configuración ───────────────────────────────────── --}}
                    @if ($tieneConfiguracion)
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle{{ $enConfiguracion ? ' active' : '' }}"
                               href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                Configuración
                            </a>
                            <ul class="dropdown-menu">
                                @if (Autorizacion::tienePermiso('EMP_ADMINISTRAR'))
                                    <li>
                                        <a class="dropdown-item{{ request()->routeIs('facturacion.empresa') ? ' active' : '' }}"
                                           href="{{ route('facturacion.empresa') }}">Empresa</a>
                                    </li>
                                @endif
                                @if (Autorizacion::tienePermiso('RES_ADMINISTRAR'))
                                    <li>
                                        <a class="dropdown-item{{ request()->routeIs('facturacion.resoluciones.*') ? ' active' : '' }}"
                                           href="{{ route('facturacion.resoluciones.index') }}">Resoluciones</a>
                                    </li>
                                @endif
                                @if (Autorizacion::tienePermiso('CAT_ADMINISTRAR'))
                                    <li>
                                        <a class="dropdown-item{{ request()->routeIs('categorias.*') ? ' active' : '' }}"
                                           href="{{ route('categorias.index') }}">Categorías</a>
                                    </li>
                                @endif
                                @if (Autorizacion::tienePermiso('ETQ_ADMINISTRAR'))
                                    <li>
                                        <a class="dropdown-item{{ request()->routeIs('etiquetas.*') ? ' active' : '' }}"
                                           href="{{ route('etiquetas.tipos.index') }}">Etiquetas</a>
                                    </li>
                                @endif
                            </ul>
                        </li>
                    @endif

                    {{-- ── Administración ──────────────────────────────────── --}}
                    @if ($tieneAdmin)
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle{{ $enAdmin ? ' active' : '' }}"
                               href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                Administración
                            </a>
                            <ul class="dropdown-menu">
                                @if (Autorizacion::tienePermiso('USR_ADMINISTRAR'))
                                    <li>
                                        <a class="dropdown-item{{ request()->routeIs('usuarios.*') ? ' active' : '' }}"
                                           href="{{ url('/usuarios') }}">Usuarios</a>
                                    </li>
                                @endif
                                @if (Autorizacion::tienePermiso('ROL_ADMINISTRAR'))
                                    <li>
                                        <a class="dropdown-item{{ request()->routeIs('roles.*') ? ' active' : '' }}"
                                           href="{{ route('roles.permisos.edit') }}">Permisos</a>
                                    </li>
                                @endif
                            </ul>
                        </li>
                    @endif

                </ul>
            @else
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link{{ request()->routeIs('catalogo.*') ? ' active' : '' }}"
                           href="{{ route('catalogo.index') }}">Catálogo</a>
                    </li>
                </ul>
            @endauth

            @auth
                {{-- ── Usuario + Salir ─────────────────────────────────────── --}}
                <ul class="navbar-nav align-items-center gap-2">
                    <li class="nav-item">
                        <span class="navbar-text" style="font-size:.8rem;opacity:.7">
                            {{ auth()->user()->nombre }} · {{ auth()->user()->rol->nombre }}
                        </span>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link{{ request()->routeIs('perfil.*') ? ' active' : '' }}"
                           href="{{ route('perfil.show') }}">Mi perfil</a>
                    </li>
                    <li class="nav-item">
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="btn btn-outline-secondary btn-sm">Salir</button>
                        </form>
                    </li>
                </ul>
            @else
                <ul class="navbar-nav align-items-center gap-2">
                    <li class="nav-item">
                        <a class="btn btn-outline-light btn-sm" href="{{ route('login') }}">Iniciar sesión</a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-light btn-sm" href="{{ route('registro') }}">Registrarse</a>
                    </li>
                </ul>
            @endauth
        </div>
    </div>
</nav>
