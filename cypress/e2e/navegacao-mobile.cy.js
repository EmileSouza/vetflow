describe('VetFlow - Navegacao do menu profissional', () => {
  const baseUrl = 'http://vetflow.test'

  const veterinario = {
    id: 9001,
    nome: 'Lucas Teste',
    email: 'lucas.qa@example.test',
    ativo: true,
    status_crmv: 'aprovado',
    email_verified_at: '2026-11-26T10:00:00.000Z'
  }

  function prepararAmbiente(largura) {
    cy.viewport(largura, 812)

    cy.intercept('GET', '**/api/me', {
      statusCode: 200,
      body: { veterinario }
    }).as('sessao')

    cy.intercept('GET', '**/api/agendamentos*', {
      statusCode: 200,
      body: { data: [] }
    }).as('agenda')

    cy.intercept('GET', '**/api/tutores*', {
      statusCode: 200,
      body: { data: [] }
    }).as('tutores')

    cy.intercept('GET', '**/api/pets*', {
      statusCode: 200,
      body: { data: [] }
    }).as('pets')

    cy.visit(`${baseUrl}/agenda`, {
      onBeforeLoad(win) {
        win.sessionStorage.setItem(
          'vetflow_token',
          'token-cypress-navegacao'
        )

        win.sessionStorage.setItem(
          'vetflow_user',
          JSON.stringify(veterinario)
        )
      }
    })

    cy.wait('@sessao')
    cy.wait('@agenda')
  }

  ;[375, 390].forEach((largura) => {
    it(`mobile ${largura}px: navega e fecha o menu`, () => {
      prepararAmbiente(largura)

      const toggle = '[data-cy="sidebar-toggle"]'
      const menu = '[data-cy="professional-sidebar"]'

      // Comeca fechado
      cy.get(toggle)
        .should('have.attr', 'aria-expanded', 'false')

      // Abre e escolhe Tutores
      cy.get(toggle).click()

      cy.get(menu)
        .find('nav')
        .contains('a', 'Tutores')
        .click()

      cy.wait('@tutores')

      cy.location('pathname')
        .should('eq', '/tutores')

      // Deve fechar depois da navegacao
      cy.get(toggle)
        .should('have.attr', 'aria-expanded', 'false')

      // Reabre e volta para Agenda
      cy.get(toggle).click()

      cy.get(menu)
        .find('nav')
        .contains('a', 'Agenda')
        .click()

      cy.wait('@agenda')

      cy.location('pathname')
        .should('eq', '/agenda')

      cy.get(toggle)
        .should('have.attr', 'aria-expanded', 'false')
    })
  })

  it('desktop: preserva menu recolhido entre paginas', () => {
    prepararAmbiente(1440)

    const toggle = '[data-cy="sidebar-toggle"]'

    cy.get(toggle)
      .should('have.attr', 'aria-expanded', 'true')

    // Recolher
    cy.get(toggle).click()

    cy.get(toggle)
      .should('have.attr', 'aria-expanded', 'false')

    // Navegar usando o cabecalho
    cy.contains('[data-cy="header-primary-action"]',
         'Novo agendamento')
      .click()

    cy.wait('@pets')

    cy.location('pathname')
      .should('eq', '/agenda/novo')

    // O menu continua recolhido
    cy.get(toggle)
      .should('have.attr', 'aria-expanded', 'false')

    // Abrir novamente
    cy.get(toggle).click()

    cy.get(toggle)
      .should('have.attr', 'aria-expanded', 'true')
  })
})
