{{-- resources/views/insignia/mi-solicitud.blade.php --}}
@extends('layouts.app')
@section('titulo', 'Mi solicitud de insignia')
@section('contenido')
<div class="container py-4" style="max-width:640px">
    <h1 class="h4 mb-4">Mi solicitud de insignia</h1>

    @if(session('exito'))
        <div class="alert alert-success">{{ session('exito') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-warning">{{ session('error') }}</div>
    @endif

    @if($solicitudes->isEmpty())
        <p class="text-muted">Todavía no has solicitado la insignia de barista.</p>
        <a href="{{ route('insignia.solicitar') }}" class="btn btn-primary btn-sm">Solicitar insignia</a>
    @else
        @unless($solicitudes->contains(fn ($s) => in_array($s->estado, ['pendiente', 'aprobada'])))
            <a href="{{ route('insignia.solicitar') }}" class="btn btn-primary btn-sm mb-3">Solicitar de nuevo</a>
        @endunless

        <table class="table table-sm table-bordered">
            <thead class="table-light">
                <tr><th>Fecha</th><th>Motivo</th><th>Estado</th><th>Observación</th></tr>
            </thead>
            <tbody>
                @foreach($solicitudes as $solicitud)
                <tr>
                    <td>{{ $solicitud->fecha_solicitud->format('d/m/Y') }}</td>
                    <td>{{ $solicitud->motivo }}</td>
                    <td>
                        <span class="badge {{ match($solicitud->estado) {
                            'aprobada' => 'bg-success',
                            'rechazada' => 'bg-danger',
                            default => 'bg-secondary',
                        } }}">
                            {{ $solicitud->estado }}
                        </span>
                    </td>
                    <td>{{ $solicitud->observacion }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
@endsection
