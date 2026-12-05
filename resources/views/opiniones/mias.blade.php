{{-- resources/views/opiniones/mias.blade.php --}}
@extends('layouts.app')
@section('titulo', 'Mis opiniones')
@section('contenido')
<div class="container py-4">
    <h1 class="h4 mb-4">Mis opiniones</h1>

    @if(session('exito'))
        <div class="alert alert-success">{{ session('exito') }}</div>
    @endif

    @if($opiniones->isEmpty())
        <p class="text-muted">Todavía no has publicado ninguna opinión.</p>
    @else
        <table class="table table-sm table-bordered">
            <thead class="table-light">
                <tr><th>Producto</th><th>Calificación</th><th>Comentario</th><th>Estado</th><th></th></tr>
            </thead>
            <tbody>
                @foreach($opiniones as $opinion)
                <tr>
                    <td>{{ $opinion->producto->nombre }}</td>
                    <td>⭐ {{ $opinion->calificacion }}</td>
                    <td>{{ $opinion->comentario }}</td>
                    <td>
                        <span class="badge {{ $opinion->estado === 'activo' ? 'bg-success' : 'bg-secondary' }}">
                            {{ $opinion->estado }}
                        </span>
                    </td>
                    <td>
                        <a href="{{ route('opiniones.formulario', $opinion->producto_id) }}" class="btn btn-outline-primary btn-sm">Editar</a>
                        @if($opinion->estado === 'activo')
                        <form method="POST" action="{{ route('opiniones.desactivar', $opinion) }}" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-outline-danger btn-sm">Desactivar</button>
                        </form>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
@endsection
