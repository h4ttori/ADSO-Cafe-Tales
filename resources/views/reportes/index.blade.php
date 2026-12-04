{{-- resources/views/reportes/index.blade.php --}}
@extends('layouts.app')
@section('titulo', 'Reportes')
@section('contenido')
<div class="container py-4">
    <h1 class="h4 mb-4">Reportes</h1>
    <div class="row row-cols-1 row-cols-md-2 g-3">
        <div class="col">
            <a href="{{ route('reportes.mas-vendidos') }}" class="card text-decoration-none h-100">
                <div class="card-body">
                    <h5 class="card-title">Productos más vendidos</h5>
                    <p class="card-text text-muted">Ranking de cafés por unidades vendidas.</p>
                </div>
            </a>
        </div>
        <div class="col">
            <a href="{{ route('reportes.ventas-por-vendedor') }}" class="card text-decoration-none h-100">
                <div class="card-body">
                    <h5 class="card-title">Ventas por vendedor</h5>
                    <p class="card-text text-muted">Número de ventas y total vendido por cada vendedor.</p>
                </div>
            </a>
        </div>
        <div class="col">
            <a href="{{ route('reportes.ingresos') }}" class="card text-decoration-none h-100">
                <div class="card-body">
                    <h5 class="card-title">Ingresos por periodo</h5>
                    <p class="card-text text-muted">Base, IVA y total facturado en un rango de fechas.</p>
                </div>
            </a>
        </div>
        <div class="col">
            <a href="{{ route('reportes.ventas-vs-entradas') }}" class="card text-decoration-none h-100">
                <div class="card-body">
                    <h5 class="card-title">Ventas vs. entradas</h5>
                    <p class="card-text text-muted">Compara unidades vendidas contra unidades recibidas por producto.</p>
                </div>
            </a>
        </div>
    </div>
</div>
@endsection
