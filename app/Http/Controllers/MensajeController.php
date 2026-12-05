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
    public function enviar(Request $request): RedirectResponse
    {
        $this->requiereAlgunPermiso(['MSG_ESCRIBIR', 'MSG_ATENDER']);

        $datos = $request->validate([
            'contenido' => ['required', 'string', 'max:1000'],
        ]);

        if (trim($datos['contenido']) === '') {
            return back()->withErrors(['contenido' => 'El mensaje no puede estar vacío.'])->withInput();
        }

        // La semilla de roles/permisos no le da MSG_ESCRIBIR y MSG_ATENDER
        // a la vez a ningún rol, así que esta rama es excluyente en la
        // práctica. Si algún día un rol tuviera ambos, aquí se tratará
        // siempre como Cliente — revisar esta función si eso cambia.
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
        $cliente = Usuario::where('id', $hiloUsuarioId)
            ->whereHas('rol', fn ($query) => $query->where('nombre', 'Cliente'))
            ->first();
        abort_if($cliente === null, 422, 'El destinatario debe ser un cliente existente.');

        Mensaje::create([
            'remitente_id' => Auth::id(),
            'destinatario_id' => $cliente->id,
            'hilo_usuario_id' => $cliente->id,
            'contenido' => $datos['contenido'],
        ]);

        return redirect()->route('mensajes.conversacion', $cliente);
    }

    public function miConversacion(): View
    {
        $this->requierePermiso('MSG_ESCRIBIR');

        $hiloUsuarioId = Auth::id();

        Mensaje::where('hilo_usuario_id', $hiloUsuarioId)
            ->where('destinatario_id', $hiloUsuarioId)
            ->where('leido', false)
            ->update(['leido' => true]);

        $mensajes = Mensaje::with('remitente')
            ->where('hilo_usuario_id', $hiloUsuarioId)
            ->orderBy('fecha')
            ->get();

        return view('mensajes.conversacion', [
            'mensajes' => $mensajes,
            'accionEnviar' => route('mensajes.enviar'),
            // El cliente nunca manda hilo_usuario_id en el form (siempre es
            // su propio id en el servidor) — por eso este campo, el que la
            // VISTA usa para decidir si pinta el input oculto, va en null.
            'hiloUsuarioIdParaForm' => null,
        ]);
    }

    public function conversacion(Usuario $usuario): View { abort(501); }

    public function bandeja(): View { abort(501); }
}
