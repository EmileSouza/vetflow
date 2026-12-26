describe('VetFlow - Meu Perfil profissional', () => {
  const baseUrl = 'http://vetflow.test'

  const lucas = {
    id: 9001,
    nome: 'Lucas Henrique Martins',
    email: 'lucas.qa@example.test',
    telefone: '(31) 99999-1234',
    crmv: 'CRMV-MG-12345',
    especialidade: 'Clínica de pequenos animais',
    cidade: 'Ibirité',
    uf: 'MG',
    ativo: true,
    status_crmv: 'aprovado',
    email_verified_at: '2026-11-26T10:00:00.000Z'
  }

  const camila = {
    ...lucas,
    id: 9002,
    nome: 'Camila Oliveira',
    email: 'camila.qa@example.test',
    crmv: 'CRMV-MG-98765'
  }

  function prepararSessao(window, veterinario) {
    window.sessionStorage.setItem(
      'vetflow_token',
      'token-cypress-perfil'
    )

    window.sessionStorage.setItem(
      'vetflow_user',
      JSON.stringify(veterinario)
    )
  }

  function simularPerfil(veterinario) {
    cy.intercept('GET', '**/api/me', {
      statusCode: 200,
      body: { veterinario }
    }).as('buscarPerfil')

    cy.intercept('GET', '**/api/meu-perfil', {
      statusCode: 200,
      body: {
        data: {
          ...veterinario,
          crmv_uf: 'MG',
          foto_publica_url: null
        }
      }
    }).as('perfilCompleto')
  }

  it('PERFIL-001: mostra os dados reais da conta autenticada', () => {
    simularPerfil(lucas)

    cy.visit(`${baseUrl}/meu-perfil`, {
      onBeforeLoad(window) {
        prepararSessao(window, lucas)
      }
    })

    cy.wait('@buscarPerfil')
    cy.wait('@perfilCompleto')

    cy.contains('Meu perfil profissional').should('be.visible')
    cy.get('[data-cy="perfil-nome"]').should('have.value', lucas.nome)
    cy.get('[data-cy="perfil-crmv"]').should('have.value', lucas.crmv).and('have.attr', 'readonly')
    cy.get('[data-cy="perfil-especialidade"]').should('have.value', lucas.especialidade)
    cy.get('[data-cy="perfil-email"]').should('have.value', lucas.email).and('have.attr', 'readonly')
    cy.get('[data-cy="perfil-cidade"]').should('have.value', lucas.cidade)
    cy.get('[data-cy="perfil-uf"]').should('have.value', lucas.uf)
    cy.contains('strong.selo', /^Confirmado$/).should('be.visible')
  })

  it('PERFIL-002: não revela dados da conta anterior', () => {
    simularPerfil(camila)

    cy.visit(`${baseUrl}/meu-perfil`, {
      onBeforeLoad(window) {
        prepararSessao(window, camila)
      }
    })

    cy.wait('@buscarPerfil')
    cy.wait('@perfilCompleto')

    cy.get('[data-cy="perfil-nome"]').should('have.value', camila.nome)
    cy.get('[data-cy="perfil-crmv"]').should('have.value', camila.crmv)

    cy.contains('Lucas Henrique Martins').should('not.exist')
    cy.get('[data-cy="perfil-crmv"]').should('not.have.value', lucas.crmv)
    cy.get('[data-cy="perfil-email"]').should('have.value', camila.email).and('not.have.value', lucas.email)
  })

  it('PERFIL-003: visitante não acessa Meu Perfil', () => {
    cy.visit(`${baseUrl}/meu-perfil`, {
      onBeforeLoad(window) {
        window.sessionStorage.clear()
      }
    })

    cy.url().should('include', '/login')

    cy.contains('Meu perfil profissional')
      .should('not.exist')
  })

  it('PERFIL-004: Dashboard usa somente o primeiro nome', () => {
    simularPerfil(lucas)

    cy.intercept(
      'GET',
      '**/api/dashboard-profissional',
      {
        statusCode: 200,
        body: {
          data: {
            pets_com_agendamentos: 1,
            agendamentos_total: 1,
            atendimentos_hoje: 0,
            proximos_agendamentos: []
          }
        }
      }
    ).as('dashboard')

    cy.visit(`${baseUrl}/dashboard`, {
      onBeforeLoad(window) {
        prepararSessao(window, lucas)
      }
    })

    cy.wait('@dashboard')

    cy.contains('Olá, Dr. Lucas!').should('be.visible')

    cy.contains('Olá, Dr. Lucas Henrique Martins!')
      .should('not.exist')

    cy.get('[data-cy="sidebar-logo"]')
      .should('be.visible')

    cy.get('nav')
      .contains('Meu Perfil')
      .click()

    cy.url().should('include', '/meu-perfil')
  })
})
