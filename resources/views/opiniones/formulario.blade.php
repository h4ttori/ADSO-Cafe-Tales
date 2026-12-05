{{-- resources/views/opiniones/formulario.blade.php --}}
@extends('layouts.app')
@section('titulo', 'Opinar — ' . $producto->nombre)
@section('contenido')
<div class="container py-4" style="max-width:560px">
    <h1 class="h4 mb-4">{{ $opinion ? 'Editar mi opinión' : 'Opinar' }}: {{ $producto->nombre }}</h1>

    <form method="POST" action="{{ route('opiniones.guardar', $producto) }}">
        @csrf
        <div class="mb-3">
            <label class="form-label">Calificación</label>
            <select name="calificacion" class="form-select @error('calificacion') is-invalid @enderror" required>
                <option value="">— Seleccione —</option>
                @for($i = 1; $i <= 5; $i++)
                    <option value='{{ $i }}' {{ old('calificacion', $opinion?->calificacion) == $i ? 'selected' : '' }}>
                        {{ $i }} ⭐
                    </option>
                @endfor
            </select>
            @error('calificacion')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label class="form-label">Comentario</label>
            <textarea name="comentario" rows="4" minlength="10" maxlength="1000"
                      class="form-control @error('comentario') is-invalid @enderror"
                      required>{{ old('comentario', $opinion?->comentario) }}</textarea>
            @error('comentario')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <button type="submit" class="btn btn-primary">Guardar opinión</button>
        <a href="{{ route('catalogo.show', $producto) }}" class="btn btn-outline-secondary">Cancelar</a>
    </form>
</div>
@endsection
