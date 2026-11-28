{{-- resources/views/roles/permisos.blade.php --}}
@extends('layouts.app')

@section('titulo', 'Permisos por rol')

@section('contenido')
    <h1 class="h4 mb-3">Permisos por rol</h1>

    @if (session('exito'))
        <div class="alert alert-success">{{ session('exito') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="GET" action="{{ route('roles.permisos.edit') }}" class="mb-4" style="max-width: 20rem;">
        <label for="rol" class="form-label">Rol</label>
        <select name="rol" id="rol" class="form-select" onchange="this.form.submit()">
            @foreach ($roles as $rol)
                <option value="{{ $rol->id }}" @selected($rol->id === $rolSeleccionado->id)>{{ $rol->nombre }}</option>
            @endforeach
        </select>
    </form>

    <form method="POST" action="{{ route('roles.permisos.update') }}">
        @csrf
        <input type="hidden" name="rol_id" value="{{ $rolSeleccionado->id }}">

        @foreach ($permisosPorModulo as $modulo => $permisos)
            <h2 class="h6 mt-4">{{ $modulo }}</h2>
            @foreach ($permisos as $permiso)
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="permisos[]" value="{{ $permiso->id }}"
                           id="permiso-{{ $permiso->id }}"
                           @checked(in_array($permiso->id, $permisosAsignados))>
                    <label class="form-check-label" for="permiso-{{ $permiso->id }}">
                        {{ $permiso->codigo }} — {{ $permiso->descripcion }}
                    </label>
                </div>
            @endforeach
        @endforeach

        <button type="submit" class="btn btn-primary mt-4">Guardar</button>
    </form>
@endsection
