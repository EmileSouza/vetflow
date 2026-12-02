
describe('VetFlow - Menu profissional retratil', () => {
  const baseUrl = 'http://vetflow.test'

  const veterinario = {
    id: 9001,
    nome: 'Lucas Teste',
    email: 'lucas.qa@example.test',
    ativo: true,
    status_crmv: 'aprovado',
    email_verified_at: '2026-11-26T10:00:00.000Z'
  }

  function abrirAgenda(largura, altura) {
    cy.viewport(largura, altura)

    cy.intercept('GET', '**/api/me', {
      statusCode: 200,
      body: { veterinario }
    }).as('sessao')

    cy.intercept('GET', '**/api/agendamentos', {
      statusCode: 200,
      body: { data: [] }
    }).as('agenda')

    cy.visit(`${baseUrl}/agenda`, {
      onBeforeLoad(win) {
        win.sessionStorage.setItem(
          'vetflow_token',
          'token-cypress-mobile-menu'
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

  it('desktop: recolhe e expande o menu', () => {
    abrirAgenda(1440, 900)

    cy.get('[data-cy="sidebar-toggle"]')
      .should('have.attr', 'aria-expanded', 'true')

    cy.get('[data-cy="professional-sidebar"]')
      .should('have.attr', 'aria-hidden', 'false')

    cy.get('main').then(($main) => {
      const larguraInicial =
        $main[0].getBoundingClientRect().width

      cy.get('[data-cy="sidebar-toggle"]').click()

      cy.get('[data-cy="professional-sidebar"]')
        .should('have.css', 'width', '0px')

      cy.get('main').should(($conteudo) => {
        const novaLargura =
          $conteudo[0].getBoundingClientRect().width

        expect(novaLargura)
          .to.be.greaterThan(larguraInicial + 150)
      })
    })

    cy.get('[data-cy="sidebar-toggle"]').click()

    cy.get('[data-cy="professional-sidebar"]')
      .should('have.css', 'width', '230px')
  })

  ;[375, 390].forEach((largura) => {
    it(`mobile ${largura}px: abre e fecha menu`, () => {
      abrirAgenda(largura, 812)

      // No celular, inicia fechado.
      cy.get('[data-cy="sidebar-toggle"]')
        .should('have.attr', 'aria-expanded', 'false')

      cy.get('[data-cy="professional-sidebar"]')
        .should('have.attr', 'aria-hidden', 'true')

      // Abrir
      cy.get('[data-cy="sidebar-toggle"]').click()

      cy.get('[data-cy="professional-sidebar"]')
        .should('have.attr', 'aria-hidden', 'false')

      cy.get('[data-cy="sidebar-overlay"]')
        .should('exist')

      // Fechar pelo X
      cy.get('[data-cy="sidebar-close"]').click()

      cy.get('[data-cy="sidebar-toggle"]')
        .should('have.attr', 'aria-expanded', 'false')

      // Reabrir e fechar tocando fora.
      cy.get('[data-cy="sidebar-toggle"]').click()

      cy.get('[data-cy="sidebar-overlay"]')
        .click('right')

      cy.get('[data-cy="sidebar-toggle"]')
        .should('have.attr', 'aria-expanded', 'false')
    })
  })
})
