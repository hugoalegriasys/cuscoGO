<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\HorarioAtencion;
use App\Models\Sitio;
use App\Models\SitioPatrimonial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Cobertura del flujo unificado recién incorporado.
 *
 * Cada prueba defiende un eslabón del recorrido real: portada con mapa, ficha
 * integral, publicación de reseñas con autor autenticado, panel admin y APIs
 * de apoyo. Las rutas y contratos históricos se comprueban aparte para garantizar
 * que la unificación no los haya desplazado.
 */
final class FlujoUnificadoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    #[Test]
    public function la_portada_muestra_el_mapa_y_ordena_las_tarjetas_por_cercania(): void
    {
        // Given: dos sitios activos, uno junto a la Plaza de Armas y otro lejano.
        $cerca = Sitio::factory()->create([
            'nombre' => 'Qorikancha Cercano',
            'slug' => 'qorikancha-cercano',
            'latitud' => -13.5168,
            'longitud' => -71.9780,
            'activo' => true,
        ]);
        Sitio::factory()->create([
            'nombre' => 'Machu Picchu Lejano',
            'slug' => 'machu-picchu-lejano',
            'latitud' => -13.1631,
            'longitud' => -72.5450,
            'activo' => true,
        ]);

        // When: se abre la portada pública.
        $respuesta = $this->get(route('inicio'));

        // Then: el mapa y las tarjetas llegan con el orden calculado en servidor.
        $respuesta->assertOk()
            ->assertViewIs('inicio.index')
            ->assertSee('leaflet.js', false)
            ->assertSee('tile.openstreetmap.org', false)
            ->assertSee('data-cy="mapa-sitios"', false)
            ->assertSee('data-cy="tarjeta-ruta"', false)
            ->assertSee('data-cy="btn-ruta-sitio"', false)
            ->assertSee('cuscoGO:latitud', false)
            ->assertSeeInOrder([$cerca->nombre, 'Machu Picchu Lejano'])
            ->assertSee(route('sitios.detalle', $cerca->slug), false);
    }

    #[Test]
    public function la_plaza_de_armas_muestra_su_fotografia_en_la_portada_y_la_ficha(): void
    {
        // Given: el sitio de referencia del mapa tiene su nombre y slug públicos.
        $sitio = Sitio::factory()->create([
            'nombre' => 'Plaza de Armas Cusco',
            'slug' => 'plaza-de-armas-cusco',
            'latitud' => -13.5167,
            'longitud' => -71.9781,
            'activo' => true,
        ]);

        // When: se abren la portada y su ficha integral.
        $portada = $this->get(route('inicio'));
        $ficha = $this->get(route('sitios.detalle', $sitio->slug));

        // Then: ambas páginas referencian la foto real en lugar del ícono de respaldo.
        $portada->assertOk()->assertSee('images/plaza_de_armas.jpg', false);
        $ficha->assertOk()->assertSee('images/plaza_de_armas.jpg', false);
    }

    #[Test]
    public function la_ficha_publica_reune_historia_horarios_aforo_transporte_y_resenas(): void
    {
        // Given: un sitio con contenido editorial, coordenadas y horario de hoy.
        $sitio = Sitio::factory()->create([
            'nombre' => 'Sitio Integral',
            'slug' => 'sitio-integral',
            'descripcion' => 'Descripción completa para el viajero.',
            'historia' => 'Relato fundacional verificado por el municipio.',
            'latitud' => -13.5167,
            'longitud' => -71.9788,
            'capacidad' => 100,
        ]);
        HorarioAtencion::factory()->create([
            'sitio_id' => $sitio->id,
            'dia_semana' => now()->isoWeekday(),
            'apertura' => '08:00',
            'cierre' => '18:00',
            'activo' => true,
        ]);

        // When: un visitante abre la ficha por slug.
        $respuesta = $this->get(route('sitios.detalle', $sitio->slug));

        // Then: toda la información está en una sola pantalla y se pide login para opinar.
        $respuesta->assertOk()
            ->assertViewIs('sitios.detalle')
            ->assertSee('Historia')
            ->assertSee('Relato fundacional verificado por el municipio.')
            ->assertSee('Horarios por día')
            ->assertSee('08:00 - 18:00')
            ->assertSee('Aforo en tiempo real', false)
            ->assertSee('Cómo llegar desde tu ubicación', false)
            ->assertSee('Opiniones de viajeros', false)
            ->assertSee('Inicia sesión para publicar tu opinión en este sitio.');
    }

    #[Test]
    public function un_turista_publica_una_resena_desde_la_ficha_y_queda_asociada_a_su_cuenta(): void
    {
        // Given: un turista autenticado y un sitio con ficha pública.
        $usuario = $this->autenticarComoTurista();
        $sitio = Sitio::factory()->create([
            'nombre' => 'Reseña Integral',
            'slug' => 'resena-integral',
        ]);

        // When: envía el formulario de la ficha (sin campo user_id).
        $respuesta = $this->post(route('sitios.resenas.store', $sitio->slug), [
            'calificacion' => 5,
            'comentario' => 'Una experiencia inolvidable.',
        ]);

        // Then: vuelve a la ficha y la reseña queda atribuida al usuario de la sesión.
        $respuesta->assertRedirect(route('sitios.detalle', $sitio->slug))
            ->assertSessionHas('estado');

        $this->assertDatabaseHas('resenas', [
            'sitio_id' => $sitio->id,
            'user_id' => $usuario->id,
            'calificacion' => 5,
            'comentario' => 'Una experiencia inolvidable.',
        ]);
    }

    #[Test]
    public function un_invitado_no_puede_publicar_resena_desde_la_ficha(): void
    {
        // Given: un sitio público y ninguna sesión iniciada.
        $sitio = Sitio::factory()->create([
            'nombre' => 'Reseña Protegida',
            'slug' => 'resena-protegida',
        ]);

        // When: se intenta enviar la reseña directamente.
        $respuesta = $this->post(route('sitios.resenas.store', $sitio->slug), [
            'calificacion' => 5,
            'comentario' => 'Reseña sin autenticar.',
        ]);

        // Then: el middleware auth envía a login y no se escribe nada.
        $respuesta->assertRedirect(route('login'));
        $this->assertDatabaseCount('resenas', 0);
    }

    #[Test]
    public function el_panel_admin_del_flujo_unificado_rechaza_a_los_turistas(): void
    {
        // Given: un turista con sesión activa.
        $this->autenticarComoTurista();

        // When: intenta abrir el panel del mapa.
        $respuesta = $this->get(route('admin.sitios.index'));

        // Then: recibe 403 sin conocer el contenido del panel.
        $respuesta->assertForbidden();
    }

    #[Test]
    public function un_admin_registra_sitios_en_el_mismo_catalogo_que_consume_la_portada(): void
    {
        // Given: un administrador autenticado en el panel nuevo.
        $this->autenticarComoAdmin();
        $this->get(route('admin.sitios.index'))
            ->assertOk()
            ->assertViewIs('admin.sitios.index');

        // When: crea un sitio con contenido editorial y coordenadas.
        $respuesta = $this->post(route('admin.sitios.store'), [
            'nombre' => 'Sitio Nuevo Unificado',
            'slug' => 'sitio-nuevo-unificado',
            'categoria' => 'Museo',
            'ubicacion' => 'Centro histórico',
            'descripcion' => 'Sala abierta al público.',
            'historia' => 'Inmueble restaurado en 2019.',
            'latitud' => -13.5100,
            'longitud' => -71.9800,
            'sensor_id' => 'SN-900',
            'capacidad' => 200,
            'activo' => 1,
        ]);

        // Then: el sitio queda listo para el mapa y la ficha Integral.
        $sitio = Sitio::query()->where('slug', 'sitio-nuevo-unificado')->firstOrFail();
        $respuesta->assertRedirect(route('admin.sitios.edit', $sitio));

        $this->assertDatabaseHas('sitios', [
            'id' => $sitio->id,
            'slug' => 'sitio-nuevo-unificado',
            'historia' => 'Inmueble restaurado en 2019.',
            'capacidad' => 200,
            'activo' => true,
        ]);
    }

    #[Test]
    public function los_identificadores_numericos_siguen_abriendo_el_catalogo_patrimonial(): void
    {
        // Given: un sitio del catálogo histórico CUS-03 y un administrador.
        $this->autenticarComoAdmin();
        $patrimonial = SitioPatrimonial::factory()->create();

        // When: se usa la ruta compartida con un id numérico.
        $respuesta = $this->get(route('sitios.show', $patrimonial));

        // Then: el despachador delega en SitioPatrimonialController.
        $respuesta->assertOk()
            ->assertViewIs('sitios.show')
            ->assertSeeText($patrimonial->nombre);
    }

    #[Test]
    public function los_alias_de_ficha_y_detalle_generan_la_misma_url_publica(): void
    {
        // Given: un slug cualquiera del catálogo operativo.
        $slug = 'compatibilidad-slug';

        // When: se construyen las dos rutas usadas por el flujo.
        // Then: ambas apuntan a /sitios/{slug} sin colisionar con el GET real.
        $this->assertSame(url('/sitios/'.$slug), route('sitios.detalle', $slug));
        $this->assertSame(url('/sitios/'.$slug), route('sitios.show', $slug));
    }

    #[Test]
    public function las_apis_publicas_devuelven_aforo_y_opciones_de_transporte_para_la_ficha(): void
    {
        // Given: sensor simulado y un sitio con coordenadas reales.
        config()->set('services.aforo_sensor.driver', 'http');
        config()->set('services.aforo_sensor.base_url', 'https://sensor.test/api');
        Http::fake([
            '*' => Http::response(['capacidad' => 100, 'ocupacion' => 50], 200),
        ]);

        $sitio = Sitio::factory()->create([
            'nombre' => 'Machu Picchu',
            'slug' => 'machu-picchu',
            'sensor_id' => 'MP-01',
            'latitud' => -13.1631,
            'longitud' => -72.5450,
            'capacidad' => 100,
        ]);

        // When: se consultan las dos lecturas que hace el JS de la ficha.
        $aforo = $this->getJson(route('api.sitios.unificado.aforo', $sitio->slug));
        $transporteUrl = route('api.sitios.unificado.transporte', $sitio->slug).'?'.http_build_query([
            'latitud' => -13.5167,
            'longitud' => -71.9788,
            'pasajeros' => 2,
        ]);
        $transporte = $this->getJson($transporteUrl);

        // Then: ambos responden datos listos para pintar sin exigir sesión.
        $aforo->assertOk()
            ->assertJson([
                'status' => 'ok',
                'sitio_id' => $sitio->id,
                'slug' => $sitio->slug,
                'nivel_aforo' => 'Bajo',
                'porcentaje' => 50,
                'ocupacion' => 50,
                'capacidad' => 100,
                'estado_sensor' => 'activo',
            ]);

        $transporte->assertOk()
            ->assertJson([
                'status' => 'ok',
                'data' => [
                    'sitio_id' => $sitio->id,
                    'sitio' => 'Machu Picchu',
                    'pasajeros' => 2,
                    'moneda' => 'PEN',
                ],
            ])
            ->assertJsonStructure([
                'data' => [
                    'distancia_km',
                    'opciones' => [
                        ['nombre', 'tipo_servicio', 'precio_unitario', 'costo_total'],
                    ],
                ],
            ]);
    }
}
