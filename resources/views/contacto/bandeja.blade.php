{{-- resources/views/contacto/bandeja.blade.php --}}
@extends('layouts.app')
@section('titulo', 'Contacto')
@section('contenido')
<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <h1 class="h4 mb-0">Mensajes del formulario de contacto</h1>
        <div class="btn-group btn-group-sm" role="group" aria-label="Filtrar por estado">
            <a href="{{ route('contactos.bandeja') }}" class="btn btn-outline-primary{{ ! $estado ? ' active' : '' }}">Todos</a>
            <a href="{{ route('contactos.bandeja', ['estado' => 'pendiente']) }}" class="btn btn-outline-primary{{ $estado === 'pendiente' ? ' active' : '' }}">Pendientes</a>
            <a href="{{ route('contactos.bandeja', ['estado' => 'atendido']) }}" class="btn btn-outline-primary{{ $estado === 'atendido' ? ' active' : '' }}">Atendidos</a>
        </div>
    </div>

    @if(session('exito'))
        <div class="alert alert-success">{{ session('exito') }}</div>
    @endif

    @if($contactos->isEmpty())
        <p class="text-muted">No hay mensajes para mostrar.</p>
    @else
        @foreach($contactos as $contacto)
            <div class="card mb-3">
                <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
                        <div>
                            <h2 class="h6 mb-1">{{ $contacto->nombre }}</h2>
                            <p class="text-muted mb-0" style="font-size:.85rem">
                                <a href="mailto:{{ $contacto->email }}">{{ $contacto->email }}</a>
                                @if($contacto->telefono) &middot; {{ $contacto->telefono }} @endif
                                &middot; {{ $contacto->fecha->format('d/m/Y H:i') }}
                            </p>
                        </div>
                        <div class="text-end">
                            <span class="badge bg-secondary">{{ $contacto->etiquetaTipo() }}</span>
                            @if($contacto->estado === 'pendiente')
                                <span class="badge bg-warning text-dark">Pendiente</span>
                            @else
                                <span class="badge bg-success">Atendido</span>
                            @endif
                        </div>
                    </div>

                    <p class="mb-3" style="white-space: pre-line">{{ $contacto->mensaje }}</p>

                    @if($contacto->estado === 'pendiente')
                        <form method="POST" action="{{ route('contactos.atender', $contacto) }}">
                            @csrf
                            <button type="submit" class="btn btn-primary btn-sm">Marcar como atendido</button>
                        </form>
                    @else
                        <p class="text-muted mb-0" style="font-size:.85rem">
                            Atendido por {{ $contacto->atendidoPor?->nombre ?? '—' }}
                            el {{ $contacto->atendido_en?->format('d/m/Y H:i') }}
                        </p>
                    @endif
                </div>
            </div>
        @endforeach

        {{ $contactos->links() }}
    @endif
</div>
@endsection
