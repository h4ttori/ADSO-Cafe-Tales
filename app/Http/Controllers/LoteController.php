<?php
// app/Http/Controllers/LoteController.php

namespace App\Http\Controllers;

use App\Models\Lote;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Support\Autorizacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LoteController extends Controller
{
    public function index(Request $request): View
    {
        $this->requierePermiso('INV_CONSULTAR');

        $productos = $this->productosDisponibles();
        $productoId = (int) $request->query('producto_id', $productos->first()->id ?? 0);
        $producto = $productos->firstWhere('id', $productoId);

        $lotes = $producto
            ? Lote::where('producto_id', $producto->id)->orderBy('fecha_vencimiento')->get()
            : collect();

        return view('lotes.listar', [
            'productos' => $productos,
            'producto' => $producto,
            'lotes' => $lotes,
        ]);
    }

    public function create(): View
    {
        $this->requierePermiso('INV_ENTRADA');

        return view('lotes.formulario', [
            'productos' => $this->productosDisponibles(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->requierePermiso('INV_ENTRADA');

        $datos = $request->validate([
            'producto_id' => ['required', 'integer', 'exists:productos,id'],
            'codigo' => ['required', 'string', 'max:30'],
            'fecha_vencimiento' => ['required', 'date', 'after_or_equal:today'],
            'cantidad' => ['required', 'integer', 'min:1'],
        ]);

        $producto = Producto::findOrFail($datos['producto_id']);
        $this->autorizarPropietario($producto->vendedor_id, 'PRO_VER_TODAS');

        DB::transaction(function () use ($datos, $producto) {
            $lote = Lote::firstOrCreate(
                ['producto_id' => $producto->id, 'codigo' => $datos['codigo']],
                ['fecha_vencimiento' => $datos['fecha_vencimiento'], 'fecha_ingreso' => today(), 'cantidad_disponible' => 0, 'estado' => 'activo']
            );

            $lote->increment('cantidad_disponible', $datos['cantidad']);
            $producto->increment('cantidad_disponible', $datos['cantidad']);

            MovimientoInventario::create([
                'producto_id' => $producto->id,
                'lote_id' => $lote->id,
                'tipo' => 'entrada',
                'cantidad' => $datos['cantidad'],
                'usuario_id' => Auth::id(),
            ]);
        });

        return redirect()->route('lotes.index', ['producto_id' => $producto->id])->with('exito', 'Entrada registrada.');
    }

    public function toggleEstado(int $loteId): RedirectResponse
    {
        // El binding implícito de {lote} lanzaría su propio 404 antes de
        // llegar a este guard. El dueño real vive en producto.vendedor_id
        // (no en una columna del propio lote), así que resolverPropietario()
        // no aplica tal cual — se repite su misma lógica a mano: con
        // PRO_VER_TODAS, findOrFail normal; sin él, find() sin lanzar y un
        // solo 403 que cubre tanto "no existe" como "el lote es de otro
        // Vendedor", para no delatar cuál de los dos es.
        $this->requierePermiso('INV_ENTRADA');

        if (Autorizacion::tienePermiso('PRO_VER_TODAS')) {
            $lote = Lote::with('producto')->findOrFail($loteId);
        } else {
            $lote = Lote::with('producto')->find($loteId);
            abort_if($lote === null || $lote->producto->vendedor_id !== Auth::id(), 403);
        }

        $lote->update([
            'estado' => $lote->estado === 'activo' ? 'inactivo' : 'activo',
        ]);

        return redirect()->route('lotes.index', ['producto_id' => $lote->producto_id])->with('exito', 'Estado actualizado.');
    }

    public function porVencer(Request $request): View
    {
        $this->requierePermiso('INV_CONSULTAR');

        $dias = (int) $request->query('dias', 30);

        $query = Lote::with('producto')
            ->where('estado', 'activo')
            ->where('cantidad_disponible', '>', 0)
            ->where('fecha_vencimiento', '<=', today()->addDays($dias))
            ->orderBy('fecha_vencimiento');

        if (! Autorizacion::tienePermiso('PRO_VER_TODAS')) {
            $query->whereHas('producto', fn ($q) => $q->where('vendedor_id', Auth::id()));
        }

        return view('lotes.por-vencer', ['lotes' => $query->get(), 'dias' => $dias]);
    }

    private function productosDisponibles()
    {
        $query = Producto::where('estado', 'activo');

        if (! Autorizacion::tienePermiso('PRO_VER_TODAS')) {
            $query->where('vendedor_id', Auth::id());
        }

        return $query->orderBy('nombre')->get();
    }
}
