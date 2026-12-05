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
            if ($e->getCode() === '23000') {
                // Condición de carrera: el índice único uq_solicitud_pendiente
                // chocó pese a la validación previa (dos envíos casi simultáneos).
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

    public function miSolicitud(): View { abort(501); }
    public function revisar(): View { abort(501); }
    public function resolver(Request $request, SolicitudInsignia $solicitud): RedirectResponse { abort(501); }
}
