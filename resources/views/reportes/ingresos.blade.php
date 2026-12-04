{{-- resources/views/reportes/ingresos.blade.php --}}
@extends('layouts.app')
@section('titulo', 'Ingresos por periodo')
@section('contenido')
<div class="container py-4">
    <h1 class="h4 mb-4">Ingresos por periodo</h1>

    <form method="GET" class="row g-2 align-items-end mb-4">
        @include('partials.filtro-fechas', ['desde' => $desde, 'hasta' => $hasta])
        <div class="col-auto">
            <button type="submit" class="btn btn-outline-secondary">Filtrar</button>
        </div>
    </form>

    <div class="row g-3">
        <div class="col-md-4">
            <div class="card text-center">
                <div class="card-body">
                    <h6 class="card-subtitle text-muted mb-2">Base</h6>
                    <p class="h4 mb-0">${{ number_format($resumen->base, 0, ',', '.') }}</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-center">
                <div class="card-body">
                    <h6 class="card-subtitle text-muted mb-2">IVA</h6>
                    <p class="h4 mb-0">${{ number_format($resumen->iva, 0, ',', '.') }}</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-center border-success">
                <div class="card-body">
                    <h6 class="card-subtitle text-muted mb-2">Total</h6>
                    <p class="h4 mb-0 text-success">${{ number_format($resumen->total, 0, ',', '.') }}</p>
                </div>
            </div>
        </div>
    </div>

    <a href="{{ route('reportes.index') }}" class="btn btn-outline-secondary btn-sm mt-4">← Volver a reportes</a>
</div>
@endsection
