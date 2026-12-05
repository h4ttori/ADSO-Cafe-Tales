{{-- resources/views/insignia/solicitar.blade.php --}}
@extends('layouts.app')
@section('titulo', 'Solicitar insignia de barista')
@section('contenido')
<div class="container py-4" style="max-width:560px">
    <h1 class="h4 mb-4">Solicitar insignia de barista</h1>

    <form method="POST" action="{{ route('insignia.enviar') }}">
        @csrf
        <div class="mb-3">
            <label for="motivo" class="form-label">Cuéntanos tu experiencia</label>
            <textarea name="motivo" id="motivo" rows="5" minlength="20" maxlength="1000"
                      class="form-control @error('motivo') is-invalid @enderror"
                      required>{{ old('motivo') }}</textarea>
            @error('motivo')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <button type="submit" class="btn btn-primary">Enviar solicitud</button>
        <a href="{{ route('insignia.mi-solicitud') }}" class="btn btn-outline-secondary">Cancelar</a>
    </form>
</div>
@endsection
