{{-- resources/views/mensajes/bandeja.blade.php --}}
@extends('layouts.app')
@section('titulo', 'Mensajes')
@section('contenido')
<div class="container py-4">
    <h1 class="h4 mb-4">Mensajes</h1>

    @if(empty($conversaciones))
        <p class="text-muted">No hay conversaciones todavía.</p>
    @else
        <div class="list-group">
            @foreach($conversaciones as $conversacion)
            <a href="{{ route('mensajes.conversacion', $conversacion->hilo_usuario_id) }}"
               class="list-group-item list-group-item-action">
                <div class="d-flex justify-content-between">
                    <strong>{{ $conversacion->nombre_cliente }}</strong>
                    <small class="text-muted">{{ \Illuminate\Support\Carbon::parse($conversacion->ultima_fecha)->format('d/m/Y H:i') }}</small>
                </div>
                <p class="mb-0 text-truncate">{{ $conversacion->ultimo_mensaje }}</p>
                @if($conversacion->no_leidos > 0)
                    <span class="badge bg-danger">{{ $conversacion->no_leidos }} sin leer</span>
                @endif
            </a>
            @endforeach
        </div>
    @endif
</div>
@endsection
