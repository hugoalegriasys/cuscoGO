<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Contracts\TransporteServiceInterface;
use App\Services\TransporteService;
use InvalidArgumentException;
use Tests\TestCase;

class TransporteServiceTest extends TestCase
{
    private TransporteServiceInterface $servicio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->servicio = app(TransporteServiceInterface::class);
    }

    /**
     * Propósito: confirmar que el bus colectivo urbano se cobra por pasajero con la tarifa real de S/ 1.00.
     * Escenario: dos pasajeros con tarifa unitaria de S/ 1.00.
     * Given: tipo de servicio `BUS_COLECTIVO`, 2 pasajeros y precio unitario 1.00.
     * When: se calcula el costo del transporte con esos datos.
     * Then: el costo total es 2.00, porque se cobra 1.00 por pasajero.
     * Importancia: cubre la modalidad de cobro por pasajero con la tarifa urbana vigente.
     */
    public function test_calcula_el_costo_total_para_bus_colectivo_urbano(): void
    {
        $resultado = $this->servicio->calcularCostoTransporte(TransporteService::BUS_COLECTIVO, 2, 1.00);

        $this->assertSame(2.00, $resultado);
    }

    /**
     * Propósito: verificar el cálculo del tren turístico con su tarifa real de S/ 220.00 por pasajero.
     * Escenario: un pasajero con tarifa unitaria de S/ 220.00.
     * Given: tipo de servicio `TREN`, 1 pasajero y precio unitario 220.00.
     * When: se calcula el costo del transporte con esos datos.
     * Then: el costo total es 220.00, porque se cobra 220.00 por pasajero.
     * Importancia: cubre la modalidad de cobro por pasajero con la tarifa del tren turístico.
     */
    public function test_calcula_el_costo_total_para_tren(): void
    {
        $servicio = new TransporteService;

        $resultado = $servicio->calcularCostoTransporte(TransporteService::TREN, 1, 220.00);

        $this->assertSame(220.00, $resultado);
    }

    /**
     * Propósito: verificar que el transporte privado aplica una tarifa fija de S/ 45.00 por vehículo.
     * Escenario: tres pasajeros con tarifa base de S/ 45.00.
     * Given: tipo de servicio `PRIVADO`, 3 pasajeros y precio unitario 45.00.
     * When: se calcula el costo del transporte con esos datos.
     * Then: el costo total es 45.00, porque la tarifa no se multiplica por pasajero.
     * Importancia: cubre la modalidad de tarifa fija por vehículo con la tarifa real del Valle Sagrado.
     */
    public function test_calcula_el_costo_total_para_transporte_privado(): void
    {
        $servicio = new TransporteService;

        $resultado = $servicio->calcularCostoTransporte(TransporteService::PRIVADO, 3, 45.00);

        $this->assertSame(45.00, $resultado);
    }

    /**
     * Propósito: garantizar que no se cotice un servicio sin pasajeros.
     * Escenario: bus colectivo urbano con 0 pasajeros y tarifa de S/ 1.00.
     * Given: tipo de servicio `BUS_COLECTIVO`, 0 pasajeros y precio unitario 1.00.
     * When: se calcula el costo del transporte con esos datos.
     * Then: se lanza `InvalidArgumentException` con `La cantidad de pasajeros debe ser mayor a cero`.
     * Importancia: bloquea montos inválidos antes de cualquier cálculo.
     */
    public function test_lanza_una_excepcion_cuando_los_pasajeros_son_cero(): void
    {
        $servicio = new TransporteService;

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('La cantidad de pasajeros debe ser mayor a cero');

        $servicio->calcularCostoTransporte(TransporteService::BUS_COLECTIVO, 0, 1.00);
    }

    /**
     * Propósito: garantizar que una cantidad negativa de pasajeros sea rechazada.
     * Escenario: tren con -2 pasajeros y tarifa de S/ 220.00.
     * Given: tipo de servicio `TREN`, -2 pasajeros y precio unitario 220.00.
     * When: se calcula el costo del transporte con esos datos.
     * Then: se lanza `InvalidArgumentException` con `La cantidad de pasajeros debe ser mayor a cero`.
     * Importancia: mantiene la validación de pasajeros por encima de las demás reglas.
     */
    public function test_lanza_una_excepcion_cuando_los_pasajeros_son_negativos(): void
    {
        $servicio = new TransporteService;

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('La cantidad de pasajeros debe ser mayor a cero');

        $servicio->calcularCostoTransporte(TransporteService::TREN, -2, 220.00);
    }

    /**
     * Propósito: garantizar que solo se acepten las modalidades soportadas por CUS-04.
     * Escenario: modalidad `TELEFERICO`, no contemplada, con precio de S/ 40.00.
     * Given: tipo de servicio `TELEFERICO`, 1 pasajero y precio unitario 40.00.
     * When: se calcula el costo del transporte con esos datos.
     * Then: se lanza `InvalidArgumentException` con `Tipo de transporte no reconocido`.
     * Importancia: impide tarifar servicios fuera del catálogo, como el teleférico.
     */
    public function test_lanza_una_excepcion_cuando_el_tipo_de_transporte_no_existe(): void
    {
        $servicio = new TransporteService;

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Tipo de transporte no reconocido');

        $servicio->calcularCostoTransporte('TELEFERICO', 1, 40.00);
    }

    /**
     * Propósito: verificar el cálculo con tarifa interurbana decimal del Valle Sagrado.
     * Escenario: tres pasajeros con tarifa de S/ 12.50.
     * Given: tipo de servicio `BUS_COLECTIVO`, 3 pasajeros y precio unitario 12.50.
     * When: se calcula el costo del transporte con esos datos.
     * Then: el costo total es 37.50, porque se cobra 12.50 por pasajero.
     * Importancia: cubre la precisión de dos decimales en tarifas interurbanas reales.
     */
    public function test_calcula_el_costo_total_con_precios_decimales(): void
    {
        $servicio = new TransporteService;

        $resultado = $servicio->calcularCostoTransporte(TransporteService::BUS_COLECTIVO, 3, 12.50);

        $this->assertSame(37.50, $resultado);
    }

    /**
     * Propósito: garantizar que no se acepte una tarifa negativa.
     * Escenario: tren con un pasajero y precio unitario de -10.00.
     * Given: tipo de servicio `TREN`, 1 pasajero y precio unitario -10.00.
     * When: se calcula el costo del transporte con esos datos.
     * Then: se lanza `InvalidArgumentException` con `El precio unitario no puede ser negativo`.
     * Importancia: protege el cálculo de montos invertidos.
     */
    public function test_lanza_una_excepcion_cuando_el_precio_unitario_es_negativo(): void
    {
        $servicio = new TransporteService;

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('El precio unitario no puede ser negativo');

        $servicio->calcularCostoTransporte(TransporteService::TREN, 1, -10.00);
    }

    /**
     * Propósito: verificar que la normalización del tipo de servicio tolera espacios circundantes.
     * Escenario: tipo `' TREN '` con un pasajero y tarifa de S/ 220.00.
     * Given: tipo de servicio `' TREN '`, 1 pasajero y precio unitario 220.00.
     * When: se calcula el costo del transporte con esos datos.
     * Then: el costo total es 220.00, porque el tipo se normaliza a `TREN`.
     * Importancia: evita falsos rechazos por espacios accidentales en la entrada.
     */
    public function test_acepta_el_tipo_de_transporte_con_espacios_circundantes(): void
    {
        $servicio = new TransporteService;

        $resultado = $servicio->calcularCostoTransporte(' TREN ', 1, 220.00);

        $this->assertSame(220.00, $resultado);
    }
}
