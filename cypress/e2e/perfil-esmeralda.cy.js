describe('VetFlow - Perfil Esmeralda', () => {
  const baseUrl = 'http://vetflow.test'

  const veterinario = {
    id: 9001,
    nome: 'Lucas Henrique Martins',
    email: 'lucas.qa@example.test',
    telefone: '(31) 99999-1234',
    especialidade: 'Clínica de pequenos animais',
    cidade: 'Ibirité',
    uf: 'MG',
    crmv: 'CRMV-MG-12345',
    crmv_uf: 'MG',
    ativo: true,
    status_crmv: 'aprovado',
    email_verified_at: '2026-11-26T10:00:00.000Z',
    foto_publica_url: null
  }

  const pngBase64 =
    'iVBORw0KGgoAAAANSUhEUgAAAAIAAAACCAIAAAD91JpzAAAAD0lEQVR4nGNgaIgCIQgFABZ+A2nw99eMAAAAAElFTkSuQmCC'

  const foto = `data:image/png;base64,${pngBase64}`

  const seletor = nome => `[data-cy="${nome}"]`

  let perfilAtual

  function abrirPerfil() {
    cy.visit(`${baseUrl}/meu-perfil`, {
      onBeforeLoad(window) {
        window.sessionStorage.setItem(
          'vetflow_token',
          'token-cypress-perfil-esmeralda'
        )

        window.sessionStorage.setItem(
          'vetflow_user',
          JSON.stringify(perfilAtual)
        )
      }
    })

    cy.wait('@sessao')
    cy.wait('@buscarPerfil')
  }

  function verificarFoto() {
    cy.get(seletor('perfil-avatar'))
      .find('img')
      .should('be.visible')
      .and('have.attr', 'src', foto)

    cy.get(seletor('professional-sidebar'))
      .find('.sidebar-profile img')
      .should('have.attr', 'src', foto)
  }

  beforeEach(() => {
    cy.viewport(1440, 900)

    perfilAtual = { ...veterinario }

    cy.intercept('GET', '**/api/me', request => {
      request.reply({
        statusCode: 200,
        body: { veterinario: perfilAtual }
      })
    }).as('sessao')

    cy.intercept('GET', '**/api/meu-perfil', request => {
      request.reply({
        statusCode: 200,
        body: { data: perfilAtual }
      })
    }).as('buscarPerfil')

    cy.intercept('PATCH', '**/api/meu-perfil', request => {
      perfilAtual = {
        ...perfilAtual,
        ...request.body
      }

      request.reply({
        statusCode: 200,
        body: {
          message: 'Perfil atualizado com sucesso!',
          data: perfilAtual
        }
      })
    }).as('salvarPerfil')

    cy.intercept('POST', '**/api/meu-perfil/foto', request => {
      perfilAtual = {
        ...perfilAtual,
        foto_publica_url: foto
      }

      request.reply({
        statusCode: 200,
        body: {
          message: 'Foto atualizada com sucesso!',
          data: perfilAtual
        }
      })
    }).as('salvarFoto')

    cy.intercept('DELETE', '**/api/meu-perfil/foto', request => {
      perfilAtual = {
        ...perfilAtual,
        foto_publica_url: null
      }

      request.reply({
        statusCode: 200,
        body: {
          message: 'Foto removida com sucesso!',
          data: perfilAtual
        }
      })
    }).as('removerFoto')
  })

  // PERFIL-005
  it('edita dados permitidos sem enviar campos protegidos', () => {
    abrirPerfil()

    cy.get(seletor('perfil-editar'))
      .click()

    cy.get(seletor('perfil-nome'))
      .clear()
      .type('Lucas Martins QA')

    cy.get(seletor('perfil-especialidade'))
      .clear()
      .type('Clínica veterinária')

    cy.get(seletor('perfil-email'))
      .should('have.attr', 'readonly')

    cy.get(seletor('perfil-crmv'))
      .should('have.attr', 'readonly')

    cy.get(seletor('perfil-salvar'))
      .click()

    cy.wait('@salvarPerfil').then(({ request, response }) => {
      expect(response.statusCode).to.equal(200)

      expect(request.body.nome)
        .to.equal('Lucas Martins QA')

      expect(request.body.especialidade)
        .to.equal('Clínica veterinária')

      expect(request.body).not.to.have.property('email')
      expect(request.body).not.to.have.property('crmv')
      expect(request.body).not.to.have.property('crmv_uf')
      expect(request.body).not.to.have.property('ativo')
      expect(request.body).not.to.have.property('status_crmv')
      expect(request.body).not.to.have.property('email_verified_at')
    })

    cy.get(seletor('perfil-sucesso'))
      .should('be.visible')

    cy.get(seletor('perfil-nome'))
      .should('have.value', 'Lucas Martins QA')

    cy.reload()

    cy.wait('@buscarPerfil')

    cy.get(seletor('perfil-nome'))
      .should('have.value', 'Lucas Martins QA')

    cy.get(seletor('perfil-email'))
      .should('have.value', veterinario.email)

    cy.get(seletor('perfil-crmv'))
      .should('have.value', veterinario.crmv)
  })

  // PERFIL-006
  it('cancela edicao sem alterar os dados da conta', () => {
    abrirPerfil()

    cy.get(seletor('perfil-editar'))
      .click()

    cy.get(seletor('perfil-nome'))
      .clear()
      .type('Nome temporario')

    cy.get(seletor('perfil-cidade'))
      .clear()
      .type('Belo Horizonte')

    cy.contains('button', 'Cancelar')
      .click()

    cy.get(seletor('perfil-nome'))
      .should('have.value', veterinario.nome)

    cy.get(seletor('perfil-cidade'))
      .should('have.value', veterinario.cidade)

    cy.get(seletor('perfil-editar'))
      .should('be.visible')

    cy.get('@salvarPerfil.all')
      .should('have.length', 0)
  })

  // PERFIL-007
  it('previsualiza e salva a foto profissional', () => {
    abrirPerfil()

    cy.get(seletor('perfil-avatar'))
      .find('.avatar-initials')
      .should('be.visible')

    cy.get('input[type="file"]').selectFile(
      {
        contents: Cypress.Buffer.from(pngBase64, 'base64'),
        fileName: 'lucas-qa.png',
        mimeType: 'image/png'
      },
      { force: true }
    )

    cy.get(seletor('perfil-avatar'))
      .find('img')
      .should('be.visible')

    cy.get('@salvarFoto.all')
      .should('have.length', 0)

    cy.get(seletor('perfil-salvar-foto'))
      .should('be.visible')
      .click()

    cy.wait('@salvarFoto').then(({ request, response }) => {
      expect(response.statusCode).to.equal(200)

      expect(request.headers['content-type'])
        .to.include('multipart/form-data')
    })

    cy.get(seletor('perfil-sucesso'))
      .should('be.visible')

    verificarFoto()

    cy.reload()

    cy.wait('@buscarPerfil')

    verificarFoto()
  })

  // PERFIL-008
  it('permite desistir ou confirmar a remocao da foto', () => {
    perfilAtual = {
      ...veterinario,
      foto_publica_url: foto
    }

    abrirPerfil()

    verificarFoto()

    cy.contains('button', 'Remover foto')
      .click()

    cy.contains('Deseja remover sua foto de perfil?')
      .should('be.visible')

    cy.contains('button', 'Manter foto')
      .click()

    verificarFoto()

    cy.get('@removerFoto.all')
      .should('have.length', 0)

    cy.contains('button', 'Remover foto')
      .click()

    cy.contains('button', 'Confirmar remoção')
      .click()

    cy.wait('@removerFoto')
      .its('response.statusCode')
      .should('eq', 200)

    cy.get(seletor('perfil-sucesso'))
      .should('contain.text', 'Foto removida com sucesso')

    cy.get(seletor('perfil-avatar'))
      .find('img')
      .should('not.exist')

    cy.get(seletor('perfil-avatar'))
      .find('.avatar-initials')
      .should('be.visible')

    cy.get(seletor('professional-sidebar'))
      .find('.sidebar-profile .avatar-initials')
      .should('exist')

    cy.reload()

    cy.wait('@buscarPerfil')

    cy.get(seletor('perfil-avatar'))
      .find('.avatar-initials')
      .should('be.visible')
  })
})