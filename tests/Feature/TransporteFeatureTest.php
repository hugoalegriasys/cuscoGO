<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransporteFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->autenticarComoTurista();
    }

    /**
     * Propósito: verificar que la vista de cotización exponga el catálogo real de modalidades.
     * Escenario: un turista autenticado abre `/transporte/calcular`.
     * Given: las tres modalidades soportadas y las rutas de referencia con tarifas de Cusco.
     * When: se renderiza la vista.
     * Then: se muestran `BUS_COLECTIVO`, `TREN`, `PRIVADO`, las rutas de referencia y S/ 1.00 como tarifa inicial.
     * Importancia: garantiza que el formulario no ofrezca servicios fuera del catálogo, como `TELEFERICO`.
     */
    public function test_muestra_el_formulario_de_transporte_con_opciones_y_rutas_de_referencia(): void
    {
        $response = $this->get('/transporte/calcular');

        $response->assertOk()
            ->assertSee('Calcular costo total')
            ->assertSee('BUS_COLECTIVO')
            ->assertSee('TREN')
            ->assertSee('PRIVADO')
            ->assertSee('Bus Colectivo Cusco')
            ->assertSee('Tren Turístico Ollantaytambo')
            ->assertSee('Transporte Privado Valle Sagrado')
            ->assertSee('1.00')
            ->assertSee('220.00')
            ->assertSee('45.00')
            ->assertDontSee('HELICOPTERO')
            ->assertDontSee('TELEFERICO');
    }

    /**
     * Propósito: verificar el cálculo web con la tarifa urbana real de S/ 1.00 por pasajero.
     * Escenario: dos pasajeros cotizan un bus colectivo urbano.
     * Given: `tipo_servicio=BUS_COLECTIVO`, `pasajeros=2` y `precio_unitario=1.00`.
     * When: se envía el formulario a la ruta de evaluación.
     * Then: la respuesta contiene `S/ 2.00`, el badge `COBRO POR PASAJERO` y se guarda `resultado_transporte`.
     * Importancia: cubre el flujo principal de cotización con tarifa por pasajero.
     */
    public function test_calcula_y_persiste_en_sesion_el_costo_para_bus_colectivo_urbano(): void
    {
        $response = $this->post(route('transporte.calcular.evaluar'), [
            'tipo_servicio' => 'BUS_COLECTIVO',
            'pasajeros' => 2,
            'precio_unitario' => 1.00,
        ]);

        $response->assertRedirect(route('transporte.calcular'))
            ->assertSessionHas('resultado_transporte');

        $resultado = session('resultado_transporte');

        $this->assertSame(2.0, $resultado['costo_total']);
        $this->assertSame('COBRO POR PASAJERO', $resultado['modalidad_cobro']);

        $this->get(route('transporte.calcular'))
            ->assertOk()
            ->assertSee('S/ 2.00', false)
            ->assertSee('COBRO POR PASAJERO');
    }

    /**
     * Propósito: verificar el cálculo del tren turístico y su desglose en la vista.
     * Escenario: un pasajero cotiza el tren con tarifa de S/ 220.00.
     * Given: `tipo_servicio=TREN`, `pasajeros=1` y `precio_unitario=220.00`.
     * When: se envía el formulario y se visita la página principal.
     * Then: se muestran `S/ 220.00`, `Tren Turístico` y `1` en el desglose de pasajeros.
     * Importancia: valida la presentación completa del resultado en la UI.
     */
    public function test_calcula_el_costo_para_tren_con_desglose_en_la_vista(): void
    {
        $response = $this->post(route('transporte.calcular.evaluar'), [
            'tipo_servicio' => 'TREN',
            'pasajeros' => 1,
            'precio_unitario' => 220.00,
        ]);

        $response->assertRedirect(route('transporte.calcular'))
            ->assertSessionHas('resultado_transporte');

        $this->get(route('transporte.calcular'))
            ->assertOk()
            ->assertSee('S/ 220.00', false)
            ->assertSee('Tren Turístico')
            ->assertSee('CANTIDAD DE PASAJEROS')
            ->assertSee('>1<', false);
    }

    /**
     * Propósito: verificar que el transporte privado no multiplique la tarifa por pasajero.
     * Escenario: tres pasajeros cotizan un vehículo privado con tarifa de S/ 45.00.
     * Given: `tipo_servicio=PRIVADO`, `pasajeros=3` y `precio_unitario=45.00`.
     * When: se envía el formulario a la ruta de evaluación.
     * Then: la respuesta contiene `S/ 45.00` y el badge `TARIFA FIJA POR VEHÍCULO`.
     * Importancia: cubre la modalidad de cobro fijo con la tarifa real del Valle Sagrado.
     */
    public function test_calcula_el_costo_para_transporte_privado_como_tarifa_fija(): void
    {
        $response = $this->post(route('transporte.calcular.evaluar'), [
            'tipo_servicio' => 'PRIVADO',
            'pasajeros' => 3,
            'precio_unitario' => 45.00,
        ]);

        $response->assertRedirect(route('transporte.calcular'))
            ->assertSessionHas('resultado_transporte');

        $resultado = session('resultado_transporte');

        $this->assertSame(45.0, $resultado['costo_total']);
        $this->assertSame('TARIFA FIJA POR VEHÍCULO', $resultado['modalidad_cobro']);

        $this->get(route('transporte.calcular'))
            ->assertOk()
            ->assertSee('S/ 45.00', false)
            ->assertSee('TARIFA FIJA POR VEHÍCULO');
    }

    /**
     * Propósito: garantizar que la validación HTTP rechace cotizaciones sin pasajeros.
     * Escenario: bus urbano con 0 pasajeros y tarifa de S/ 1.00.
     * Given: `tipo_servicio=BUS_COLECTIVO`, `pasajeros=0` y `precio_unitario=1.00`.
     * When: se envía el formulario.
     * Then: hay error de validación y se muestra `La cantidad de pasajeros debe ser mayor a cero`.
     * Importancia: evita cálculos inválidos antes de invocar al servicio.
     */
    public function test_valida_que_la_cantidad_de_pasajeros_sea_mayor_a_cero(): void
    {
        $response = $this->post(route('transporte.calcular.evaluar'), [
            'tipo_servicio' => 'BUS_COLECTIVO',
            'pasajeros' => 0,
            'precio_unitario' => 1.00,
        ]);

        $response->assertSessionHasErrors(['pasajeros']);

        $this->get(route('transporte.calcular'))
            ->assertOk()
            ->assertSee('La cantidad de pasajeros debe ser mayor a cero');
    }

    /**
     * Propósito: garantizar que la validación HTTP rechace cantidades negativas de pasajeros.
     * Escenario: tren con -2 pasajeros y tarifa de S/ 220.00.
     * Given: `tipo_servicio=TREN`, `pasajeros=-2` y `precio_unitario=220.00`.
     * When: se envía el formulario.
     * Then: hay error de validación y se muestra `La cantidad de pasajeros debe ser mayor a cero`.
     * Importancia: mantiene la regla de pasajeros por encima de las demás validaciones.
     */
    public function test_valida_que_la_cantidad_de_pasajeros_no_sea_negativa(): void
    {
        $response = $this->post(route('transporte.calcular.evaluar'), [
            'tipo_servicio' => 'TREN',
            'pasajeros' => -2,
            'precio_unitario' => 220.00,
        ]);

        $response->assertSessionHasErrors(['pasajeros']);

        $this->get(route('transporte.calcular'))
            ->assertOk()
            ->assertSee('La cantidad de pasajeros debe ser mayor a cero');
    }

    /**
     * Propósito: verificar que el teleférico no sea aceptado como modalidad de transporte.
     * Escenario: `TELEFERICO` con un pasajero y precio de S/ 40.00.
     * Given: `tipo_servicio=TELEFERICO`, `pasajeros=1` y `precio_unitario=40.00`.
     * When: se envía el formulario.
     * Then: hay error de validación y se muestra `Tipo de transporte no reconocido`.
     * Importancia: bloquea servicios fuera del catálogo de CUS-04.
     */
    public function test_valida_que_el_tipo_de_servicio_este_dentro_del_catalogo(): void
    {
        $response = $this->post(route('transporte.calcular.evaluar'), [
            'tipo_servicio' => 'TELEFERICO',
            'pasajeros' => 1,
            'precio_unitario' => 40.00,
        ]);

        $response->assertSessionHasErrors(['tipo_servicio']);

        $this->get(route('transporte.calcular'))
            ->assertOk()
            ->assertSee('Tipo de transporte no reconocido');
    }

    /**
     * Propósito: verificar el mensaje en español cuando `tipo_servicio` llega vacío.
     * Escenario: petición sin modalidad de transporte, con pasajero y tarifa válidos.
     * Given: `tipo_servicio=''`, `pasajeros=1` y `precio_unitario=1.00`.
     * When: se envía el formulario.
     * Then: se devuelve HTTP 422 con `El tipo de servicio de transporte es obligatorio.`.
     * Importancia: evita que el error genérico de `"required"` aparezca en inglés.
     */
    public function test_rechaza_un_tipo_de_servicio_vacio_con_un_mensaje_en_espanol(): void
    {
        $response = $this->post(route('transporte.calcular.evaluar'), [
            'tipo_servicio' => '',
            'pasajeros' => 1,
            'precio_unitario' => 1.00,
        ]);

        $response->assertSessionHasErrors(['tipo_servicio']);

        $this->get(route('transporte.calcular'))
            ->assertOk()
            ->assertSee('El tipo de servicio de transporte es obligatorio.');
    }

    /**
     * Propósito: garantizar que la validación HTTP rechace tarifas negativas.
     * Escenario: bus urbano con dos pasajeros y precio de -10.00.
     * Given: `tipo_servicio=BUS_COLECTIVO`, `pasajeros=2` y `precio_unitario=-10.00`.
     * When: se envía el formulario.
     * Then: hay error de validación y se muestra `El precio unitario debe ser un monto válido mayor o igual a cero`.
     * Importancia: protege el cálculo frente a montos invertidos.
     */
    public function test_valida_que_el_precio_unitario_no_sea_negativo(): void
    {
        $response = $this->post(route('transporte.calcular.evaluar'), [
            'tipo_servicio' => 'BUS_COLECTIVO',
            'pasajeros' => 2,
            'precio_unitario' => -10.00,
        ]);

        $response->assertSessionHasErrors(['precio_unitario']);

        $this->get(route('transporte.calcular'))
            ->assertOk()
            ->assertSee('El precio unitario debe ser un monto válido mayor o igual a cero');
    }

    /**
     * Propósito: verificar la respuesta JSON del endpoint REST con tarifa interurbana.
     * Escenario: dos pasajeros cotizan bus colectivo a S/ 15.00 por persona.
     * Given: `tipo_servicio=BUS_COLECTIVO`, `pasajeros=2` y `precio_unitario=15.00`.
     * When: se envía `POST /api/transporte/calcular`.
     * Then: responde `200` con `status: "ok"` y las claves de `data`, con `costo_total=30.0`.
     * Importancia: asegura el contrato del API para consumidores externos.
     */
    public function test_calcula_el_costo_por_api_y_devuelve_la_estructura_esperada(): void
    {
        $response = $this->postJson(route('api.transporte.calcular'), [
            'tipo_servicio' => 'BUS_COLECTIVO',
            'pasajeros' => 2,
            'precio_unitario' => 15.00,
        ]);

        $response->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonFragment([
                'tipo_servicio' => 'BUS_COLECTIVO',
                'pasajeros' => 2,
                'precio_unitario' => 15.0,
                'costo_total' => 30.0,
                'modalidad_cobro' => 'COBRO POR PASAJERO',
            ]);
    }

    /**
     * Propósito: verificar el formato de error de validación del endpoint REST.
     * Escenario: `TELEFERICO`, 0 pasajeros y precio negativo.
     * Given: `tipo_servicio=TELEFERICO`, `pasajeros=0` y `precio_unitario=-10.00`.
     * When: se envía `POST /api/transporte/calcular`.
     * Then: responde `422` con `Los datos proporcionados no son válidos.` y errores para los tres campos.
     * Importancia: mantiene la interfaz de errores del API en español y consistente con la web.
     */
    public function test_devuelve_422_con_mensajes_en_espanol_ante_datos_invalidos_por_api(): void
    {
        $response = $this->postJson(route('api.transporte.calcular'), [
            'tipo_servicio' => 'TELEFERICO',
            'pasajeros' => 0,
            'precio_unitario' => -10.00,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['tipo_servicio', 'pasajeros', 'precio_unitario'])
            ->assertJsonPath('message', 'Los datos proporcionados no son válidos.');
    }

    /**
     * Propósito: verificar que el API aplique la tarifa fija de S/ 45.00 al transporte privado.
     * Escenario: cinco pasajeros con tarifa base de S/ 45.00.
     * Given: `tipo_servicio=PRIVADO`, `pasajeros=5` y `precio_unitario=45.00`.
     * When: se envía `POST /api/transporte/calcular`.
     * Then: responde `200` con `costo_total=45.0` y `modalidad_cobro=TARIFA FIJA POR VEHÍCULO`.
     * Importancia: confirma que la tarifa fija se respeta también en el contrato REST.
     */
    public function test_devuelve_200_con_tarifa_fija_para_privado_por_api(): void
    {
        $response = $this->postJson(route('api.transporte.calcular'), [
            'tipo_servicio' => 'PRIVADO',
            'pasajeros' => 5,
            'precio_unitario' => 45.00,
        ]);

        $response->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonFragment([
                'costo_total' => 45.0,
                'modalidad_cobro' => 'TARIFA FIJA POR VEHÍCULO',
            ]);
    }
}
