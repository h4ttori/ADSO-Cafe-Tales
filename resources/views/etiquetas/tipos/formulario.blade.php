{{-- resources/views/etiquetas/tipos/formulario.blade.php --}}
@extends('layouts.app')

@section('titulo', $tipo ? 'Editar tipo de etiqueta' : 'Nuevo tipo de etiqueta')

@section('contenido')
    <h1 class="h4 mb-3">{{ $tipo ? 'Editar tipo de etiqueta' : 'Nuevo tipo de etiqueta' }}</h1>

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ $tipo ? route('etiquetas.tipos.update', $tipo) : route('etiquetas.tipos.store') }}" style="max-width: 32rem;">
        @csrf
        @if ($tipo)
            @method('PUT')
        @endif

        <div class="mb-3">
            <label for="nombre" class="form-label">Nombre</label>
            <input type="text" name="nombre" id="nombre" class="form-control" value="{{ old('nombre', $tipo->nombre ?? '') }}" required maxlength="60">
        </div>

        <div class="mb-3">
            <label for="descripcion" class="form-label">Descripción</label>
            <textarea name="descripcion" id="descripcion" class="form-control" maxlength="255">{{ old('descripcion', $tipo->descripcion ?? '') }}</textarea>
        </div>

        <div class="mb-3">
            <label for="orden" class="form-label">Orden</label>
            <input type="number" name="orden" id="orden" class="form-control" value="{{ old('orden', $tipo->orden ?? 0) }}" required min="0">
        </div>

        <div class="form-check mb-3">
            <input type="checkbox" name="seleccion_multiple" id="seleccion_multiple" class="form-check-input" value="1"
                   @checked(old('seleccion_multiple', $tipo->seleccion_multiple ?? false))>
            <label for="seleccion_multiple" class="form-check-label">Permite selección múltiple</label>
        </div>

        <button type="submit" class="btn btn-primary">Guardar</button>
        <a href="{{ route('etiquetas.tipos.index') }}" class="btn btn-outline-secondary">Cancelar</a>
    </form>
@endsection
