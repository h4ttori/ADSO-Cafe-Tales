<?php
// app/Http/Controllers/VentaController.php
namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Lote;
use App\Models\Producto;
use App\Models\Venta;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class VentaController extends Controller
{
    public function nueva(Request $request): View
    {
        $this->requierePermiso('VTA_REGISTRAR');

        $buscar     = $request->input('buscar');
        $categoriaId = $request->input('categoria_id');

        $productos = Producto::where('vendedor_id', Auth::id())
            ->where('estado', 'activo')
            ->whereHas('lotes', fn($q) => $q
                ->where('estado', 'activo')
                ->where('fecha_vencimiento', '>=', today())
                ->where('cantidad_disponible', '>', 0)
            )
            ->when($buscar, fn($q) => $q->where('nombre', 'like', "%{$buscar}%"))
            ->when($categoriaId, fn($q) => $q->where('categoria_id', $categoriaId))
            ->with(['categoria', 'lotes' => fn($q) => $q
                ->where('estado', 'activo')
                ->where('fecha_vencimiento', '>=', today())
                ->where('cantidad_disponible', '>', 0)
                ->orderBy('fecha_vencimiento')
            ])
            ->get();

        $categorias = \App\Models\Categoria::orderBy('nombre')->get();
        $clientes   = Cliente::orderBy('nombre')->get();
        $carrito    = session('carrito', []);

        return view('ventas.nueva', compact('productos', 'categorias', 'clientes', 'carrito', 'buscar', 'categoriaId'));
    }

    public function agregarAlCarrito(Request $request): RedirectResponse
    {
        $this->requierePermiso('VTA_REGISTRAR');

        $datos = $request->validate([
            'lote_id'  => ['required', 'integer', 'exists:lotes,id'],
            'cantidad' => ['required', 'integer', 'min:1'],
        ]);

        $lote = Lote::where('id', $datos['lote_id'])
            ->where('estado', 'activo')
            ->where('fecha_vencimiento', '>=', today())
            ->firstOrFail();

        abort_if($datos['cantidad'] > $lote->cantidad_disponible, 422, 'Stock insuficiente.');

        $producto = $lote->producto;

        $carrito = session('carrito', []);
        $key = $datos['lote_id'];

        $carrito[$key] = [
            'lote_id'           => $lote->id,
            'producto_id'       => $lote->producto_id,
            'nombre_producto'   => $producto->nombre,
            'codigo_lote'       => $lote->codigo,
            'fecha_vencimiento' => $lote->fecha_vencimiento->toDateString(),
            'precio_unitario'   => (float) $producto->precio_venta,
            'porcentaje_iva'    => (float) $producto->porcentaje_iva,
            'cantidad'          => $datos['cantidad'],
        ];

        session(['carrito' => $carrito]);

        return redirect()->route('ventas.nueva', [
            'buscar'      => $request->input('buscar'),
            'categoria_id' => $request->input('categoria_id'),
        ]);
    }

    public function quitarDelCarrito(Request $request): RedirectResponse
    {
        $this->requierePermiso('VTA_REGISTRAR');

        $loteId = $request->validate(['lote_id' => ['required', 'integer']])['lote_id'];

        $carrito = session('carrito', []);
        unset($carrito[$loteId]);
        session(['carrito' => $carrito]);

        return redirect()->route('ventas.nueva');
    }

    public function lotesDeProducto(Producto $producto): View
    {
        $this->requierePermiso('VTA_REGISTRAR');
        $this->autorizarPropietario($producto->vendedor_id, 'VTA_CONSULTAR_TODAS');

        $lotes = Lote::where('producto_id', $producto->id)
            ->where('estado', 'activo')
            ->where('fecha_vencimiento', '>=', today())
            ->where('cantidad_disponible', '>', 0)
            ->orderBy('fecha_vencimiento')
            ->get();

        return view('ventas.lotes', compact('producto', 'lotes'));
    }

    public function facturar(Request $request): RedirectResponse { abort(501); }
    public function index(Request $request): View { abort(501); }
    public function factura(Venta $venta): View { abort(501); }
    public function anular(Request $request, Venta $venta): RedirectResponse { abort(501); }
    public function misCompras(): View { abort(501); }
}
