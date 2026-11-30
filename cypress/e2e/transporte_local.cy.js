/// <reference types="cypress" />

describe('CUS-04 - Cotizacion de transporte local', () => {
  beforeEach(() => {
    cy.loginComoTurista();
    cy.visit('/transporte/calcular');
  });

  it('CA-01: calcula el costo del bus colectivo interurbano', () => {
    /**
     * Propósito: verificar el cálculo web del bus interurbano con tarifa real de S/ 15.00.
     * Escenario: dos pasajeros cotizan un bus colectivo hacia el Valle Sagrado.
     * Given: `BUS_COLECTIVO`, 2 pasajeros y precio unitario 15.00.
     * When: se envía el formulario y se espera la tarjeta de resultado.
     * Then: el badge es `COBRO POR PASAJERO` y el total es `S/ 30.00`.
     * Importancia: cubre el flujo principal con tarifa interurbana por pasajero.
     */
    cy.get('[data-cy="tipo-servicio"]').select('BUS_COLECTIVO');
    cy.get('[data-cy="pasajeros"]').clear().type('2');
    cy.get('[data-cy="precio-unitario"]').clear().type('15.00');

    cy.get('form').contains('button', 'Calcular costo total').click();

    cy.get('[data-cy="badge-resultado"]').should('contain', 'COBRO POR PASAJERO');
    cy.get('[data-cy="costo-total"]').should('contain', 'S/ 30.00');
  });

  it('CA-02: calcula el costo del transporte privado como tarifa fija', () => {
    /**
     * Propósito: verificar que el transporte privado aplique la tarifa fija de S/ 45.00.
     * Escenario: tres pasajeros cotizan un vehículo privado.
     * Given: `PRIVADO`, 3 pasajeros y precio base 45.00.
     * When: se envía el formulario y se espera la tarjeta de resultado.
     * Then: el badge es `TARIFA FIJA POR VEHÍCULO` y el total es `S/ 45.00`.
     * Importancia: garantiza que la tarifa no se multiplique por pasajero.
     */
    cy.get('[data-cy="tipo-servicio"]').select('PRIVADO');
    cy.get('[data-cy="pasajeros"]').clear().type('3');
    cy.get('[data-cy="precio-unitario"]').clear().type('45.00');

    cy.get('form').contains('button', 'Calcular costo total').click();

    cy.get('[data-cy="badge-resultado"]').should('contain', 'TARIFA FIJA POR VEHÍCULO');
    cy.get('[data-cy="costo-total"]').should('contain', 'S/ 45.00');
  });

  it('CA-03: autorrellena la tarifa del tren desde el selector rapido', () => {
    /**
     * Propósito: verificar que la ruta de referencia del tren cargue su tarifa real de S/ 220.00.
     * Escenario: se elige "Tren Turístico Ollantaytambo – Machu Picchu" y se calculan 2 pasajeros.
     * Given: opción rápida `tren` con `TREN` y `220.00`, y 2 pasajeros.
     * When: se selecciona la ruta y se envía el formulario.
     * Then: los campos se autorrellenan y el total es `S/ 440.00` con badge `COBRO POR PASAJERO`.
     * Importancia: cubre la integración entre el selector rápido y el cálculo.
     */
    cy.get('[data-cy="ruta-referencia"]').select('tren');

    cy.get('[data-cy="tipo-servicio"]').should('have.value', 'TREN');
    cy.get('[data-cy="precio-unitario"]').should('have.value', '220.00');

    cy.get('[data-cy="pasajeros"]').clear().type('2');
    cy.get('form').contains('button', 'Calcular costo total').click();

    cy.get('[data-cy="badge-resultado"]').should('contain', 'COBRO POR PASAJERO');
    cy.get('[data-cy="costo-total"]').should('contain', 'S/ 440.00');
  });

  it('CA-04: muestra un error de validacion cuando los pasajeros son cero', () => {
    /**
     * Propósito: verificar el mensaje de validación cuando no hay pasajeros.
     * Escenario: bus colectivo urbano con 0 pasajeros y tarifa de S/ 1.00.
     * Given: `BUS_COLECTIVO`, 0 pasajeros y precio unitario 1.00.
     * When: se envía el formulario y se espera la tarjeta de error.
     * Then: el badge es `ERROR DE VALIDACIÓN` y se muestra `La cantidad de pasajeros debe ser mayor a cero`.
     * Importancia: valida el feedback visible al usuario antes de calcular.
     */
    cy.get('[data-cy="tipo-servicio"]').select('BUS_COLECTIVO');
    cy.get('[data-cy="pasajeros"]').clear().type('0');
    cy.get('[data-cy="precio-unitario"]').clear().type('1.00');

    cy.get('form').contains('button', 'Calcular costo total').click();

    cy.get('[data-cy="badge-resultado"]').should('contain', 'ERROR DE VALIDACIÓN');
    cy.contains('La cantidad de pasajeros debe ser mayor a cero').should('be.visible');
  });
});
