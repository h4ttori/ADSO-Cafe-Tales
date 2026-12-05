<?php
// app/Http/Controllers/InsigniaController.php
namespace App\Http\Controllers;

use App\Models\SolicitudInsignia;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InsigniaController extends Controller
{
    public function solicitar(): View|RedirectResponse
    {
        $this->requierePermiso('INS_SOLICITAR');

        if ($this->yaNoPuedeSolicitar()) {
            return redirect()->route('insignia.mi-solicitud')
                ->with('error', 'Ya tienes una solicitud pendiente o ya cuentas con la insignia de barista.');
        }

        return view('insignia.solicitar');
    }

    public function enviar(Request $request): RedirectResponse
    {
        $this->requierePermiso('INS_SOLICITAR');

        if ($this->yaNoPuedeSolicitar()) {
            return redirect()->route('insignia.mi-solicitud')
                ->with('error', 'Ya tienes una solicitud pendiente o ya cuentas con la insignia de barista.');
        }

        $datos = $request->validate([
            'motivo' => ['required', 'string', 'min:20', 'max:1000'],
        ]);

        try {
            SolicitudInsignia::create([
                'usuario_id' => Auth::id(),
                'motivo' => $datos['motivo'],
                'estado' => 'pendiente',
            ]);
        } catch (QueryException $e) {
            // SQLSTATE 23000 cubre cualquier violación de integridad (única,
            // FK, CHECK), no solo la de uq_solicitud_pendiente. Aquí es seguro
            // asumir que es esa, porque este INSERT es la única escritura del
            // método y ningún otro constraint de la tabla puede dispararse
            // con estos datos (usuario_id es el de la sesión, estado siempre
            // 'pendiente'). OJO al reusar este patrón en resolver() (Tarea 4):
            // ese UPDATE sí puede chocar con otros CHECK (ck_solicitudes_resuelta)
            // y un catch tan amplio ahí mostraría el mensaje equivocado.
            if ($e->getCode() === '23000') {
                return redirect()->route('insignia.mi-solicitud')
                    ->with('error', 'Ya tienes una solicitud pendiente o ya cuentas con la insignia de barista.');
            }
            throw $e;
        }

        return redirect()->route('insignia.mi-solicitud')->with('exito', 'Tu solicitud fue enviada.');
    }

    private function yaNoPuedeSolicitar(): bool
    {
        $tieneInsignia = (bool) DB::table('usuarios')->where('id', Auth::id())->value('insignia_barista');
        $tienePendiente = SolicitudInsignia::where('usuario_id', Auth::id())
            ->where('estado', 'pendiente')
            ->exists();

        return $tieneInsignia || $tienePendiente;
    }

    public function miSolicitud(): View
    {
        $this->requierePermiso('INS_SOLICITAR');

        $solicitudes = SolicitudInsignia::where('usuario_id', Auth::id())
            ->orderByDesc('fecha_solicitud')
            ->get();

        return view('insignia.mi-solicitud', compact('solicitudes'));
    }

    public function revisar(): View
    {
        $this->requierePermiso('INS_APROBAR');

        $solicitudes = SolicitudInsignia::with('usuario')
            ->where('estado', 'pendiente')
            ->orderBy('fecha_solicitud')
            ->get();

        return view('insignia.revisar', compact('solicitudes'));
    }

    public function resolver(Request $request, int $solicitudId): RedirectResponse
    {
        // Ruta zona:cliente: cualquier Cliente la alcanza, no solo
        // Administrador. El binding implícito de {solicitud} lanzaría su
        // propio 404 antes de que INS_APROBAR corra, dejando que un
        // Cliente sin el permiso distinga "no existe" de "existe pero no
        // puedo" — exactamente el oráculo que esta ronda de fixes cierra.
        // Se resuelve el id a mano, después del guard.
        $this->requierePermiso('INS_APROBAR');

        $solicitud = SolicitudInsignia::findOrFail($solicitudId);

        $datos = $request->validate([
            'accion' => ['required', 'in:aprobar,rechazar'],
            'observacion' => ['nullable', 'string', 'max:500'],
        ]);

        $nuevoEstado = $datos['accion'] === 'aprobar' ? 'aprobada' : 'rechazada';

        DB::transaction(function () use ($solicitud, $nuevoEstado, $datos) {
            // UPDATE condicionado a estado='pendiente' (no $solicitud->update())
            // para detectar si otro admin ya la resolvió entre la resolución de
            // $solicitud más arriba y este punto: si afecta 0 filas, la solicitud
            // ya no está pendiente.
            $filasActualizadas = SolicitudInsignia::where('id', $solicitud->id)
                ->where('estado', 'pendiente')
                ->update([
                    'estado' => $nuevoEstado,
                    'revisado_por' => Auth::id(),
                    'fecha_resolucion' => now(),
                    'observacion' => $datos['observacion'] ?? null,
                ]);

            abort_if($filasActualizadas === 0, 422, 'Esta solicitud ya fue resuelta por otro administrador.');

            if ($nuevoEstado === 'aprobada') {
                DB::table('usuarios')->where('id', $solicitud->usuario_id)->update(['insignia_barista' => true]);
            }
        });

        return redirect()->route('insignia.revisar')->with('exito', 'Solicitud resuelta.');
    }
}
