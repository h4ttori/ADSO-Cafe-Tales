<?php
// app/Http/Controllers/InventarioController.php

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

class InventarioController extends Controller
{
    private const TIPOS_AJUSTE_MANUAL = ['ajuste_positivo', 'ajuste_negativo', 'baja_vencimiento'];

    public function index(): View
    {
        $this->requierePermiso('INV_CONSULTAR');

        $query = Producto::where('estado', 'activo')->orderBy('nombre');

        if (! Autorizacion::tienePermiso('PRO_VER_TODAS')) {
            $query->where('vendedor_id', Auth::id());
        }

        return view('inventario.existencias', ['productos' => $query->get()]);
    }

    public function movimientos(Request $request): View
    {
        $this->requierePermiso('INV_CONSULTAR');

        $query = MovimientoInventario::with(['producto', 'lote']);

        if (! Autorizacion::tienePermiso('PRO_VER_TODAS')) {
            $query->whereHas('producto', fn ($q) => $q->where('vendedor_id', Auth::id()));
        }

        if ($request->filled('producto_id')) {
            $query->where('producto_id', $request->input('producto_id'));
        }
        if ($request->filled('tipo')) {
            $query->where('tipo', $request->input('tipo'));
        }
        if ($request->filled('desde')) {
            $query->whereDate('fecha', '>=', $request->input('desde'));
        }
        if ($request->filled('hasta')) {
            $query->whereDate('fecha', '<=', $request->input('hasta'));
        }

        $lotesDisponibles = Lote::with('producto')
            ->where('estado', 'activo')
            ->where('cantidad_disponible', '>', 0)
            ->when(
                ! Autorizacion::tienePermiso('PRO_VER_TODAS'),
                fn ($q) => $q->whereHas('producto', fn ($q2) => $q2->where('vendedor_id', Auth::id()))
            )
            ->when(
                $request->filled('producto_id'),
                fn ($q) => $q->where('producto_id', $request->input('producto_id'))
            )
            ->orderBy('fecha_vencimiento')
            ->get();

        return view('inventario.movimientos', [
            'movimientos' => $query->orderByDesc('fecha')->get(),
            'lotesDisponibles' => $lotesDisponibles,
            'filtros' => $request->only(['producto_id', 'tipo', 'desde', 'hasta']),
        ]);
    }

    public function registrarMovimiento(Request $request): RedirectResponse
    {
        $this->requierePermiso('INV_AJUSTAR');

        $datos = $request->validate([
            'lote_id' => ['required', 'integer', Rule::exists('lotes', 'id')->where('estado', 'activo')],
            'tipo' => ['required', 'string', Rule::in(self::TIPOS_AJUSTE_MANUAL)],
            'cantidad' => ['required', 'integer', 'min:1'],
            'motivo' => ['required', 'string', 'max:255'],
        ]);

        $lote = Lote::findOrFail($datos['lote_id']);
        $this->autorizarPropietario($lote->producto->vendedor_id, 'PRO_VER_TODAS');

        if ($datos['tipo'] !== 'ajuste_positivo' && $datos['cantidad'] > $lote->cantidad_disponible) {
            return back()->withErrors(['cantidad' => 'La cantidad no puede superar la existencia disponible del lote.'])->withInput();
        }

        DB::transaction(function () use ($datos, $lote) {
            $direccion = $datos['tipo'] === 'ajuste_positivo' ? 1 : -1;

            $lote->increment('cantidad_disponible', $direccion * $datos['cantidad']);
            Producto::where('id', $lote->producto_id)->increment('cantidad_disponible', $direccion * $datos['cantidad']);

            MovimientoInventario::create([
                'producto_id' => $lote->producto_id,
                'lote_id' => $lote->id,
                'tipo' => $datos['tipo'],
                'cantidad' => $datos['cantidad'],
                'motivo' => $datos['motivo'],
                'usuario_id' => Auth::id(),
            ]);
        });

        return redirect()->route('inventario.movimientos')->with('exito', 'Movimiento registrado.');
    }
}
