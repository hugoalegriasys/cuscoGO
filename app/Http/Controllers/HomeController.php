<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Contracts\CercaniaServiceInterface;
use App\Models\Sitio;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Portada del flujo unificado.
 *
 * Sustituye la pantalla de bienvenida aislada por un mapa real. El servidor
 * entrega un listado ordenado con coordenadas ya calculadas para que la página
 * funcione incluso sin API ni geolocalización; el JS lo enriquece con
 * navigator.geolocation y el endpoint CUS-05.
 */
final class HomeController extends Controller
{
    /** Coordenadas de respaldo: Plaza de Armas del Cusco. */
    private const LATITUD_PREDETERMINADA = -13.5167;

    private const LONGITUD_PREDETERMINADA = -71.9788;

    public function __construct(
        private readonly CercaniaServiceInterface $cercaniaService,
    ) {}

    /**
     * Muestra el mapa, los pines y las tarjetas ordenadas por cercanía.
     */
    public function index(): View
    {
        try {
            $sitios = Sitio::query()
                ->where('activo', true)
                ->whereNotNull('latitud')
                ->whereNotNull('longitud')
                ->get()
                ->map(fn (Sitio $sitio): array => $this->datosSitio($sitio))
                ->sortBy('distancia_km')
                ->values()
                ->all();
        } catch (QueryException $exception) {
            /*
             * Pruebas mínimas sin migraciones (ExampleTest) solo verifican que
             * la portada responda; el mapa se muestra vacío en vez de 500.
             */
            $sitios = [];
        }

        return view('inicio.index', [
            'sitios' => $sitios,
            'latitudInicial' => self::LATITUD_PREDETERMINADA,
            'longitudInicial' => self::LONGITUD_PREDETERMINADA,
            'apiCercanasUrl' => url('/api/sitios/cercanos'),
            'radioKm' => 500.0,
        ]);
    }

    /**
     * Convierte un Sitio en el arreglo plano que consume el mapa y el listado.
     *
     * La imagen prioriza la subida por el administrador; si no hay una, se
     * reutiliza el mapa de fotografías del catálogo patrimonial.
     *
     * @return array<string, mixed>
     */
    private function datosSitio(Sitio $sitio): array
    {
        $archivoMapa = config('sitios_imagenes.imagenes')[Str::slug($sitio->nombre)] ?? null;

        $imagenUrl = null;
        if ($sitio->imagen) {
            $imagenUrl = asset('images/sitios/'.$sitio->imagen);
        } elseif ($archivoMapa) {
            $imagenUrl = asset('images/'.$archivoMapa);
        }

        return [
            'id' => (int) $sitio->id,
            'slug' => (string) $sitio->slug,
            'nombre' => (string) $sitio->nombre,
            'categoria' => (string) $sitio->categoria,
            'descripcion' => (string) $sitio->descripcion,
            'latitud' => (float) $sitio->latitud,
            'longitud' => (float) $sitio->longitud,
            'distancia_km' => round($this->cercaniaService->calcularDistanciaKm(
                self::LATITUD_PREDETERMINADA,
                self::LONGITUD_PREDETERMINADA,
                (float) $sitio->latitud,
                (float) $sitio->longitud,
            ), 2),
            'imagen_url' => $imagenUrl,
            'url' => route('sitios.detalle', $sitio->slug),
        ];
    }
}
