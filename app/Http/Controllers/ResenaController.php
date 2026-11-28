<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegistrarResenaRequest;
use App\Models\Sitio;
use App\Services\ResenaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * HTTP de CUS-02: consulta y registro de reseñas de un sitio turístico.
 *
 * El controlador solo traduce la petición HTTP; las reglas de negocio viven en
 * ResenaService y el acceso a datos en el contrato ResenaRepository.
 */
class ResenaController extends Controller
{
    /**
     * Inyección del servicio de dominio (sin acceder a Eloquent directamente).
     */
    public function __construct(
        private ResenaService $resenaService
    ) {
    }

    /**
     * GET /sitios/{sitioId}/resenas: consulta de lectura.
     *
     * El promedio se calcula SOLO para el sitio de la URL (no el global) y se
     * redondea a un decimal en el servicio; sin reseñas devuelve 0.0.
     *
     * @throws \Symfony\Component\HttpKernel\Exception\NotFoundHttpException si el sitio no existe o está inactivo
     */
    public function index(int $sitioId): View
    {
        $sitio = $this->buscarSitioActivo($sitioId);

        return view('resenas.index', [
            'sitio' => $sitio,
            'resenas' => $this->resenaService->obtenerResenasPorSitio($sitio->id),
            'promedio' => $this->resenaService->calcularPromedioPorSitio($sitio->id),
        ]);
    }

    /**
     * POST /sitios/{sitioId}/resenas: registro de una reseña.
     *
     * Cadena de defensa antes de llegar aquí (sentido de la petición):
     *  1. middleware global CabecerasSeguridad envuelve toda la respuesta.
     *  2. middleware 'web': CSRF (sin token @csrf → 419).
     *  3. middleware 'throttle:10,1': 11.º envío en un minuto → 429.
     *  4. RegistrarResenaRequest: calificación 1..5 y comentario <= 500 (422).
     * CabecerasSeguridad aplica sus cabeceras al final, también en 419/422/429.
     *
     * validated() devuelve únicamente los campos declarados en las reglas, por
     * lo que un sitio_id inyectado por el cliente se ignora: el sitio siempre
     * se toma del segmento de la URL. Después se redirige con un mensaje de
     * éxito en sesión (PRG: Post/Redirect/Get, evita reenvíos por refresh).
     *
     * @throws \Symfony\Component\HttpKernel\Exception\NotFoundHttpException si el sitio no existe o está inactivo
     */
    public function store(RegistrarResenaRequest $request, int $sitioId): RedirectResponse
    {
        $sitio = $this->buscarSitioActivo($sitioId);
        $datos = $request->validated();

        $this->resenaService->registrarResena(
            $sitio->id,
            (int) $datos['calificacion'],
            $datos['comentario']
        );

        return redirect()
            ->route('resenas.index', $sitio->id)
            ->with('exito', 'Reseña registrada correctamente.');
    }

    /**
     * El sitio debe existir y estar activo; si no, responde 404.
     *
     * findOrFail() evita escribir reseñas huérfanas; abort_unless() impide
     * publicar en sitios dados de baja (CS-01).
     */
    private function buscarSitioActivo(int $sitioId): Sitio
    {
        $sitio = Sitio::query()->findOrFail($sitioId);
        abort_unless($sitio->activo, 404);

        return $sitio;
    }
}
