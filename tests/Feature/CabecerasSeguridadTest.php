<?php

namespace Tests\Feature;

use App\Models\Sitio;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// CUS-02: verifica la corrección de los hallazgos de OWASP ZAP (cabeceras de seguridad).
class CabecerasSeguridadTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Given: un sitio activo con su página de reseñas.
     * When: se abre la página.
     * Then: la respuesta incluye las cabeceras de seguridad.
     */
    public function test_la_pagina_de_resenas_envia_cabeceras_de_seguridad(): void
    {
        // Given
        $sitio = Sitio::factory()->create();

        // When
        $respuesta = $this->get(route('resenas.index', $sitio->id));

        // Then
        $respuesta->assertOk();
        $respuesta->assertHeader('X-Frame-Options', 'DENY');
        $respuesta->assertHeader('X-Content-Type-Options', 'nosniff');
        $respuesta->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertStringContainsString("frame-ancestors 'none'", $respuesta->headers->get('Content-Security-Policy'));
        $respuesta->assertHeaderMissing('X-Powered-By');
    }

    /**
     * Given: la ruta de salud de la aplicación (/up).
     * When: se consulta.
     * Then: también envía las cabeceras, porque se aplican a todo el sitio.
     */
    public function test_las_cabeceras_se_aplican_a_todo_el_sitio(): void
    {
        // When
        $respuesta = $this->get('/up');

        // Then
        $respuesta->assertHeader('X-Frame-Options', 'DENY');
        $respuesta->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertNotNull($respuesta->headers->get('Content-Security-Policy'));
    }

    /**
     * Given: la portada del flujo unificado usa Leaflet y teselas externas.
     * When: se abre la portada.
     * Then: el CSP permite los recursos del mapa y el contenedor tiene altura.
     */
    public function test_la_portada_permite_cargar_leaflet_y_teselas_del_mapa(): void
    {
        // When
        $respuesta = $this->get(route('inicio'));
        $csp = (string) $respuesta->headers->get('Content-Security-Policy');

        // Then
        $respuesta->assertOk();
        $this->assertStringContainsString('https://unpkg.com', $csp);
        $this->assertStringContainsString("img-src 'self' data: https:", $csp);
        $this->assertStringContainsString('https://router.project-osrm.org', $csp);
        $respuesta->assertSee('h-[26rem]', false);
    }
}
