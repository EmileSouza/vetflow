describe('VetFlow - Historico de reagendamentos', () => {
  const baseUrl = 'http://vetflow.test'

  const veterinario = {
    id: 9001,
    nome: 'Lucas Teste',
    email: 'lucas.qa@example.test',
    ativo: true,
    status_crmv: 'aprovado',
    email_verified_at: '2026-11-26T10:00:00.000Z'
  }

  const agendamentoThor = {
    id: 71,
    data_hora: '2026-12-11T18:30:00Z',
    tipo: 'Consulta',
    status: 'confirmado',
    observacao: 'Consulta de rotina',
    pet: {
      id: 10,
      nome: 'Thor',
      tutor: {
        id: 20,
        nome: 'Mariana Oliveira'
      }
    }
  }

  const registroThor = {
    id: 101,
    agendamento_id: 71,
    veterinario_id: 9001,
    veterinario_nome: 'Lucas Teste',
    data_hora_anterior: '2026-12-10T17:00:00Z',
    data_hora_nova: '2026-12-11T18:30:00Z',
    motivo: 'Tutora solicitou alteração pelo WhatsApp.',
    created_at: '2026-12-03T14:31:55Z'
  }

  function prepararSessao(window) {
    window.sessionStorage.setItem(
      'vetflow_token',
      'token-cypress-historico'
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

  function abrirAgenda(agendamentos) {
    cy.intercept('GET', '**/api/agendamentos', {
      statusCode: 200,
      body: { data: agendamentos }
    }).as('listarAgenda')

    cy.visit(`${baseUrl}/agenda`, {
      onBeforeLoad: prepararSessao
    })

    cy.wait('@sessao')
    cy.wait('@listarAgenda')

    cy.get('[data-cy="agenda-item"]')
      .should('have.length', agendamentos.length)
  }

  // CT-CYP-HIST-001
  // O historico real da API aparece nos detalhes.
  it('mostra o historico de reagendamento do Thor', () => {
    cy.intercept(
      'GET',
      '**/api/agendamentos/71/remarcacoes',
      {
        statusCode: 200,
        body: {
          data: [registroThor]
        }
      }
    ).as('historicoThor')

    abrirAgenda([agendamentoThor])

    cy.contains('Thor').should('be.visible')

    // O historico so aparece ao abrir os detalhes.
    cy.get('[data-cy="agenda-historico"]')
      .should('not.exist')

    cy.get('[data-cy="agenda-menu-acoes"]')
      .should('be.visible')
      .click()

    cy.get('[data-cy="agenda-ver"]')
      .should('be.visible')
      .click()

    cy.wait('@historicoThor')
      .its('response.statusCode')
      .should('eq', 200)

    cy.get('[data-cy="agenda-historico"]')
      .should('be.visible')

    cy.contains('Histórico de reagendamentos')
      .should('be.visible')

    cy.get('[data-cy="agenda-historico-item"]')
      .should('have.length', 1)
      .and('contain.text', '10/12/2026')
      .and('contain.text', '14:00')
      .and('contain.text', '11/12/2026')
      .and('contain.text', '15:30')
      .and(
        'contain.text',
        'Tutora solicitou alteração pelo WhatsApp.'
      )
      .and('contain.text', 'Lucas Teste')

    // Ocultar os detalhes esconde o historico.
    cy.get('[data-cy="agenda-menu-acoes"]')
      .should('be.visible')
      .click()

    cy.get('[data-cy="agenda-ver"]')
      .should('be.visible')
      .click()

    cy.get('[data-cy="agenda-historico"]')
      .should('not.exist')
  })

  // CT-CYP-HIST-002
  // Uma consulta sem remarcacoes deve mostrar estado vazio.
  it('mostra mensagem quando nao existe historico', () => {
    const agendamentoFifi = {
      ...agendamentoThor,
      id: 72,
      data_hora: '2026-12-12T12:00:00Z',
      pet: {
        id: 11,
        nome: 'Fifi',
        tutor: {
          id: 21,
          nome: 'Ana Maria'
        }
      }
    }

    cy.intercept(
      'GET',
      '**/api/agendamentos/72/remarcacoes',
      {
        statusCode: 200,
        body: {
          data: []
        }
      }
    ).as('historicoVazio')

    abrirAgenda([agendamentoFifi])

    cy.get('[data-cy="agenda-menu-acoes"]')
      .should('be.visible')
      .click()

    cy.get('[data-cy="agenda-ver"]')
      .should('be.visible')
      .click()

    cy.wait('@historicoVazio')

    cy.get('[data-cy="agenda-historico-vazio"]')
      .should('be.visible')
      .and(
        'contain.text',
        'Nenhuma remarcação registrada'
      )

    cy.get('[data-cy="agenda-historico-item"]')
      .should('not.exist')
  })

  // CT-CYP-HIST-003
  // Se a API falhar, permitir tentar novamente.
  it('mostra erro e recupera o historico ao tentar novamente', () => {
    let quantidadeChamadas = 0

    cy.intercept(
      'GET',
      '**/api/agendamentos/71/remarcacoes',
      (req) => {
        quantidadeChamadas++

        if (quantidadeChamadas === 1) {
          req.reply({
            statusCode: 500,
            body: {
              message: 'Erro temporário ao buscar histórico.'
            }
          })

          return
        }

        req.reply({
          statusCode: 200,
          body: {
            data: [registroThor]
          }
        })
      }
    ).as('consultarHistorico')

    abrirAgenda([agendamentoThor])

    cy.get('[data-cy="agenda-menu-acoes"]')
      .should('be.visible')
      .click()

    cy.get('[data-cy="agenda-ver"]')
      .should('be.visible')
      .click()

    cy.wait('@consultarHistorico')
      .its('response.statusCode')
      .should('eq', 500)

    // O erro deve aparecer, sem fingir que
    // a consulta nunca foi reagendada.
    cy.get('[data-cy="agenda-historico"]')
      .find('[role="alert"]')
      .should('be.visible')

    cy.get('[data-cy="agenda-historico"]')
      .contains('button', 'Tentar novamente')
      .click()

    cy.wait('@consultarHistorico')
      .its('response.statusCode')
      .should('eq', 200)

    cy.get('[data-cy="agenda-historico-item"]')
      .should('have.length', 1)
      .and(
        'contain.text',
        'Tutora solicitou alteração pelo WhatsApp.'
      )

    cy.get('[data-cy="agenda-historico"]')
      .find('[role="alert"]')
      .should('not.exist')
  })
})
