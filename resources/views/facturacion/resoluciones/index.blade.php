{{-- resources/views/facturacion/resoluciones/index.blade.php --}}
@extends('layouts.app')
@section('titulo', 'Resoluciones de facturación')
@section('contenido')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h4 mb-0">Resoluciones de facturación</h1>
        <a href="{{ route('facturacion.resoluciones.crear') }}" class="btn btn-primary btn-sm">Nueva resolución</a>
    </div>

    @if(session('exito'))
        <div class="alert alert-success">{{ session('exito') }}</div>
    @endif

    @if($resoluciones->isEmpty())
        <p class="text-muted">No hay resoluciones registradas.</p>
    @else
        <table class="table table-sm table-bordered">
            <thead class="table-light">
                <tr>
                    <th>Vendedor</th><th>Número</th><th>Prefijo</th><th>Rango</th>
                    <th>Usados / Disponibles</th><th>Vigencia</th>
                    <th>Estado</th><th></th>
                </tr>
            </thead>
            <tbody>
                @foreach($resoluciones as $res)
                <tr>
                    <td>{{ $res->vendedor->nombre }}</td>
                    <td>{{ $res->numero }}</td>
                    <td><code>{{ $res->prefijo }}</code></td>
                    <td>{{ $res->rango_desde }} – {{ $res->rango_hasta }}</td>
                    <td>{{ $res->consecutivo_actual - $res->rango_desde + 1 }} / {{ $res->disponibles }}</td>
                    <td>{{ $res->fecha_desde->format('d/m/Y') }} – {{ $res->fecha_hasta->format('d/m/Y') }}</td>
                    <td>
                        <span class="badge {{ $res->estado === 'activa' ? 'bg-success' : 'bg-secondary' }}">
                            {{ $res->estado }}
                        </span>
                        @if(!$res->estaVigente()) <span class="badge bg-warning text-dark">vencida</span> @endif
                        @if($res->estaAgotada()) <span class="badge bg-danger">agotada</span> @endif
                    </td>
                    <td>
                        <form method="POST" action="{{ route('facturacion.resoluciones.estado', $res) }}">
                            @csrf
                            <button type="submit" class="btn btn-outline-secondary btn-sm">
                                {{ $res->estado === 'activa' ? 'Desactivar' : 'Activar' }}
                            </button>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
@endsection
