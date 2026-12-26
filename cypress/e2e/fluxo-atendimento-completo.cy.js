describe('VetFlow - Fluxo completo do atendimento', () => {
  const baseUrl = 'http://vetflow.test'

  const veterinario = {
    id: 9001,
    nome: 'Veterinario QA',
    email: 'vet.qa@example.test',
    ativo: true,
    status_crmv: 'aprovado',
    email_verified_at: '2026-11-26T10:00:00.000Z'
  }

  const pet = {
    id: 870,
    nome: 'Bento',
    tutor_id: 880,
    tutor: {
      id: 880,
      nome: 'Juliana Teste'
    }
  }

  let agendamento
  let prontuario
  let falharProximaFinalizacao

  beforeEach(() => {
    agendamento = {
      id: 871,
      veterinario_id: 9001,
      pet_id: 870,
      data_hora: '2027-02-20T14:00:00',
      status: 'confirmado',
      tipo: 'Consulta',
      observacao: 'Atendimento ficticio para QA',
      pet
    }

    prontuario = null
    falharProximaFinalizacao = false

    cy.intercept('GET', '**/api/me', {
      statusCode: 200,
      body: { veterinario }
    }).as('sessao')

    // Perfil clinico consultado durante o atendimento.
    cy.intercept('GET', '**/api/pets/870', {
      statusCode: 200,
      body: {
        ...pet,
        especie: 'Cachorro',
        raca: 'SRD',
        sexo: 'macho',
        castrado: false,
        data_nascimento: '2023-05-12',
        foto_url: null,
        foto_publica_url: null,
        peso_inicial_kg: '12.00',
        peso_inicial_data: '2026-12-01',
        alergias: 'Nenhuma conhecida',
        contraindicacoes: 'Não informado',
        restricoes_clinicas: 'Não informado',
        doencas_cronicas: 'Nenhuma conhecida',
        medicamentos_em_uso: 'Nenhum conhecido',
        historico_cirurgico: 'Não informado',
        observacoes_clinicas: 'Paciente fictício para QA',
        consultas_realizadas: 0
      }
    }).as('perfilClinico')

    // Agenda reflete o estado atualizado do teste.
    cy.intercept('GET', '**/api/agendamentos', req => {
      req.reply({
        statusCode: 200,
        body: {
          data: [{ ...agendamento }]
        }
      })
    }).as('listarAgenda')

    cy.intercept(
      'GET',
      '**/api/agendamentos/871',
      req => {
        req.reply({
          statusCode: 200,
          body: { ...agendamento }
        })
      }
    ).as('buscarAgendamento')

    // Busca o prontuario atual do agendamento.
    cy.intercept(
      'GET',
      '**/api/agendamentos/871/prontuario',
      req => {
        req.reply({
          statusCode: 200,
          body: {
            data: prontuario
              ? { ...prontuario }
              : null
          }
        })
      }
    ).as('buscarProntuario')

    // Lista os prontuarios do veterinario ficticio.
    cy.intercept('GET', '**/api/prontuarios', req => {
      req.reply({
        statusCode: 200,
        body: {
          data: prontuario
            ? [{ ...prontuario }]
            : []
        }
      })
    }).as('listarProntuarios')

    // Primeiro salvamento: cria o rascunho.
    cy.intercept(
      'POST',
      '**/api/prontuarios/rascunhos',
      req => {
        expect(req.body.pet_id).to.eq(870)
        expect(req.body.agendamento_id).to.eq(871)

        prontuario = {
          id: 951,
          veterinario_id: 9001,
          pet_id: 870,
          agendamento_id: 871,
          data_consulta: '2026-12-04T19:00:00',
          status: 'rascunho',
          ...req.body,
          pet
        }

        req.reply({
          statusCode: 201,
          body: { ...prontuario }
        })
      }
    ).as('criarRascunho')

    // Salvamentos seguintes atualizam o mesmo registro.
    cy.intercept(
      'PATCH',
      '**/api/prontuarios/951/rascunho',
      req => {
        expect(prontuario).not.to.be.null
        expect(prontuario.status).to.eq('rascunho')

        prontuario = {
          ...prontuario,
          ...req.body
        }

        req.reply({
          statusCode: 200,
          body: { ...prontuario }
        })
      }
    ).as('atualizarRascunho')

    // Somente a finalizacao altera a Agenda.
    cy.intercept(
      'POST',
      '**/api/prontuarios/951/finalizar',
      req => {
        if (falharProximaFinalizacao) {
          falharProximaFinalizacao = false

          req.reply({
            statusCode: 500,
            body: {
              message: 'Falha temporaria ao finalizar.'
            }
          })

          return
        }

        expect(prontuario).not.to.be.null
        expect(prontuario.status).to.eq('rascunho')

        prontuario = {
          ...prontuario,
          status: 'finalizado'
        }

        agendamento = {
          ...agendamento,
          status: 'concluido'
        }

        req.reply({
          statusCode: 200,
          body: { ...prontuario }
        })
      }
    ).as('finalizarAtendimento')
  })

  function prepararSessao(window) {
    window.sessionStorage.setItem(
      'vetflow_token',
      'token-cypress-atendimento'
    )

    window.sessionStorage.setItem(
      'vetflow_user',
      JSON.stringify(veterinario)
    )
  }

  function abrirAgenda() {
    cy.visit(`${baseUrl}/agenda`, {
      onBeforeLoad: prepararSessao
    })

    cy.wait('@listarAgenda')

    cy.get('[data-cy="agenda-item"]')
      .should('have.length', 1)
      .and('contain.text', 'Bento')
  }

  function iniciarPelaAgenda() {
    abrirAgenda()

    cy.get('[data-cy="agenda-iniciar-atendimento"]')
      .click()

    cy.location('pathname')
      .should('eq', '/prontuarios')

    cy.location('search')
      .should('contain', 'agendamento_id=871')

    cy.wait('@buscarAgendamento')
    cy.wait('@buscarProntuario')

    cy.get('[data-cy="atendimento-titulo"]')
      .should('contain.text', 'Bento')

    cy.get('[data-cy="atendimento-resumo"]')
      .should('contain.text', 'Juliana Teste')

    cy.get('[data-cy="prontuario-formulario"]')
      .should('be.visible')
  }

  function abrirModalFinalizacao() {
    cy.get('[data-cy="atendimento-finalizar"]')
      .click()

    cy.get('[data-cy="modal-finalizacao"]')
      .should('be.visible')

    cy.get('[data-cy="modal-finalizacao"]')
      .should('contain.text', 'Bento')
      .and('contain.text', 'Confirmar finalização')

    cy.get('[data-cy="finalizacao-voltar"]')
      .should('be.visible')

    cy.get('[data-cy="finalizacao-confirmar"]')
      .should('be.visible')
  }

  // CT-FLUXO-001
  it('salva, recupera e finaliza o mesmo atendimento', () => {
    iniciarPelaAgenda()

    cy.get('[data-cy="atendimento-peso"]')
      .type('12.50')

    cy.get('[data-cy="atendimento-observacoes"]')
      .type('Paciente alerta e responsivo.')

    cy.get('[data-cy="orientacao-item"]')
      .first()
      .type('Monitorar hidratacao.')

    cy.get('[data-cy="orientacao-adicionar"]')
      .click()

    cy.get('[data-cy="orientacao-item"]')
      .last()
      .type('Retornar para reavaliacao.')

    // ETAPA 1: salvar rascunho.
    cy.get('[data-cy="atendimento-salvar-rascunho"]')
      .click()

    cy.wait('@criarRascunho')
      .its('response.statusCode')
      .should('eq', 201)

    cy.get('[data-cy="prontuario-sucesso"]')
      .should('contain.text', 'Rascunho salvo')

    cy.then(() => {
      expect(prontuario.status).to.eq('rascunho')
      expect(prontuario.agendamento_id).to.eq(871)

      // A consulta continua confirmada.
      expect(agendamento.status).to.eq('confirmado')
    })

    // ETAPA 2: atualizar a pagina e recuperar dados.
    cy.reload()

    cy.wait('@buscarProntuario')

    cy.get('[data-cy="atendimento-status-rascunho"]')
      .should('be.visible')

    cy.get('[data-cy="atendimento-peso"]')
      .should('have.value', '12.5')

    cy.get('[data-cy="atendimento-observacoes"]')
      .should(
        'have.value',
        'Paciente alerta e responsivo.'
      )

    cy.get('[data-cy="orientacao-item"]')
      .should('have.length', 2)

    // ETAPA 3: revisar e salvar novamente.
    cy.get('[data-cy="atendimento-observacoes"]')
      .clear()
      .type('Paciente alerta. Rascunho revisado.')

    cy.get('[data-cy="atendimento-salvar-rascunho"]')
      .click()

    cy.wait('@atualizarRascunho')
      .its('response.statusCode')
      .should('eq', 200)

    cy.get('[data-cy="prontuario-sucesso"]')
      .should('contain.text', 'Rascunho salvo')

    cy.then(() => {
      expect(prontuario.observacoes)
        .to.eq('Paciente alerta. Rascunho revisado.')

      expect(agendamento.status).to.eq('confirmado')
    })

    // ETAPA 4: abrir a nova modal verde.
    abrirModalFinalizacao()

    // Abrir a modal nao deve finalizar nada.
    cy.get('@finalizarAtendimento.all')
      .should('have.length', 0)

    // Confirmar pela modal do VetFlow.
    cy.get('[data-cy="finalizacao-confirmar"]')
      .click()

    cy.get('[data-cy="modal-finalizacao"]')
      .should('not.exist')

    // Antes da finalizacao, os dados sao salvos.
    cy.wait('@atualizarRascunho')
      .its('response.statusCode')
      .should('eq', 200)

    cy.wait('@finalizarAtendimento')
      .its('response.statusCode')
      .should('eq', 200)

    cy.get('[data-cy="atendimento-finalizado"]')
      .should('be.visible')

    cy.get('[data-cy="prontuario-formulario"]')
      .should('not.exist')

    // Aguarda concluir toda a atualizacao da tela.
    cy.get('[data-cy="prontuario-sucesso"]')
      .should('contain.text', 'Atendimento finalizado')

    cy.then(() => {
      expect(prontuario.status).to.eq('finalizado')
      expect(agendamento.status).to.eq('concluido')
    })

    // ETAPA 5: conferir na Agenda.
    cy.contains('button', 'Voltar à Agenda')
      .should('be.visible')
      .click()

    cy.location('pathname', { timeout: 10000 })
      .should('eq', '/agenda')

    cy.get('[data-cy="agenda-item"]')
      .should('contain.text', 'Concluído')
      .and('contain.text', 'Bento')

    cy.get('[data-cy="agenda-iniciar-atendimento"]')
      .should('not.exist')

    // ETAPA 6: abrir o prontuario finalizado.
    cy.get('[data-cy="agenda-ver-prontuario"]')
      .click()

    cy.location('pathname')
      .should('eq', '/prontuarios')

    cy.wait('@buscarProntuario')

    cy.get('[data-cy="atendimento-finalizado"]')
      .should('be.visible')
      .and(
        'contain.text',
        'Paciente alerta. Rascunho revisado.'
      )

    cy.get('[data-cy="prontuario-formulario"]')
      .should('not.exist')

    // Apenas um prontuario foi criado.
    cy.get('@criarRascunho.all')
      .should('have.length', 1)
  })

  // CT-FLUXO-002
  it('cancela a modal sem salvar nem finalizar', () => {
    iniciarPelaAgenda()

    cy.get('[data-cy="atendimento-observacoes"]')
      .type('Informacao ainda nao confirmada.')

    abrirModalFinalizacao()

    cy.get('@criarRascunho.all')
      .should('have.length', 0)

    cy.get('@finalizarAtendimento.all')
      .should('have.length', 0)

    // Voltar e revisar.
    cy.get('[data-cy="finalizacao-voltar"]')
      .click()

    cy.get('[data-cy="modal-finalizacao"]')
      .should('not.exist')

    cy.get('[data-cy="prontuario-formulario"]')
      .should('be.visible')

    cy.get('[data-cy="atendimento-observacoes"]')
      .should(
        'have.value',
        'Informacao ainda nao confirmada.'
      )

    cy.get('@criarRascunho.all')
      .should('have.length', 0)

    cy.get('@finalizarAtendimento.all')
      .should('have.length', 0)

    cy.then(() => {
      expect(prontuario).to.be.null
      expect(agendamento.status).to.eq('confirmado')
    })
  })

  // CT-FLUXO-003
  it('preserva rascunho quando a finalizacao falha', () => {
    iniciarPelaAgenda()

    cy.get('[data-cy="atendimento-observacoes"]')
      .type('Registro de teste.')

    // Simula erro 500 apenas na primeira tentativa.
    cy.then(() => {
      falharProximaFinalizacao = true
    })

    abrirModalFinalizacao()

    cy.get('[data-cy="finalizacao-confirmar"]')
      .click()

    cy.wait('@criarRascunho')
      .its('response.statusCode')
      .should('eq', 201)

    cy.wait('@finalizarAtendimento')
      .its('response.statusCode')
      .should('eq', 500)

    cy.get('[data-cy="prontuario-formulario"]')
      .should('be.visible')

    cy.get('[data-cy="prontuario-formulario"]')
      .find('[role="alert"]')
      .should('be.visible')

    cy.then(() => {
      expect(prontuario.status).to.eq('rascunho')
      expect(agendamento.status).to.eq('confirmado')
    })

    // Segunda tentativa abre novamente a modal.
    abrirModalFinalizacao()

    cy.get('[data-cy="finalizacao-confirmar"]')
      .click()

    cy.wait('@atualizarRascunho')

    cy.wait('@finalizarAtendimento')
      .its('response.statusCode')
      .should('eq', 200)

    cy.get('[data-cy="prontuario-sucesso"]')
      .should('contain.text', 'Atendimento finalizado')

    cy.get('[data-cy="atendimento-finalizado"]')
      .should('be.visible')

    // Recuperacao sem duplicar rascunhos.
    cy.get('@criarRascunho.all')
      .should('have.length', 1)

    cy.get('@finalizarAtendimento.all')
      .should('have.length', 2)

    cy.then(() => {
      expect(prontuario.status).to.eq('finalizado')
      expect(agendamento.status).to.eq('concluido')
    })
  })
})
