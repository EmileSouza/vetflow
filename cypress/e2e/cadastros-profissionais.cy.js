describe('VetFlow - Cadastros profissionais', () => {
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
      'token-cypress-cadastros'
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

  it('cadastra tutor e mostra o registro salvo', () => {
    const tutor = {
      id: 51,
      nome: 'Maria QA',
      cpf: '529.982.247-25',
      telefone: '(31) 99999-9999',
      email: 'maria.qa@example.test',
      endereco: 'Rua Teste, 100',
      veterinario_id: 9001
    }

    cy.intercept('POST', '**/api/tutores', {
      statusCode: 201,
      body: tutor
    }).as('salvarTutor')

    cy.intercept('GET', '**/api/tutores', {
      statusCode: 200,
      body: { data: [tutor] }
    }).as('listarTutores')

    cy.visit(`${baseUrl}/tutores/novo`, {
      onBeforeLoad: prepararSessao
    })

    cy.get('#tutor-nome').type(tutor.nome)
    cy.get('#tutor-cpf').type(tutor.cpf)
    cy.get('#tutor-telefone').type(tutor.telefone)
    cy.get('#tutor-email').type(tutor.email)
    cy.get('#tutor-endereco').type(tutor.endereco)

    cy.contains('button', 'Salvar tutor').click()

    cy.wait('@salvarTutor')
    cy.wait('@listarTutores')

    cy.url().should('include', '/tutores')
    cy.contains('Maria QA').should('be.visible')
  })

  it('mostra lista vazia sem inventar tutores', () => {
    cy.intercept('GET', '**/api/tutores', {
      statusCode: 200,
      body: { data: [] }
    }).as('listarTutores')

    cy.visit(`${baseUrl}/tutores`, {
      onBeforeLoad: prepararSessao
    })

    cy.wait('@listarTutores')

    cy.contains('Nenhum tutor encontrado.')
      .should('be.visible')
  })

  it('cadastra pet com foto e mostra dados reais na lista', () => {
    const tutor = {
      id: 51,
      nome: 'Maria QA'
    }

    const pet = {
      id: 71,
      nome: 'Luna',
      especie: 'Gato',
      raca: 'Siamês',
      tutor_id: 51,
      tutor,
      foto_url: null,
      foto_publica_url: null
    }

    cy.intercept('GET', '**/api/tutores', {
      statusCode: 200,
      body: { data: [tutor] }
    }).as('listarTutores')

    cy.intercept('POST', '**/api/pets', {
      statusCode: 201,
      body: pet
    }).as('salvarPet')

    cy.intercept('GET', '**/api/pets', {
      statusCode: 200,
      body: { data: [pet] }
    }).as('listarPets')

    cy.visit(`${baseUrl}/pets/novo`, {
      onBeforeLoad: prepararSessao
    })

    cy.wait('@listarTutores')

    cy.get('input[placeholder="Ex.: Mel"]')
      .type('Luna')

    cy.get('#pet-especie')
      .clear().type('Gato')
      .blur()

    cy.get('#pet-especie')
      .should('have.value', 'Gato')

    cy.get('#pet-raca').type('Siamês').blur()

    cy.get('#pet-tutor').type('Maria QA')

    cy.contains('#pet-tutor-opcoes [role="option"]', 'Maria QA')
      .click()

    cy.get('[data-cy="tutor-selecionado"]')
      .should('contain.text', 'Maria QA')

    const imagemPng = Cypress.Buffer.from(
      'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/k1cAAAAASUVORK5CYII=',
      'base64'
    )

    cy.get('#foto-pet').selectFile(
      {
        contents: imagemPng,
        fileName: 'luna.png',
        mimeType: 'image/png'
      },
      { force: true }
    )

    cy.contains('button', 'Salvar pet').click()

    cy.wait('@salvarPet')
    cy.wait('@listarPets')

    cy.url().should('include', '/pets')

    cy.contains('Luna').should('be.visible')
    cy.contains('Maria QA').should('be.visible')
  })
})
