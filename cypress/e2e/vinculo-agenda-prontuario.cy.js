describe('VetFlow - Vinculo Agenda e Prontuario', () => {
  const veterinario = {
    id: 9001,
    nome: 'Lucas Teste',
    email: 'lucas.qa@example.test',
    ativo: true,
    status_crmv: 'aprovado',
    email_verified_at: '2026-11-26T10:00:00.000Z'
  }

  const thor = {
    id: 2,
    pet_id: 10,
    data_hora: '2026-12-11T18:30:00Z',
    status: 'confirmado',
    tipo: 'Consulta',
    pet: {
      id: 10,
      nome: 'Thor',
      tutor: {
        id: 20,
        nome: 'Mariana Oliveira'
      }
    }
  }

  const prontuarioFifi = {
    id: 51,
    pet_id: 11,
    agendamento_id: null,
    status: 'finalizado',
    motivo: 'Consulta de rotina',
    data_consulta: '2026-12-02T12:57:00Z',
    peso_kg: null,
    temperatura_c: null,
    observacoes: null,
    prescricao: null,
    pet: {
      id: 11,
      nome: 'Fifi',
      tutor: {
        id: 21,
        nome: 'Ana Maria'
      }
    }
  }

  function abrirTela() {
    cy.visit(
      'http://vetflow.test/prontuarios?agendamento_id=2',
      {
        onBeforeLoad(window) {
          window.sessionStorage.setItem(
            'vetflow_token',
            'token-cypress-vinculo'
          )

          window.sessionStorage.setItem(
            'vetflow_user',
            JSON.stringify(veterinario)
          )
        }
      }
    )
  }

  beforeEach(() => {
    cy.intercept('GET', '**/api/me', {
      statusCode: 200,
      body: { veterinario }
    }).as('sessao')

    cy.intercept('GET', '**/api/prontuarios', {
      statusCode: 200,
      body: {
        data: [prontuarioFifi]
      }
    }).as('listarProntuarios')

    cy.intercept('GET', '**/api/agendamentos/2', {
      statusCode: 200,
      body: thor
    }).as('buscarThor')
  })

  it('abre Thor mesmo quando existe prontuario da Fifi', () => {
    cy.intercept(
      'GET',
      '**/api/agendamentos/2/prontuario',
      {
        statusCode: 200,
        body: { data: null }
      }
    ).as('buscarVinculo')

    abrirTela()

    cy.wait('@buscarThor')
    cy.wait('@buscarVinculo')
    cy.wait('@listarProntuarios')

    cy.get('[data-cy="atendimento-titulo"]')
      .should('be.visible')
      .and('contain.text', 'Thor')

    cy.get('[data-cy="atendimento-resumo"]')
      .should('contain.text', 'Mariana Oliveira')
      .and('contain.text', '11/12/2026')
      .and('contain.text', '15:30')

    cy.get('[data-cy="prontuario-formulario"]')
      .should('be.visible')

    cy.get('[data-cy="atendimento-motivo"]')
      .should('have.value', 'Consulta')

    // A Agenda fixa o pet; nao exibir outro seletor.
    cy.get('[data-cy="atendimento-pet"]')
      .should('not.exist')

    // Fifi nao pertence ao atendimento do Thor.
    cy.contains('Fifi').should('not.exist')

    cy.get('[data-cy="atendimento-salvar-rascunho"]')
      .should('be.visible')

    cy.get('[data-cy="atendimento-finalizar"]')
      .should('be.visible')
  })

  it('bloqueia resposta de prontuario de outro pet', () => {
    cy.intercept(
      'GET',
      '**/api/agendamentos/2/prontuario',
      {
        statusCode: 200,
        body: {
          data: {
            ...prontuarioFifi,
            agendamento_id: 2,
            status: 'rascunho'
          }
        }
      }
    ).as('vinculoIncorreto')

    abrirTela()

    cy.wait('@buscarThor')
    cy.wait('@vinculoIncorreto')

    cy.get('[data-cy="atendimento-erro-vinculo"]')
      .should('be.visible')
      .and(
        'contain.text',
        'não corresponde a este agendamento'
      )

    cy.get('[data-cy="prontuario-formulario"]')
      .should('not.exist')
  })
})
