{{-- resources/views/fincas/listar.blade.php --}}
@extends('layouts.app')

@section('titulo', 'Fincas')

@section('contenido')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">Fincas</h1>
        <a href="{{ route('fincas.create') }}" class="btn btn-primary btn-sm">Nueva finca</a>
    </div>

    @if (session('exito'))
        <div class="alert alert-success">{{ session('exito') }}</div>
    @endif

    <table class="table table-striped">
        <thead>
            <tr>
                <th>Nombre</th>
                <th>Vendedor</th>
                <th>Latitud</th>
                <th>Longitud</th>
                <th>Estado</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($fincas as $finca)
                <tr>
                    <td>{{ $finca->nombre }}</td>
                    <td>{{ $finca->vendedor->nombre }}</td>
                    <td>{{ $finca->latitud }}</td>
                    <td>{{ $finca->longitud }}</td>
                    <td>{{ $finca->estado }}</td>
                    <td class="text-end">
                        <a href="{{ route('fincas.edit', $finca) }}" class="btn btn-outline-secondary btn-sm">Editar</a>
                        <form method="POST" action="{{ route('fincas.estado', $finca) }}" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-outline-danger btn-sm">
                                {{ $finca->estado === 'activo' ? 'Desactivar' : 'Activar' }}
                            </button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endsection
