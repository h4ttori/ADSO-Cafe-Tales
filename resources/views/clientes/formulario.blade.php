{{-- resources/views/clientes/formulario.blade.php --}}
@extends('layouts.app')

@section('titulo', $cliente ? 'Editar cliente' : 'Nuevo cliente')

@section('contenido')
    <h1 class="h4 mb-3">{{ $cliente ? 'Editar cliente' : 'Nuevo cliente' }}</h1>

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @php
        $puedeEditarDocumento = ! $cliente || \App\Support\Autorizacion::tienePermiso('CLI_EDITAR_DOCUMENTO');
    @endphp

    <form method="POST" action="{{ $cliente ? route('clientes.update', $cliente) : route('clientes.store') }}" style="max-width: 32rem;">
        @csrf
        @if ($cliente)
            @method('PUT')
        @endif

        @if ($cliente && $cliente->usuario)
            <p class="text-muted">Cuenta vinculada: {{ $cliente->usuario->email }}</p>
        @endif

        <div class="mb-3">
            <label for="tipo_documento_id" class="form-label">Tipo de documento</label>
            @if ($puedeEditarDocumento)
                <select name="tipo_documento_id" id="tipo_documento_id" class="form-select" required>
                    @foreach ($tiposDocumento as $tipo)
                        <option value="{{ $tipo->id }}" @selected(old('tipo_documento_id', $cliente->tipo_documento_id ?? '') == $tipo->id)>{{ $tipo->nombre }}</option>
                    @endforeach
                </select>
            @else
                <p class="form-control-plaintext">{{ $cliente->tipoDocumento->nombre }}</p>
            @endif
        </div>

        <div class="mb-3">
            <label for="documento" class="form-label">Documento</label>
            @if ($puedeEditarDocumento)
                <input type="text" name="documento" id="documento" class="form-control" value="{{ old('documento', $cliente->documento ?? '') }}" required maxlength="20">
            @else
                <p class="form-control-plaintext">{{ $cliente->documento }}</p>
            @endif
        </div>

        <div class="mb-3">
            <label for="nombre" class="form-label">Nombre</label>
            <input type="text" name="nombre" id="nombre" class="form-control" value="{{ old('nombre', $cliente->nombre ?? '') }}" required maxlength="120">
        </div>

        <div class="mb-3">
            <label for="telefono" class="form-label">Teléfono</label>
            <input type="text" name="telefono" id="telefono" class="form-control" value="{{ old('telefono', $cliente->telefono ?? '') }}" maxlength="20">
        </div>

        <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input type="email" name="email" id="email" class="form-control" value="{{ old('email', $cliente->email ?? '') }}" maxlength="120">
        </div>

        <div class="mb-3">
            <label for="direccion" class="form-label">Dirección</label>
            <input type="text" name="direccion" id="direccion" class="form-control" value="{{ old('direccion', $cliente->direccion ?? '') }}" maxlength="255">
        </div>

        <button type="submit" class="btn btn-primary">Guardar</button>
        <a href="{{ route('clientes.index') }}" class="btn btn-outline-secondary">Cancelar</a>
    </form>
@endsection
