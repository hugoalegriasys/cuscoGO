/**
 * Pruebas End-to-End del botón "Usar mi ubicación" del flujo unificado.
 * Comprueba en navegador real que el click guarda coordenadas, reordena las
 * tarjetas y muestra feedback, sin depender de la API autenticada de CUS-05.
 */

const SELECTOR_BTN_UBICACION = '[data-cy="btn-geolocalizar"]';
const SELECTOR_ESTADO = '#estado-ubicacion';
const SELECTOR_TARJETAS = '[data-cy="sitio-card"]';

describe('Flujo unificado: usar mi ubicación desde la portada', () => {
    beforeEach(() => {
        cy.clearLocalStorage();
        cy.visit('/');
    });

    it('CA-01: guarda la ubicación y reordena los sitios por distancia', () => {
        // Given: el navegador entrega Machu Picchu como ubicación actual.
        cy.window().then((ventana) => {
            cy.stub(ventana.navigator.geolocation, 'getCurrentPosition').callsFake((exito) => {
                exito({ coords: { latitude: -13.1631, longitude: -72.5450 } });
            });
        });

        // When: el visitante pulsa "Usar mi ubicación".
        cy.get(SELECTOR_BTN_UBICACION).click();

        // Then: se guarda en localStorage, se informa al usuario y hay tarjetas ordenadas.
        cy.get(SELECTOR_ESTADO).should('contain.text', 'Ubicación actualizada');
        cy.window().then((ventana) => {
            expect(ventana.localStorage.getItem('cuscoGO:latitud')).to.equal('-13.1631');
            expect(ventana.localStorage.getItem('cuscoGO:longitud')).to.equal('-72.545');
        });

        cy.get(SELECTOR_TARJETAS).should('have.length.at.least', 1);
        cy.get(SELECTOR_TARJETAS).then($tarjetas => {
            const distancias = [...$tarjetas].map(tarjeta => parseFloat(tarjeta.dataset.distancia));
            expect(distancias).to.deep.equal([...distancias].sort((a, b) => a - b));
        });
    });
});
