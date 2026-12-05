<?php
// app/Http/Controllers/VentaController.php
namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Empresa;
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

        $categorias = Categoria::orderBy('nombre')->get();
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

    public function lotesDeProducto(int $productoId): View
    {
        // VTA_REGISTRAR primero. El producto se resuelve con
        // resolverPropietario(): un Vendedor sin VTA_CONSULTAR_TODAS que
        // pide los lotes de un producto ajeno o inexistente debe recibir
        // 403 en ambos casos, no un 404 que delate cuál de los dos es.
        $this->requierePermiso('VTA_REGISTRAR');

        $producto = $this->resolverPropietario(Producto::class, $productoId, 'vendedor_id', 'VTA_CONSULTAR_TODAS');

        $lotes = Lote::where('producto_id', $producto->id)
            ->where('estado', 'activo')
            ->where('fecha_vencimiento', '>=', today())
            ->where('cantidad_disponible', '>', 0)
            ->orderBy('fecha_vencimiento')
            ->get();

        return view('ventas.lotes', compact('producto', 'lotes'));
    }

    public function facturar(Request $request): RedirectResponse
    {
        $this->requierePermiso('VTA_REGISTRAR');

        $carrito = session('carrito', []);
        abort_if(empty($carrito), 422, 'El carrito está vacío.');

        $validated = $request->validate([
            'cliente_id' => ['required', 'integer', 'exists:clientes,id'],
            'medio_pago' => ['required', 'in:efectivo,tarjeta,transferencia'],
        ]);

        $ventaId = null;

        try {
            DB::transaction(function () use ($validated, $carrito, &$ventaId) {
                $resolucion = \App\Models\Resolucion::lockForUpdate()
                    ->where('vendedor_id', Auth::id())
                    ->where('estado', 'activa')
                    ->whereDate('fecha_desde', '<=', today())
                    ->whereDate('fecha_hasta', '>=', today())
                    ->whereRaw('consecutivo_actual < rango_hasta')
                    ->firstOrFail();

                $consecutivo = $resolucion->consecutivo_actual + 1;

                $renglones = [];
                foreach ($carrito as $item) {
                    $lote = Lote::lockForUpdate()
                        ->where('id', $item['lote_id'])
                        ->where('estado', 'activo')
                        ->where('fecha_vencimiento', '>=', today())
                        ->where('cantidad_disponible', '>=', $item['cantidad'])
                        ->firstOrFail();

                    $producto = Producto::findOrFail($lote->producto_id);

                    $cantidad = $item['cantidad'];
                    $precio   = (float) $producto->precio_venta;
                    $pct      = (float) $producto->porcentaje_iva;
                    $subtotal = round($precio * $cantidad, 2);
                    $base     = round($subtotal / (1 + $pct / 100), 2, PHP_ROUND_HALF_UP);
                    $valorIva = round($subtotal - $base, 2);

                    $renglones[] = compact('lote', 'producto', 'cantidad', 'precio', 'pct', 'subtotal', 'base', 'valorIva');
                }

                $totalBase = round(array_sum(array_column($renglones, 'base')), 2);
                $totalIva  = round(array_sum(array_column($renglones, 'valorIva')), 2);
                $total     = round(array_sum(array_column($renglones, 'subtotal')), 2);

                $ventaId = DB::table('ventas')->insertGetId([
                    'cliente_id'    => $validated['cliente_id'],
                    'usuario_id'    => Auth::id(),
                    'resolucion_id' => $resolucion->id,
                    'prefijo'       => $resolucion->prefijo,
                    'consecutivo'   => $consecutivo,
                    'fecha'         => now(),
                    'subtotal'      => $totalBase,
                    'total_iva'     => $totalIva,
                    'total'         => $total,
                    'medio_pago'    => $validated['medio_pago'],
                    'estado'        => 'confirmada',
                ]);

                foreach ($renglones as $r) {
                    DB::table('detalle_ventas')->insert([
                        'venta_id'        => $ventaId,
                        'producto_id'     => $r['producto']->id,
                        'lote_id'         => $r['lote']->id,
                        'cantidad'        => $r['cantidad'],
                        'precio_unitario' => $r['precio'],
                        'porcentaje_iva'  => $r['pct'],
                        'base_gravable'   => $r['base'],
                        'valor_iva'       => $r['valorIva'],
                        'subtotal'        => $r['subtotal'],
                    ]);

                    DB::table('lotes')
                        ->where('id', $r['lote']->id)
                        ->decrement('cantidad_disponible', $r['cantidad']);

                    DB::table('productos')
                        ->where('id', $r['producto']->id)
                        ->decrement('cantidad_disponible', $r['cantidad']);

                    DB::table('movimientos_inventario')->insert([
                        'producto_id' => $r['producto']->id,
                        'lote_id'     => $r['lote']->id,
                        'tipo'        => 'salida',
                        'cantidad'    => $r['cantidad'],
                        'fecha'       => now(),
                        'motivo'      => 'Factura ' . $resolucion->prefijo . '-' . str_pad($consecutivo, 5, '0', STR_PAD_LEFT),
                        'usuario_id'  => Auth::id(),
                    ]);
                }

                DB::table('resoluciones_facturacion')
                    ->where('id', $resolucion->id)
                    ->increment('consecutivo_actual');
            });
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return redirect()->route('ventas.nueva')
                ->with('error', 'No se pudo facturar: sin resolución activa o stock insuficiente. Revise el carrito.');
        }

        session()->forget('carrito');

        return redirect()->route('ventas.factura', $ventaId);
    }
    public function index(Request $request): View
    {
        $this->requiereAlgunPermiso(['VTA_CONSULTAR_PROPIAS', 'VTA_CONSULTAR_TODAS']);

        $verTodas = \App\Support\Autorizacion::tienePermiso('VTA_CONSULTAR_TODAS');

        $ventas = Venta::with(['cliente', 'usuario'])
            ->when(!$verTodas, fn($q) => $q->where('usuario_id', Auth::id()))
            ->orderByDesc('fecha')
            ->paginate(20);

        return view('ventas.index', compact('ventas', 'verTodas'));
    }

    public function factura(int $ventaId): View
    {
        // Igual razón que en lotesDeProducto(): un Vendedor con
        // VTA_CONSULTAR_PROPIAS/VTA_REIMPRIMIR pero sin VTA_CONSULTAR_TODAS
        // que pide una factura ajena o inexistente debe recibir 403 en
        // ambos casos — resolverPropietario() evita que findOrFail() se
        // adelante con su propio 404 sobre un id inexistente.
        $this->requiereAlgunPermiso(['VTA_CONSULTAR_PROPIAS', 'VTA_CONSULTAR_TODAS', 'VTA_REIMPRIMIR']);

        $venta = $this->resolverPropietario(Venta::class, $ventaId, 'usuario_id', 'VTA_CONSULTAR_TODAS');

        $venta->load(['cliente', 'usuario', 'resolucion', 'detalles.producto']);
        $empresa = Empresa::obtener();

        return view('ventas.factura', compact('venta', 'empresa'));
    }

    public function anular(Request $request, int $ventaId): RedirectResponse
    {
        // La venta se resuelve a mano, después de VTA_ANULAR: el binding
        // implícito de {venta} dispararía su propio 404 antes de que este
        // guard (y la verificación de dueño que sigue) llegaran a correr.
        $this->requierePermiso('VTA_ANULAR');

        $venta = Venta::findOrFail($ventaId);
        $this->autorizarPropietario($venta->usuario_id, 'VTA_ANULAR');

        abort_if($venta->estado === 'anulada', 422, 'La venta ya está anulada.');

        $datos = $request->validate([
            'motivo_anulacion' => ['required', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($venta, $datos) {
            $detalles = DB::table('detalle_ventas')->where('venta_id', $venta->id)->get();

            foreach ($detalles as $detalle) {
                DB::table('lotes')
                    ->where('id', $detalle->lote_id)
                    ->increment('cantidad_disponible', $detalle->cantidad);

                DB::table('productos')
                    ->where('id', $detalle->producto_id)
                    ->increment('cantidad_disponible', $detalle->cantidad);

                DB::table('movimientos_inventario')->insert([
                    'producto_id' => $detalle->producto_id,
                    'lote_id'     => $detalle->lote_id,
                    'tipo'        => 'entrada',
                    'cantidad'    => $detalle->cantidad,
                    'fecha'       => now(),
                    'motivo'      => 'Anulación ' . $venta->numero_factura,
                    'usuario_id'  => Auth::id(),
                ]);
            }

            $venta->update([
                'estado'           => 'anulada',
                'motivo_anulacion' => $datos['motivo_anulacion'],
            ]);
        });

        return redirect()->route('ventas.factura', $venta)
            ->with('exito', 'Venta anulada.');
    }
    public function misCompras(): View
    {
        // Por usuario_id (FK real a usuarios.id), no por email: clientes.email
        // es un campo libre y editable desde el perfil, independiente del
        // correo de login — comparar por email deja "Mis compras" vacío en
        // cuanto los dos difieren. Mismo criterio que PerfilClienteController.
        $clienteId = DB::table('clientes')
            ->where('usuario_id', Auth::id())
            ->value('id');

        $ventas = Venta::with(['detalles.producto'])
            ->where('cliente_id', $clienteId ?? 0)
            ->orderByDesc('fecha')
            ->paginate(15);

        return view('ventas.mis-compras', compact('ventas'));
    }
}
