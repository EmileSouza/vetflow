import { profissionalApi } from './profissionalApi'

export const disponibilidadeService = {
  consultar() {
    return profissionalApi('disponibilidade')
  },

  salvarHorarios(dados) {
    return profissionalApi('disponibilidade/horarios', {
      method: 'PUT',
      body: dados
    })
  },

  listarBloqueios() {
    return profissionalApi('disponibilidade/bloqueios')
  },

  criarBloqueio(dados) {
    return profissionalApi('disponibilidade/bloqueios', {
      method: 'POST',
      body: dados
    })
  },

  excluirBloqueio(id) {
    return profissionalApi(
      `disponibilidade/bloqueios/${id}`,
      {
        method: 'DELETE'
      }
    )
  }
}
