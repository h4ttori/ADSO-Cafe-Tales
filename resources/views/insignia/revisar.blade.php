{{-- resources/views/insignia/revisar.blade.php --}}
@extends('layouts.app')
@section('titulo', 'Revisar solicitudes de insignia')
@section('contenido')
<div class="container py-4">
    <h1 class="h4 mb-4">Revisar solicitudes de insignia</h1>

    @if(session('exito'))
        <div class="alert alert-success">{{ session('exito') }}</div>
    @endif

    @if($solicitudes->isEmpty())
        <p class="text-muted">No hay solicitudes pendientes.</p>
    @else
        @foreach($solicitudes as $solicitud)
        <div class="card mb-3">
            <div class="card-body">
                <h6 class="card-title">{{ $solicitud->usuario->nombre }}</h6>
                <p class="text-muted" style="font-size:.85rem">{{ $solicitud->fecha_solicitud->format('d/m/Y') }}</p>
                <p>{{ $solicitud->motivo }}</p>

                <form method="POST" action="{{ route('insignia.resolver', $solicitud) }}" class="row g-2">
                    @csrf
                    <div class="col-12">
                        <textarea name="observacion" class="form-control form-control-sm" rows="2"
                                  placeholder="Observación (opcional)" maxlength="500"></textarea>
                    </div>
                    <div class="col-auto">
                        <button type="submit" name="accion" value="aprobar" class="btn btn-success btn-sm">Aprobar</button>
                    </div>
                    <div class="col-auto">
                        <button type="submit" name="accion" value="rechazar" class="btn btn-outline-danger btn-sm">Rechazar</button>
                    </div>
                </form>
            </div>
        </div>
        @endforeach
    @endif
</div>
@endsection
