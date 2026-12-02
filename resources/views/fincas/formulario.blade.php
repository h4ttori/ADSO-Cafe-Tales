{{-- resources/views/fincas/formulario.blade.php --}}
@extends('layouts.app')

@section('titulo', $finca ? 'Editar finca' : 'Nueva finca')

@section('contenido')
    <h1 class="h4 mb-3">{{ $finca ? 'Editar finca' : 'Nueva finca' }}</h1>

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ $finca ? route('fincas.update', $finca) : route('fincas.store') }}" style="max-width: 32rem;">
        @csrf
        @if ($finca)
            @method('PUT')
        @endif

        <div class="mb-3">
            <label for="nombre" class="form-label">Nombre</label>
            <input type="text" name="nombre" id="nombre" class="form-control" value="{{ old('nombre', $finca->nombre ?? '') }}" required maxlength="120">
        </div>

        <div class="mb-3">
            <label for="latitud" class="form-label">Latitud</label>
            <input type="number" step="0.000001" name="latitud" id="latitud" class="form-control" value="{{ old('latitud', $finca->latitud ?? '') }}" required min="-90" max="90">
        </div>

        <div class="mb-3">
            <label for="longitud" class="form-label">Longitud</label>
            <input type="number" step="0.000001" name="longitud" id="longitud" class="form-control" value="{{ old('longitud', $finca->longitud ?? '') }}" required min="-180" max="180">
        </div>

        <button type="submit" class="btn btn-primary">Guardar</button>
        <a href="{{ route('fincas.index') }}" class="btn btn-outline-secondary">Cancelar</a>
    </form>
@endsection
