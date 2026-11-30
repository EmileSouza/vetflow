import api from './api'

export const authService = {
  // Autenticação profissional
  login(payload) {
    return api.post('/login', payload)
  },

  register(payload) {
    return api.post('/register', payload)
  },

  logout() {
    return api.post('/logout')
  },

  me() {
    return api.get('/me')
  },

  // Confirmação de e-mail
  solicitarCodigoVerificacao() {
    return api.post('/email/verificacao/enviar')
  },

  confirmarEmail(codigo) {
    return api.post('/email/verificacao/confirmar', {
      codigo
    })
  },

  // Recuperação de senha
  solicitarRecuperacao(email) {
    return api.post('/senha/recuperacao/solicitar', {
      email
    })
  },

  redefinirSenha(payload) {
    return api.post('/senha/recuperacao/redefinir', payload)
  }
}
