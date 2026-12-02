describe('VetFlow - Formularios e Perfil Mobile', () => {
  const baseUrl = 'http://vetflow.test'

  const veterinario = {
    id: 9001,
    nome: 'Lucas Teste',
    email: 'lucas.qa@example.test',
    ativo: true,
    status_crmv: 'aprovado',
    email_verified_at: '2026-11-26T10:00:00.000Z'
  }

  const paginas = [
    {
      nome: 'Novo tutor',
      rota: '/tutores/novo',
      formulario: true
    },
    {
      nome: 'Novo pet',
      rota: '/pets/novo',
      formulario: true,
      aguardar: 'tutores'
    },
    {
      nome: 'Novo agendamento',
      rota: '/agenda/novo',
      formulario: true,
      aguardar: 'pets'
    },
    {
      nome: 'Meu Perfil',
      rota: '/meu-perfil',
      formulario: false
    }
  ]

  function prepararSessao(win) {
    win.sessionStorage.setItem(
      'vetflow_token',
      'token-cypress-mobile-formularios'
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

    cy.intercept('GET', '**/api/tutores*', {
      statusCode: 200,
      body: {
        data: [
          {
            id: 51,
            nome: 'Maria QA'
          }
        ]
      }
    }).as('tutores')

    cy.intercept('GET', '**/api/pets*', {
      statusCode: 200,
      body: {
        data: [
          {
            id: 71,
            nome: 'Luna',
            especie: 'Gato',
            tutor_id: 51
          }
        ]
      }
    }).as('pets')
  }

  function verificarLargura() {
    cy.document().should((doc) => {
      const area = doc.documentElement.clientWidth

      const total = Math.max(
        doc.documentElement.scrollWidth,
        doc.body.scrollWidth
      )

      expect(
        total,
        `Pagina ${total}px, area visivel ${area}px`
      ).to.be.at.most(area + 2)
    })
  }

  ;[375, 390].forEach((largura) => {
    paginas.forEach((pagina) => {
      it(`${pagina.nome} em ${largura}px`, () => {
        cy.viewport(largura, 812)

        simularApi()

        cy.visit(`${baseUrl}${pagina.rota}`, {
          onBeforeLoad: prepararSessao
        })

        cy.wait('@sessao')

        if (pagina.aguardar) {
          cy.wait(`@${pagina.aguardar}`)
        }

        cy.location('pathname')
          .should('eq', pagina.rota)

        cy.get('main')
          .should('be.visible')

        cy.get('[data-cy="sidebar-toggle"]')
          .should(
            'have.attr',
            'aria-expanded',
            'false'
          )

        // Confirmar que o formulario foi renderizado.
        if (pagina.formulario) {
          cy.get(
            'main input, main select, main textarea'
          ).should('exist')
        }

        verificarLargura()
      })
    })
  })
})
