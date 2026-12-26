describe('VetFlow - Refinamento do Prontuario', () => {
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
    data_hora: '2026-12-11T15:30:00',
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

  const fifi = {
    id: 51,
    pet_id: 11,
    agendamento_id: null,
    status: 'finalizado',
    motivo: 'Consulta de rotina',
    data_consulta: '2026-12-02T09:57:00',
    peso_kg: null,
    temperatura_c: null,
    observacoes: null,
    prescricao: null,
    pet: {
      id: 11,
      nome: 'Fifi',
      tutor: {
        nome: 'Ana Maria'
      }
    }
  }

  const rascunhoThor = {
    id: 55,
    pet_id: 10,
    agendamento_id: 2,
    status: 'rascunho',
    motivo: 'Consulta',
    data_consulta: '2026-12-04T10:00:00',
    peso_kg: '10.50',
    temperatura_c: '38.5',
    observacoes: 'Avaliação inicial.',
    prescricao:
      'Acompanhamento clínico\nReavaliar alimentação',
    pet: thor.pet
  }

  beforeEach(() => {
    cy.intercept('GET', '**/api/me', {
      statusCode: 200,
      body: { veterinario }
    }).as('sessao')

    cy.intercept('GET', '**/api/pets/10', {
      statusCode: 200,
      body: {
        ...thor.pet,
        tutor_id: 20,
        especie: 'Cachorro',
        raca: 'Golden Retriever',
        sexo: 'macho',
        castrado: false,
        foto_url: null,
        foto_publica_url: null,
        data_nascimento: '2023-05-12',
        peso_inicial_kg: '10.50',
        peso_inicial_data: '2026-12-01',
        alergias: 'Nenhuma conhecida',
        contraindicacoes: 'Não informado',
        restricoes_clinicas: 'Não informado',
        doencas_cronicas: 'Nenhuma conhecida',
        medicamentos_em_uso: 'Nenhum conhecido',
        historico_cirurgico: 'Não informado',
        observacoes_clinicas: 'Paciente fictício',
        consultas_realizadas: 0
      }
    }).as('perfilClinicoThor')

    cy.intercept('GET', '**/api/agendamentos/2', {
      statusCode: 200,
      body: thor
    }).as('buscarThor')
  })

  function abrirAtendimento({
    prontuario = null,
    historico = [fifi]
  } = {}) {
    cy.intercept('GET', '**/api/prontuarios', {
      statusCode: 200,
      body: { data: historico }
    }).as('listarProntuarios')

    cy.intercept(
      'GET',
      '**/api/agendamentos/2/prontuario',
      {
        statusCode: 200,
        body: { data: prontuario }
      }
    ).as('buscarProntuario')

    cy.visit(
      'http://vetflow.test/prontuarios?agendamento_id=2',
      {
        onBeforeLoad(window) {
          window.sessionStorage.setItem(
            'vetflow_token',
            'token-cypress-refinamento'
          )

          window.sessionStorage.setItem(
            'vetflow_user',
            JSON.stringify(veterinario)
          )
        }
      }
    )

    cy.wait('@buscarThor')
    cy.wait('@buscarProntuario')
    cy.wait('@listarProntuarios')
  }

  it('mostra o atendimento do Thor sem repetir o rascunho', () => {
    abrirAtendimento({
      prontuario: rascunhoThor,
      historico: [fifi, rascunhoThor]
    })

    cy.get('[data-cy="atendimento-titulo"]')
      .should('contain.text', 'Thor')

    cy.get('[data-cy="atendimento-resumo"]')
      .should('contain.text', 'Mariana Oliveira')

    cy.get('[data-cy="atendimento-status-rascunho"]')
      .should('have.length', 1)

    cy.get('[data-cy="prontuario-formulario"]')
      .should('be.visible')

    cy.get('[data-cy="orientacao-item"]')
      .should('have.length', 2)

    cy.get('[data-cy="prontuario-item"]')
      .should('not.exist')

    cy.get('[data-cy="alternar-historico-clinico"]')
      .click()

    cy.get('[data-cy="prontuario-item"]')
      .should('not.exist')

    cy.contains('Fifi')
      .should('not.exist')
  })

  it('organiza quatro orientacoes e salva o rascunho', () => {
    const orientacoes = [
      'Acompanhamento clínico',
      'Reavaliar alimentação',
      'Orientações sobre atividade física',
      'Retorno para reavaliação'
    ]

    cy.intercept(
      'POST',
      '**/api/prontuarios/rascunhos',
      req => {
        expect(req.body.pet_id).to.eq(10)
        expect(req.body.agendamento_id).to.eq(2)

        expect(req.body.prescricao)
          .to.eq(orientacoes.join('\n'))

        req.reply({
          statusCode: 201,
          body: {
            ...rascunhoThor,
            id: 56,
            prescricao: orientacoes.join('\n')
          }
        })
      }
    ).as('salvarRascunho')

    cy.intercept(
      'POST',
      '**/api/prontuarios/*/finalizar',
      {
        statusCode: 200,
        body: {}
      }
    ).as('finalizarAtendimento')

    abrirAtendimento()

    cy.get('[data-cy="orientacao-item"]')
      .first()
      .type(orientacoes[0])

    orientacoes.slice(1).forEach(item => {
      cy.get('[data-cy="orientacao-adicionar"]')
        .click()

      cy.get('[data-cy="orientacao-item"]')
        .last()
        .type(item)
    })

    cy.get('[data-cy="orientacao-item"]')
      .should('have.length', 4)

    cy.get('[data-cy="preparar-receita"]')
      .click()

    cy.get('[data-cy="receita-previa"]')
      .should('be.visible')

    cy.get('[data-cy="receita-previa"] li')
      .should('have.length', 4)

    orientacoes.forEach(item => {
      cy.get('[data-cy="receita-previa"]')
        .should('contain.text', item)
    })

    cy.get('[data-cy="receita-fechar-previa"]')
      .click()

    cy.get('[data-cy="atendimento-salvar-rascunho"]')
      .click()

    cy.wait('@salvarRascunho')

    cy.get('[data-cy="prontuario-sucesso"]')
      .should('contain.text', 'Rascunho salvo')

    cy.get('[data-cy="atendimento-status-rascunho"]')
      .should('be.visible')

    // Salvar um rascunho nao pode finalizar a consulta.
    cy.get('@finalizarAtendimento.all')
      .should('have.length', 0)
  })

  it('protege os dados ao sair e permite revisar a finalizacao', () => {
    const avisosDescarte = []

    // A confirmacao de DESCARTE ainda e nativa.
    // A confirmacao de FINALIZACAO agora e uma modal Vue.
    cy.on('window:confirm', mensagem => {
      avisosDescarte.push(mensagem)
      return false
    })

    cy.intercept(
      'POST',
      '**/api/prontuarios/rascunhos',
      {
        statusCode: 201,
        body: rascunhoThor
      }
    ).as('criarRascunho')

    cy.intercept(
      'POST',
      '**/api/prontuarios/*/finalizar',
      {
        statusCode: 200,
        body: {}
      }
    ).as('finalizarAtendimento')

    abrirAtendimento()

    cy.get('[data-cy="atendimento-observacoes"]')
      .type('Observação ainda não salva.')

    // Tentar sair abre o aviso de dados nao salvos.
    cy.contains('button', 'Voltar à Agenda')
      .first()
      .click()

    cy.location('pathname')
      .should('eq', '/prontuarios')

    cy.location('search')
      .should('contain', 'agendamento_id=2')

    cy.then(() => {
      expect(avisosDescarte).to.have.length(1)
      expect(avisosDescarte[0])
        .to.contain('alterações não salvas')
    })

    // Abrir a modal nao executa a finalizacao.
    cy.get('[data-cy="atendimento-finalizar"]')
      .click()

    cy.get('[data-cy="modal-finalizacao"]')
      .should('be.visible')
      .and('contain.text', 'Thor')

    cy.get('@criarRascunho.all')
      .should('have.length', 0)

    cy.get('@finalizarAtendimento.all')
      .should('have.length', 0)

    // Voltar e revisar preserva o texto digitado.
    cy.get('[data-cy="finalizacao-voltar"]')
      .click()

    cy.get('[data-cy="modal-finalizacao"]')
      .should('not.exist')

    cy.get('[data-cy="atendimento-observacoes"]')
      .should(
        'have.value',
        'Observação ainda não salva.'
      )

    cy.get('@criarRascunho.all')
      .should('have.length', 0)

    cy.get('@finalizarAtendimento.all')
      .should('have.length', 0)
  })
})
