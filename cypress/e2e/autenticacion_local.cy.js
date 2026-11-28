/**
 * Pruebas End-to-End de CUS-07 con Cypress.
 * Cubren registro turista, login web, cierre de sesión y barrera por rol
 * contra el servidor real en http://127.0.0.1:8000.
 */

const obtenerTokenCsrfDesde = (url) => cy.request(url).then((respuesta) => {
    const documento = new DOMParser().parseFromString(respuesta.body, 'text/html');
    const token = documento.querySelector('input[name="_token"]')?.value;

    expect(token).to.be.a('string').and.not.be.empty;
    return token;
});

describe('CUS-07: Autenticación, Registro y Control de Acceso por Roles', () => {
    it('CA-01: registra un turista desde el navegador', () => {
        const correo = `turista-${Date.now()}@cuscogo.test`;

        obtenerTokenCsrfDesde('/register').then((token) => {
            cy.request({
                method: 'POST',
                url: '/register',
                form: true,
                body: {
                    _token: token,
                    name: 'Turista Cypress',
                    email: correo,
                    password: 'Turista12345!',
                    password_confirmation: 'Turista12345!',
                },
            }).then((respuesta) => {
                expect(respuesta.status).to.be.within(200, 399);
                cy.visit('/sitios/disponibilidad');
                cy.get('[data-cy="logout-button"]').should('be.visible');
            });
        });
    });

    it('CA-02: rechaza un intento de registro con rol admin', () => {
        const correo = `manipulador-${Date.now()}@cuscogo.test`;

        obtenerTokenCsrfDesde('/register').then((token) => {
            cy.request({
                method: 'POST',
                url: '/register',
                form: true,
                failOnStatusCode: false,
                followRedirect: false,
                body: {
                    _token: token,
                    name: 'Manipulador',
                    email: correo,
                    password: 'Turista12345!',
                    password_confirmation: 'Turista12345!',
                    role: 'admin',
                },
            }).then((respuesta) => {
                expect(respuesta.status).to.equal(302);
                cy.visit('/register');
                cy.get('[data-cy="register-error"]').should('contain.text', 'No está permitido seleccionar un rol');
            });
        });
    });

    it('CA-03: inicia y cierra sesión con el formulario web', () => {
        cy.env(['SEED_TURISTA_EMAIL', 'SEED_TURISTA_PASSWORD'], { timeout: 10000 }).then((credenciales) => {
            cy.login(
                credenciales.SEED_TURISTA_EMAIL || 'turista@cuscogo.test',
                credenciales.SEED_TURISTA_PASSWORD || 'Turista12345!',
            );
        });
        cy.visit('/sitios/disponibilidad');

        cy.get('[data-cy="logout-button"]').should('be.visible').click();
        cy.get('[data-cy="login-form"]').should('be.visible');
        cy.contains('Cerraste sesión correctamente.').should('be.visible');
    });

    it('CA-04: bloquea el catálogo administrativo para un turista', () => {
        cy.loginComoTurista();

        cy.visit('/sitios', { failOnStatusCode: false });
        cy.contains('Acceso denegado').should('be.visible');
    });

    it('CA-05: bloquea las vistas de turista para un administrador', () => {
        cy.loginComoAdmin();

        cy.visit('/sitios/disponibilidad', { failOnStatusCode: false });
        cy.contains('Acceso denegado').should('be.visible');
    });
});
