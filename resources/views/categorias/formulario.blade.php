{{-- resources/views/categorias/formulario.blade.php --}}
@extends('layouts.app')

@section('titulo', $categoria ? 'Editar categoría' : 'Nueva categoría')

@section('contenido')
    <h1 class="h4 mb-3">{{ $categoria ? 'Editar categoría' : 'Nueva categoría' }}</h1>

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ $categoria ? route('categorias.update', $categoria) : route('categorias.store') }}" style="max-width: 32rem;">
        @csrf
        @if ($categoria)
            @method('PUT')
        @endif

        <div class="mb-3">
            <label for="nombre" class="form-label">Nombre</label>
            <input type="text" name="nombre" id="nombre" class="form-control" value="{{ old('nombre', $categoria->nombre ?? '') }}" required maxlength="60">
        </div>

        <div class="mb-3">
            <label for="descripcion" class="form-label">Descripción</label>
            <textarea name="descripcion" id="descripcion" class="form-control" maxlength="255">{{ old('descripcion', $categoria->descripcion ?? '') }}</textarea>
        </div>

        <button type="submit" class="btn btn-primary">Guardar</button>
        <a href="{{ route('categorias.index') }}" class="btn btn-outline-secondary">Cancelar</a>
    </form>
@endsection
