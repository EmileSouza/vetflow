describe('VetFlow - Seguranca XSS', () => {
  const baseUrl = 'http://vetflow.test'

  const veterinario = {
    id: 9001,
    nome: 'Lucas Teste',
    email: 'lucas.qa@example.test',
    ativo: true,
    status_crmv: 'aprovado',
    email_verified_at: '2026-11-26T10:00:00.000Z'
  }

  // XSS-001
  it('exibe nome malicioso do pet como texto seguro', () => {
    const nomeMalicioso =
      '<img src="x" onerror="window.__vetflowXss = 1">'

    // Simular uma sessao profissional valida.
    cy.intercept('GET', '**/api/me', {
      statusCode: 200,
      body: { veterinario }
    }).as('sessao')

    // Simular dados recebidos da API.
    cy.intercept('GET', '**/api/agendamentos', {
      statusCode: 200,
      body: {
        data: [
          {
            id: 71,
            data_hora: '2026-12-10T09:30:00',
            tipo: 'Consulta',
            status: 'confirmado',
            observacao: 'Teste de seguranca',
            pet: {
              id: 10,
              nome: nomeMalicioso,
              tutor: {
                id: 20,
                nome: 'Ana Maria'
              }
            }
          }
        ]
      }
    }).as('agenda')

    cy.visit(`${baseUrl}/agenda`, {
      onBeforeLoad(win) {
        win.sessionStorage.setItem(
          'vetflow_token',
          'token-cypress-xss'
        )

        win.sessionStorage.setItem(
          'vetflow_user',
          JSON.stringify(veterinario)
        )

        win.__vetflowXss = 0
      }
    })

    cy.wait('@sessao')
    cy.wait('@agenda')

    // O nome precisa aparecer como texto literal.
    cy.get('[data-cy="agenda-item"]')
      .should('contain.text', nomeMalicioso)

    // O navegador nao pode criar a imagem
    // enviada dentro do nome do pet.
    cy.get('[data-cy="agenda-item"] img[src="x"]')
      .should('not.exist')

    // Nenhum codigo do payload pode ser executado.
    cy.window()
      .its('__vetflowXss')
      .should('eq', 0)
  })
})
