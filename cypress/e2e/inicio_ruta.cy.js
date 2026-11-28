/**
 * Pruebas End-to-End del trazado de ruta con OSRM desde la portada.
 * Se simula la geolocalización y la respuesta del servidor público para no
 * depender de red, permisos del navegador ni del tráfico real.
 */

const SELECTOR_BTN_UBICACION = '[data-cy="btn-geolocalizar"]';
const SELECTOR_BTN_RUTA = '[data-cy="btn-ruta-sitio"]';
const SELECTOR_TARJETA_RUTA = '[data-cy="tarjeta-ruta"]';

describe('Flujo unificado: trazar ruta desde mi ubicación', () => {
    beforeEach(() => {
        cy.clearLocalStorage();
        cy.visit('/');
    });

    it('CA-02: dibuja la ruta, muestra distancia/tiempo y permite limpiarla', () => {
        cy.window().then((ventana) => {
            cy.stub(ventana.navigator.geolocation, 'getCurrentPosition').callsFake((exito) => {
                exito({
                    coords: {
                        latitude: -13.5167,
                        longitude: -71.9781,
                        accuracy: 25,
                    },
                });
            });

            const fetchOriginal = ventana.fetch.bind(ventana);
            cy.stub(ventana, 'fetch').callsFake((url, opciones) => {
                if (String(url).includes('router.project-osrm.org')) {
                    const respuesta = {
                        code: 'Ok',
                        routes: [{
                            distance: 8600,
                            duration: 1260,
                            geometry: {
                                type: 'LineString',
                                coordinates: [
                                    [-71.9781, -13.5167],
                                    [-71.9700, -13.5200],
                                    [-71.9650, -13.5250],
                                ],
                            },
                        }],
                    };

                    return Promise.resolve(new ventana.Response(JSON.stringify(respuesta), {
                        status: 200,
                        headers: { 'Content-Type': 'application/json' },
                    }));
                }

                return fetchOriginal(url, opciones);
            });
        });

        // Given: el visitante activa su ubicación.
        cy.get(SELECTOR_BTN_UBICACION).click();
        cy.get('#estado-ubicacion').should('contain.text', 'Ubicación actualizada');
        cy.get('.leaflet-marker-icon.usu-marcador').should('have.length', 1);

        // When: pide "Cómo llegar" desde la lista lateral.
        cy.get(SELECTOR_BTN_RUTA).first().click();

        // Then: aparece la tarjeta con la distancia y el tiempo de OSRM.
        cy.get(SELECTOR_TARJETA_RUTA).should('not.have.class', 'hidden');
        cy.get('#ruta-distancia').should('have.text', '8.6 km');
        cy.get('#ruta-tiempo').should('have.text', '21 min');
        cy.get('#ruta-google').should('have.attr', 'href').and('include', 'google.com/maps/dir');
        cy.get('.leaflet-overlay-pane path.ruta-polilinea[stroke="#1a73e8"]').should('exist');

        // El punto azul conserva su popup y no se duplica al reconsultar.
        cy.get('.leaflet-marker-icon.usu-marcador').click();
        cy.get('.leaflet-popup-content').should('contain.text', 'Tu ubicación actual');
        cy.get(SELECTOR_BTN_UBICACION).click();
        cy.get('.leaflet-marker-icon.usu-marcador').should('have.length', 1);

        // El selector de capas cambia a satélite.
        cy.get('[data-cy="capa-satelite"]').click();
        cy.get('[data-cy="capa-satelite"]').should('have.attr', 'aria-pressed', 'true');
        cy.get('.leaflet-tile-pane img[src*="arcgisonline"]').should('exist');

        // Y la ruta se puede limpiar por completo.
        cy.get('[data-cy="btn-limpiar-ruta"]').click();
        cy.get(SELECTOR_TARJETA_RUTA).should('have.class', 'hidden');
        cy.get('.leaflet-overlay-pane path.ruta-polilinea').should('not.exist');
    });
});
