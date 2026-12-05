<?php
// app/Http/Controllers/FacturacionController.php
namespace App\Http\Controllers;

use App\Models\Empresa;
use App\Models\Resolucion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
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

    public function resoluciones(): View
    {
        $this->requierePermiso('RES_ADMINISTRAR');
        $resoluciones = Resolucion::where('vendedor_id', Auth::id())
            ->orderByDesc('id')
            ->get();
        return view('facturacion.resoluciones.index', compact('resoluciones'));
    }

    public function crearResolucion(): View
    {
        $this->requierePermiso('RES_ADMINISTRAR');
        return view('facturacion.resoluciones.crear');
    }

    public function guardarResolucion(Request $request): RedirectResponse
    {
        $this->requierePermiso('RES_ADMINISTRAR');

        $datos = $request->validate([
            'numero'      => ['required', 'string', 'max:30', 'unique:resoluciones_facturacion,numero'],
            'prefijo'     => [
                'required',
                'string',
                'max:10',
                Rule::unique('resoluciones_facturacion', 'prefijo')->where('vendedor_id', Auth::id()),
            ],
            'rango_desde' => ['required', 'integer', 'min:1'],
            'rango_hasta' => ['required', 'integer', 'min:1', 'gte:rango_desde'],
            'fecha_desde' => ['required', 'date'],
            'fecha_hasta' => ['required', 'date', 'after_or_equal:fecha_desde'],
        ]);

        Resolucion::create([
            ...$datos,
            'vendedor_id'        => Auth::id(),
            'consecutivo_actual' => $datos['rango_desde'] - 1,
            'estado'             => 'activa',
        ]);

        return redirect()->route('facturacion.resoluciones.index')
            ->with('exito', 'Resolución creada.');
    }

    public function toggleEstadoResolucion(Request $request, int $resolucionId): RedirectResponse
    {
        // RES_ADMINISTRAR primero (el binding implícito de {resolucion}
        // 404earía antes de que corra). La resolución se resuelve con
        // resolverPropietario() en vez de findOrFail directo: un Vendedor
        // con RES_ADMINISTRAR pero sin EMP_ADMINISTRAR que pide un id
        // ajeno o inexistente debe recibir 403 en ambos casos.
        $this->requierePermiso('RES_ADMINISTRAR');

        $resolucion = $this->resolverPropietario(Resolucion::class, $resolucionId, 'vendedor_id', 'EMP_ADMINISTRAR');

        $resolucion->estado = $resolucion->estado === 'activa' ? 'inactiva' : 'activa';
        $resolucion->save();

        return redirect()->route('facturacion.resoluciones.index')
            ->with('exito', 'Estado de resolución actualizado.');
    }
}
