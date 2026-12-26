describe('VetFlow - Disponibilidade profissional', () => {
  const baseUrl = 'http://vetflow.test'

  const veterinario = {
    id: 9001,
    nome: 'Lucas Teste',
    email: 'lucas.qa@example.test',
    ativo: true,
    status_crmv: 'aprovado',
    email_verified_at: '2026-11-26T10:00:00.000Z'
  }

  const seletor = nome => `[data-cy="${nome}"]`

  function configuracaoExistente() {
    return {
      duracao_consulta_minutos: 30,
      disponibilidade_configurada: true,
      horarios: [
        {
          id: 1,
          dia_semana: 1,
          hora_inicio: '08:00:00',
          hora_fim: '12:00:00'
        },
        {
          id: 2,
          dia_semana: 1,
          hora_inicio: '13:00:00',
          hora_fim: '18:00:00'
        }
      ]
    }
  }

  function configuracaoVazia() {
    return {
      duracao_consulta_minutos: 30,
      disponibilidade_configurada: false,
      horarios: []
    }
  }

  function prepararSessao(window) {
    window.sessionStorage.setItem(
      'vetflow_token',
      'token-cypress-disponibilidade'
    )

    window.sessionStorage.setItem(
      'vetflow_user',
      JSON.stringify(veterinario)
    )
  }

  beforeEach(() => {
    cy.viewport(1280, 900)

    cy.intercept('GET', '**/api/me', {
      statusCode: 200,
      body: { veterinario }
    }).as('sessao')
  })

  function abrirPagina() {
    cy.visit(`${baseUrl}/disponibilidade`, {
      onBeforeLoad: prepararSessao
    })

    cy.wait('@sessao')
  }

  function abrirDisponibilidade(
    dados = configuracaoExistente()
  ) {
    cy.intercept('GET', '**/api/disponibilidade', {
      statusCode: 200,
      body: dados
    }).as('consultarDisponibilidade')

    abrirPagina()

    cy.wait('@consultarDisponibilidade')

    cy.get(seletor('disponibilidade-formulario'))
      .should('be.visible')
  }

  function interceptarSalvamento(delay = 0) {
    cy.intercept(
      'PUT',
      '**/api/disponibilidade/horarios',
      req => {
        const dados = req.body

        req.reply({
          statusCode: 200,
          delay,
          body: {
            duracao_consulta_minutos:
              dados.duracao_consulta_minutos,

            disponibilidade_configurada: true,

            horarios: dados.horarios.map(
              (horario, indice) => ({
                id: indice + 1,
                dia_semana: horario.dia_semana,
                hora_inicio: `${horario.hora_inicio}:00`,
                hora_fim: `${horario.hora_fim}:00`
              })
            )
          }
        })
      }
    ).as('salvarDisponibilidade')
  }

  function dia(numero) {
    return cy.get(
      seletor(`disponibilidade-dia-${numero}`)
    )
  }

  function ativarDia(numero) {
    cy.get(
      seletor(`disponibilidade-ativar-${numero}`)
    ).click()
  }

  function alterarDuracao(valor) {
    cy.get(seletor('disponibilidade-duracao'))
      .clear()
      .type(String(valor))
  }

  function preencherHorario(
    numeroDia,
    indice,
    inicio,
    fim
  ) {
    dia(numeroDia)
      .find(seletor('disponibilidade-hora-inicio'))
      .eq(indice)
      .clear()
      .type(inicio)

    dia(numeroDia)
      .find(seletor('disponibilidade-hora-fim'))
      .eq(indice)
      .clear()
      .type(fim)
  }

  function salvar() {
    cy.get(seletor('disponibilidade-salvar'))
      .click()
  }

  function verificarErro(mensagem) {
    cy.contains(
      '[role="alert"]:visible',
      mensagem,
      { matchCase: false }
    ).should('be.visible')
  }

  function monitorarSalvamentoInvalido() {
    cy.intercept(
      'PUT',
      '**/api/disponibilidade/horarios',
      req => {
        req.reply({
          statusCode: 422,
          body: {
            message: 'Requisição inesperada.'
          }
        })
      }
    ).as('salvamentoInvalido')
  }

  function verificarQueNaoSalvou() {
    cy.get('@salvamentoInvalido.all')
      .should('have.length', 0)
  }

  // DISP-001
  it('carrega a disponibilidade existente', () => {
    abrirDisponibilidade()

    cy.get(seletor('disponibilidade-duracao'))
      .should('have.value', '30')

    cy.get(seletor('disponibilidade-ativar-1'))
      .should('have.attr', 'aria-checked', 'true')

    dia(1)
      .find(seletor('disponibilidade-periodo'))
      .should('have.length', 2)

    dia(1)
      .find(seletor('disponibilidade-hora-inicio'))
      .first()
      .should('have.value', '08:00')

    dia(1)
      .find(seletor('disponibilidade-hora-fim'))
      .last()
      .should('have.value', '18:00')

    cy.get(seletor('disponibilidade-total-dias'))
      .should('contain.text', '1/7')

    cy.get(seletor('disponibilidade-total-periodos'))
      .should('contain.text', '2')

    cy.get(seletor('disponibilidade-salvar'))
      .should('be.disabled')
  })

  // DISP-002
  it('carrega uma agenda ainda nao configurada', () => {
    abrirDisponibilidade(configuracaoVazia())

    cy.get(seletor('disponibilidade-situacao'))
      .should(
        'contain.text',
        'Configure sua disponibilidade'
      )

    cy.get(seletor('disponibilidade-total-dias'))
      .should('contain.text', '0/7')

    cy.get(seletor('disponibilidade-periodo'))
      .should('not.exist')

    cy.get(seletor('disponibilidade-salvar'))
      .should('not.be.disabled')
  })

  // DISP-003
  it('salva um expediente valido', () => {
    interceptarSalvamento()

    abrirDisponibilidade(configuracaoVazia())

    ativarDia(1)

    alterarDuracao(40)

    preencherHorario(1, 0, '08:00', '12:00')

    salvar()

    cy.wait('@salvarDisponibilidade')
      .then(({ request, response }) => {
        expect(response.statusCode).to.eq(200)

        expect(request.body).to.deep.equal({
          duracao_consulta_minutos: 40,
          horarios: [
            {
              dia_semana: 1,
              hora_inicio: '08:00',
              hora_fim: '12:00'
            }
          ]
        })
      })

    cy.get(seletor('disponibilidade-sucesso'))
      .should(
        'contain.text',
        'Disponibilidade salva com sucesso!'
      )

    cy.get(seletor('disponibilidade-salvar'))
      .should('be.disabled')
  })

  // DISP-004
  it('adiciona multiplos periodos no mesmo dia', () => {
    interceptarSalvamento()

    abrirDisponibilidade(configuracaoVazia())

    ativarDia(1)

    dia(1)
      .find(
        seletor('disponibilidade-adicionar-periodo')
      )
      .click()

    preencherHorario(1, 0, '08:00', '12:00')
    preencherHorario(1, 1, '13:00', '18:00')

    dia(1)
      .find(seletor('disponibilidade-periodo'))
      .should('have.length', 2)

    salvar()

    cy.wait('@salvarDisponibilidade')
      .its('request.body.horarios')
      .should('deep.equal', [
        {
          dia_semana: 1,
          hora_inicio: '08:00',
          hora_fim: '12:00'
        },
        {
          dia_semana: 1,
          hora_inicio: '13:00',
          hora_fim: '18:00'
        }
      ])
  })

  // DISP-005
  it('remove periodos de atendimento', () => {
    interceptarSalvamento()

    abrirDisponibilidade()

    dia(1)
      .find(
        seletor('disponibilidade-remover-periodo')
      )
      .last()
      .click()

    dia(1)
      .find(seletor('disponibilidade-periodo'))
      .should('have.length', 1)

    salvar()

    cy.wait('@salvarDisponibilidade')
      .its('request.body.horarios')
      .should('deep.equal', [
        {
          dia_semana: 1,
          hora_inicio: '08:00',
          hora_fim: '12:00'
        }
      ])
  })

  // DISP-006
  it('rejeita horarios invertidos', () => {
    monitorarSalvamentoInvalido()

    abrirDisponibilidade()

    preencherHorario(1, 0, '12:00', '08:00')

    salvar()

    verificarErro(
      'o horário final deve ser posterior ao inicial'
    )

    verificarQueNaoSalvou()
  })

  // DISP-007
  it('rejeita horarios iguais', () => {
    monitorarSalvamentoInvalido()

    abrirDisponibilidade()

    preencherHorario(1, 0, '08:00', '08:00')

    salvar()

    verificarErro(
      'o horário final deve ser posterior ao inicial'
    )

    verificarQueNaoSalvou()
  })

  // DISP-008
  it('rejeita periodos sobrepostos', () => {
    monitorarSalvamentoInvalido()

    abrirDisponibilidade()

    preencherHorario(1, 1, '10:00', '14:00')

    salvar()

    verificarErro(
      'existem períodos de atendimento sobrepostos'
    )

    verificarQueNaoSalvou()
  })

  // DISP-009
  it('valida os limites da duracao da consulta', () => {
    monitorarSalvamentoInvalido()

    abrirDisponibilidade()

    alterarDuracao(14)

    salvar()

    verificarErro('entre 15 e 240 minutos')

    alterarDuracao(241)

    salvar()

    verificarErro('entre 15 e 240 minutos')

    verificarQueNaoSalvou()
  })

  // DISP-010
  it('rejeita periodos insuficientes para a consulta', () => {
    monitorarSalvamentoInvalido()

    abrirDisponibilidade()

    alterarDuracao(60)

    preencherHorario(1, 0, '08:00', '08:30')

    salvar()

    verificarErro(
      'o período precisa comportar pelo menos uma consulta'
    )

    verificarQueNaoSalvou()
  })

  // DISP-011
  it('descarta alteracoes nao salvas', () => {
    abrirDisponibilidade()

    alterarDuracao(45)

    preencherHorario(1, 0, '09:00', '12:00')

    cy.contains('button', /^Ter(?:ça(?:-feira)?)?$/i)
      .should('be.visible')
      .click()

    ativarDia(2)

    cy.get(seletor('disponibilidade-restaurar'))
      .click()

    cy.get(seletor('disponibilidade-duracao'))
      .should('have.value', '30')

    dia(1)
      .find(seletor('disponibilidade-hora-inicio'))
      .first()
      .should('have.value', '08:00')

    cy.get(seletor('disponibilidade-ativar-2'))
      .should('have.attr', 'aria-checked', 'false')

    cy.get(seletor('disponibilidade-salvar'))
      .should('be.disabled')
  })

  // DISP-012
  it('solicita confirmacao antes de fechar a agenda', () => {
    interceptarSalvamento()

    abrirDisponibilidade()

    ativarDia(1)

    salvar()

    cy.get(
      seletor('disponibilidade-confirmar-fechamento')
    ).should('be.visible')

    cy.get('@salvarDisponibilidade.all')
      .should('have.length', 0)

    cy.get(
      seletor('disponibilidade-confirmar-salvar')
    ).click()

    cy.wait('@salvarDisponibilidade')
      .its('request.body.horarios')
      .should('deep.equal', [])

    cy.get(seletor('disponibilidade-sucesso'))
      .should('be.visible')

    cy.get(seletor('disponibilidade-total-dias'))
      .should('contain.text', '0/7')
  })

  // DISP-013
  it('permite cancelar o fechamento da agenda', () => {
    monitorarSalvamentoInvalido()

    abrirDisponibilidade()

    ativarDia(1)

    salvar()

    cy.get(
      seletor('disponibilidade-confirmar-fechamento')
    )
      .contains('button', 'Voltar')
      .click()

    cy.get(
      seletor('disponibilidade-confirmar-fechamento')
    ).should('not.exist')

    verificarQueNaoSalvou()

    cy.get(seletor('disponibilidade-restaurar'))
      .click()

    cy.get(seletor('disponibilidade-total-dias'))
      .should('contain.text', '1/7')
  })

  // DISP-014
  it('exibe conflito retornado pela API', () => {
    const mensagem =
      'Existe uma consulta futura que ficaria fora do novo expediente.'

    cy.intercept(
      'PUT',
      '**/api/disponibilidade/horarios',
      {
        statusCode: 422,
        body: {
          message: mensagem,
          errors: {
            horarios: [mensagem]
          }
        }
      }
    ).as('conflitoAgenda')

    abrirDisponibilidade()

    alterarDuracao(40)

    salvar()

    cy.wait('@conflitoAgenda')
      .its('response.statusCode')
      .should('eq', 422)

    verificarErro(mensagem)

    cy.get(seletor('disponibilidade-sucesso'))
      .should('not.exist')

    cy.get(seletor('disponibilidade-duracao'))
      .should('have.value', '40')

    cy.get(seletor('disponibilidade-restaurar'))
      .click()

    cy.get(seletor('disponibilidade-duracao'))
      .should('have.value', '30')
  })

  // DISP-015
  it('permite recuperar uma falha de carregamento', () => {
    let tentativas = 0

    cy.intercept(
      'GET',
      '**/api/disponibilidade',
      req => {
        tentativas++

        if (tentativas === 1) {
          req.reply({
            statusCode: 500,
            body: {
              message: 'Erro de teste.'
            }
          })

          return
        }

        req.reply({
          statusCode: 200,
          body: configuracaoExistente()
        })
      }
    ).as('carregarDisponibilidade')

    abrirPagina()

    cy.wait('@carregarDisponibilidade')
      .its('response.statusCode')
      .should('eq', 500)

    cy.get(
      seletor('disponibilidade-erro-carregamento')
    ).should('be.visible')

    cy.contains('button', 'Tentar novamente')
      .click()

    cy.wait('@carregarDisponibilidade')
      .its('response.statusCode')
      .should('eq', 200)

    cy.get(seletor('disponibilidade-formulario'))
      .should('be.visible')
  })

  // DISP-016
  it('impede novos salvamentos durante uma requisicao', () => {
    interceptarSalvamento(1500)

    abrirDisponibilidade()

    alterarDuracao(40)

    salvar()

    cy.get(seletor('disponibilidade-salvar'))
      .should('be.disabled')
      .and('contain.text', 'Salvando')

    cy.get(seletor('disponibilidade-duracao'))
      .should('be.disabled')

    cy.get(seletor('disponibilidade-ativar-1'))
      .should('be.disabled')

    cy.wait('@salvarDisponibilidade')

    cy.get(seletor('disponibilidade-sucesso'))
      .should('be.visible')

    cy.get('@salvarDisponibilidade.all')
      .should('have.length', 1)
  })

  // DISP-017
    it('oculta os avisos temporarios apos cinco segundos', () => {
    cy.clock(Date.now(), [
      'setTimeout',
      'clearTimeout'
    ])

    abrirDisponibilidade()

    // Os avisos devem aparecer inicialmente.
    cy.get(seletor('disponibilidade-situacao'))
      .should('be.visible')

    cy.get(seletor('disponibilidade-aviso-fuso'))
      .should('be.visible')
      .and('contain.text', 'Horário de Brasília')

    // A informação fixa também deve estar visível.
    cy.get(seletor('disponibilidade-fuso-fixo'))
      .should('be.visible')
      .and('contain.text', 'America/Sao_Paulo')

    // Os avisos ainda devem existir antes de 5 segundos.
    cy.tick(4999)

    cy.get(seletor('disponibilidade-situacao'))
      .should('be.visible')

    cy.get(seletor('disponibilidade-aviso-fuso'))
      .should('be.visible')

    // Completa os 5 segundos.
    cy.tick(1)

    // Os dois avisos temporários devem desaparecer.
    cy.get(seletor('disponibilidade-situacao'))
      .should('not.exist')

    cy.get(seletor('disponibilidade-aviso-fuso'))
      .should('not.exist')

    // A informação fixa deve continuar visível.
    cy.get(seletor('disponibilidade-fuso-fixo'))
      .should('be.visible')
      .and('contain.text', 'Horário de Brasília')
      .and('contain.text', 'America/Sao_Paulo')
  })

  // DISP-018
  it('mantem a interface acessivel no celular', () => {
    cy.viewport(375, 812)

    abrirDisponibilidade()

    cy.get(seletor('disponibilidade-formulario'))
      .should('be.visible')

    cy.get(seletor('disponibilidade-duracao'))
      .should('be.visible')

    dia(1)
      .find(seletor('disponibilidade-hora-inicio'))
      .first()
      .should('be.visible')

    cy.get(seletor('disponibilidade-salvar'))
      .scrollIntoView()
      .should('be.visible')

    cy.document().should(documento => {
      expect(
        documento.documentElement.scrollWidth
      ).to.be.at.most(
        documento.documentElement.clientWidth + 1
      )
    })

    cy.viewport(768, 1024)

    cy.document().should(documento => {
      expect(
        documento.documentElement.scrollWidth
      ).to.be.at.most(
        documento.documentElement.clientWidth + 1
      )
    })
  })
})
