describe('VetFlow - Agenda profissional', () => {
  const baseUrl = 'http://vetflow.test'

  const veterinario = {
    id: 9001,
    nome: 'Lucas Teste',
    email: 'lucas.qa@example.test',
    ativo: true,
    status_crmv: 'aprovado',
    email_verified_at: '2026-11-26T10:00:00.000Z'
  }

  function prepararSessao(window) {
    window.sessionStorage.setItem(
      'vetflow_token',
      'token-cypress-agenda'
    )

    window.sessionStorage.setItem(
      'vetflow_user',
      JSON.stringify(veterinario)
    )
  }

  beforeEach(() => {
    cy.intercept('GET', '**/api/me', {
      statusCode: 200,
      body: { veterinario }
    }).as('sessao')
  })

  function abrirAgenda() {
    cy.visit(`${baseUrl}/agenda`, {
      onBeforeLoad: prepararSessao
    })

    cy.wait('@sessao')
  }

  // AGENDA-001
  it('mostra agendamentos reais da API', () => {
    cy.intercept('GET', '**/api/agendamentos', {
      statusCode: 200,
      body: {
        data: [
          {
            id: 71,
            data_hora: '2026-12-10T12:30:00Z',
            tipo: 'Vacinação',
            status: 'confirmado',
            observacao: 'Reforço de vacina',
            pet: {
              id: 10,
              nome: 'Fifi',
              tutor: {
                id: 20,
                nome: 'Ana Maria'
              }
            }
          }
        ]
      }
    }).as('listarAgenda')

    abrirAgenda()

    cy.wait('@listarAgenda')

    cy.get('[data-cy="agenda-item"]')
      .should('have.length', 1)

    cy.contains('Fifi').should('be.visible')
    cy.contains('Ana Maria').should('be.visible')
    cy.contains('09:30').should('be.visible')
    cy.contains('Vacinação').should('be.visible')

    cy.contains('Mel').should('not.exist')
    cy.contains('Nina').should('not.exist')
    cy.contains('Thor').should('not.exist')

    // Simula o historico de remarcacoes.
    cy.intercept(
      'GET',
      '**/api/agendamentos/71/remarcacoes',
      {
        statusCode: 200,
        body: {
          data: []
        }
      }
    ).as('historicoRemarcacoes')

    // Abre o novo menu de tres pontinhos.
    cy.get('[data-cy="agenda-menu-acoes"]')
      .should('be.visible')
      .click()

    cy.get('[data-cy="agenda-menu-opcoes"]')
      .should('be.visible')

    cy.get('[data-cy="agenda-ver"]')
      .should('contain.text', 'Ver detalhes')
      .click()

    cy.wait('@historicoRemarcacoes')
      .its('response.statusCode')
      .should('eq', 200)

    cy.contains('Reforço de vacina')
      .should('be.visible')
  })

  // AGENDA-002
  it('mostra estado vazio sem atendimentos fictícios', () => {
    cy.intercept('GET', '**/api/agendamentos', {
      statusCode: 200,
      body: {
        data: []
      }
    }).as('listarAgenda')

    abrirAgenda()

    cy.wait('@listarAgenda')

    cy.get('[data-cy="agenda-vazia"]')
      .should('be.visible')

    cy.contains('Nenhum agendamento cadastrado')
      .should('be.visible')

    cy.get('[data-cy="agenda-item"]')
      .should('not.exist')

    const hoje = new Intl.DateTimeFormat('pt-BR', {
      timeZone: 'America/Sao_Paulo',
      day: 'numeric',
      month: 'long'
    }).format(new Date())

    cy.get('[data-cy="agenda-hoje"]')
      .should('contain.text', hoje)
  })

  // AGENDA-003
  it('mostra erro quando a API não responde', () => {
    cy.intercept('GET', '**/api/agendamentos', {
      statusCode: 500,
      body: {
        message: 'Erro de teste'
      }
    }).as('erroAgenda')

    abrirAgenda()

    cy.wait('@erroAgenda')

    cy.contains('Não foi possível consultar sua agenda.')
      .should('be.visible')

    cy.get('[data-cy="agenda-item"]')
      .should('not.exist')
  })

  // AGENDA-004
  it('encerra a sessão quando o token expira', () => {
    // Simula a API recusando o token.
    cy.intercept('GET', '**/api/agendamentos', {
      statusCode: 401,
      body: {
        message: 'Unauthenticated.'
      }
    }).as('sessaoExpirada')

    // Abre a agenda com uma sessão fictícia.
    abrirAgenda()

    // Confirma que a API retornou 401.
    cy.wait('@sessaoExpirada')
      .its('response.statusCode')
      .should('eq', 401)

    // O usuário deve voltar à tela de login.
    cy.location('pathname')
      .should('eq', '/login')

    // O token e os dados antigos devem ser removidos.
    cy.window().should((window) => {
      expect(
        window.sessionStorage.getItem('vetflow_token')
      ).to.be.null

      expect(
        window.sessionStorage.getItem('vetflow_user')
      ).to.be.null
    })
  })
})
