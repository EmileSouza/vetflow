describe('VetFlow - Reagendamento pela Agenda', () => {
  const baseUrl = 'http://vetflow.test'

  const veterinario = {
    id: 9001,
    nome: 'Lucas Teste',
    email: 'lucas.qa@example.test',
    ativo: true,
    status_crmv: 'aprovado',
    email_verified_at: '2026-11-26T10:00:00.000Z'
  }

  function dataFutura(dias) {
    const partes = new Intl.DateTimeFormat('en-GB', {
      timeZone: 'America/Sao_Paulo',
      year: 'numeric',
      month: '2-digit',
      day: '2-digit'
    }).formatToParts(new Date())

    const valores = Object.fromEntries(
      partes.map(({ type, value }) => [type, value])
    )

    const data = new Date(Date.UTC(
      Number(valores.year),
      Number(valores.month) - 1,
      Number(valores.day) + dias
    ))

    return data.toISOString().slice(0, 10)
  }

  // O mock simula a conversao do Laravel para UTC.
  // As datas contemporaneas destes testes usam UTC-03:00.
  function paraUtc(dataHoraLocal) {
    return new Date(
      `${dataHoraLocal}-03:00`
    ).toISOString()
  }

  function criarAgendamento(status = 'confirmado') {
    return {
      id: 71,
      data_hora: paraUtc(`${dataFutura(7)}T14:00:00`),
      tipo: 'Consulta',
      status,
      observacao: 'Consulta da Fifi',
      pet: {
        id: 10,
        nome: 'Fifi',
        tutor: {
          id: 20,
          nome: 'Ana Maria'
        }
      }
    }
  }

  function prepararSessao(window) {
    window.sessionStorage.setItem(
      'vetflow_token',
      'token-cypress-reagendamento'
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
    cy.wait('@listarAgenda')
  }

  // CT-CYP-REM-001
  // Abre o formulario, envia PATCH e atualiza a Agenda.
  it('reagenda a Fifi e mostra a nova data', () => {
    let agendamentoAtual = criarAgendamento()

    const novaData = dataFutura(8)
    const novaDataHora = `${novaData}T15:30:00`
    const motivo = 'Tutor solicitou pelo WhatsApp'

    cy.intercept('GET', '**/api/agendamentos', (req) => {
      req.reply({
        statusCode: 200,
        body: {
          data: [agendamentoAtual]
        }
      })
    }).as('listarAgenda')

    cy.intercept(
      'PATCH',
      '**/api/agendamentos/71',
      (req) => {
        agendamentoAtual = {
          ...agendamentoAtual,
          data_hora: paraUtc(req.body.data_hora)
        }

        req.reply({
          statusCode: 200,
          body: agendamentoAtual
        })
      }
    ).as('reagendar')

    abrirAgenda()

    cy.contains('Fifi').should('be.visible')
    cy.contains('14:00').should('be.visible')

    cy.get('[data-cy="agenda-menu-acoes"]')
      .should('be.visible')
      .click()

    cy.get('[data-cy="agenda-reagendar"]')
      .should('be.visible')
      .click()

    cy.get('[data-cy="agenda-form-reagendar"]')
      .should('be.visible')

    cy.get('[data-cy="reagendar-data"]')
      .should('have.value', dataFutura(7))

    cy.get('[data-cy="reagendar-hora"]')
      .should('have.value', '14:00')

    cy.get('[data-cy="reagendar-data"]')
      .clear()
      .type(novaData)

    cy.get('[data-cy="reagendar-hora"]')
      .clear()
      .type('15:30')

    cy.get('[data-cy="reagendar-motivo"]')
      .type(motivo)

    cy.get('[data-cy="reagendar-salvar"]').click()

    cy.wait('@reagendar')
      .its('request.body')
      .should('deep.equal', {
        data_hora: novaDataHora,
        motivo_remarcacao: motivo
      })

    // A tela deve consultar a Agenda novamente.
    cy.wait('@listarAgenda')

    cy.contains('Consulta reagendada com sucesso.')
      .should('be.visible')

    cy.get('[data-cy="agenda-item"]')
      .should('contain.text', '15:30')

    const [ano, mes, dia] = novaData.split('-')

    cy.get('[data-cy="agenda-item"]')
      .should('contain.text', `${dia}/${mes}/${ano}`)

    cy.get('[data-cy="agenda-form-reagendar"]')
      .should('not.exist')
  })

  // CT-CYP-REM-002
  // Exibe erro e nao altera a Agenda quando a API recusa.
  it('mantem a consulta original quando existe conflito', () => {
    const agendamento = criarAgendamento()

    cy.intercept('GET', '**/api/agendamentos', {
      statusCode: 200,
      body: {
        data: [agendamento]
      }
    }).as('listarAgenda')

    cy.intercept('PATCH', '**/api/agendamentos/71', {
      statusCode: 422,
      body: {
        message: 'Você já possui um agendamento neste horário.',
        errors: {
          data_hora: [
            'Você já possui um agendamento neste horário.'
          ]
        }
      }
    }).as('reagendamentoNegado')

    abrirAgenda()

    cy.get('[data-cy="agenda-menu-acoes"]')
      .should('be.visible')
      .click()

    cy.get('[data-cy="agenda-reagendar"]')
      .should('be.visible')
      .click()

    cy.get('[data-cy="reagendar-data"]')
      .clear()
      .type(dataFutura(8))

    cy.get('[data-cy="reagendar-hora"]')
      .clear()
      .type('15:30')

    cy.get('[data-cy="reagendar-motivo"]')
      .type('Tutor solicitou outro horário')

    cy.get('[data-cy="reagendar-salvar"]').click()

    cy.wait('@reagendamentoNegado')
      .its('response.statusCode')
      .should('eq', 422)

    // O formulario permanece aberto para correcao.
    cy.get('[data-cy="agenda-form-reagendar"]')
      .should('be.visible')

    // O agendamento continua com o horario anterior.
    cy.get('[data-cy="agenda-item"]')
      .should('contain.text', '14:00')

    cy.contains('Consulta reagendada com sucesso.')
      .should('not.exist')
  })

  // CT-CYP-REM-003
  // Consultas encerradas nao podem ser remarcadas.
  it('nao permite reagendar consultas encerradas', () => {
    const cancelado = {
      ...criarAgendamento('cancelado'),
      id: 71
    }

    const concluido = {
      ...criarAgendamento('concluido'),
      id: 72,
      data_hora: paraUtc(`${dataFutura(9)}T10:00:00`)
    }

    cy.intercept('GET', '**/api/agendamentos', {
      statusCode: 200,
      body: {
        data: [cancelado, concluido]
      }
    }).as('listarAgenda')

    abrirAgenda()

    cy.get('[data-cy="agenda-item"]')
      .should('have.length', 2)

    cy.contains('Cancelado').should('be.visible')
    cy.contains('Concluído').should('be.visible')

    cy.get('[data-cy="agenda-menu-acoes"]')
      .should('have.length', 2)
      .each((_, indice) => {
        cy.get('[data-cy="agenda-menu-acoes"]')
          .eq(indice)
          .click()

        cy.get('[data-cy="agenda-menu-opcoes"]')
          .should('be.visible')

        cy.get('[data-cy="agenda-menu-opcoes"]')
          .find('[data-cy="agenda-reagendar"]')
          .should('not.exist')

        cy.get('[data-cy="agenda-menu-acoes"]')
          .eq(indice)
          .click()
      })
  })
})
