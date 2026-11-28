<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Sitio;
use App\Models\SitioPatrimonial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Pruebas de la relación entre fotografías y sitios patrimoniales (CUS-03).
 *
 * Cada caso sigue el estilo Given / When / Then usado en el resto de la suite:
 * se prepara un catálogo mínimo, se pide una página real y se comprueba el HTML.
 */
class SitiosImagenesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // El layout del catálogo carga los assets compilados con Vite.
        $this->withoutVite();
    }

    /**
     * Given: existen sitios arqueológicos y museos con fotografía propia.
     * When: se solicita GET /sitios.
     * Then: cada tarjeta referencia la imagen correcta de public/images.
     * Importancia: evita que una foto quede asociada al sitio equivocado.
     */
    #[Test]
    public function el_listado_muestra_la_imagen_correspondiente_a_cada_sitio(): void
    {
        $this->autenticarComoAdmin();

        // Given: tres sitios con nombres que tienen imagen asignada en el mapa.
        SitioPatrimonial::factory()->create(['nombre' => 'Machu Picchu']);
        SitioPatrimonial::factory()->create(['nombre' => 'Qorikancha']);
        SitioPatrimonial::factory()->create(['nombre' => 'Museo Inka']);

        // When: se abre el catálogo de sitios patrimoniales.
        $respuesta = $this->get(route('sitios.index'));

        // Then: el HTML contiene la ruta de cada fotografía correcta.
        $respuesta->assertOk();
        $respuesta->assertSee('images/machu-picchu-3.jpg');
        $respuesta->assertSee('images/Qoricancha.jpg');
        $respuesta->assertSee('images/entrada-museo-inka-cusco-sm.jpg');
    }

    /**
     * Given: existen sitios arqueológicos con nombres parecidos o acentuados.
     * When: se solicita GET /sitios.
     * Then: se usan sus imágenes exactas sin confundir Q'enqo con Puka Pukara ni Tipón con Pisac.
     * Importancia: comprueba que el mapa distingue nombres similares del Valle Sagrado.
     */
    #[Test]
    public function el_listado_distingue_imagenes_de_sitios_con_nombres_parecidos(): void
    {
        $this->autenticarComoAdmin();

        // Given: cuatro sitios del entorno de Cusco con imagen propia.
        SitioPatrimonial::factory()->create(['nombre' => "Q'enqo"]);
        SitioPatrimonial::factory()->create(['nombre' => 'Puka Pukara']);
        SitioPatrimonial::factory()->create(['nombre' => 'Tipón']);
        SitioPatrimonial::factory()->create(['nombre' => 'Pisac']);

        // When: se abre el catálogo.
        $respuesta = $this->get(route('sitios.index'));

        // Then: cada nombre conserva su fotografía asociada.
        $respuesta->assertOk();
        $respuesta->assertSee('images/complejo-arqueologico-qenqo_portada.jpg');
        $respuesta->assertSee('images/puca-pucara-full.jpg');
        $respuesta->assertSee('images/Tipon.jpg');
        $respuesta->assertSee('images/15-Pisac-nX-2.jpg');
    }

    /**
     * Given: Ollantaytambo tiene su propia fotografía en public/images.
     * When: se solicita su página de detalle.
     * Then: la vista referencia Ollantaytambo.jpg y no una imagen ajena.
     * Importancia: comprueba que la foto nueva queda asociada a su sitio arqueológico.
     */
    #[Test]
    public function ollantaytambo_muestra_su_propia_imagen_en_el_detalle(): void
    {
        $this->autenticarComoAdmin();

        // Given: Ollantaytambo ya cuenta con archivo en public/images.
        $sitio = SitioPatrimonial::factory()->create(['nombre' => 'Ollantaytambo']);

        // When: se abre su detalle.
        $respuesta = $this->get(route('sitios.show', $sitio));

        // Then: se renderiza su nombre y su fotografía correcta.
        $respuesta->assertOk();
        $respuesta->assertSeeText('Ollantaytambo');
        $respuesta->assertSee('images/Ollantaytambo.jpg');
        $respuesta->assertDontSee('images/Qoricancha.jpg');
    }

    /**
     * Given: un sitio todavía no tiene fotografía asignada.
     * When: se solicita su página de detalle.
     * Then: la vista responde 200 y conserva el degradado de respaldo sin imagen prestada.
     * Importancia: garantiza un fallback limpio cuando aún no hay archivo disponible.
     */
    #[Test]
    public function un_sitio_sin_imagen_mantiene_el_respaldo_en_el_detalle(): void
    {
        $this->autenticarComoAdmin();

        // Given: el Museo Nacional de Arqueología no tiene archivo en public/images.
        $sitio = SitioPatrimonial::factory()->create(['nombre' => 'Museo Nacional de Arqueología']);

        // When: se abre su detalle.
        $respuesta = $this->get(route('sitios.show', $sitio));

        // Then: se renderiza el nombre del sitio sin imagen ajena.
        $respuesta->assertOk();
        $respuesta->assertSeeText('Museo Nacional de Arqueología');
        $respuesta->assertDontSee('images/Qoricancha.jpg');
    }

    /**
     * Given: el selector de disponibilidad ofrece sitios arqueológicos del Cusco.
     * When: se solicita GET /sitios/disponibilidad.
     * Then: la vista incluye la vista previa y el mapa con la foto de cada sitio.
     * Importancia: al elegir Machu Picchu o Qorikancha se ve su imagen, no una genérica.
     */
    #[Test]
    public function el_selector_de_disponibilidad_prepara_las_imagenes_de_los_sitios(): void
    {
        $this->autenticarComoTurista();

        // Given: tres sitios con fotografía asignada y uno sin ella.
        Sitio::factory()->create(['nombre' => 'Machu Picchu']);
        Sitio::factory()->create(['nombre' => 'Qorikancha']);
        Sitio::factory()->create(['nombre' => 'Ollantaytambo']);
        Sitio::factory()->create(['nombre' => 'Museo Nacional de Arqueología']);

        // When: se abre el formulario de disponibilidad.
        $respuesta = $this->get(route('sitios.disponibilidad.index'));

        // Then: el HTML contiene el contenedor de vista previa y los archivos correctos.
        $respuesta->assertOk();
        $respuesta->assertSee('vista-previa-sitio');
        $respuesta->assertSee('machu-picchu-3.jpg');
        $respuesta->assertSee('Qoricancha.jpg');
        $respuesta->assertSee('Ollantaytambo.jpg');
    }
}
