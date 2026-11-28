<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Integración HTTP de CUS-01.
 *
 * Forzamos el driver http para que el contenedor resuelva HttpSiteSensor y
 * Http::fake() sustituye al sensor externo: se prueba la API real sin red.
 */
class ConsultarAforoIntegracionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Sin esto el binding elegiría el sensor simulado y Http::fake() no se usaría.
        config()->set('services.aforo_sensor.driver', 'http');
        config()->set('services.aforo_sensor.base_url', 'https://sensor.test/api');
    }

    public static function nivelesProvider(): array
    {
        // Fronteras inclusivas: 50 sigue en Bajo, 80 sigue en Moderado y 90 ya es Alto.
        return [
            '50% (límite Bajo)' => [50, 'Bajo'],
            '80% (límite Moderado)' => [80, 'Moderado'],
            '90% (Alto)' => [90, 'Alto'],
        ];
    }

    #[DataProvider('nivelesProvider')]
    public function test_api_devuelve_el_nivel_correcto_en_los_limites(int $ocupacion, string $nivelEsperado): void
    {
        // Given: sensor falso con capacidad 100 y la ocupación del caso límite.
        Http::fake([
            '*' => Http::response(['capacidad' => 100, 'ocupacion' => $ocupacion], 200),
        ]);

        // When: se consulta la API con el slug del sitio.
        $respuesta = $this->getJson('/api/sitios/machu-picchu/aforo');

        // Then: el JSON devuelve el slug y clasifica con las reglas 50/80.
        $respuesta->assertOk()
            ->assertExactJson([
                'sitio_id' => 'machu-picchu',
                'nivel_aforo' => $nivelEsperado,
            ]);
    }

    public static function erroresProvider(): array
    {
        // Los tres mensajes literales deben viajar sin alteración desde AforoService.
        return [
            'ocupación superior a la capacidad' => [100, 120, 'Error: La ocupación supera la capacidad máxima.'],
            'ocupación negativa' => [100, -5, 'Error: La ocupación no puede ser negativa.'],
            'capacidad cero' => [0, 10, 'Error: La capacidad máxima debe ser mayor a cero.'],
        ];
    }

    #[DataProvider('erroresProvider')]
    public function test_api_devuelve_422_con_el_mensaje_exacto(int $capacidad, int $ocupacion, string $mensajeEsperado): void
    {
        // Given: el sensor devuelve una lectura inconsistente pero bien formada.
        Http::fake([
            '*' => Http::response(['capacidad' => $capacidad, 'ocupacion' => $ocupacion], 200),
        ]);

        // When: AforoService valida y lanza InvalidArgumentException.
        $respuesta = $this->getJson('/api/sitios/machu-picchu/aforo');

        // Then: el controlador responde 422 con el mensaje exacto.
        $respuesta->assertStatus(422)
            ->assertExactJson(['mensaje' => $mensajeEsperado]);
    }

    public function test_api_devuelve_503_cuando_el_sensor_responde_error(): void
    {
        // Given: el proveedor responde HTTP 500 tras los reintentos.
        Http::fake([
            '*' => Http::response([], 500),
        ]);

        // When: se consulta la API.
        $respuesta = $this->getJson('/api/sitios/machu-picchu/aforo');

        // Then: HttpSiteSensor lanza RuntimeException y la API responde 503.
        $respuesta->assertStatus(503)
            ->assertExactJson(['mensaje' => 'Sensor no disponible.']);
    }

    public function test_api_devuelve_503_cuando_falla_la_conexion(): void
    {
        // Given: se simula una caída de red con ConnectionException.
        Http::fake(fn () => throw new ConnectionException('Sensor sin señal.'));

        // When: se consulta la API.
        $respuesta = $this->getJson('/api/sitios/machu-picchu/aforo');

        // Then: se traduce a RuntimeException y el cuerpo mantiene el mensaje acordado.
        $respuesta->assertStatus(503)
            ->assertExactJson(['mensaje' => 'Sensor no disponible.']);
    }

    public function test_api_devuelve_503_cuando_el_payload_es_invalido(): void
    {
        // Given: falta 'ocupacion' en un HTTP 200.
        Http::fake([
            '*' => Http::response(['capacidad' => 100], 200),
        ]);

        // When: el adaptador valida la forma del payload.
        $respuesta = $this->getJson('/api/sitios/machu-picchu/aforo');

        // Then: se considera sensor no disponible y se responde 503.
        $respuesta->assertStatus(503)
            ->assertExactJson(['mensaje' => 'Sensor no disponible.']);
    }

    public function test_adaptador_http_cachea_la_lectura_y_llama_al_endpoint_previsto(): void
    {
        // Given: una lectura válida; AforoService pedirá capacidad y ocupación.
        Http::fake([
            '*' => Http::response(['capacidad' => 100, 'ocupacion' => 50], 200),
        ]);

        // When: se resuelve el adaptador HTTP desde el contenedor.
        $respuesta = $this->getJson('/api/sitios/machu-picchu/aforo');

        // Then: el nivel es correcto y solo se envió una petición al endpoint previsto.
        $respuesta->assertOk()
            ->assertExactJson([
                'sitio_id' => 'machu-picchu',
                'nivel_aforo' => 'Bajo',
            ]);

        // La caché por petición evita dos llamadas al sensor para una sola consulta.
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $peticion): bool => str_starts_with($peticion->url(), 'https://sensor.test/api')
            && str_ends_with($peticion->url(), '/sensores/machu-picchu/lectura')
            && $peticion->hasHeader('Accept', 'application/json'));
    }
}
