describe('VetFlow - Validacao visual de tutores', () => {
  const veterinario = {
    id: 9001,
    nome: 'Lucas Teste',
    email: 'lucas.qa@example.test',
    ativo: true,
    status_crmv: 'aprovado',
    email_verified_at: '2026-11-26T10:00:00.000Z'
  }

  beforeEach(() => {
    cy.intercept('GET', '**/api/me', {
      statusCode: 200,
      body: { veterinario }
    }).as('sessao')

    cy.visit('http://vetflow.test/tutores/novo', {
      onBeforeLoad(window) {
        window.sessionStorage.setItem(
          'vetflow_token',
          'token-cypress-validacao'
        )

        window.sessionStorage.setItem(
          'vetflow_user',
          JSON.stringify(veterinario)
        )
      }
    })

    cy.get('[data-cy="tutor-cpf"]')
      .should('be.visible')
  })

  // CT-QA-014
  // CPF invalido deve ficar vermelho.
  it('destaca CPF invalido e remove erro apos correcao', () => {
    cy.get('[data-cy="tutor-cpf"]')
      .type('11111111111')
      .blur()

    cy.get('[data-cy="tutor-cpf"]')
      .should('have.class', 'campo-invalido')
      .should('have.attr', 'aria-invalid', 'true')

    cy.get('[data-cy="tutor-cpf-erro"]')
      .should('be.visible')
      .and('contain.text', 'CPF inválido')

    // Corrigir o CPF.
    cy.get('[data-cy="tutor-cpf"]')
      .clear()
      .type('52998224725')

    cy.get('[data-cy="tutor-cpf"]')
      .should('have.value', '529.982.247-25')
      .should('not.have.class', 'campo-invalido')
      .should('have.attr', 'aria-invalid', 'false')

    cy.get('[data-cy="tutor-cpf-erro"]')
      .should('not.exist')
  })

  // CT-QA-015
  // Ao tentar salvar vazio, destacar campos obrigatorios.
  it('destaca os campos obrigatorios nao preenchidos', () => {
    cy.contains('button', 'Salvar tutor').click()

    cy.get('#tutor-nome')
      .should('have.class', 'campo-invalido')

    cy.get('#tutor-cpf')
      .should('have.class', 'campo-invalido')

    cy.get('#tutor-telefone')
      .should('have.class', 'campo-invalido')

    cy.get('#tutor-email')
      .should('have.class', 'campo-invalido')

    cy.contains(
      'Corrija os campos destacados em vermelho'
    ).should('be.visible')
  })

  // CT-QA-016
  // CEP invalido deve ficar vermelho.
  it('destaca CEP invalido e preserva busca automatica', () => {
    cy.get('[data-cy="tutor-cep"]')
      .type('123')
      .blur()

    cy.get('[data-cy="tutor-cep"]')
      .should('have.class', 'campo-invalido')

    cy.get('[data-cy="tutor-cep-erro"]')
      .should('contain.text', '8 números')

    // Simula resposta do ViaCEP.
    cy.intercept(
      'GET',
      '**/ws/30140071/json/**',
      {
        statusCode: 200,
        body: {
          cep: '30140-071',
          logradouro: 'Rua de Teste',
          complemento: '',
          bairro: 'Centro',
          localidade: 'Belo Horizonte',
          uf: 'MG'
        }
      }
    ).as('buscarCep')

    cy.get('[data-cy="tutor-cep"]')
      .clear()
      .type('30140071')
      .blur()

    cy.wait('@buscarCep')

    cy.get('[data-cy="tutor-cep"]')
      .should('not.have.class', 'campo-invalido')

    cy.get('[data-cy="tutor-cep-erro"]')
      .should('not.exist')

    cy.get('#tutor-logradouro')
      .should('have.value', 'Rua de Teste')

    cy.get('#tutor-bairro')
      .should('have.value', 'Centro')

    cy.get('#tutor-cidade')
      .should('have.value', 'Belo Horizonte')

    cy.get('#tutor-uf')
      .should('have.value', 'MG')
  })
})
