<?php
// app/Http/Controllers/OpinionController.php
namespace App\Http\Controllers;

use App\Models\Opinion;
use App\Models\Producto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OpinionController extends Controller
{
    public function formulario(Producto $producto): View
    {
        $this->requierePermiso('OPI_PUBLICAR');
        abort_if($producto->estado !== 'activo', 404);
        abort(501); // cuerpo real (vista con el formulario) en la Tarea 3
    }

    public function guardar(Request $request, Producto $producto): RedirectResponse { abort(501); }
    public function mias(): View { abort(501); }
    public function desactivar(Request $request, Opinion $opinion): RedirectResponse { abort(501); }
    public function moderacion(): View { abort(501); }
}
