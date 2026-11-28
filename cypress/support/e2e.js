/// <reference types="cypress" />

Cypress.Commands.add('obtenerTokenCsrf', () => {
    cy.request('/login').then((respuesta) => {
        const documento = new DOMParser().parseFromString(respuesta.body, 'text/html');
        const token = documento.querySelector('input[name="_token"]')?.value;

        expect(token).to.be.a('string').and.not.be.empty;
        return token;
    });
});

Cypress.Commands.add('login', (email, password) => {
    cy.clearCookies();
    cy.obtenerTokenCsrf().then((token) => {
        cy.request({
            method: 'POST',
            url: '/login',
            form: true,
            body: {
                _token: token,
                email,
                password,
            },
        }).then((respuesta) => {
            expect(respuesta.status).to.be.within(200, 399);
            cy.visit('/');
        });
    });
});

Cypress.Commands.add('loginComoAdmin', () => {
    cy.env(['SEED_ADMIN_EMAIL', 'SEED_ADMIN_PASSWORD'], { timeout: 10000 }).then((credenciales) => {
        const email = credenciales.SEED_ADMIN_EMAIL || 'admin@cuscogo.test';
        const password = credenciales.SEED_ADMIN_PASSWORD || 'Admin12345!';

        cy.session(`admin-${email}`, () => {
            cy.login(email, password);
        });
        cy.visit('/sitios');
    });
});

Cypress.Commands.add('loginComoTurista', () => {
    cy.env(['SEED_TURISTA_EMAIL', 'SEED_TURISTA_PASSWORD'], { timeout: 10000 }).then((credenciales) => {
        const email = credenciales.SEED_TURISTA_EMAIL || 'turista@cuscogo.test';
        const password = credenciales.SEED_TURISTA_PASSWORD || 'Turista12345!';

        cy.session(`turista-${email}`, () => {
            cy.login(email, password);
        });
        cy.visit('/sitios/disponibilidad');
    });
});
