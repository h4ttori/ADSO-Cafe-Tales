<?php
// app/Http/Controllers/FacturacionController.php
namespace App\Http\Controllers;

use App\Models\Empresa;
use App\Models\Resolucion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FacturacionController extends Controller
{
    public function empresa(): View
    {
        $this->requierePermiso('EMP_ADMINISTRAR');
        return view('facturacion.empresa', ['empresa' => Empresa::obtener()]);
    }

    public function guardarEmpresa(Request $request): RedirectResponse
    {
        $this->requierePermiso('EMP_ADMINISTRAR');

        $datos = $request->validate([
            'nombre'       => ['required', 'string', 'max:255'],
            'nit'          => ['required', 'string', 'max:30'],
            'direccion'    => ['required', 'string', 'max:255'],
            'telefono'     => ['required', 'string', 'max:20'],
            'correo'       => ['required', 'email', 'max:255'],
            'ciudad'       => ['required', 'string', 'max:100'],
            'departamento' => ['required', 'string', 'max:100'],
        ]);

        $empresa = Empresa::obtener() ?? new Empresa(['fila_unica' => 1]);
        $empresa->fill($datos)->save();

        return redirect()->route('facturacion.empresa')->with('exito', 'Datos de empresa guardados.');
    }

    // resoluciones — se completan en Tarea 3
    public function resoluciones(): View { abort(501); }
    public function crearResolucion(): View { abort(501); }
    public function guardarResolucion(Request $request): RedirectResponse { abort(501); }
    public function toggleEstadoResolucion(Request $request, Resolucion $resolucion): RedirectResponse { abort(501); }
}
