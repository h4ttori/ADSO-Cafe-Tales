<?php
// app/Http/Controllers/MensajeController.php
namespace App\Http\Controllers;

use App\Models\Mensaje;
use App\Models\Usuario;
use App\Support\Autorizacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class MensajeController extends Controller
{
    private const ROL_CLIENTE = 3;

    public function enviar(Request $request): RedirectResponse
    {
        $this->requiereAlgunPermiso(['MSG_ESCRIBIR', 'MSG_ATENDER']);

        $datos = $request->validate([
            'contenido' => ['required', 'string', 'max:1000'],
        ]);

        if (trim($datos['contenido']) === '') {
            return back()->withErrors(['contenido' => 'El mensaje no puede estar vacío.'])->withInput();
        }

        if (Autorizacion::tienePermiso('MSG_ESCRIBIR')) {
            Mensaje::create([
                'remitente_id' => Auth::id(),
                'destinatario_id' => null,
                'hilo_usuario_id' => Auth::id(),
                'contenido' => $datos['contenido'],
            ]);

            return redirect()->route('mensajes.mi-conversacion');
        }

        $hiloUsuarioId = (int) $request->input('hilo_usuario_id');
        $cliente = Usuario::where('id', $hiloUsuarioId)->where('rol_id', self::ROL_CLIENTE)->first();
        abort_if($cliente === null, 422, 'El destinatario debe ser un cliente existente.');

        Mensaje::create([
            'remitente_id' => Auth::id(),
            'destinatario_id' => $cliente->id,
            'hilo_usuario_id' => $cliente->id,
            'contenido' => $datos['contenido'],
        ]);

        return redirect()->route('mensajes.conversacion', $cliente);
    }

    public function miConversacion(): View { abort(501); }

    public function conversacion(Usuario $usuario): View { abort(501); }

    public function bandeja(): View { abort(501); }
}
