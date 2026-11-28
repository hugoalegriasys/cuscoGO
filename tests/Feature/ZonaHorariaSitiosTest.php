<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Contracts\DisponibilidadServiceInterface;
use App\Models\SitioPatrimonial;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Pruebas de la zona horaria usada por el catálogo de sitios (CUS-03).
 *
 * Given / When / Then: se fija un instante UTC conocido, se evalúa un sitio
 * sin hora explícita y se comprueba que la app reporta la hora de Cusco.
 */
class ZonaHorariaSitiosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->autenticarComoAdmin();

        // El layout del catálogo carga los assets compilados con Vite.
        $this->withoutVite();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * Given: la aplicación está configurada en America/Lima y son las 17:00 UTC.
     * When: se evalúa un sitio sin enviar una hora manual.
     * Then: horaActual es 12:00 (UTC-5), en formato de 24 horas.
     * Importancia: "Consultado a las" debe coincidir con la hora local del Cusco.
     */
    #[Test]
    public function la_evaluacion_sin_hora_explicita_usa_la_zona_de_lima(): void
    {
        // Given: instante fijo 17:00 UTC => 12:00 en Cusco.
        Carbon::setTestNow(Carbon::parse('2026-11-28 17:00:00', 'UTC'));
        $sitio = SitioPatrimonial::factory()->create([
            'nombre' => 'Qorikancha',
            'hora_apertura' => '00:00',
            'hora_cierre' => '23:59',
        ]);

        // When: el servicio calcula el estado sin recibir horaActual.
        $estado = app(DisponibilidadServiceInterface::class)
            ->evaluarEstadoOperatividad($sitio);

        // Then: se guarda la hora local de Cusco, no la UTC.
        $this->assertSame('America/Lima', config('app.timezone'));
        $this->assertSame('12:00', $estado->horaActual);
    }

    /**
     * Given: son las 17:00 UTC y el catálogo tiene un sitio registrado.
     * When: se solicita GET /sitios.
     * Then: el reloj del listado muestra 12:00 en formato de 24 horas.
     * Importancia: evita que el encabezado y el widget "Verificar estado" discrepen.
     */
    #[Test]
    public function el_listado_muestra_la_hora_local_del_cusco(): void
    {
        // Given: instante fijo y un sitio en el catálogo.
        Carbon::setTestNow(Carbon::parse('2026-11-28 17:00:00', 'UTC'));
        SitioPatrimonial::factory()->create(['nombre' => 'Machu Picchu']);

        // When: se abre el listado de sitios.
        $respuesta = $this->get(route('sitios.index'));

        // Then: la hora renderizada corresponde a America/Lima.
        $respuesta->assertOk();
        $respuesta->assertSee('12:00');
    }
}
