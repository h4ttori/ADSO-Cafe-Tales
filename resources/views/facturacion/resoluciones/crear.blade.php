{{-- resources/views/facturacion/resoluciones/crear.blade.php --}}
@extends('layouts.app')
@section('titulo', 'Nueva resolución')
@section('contenido')
<div class="container py-4" style="max-width:580px">
    <h1 class="h4 mb-4">Nueva resolución de facturación</h1>

    <form method="POST" action="{{ route('facturacion.resoluciones.guardar') }}">
        @csrf
        <div class="mb-3">
            <label class="form-label">Vendedor</label>
            <select name="vendedor_id" class="form-select @error('vendedor_id') is-invalid @enderror" required>
                <option value="">Seleccione…</option>
                @foreach($vendedores as $vendedor)
                    <option value="{{ $vendedor->id }}" @selected(old('vendedor_id') == $vendedor->id)>
                        {{ $vendedor->nombre }} ({{ $vendedor->rol->nombre }})
                    </option>
                @endforeach
            </select>
            @error('vendedor_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label class="form-label">Número de resolución DIAN</label>
            <input type="text" name="numero" class="form-control @error('numero') is-invalid @enderror"
                   value="{{ old('numero') }}" required>
            @error('numero')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label class="form-label">Prefijo</label>
            <input type="text" name="prefijo" class="form-control @error('prefijo') is-invalid @enderror"
                   value="{{ old('prefijo', 'FE') }}" required maxlength="10">
            @error('prefijo')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="row">
            <div class="col mb-3">
                <label class="form-label">Rango desde</label>
                <input type="number" name="rango_desde" min="1"
                       class="form-control @error('rango_desde') is-invalid @enderror"
                       value="{{ old('rango_desde', 1) }}" required>
                @error('rango_desde')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col mb-3">
                <label class="form-label">Rango hasta</label>
                <input type="number" name="rango_hasta" min="1"
                       class="form-control @error('rango_hasta') is-invalid @enderror"
                       value="{{ old('rango_hasta') }}" required>
                @error('rango_hasta')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="row">
            <div class="col mb-3">
                <label class="form-label">Fecha desde</label>
                <input type="date" name="fecha_desde"
                       class="form-control @error('fecha_desde') is-invalid @enderror"
                       value="{{ old('fecha_desde') }}" required>
                @error('fecha_desde')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col mb-3">
                <label class="form-label">Fecha hasta</label>
                <input type="date" name="fecha_hasta"
                       class="form-control @error('fecha_hasta') is-invalid @enderror"
                       value="{{ old('fecha_hasta') }}" required>
                @error('fecha_hasta')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">Crear resolución</button>
            <a href="{{ route('facturacion.resoluciones.index') }}" class="btn btn-outline-secondary">Cancelar</a>
        </div>
    </form>
</div>
@endsection
