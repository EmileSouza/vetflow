describe('VetFlow - Agenda Esmeralda', () => {
  const baseUrl = 'http://vetflow.test'

  const veterinario = {
    id: 9001,
    nome: 'Lucas Teste',
    email: 'lucas.qa@example.test',
    ativo: true,
    status_crmv: 'aprovado',
    email_verified_at: '2026-11-26T10:00:00.000Z'
  }

  const fifi = {
    id: 10,
    nome: 'Fifi',
    especie: 'Gato',
    raca: 'Siamês',
    tutor: {
      id: 20,
      nome: 'Ana Maria'
    }
  }

  const thor = {
    id: 11,
    nome: 'Thor',
    especie: 'Cachorro',
    raca: 'Golden Retriever',
    tutor: {
      id: 21,
      nome: 'Mariana Oliveira'
    }
  }

  const lulu = {
    id: 12,
    nome: 'Lulu',
    especie: 'Gato',
    tutor: {
      id: 22,
      nome: 'Juliano Souza'
    }
  }

  const agendamentos = [
    {
      id: 71,
      pet: fifi,
      tipo: 'Vacinação',
      status: 'pendente',
      data_hora: '2026-12-21T12:00:00Z',
      atendimento_em_andamento: false
    },
    {
      id: 72,
      pet: thor,
      tipo: 'Retorno',
      status: 'confirmado',
      data_hora: '2026-12-21T13:00:00Z',
      atendimento_em_andamento: true
    },
    {
      id: 73,
      pet: fifi,
      tipo: 'Consulta de rotina',
      status: 'concluido',
      data_hora: '2026-12-10T12:00:00Z',
      atendimento_em_andamento: false
    },
    {
      id: 74,
      pet: lulu,
      tipo: 'Avaliação',
      status: 'cancelado',
      data_hora: '2026-12-18T14:00:00Z',
      atendimento_em_andamento: false
    },
    {
      id: 75,
      pet: thor,
      tipo: 'Check-up',
      status: 'confirmado',
      data_hora: '2026-12-22T15:00:00Z',
      atendimento_em_andamento: false
    }
  ]

  const seletor = nome => `[data-cy="${nome}"]`

  function verificarContadores(total, realizar, concluidos, cancelados) {
    cy.get(seletor('agenda-total'))
      .should('have.text', total.toString())

    cy.get(seletor('agenda-total-a-realizar'))
      .should('have.text', realizar.toString())

    cy.get(seletor('agenda-total-concluidos'))
      .should('have.text', concluidos.toString())

    cy.get(seletor('agenda-total-cancelados'))
      .should('have.text', cancelados.toString())
  }

  function abrirMenu(tipo) {
    cy.contains(seletor('agenda-item'), tipo)
      .find(seletor('agenda-menu-acoes'))
      .click()

    cy.get(seletor('agenda-menu-opcoes'))
      .should('be.visible')
  }

  function abrirCancelamento() {
    abrirMenu('Vacinação')

    cy.get(seletor('agenda-cancelar'))
      .click()

    cy.get(seletor('agenda-modal-cancelamento'))
      .should('be.visible')
  }

  beforeEach(() => {
    cy.clock(
      new Date('2026-12-18T12:00:00Z').getTime(),
      ['Date']
    )

    cy.intercept('GET', '**/api/me', {
      statusCode: 200,
      body: { veterinario }
    }).as('sessao')

    cy.intercept('GET', '**/api/agendamentos', {
      statusCode: 200,
      body: {
        data: agendamentos
      }
    }).as('listarAgenda')

    cy.intercept(
      'POST',
      '**/api/agendamentos/*/cancelar',
      request => {
        request.reply({
          statusCode: 200,
          body: {
            message: 'Agendamento cancelado com sucesso.',
            data: {
              id: 71,
              status: 'cancelado',
              motivo_cancelamento: request.body.motivo
            }
          }
        })
      }
    ).as('cancelar')

    cy.visit(`${baseUrl}/agenda`, {
      onBeforeLoad(window) {
        window.sessionStorage.setItem(
          'vetflow_token',
          'token-cypress-agenda-esmeralda'
        )

        window.sessionStorage.setItem(
          'vetflow_user',
          JSON.stringify(veterinario)
        )
      }
    })

    cy.wait('@sessao')
    cy.wait('@listarAgenda')
  })

  // AGENDA-005
  it('agrupa pacientes e preserva os contadores durante os filtros', () => {
    verificarContadores(5, 3, 1, 1)

    cy.get(seletor('agenda-grupo-pet'))
      .should('have.length', 3)

    cy.get(seletor('agenda-item'))
      .should('have.length', 5)

    cy.get(seletor('agenda-busca'))
      .type('Fifi')

    cy.get(seletor('agenda-grupo-pet'))
      .should('have.length', 1)

    cy.get(seletor('agenda-item'))
      .should('have.length', 2)

    verificarContadores(5, 3, 1, 1)

    cy.get(seletor('agenda-busca'))
      .clear()

    cy.get(seletor('agenda-filtro-status'))
      .select('cancelado')

    cy.get(seletor('agenda-item'))
      .should('have.length', 1)
      .and('contain.text', 'Avaliação')

    verificarContadores(5, 3, 1, 1)

    cy.get(seletor('agenda-limpar-filtros'))
      .click()

    cy.get(seletor('agenda-item'))
      .should('have.length', 5)
  })

  // AGENDA-006
  it('protege atendimentos que ja possuem rascunho', () => {
    cy.contains(seletor('agenda-item'), 'Retorno')
      .within(() => {
        cy.get(seletor('agenda-atendimento-em-andamento'))
          .should('be.visible')
          .and('contain.text', 'Em andamento')

        cy.get(seletor('agenda-iniciar-atendimento'))
          .should('contain.text', 'Continuar atendimento')
      })

    abrirMenu('Retorno')

    cy.get(seletor('agenda-menu-opcoes'))
      .within(() => {
        cy.get(seletor('agenda-ver'))
          .should('be.visible')

        cy.get(seletor('agenda-reagendar'))
          .should('not.exist')

        cy.get(seletor('agenda-cancelar'))
          .should('not.exist')
      })
  })

  // AGENDA-007
  it('rejeita motivo invalido e permite desistir do cancelamento', () => {
    abrirCancelamento()

    cy.get(seletor('agenda-confirmar-cancelamento'))
      .click()

    cy.get(seletor('agenda-modal-cancelamento'))
      .should('be.visible')

    cy.get(seletor('agenda-motivo-cancelamento'))
      .type('ab')

    cy.get(seletor('agenda-confirmar-cancelamento'))
      .click()

    cy.get(seletor('agenda-modal-cancelamento'))
      .should('be.visible')

    cy.get('@cancelar.all')
      .should('have.length', 0)

    cy.get(seletor('agenda-manter-agendamento'))
      .click()

    cy.get('body')
      .find(`${seletor('agenda-modal-cancelamento')}:visible`)
      .should('not.exist')

    cy.contains(seletor('agenda-item'), 'Vacinação')
      .should('contain.text', 'Pendente')

    verificarContadores(5, 3, 1, 1)

    cy.get('@cancelar.all')
      .should('have.length', 0)
  })

  // AGENDA-008
  it('cancela agendamento e atualiza os indicadores', () => {
    verificarContadores(5, 3, 1, 1)

    abrirCancelamento()

    const motivo = 'Cancelamento solicitado pelo tutor'

    cy.get(seletor('agenda-motivo-cancelamento'))
      .type(motivo)

    cy.get(seletor('agenda-confirmar-cancelamento'))
      .click()

    cy.wait('@cancelar').then(({ request, response }) => {
      expect(request.url)
        .to.include('/api/agendamentos/71/cancelar')

      expect(request.body.motivo)
        .to.equal(motivo)

      expect(response.statusCode)
        .to.equal(200)
    })

    cy.get('body')
      .find(`${seletor('agenda-modal-cancelamento')}:visible`)
      .should('not.exist')

    cy.get(seletor('agenda-mensagem-sucesso'))
      .should('be.visible')
      .and('contain.text', 'Agendamento cancelado com sucesso')

    cy.contains(seletor('agenda-item'), 'Vacinação')
      .should('contain.text', 'Cancelado')

    verificarContadores(5, 2, 1, 2)

    abrirMenu('Vacinação')

    cy.get(seletor('agenda-reagendar'))
      .should('not.exist')

    cy.get(seletor('agenda-cancelar'))
      .should('not.exist')
  })
})