{{-- resources/views/lotes/formulario.blade.php --}}
@extends('layouts.app')

@section('titulo', 'Registrar entrada')

@section('contenido')
    <h1 class="h4 mb-3">Registrar entrada de mercancía</h1>

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('lotes.store') }}" style="max-width: 32rem;">
        @csrf

        <div class="mb-3">
            <label for="producto_id" class="form-label">Producto</label>
            <select name="producto_id" id="producto_id" class="form-select" required>
                <option value="">Seleccione…</option>
                @foreach ($productos as $producto)
                    <option value="{{ $producto->id }}" @selected(old('producto_id') == $producto->id)>{{ $producto->codigo }} — {{ $producto->nombre }}</option>
                @endforeach
            </select>
        </div>

        <div class="mb-3">
            <label for="codigo" class="form-label">Código de lote</label>
            <input type="text" name="codigo" id="codigo" class="form-control" value="{{ old('codigo') }}" required maxlength="30">
        </div>

        <div class="mb-3">
            <label for="fecha_vencimiento" class="form-label">Fecha de vencimiento</label>
            <input type="date" name="fecha_vencimiento" id="fecha_vencimiento" class="form-control" value="{{ old('fecha_vencimiento') }}" required min="{{ today()->toDateString() }}">
        </div>

        <div class="mb-3">
            <label for="cantidad" class="form-label">Cantidad</label>
            <input type="number" name="cantidad" id="cantidad" class="form-control" value="{{ old('cantidad') }}" required min="1">
        </div>

        <button type="submit" class="btn btn-primary">Guardar</button>
        <a href="{{ route('lotes.index') }}" class="btn btn-outline-secondary">Cancelar</a>
    </form>
@endsection
