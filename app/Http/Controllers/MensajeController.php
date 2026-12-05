<?php
// app/Http/Controllers/MensajeController.php
namespace App\Http\Controllers;

use App\Models\Mensaje;
use App\Models\Usuario;
use App\Support\Autorizacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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

    public function conversacion(int $usuarioId): View
    {
        // $usuarioId llega como id (int), no como binding implícito de
        // Eloquent: el binding implícito lanza su propio 404 por su cuenta
        // en cuanto el id no existe, ANTES de que el método del controlador
        // (y por tanto este guard de permiso) llegue a ejecutarse. Resolver
        // el modelo a mano aquí asegura que el 403 por falta de MSG_ATENDER
        // siempre gane, sin importar si el id de destino existe o no. Esta
        // ruta lo necesita porque es la prueba de seguridad obligatoria
        // RN-MSG-003 — no es la convención general del proyecto (otros
        // controladores sí usan binding implícito con el guard después).
        $this->requierePermiso('MSG_ATENDER');

        $usuario = Usuario::find($usuarioId);

        abort_if($usuario === null || ! $usuario->esCliente(), 404);

        Mensaje::where('hilo_usuario_id', $usuario->id)
            ->whereNull('destinatario_id')
            ->where('leido', false)
            ->update(['leido' => true]);

        $mensajes = Mensaje::with('remitente')
            ->where('hilo_usuario_id', $usuario->id)
            ->orderBy('fecha')
            ->get();

        return view('mensajes.conversacion', [
            'mensajes' => $mensajes,
            'accionEnviar' => route('mensajes.enviar'),
            'hiloUsuarioIdParaForm' => $usuario->id,
        ]);
    }

    public function bandeja(): View
    {
        $this->requierePermiso('MSG_ATENDER');

        $conversaciones = DB::select(<<<SQL
            SELECT t.hilo_usuario_id,
                   u.nombre    AS nombre_cliente,
                   t.contenido AS ultimo_mensaje,
                   t.fecha     AS ultima_fecha,
                   (SELECT COUNT(*) FROM mensajes x
                     WHERE x.hilo_usuario_id = t.hilo_usuario_id
                       AND x.destinatario_id IS NULL
                       AND x.leido = false) AS no_leidos
            FROM (
                SELECT m.*,
                       ROW_NUMBER() OVER (PARTITION BY m.hilo_usuario_id
                                          ORDER BY m.fecha DESC, m.id DESC) AS rn
                FROM mensajes m
            ) t
            JOIN usuarios u ON u.id = t.hilo_usuario_id
            WHERE t.rn = 1
            ORDER BY t.fecha DESC
        SQL);

        // DB::select() devuelve stdClass planos, sin los casts de Eloquent:
        // se resuelve aquí para que la vista no tenga que razonar sobre el
        // tipo de este campo.
        foreach ($conversaciones as $conversacion) {
            $conversacion->ultima_fecha = Carbon::parse($conversacion->ultima_fecha);
        }

        return view('mensajes.bandeja', compact('conversaciones'));
    }
}
