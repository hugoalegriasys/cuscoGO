<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Contracts\DisponibilidadServiceInterface;
use App\Models\Sitio;
use App\Models\SitioPatrimonial;
use App\Services\ResenaService;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Ficha integral de un sitio operativo (CUS-01 + CUS-02 + CUS-04 + CUS-05/06).
 *
 * Toda la información del viajero se concentra en una sola URL pública. Los
 * datos dinámicos (aforo, transporte, reseñas) se pintan con datos del
 * servidor y se refrescan desde JS sin sacar al usuario de la ficha.
 */
final class SitioDetalleController extends Controller
{
    /** Nombres ISO 8601 usados por la tabla horarios_atencion (1 = lunes). */
    private const DIAS = [
        1 => 'Lunes',
        2 => 'Martes',
        3 => 'Miércoles',
        4 => 'Jueves',
        5 => 'Viernes',
        6 => 'Sábado',
        7 => 'Domingo',
    ];

    public function __construct(
        private readonly DisponibilidadServiceInterface $disponibilidadService,
        private readonly ResenaService $resenaService,
    ) {}

    /**
     * Muestra descripción, historia, horarios, aforo, transporte y reseñas.
     */
    public function show(Sitio $sitio): View
    {
        $horarios = $sitio->horarios()->orderBy('dia_semana')->get();
        $horarioHoy = $horarios->firstWhere('dia_semana', now()->isoWeekday());
        $apertura = $horarioHoy?->apertura ?? '09:00';
        $cierre = $horarioHoy?->cierre ?? '17:00';

        /*
         * Reutilizamos CUS-04 sin tocar su contrato: creamos un objeto en
         * memoria con el horario vigente del sitio y delegamos el cálculo al
         * DisponibilidadService, que sigue esperando un SitioPatrimonial.
         */
        $patrimonialTemporal = new SitioPatrimonial([
            'nombre' => $sitio->nombre,
            'hora_apertura' => $apertura,
            'hora_cierre' => $cierre,
            'activo' => $sitio->activo,
        ]);
        $estadoHoy = $this->disponibilidadService->evaluarEstadoOperatividad($patrimonialTemporal);

        $horariosPorDia = $horarios->map(fn ($horario): array => [
            'dia' => self::DIAS[(int) $horario->dia_semana] ?? (string) $horario->dia_semana,
            'apertura' => (string) $horario->apertura,
            'cierre' => (string) $horario->cierre,
            'activo' => (bool) $horario->activo,
            'es_hoy' => (int) $horario->dia_semana === now()->isoWeekday(),
        ])->all();

        $archivoMapa = config('sitios_imagenes.imagenes')[Str::slug($sitio->nombre)] ?? null;
        $imagenUrl = $sitio->imagen
            ? asset('images/sitios/'.$sitio->imagen)
            : ($archivoMapa ? asset('images/'.$archivoMapa) : null);

        return view('sitios.detalle', [
            'sitio' => $sitio,
            'imagenUrl' => $imagenUrl,
            'estadoHoy' => $estadoHoy,
            'horariosPorDia' => $horariosPorDia,
            'resenas' => $this->resenaService->obtenerResenasPorSitio((int) $sitio->id),
            'promedioResenas' => $this->resenaService->calcularPromedioPorSitio((int) $sitio->id),
            'urlAforo' => url('/api/sitios/'.$sitio->slug.'/aforo'),
            'urlAforoDetalle' => url('/api/sitios/'.$sitio->slug.'/aforo-detalle'),
            'urlTransporte' => url('/api/sitios/'.$sitio->slug.'/transporte-desde'),
            'urlResenas' => route('sitios.resenas.store', $sitio->slug),
        ]);
    }
}
