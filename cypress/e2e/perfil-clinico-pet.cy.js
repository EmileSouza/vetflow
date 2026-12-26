describe('VetFlow - Perfil Clinico do Pet', () => {
  const baseUrl = 'http://vetflow.test'

  const veterinario = {
    id: 9001,
    nome: 'Lucas Teste',
    email: 'lucas.qa@example.test',
    ativo: true,
    status_crmv: 'aprovado',
    email_verified_at: '2026-11-26T10:00:00.000Z'
  }

  const tutor = {
    id: 20,
    nome: 'Mariana Oliveira'
  }

  const pet = {
    id: 10,
    nome: 'Thor',
    especie: 'Cachorro',
    raca: 'Golden Retriever',
    tutor_id: tutor.id,
    tutor,
    foto_url: null,
    foto_publica_url: null,
    data_nascimento: '2023-05-12',
    sexo: 'macho',
    castrado: false,
    peso_inicial_kg: '10.50',
    peso_inicial_data: '2026-12-01',
    alergias: 'Penicilina',
    contraindicacoes: 'Não informado',
    restricoes_clinicas: 'Nenhuma conhecida',
    doencas_cronicas: 'Em acompanhamento veterinário',
    medicamentos_em_uso: 'Medicamento de teste',
    historico_cirurgico: 'Nenhuma cirurgia conhecida',
    observacoes_clinicas: 'Paciente fictício para QA',
    consultas_realizadas: 0,
    prontuarios: []
  }

  const seletor = nome => `[data-cy="${nome}"]`

  function visitar(rota) {
    cy.visit(`${baseUrl}${rota}`, {
      onBeforeLoad(window) {
        window.sessionStorage.setItem(
          'vetflow_token',
          'token-cypress-perfil-clinico'
        )

        window.sessionStorage.setItem(
          'vetflow_user',
          JSON.stringify(veterinario)
        )
      }
    })
  }

  function escolher(campo, texto) {
    cy.get(seletor(`pet-clinico-${campo}`))
      .parent()
      .contains('button', texto)
      .click()
      .should('have.attr', 'aria-pressed', 'true')
  }

  function verificarCampoEnviado(body, campo, valor) {
    if (body && typeof body.get === 'function') {
      expect(body.get(campo)).to.equal(valor)
      return
    }

    if (body && Object.hasOwn(body, campo)) {
      expect(body[campo]).to.equal(valor)
      return
    }

    const texto = typeof body === 'string'
      ? body
      : Cypress.Buffer.from(body).toString('utf8')

    expect(texto.replace(/\r\n/g, '\n'))
      .to.include(`name="${campo}"\n\n${valor}\n`)
  }

  beforeEach(() => {
    cy.intercept('GET', '**/api/me', {
      statusCode: 200,
      body: { veterinario }
    }).as('sessao')

    cy.intercept('GET', '**/api/tutores', {
      statusCode: 200,
      body: { data: [tutor] }
    }).as('listarTutores')

    cy.intercept('GET', '**/api/pets', {
      statusCode: 200,
      body: { data: [pet] }
    }).as('listarPets')

    cy.intercept('GET', '**/api/pets/10', {
      statusCode: 200,
      body: pet
    }).as('buscarPet')

    cy.intercept('GET', '**/api/prontuarios', {
      statusCode: 200,
      body: { data: [] }
    }).as('listarProntuarios')
  })

  // CLINICO-001
  it('envia informacoes clinicas opcionais no cadastro do pet', () => {
    cy.intercept('POST', '**/api/pets', {
      statusCode: 201,
      body: pet
    }).as('salvarPet')

    visitar('/pets/novo')

    cy.wait('@listarTutores')

    cy.get('input[placeholder="Ex.: Mel"]')
      .type('Thor')

    cy.get('#pet-tutor')
      .type('Mariana Oliveira')

    cy.contains(
      '#pet-tutor-opcoes [role="option"]',
      'Mariana Oliveira'
    ).click()

    cy.get(seletor('pet-clinico-alergias'))
      .type('Penicilina')

    escolher('contraindicacoes', 'Não informado')

    escolher('restricoes_clinicas', 'Nenhuma conhecida')

    cy.get(seletor('pet-clinico-medicamentos_em_uso'))
      .type('Medicamento de teste')

    cy.contains('button', 'Salvar pet')
      .click()

    cy.wait('@salvarPet').then(({ request, response }) => {
      expect(response.statusCode).to.equal(201)

      verificarCampoEnviado(
        request.body, 'alergias', 'Penicilina'
      )

      verificarCampoEnviado(
        request.body, 'contraindicacoes', 'Não informado'
      )

      verificarCampoEnviado(
        request.body, 'restricoes_clinicas', 'Nenhuma conhecida'
      )

      verificarCampoEnviado(
        request.body, 'medicamentos_em_uso', 'Medicamento de teste'
      )
    })

    cy.wait('@listarPets')

    cy.location('pathname')
      .should('eq', '/pets')

    cy.contains('Thor')
      .should('be.visible')
  })

  // CLINICO-002
  it('diferencia ausencia conhecida de informacao desconhecida', () => {
    visitar('/pets/novo')

    cy.wait('@listarTutores')

    escolher('alergias', 'Nenhuma conhecida')

    cy.get(seletor('pet-clinico-alergias'))
      .parent()
      .contains('button', 'Não informado')
      .should('have.attr', 'aria-pressed', 'false')

    escolher('alergias', 'Não informado')

    cy.get(seletor('pet-clinico-alergias'))
      .parent()
      .contains('button', 'Nenhuma conhecida')
      .should('have.attr', 'aria-pressed', 'false')
  })

  // CLINICO-003
  it('apresenta os dados clinicos no perfil do pet', () => {
    visitar('/pets/10')

    cy.wait('@buscarPet')

    cy.get(seletor('pet-clinico-valor-alergias'))
      .should('be.visible')
      .and('have.text', 'Penicilina')

    cy.get(seletor('pet-clinico-valor-contraindicacoes'))
      .should('have.text', 'Não informado')

    cy.get(seletor('pet-clinico-valor-restricoes_clinicas'))
      .should('have.text', 'Nenhuma conhecida')

    cy.get(seletor('pet-clinico-valor-medicamentos_em_uso'))
      .should('have.text', 'Medicamento de teste')

    cy.get(seletor('pet-clinico-valor-historico_cirurgico'))
      .should('have.text', 'Nenhuma cirurgia conhecida')
  })

  // CLINICO-004
  it('destaca alertas clinicos durante o atendimento', () => {
    cy.intercept('GET', '**/api/agendamentos/2', {
      statusCode: 200,
      body: {
        id: 2,
        pet_id: pet.id,
        pet: {
          id: pet.id,
          nome: pet.nome,
          tutor
        },
        tipo: 'Consulta',
        status: 'confirmado',
        data_hora: '2026-12-26T15:30:00Z'
      }
    }).as('buscarAgendamento')

    cy.intercept('GET', '**/api/agendamentos/2/prontuario', {
      statusCode: 200,
      body: { data: null }
    }).as('buscarProntuario')

    visitar('/prontuarios?agendamento_id=2')

    cy.wait('@buscarAgendamento')
    cy.wait('@buscarProntuario')
    cy.wait('@buscarPet')

    cy.get(seletor('resumo-clinico-pet'))
      .should('be.visible')
      .within(() => {
        cy.contains('Thor')
          .should('be.visible')

        cy.contains('.alerta-item', 'Alergias')
          .should('have.class', 'alerta-ativo')
          .and('contain.text', 'Penicilina')
          .and('contain.text', 'Atenção')

        cy.contains('.alerta-item', 'Contraindicações')
          .should('not.have.class', 'alerta-ativo')
          .and('contain.text', 'Não informado')

        cy.contains('.alerta-item', 'Restrições clínicas')
          .should('not.have.class', 'alerta-ativo')
          .and('contain.text', 'Nenhuma conhecida')

        cy.contains('Medicamento de teste')
          .should('be.visible')

        cy.get(seletor('resumo-clinico-peso'))
          .should('contain.text', '10,5')

        cy.get(seletor('resumo-ver-prontuarios'))
          .should('be.visible')

        cy.get(seletor('resumo-evolucao-peso'))
          .should('be.visible')
      })

    cy.get(seletor('atendimento-motivo'))
      .should('be.visible')
  })
})