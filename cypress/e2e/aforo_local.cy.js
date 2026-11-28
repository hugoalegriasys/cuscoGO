/**
 * Pruebas E2E de CUS-01 contra http://127.0.0.1:8000.
 * Requiere BD sembrada y SENSOR_DRIVER=simulated para que machu-picchu devuelva 85 % (Alto).
 */

const PAGINA_AFORO = '/aforo';

const SELECTOR_FORMULARIO = '[data-cy="aforo-form"]';
const SELECTOR_SITIO = '[data-cy="aforo-sitio-select"]';
const SELECTOR_BTN_CONSULTAR = '[data-cy="aforo-consultar-btn"]';
const SELECTOR_ESTADO = '[data-cy="aforo-estado"]';
const SELECTOR_RESULTADO = '[data-cy="aforo-resultado"]';
const SELECTOR_NIVEL = '[data-cy="aforo-nivel"]';
const SELECTOR_DETALLE = '[data-cy="aforo-detalle"]';

const MENSAJE_SIN_SITIO = 'Selecciona un sitio para consultar el aforo.';

describe('CUS-01: Consulta de aforo en tiempo real', () => {
    beforeEach(() => {
        cy.visit(PAGINA_AFORO);
    });

    it('CA-01: carga la pantalla con el estado inicial y los sitios activos', () => {
        // Given: el navegador abrió /aforo con los sitios activos del seeder.
        // When: el usuario no realiza ninguna consulta.
        // Then: formulario, selector y botón son visibles; el resultado sigue oculto.
        cy.get(SELECTOR_FORMULARIO).should('be.visible');
        cy.get(SELECTOR_SITIO).should('be.visible');
        cy.get(SELECTOR_BTN_CONSULTAR).should('be.visible');
        cy.get(SELECTOR_SITIO).should('contain', 'Machu Picchu');
        cy.get(SELECTOR_ESTADO).should('be.visible').and('have.text', MENSAJE_SIN_SITIO);
        cy.get(SELECTOR_RESULTADO).should('not.be.visible');
        cy.get(SELECTOR_NIVEL).should('exist');
        cy.get(SELECTOR_DETALLE).should('exist');
    });

    it('CA-02: muestra el mensaje de validación al consultar sin seleccionar sitio', () => {
        // Given: el selector conserva la opción vacía por defecto.
        cy.get(SELECTOR_SITIO).should('have.value', '');

        // When: el usuario pulsa Consultar sin elegir sitio.
        cy.get(SELECTOR_BTN_CONSULTAR).click();

        // Then: se muestra el mensaje acordado y no se revela el resultado.
        cy.get(SELECTOR_ESTADO).should('be.visible').and('have.text', MENSAJE_SIN_SITIO);
        cy.get(SELECTOR_RESULTADO).should('not.be.visible');
    });

    it('CA-03: consulta machu-picchu y muestra el badge Alto', () => {
        // Given: interceptamos la petición para verificar la URL y el código HTTP.
        cy.intercept('GET', '/api/sitios/machu-picchu/aforo').as('consultaAforo');

        // When: se elige el slug y se envía la consulta.
        cy.get(SELECTOR_SITIO).select('machu-picchu');
        cy.get(SELECTOR_BTN_CONSULTAR).click();

        // Then: la API responde 200 y el badge muestra Alto (85 % del sensor simulado).
        cy.wait('@consultaAforo').its('response.statusCode').should('eq', 200);
        cy.get(SELECTOR_RESULTADO).should('be.visible');
        cy.get(SELECTOR_NIVEL).should('be.visible').and('have.text', 'Alto');
        cy.get(SELECTOR_DETALLE).should('contain.text', 'Machu Picchu');
    });
});
