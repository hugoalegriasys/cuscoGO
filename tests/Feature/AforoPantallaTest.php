<?php

declare(strict_types=1);

namespace Tests\Feature;

use Database\Seeders\SitioSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Verifica que la vista de CUS-01 renderiza y expone los mismos data-cy que Cypress.
 */
class AforoPantallaTest extends TestCase
{
    use RefreshDatabase;

    public function test_pantalla_aforo_responde_200_y_contiene_los_selectores(): void
    {
        // Given: base sembrada con sitios activos, incluido machu-picchu.
        $this->seed(SitioSeeder::class);

        // When: se abre la pantalla pública.
        $respuesta = $this->get('/aforo');

        // Then: renderiza correctamente y expone los siete selectores acordados.
        $respuesta->assertOk();

        foreach ([
            'aforo-form',
            'aforo-sitio-select',
            'aforo-consultar-btn',
            'aforo-estado',
            'aforo-resultado',
            'aforo-nivel',
            'aforo-detalle',
        ] as $selector) {
            // El segundo argumento en false compara HTML literal, sin escapar comillas.
            $respuesta->assertSee('data-cy="'.$selector.'"', false);
        }

        // El slug se usa como value y el texto inicial guía al usuario sin seleccionar sitio.
        $respuesta->assertSee('value="machu-picchu"', false);
        $respuesta->assertSee('Selecciona un sitio para consultar el aforo.');
    }
}
