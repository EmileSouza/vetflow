import { defineStore } from 'pinia'

const TOKEN_KEY = 'vetflow_token'
const USER_KEY = 'vetflow_user'

const defaultUser = {
  nome: 'Dr. VetFlow',
  role: 'Veterinário'
}

function lerUsuarioDaSessao() {
  try {
    const armazenado = sessionStorage.getItem(USER_KEY)

    if (!armazenado) {
      return { ...defaultUser }
    }

    const usuario = JSON.parse(armazenado)

    if (!usuario || typeof usuario !== 'object') {
      return { ...defaultUser }
    }

    return usuario
  } catch {
    return { ...defaultUser }
  }
}

function lerTokenDaSessao() {
  try {
    return sessionStorage.getItem(TOKEN_KEY) || ''
  } catch {
    return ''
  }
}

export const useAuthStore = defineStore('auth', {
  state: () => ({
    user: lerUsuarioDaSessao(),
    token: lerTokenDaSessao()
  }),

  getters: {
    isLoggedIn: (state) => Boolean(state.token)
  },

  actions: {
    login(token, user = defaultUser) {
      this.token = token
      this.user = user

      // A autenticação profissional agora é
      // independente para cada aba.
      sessionStorage.setItem(TOKEN_KEY, token)

      sessionStorage.setItem(
        USER_KEY,
        JSON.stringify(user)
      )

      // Limpa dados da implementação antiga.
      // Não utilizamos mais localStorage
      // para autenticação profissional.
      localStorage.removeItem(TOKEN_KEY)
      localStorage.removeItem(USER_KEY)
    },

    logout() {
      this.token = ''
      this.user = { ...defaultUser }

      // Encerra somente a sessão desta aba.
      sessionStorage.removeItem(TOKEN_KEY)
      sessionStorage.removeItem(USER_KEY)

      // Também remove credenciais legadas.
      localStorage.removeItem(TOKEN_KEY)
      localStorage.removeItem(USER_KEY)
    }
  }
})
