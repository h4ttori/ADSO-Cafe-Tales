{{-- resources/views/inventario/movimientos.blade.php --}}
@extends('layouts.app')

@section('titulo', 'Movimientos de inventario')

@section('contenido')
    <h1 class="h4 mb-3">Movimientos de inventario</h1>

    @if (session('exito'))
        <div class="alert alert-success">{{ session('exito') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="GET" action="{{ route('inventario.movimientos') }}" class="row g-2 mb-4">
        <div class="col-auto">
            <input type="number" name="producto_id" class="form-control" placeholder="ID de producto" value="{{ $filtros['producto_id'] ?? '' }}">
        </div>
        <div class="col-auto">
            <select name="tipo" class="form-select">
                <option value="">Todos los tipos</option>
                @foreach (['entrada', 'salida', 'ajuste_positivo', 'ajuste_negativo', 'baja_vencimiento', 'devolucion'] as $tipo)
                    <option value="{{ $tipo }}" @selected(($filtros['tipo'] ?? '') === $tipo)>{{ $tipo }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-auto">
            <input type="date" name="desde" class="form-control" value="{{ $filtros['desde'] ?? '' }}">
        </div>
        <div class="col-auto">
            <input type="date" name="hasta" class="form-control" value="{{ $filtros['hasta'] ?? '' }}">
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-outline-secondary">Filtrar</button>
        </div>
    </form>

    <table class="table table-striped mb-5">
        <thead>
            <tr>
                <th>Fecha</th>
                <th>Producto</th>
                <th>Lote</th>
                <th>Tipo</th>
                <th>Cantidad</th>
                <th>Motivo</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($movimientos as $movimiento)
                <tr>
                    <td>{{ $movimiento->fecha }}</td>
                    <td>{{ $movimiento->producto->codigo }}</td>
                    <td>{{ $movimiento->lote->codigo }}</td>
                    <td>{{ $movimiento->tipo }}</td>
                    <td>{{ $movimiento->cantidad }}</td>
                    <td>{{ $movimiento->motivo }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if (\App\Support\Autorizacion::tienePermiso('INV_AJUSTAR'))
        <h2 class="h5 mb-3">Registrar ajuste</h2>
        <form method="POST" action="{{ route('inventario.movimiento') }}" style="max-width: 32rem;">
            @csrf

            <div class="mb-3">
                <label for="lote_id" class="form-label">Lote</label>
                <select name="lote_id" id="lote_id" class="form-select" required>
                    <option value="">Seleccione…</option>
                    @foreach ($lotesDisponibles as $lote)
                        <option value="{{ $lote->id }}" @selected(old('lote_id') == $lote->id)>
                            {{ $lote->producto->codigo }} — {{ $lote->codigo }} ({{ $lote->cantidad_disponible }} disp.)
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="mb-3">
                <label for="tipo" class="form-label">Tipo</label>
                <select name="tipo" id="tipo" class="form-select" required>
                    <option value="ajuste_positivo" @selected(old('tipo') === 'ajuste_positivo')>Ajuste positivo</option>
                    <option value="ajuste_negativo" @selected(old('tipo') === 'ajuste_negativo')>Ajuste negativo</option>
                    <option value="baja_vencimiento" @selected(old('tipo') === 'baja_vencimiento')>Baja por vencimiento</option>
                </select>
            </div>

            <div class="mb-3">
                <label for="cantidad" class="form-label">Cantidad</label>
                <input type="number" name="cantidad" id="cantidad" class="form-control" value="{{ old('cantidad') }}" required min="1">
            </div>

            <div class="mb-3">
                <label for="motivo" class="form-label">Motivo</label>
                <textarea name="motivo" id="motivo" class="form-control" required maxlength="255">{{ old('motivo') }}</textarea>
            </div>

            <button type="submit" class="btn btn-primary">Registrar</button>
        </form>
    @endif
@endsection
