<?php

declare(strict_types=1);

namespace App\Http\Controllers\Sitios;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegistrarResenaRequest;
use App\Models\Sitio;
use App\Services\ResenaService;
use Illuminate\Http\RedirectResponse;
use InvalidArgumentException;

/**
 * Publicación de reseñas desde la ficha integral del flujo unificado.
 *
 * Se mantiene separado de ResenaController (CUS-02) para no alterar su ruta
 * numérica pública ni sus pruebas. Aquí el sitio viene del slug y el autor se
 * toma de la sesión: el formulario nunca puede elegir user_id.
 */
final class ResenaSitioController extends Controller
{
    public function __construct(
        private readonly ResenaService $resenaService,
    ) {}

    /**
     * Guarda la reseña y vuelve a la misma ficha con un mensaje flashes.
     */
    public function store(RegistrarResenaRequest $request, Sitio $sitio): RedirectResponse
    {
        $datos = $request->validated();

        try {
            $this->resenaService->registrarResena(
                (int) $sitio->id,
                (int) $datos['calificacion'],
                (string) $datos['comentario'],
                auth()->id(),
            );
        } catch (InvalidArgumentException $exception) {
            return back()->withInput()->withErrors(['comentario' => $exception->getMessage()]);
        }

        return redirect()
            ->route('sitios.detalle', $sitio->slug)
            ->with('estado', 'Tu reseña ya está publicada. ¡Gracias por compartir tu experiencia!');
    }
}
