<?php
// app/Http/Controllers/OpinionController.php
namespace App\Http\Controllers;

use App\Models\Opinion;
use App\Models\Producto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class OpinionController extends Controller
{
    public function formulario(Producto $producto): View
    {
        $this->requierePermiso('OPI_PUBLICAR');
        abort_if($producto->estado !== 'activo', 404);

        $opinion = Opinion::where('producto_id', $producto->id)
            ->where('usuario_id', Auth::id())
            ->first();

        return view('opiniones.formulario', compact('producto', 'opinion'));
    }

    public function guardar(Request $request, Producto $producto): RedirectResponse
    {
        $this->requierePermiso('OPI_PUBLICAR');
        abort_if($producto->estado !== 'activo', 404);

        $datos = $request->validate([
            'calificacion' => ['required', 'integer', 'between:1,5'],
            'comentario'   => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        // Límite conocido: updateOrCreate no es atómico (lee, luego inserta
        // o actualiza). Dos envíos casi simultáneos del mismo usuario sobre
        // el mismo producto podrían chocar contra el índice único
        // (producto_id, usuario_id) y terminar en un 500 en vez de un error
        // amable. Aceptado para un formulario de reseña (bajo impacto, el
        // usuario simplemente reintenta); no se agregó manejo especial.
        Opinion::updateOrCreate(
            ['producto_id' => $producto->id, 'usuario_id' => Auth::id()],
            [...$datos, 'estado' => 'activo']
        );

        return redirect()->route('catalogo.show', $producto)->with('exito', 'Tu opinión fue guardada.');
    }

    public function mias(): View
    {
        $this->requierePermiso('OPI_PUBLICAR');

        $opiniones = Opinion::with('producto')
            ->where('usuario_id', Auth::id())
            ->orderByDesc('fecha')
            ->get();

        return view('opiniones.mias', compact('opiniones'));
    }

    public function desactivar(Request $request, Opinion $opinion): RedirectResponse
    {
        $this->autorizarPropietario($opinion->usuario_id, 'OPI_MODERAR');

        $opinion->update(['estado' => 'inactivo']);

        return redirect()->back()->with('exito', 'Opinión desactivada.');
    }

    public function reactivar(Opinion $opinion): RedirectResponse
    {
        $this->requierePermiso('OPI_MODERAR');

        $opinion->update(['estado' => 'activo']);

        return redirect()->back()->with('exito', 'Opinión reactivada.');
    }

    public function moderacion(): View
    {
        $this->requierePermiso('OPI_MODERAR');

        $opiniones = Opinion::with(['producto', 'usuario'])
            ->orderByDesc('fecha')
            ->get();

        return view('opiniones.moderacion', compact('opiniones'));
    }
}
