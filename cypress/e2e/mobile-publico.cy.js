describe('VetFlow - Responsividade Mobile', () => {
  const baseUrl = 'http://vetflow.test'

  const dispositivos = [
    {
      nome: 'Celular 375px',
      largura: 375,
      altura: 812
    },
    {
      nome: 'Celular 390px',
      largura: 390,
      altura: 844
    }
  ]

  const paginas = [
    { nome: 'Página inicial', rota: '/' },
    { nome: 'Login', rota: '/login' },
    { nome: 'Cadastro', rota: '/cadastro' },
    {
      nome: 'Recuperação de senha',
      rota: '/recuperar-senha'
    },
    {
      nome: 'Busca de atendimento',
      rota: '/buscar-atendimento'
    }
  ]

  function verificarRolagemHorizontal() {
    cy.document().should((documento) => {
      const html = documento.documentElement

      const larguraVisivel = html.clientWidth

      const larguraTotal = Math.max(
        html.scrollWidth,
        documento.body.scrollWidth
      )

      expect(
        larguraTotal,
        `Rolagem horizontal detectada: ` +
        `conteudo=${larguraTotal}px, ` +
        `area visivel=${larguraVisivel}px`
      ).to.be.at.most(larguraVisivel + 2)
    })
  }

  dispositivos.forEach((dispositivo) => {
    describe(dispositivo.nome, () => {
      beforeEach(() => {
        cy.viewport(
          dispositivo.largura,
          dispositivo.altura
        )
      })

      paginas.forEach((pagina) => {
        it(`${pagina.nome} nao apresenta rolagem horizontal`, () => {
          cy.visit(`${baseUrl}${pagina.rota}`)

          cy.location('pathname')
            .should('eq', pagina.rota)

          cy.get('body')
            .should('be.visible')

          if (pagina.rota === '/login') {
            cy.contains('Bem-vindo de volta!')
              .should('be.visible')
          }

          verificarRolagemHorizontal()
        })
      })
    })
  })
})
