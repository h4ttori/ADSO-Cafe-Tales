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

    public function masVendidos(Request $request): View { abort(501); }
    public function ventasPorVendedor(Request $request): View { abort(501); }
    public function ingresos(Request $request): View { abort(501); }
    public function ventasVsEntradas(Request $request): View { abort(501); }
}
