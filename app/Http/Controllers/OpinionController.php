<?php
// app/Http/Controllers/OpinionController.php
namespace App\Http\Controllers;

use App\Models\Opinion;
use App\Models\Producto;
use App\Support\Autorizacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class OpinionController extends Controller
{
    public function formulario(int $productoId): View
    {
        // zona:cliente también admite Administrador/Vendedor, que no
        // tienen OPI_PUBLICAR: el guard debe correr antes de resolver el
        // producto para que esos roles reciban 403 y no un 404 propio del
        // binding implícito. El 404 por producto inactivo sigue siendo
        // una regla de negocio legítima — se evalúa después, ya con el
        // modelo resuelto.
        $this->requierePermiso('OPI_PUBLICAR');

        $producto = Producto::findOrFail($productoId);
        abort_if($producto->estado !== 'activo', 404);

        $opinion = Opinion::where('producto_id', $producto->id)
            ->where('usuario_id', Auth::id())
            ->first();

        return view('opiniones.formulario', compact('producto', 'opinion'));
    }

    public function guardar(Request $request, int $productoId): RedirectResponse
    {
        // Mismo motivo que en formulario(): el guard de OPI_PUBLICAR debe
        // ganar antes de que exista oportunidad de un 404 por binding
        // implícito; el 404 por producto inactivo es una regla de negocio
        // aparte y se evalúa ya con el modelo resuelto.
        $this->requierePermiso('OPI_PUBLICAR');

        $producto = Producto::findOrFail($productoId);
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

    public function desactivar(Request $request, int $opinionId): RedirectResponse
    {
        // A diferencia de los demás casos, aquí no hay un requierePermiso
        // previo: la autorización ES "soy el dueño O tengo OPI_MODERAR", y
        // lo primero depende del modelo. Esta ruta es zona:cliente, así
        // que cualquier Cliente ajeno (sin OPI_MODERAR) la alcanza — y es
        // justo el caso que la revisión marcó como más expuesto. Buscamos
        // el modelo sin lanzar su propio 404: si no existe, el único
        // motivo por el que alguien sin OPI_MODERAR podría seguir de largo
        // (ser el dueño) es imposible, así que el 403 debe ganar igual que
        // si la opinión existiera y fuera ajena — nunca delatar con un 404
        // si el id es real o no.
        $opinion = Opinion::find($opinionId);

        if ($opinion === null) {
            abort_if(! Autorizacion::tienePermiso('OPI_MODERAR'), 403);
            abort(404);
        }

        $this->autorizarPropietario($opinion->usuario_id, 'OPI_MODERAR');

        $opinion->update(['estado' => 'inactivo']);

        return redirect()->back()->with('exito', 'Opinión desactivada.');
    }

    public function reactivar(int $opinionId): RedirectResponse
    {
        // reactivar sí es un permiso plano (solo Administrador la tiene),
        // así que basta con el orden estándar: guard primero, luego
        // resolver el modelo a mano para que el binding implícito no
        // adelante su propio 404.
        $this->requierePermiso('OPI_MODERAR');

        $opinion = Opinion::findOrFail($opinionId);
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
