{{-- resources/views/usuarios/formulario.blade.php --}}
@extends('layouts.app')

@section('titulo', $usuario ? 'Editar usuario' : 'Nuevo usuario')

@section('contenido')
    <h1 class="h4 mb-3">{{ $usuario ? 'Editar usuario' : 'Nuevo usuario' }}</h1>

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ $usuario ? route('usuarios.update', $usuario) : route('usuarios.store') }}" style="max-width: 32rem;">
        @csrf
        @if ($usuario)
            @method('PUT')
        @endif

        <div class="mb-3">
            <label for="nombre" class="form-label">Nombre</label>
            <input type="text" name="nombre" id="nombre" class="form-control" value="{{ old('nombre', $usuario->nombre ?? '') }}" required>
        </div>

        <div class="mb-3">
            <label for="email" class="form-label">Correo</label>
            <input type="email" name="email" id="email" class="form-control" value="{{ old('email', $usuario->email ?? '') }}" required>
        </div>

        @unless ($usuario)
            <div class="mb-3">
                <label for="password" class="form-label">Contraseña</label>
                <input type="password" name="password" id="password" class="form-control" required minlength="8">
            </div>
        @endunless

        <div class="mb-3">
            <label for="rol_id" class="form-label">Rol</label>
            <select name="rol_id" id="rol_id" class="form-select" required>
                @foreach ($roles as $rol)
                    <option value="{{ $rol->id }}" @selected(old('rol_id', $usuario->rol_id ?? null) == $rol->id)>{{ $rol->nombre }}</option>
                @endforeach
            </select>
        </div>

        <button type="submit" class="btn btn-primary">Guardar</button>
        <a href="{{ route('usuarios.index') }}" class="btn btn-outline-secondary">Cancelar</a>
    </form>
@endsection
