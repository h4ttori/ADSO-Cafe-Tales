{{-- resources/views/etiquetas/formulario.blade.php --}}
@extends('layouts.app')

@section('titulo', $etiqueta ? 'Editar etiqueta' : 'Nueva etiqueta')

@section('contenido')
    <h1 class="h4 mb-3">{{ $etiqueta ? 'Editar etiqueta' : 'Nueva etiqueta' }}</h1>

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ $etiqueta ? route('etiquetas.update', $etiqueta) : route('etiquetas.store') }}" style="max-width: 32rem;">
        @csrf
        @if ($etiqueta)
            @method('PUT')
        @endif

        <div class="mb-3">
            <label for="tipo_etiqueta_id" class="form-label">Tipo de etiqueta</label>
            <select name="tipo_etiqueta_id" id="tipo_etiqueta_id" class="form-select" required>
                @foreach ($tipos as $tipo)
                    <option value="{{ $tipo->id }}" @selected(old('tipo_etiqueta_id', $etiqueta->tipo_etiqueta_id ?? $tipoSeleccionadoId) == $tipo->id)>{{ $tipo->nombre }}</option>
                @endforeach
            </select>
        </div>

        <div class="mb-3">
            <label for="nombre" class="form-label">Nombre</label>
            <input type="text" name="nombre" id="nombre" class="form-control" value="{{ old('nombre', $etiqueta->nombre ?? '') }}" required maxlength="80">
        </div>

        <div class="mb-3">
            <label for="descripcion" class="form-label">Descripción</label>
            <textarea name="descripcion" id="descripcion" class="form-control" maxlength="255">{{ old('descripcion', $etiqueta->descripcion ?? '') }}</textarea>
        </div>

        <button type="submit" class="btn btn-primary">Guardar</button>
        <a href="{{ route('etiquetas.index', ['tipo' => $etiqueta->tipo_etiqueta_id ?? $tipoSeleccionadoId]) }}" class="btn btn-outline-secondary">Cancelar</a>
    </form>
@endsection
