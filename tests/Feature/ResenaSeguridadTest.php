<?php

namespace Tests\Feature;

use App\Models\Resena;
use App\Models\Sitio;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Pruebas de seguridad de CUS-02 (Registrar reseña).
 * CS-01: manipulación de datos enviados al servidor.
 * CS-02: XSS almacenado en el comentario.
 */
class ResenaSeguridadTest extends TestCase
{
    use RefreshDatabase;

    private function urlResenas(int $sitioId): string
    {
        return route('resenas.store', $sitioId);
    }

    // ===================== CS-01: manipulación de datos =====================

    /**
     * Given: un sitio activo y datos válidos (calificación 4, comentario con texto).
     * When: se envía la reseña.
     * Then: se guarda y redirige a la página de reseñas del sitio (caso de control).
     */
    public function test_cs01_control_registra_una_resena_valida(): void
    {
        // Given
        $sitio = Sitio::factory()->create();

        // When
        $respuesta = $this->post($this->urlResenas($sitio->id), [
            'calificacion' => '4',
            'comentario' => 'Muy buen lugar',
        ]);

        // Then
        $respuesta->assertRedirect(route('resenas.index', $sitio->id));
        $this->assertDatabaseHas('resenas', [
            'sitio_id' => $sitio->id,
            'calificacion' => 4,
            'comentario' => 'Muy buen lugar',
        ]);
    }

    public static function calificacionesManipuladas(): array
    {
        return [
            'decimal 4.5 (antes se guardaba como 4)' => ['4.5'],
            'mayor al máximo (10)' => ['10'],
            'cero' => ['0'],
            'negativo (-1)' => ['-1'],
            'texto (cinco)' => ['cinco'],
            'vacía' => [''],
        ];
    }

    /**
     * Given: un sitio activo y una calificación manipulada enviada sin usar el formulario.
     * When: se envía la reseña directamente al servidor.
     * Then: se rechaza con error en "calificacion" y no se guarda ninguna reseña.
     */
    #[DataProvider('calificacionesManipuladas')]
    public function test_cs01_rechaza_calificacion_manipulada(string $calificacion): void
    {
        // Given
        $sitio = Sitio::factory()->create();

        // When
        $respuesta = $this->post($this->urlResenas($sitio->id), [
            'calificacion' => $calificacion,
            'comentario' => 'Buen lugar',
        ]);

        // Then
        $respuesta->assertSessionHasErrors('calificacion');
        $this->assertDatabaseCount('resenas', 0);
    }

    /**
     * Given: un sitio que no existe (id 999999).
     * When: se envía una reseña válida a ese sitio.
     * Then: responde 404 y no se guarda nada.
     */
    public function test_cs01_rechaza_resena_para_sitio_inexistente(): void
    {
        // When
        $respuesta = $this->post($this->urlResenas(999999), [
            'calificacion' => '5',
            'comentario' => 'Excelente lugar',
        ]);

        // Then
        $respuesta->assertNotFound();
        $this->assertDatabaseCount('resenas', 0);
    }

    /**
     * Given: un sitio inactivo.
     * When: se envía una reseña válida a ese sitio.
     * Then: responde 404 y no se guarda nada.
     */
    public function test_cs01_rechaza_resena_para_sitio_inactivo(): void
    {
        // Given
        $sitio = Sitio::factory()->inactivo()->create();

        // When
        $respuesta = $this->post($this->urlResenas($sitio->id), [
            'calificacion' => '5',
            'comentario' => 'Excelente lugar',
        ]);

        // Then
        $respuesta->assertNotFound();
        $this->assertDatabaseCount('resenas', 0);
    }

    /**
     * Given: dos sitios, A y B.
     * When: se envía una reseña al sitio A agregando sitio_id de B en los datos.
     * Then: la reseña queda en el sitio A; el campo agregado se ignora.
     */
    public function test_cs01_ignora_sitio_id_enviado_por_el_cliente(): void
    {
        // Given
        $sitioA = Sitio::factory()->create();
        $sitioB = Sitio::factory()->create();

        // When
        $this->post($this->urlResenas($sitioA->id), [
            'calificacion' => '3',
            'comentario' => 'Normal',
            'sitio_id' => $sitioB->id,
        ]);

        // Then
        $this->assertDatabaseHas('resenas', ['sitio_id' => $sitioA->id, 'comentario' => 'Normal']);
        $this->assertDatabaseMissing('resenas', ['sitio_id' => $sitioB->id]);
    }

    /**
     * Given: un comentario de 501 caracteres.
     * When: se envía la reseña.
     * Then: se rechaza con error en "comentario" y no se guarda.
     */
    public function test_cs01_rechaza_comentario_mayor_a_500_caracteres(): void
    {
        // Given
        $sitio = Sitio::factory()->create();

        // When
        $respuesta = $this->post($this->urlResenas($sitio->id), [
            'calificacion' => '4',
            'comentario' => str_repeat('a', 501),
        ]);

        // Then
        $respuesta->assertSessionHasErrors('comentario');
        $this->assertDatabaseCount('resenas', 0);
    }

    /**
     * Given: un usuario que publica 10 reseñas válidas en menos de un minuto.
     * When: intenta publicar la número 11.
     * Then: el servidor responde 429 (demasiadas solicitudes) y solo hay 10 reseñas.
     */
    public function test_cs01_limita_a_10_envios_por_minuto(): void
    {
        // Given
        $sitio = Sitio::factory()->create();
        $datos = ['calificacion' => '5', 'comentario' => 'Spam'];

        for ($i = 0; $i < 10; $i++) {
            $this->post($this->urlResenas($sitio->id), $datos)->assertRedirect();
        }

        // When
        $respuesta = $this->post($this->urlResenas($sitio->id), $datos);

        // Then
        $respuesta->assertStatus(429);
        $this->assertDatabaseCount('resenas', 10);
    }

    // ======================== CS-02: XSS almacenado ========================

    /**
     * Given: un comentario que contiene una etiqueta <script>.
     * When: se envía la reseña.
     * Then: se guarda el texto tal cual, sin modificarlo.
     */
    public function test_cs02_guarda_el_comentario_con_script_como_texto(): void
    {
        // Given
        $sitio = Sitio::factory()->create();
        $comentario = "<script>alert('xss')</script>Muy bonito";

        // When
        $this->post($this->urlResenas($sitio->id), [
            'calificacion' => '4',
            'comentario' => $comentario,
        ]);

        // Then
        $this->assertDatabaseHas('resenas', ['sitio_id' => $sitio->id, 'comentario' => $comentario]);
    }

    /**
     * Given: reseñas guardadas con <script> y con <img onerror>.
     * When: se abre la página de reseñas del sitio.
     * Then: el HTML se muestra escapado (como texto) y nunca como etiqueta ejecutable.
     */
    public function test_cs02_la_pagina_escapa_el_html_del_comentario(): void
    {
        // Given
        $sitio = Sitio::factory()->create();
        Resena::query()->create([
            'sitio_id' => $sitio->id,
            'calificacion' => 4,
            'comentario' => "<script>alert('xss')</script>Muy bonito",
        ]);
        Resena::query()->create([
            'sitio_id' => $sitio->id,
            'calificacion' => 3,
            'comentario' => '<img src=x onerror=alert(1)>',
        ]);

        // When
        $respuesta = $this->get(route('resenas.index', $sitio->id));

        // Then
        $respuesta->assertOk();
        $respuesta->assertDontSee("<script>alert('xss')</script>", false);
        $respuesta->assertSee('&lt;script&gt;alert(&#039;xss&#039;)&lt;/script&gt;Muy bonito', false);
        $respuesta->assertDontSee('<img src=x onerror=alert(1)>', false);
        $respuesta->assertSee('&lt;img src=x onerror=alert(1)&gt;', false);
    }
}
