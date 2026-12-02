{{-- resources/views/productos/formulario.blade.php --}}
@extends('layouts.app')

@section('titulo', $producto ? 'Editar producto' : 'Nuevo producto')

@section('contenido')
    <h1 class="h4 mb-3">{{ $producto ? 'Editar producto' : 'Nuevo producto' }}</h1>

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ $producto ? route('productos.update', $producto) : route('productos.store') }}" enctype="multipart/form-data" style="max-width: 40rem;">
        @csrf
        @if ($producto)
            @method('PUT')
        @endif

        <div class="mb-3">
            <label for="categoria_id" class="form-label">Categoría</label>
            <select name="categoria_id" id="categoria_id" class="form-select" required>
                <option value="">Seleccione…</option>
                @foreach ($categorias as $categoria)
                    <option value="{{ $categoria->id }}" @selected(old('categoria_id', $producto->categoria_id ?? '') == $categoria->id)>
                        {{ $categoria->nombre }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="mb-3">
            <label for="codigo" class="form-label">Código</label>
            <input type="text" name="codigo" id="codigo" class="form-control" maxlength="30" required
                value="{{ old('codigo', $producto->codigo ?? '') }}"
                data-sugerido="{{ old('codigo', $producto->codigo ?? '') }}">
        </div>

        <div class="mb-3">
            <label for="nombre" class="form-label">Nombre</label>
            <input type="text" name="nombre" id="nombre" class="form-control" maxlength="120" required
                value="{{ old('nombre', $producto->nombre ?? '') }}">
        </div>

        <div class="mb-3">
            <label for="descripcion" class="form-label">Descripción</label>
            <textarea name="descripcion" id="descripcion" class="form-control" maxlength="500">{{ old('descripcion', $producto->descripcion ?? '') }}</textarea>
        </div>

        <div class="mb-3">
            <label for="finca_id" class="form-label">Finca</label>
            <select name="finca_id" id="finca_id" class="form-select">
                <option value="">Ninguna</option>
                @foreach ($fincas as $finca)
                    <option value="{{ $finca->id }}" @selected(old('finca_id', $producto->finca_id ?? '') == $finca->id)>
                        {{ $finca->nombre }}
                    </option>
                @endforeach
            </select>
        </div>

        @if (\App\Support\Autorizacion::tienePermiso('PRO_VER_COSTOS'))
            <div class="mb-3">
                <label for="precio_compra" class="form-label">Precio de compra</label>
                <input type="number" step="0.01" name="precio_compra" id="precio_compra" class="form-control" min="0" required
                    value="{{ old('precio_compra', $producto->precio_compra ?? '') }}">
            </div>
        @endif

        <div class="mb-3">
            <label for="precio_venta" class="form-label">Precio de venta</label>
            <input type="number" step="0.01" name="precio_venta" id="precio_venta" class="form-control" min="0" required
                value="{{ old('precio_venta', $producto->precio_venta ?? '') }}">
        </div>

        <div class="mb-3">
            <label for="porcentaje_iva" class="form-label">IVA</label>
            <select name="porcentaje_iva" id="porcentaje_iva" class="form-select" required>
                @foreach ($porcentajesIva as $porcentaje)
                    <option value="{{ $porcentaje }}" @selected((float) old('porcentaje_iva', $producto->porcentaje_iva ?? 19) === (float) $porcentaje)>
                        {{ $porcentaje }}%
                    </option>
                @endforeach
            </select>
        </div>

        <div class="mb-3">
            <label for="unidad_medida" class="form-label">Unidad de medida</label>
            <select name="unidad_medida" id="unidad_medida" class="form-select" required>
                @foreach ($unidadesMedida as $unidad)
                    <option value="{{ $unidad }}" @selected(old('unidad_medida', $producto->unidad_medida ?? 'UND') === $unidad)>
                        {{ $unidad }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="mb-3">
            <label for="cantidad_disponible" class="form-label">Cantidad disponible</label>
            <input type="number" name="cantidad_disponible" id="cantidad_disponible" class="form-control" min="0" required
                value="{{ old('cantidad_disponible', $producto->cantidad_disponible ?? 0) }}">
        </div>

        <div class="mb-3">
            <label for="cantidad_minima" class="form-label">Cantidad mínima</label>
            <input type="number" name="cantidad_minima" id="cantidad_minima" class="form-control" min="0" required
                value="{{ old('cantidad_minima', $producto->cantidad_minima ?? 0) }}">
        </div>

        <div class="mb-3">
            <label for="imagen" class="form-label">Imagen</label>
            @if ($producto?->imagen)
                <div class="mb-2">
                    <img src="{{ Illuminate\Support\Facades\Storage::disk('r2')->url($producto->imagen) }}" alt="{{ $producto->nombre }}" style="max-width: 150px;">
                </div>
                <div class="form-check mb-2">
                    <input type="checkbox" name="quitar_imagen" value="1" id="quitar_imagen" class="form-check-input">
                    <label for="quitar_imagen" class="form-check-label">Quitar imagen actual</label>
                </div>
            @endif
            <input type="file" name="imagen" id="imagen" class="form-control" accept=".jpg,.jpeg,.png,.webp">
        </div>

        <div class="mb-3">
            <label class="form-label">Etiquetas</label>
            @php $etiquetasSeleccionadas = old('etiquetas', $producto?->etiquetas->pluck('id')->all() ?? []); @endphp
            @foreach ($tiposEtiqueta as $tipo)
                @if ($tipo->etiquetas->isNotEmpty())
                    <fieldset class="mb-2">
                        <legend class="h6">{{ $tipo->nombre }}</legend>
                        @php $nombreCampo = $tipo->seleccion_multiple ? 'etiquetas[]' : "etiquetas_tipo_{$tipo->id}[]"; @endphp
                        @if (! $tipo->seleccion_multiple)
                            <div class="form-check">
                                <input type="radio" name="{{ $nombreCampo }}" value="" id="tipo_{{ $tipo->id }}_ninguna" class="form-check-input"
                                    @checked(! collect($tipo->etiquetas->pluck('id'))->intersect($etiquetasSeleccionadas)->count())>
                                <label for="tipo_{{ $tipo->id }}_ninguna" class="form-check-label">Ninguna</label>
                            </div>
                        @endif
                        @foreach ($tipo->etiquetas as $etiqueta)
                            <div class="form-check">
                                <input type="{{ $tipo->seleccion_multiple ? 'checkbox' : 'radio' }}" name="{{ $nombreCampo }}"
                                    value="{{ $etiqueta->id }}" id="etiqueta_{{ $etiqueta->id }}" class="form-check-input"
                                    @checked(in_array($etiqueta->id, $etiquetasSeleccionadas))>
                                <label for="etiqueta_{{ $etiqueta->id }}" class="form-check-label">{{ $etiqueta->nombre }}</label>
                            </div>
                        @endforeach
                    </fieldset>
                @endif
            @endforeach
        </div>

        <button type="submit" class="btn btn-primary">Guardar</button>
        <a href="{{ route('productos.index') }}" class="btn btn-outline-secondary">Cancelar</a>
    </form>

    @if (! empty($sugerenciasCodigo))
        <script>
            const sugerenciasCodigo = @json($sugerenciasCodigo);
            document.getElementById('categoria_id').addEventListener('change', function () {
                const campoCodigo = document.getElementById('codigo');
                if (campoCodigo.value === (campoCodigo.dataset.sugerido || '')) {
                    const nuevaSugerencia = sugerenciasCodigo[this.value] || '';
                    campoCodigo.value = nuevaSugerencia;
                    campoCodigo.dataset.sugerido = nuevaSugerencia;
                }
            });
        </script>
    @endif
@endsection
