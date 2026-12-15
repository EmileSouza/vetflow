describe('VetFlow - Diagnostico Home Mobile', () => {
  const larguras = [375, 390]

  larguras.forEach((largura) => {
    it(`identifica elementos fora da tela em ${largura}px`, () => {
      cy.viewport(largura, 812)
      cy.visit('http://vetflow.test/')

      cy.get('body').should('be.visible')

      cy.document().then((doc) => {
        const limite = doc.documentElement.clientWidth
        const janela = doc.defaultView

        const suspeitos = [...doc.querySelectorAll('body *')]
          .map((el) => {
            const rect = el.getBoundingClientRect()
            const style = janela.getComputedStyle(el)

            const classe = typeof el.className === 'string'
              ? el.className.trim().replace(/\s+/g, '.')
              : ''

            return {
              nome: el.tagName.toLowerCase() +
                (el.id ? `#${el.id}` : '') +
                (classe ? `.${classe.slice(0, 70)}` : ''),
              esquerda: Math.round(rect.left),
              direita: Math.round(rect.right),
              largura: Math.round(rect.width),
              minWidth: style.minWidth,
              position: style.position,
              overflowX: style.overflowX,
              display: style.display,
              visibility: style.visibility
            }
          })
          .filter((item) =>
            item.display !== 'none' &&
            item.visibility !== 'hidden' &&
            item.largura > 0 &&
            item.direita > limite + 2
          )
          .sort((a, b) => b.direita - a.direita)
          .slice(0, 20)

        const relatorio = [
          `DIAGNOSTICO - ${largura}px`,
          `Largura visivel: ${limite}px`,
          `Largura HTML: ${doc.documentElement.scrollWidth}px`,
          `Largura BODY: ${doc.body.scrollWidth}px`,
          '',
          'ELEMENTOS SUSPEITOS:',
          ...suspeitos.map((item) =>
            `${item.nome} | ` +
            `esquerda=${item.esquerda} | ` +
            `direita=${item.direita} | ` +
            `largura=${item.largura} | ` +
            `min-width=${item.minWidth} | ` +
            `position=${item.position} | ` +
            `overflow-x=${item.overflowX}`
          )
        ].join('\n')

        return cy.writeFile(
          `cypress/screenshots/diagnostico-home-${largura}.txt`,
          relatorio
        )
      })
    })
  })
})
