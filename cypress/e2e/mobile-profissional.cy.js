
describe('VetFlow - Responsividade Profissional', () => {
  const baseUrl = 'http://vetflow.test'

  const veterinario = {
    id: 9001,
    nome: 'Lucas Teste',
    email: 'lucas.qa@example.test',
    ativo: true,
    status_crmv: 'aprovado',
    email_verified_at: '2026-11-26T10:00:00.000Z'
  }

  const dispositivos = [
    { nome: 'Celular 375px', largura: 375, altura: 812 },
    { nome: 'Celular 390px', largura: 390, altura: 844 }
  ]

  const paginas = [
    {
      nome: 'Dashboard',
      rota: '/dashboard',
      api: 'dashboard'
    },
    {
      nome: 'Tutores',
      rota: '/tutores',
      api: 'tutores'
    },
    {
      nome: 'Pets',
      rota: '/pets',
      api: 'pets'
    },
    {
      nome: 'Agenda',
      rota: '/agenda',
      api: 'agendamentos'
    },
    {
      nome: 'Prontuários',
      rota: '/prontuarios',
      api: 'prontuarios'
    }
  ]

  const dadosDashboard = {
    data: {
      pets_com_agendamentos: 2,
      agendamentos_total: 7,
      atendimentos_hoje: 1,
      proximos_agendamentos: []
    }
  }

  function prepararSessao(win) {
    win.sessionStorage.setItem(
      'vetflow_token',
      'token-cypress-mobile-profissional'
    )

    win.sessionStorage.setItem(
      'vetflow_user',
      JSON.stringify(veterinario)
    )
  }

  function simularApi() {
    cy.intercept('GET', '**/api/me', {
      statusCode: 200,
      body: { veterinario }
    }).as('sessao')

    cy.intercept('GET', '**/api/dashboard-profissional*', {
      statusCode: 200,
      body: dadosDashboard
    }).as('dashboard')

    cy.intercept('GET', '**/api/tutores*', {
      statusCode: 200,
      body: { data: [] }
    }).as('tutores')

    cy.intercept('GET', '**/api/pets*', {
      statusCode: 200,
      body: { data: [] }
    }).as('pets')

    cy.intercept('GET', '**/api/agendamentos*', {
      statusCode: 200,
      body: { data: [] }
    }).as('agendamentos')

    cy.intercept('GET', '**/api/prontuarios*', {
      statusCode: 200,
      body: { data: [] }
    }).as('prontuarios')
  }

  function verificarRolagemHorizontal() {
    cy.document().should((doc) => {
      const html = doc.documentElement
      const larguraVisivel = html.clientWidth

      const larguraTotal = Math.max(
        html.scrollWidth,
        doc.body.scrollWidth
      )

      expect(
        larguraTotal,
        'O conteudo profissional nao pode ultrapassar a tela'
      ).to.be.at.most(larguraVisivel + 2)
    })
  }

  dispositivos.forEach((dispositivo) => {
    describe(dispositivo.nome, () => {
      paginas.forEach((pagina) => {
        it(`${pagina.nome} deve funcionar sem rolagem horizontal`, () => {
          cy.viewport(
            dispositivo.largura,
            dispositivo.altura
          )

          simularApi()

          cy.visit(`${baseUrl}${pagina.rota}`, {
            onBeforeLoad: prepararSessao
          })

          cy.wait('@sessao')
          cy.wait(`@${pagina.api}`)

          // Garantir que nao houve redirecionamento.
          cy.location('pathname')
            .should('eq', pagina.rota)

          // Conteudo principal carregado.
          cy.get('main')
            .should('be.visible')

          // No celular, o menu inicia fechado.
          cy.get('[data-cy="sidebar-toggle"]')
            .should('have.attr', 'aria-expanded', 'false')

          // A pagina nao deve ultrapassar a tela.
          verificarRolagemHorizontal()
        })
      })
    })
  })
})
