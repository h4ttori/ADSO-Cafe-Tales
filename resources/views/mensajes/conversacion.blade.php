{{-- resources/views/mensajes/conversacion.blade.php --}}
@extends('layouts.app')
@section('titulo', 'Conversación')
@section('contenido')
<div class="container py-4" style="max-width:720px">
    <h1 class="h4 mb-4">Conversación</h1>

    @if($mensajes->isEmpty())
        <p class="text-muted">Todavía no hay mensajes en esta conversación.</p>
    @else
        <div class="mb-4">
            @foreach($mensajes as $mensaje)
            <div class="card mb-2">
                <div class="card-body py-2">
                    <div class="d-flex justify-content-between">
                        <strong>{{ $mensaje->remitente->nombre }}</strong>
                        <small class="text-muted">{{ $mensaje->fecha->format('d/m/Y H:i') }}</small>
                    </div>
                    <p class="mb-0">{{ $mensaje->contenido }}</p>
                </div>
            </div>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ $accionEnviar }}">
        @csrf
        @if($hiloUsuarioIdParaForm !== null)
            <input type="hidden" name="hilo_usuario_id" value="{{ $hiloUsuarioIdParaForm }}">
        @endif
        <div class="mb-2">
            <textarea name="contenido" class="form-control" rows="3" maxlength="1000" required placeholder="Escribe tu mensaje..."></textarea>
        </div>
        <button type="submit" class="btn btn-primary btn-sm">Enviar</button>
    </form>
</div>
@endsection
