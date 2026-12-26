describe('VetFlow - Dashboard Esmeralda', () => {
  const baseUrl = 'http://vetflow.test'

  const veterinario = {
    id: 9001,
    nome: 'Lucas Teste',
    email: 'lucas.qa@example.test',
    ativo: true,
    status_crmv: 'aprovado',
    email_verified_at: '2026-11-26T10:00:00Z'
  }

  // Imagem PNG de teste.
  // Utilizada somente no ambiente simulado do Cypress.
  const fotoTeste =
    'data:image/png;base64,' +
    'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='

  const seletor = (nome) =>
    `[data-cy="${nome}"]`

  function criarResumo() {
    return {
      data: {
        pets_com_agendamentos: 3,

        agendamentos_total: 8,

        atendimentos_hoje: 2,

        agendamentos_ativos_hoje: 1,

        proximos_agendamentos: [
          {
            id: 71,
            pet_id: 10,
            pet_nome: 'Fifi',
            pet_especie: 'Gato',
            pet_foto_publica_url: fotoTeste,
            tutor_nome: 'Ana Maria',
            tipo: 'Consulta',
            data_hora: '2026-12-21T12:30:00Z',
            status: 'confirmado'
          },
          {
            id: 72,
            pet_id: 11,
            pet_nome: 'Bento',
            pet_especie: 'Cachorro',
            pet_foto_publica_url: null,
            tutor_nome: 'Mariana',
            tipo: 'Retorno',
            data_hora: '2026-12-22T01:00:00Z',
            status: 'pendente'
          }
        ]
      }
    }
  }

  beforeEach(() => {
    cy.intercept('GET', '**/api/me', {
      statusCode: 200,
      body: { veterinario }
    }).as('sessao')
  })

  function prepararSessao(window) {
    window.sessionStorage.setItem(
      'vetflow_token',
      'token-cypress-esmeralda'
    )

    window.sessionStorage.setItem(
      'vetflow_user',
      JSON.stringify(veterinario)
    )

    window.localStorage.setItem(
      'vetflow_theme',
      'light'
    )
  }

  function abrirDashboard() {
    cy.visit(`${baseUrl}/dashboard`, {
      onBeforeLoad: prepararSessao
    })

    cy.wait('@sessao')
    cy.wait('@dashboard')
  }

  function simularDashboard(
    resposta = criarResumo()
  ) {
    cy.intercept(
      'GET',
      '**/api/dashboard-profissional',
      {
        statusCode: 200,
        body: resposta
      }
    ).as('dashboard')
  }

  // DASH-ESM-001
  it('exibe saudacao e indicadores reais da API', () => {
    simularDashboard()

    abrirDashboard()

    cy.get(seletor('saudacao-dashboard'))
      .should('contain.text', 'Olá, Dr. Lucas!')

    cy.get(seletor('total-pets'))
      .should('have.text', '3')

    cy.get(seletor('total-agendamentos'))
      .should('have.text', '8')

    cy.get(seletor('atendimentos-hoje'))
      .should('have.text', '2')

    cy.get(seletor('agendamentos-ativos-hoje'))
      .should('have.text', '1')
  })

  // DASH-ESM-002
  it('mostra fotos, tutores, tipos e horarios dos pets', () => {
    simularDashboard()

    abrirDashboard()

    cy.get(seletor('proximo-atendimento'))
      .should('have.length', 2)

    cy.get(seletor('proximo-atendimento'))
      .first()
      .within(() => {
        cy.contains('Fifi').should('be.visible')

        cy.contains('Ana Maria')
          .should('be.visible')

        cy.contains('Consulta')
          .should('be.visible')

        cy.contains('21/12 09:30')
          .should('be.visible')

        cy.get(seletor('appointment-avatar'))
          .find('img')
          .scrollIntoView()
          .should('have.attr', 'src', fotoTeste)
          .should(($imagem) => {
            expect(
              $imagem[0].naturalWidth
            ).to.be.greaterThan(0)
          })
      })

    cy.get(seletor('proximo-atendimento'))
      .last()
      .within(() => {
        cy.contains('Bento')
          .should('be.visible')

        cy.contains('Mariana')
          .should('be.visible')

        cy.contains('Retorno')
          .should('be.visible')

        cy.contains('21/12 22:00')
          .should('be.visible')

        cy.get(seletor('appointment-avatar'))
          .find('img')
          .should('not.exist')

        cy.get(seletor('appointment-avatar'))
          .find('svg')
          .should('be.visible')
      })
  })

  // DASH-ESM-003
  it('utiliza avatar padrao quando a foto falha', () => {
    const resposta = criarResumo()

    resposta.data.proximos_agendamentos[0]
      .pet_foto_publica_url =
        '/storage/pets/foto-inexistente-cypress.jpg'

    cy.intercept(
      'GET',
      '**/storage/pets/foto-inexistente-cypress.jpg',
      {
        statusCode: 404
      }
    ).as('fotoInvalida')

    simularDashboard(resposta)

    abrirDashboard()

    cy.get(seletor('appointment-avatar'))
      .first()
      .scrollIntoView()

    cy.wait('@fotoInvalida')

    cy.get(seletor('appointment-avatar'))
      .first()
      .find('img')
      .should('not.exist')

    cy.get(seletor('appointment-avatar'))
      .first()
      .find('svg')
      .should('be.visible')
  })

  // DASH-ESM-004
  it('exibe as cores corretas dos status nos dois temas', () => {
    simularDashboard()

    abrirDashboard()

    cy.get(seletor('proximo-atendimento'))
      .first()
      .find('.vf-status--success')
      .should('contain.text', 'Confirmado')
      .and(
        'have.css',
        'background-color',
        'rgb(220, 252, 231)'
      )

    cy.get(seletor('proximo-atendimento'))
      .last()
      .find('.vf-status--warning')
      .should('contain.text', 'Pendente')
      .and(
        'have.css',
        'background-color',
        'rgb(254, 243, 199)'
      )

    cy.get(seletor('theme-toggle'))
      .click()

    cy.get(seletor('professional-theme'))
      .should('have.attr', 'data-theme', 'dark')

    cy.get(seletor('proximo-atendimento'))
      .first()
      .find('.vf-status--success')
      .should(
        'have.css',
        'background-color',
        'rgb(20, 83, 45)'
      )

    cy.get(seletor('proximo-atendimento'))
      .last()
      .find('.vf-status--warning')
      .should(
        'have.css',
        'background-color',
        'rgb(69, 26, 3)'
      )
  })

  // DASH-ESM-005
  it('preserva o tema apos atualizar a pagina', () => {
    simularDashboard()

    abrirDashboard()

    cy.get(seletor('theme-toggle'))
      .click()

    cy.get(seletor('professional-theme'))
      .should('have.attr', 'data-theme', 'dark')

    cy.window().should((window) => {
      expect(
        window.localStorage.getItem(
          'vetflow_theme'
        )
      ).to.equal('dark')
    })

    cy.reload()

    cy.wait('@dashboard')

    cy.get(seletor('professional-theme'))
      .should('have.attr', 'data-theme', 'dark')

    cy.get(seletor('theme-toggle'))
      .click()

    cy.get(seletor('professional-theme'))
      .should('have.attr', 'data-theme', 'light')

    cy.window().should((window) => {
      expect(
        window.localStorage.getItem(
          'vetflow_theme'
        )
      ).to.equal('light')
    })
  })

  // DASH-ESM-006
  it('exibe estado vazio sem dados ficticios', () => {
    simularDashboard({
      data: {
        pets_com_agendamentos: 0,
        agendamentos_total: 0,
        atendimentos_hoje: 0,
        agendamentos_ativos_hoje: 0,
        proximos_agendamentos: []
      }
    })

    abrirDashboard()

    cy.get(seletor('total-pets'))
      .should('have.text', '0')

    cy.get(seletor('agendamentos-ativos-hoje'))
      .should('have.text', '0')

    cy.contains(
      'Nenhum próximo atendimento encontrado.'
    ).should('be.visible')

    cy.get(seletor('proximo-atendimento'))
      .should('not.exist')
  })

  // DASH-ESM-007
  it('permite recuperar uma falha da API', () => {
    let requisicoes = 0

    cy.intercept(
      'GET',
      '**/api/dashboard-profissional',
      (req) => {
        requisicoes++

        if (requisicoes === 1) {
          req.reply({
            statusCode: 500,
            body: {
              message: 'Erro de teste'
            }
          })

          return
        }

        req.reply({
          statusCode: 200,
          body: criarResumo()
        })
      }
    ).as('dashboard')

    abrirDashboard()

    cy.contains(
      'Não foi possível carregar os dados do Dashboard.'
    ).should('be.visible')

    cy.get(seletor('total-pets'))
      .should('contain.text', '—')

    cy.contains(
      'button',
      'Tentar novamente'
    ).click()

    cy.wait('@dashboard')
      .its('response.statusCode')
      .should('eq', 200)

    cy.get(seletor('total-pets'))
      .should('have.text', '3')

    cy.get(seletor('proximo-atendimento'))
      .should('have.length', 2)

    cy.contains(
      'Não foi possível carregar os dados do Dashboard.'
    ).should('not.exist')
  })

  // DASH-ESM-008
  it('mantem o layout responsivo no celular', () => {
    cy.viewport(375, 812)

    simularDashboard()

    abrirDashboard()

    cy.get(seletor('saudacao-dashboard'))
      .should('be.visible')

    cy.get(seletor('theme-toggle'))
      .should('be.visible')

    cy.get(seletor('proximo-atendimento'))
      .should('have.length', 2)

    cy.window().should((window) => {
      expect(
        window.document.documentElement.scrollWidth
      ).to.be.at.most(window.innerWidth)
    })

    cy.get(seletor('theme-toggle'))
      .click()

    cy.get(seletor('professional-theme'))
      .should('have.attr', 'data-theme', 'dark')

    cy.window().should((window) => {
      expect(
        window.document.documentElement.scrollWidth
      ).to.be.at.most(window.innerWidth)
    })
  })

  // DASH-ESM-009
  it('direciona para a agenda pelo link ver todos', () => {
    simularDashboard()

    cy.intercept('GET', '**/api/agendamentos', {
      statusCode: 200,
      body: {
        data: []
      }
    }).as('agenda')

    abrirDashboard()

    cy.get(seletor('theme-toggle'))
      .click()

    cy.contains(
      'a',
      'Ver todos'
    ).click()

    cy.location('pathname')
      .should('eq', '/agenda')

    cy.wait('@agenda')

    cy.get(seletor('professional-theme'))
      .should('have.attr', 'data-theme', 'dark')
  })
})