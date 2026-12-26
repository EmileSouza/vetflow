describe('VetFlow - Central de Prontuarios', () => {
  const baseUrl = 'http://vetflow.test'

  const veterinario = {
    id: 9001,
    nome: 'Lucas Henrique Martins',
    email: 'lucas.qa@example.test',
    ativo: true,
    status_crmv: 'aprovado',
    email_verified_at: '2026-10-26T10:00:00.000Z'
  }

  const fifiAna = {
    id: 10,
    nome: 'Fifi',
    especie: 'Gato',
    raca: 'Siamês',
    tutor_id: 20,
    tutor: { id: 20, nome: 'Ana Maria' }
  }

  const fifiCamila = {
    id: 11,
    nome: 'Fifi',
    especie: 'Gato',
    raca: 'Persa',
    tutor_id: 21,
    tutor: { id: 21, nome: 'Camila Oliveira' }
  }

  const thor = {
    id: 12,
    nome: 'Thor',
    especie: 'Cachorro',
    raca: 'Golden Retriever',
    tutor_id: 22,
    tutor: { id: 22, nome: 'Mariana Oliveira' }
  }

  function registro(id, pet, data, motivo, status) {
    return {
      id,
      pet_id: pet.id,
      pet,
      veterinario_id: veterinario.id,
      agendamento_id: null,
      data_consulta: data,
      motivo,
      status,
      observacoes: 'Registro ficticio para QA',
      peso_kg: null,
      temperatura_c: null,
      prescricao: null
    }
  }

  const registros = [
    registro(
      101, fifiAna,
      '2026-11-01T12:00:00Z',
      'Consulta inicial',
      'finalizado'
    ),
    registro(
      102, fifiAna,
      '2026-11-30T12:00:00Z',
      'Retorno clinico',
      'rascunho'
    ),
    registro(
      103, fifiCamila,
      '2026-11-30T22:00:00Z',
      'Vacinacao',
      'finalizado'
    ),
    registro(
      104, thor,
      '2026-12-01T12:00:00Z',
      'Consulta de dezembro',
      'finalizado'
    ),
    registro(
      105, thor,
      '2026-11-15T12:00:00Z',
      'Avaliacao clinica',
      'rascunho'
    )
  ]

  const seletor = nome => `[data-cy="${nome}"]`

  function verificarContadores() {
    const indicadores = {
      'prontuario-total-pacientes': 3,
      'prontuario-total-registros': 5,
      'prontuario-total-rascunhos': 2,
      'prontuario-total-finalizados': 3
    }

    Object.entries(indicadores).forEach(([nome, total]) => {
      cy.get(seletor(nome)).should(elemento => {
        expect(elemento.text().trim()).to.equal(String(total))
      })
    })
  }

  function grupo(tutor) {
    return cy.contains(
      seletor('prontuario-grupo-paciente'),
      tutor
    )
  }

  function alternar(tutor) {
    grupo(tutor)
      .find(seletor('prontuario-expandir-paciente'))
      .click()
  }

  function verificarFechados() {
    cy.get(seletor('prontuario-expandir-paciente'))
      .each(botao => {
        cy.wrap(botao)
          .should('have.attr', 'aria-expanded', 'false')
      })

    cy.get(`${seletor('prontuario-item')}:visible`)
      .should('not.exist')
  }

  beforeEach(() => {
    cy.intercept('GET', '**/api/me', {
      statusCode: 200,
      body: { veterinario }
    }).as('sessao')

    cy.intercept('GET', '**/api/prontuarios', {
      statusCode: 200,
      body: {
        data: [...registros].sort((a, b) =>
          new Date(b.data_consulta) - new Date(a.data_consulta)
          || b.id - a.id
        )
      }
    }).as('listarProntuarios')

    cy.intercept('GET', '**/api/pets', {
      statusCode: 200,
      body: {
        data: [fifiAna, fifiCamila, thor]
      }
    }).as('listarPets')

    cy.visit(`${baseUrl}/prontuarios`, {
      onBeforeLoad(window) {
        window.sessionStorage.setItem(
          'vetflow_token',
          'token-cypress-central-prontuarios'
        )

        window.sessionStorage.setItem(
          'vetflow_user',
          JSON.stringify(veterinario)
        )
      }
    })

    cy.wait('@sessao')
    cy.wait('@listarProntuarios')
  })

  // CENTRAL-001
  it('agrupa prontuarios por paciente sem misturar pets homonimos', () => {
    verificarContadores()

    cy.get(seletor('prontuario-grupo-paciente'))
      .should('have.length', 3)

    grupo('Ana Maria')
      .find('.vf-record-count')
      .should('contain.text', '2')

    grupo('Camila Oliveira')
      .find('.vf-record-count')
      .should('contain.text', '1')

    alternar('Ana Maria')

    grupo('Ana Maria')
      .find(seletor('prontuario-item'))
      .should('have.length', 2)
      .first()
      .should('contain.text', 'Retorno clinico')

    grupo('Ana Maria')
      .should('not.contain.text', 'Vacinacao')

    alternar('Camila Oliveira')

    grupo('Camila Oliveira')
      .find(seletor('prontuario-item'))
      .should('have.length', 1)
      .and('contain.text', 'Vacinacao')
  })

  // CENTRAL-002
  it('mantem os historicos fechados ate a interacao do usuario', () => {
    verificarFechados()

    alternar('Ana Maria')

    grupo('Ana Maria')
      .find(seletor('prontuario-expandir-paciente'))
      .should('have.attr', 'aria-expanded', 'true')

    grupo('Ana Maria')
      .find(`${seletor('prontuario-item')}:visible`)
      .should('have.length', 2)

    alternar('Ana Maria')

    verificarFechados()

    cy.get(seletor('prontuario-busca'))
      .type('Fifi')

    cy.get(seletor('prontuario-grupo-paciente'))
      .should('have.length', 2)

    verificarFechados()
  })

  // CENTRAL-003
  it('preserva os indicadores gerais durante buscas e filtros', () => {
    verificarContadores()

    cy.get(seletor('prontuario-busca'))
      .type('Thor')

    cy.get(seletor('prontuario-grupo-paciente'))
      .should('have.length', 1)

    verificarContadores()

    cy.get(seletor('prontuario-filtro-status'))
      .select('rascunho')

    verificarFechados()
    verificarContadores()

    alternar('Mariana Oliveira')

    grupo('Mariana Oliveira')
      .find(seletor('prontuario-item'))
      .should('have.length', 1)
      .and('contain.text', 'Em andamento')
      .and('contain.text', 'Avaliacao clinica')

    cy.get(seletor('prontuario-limpar-filtros'))
      .click()

    cy.get(seletor('prontuario-grupo-paciente'))
      .should('have.length', 3)

    verificarContadores()
  })

  // CENTRAL-004
  it('filtra periodo inclusivo e status corretamente', () => {
    cy.get(seletor('prontuario-data-inicial'))
      .type('2026-11-01')

    cy.get(seletor('prontuario-data-final'))
      .type('2026-11-30')

    cy.get(seletor('prontuario-filtro-status'))
      .select('finalizado')

    cy.get(seletor('prontuario-grupo-paciente'))
      .should('have.length', 2)

    verificarFechados()

    alternar('Ana Maria')

    grupo('Ana Maria')
      .find(seletor('prontuario-item'))
      .should('have.length', 1)
      .and('contain.text', 'Consulta inicial')

    alternar('Camila Oliveira')

    grupo('Camila Oliveira')
      .find(seletor('prontuario-item'))
      .should('have.length', 1)
      .and('contain.text', 'Vacinacao')

    cy.contains(
      seletor('prontuario-grupo-paciente'),
      'Mariana Oliveira'
    ).should('not.exist')

    verificarContadores()

    cy.get(seletor('prontuario-veterinario'))
      .should('have.value', veterinario.nome)
      .and('have.attr', 'readonly')
  })
})