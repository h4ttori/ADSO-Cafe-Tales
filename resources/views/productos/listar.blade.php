{{-- resources/views/productos/listar.blade.php --}}
@extends('layouts.app')

@section('titulo', 'Productos')

@section('contenido')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">Productos</h1>
        @if (\App\Support\Autorizacion::tienePermiso('PRO_CREAR'))
            <a href="{{ route('productos.create') }}" class="btn btn-primary btn-sm">Nuevo producto</a>
        @endif
    </div>

    @if (session('exito'))
        <div class="alert alert-success">{{ session('exito') }}</div>
    @endif

    <table class="table table-striped">
        <thead>
            <tr>
                <th>Código</th>
                <th>Nombre</th>
                <th>Categoría</th>
                <th>Finca</th>
                <th>Vendedor</th>
                @if (\App\Support\Autorizacion::tienePermiso('PRO_VER_COSTOS'))
                    <th>Precio compra</th>
                @endif
                <th>Precio venta</th>
                <th>Estado</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($productos as $producto)
                <tr>
                    <td>{{ $producto->codigo }}</td>
                    <td>{{ $producto->nombre }}</td>
                    <td>{{ $producto->categoria->nombre }}</td>
                    <td>{{ $producto->finca?->nombre ?? '—' }}</td>
                    <td>{{ $producto->vendedor->nombre }}</td>
                    @if (\App\Support\Autorizacion::tienePermiso('PRO_VER_COSTOS'))
                        <td>{{ $producto->precio_compra }}</td>
                    @endif
                    <td>{{ $producto->precio_venta }}</td>
                    <td>{{ $producto->estado }}</td>
                    <td class="text-end">
                        @if (\App\Support\Autorizacion::tienePermiso('PRO_EDITAR'))
                            <a href="{{ route('productos.edit', $producto) }}" class="btn btn-outline-secondary btn-sm">Editar</a>
                        @endif
                        @if (\App\Support\Autorizacion::tienePermiso('PRO_DESACTIVAR'))
                            <form method="POST" action="{{ route('productos.estado', $producto) }}" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-outline-danger btn-sm">
                                    {{ $producto->estado === 'activo' ? 'Desactivar' : 'Activar' }}
                                </button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endsection
