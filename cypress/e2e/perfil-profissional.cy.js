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
  }

  it('PERFIL-001: mostra os dados reais da conta autenticada', () => {
    simularPerfil(lucas)

    cy.visit(`${baseUrl}/meu-perfil`, {
      onBeforeLoad(window) {
        prepararSessao(window, lucas)
      }
    })

    cy.wait('@buscarPerfil')

    cy.contains('Meu perfil profissional').should('be.visible')
    cy.contains('Lucas Henrique Martins').should('be.visible')
    cy.contains('CRMV-MG-12345').should('be.visible')
    cy.contains('Clínica de pequenos animais').should('be.visible')
    cy.contains('lucas.qa@example.test').should('be.visible')
    cy.contains('Ibirité/MG').should('be.visible')
    cy.contains('E-mail confirmado').should('be.visible')
  })

  it('PERFIL-002: não revela dados da conta anterior', () => {
    simularPerfil(camila)

    cy.visit(`${baseUrl}/meu-perfil`, {
      onBeforeLoad(window) {
        prepararSessao(window, camila)
      }
    })

    cy.wait('@buscarPerfil')

    cy.contains('Camila Oliveira').should('be.visible')
    cy.contains('CRMV-MG-98765').should('be.visible')

    cy.contains('Lucas Henrique Martins').should('not.exist')
    cy.contains('CRMV-MG-12345').should('not.exist')
    cy.contains('lucas.qa@example.test').should('not.exist')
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
