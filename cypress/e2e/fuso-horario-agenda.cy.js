describe('VetFlow - Fuso horario da Agenda', () => {
  const baseUrl = 'http://vetflow.test'

  const veterinario = {
    id: 9001,
    nome: 'Lucas Teste',
    email: 'lucas.qa@example.test',
    ativo: true,
    status_crmv: 'aprovado',
    email_verified_at: '2026-11-26T10:00:00.000Z'
  }

  function criarAgendamento(id, nome, dataHora) {
    return {
      id,
      data_hora: dataHora,
      tipo: 'Consulta',
      status: 'confirmado',
      observacao: 'Teste de fuso horario',
      pet: {
        id: id + 100,
        nome,
        tutor: {
          id: id + 200,
          nome: 'Tutor Teste'
        }
      }
    }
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
      body: {
        data: agendamentos
      }
    }).as('listarAgenda')

    cy.visit(`${baseUrl}/agenda`, {
      onBeforeLoad(window) {
        window.sessionStorage.setItem(
          'vetflow_token',
          'token-cypress-fuso'
        )

        window.sessionStorage.setItem(
          'vetflow_user',
          JSON.stringify(veterinario)
        )
      }
    })

    cy.wait('@sessao')
    cy.wait('@listarAgenda')
  }

  function verificarHorario(nome, data, hora) {
    cy.contains('[data-cy="agenda-item"]', nome)
      .should('be.visible')
      .and('contain.text', data)
      .and('contain.text', hora)
  }

  // CT-CYP-FUSO-001
  it('converte uma consulta UTC para o horario brasileiro', () => {
    abrirAgenda([
      criarAgendamento(
        71,
        'Fifi',
        '2026-12-21T12:30:00Z'
      )
    ])

    verificarHorario(
      'Fifi',
      '21/12/2026',
      '09:30'
    )
  })

  // CT-CYP-FUSO-002
  it('converte corretamente a virada do dia', () => {
    abrirAgenda([
      criarAgendamento(
        72,
        'Thor',
        '2026-12-22T01:00:00Z'
      )
    ])

    verificarHorario(
      'Thor',
      '21/12/2026',
      '22:00'
    )
  })

  // CT-CYP-FUSO-003
  it('converte corretamente a virada do ano', () => {
    abrirAgenda([
      criarAgendamento(
        73,
        'Mel',
        '2027-01-01T01:00:00Z'
      )
    ])

    verificarHorario(
      'Mel',
      '31/12/2026',
      '22:00'
    )
  })

  // CT-CYP-FUSO-004
  it('respeita datas com offset brasileiro explicito', () => {
    abrirAgenda([
      criarAgendamento(
        74,
        'Nina',
        '2026-12-21T14:30:00-03:00'
      )
    ])

    verificarHorario(
      'Nina',
      '21/12/2026',
      '14:30'
    )
  })

  // CT-CYP-FUSO-005
  it('exibe o mesmo horario para instantes equivalentes', () => {
    abrirAgenda([
      criarAgendamento(
        75,
        'Fifi',
        '2026-12-21T17:30:00Z'
      ),
      criarAgendamento(
        76,
        'Thor',
        '2026-12-21T14:30:00-03:00'
      )
    ])

    cy.get('[data-cy="agenda-item"]')
      .should('have.length', 2)

    verificarHorario(
      'Fifi',
      '21/12/2026',
      '14:30'
    )

    verificarHorario(
      'Thor',
      '21/12/2026',
      '14:30'
    )
  })

  // CT-CYP-FUSO-006
  it('nao interpreta silenciosamente datas sem fuso', () => {
    abrirAgenda([
      criarAgendamento(
        77,
        'Bob',
        '2026-12-21T14:30:00'
      )
    ])

    cy.contains('[data-cy="agenda-item"]', 'Bob')
      .should('be.visible')
      .and('contain.text', 'Data não informada')
      .and('contain.text', '--:--')
      .and('not.contain.text', '14:30')
  })
})
