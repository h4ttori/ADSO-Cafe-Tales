{{-- resources/views/lotes/listar.blade.php --}}
@extends('layouts.app')

@section('titulo', 'Lotes')

@section('contenido')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">Lotes</h1>
        <div>
            @if (\App\Support\Autorizacion::tienePermiso('INV_ENTRADA'))
                <a href="{{ route('lotes.create') }}" class="btn btn-primary btn-sm">Registrar entrada</a>
            @endif
            <a href="{{ route('lotes.por-vencer') }}" class="btn btn-outline-secondary btn-sm">Próximos a vencer</a>
        </div>
    </div>

    @if (session('exito'))
        <div class="alert alert-success">{{ session('exito') }}</div>
    @endif

    <form method="GET" action="{{ route('lotes.index') }}" class="mb-4" style="max-width: 24rem;">
        <label for="producto_id" class="form-label">Producto</label>
        <select name="producto_id" id="producto_id" class="form-select" onchange="this.form.submit()">
            @foreach ($productos as $p)
                <option value="{{ $p->id }}" @selected($producto && $producto->id === $p->id)>{{ $p->codigo }} — {{ $p->nombre }}</option>
            @endforeach
        </select>
    </form>

    @if ($producto)
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>Código</th>
                    <th>Vencimiento</th>
                    <th>Cantidad disponible</th>
                    <th>Estado</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($lotes as $lote)
                    <tr class="{{ $lote->estaVencido() ? 'table-danger' : '' }}">
                        <td>{{ $lote->codigo }}</td>
                        <td>{{ $lote->fecha_vencimiento->toDateString() }}</td>
                        <td>{{ $lote->cantidad_disponible }}</td>
                        <td>{{ $lote->estado }}</td>
                        <td class="text-end">
                            @if (\App\Support\Autorizacion::tienePermiso('INV_ENTRADA'))
                                <form method="POST" action="{{ route('lotes.estado', $lote) }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-danger btn-sm">
                                        {{ $lote->estado === 'activo' ? 'Desactivar' : 'Activar' }}
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p>No hay productos disponibles.</p>
    @endif
@endsection
