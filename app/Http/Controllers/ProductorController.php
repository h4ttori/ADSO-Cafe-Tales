<?php
// app/Http/Controllers/ProductorController.php
namespace App\Http\Controllers;

use App\Models\Finca;
use Illuminate\View\View;

class ProductorController extends Controller
{
    /** Fincas activas con al menos un café activo en el catálogo. */
    public function index(): View
    {
        $soloActivos = fn ($consulta) => $consulta->where('estado', 'activo');

        $fincas = Finca::with('vendedor')
            ->where('estado', 'activo')
            ->whereHas('productos', $soloActivos)
            ->withCount(['productos as cafes_activos' => $soloActivos])
            ->orderBy('nombre')
            ->get();

        return view('productores.index', compact('fincas'));
    }
}
