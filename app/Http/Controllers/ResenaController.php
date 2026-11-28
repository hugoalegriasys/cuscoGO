<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegistrarResenaRequest;
use App\Models\Sitio;
use App\Services\ResenaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

// CUS-04: muestra y registra las reseñas de un sitio turístico.
class ResenaController extends Controller
{
    public function __construct(
        private ResenaService $resenaService
    ) {
    }

    // Muestra las reseñas del sitio, su promedio y el formulario.
    public function index(int $sitioId): View
    {
        $sitio = $this->buscarSitioActivo($sitioId);

        return view('resenas.index', [
            'sitio' => $sitio,
            'resenas' => $this->resenaService->obtenerResenasPorSitio($sitio->id),
            'promedio' => $this->resenaService->calcularPromedioPorSitio($sitio->id),
        ]);
    }

    // Registra una reseña. Solo usa los datos ya validados por RegistrarResenaRequest.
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

    // El sitio debe existir y estar activo; si no, responde 404.
    private function buscarSitioActivo(int $sitioId): Sitio
    {
        $sitio = Sitio::query()->findOrFail($sitioId);
        abort_unless($sitio->activo, 404);

        return $sitio;
    }
}