{{-- resources/views/ventas/nueva.blade.php --}}
@extends('layouts.app')
@section('titulo', 'Registrar venta')
@section('contenido')
<div class="container-fluid py-3">

    {{-- Barra superior: título + botón carrito --}}
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">Registrar venta</h1>

        @php
            $cantidadItems = count($carrito);
        @endphp

        <button type="button"
                class="btn btn-success d-flex align-items-center gap-2"
                data-bs-toggle="modal" data-bs-target="#modalCarrito">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
                <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
            </svg>
            Ver carrito
            <span class="badge bg-white text-success rounded-pill">{{ $cantidadItems }}</span>
        </button>
    </div>

    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    {{-- Búsqueda y filtro --}}
    <form method="GET" action="{{ route('ventas.nueva') }}" class="d-flex gap-2 mb-4">
        <input type="text" name="buscar" value="{{ $buscar }}"
               class="form-control" placeholder="Buscar café..." style="max-width:300px"
               aria-label="Buscar producto">
        <select name="categoria_id" class="form-select" style="max-width:200px" aria-label="Filtrar por categoría">
            <option value="">Todas las categorías</option>
            @foreach($categorias as $cat)
                <option value="{{ $cat->id }}" {{ $categoriaId == $cat->id ? 'selected' : '' }}>{{ $cat->nombre }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-outline-secondary">Filtrar</button>
        @if($buscar || $categoriaId)
            <a href="{{ route('ventas.nueva') }}" class="btn btn-outline-danger">✕</a>
        @endif
    </form>

    {{-- Tarjetas de productos --}}
    @if($productos->isEmpty())
        <p class="text-muted">No hay productos disponibles con los filtros actuales.</p>
    @else
        <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3">
            @foreach($productos as $producto)
                @php
                    $enCarrito = collect($carrito)->where('producto_id', $producto->id)->first();
                    $lotesActivos = $producto->lotes;
                    $loteUnico = $lotesActivos->count() === 1 ? $lotesActivos->first() : null;
                @endphp
                <div class="col">
                    <div class="card h-100 {{ $enCarrito ? 'border-success border-2' : '' }}">
                        @if($producto->imagen)
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('r2')->url($producto->imagen) }}"
                                 class="card-img-top" style="height:120px;object-fit:cover"
                                 alt="{{ $producto->nombre }}">
                        @else
                            <div class="card-img-top d-flex align-items-center justify-content-center bg-light"
                                 style="height:120px;font-size:2rem;">☕</div>
                        @endif

                        <div class="card-body p-2">
                            <h6 class="card-title mb-1" style="font-size:.85rem">{{ $producto->nombre }}</h6>
                            <p class="text-muted mb-2" style="font-size:.75rem">
                                {{ $producto->categoria->nombre }}
                                · {{ $lotesActivos->sum('cantidad_disponible') }} {{ $producto->unidad_medida }} disp.
                                @if($lotesActivos->count() > 1)
                                    · <strong>{{ $lotesActivos->count() }} lotes</strong>
                                @endif
                            </p>
                            <p class="mb-2 fw-bold text-success" style="font-size:.9rem">
                                ${{ number_format($producto->precio_venta, 0, ',', '.') }}/{{ $producto->unidad_medida }}
                            </p>

                            @if($enCarrito)
                                <div class="d-flex align-items-center gap-1">
                                    <form method="POST" action="{{ route('ventas.carrito.quitar') }}">
                                        @csrf
                                        <input type="hidden" name="lote_id" value="{{ $enCarrito['lote_id'] }}">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">✕ Quitar</button>
                                    </form>
                                    <span class="badge bg-success">× {{ $enCarrito['cantidad'] }}</span>
                                </div>
                            @elseif($loteUnico)
                                <form method="POST" action="{{ route('ventas.carrito.agregar') }}">
                                    @csrf
                                    <input type="hidden" name="lote_id" value="{{ $loteUnico->id }}">
                                    <div class="input-group input-group-sm">
                                        <input type="number" name="cantidad" value="1" min="1"
                                               max="{{ $loteUnico->cantidad_disponible }}"
                                               class="form-control" style="width:60px">
                                        <button type="submit" class="btn btn-success btn-sm">+ Agregar</button>
                                    </div>
                                </form>
                            @else
                                @if($lotesActivos->count() > 0)
                                    <a href="{{ route('ventas.lotes', $producto) }}" class="btn btn-outline-success btn-sm w-100">
                                        Elegir lote ({{ $lotesActivos->count() }})
                                    </a>
                                @else
                                    <span class="badge bg-secondary w-100">Sin stock</span>
                                @endif
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

{{-- Modal Carrito (Bootstrap 5 nativo) --}}
<div class="modal fade" id="modalCarrito" tabindex="-1" aria-labelledby="modalCarritoLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalCarritoLabel">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="me-2">
                        <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
                        <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
                    </svg>
                    Carrito de venta
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body">
                @if(empty($carrito))
                    <p class="text-muted text-center py-3">El carrito está vacío.</p>
                @else
                    <table class="table table-sm table-bordered mb-3">
                        <thead class="table-light">
                            <tr>
                                <th>Café / Lote</th><th class="text-center">Cant.</th>
                                <th class="text-end">Precio</th><th class="text-end">Base</th>
                                <th class="text-end">IVA</th><th class="text-end">Subtotal</th><th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @php $totalBase = 0; $totalIva = 0; $totalVenta = 0; @endphp
                            @foreach($carrito as $item)
                                @php
                                    $subtotal = round($item['precio_unitario'] * $item['cantidad'], 2);
                                    $base = round($subtotal / (1 + $item['porcentaje_iva'] / 100), 2, PHP_ROUND_HALF_UP);
                                    $iva  = round($subtotal - $base, 2);
                                    $totalBase += $base;
                                    $totalIva  += $iva;
                                    $totalVenta += $subtotal;
                                @endphp
                                <tr>
                                    <td>
                                        <strong>{{ $item['nombre_producto'] }}</strong><br>
                                        <small class="text-muted">{{ $item['codigo_lote'] }} · vence {{ $item['fecha_vencimiento'] }}</small>
                                    </td>
                                    <td class="text-center">{{ $item['cantidad'] }}</td>
                                    <td class="text-end">${{ number_format($item['precio_unitario'], 0, ',', '.') }}</td>
                                    <td class="text-end">${{ number_format($base, 0, ',', '.') }}</td>
                                    <td class="text-end">${{ number_format($iva, 0, ',', '.') }}</td>
                                    <td class="text-end fw-bold">${{ number_format($subtotal, 0, ',', '.') }}</td>
                                    <td class="text-center">
                                        <form method="POST" action="{{ route('ventas.carrito.quitar') }}">
                                            @csrf
                                            <input type="hidden" name="lote_id" value="{{ $item['lote_id'] }}">
                                            <button type="submit" class="btn btn-link btn-sm text-danger p-0" aria-label="Quitar del carrito">✕</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <form method="POST" action="{{ route('ventas.facturar') }}">
                        @csrf
                        <div class="row align-items-end">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="cliente_id" class="form-label fw-semibold">Cliente</label>
                                    <select id="cliente_id" name="cliente_id" class="form-select" required>
                                        <option value="">— Seleccione —</option>
                                        @foreach($clientes as $cl)
                                            <option value="{{ $cl->id }}">{{ $cl->nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label for="medio_pago" class="form-label fw-semibold">Medio de pago</label>
                                    <select id="medio_pago" name="medio_pago" class="form-select" required>
                                        <option value="efectivo">Efectivo</option>
                                        <option value="tarjeta">Tarjeta</option>
                                        <option value="transferencia">Transferencia</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6 text-end">
                                <div class="text-muted small mb-1">Base gravable: <strong>${{ number_format($totalBase, 0, ',', '.') }}</strong></div>
                                <div class="text-muted small mb-2">IVA: <strong>${{ number_format($totalIva, 0, ',', '.') }}</strong></div>
                                <div class="fs-4 fw-bold mb-3">Total: ${{ number_format($totalVenta, 0, ',', '.') }}</div>
                                <button type="submit" class="btn btn-success btn-lg">Facturar →</button>
                            </div>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>

@endsection
