<?php
// app/Http/Controllers/CatalogoController.php
namespace App\Http\Controllers;

use App\Models\Finca;
use App\Models\Producto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CatalogoController extends Controller
{
    public function index(Request $request): View
    {
        // ?finca= viene de la página de Productores: solo fincas activas.
        $finca = $request->filled('finca')
            ? Finca::where('estado', 'activo')->findOrFail((int) $request->query('finca'))
            : null;

        $promedios = DB::table('opiniones')
            ->where('estado', 'activo')
            ->groupBy('producto_id')
            ->selectRaw('producto_id, AVG(calificacion) as promedio')
            ->pluck('promedio', 'producto_id');

        $productos = Producto::with('etiquetas')
            ->where('estado', 'activo')
            ->when($finca, fn ($consulta) => $consulta->where('finca_id', $finca->id))
            ->orderBy('nombre')
            ->get()
            ->each(fn (Producto $producto) => $producto->promedio = $promedios->get($producto->id));

        return view('catalogo.index', compact('productos', 'finca'));
    }

    public function show(Producto $producto): View
    {
        abort_if($producto->estado !== 'activo', 404);

        $opiniones = DB::table('opiniones')
            ->join('usuarios', 'usuarios.id', '=', 'opiniones.usuario_id')
            ->where('opiniones.producto_id', $producto->id)
            ->where('opiniones.estado', 'activo')
            ->orderByDesc('opiniones.fecha')
            ->select('opiniones.*', 'usuarios.nombre as autor_nombre', 'usuarios.insignia_barista')
            ->get();

        $promedio = DB::table('opiniones')
            ->where('producto_id', $producto->id)
            ->where('estado', 'activo')
            ->avg('calificacion');

        // Sin filtro de estado a propósito: si el usuario ya tiene una fila
        // (activa o desactivada por moderación), debe ver "Editar mi opinión"
        // en vez de "Opinar" — updateOrCreate() reactiva la misma fila al
        // guardar, así que filtrar aquí por 'activo' solo escondería que ya
        // existe una opinión suya, sin cambiar qué fila se actualiza.
        $miOpinion = DB::table('opiniones')
            ->where('producto_id', $producto->id)
            ->where('usuario_id', Auth::id())
            ->first();

        $producto->load(['categoria', 'finca', 'etiquetas']);

        return view('catalogo.ficha', compact('producto', 'opiniones', 'promedio', 'miOpinion'));
    }
}
