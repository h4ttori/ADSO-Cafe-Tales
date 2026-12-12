<?php
// app/Http/Controllers/ContactoController.php
namespace App\Http\Controllers;

use App\Models\Contacto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ContactoController extends Controller
{
    private const MENSAJE_EXITO = '¡Gracias por escribirnos! Te responderemos pronto.';

    public function formulario(): View
    {
        return view('contacto.formulario', ['tipos' => Contacto::TIPOS]);
    }

    public function enviar(Request $request): RedirectResponse
    {
        // Campo trampa: invisible para personas, los bots suelen llenarlo.
        // Se responde igual que un envío real para no darles pistas.
        if (filled($request->input('sitio_web'))) {
            return redirect()->route('contacto.formulario')->with('exito', self::MENSAJE_EXITO);
        }

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'tipo' => ['required', Rule::in(array_keys(Contacto::TIPOS))],
            'mensaje' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        Contacto::create($datos + ['estado' => 'pendiente']);

        return redirect()->route('contacto.formulario')->with('exito', self::MENSAJE_EXITO);
    }

    public function bandeja(Request $request): View
    {
        $this->requierePermiso('CON_ATENDER');

        $estado = $request->query('estado');

        $contactos = Contacto::with('atendidoPor')
            ->when(in_array($estado, ['pendiente', 'atendido'], true), fn ($q) => $q->where('estado', $estado))
            ->orderByRaw("estado = 'atendido'")
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('contacto.bandeja', compact('contactos', 'estado'));
    }

    public function atender(Contacto $contacto): RedirectResponse
    {
        $this->requierePermiso('CON_ATENDER');

        if ($contacto->estado === 'pendiente') {
            $contacto->update([
                'estado' => 'atendido',
                'atendido_por' => Auth::id(),
                'atendido_en' => now(),
            ]);
        }

        return redirect()->route('contactos.bandeja')
            ->with('exito', "El mensaje de {$contacto->nombre} quedó como atendido.");
    }
}
