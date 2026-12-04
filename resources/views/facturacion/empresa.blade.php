{{-- resources/views/facturacion/empresa.blade.php --}}
@extends('layouts.app')
@section('titulo', 'Datos de la empresa')
@section('contenido')
<div class="container py-4" style="max-width:640px">
    <h1 class="h4 mb-4">Datos de la empresa</h1>

    @if(session('exito'))
        <div class="alert alert-success">{{ session('exito') }}</div>
    @endif

    <form method="POST" action="{{ route('facturacion.empresa.guardar') }}">
        @csrf
        <div class="mb-3">
            <label class="form-label">Nombre / Razón social</label>
            <input type="text" name="nombre" class="form-control @error('nombre') is-invalid @enderror"
                   value="{{ old('nombre', $empresa?->nombre) }}" required>
            @error('nombre')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label class="form-label">NIT</label>
            <input type="text" name="nit" class="form-control @error('nit') is-invalid @enderror"
                   value="{{ old('nit', $empresa?->nit) }}" required>
            @error('nit')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label class="form-label">Dirección</label>
            <input type="text" name="direccion" class="form-control @error('direccion') is-invalid @enderror"
                   value="{{ old('direccion', $empresa?->direccion) }}" required>
            @error('direccion')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="row">
            <div class="col mb-3">
                <label class="form-label">Teléfono</label>
                <input type="text" name="telefono" class="form-control @error('telefono') is-invalid @enderror"
                       value="{{ old('telefono', $empresa?->telefono) }}" required>
                @error('telefono')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col mb-3">
                <label class="form-label">Correo</label>
                <input type="email" name="correo" class="form-control @error('correo') is-invalid @enderror"
                       value="{{ old('correo', $empresa?->correo) }}" required>
                @error('correo')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="row">
            <div class="col mb-3">
                <label class="form-label">Ciudad</label>
                <input type="text" name="ciudad" class="form-control @error('ciudad') is-invalid @enderror"
                       value="{{ old('ciudad', $empresa?->ciudad) }}" required>
                @error('ciudad')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col mb-3">
                <label class="form-label">Departamento</label>
                <input type="text" name="departamento" class="form-control @error('departamento') is-invalid @enderror"
                       value="{{ old('departamento', $empresa?->departamento) }}" required>
                @error('departamento')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Guardar</button>
    </form>
</div>
@endsection
