<?php
// app/Http/Controllers/ReporteController.php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReporteController extends Controller
{
    public function index(): View
    {
        $this->requierePermiso('RPT_VER');

        return view('reportes.index');
    }

    public function masVendidos(Request $request): View
    {
        $this->requierePermiso('RPT_VER');

        $desde  = $request->query('desde');
        $hasta  = $request->query('hasta');
        $limite = max(1, (int) $request->query('limite', 10));

        $filas = DB::table('detalle_ventas as dv')
            ->join('ventas as v', 'v.id', '=', 'dv.venta_id')
            ->join('productos as p', 'p.id', '=', 'dv.producto_id')
            ->where('v.estado', 'confirmada')
            ->when($desde, fn ($q) => $q->whereDate('v.fecha', '>=', $desde))
            ->when($hasta, fn ($q) => $q->whereDate('v.fecha', '<=', $hasta))
            ->selectRaw('p.nombre as etiqueta, SUM(dv.cantidad) as unidades, SUM(dv.subtotal) as monto')
            ->groupBy('p.id', 'p.nombre')
            ->orderByDesc('unidades')
            ->limit($limite)
            ->get();

        return view('reportes.mas-vendidos', compact('filas', 'desde', 'hasta', 'limite'));
    }

    public function ventasPorVendedor(Request $request): View
    {
        $this->requierePermiso('RPT_VER');

        $desde = $request->query('desde');
        $hasta = $request->query('hasta');

        $filas = DB::table('ventas as v')
            ->join('usuarios as u', 'u.id', '=', 'v.usuario_id')
            ->where('v.estado', 'confirmada')
            ->when($desde, fn ($q) => $q->whereDate('v.fecha', '>=', $desde))
            ->when($hasta, fn ($q) => $q->whereDate('v.fecha', '<=', $hasta))
            ->selectRaw('u.nombre as etiqueta, COUNT(*) as numero_ventas, SUM(v.total) as monto')
            ->groupBy('u.id', 'u.nombre')
            ->orderByDesc('monto')
            ->get();

        return view('reportes.ventas-por-vendedor', compact('filas', 'desde', 'hasta'));
    }

    public function ingresos(Request $request): View
    {
        $this->requierePermiso('RPT_VER');

        $desde = $request->query('desde');
        $hasta = $request->query('hasta');

        $resumen = DB::table('ventas')
            ->where('estado', 'confirmada')
            ->when($desde, fn ($q) => $q->whereDate('fecha', '>=', $desde))
            ->when($hasta, fn ($q) => $q->whereDate('fecha', '<=', $hasta))
            ->selectRaw('COALESCE(SUM(subtotal), 0) as base, COALESCE(SUM(total_iva), 0) as iva, COALESCE(SUM(total), 0) as total')
            ->first();

        return view('reportes.ingresos', compact('resumen', 'desde', 'hasta'));
    }

    public function ventasVsEntradas(Request $request): View { abort(501); }
}
