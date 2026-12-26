describe('VetFlow - Autenticação profissional', () => {
  const baseUrl = 'http://vetflow.test'

  const veterinarioPendente = {
    id: 9001,
    nome: 'Veterinária Teste QA',
    email: 'vet.qa@example.test',
    crmv: 'TESTE-QA-9001',
    status_crmv: 'pendente',
    ativo: true,
    email_verified_at: null,
    motivo_rejeicao_crmv: null
  }

  const veterinarioAprovado = {
    ...veterinarioPendente,
    status_crmv: 'aprovado',
    email_verified_at: '2026-11-12T10:00:00.000Z'
  }

  const aprovadoSemEmail = {
    ...veterinarioAprovado,
    email_verified_at: null
  }

  const dadosDashboard = {
    data: {
      pets_com_agendamentos: 2,
      agendamentos_total: 7,
      atendimentos_hoje: 1,
      proximos_agendamentos: [
        {
          id: 901,
          data_hora: '2099-01-15T09:00:00',
          pet_nome: 'Rex',
          tutor_nome: 'Maria Teste',
          status: 'confirmado'
        },
        {
          id: 902,
          data_hora: '2099-01-16T14:30:00',
          pet_nome: 'Luna',
          tutor_nome: 'Carlos Teste',
          status: 'pendente'
        }
      ]
    }
  }

  function prepararSessao(window, veterinario) {
    window.sessionStorage.setItem(
      'vetflow_token',
      'token-simulado-cypress'
    )

    window.sessionStorage.setItem(
      'vetflow_user',
      JSON.stringify(veterinario)
    )
  }

  function simularSessao(veterinario) {
    cy.intercept('GET', '**/api/me', {
      statusCode: 200,
      body: { veterinario }
    }).as('consultarSessao')
  }

  function simularDashboard() {
    cy.intercept(
      'GET',
      '**/api/dashboard-profissional',
      {
        statusCode: 200,
        body: dadosDashboard
      }
    ).as('carregarDashboard')
  }

  // CT-001
  it('abre a recuperação de senha pelo login', () => {
    cy.visit(`${baseUrl}/login`)

    cy.contains('Esqueceu a senha?').click()

    cy.url().should('include', '/recuperar-senha')

    cy.contains('Recuperar senha').should('be.visible')

    cy.get('#email-recuperacao').should('be.visible')
  })

  // CT-002
  it('mostra o formulário de código após solicitar recuperação', () => {
    cy.intercept(
      'POST',
      '**/api/senha/recuperacao/solicitar',
      {
        statusCode: 200,
        body: {
          message:
            'Se o e-mail estiver cadastrado, enviaremos um código.'
        }
      }
    ).as('solicitarRecuperacao')

    cy.visit(`${baseUrl}/recuperar-senha`)

    cy.get('#email-recuperacao')
      .type('vet.qa@example.test')

    cy.contains('button', 'Enviar código').click()

    cy.wait('@solicitarRecuperacao')

    cy.get('#codigo-recuperacao').should('be.visible')
    cy.get('#nova-senha').should('be.visible')
    cy.get('#confirmar-nova-senha').should('be.visible')
  })

  // CT-003
  it('impede veterinário pendente de abrir o dashboard', () => {
    simularSessao(veterinarioPendente)

    cy.visit(`${baseUrl}/dashboard`, {
      onBeforeLoad(window) {
        prepararSessao(window, veterinarioPendente)
      }
    })

    cy.wait('@consultarSessao')

    cy.url().should('include', '/verificar-email')

    cy.contains('Confirmar e-mail').should('be.visible')
  })

  // CT-004
  it('mostra o motivo de rejeição do CRMV', () => {
    const rejeitado = {
      ...veterinarioAprovado,
      status_crmv: 'rejeitado',
      motivo_rejeicao_crmv:
        'Registro não localizado na consulta oficial.'
    }

    simularSessao(rejeitado)

    cy.visit(`${baseUrl}/dashboard`, {
      onBeforeLoad(window) {
        prepararSessao(window, rejeitado)
      }
    })

    cy.wait('@consultarSessao')

    cy.url().should('include', '/situacao-crmv')

    cy.contains('CRMV não aprovado')
      .should('be.visible')

    cy.contains(
      'Registro não localizado na consulta oficial.'
    ).should('be.visible')
  })

  // CT-005
  it('permite dashboard com CRMV e e-mail aprovados', () => {
    simularSessao(veterinarioAprovado)
    simularDashboard()

    cy.visit(`${baseUrl}/dashboard`, {
      onBeforeLoad(window) {
        prepararSessao(window, veterinarioAprovado)
      }
    })

    cy.wait('@consultarSessao')
    cy.wait('@carregarDashboard')

    cy.url().should('include', '/dashboard')

    cy.contains('Pets com agendamentos')
      .should('be.visible')
  })

  // CT-006
  it('direciona cadastro novo para confirmar e-mail', () => {
    cy.intercept('POST', '**/api/register', {
      statusCode: 201,
      body: {
        message: 'Cadastro realizado com sucesso!',
        token: 'token-simulado-cypress',
        veterinario: veterinarioPendente
      }
    }).as('cadastrarVeterinario')

    simularSessao(veterinarioPendente)

    cy.visit(`${baseUrl}/cadastro`)

    cy.get('#nome').type('Veterinária Teste QA')
    cy.get('#crmv').type('TESTE-QA-9001')
    cy.get('#email').type('vet.qa@example.test')
    cy.get('#cidade').type('Ibirité')
    cy.get('#uf').select('MG')
    cy.get('#password').type('SenhaSegura123!')
    cy.get('#password_confirmation')
      .type('SenhaSegura123!')

    cy.contains('button', 'Criar conta').click()

    cy.wait('@cadastrarVeterinario')
    cy.wait('@consultarSessao')

    cy.url().should('include', '/verificar-email')

    cy.contains('Confirmar e-mail').should('be.visible')
  })

  // CT-003 - CRMV aprovado, e-mail não confirmado
  it('bloqueia dashboard com CRMV aprovado e email não confirmado', () => {
    simularSessao(aprovadoSemEmail)

    cy.visit(`${baseUrl}/dashboard`, {
      onBeforeLoad(window) {
        prepararSessao(window, aprovadoSemEmail)
      }
    })

    cy.wait('@consultarSessao')

    cy.url().should('include', '/verificar-email')

    cy.contains('Pets com agendamentos')
      .should('not.exist')
  })

  // CT-003 - Login
  it('direciona login aprovado sem email para confirmação', () => {
    cy.intercept('POST', '**/api/login', {
      statusCode: 200,
      body: {
        token: 'token-simulado-cypress',
        veterinario: aprovadoSemEmail
      }
    }).as('fazerLogin')

    simularSessao(aprovadoSemEmail)

    cy.visit(`${baseUrl}/login`)

    cy.get('#email').type('vet.qa@example.test')
    cy.get('#password').type('SenhaSegura123!')

    cy.contains('button', 'Entrar').click()

    cy.wait('@fazerLogin')
    cy.wait('@consultarSessao')

    cy.url().should('include', '/verificar-email')

    cy.contains('Confirmar e-mail')
      .should('be.visible')
  })

  // CT - Confirmação de e-mail
  it('libera dashboard após confirmação do email', () => {
    let emailFoiConfirmado = false

    cy.intercept('GET', '**/api/me', (request) => {
      request.reply({
        statusCode: 200,
        body: {
          veterinario: emailFoiConfirmado
            ? veterinarioAprovado
            : aprovadoSemEmail
        }
      })
    }).as('consultarSessao')

    cy.intercept(
      'POST',
      '**/api/email/verificacao/confirmar',
      (request) => {
        emailFoiConfirmado = true

        request.reply({
          statusCode: 200,
          body: {
            message: 'E-mail confirmado com sucesso!',
            email_verificado: true
          }
        })
      }
    ).as('confirmarEmail')

    simularDashboard()

    cy.visit(`${baseUrl}/verificar-email`, {
      onBeforeLoad(window) {
        prepararSessao(window, aprovadoSemEmail)
      }
    })

    cy.wait('@consultarSessao')

    cy.get('#codigo-email').type('123456')

    cy.contains('button', 'Confirmar e-mail').click()

    cy.wait('@confirmarEmail')
    cy.wait('@consultarSessao')

    cy.contains('E-mail confirmado!')
      .should('be.visible')

    cy.contains('Continuar').click()

    cy.wait('@carregarDashboard')

    cy.url().should('include', '/dashboard')

    cy.contains('Pets com agendamentos')
      .should('be.visible')
  })

  // CT - Conta inativa
  it('bloqueia dashboard de conta inativa', () => {
    const inativo = {
      ...veterinarioAprovado,
      ativo: false
    }

    simularSessao(inativo)

    cy.visit(`${baseUrl}/dashboard`, {
      onBeforeLoad(window) {
        prepararSessao(window, inativo)
      }
    })

    cy.wait('@consultarSessao')

    cy.url().should('include', '/situacao-crmv')

    cy.contains('Conta inativa')
      .should('be.visible')
  })

  // DASH-001
  it('mostra indicadores e atendimentos recebidos da API', () => {
    simularSessao(veterinarioAprovado)
    simularDashboard()

    cy.visit(`${baseUrl}/dashboard`, {
      onBeforeLoad(window) {
        prepararSessao(window, veterinarioAprovado)
      }
    })

    cy.wait('@consultarSessao')
    cy.wait('@carregarDashboard')

    cy.get('[data-cy="total-pets"]')
      .should('contain.text', '2')

    cy.get('[data-cy="total-agendamentos"]')
      .should('contain.text', '7')

    cy.get('[data-cy="atendimentos-hoje"]')
      .should('contain.text', '1')

    cy.get('[data-cy="proximo-atendimento"]')
      .should('have.length', 2)

    cy.contains('Rex').should('be.visible')
    cy.contains('Luna').should('be.visible')
    cy.contains('Maria Teste').should('be.visible')
    cy.contains('Carlos Teste').should('be.visible')
  })

  // DASH-002
  it('abre agenda e cadastro de tutor pelos botões', () => {
    simularSessao(veterinarioAprovado)
    simularDashboard()

    cy.visit(`${baseUrl}/dashboard`, {
      onBeforeLoad(window) {
        prepararSessao(window, veterinarioAprovado)
      }
    })

    cy.wait('@carregarDashboard')

    cy.contains('Ver todos').click()

    cy.url().should('include', '/agenda')

    cy.visit(`${baseUrl}/dashboard`, {
      onBeforeLoad(window) {
        prepararSessao(window, veterinarioAprovado)
      }
    })

    cy.wait('@carregarDashboard')

    cy.contains( '[data-cy="header-primary-action"]',
     'Novo tutor'
    ).click()

    cy.url().should('include', '/tutores/novo')
  })
})
