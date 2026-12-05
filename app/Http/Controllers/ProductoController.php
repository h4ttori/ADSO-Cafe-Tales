<?php
// app/Http/Controllers/ProductoController.php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Finca;
use App\Models\Producto;
use App\Models\TipoEtiqueta;
use App\Support\Autorizacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductoController extends Controller
{
    private const UNIDADES_MEDIDA = ['UND', 'LB', 'KG', 'GR', 'BOLSA'];
    private const PORCENTAJES_IVA = [0, 5, 19];

    public function index(): View
    {
        $this->requiereAlgunPermiso(['PRO_CREAR', 'PRO_EDITAR', 'PRO_DESACTIVAR']);

        $query = Producto::with(['categoria', 'finca', 'vendedor'])->orderBy('nombre');

        $productos = Autorizacion::tienePermiso('PRO_VER_TODAS')
            ? $query->get()
            : $query->where('vendedor_id', Auth::id())->get();

        return view('productos.listar', ['productos' => $productos]);
    }

    public function create(): View
    {
        $this->requierePermiso('PRO_CREAR');

        return view('productos.formulario', [
            'producto' => null,
            'categorias' => Categoria::where('estado', 'activo')->orderBy('nombre')->get(),
            'fincas' => $this->fincasDisponibles(),
            'unidadesMedida' => self::UNIDADES_MEDIDA,
            'porcentajesIva' => self::PORCENTAJES_IVA,
            'sugerenciasCodigo' => $this->calcularSugerenciasCodigo(),
            'tiposEtiqueta' => TipoEtiqueta::with(['etiquetas' => fn ($q) => $q->where('estado', 'activo')])->where('estado', 'activo')->orderBy('orden')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->requierePermiso('PRO_CREAR');

        $datos = $this->validarDatos($request);

        if ($request->hasFile('imagen')) {
            $datos['imagen'] = $request->file('imagen')->store('productos', 'r2');
        }

        unset($datos['etiquetas']);

        $producto = Producto::create($datos + [
            'vendedor_id' => Auth::id(),
            'estado' => 'activo',
        ]);

        $producto->etiquetas()->sync($request->input('etiquetas', []));

        return redirect()->route('productos.index')->with('exito', 'Producto creado.');
    }

    public function edit(int $productoId): View
    {
        // PRO_EDITAR primero. El producto se resuelve con
        // resolverPropietario(), no con binding implícito + findOrFail: un
        // Vendedor sin PRO_VER_TODAS que pide un producto ajeno o
        // inexistente debe recibir 403 en ambos casos, no un 404 que
        // delate si el id existe.
        $this->requierePermiso('PRO_EDITAR');

        $producto = $this->resolverPropietario(Producto::class, $productoId, 'vendedor_id', 'PRO_VER_TODAS');

        return view('productos.formulario', [
            'producto' => $producto,
            'categorias' => Categoria::where('estado', 'activo')->orderBy('nombre')->get(),
            'fincas' => $this->fincasDisponibles(),
            'unidadesMedida' => self::UNIDADES_MEDIDA,
            'porcentajesIva' => self::PORCENTAJES_IVA,
            'sugerenciasCodigo' => [],
            'tiposEtiqueta' => TipoEtiqueta::with(['etiquetas' => fn ($q) => $q->where('estado', 'activo')])->where('estado', 'activo')->orderBy('orden')->get(),
        ]);
    }

    public function update(Request $request, int $productoId): RedirectResponse
    {
        $this->requierePermiso('PRO_EDITAR');

        $producto = $this->resolverPropietario(Producto::class, $productoId, 'vendedor_id', 'PRO_VER_TODAS');

        $datos = $this->validarDatos($request, $producto);

        if ($request->hasFile('imagen')) {
            $rutaAnterior = $producto->imagen;
            $nuevaRuta = $request->file('imagen')->store('productos', 'r2');

            if ($nuevaRuta !== false) {
                $datos['imagen'] = $nuevaRuta;

                if ($rutaAnterior) {
                    Storage::disk('r2')->delete($rutaAnterior);
                }
            }
        } elseif ($request->boolean('quitar_imagen')) {
            if ($producto->imagen) {
                Storage::disk('r2')->delete($producto->imagen);
            }
            $datos['imagen'] = null;
        }

        unset($datos['etiquetas']);

        $producto->update($datos);

        $producto->etiquetas()->sync($request->input('etiquetas', []));

        return redirect()->route('productos.index')->with('exito', 'Producto actualizado.');
    }

    public function toggleEstado(int $productoId): RedirectResponse
    {
        $this->requierePermiso('PRO_DESACTIVAR');

        $producto = $this->resolverPropietario(Producto::class, $productoId, 'vendedor_id', 'PRO_VER_TODAS');

        $producto->update([
            'estado' => $producto->estado === 'activo' ? 'inactivo' : 'activo',
        ]);

        return redirect()->route('productos.index')->with('exito', 'Estado actualizado.');
    }

    private function fincasDisponibles()
    {
        $query = Finca::where('estado', 'activo');

        if (! Autorizacion::tienePermiso('FIN_VER_TODAS')) {
            $query->where('usuario_id', Auth::id());
        }

        return $query->orderBy('nombre')->get();
    }

    private function validarDatos(Request $request, ?Producto $producto = null): array
    {
        $idsTiposUnicos = TipoEtiqueta::where('seleccion_multiple', false)->pluck('id');
        $etiquetasDeTiposUnicos = $idsTiposUnicos->flatMap(
            fn ($tipoId) => (array) $request->input("etiquetas_tipo_{$tipoId}", [])
        );
        $etiquetasCombinadas = collect((array) $request->input('etiquetas', []))->merge($etiquetasDeTiposUnicos);
        $request->merge(['etiquetas' => $etiquetasCombinadas->filter(fn ($v) => $v !== '')->values()->all()]);

        $validator = Validator::make($request->all(), [
            'codigo' => ['required', 'string', 'max:30', Rule::unique('productos', 'codigo')->ignore($producto?->id)],
            'nombre' => ['required', 'string', 'max:120'],
            'descripcion' => ['nullable', 'string', 'max:500'],
            'categoria_id' => ['required', 'integer', Rule::exists('categorias', 'id')->where('estado', 'activo')],
            'finca_id' => ['nullable', 'integer', 'exists:fincas,id'],
            'precio_compra' => ['required', 'numeric', 'min:0'],
            'precio_venta' => ['required', 'numeric', 'min:0'],
            'porcentaje_iva' => ['required', 'numeric', Rule::in(self::PORCENTAJES_IVA)],
            'unidad_medida' => ['required', 'string', Rule::in(self::UNIDADES_MEDIDA)],
            'cantidad_minima' => ['required', 'integer', 'min:0'],
            'imagen' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'etiquetas' => ['nullable', 'array'],
            'etiquetas.*' => ['integer', Rule::exists('etiquetas', 'id')->where('estado', 'activo')],
        ]);

        $validator->after(function ($validator) use ($request) {
            if ($request->filled('finca_id')) {
                $finca = Finca::find($request->input('finca_id'));

                if ($finca && $finca->usuario_id !== Auth::id() && ! Autorizacion::tienePermiso('FIN_VER_TODAS')) {
                    $validator->errors()->add('finca_id', 'La finca seleccionada no te pertenece.');
                }
            }

            if ($request->filled('precio_compra') && $request->filled('precio_venta')
                && (float) $request->input('precio_venta') < (float) $request->input('precio_compra')) {
                $validator->errors()->add('precio_venta', 'El precio de venta debe ser mayor o igual al precio de compra.');
            }

            $idsEtiquetas = $request->input('etiquetas', []);
            if (! empty($idsEtiquetas)) {
                $tiposNoMultiplesConMasDeUna = \App\Models\Etiqueta::whereIn('id', $idsEtiquetas)
                    ->with('tipoEtiqueta')
                    ->get()
                    ->groupBy('tipo_etiqueta_id')
                    ->filter(fn ($grupo) => $grupo->count() > 1 && ! $grupo->first()->tipoEtiqueta->seleccion_multiple);

                if ($tiposNoMultiplesConMasDeUna->isNotEmpty()) {
                    $validator->errors()->add('etiquetas', 'Solo se permite una etiqueta por tipo de selección única.');
                }
            }
        });

        return $validator->validate();
    }

    private function calcularSugerenciasCodigo(): array
    {
        return Categoria::where('estado', 'activo')->orderBy('nombre')->get()
            ->mapWithKeys(function (Categoria $categoria) {
                $sinEspacios = str_replace(' ', '', Str::ascii($categoria->nombre));
                $prefijo = Str::upper(Str::substr($sinEspacios, 0, 3));
                $siguiente = Producto::where('codigo', 'like', $prefijo . '-%')->count() + 1;

                return [$categoria->id => sprintf('%s-%03d', $prefijo, $siguiente)];
            })
            ->toArray();
    }
}
