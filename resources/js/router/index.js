import {
  createRouter,
  createWebHistory
} from 'vue-router'

import { useAuthStore } from '../stores/auth'
import { authService } from '../services/authService'

// Autenticação profissional
import LoginView from '../views/LoginView.vue'
import RegisterView from '../views/RegisterView.vue'
import RecuperarSenhaView from '../views/RecuperarSenhaView.vue'
import VerificarEmailView from '../views/VerificarEmailView.vue'
import SituacaoCrmvView from '../views/SituacaoCrmvView.vue'

// Páginas públicas
import LandingView from '../views/LandingView.vue'
import BuscarAtendimentoView from '../views/BuscarAtendimentoView.vue'

// Área profissional
import DashboardView from '../views/DashboardView.vue'
import PerfilVeterinarioView from '../views/PerfilVeterinarioView.vue'

// Tutores
import TutorListView from '../views/tutors/TutorListView.vue'
import TutorFormView from '../views/tutors/TutorFormView.vue'

// Pets
import PetListView from '../views/pets/PetListView.vue'
import PetFormView from '../views/pets/PetFormView.vue'
import PetDetailView from '../views/pets/PetDetailView.vue'

// Agenda
import AgendaView from '../views/agenda/AgendaView.vue'
import AppointmentFormView from '../views/agenda/AppointmentFormView.vue'

// Disponibilidade
import DisponibilidadeView from '../views/disponibilidade/DisponibilidadeView.vue'

// Prontuários
import ProntuarioView from '../views/prontuarios/ProntuarioView.vue'

// Administração
import AdminLoginView from '../views/AdminLoginView.vue'
import AdminDashboardView from '../views/AdminDashboardView.vue'
import AdminVeterinariosView from '../views/AdminVeterinariosView.vue'

const routes = [
  {
    path: '/login',
    name: 'Login',
    component: LoginView,
    meta: { guest: true }
  },
  {
    path: '/cadastro',
    name: 'Register',
    component: RegisterView,
    meta: { guest: true }
  },
  {
    path: '/recuperar-senha',
    name: 'RecuperarSenha',
    component: RecuperarSenhaView
  },
  {
    path: '/verificar-email',
    name: 'VerificarEmail',
    component: VerificarEmailView,
    meta: { requiresSession: true }
  },
  {
    path: '/situacao-crmv',
    name: 'SituacaoCrmv',
    component: SituacaoCrmvView,
    meta: { requiresSession: true }
  },

  // Rotas administrativas: autenticação separada.
  {
    path: '/admin/login',
    name: 'AdminLogin',
    component: AdminLoginView
  },
  {
    path: '/admin/dashboard',
    name: 'AdminDashboard',
    component: AdminDashboardView
  },
  {
    path: '/admin/gestao-veterinarios',
    name: 'AdminVeterinarios',
    component: AdminVeterinariosView
  },

  // Páginas públicas
  {
    path: '/',
    name: 'Landing',
    component: LandingView
  },
  {
    path: '/buscar-atendimento',
    name: 'BuscarAtendimento',
    component: BuscarAtendimentoView
  },

  // Dashboard
  {
    path: '/dashboard',
    name: 'Dashboard',
    component: DashboardView,
    meta: { requiresAuth: true }
  },

  // Novo: perfil profissional
  {
    path: '/meu-perfil',
    name: 'MeuPerfil',
    component: PerfilVeterinarioView,
    meta: { requiresAuth: true }
  },

  // Tutores
  {
    path: '/tutores',
    name: 'Tutores',
    component: TutorListView,
    meta: { requiresAuth: true }
  },
  {
    path: '/tutores/novo',
    name: 'TutorCreate',
    component: TutorFormView,
    meta: { requiresAuth: true }
  },

  // Pets
  {
    path: '/pets',
    name: 'Pets',
    component: PetListView,
    meta: { requiresAuth: true }
  },
  {
    path: '/pets/novo',
    name: 'PetCreate',
    component: PetFormView,
    meta: { requiresAuth: true }
  },
  {
    path: '/pets/:id',
    name: 'PetDetail',
    component: PetDetailView,
    meta: { requiresAuth: true }
  },

  // Agenda
  {
    path: '/agenda',
    name: 'Agenda',
    component: AgendaView,
    meta: { requiresAuth: true }
  },
  {
    path: '/agenda/novo',
    name: 'AppointmentCreate',
    component: AppointmentFormView,
    meta: { requiresAuth: true }
  },

  // Disponibilidade profissional
  {
    path: '/disponibilidade',
    name: 'Disponibilidade',
    component: DisponibilidadeView,
    meta: { requiresAuth: true }
  },
  // Prontuários
  {
    path: '/prontuarios',
    name: 'Prontuario',
    component: ProntuarioView,
    meta: { requiresAuth: true }
  }
]

const router = createRouter({
  history: createWebHistory(),
  routes
})

function contaAtiva(veterinario) {
  return (
    veterinario?.ativo === true ||
    veterinario?.ativo === 1 ||
    veterinario?.ativo === '1'
  )
}

function emailConfirmado(veterinario) {
  return Boolean(veterinario?.email_verified_at)
}

/**
 * Calcula a primeira tela permitida.
 *
 * 1. Conta inativa
 * 2. E-mail não confirmado
 * 3. CRMV não aprovado
 * 4. Área profissional
 */
function destinoDaConta(veterinario) {
  if (!contaAtiva(veterinario)) {
    return 'SituacaoCrmv'
  }

  if (!emailConfirmado(veterinario)) {
    return 'VerificarEmail'
  }

  if (veterinario?.status_crmv !== 'aprovado') {
    return 'SituacaoCrmv'
  }

  return 'Dashboard'
}

router.beforeEach(async (to) => {
  // Não interferir nas rotas administrativas.
  if (to.path.startsWith('/admin/')) {
    return true
  }

  const precisaValidar =
    to.meta.requiresAuth ||
    to.meta.requiresSession ||
    to.meta.guest

  // Landing, busca pública e recuperação de senha.
  if (!precisaValidar) {
    return true
  }

  const auth = useAuthStore()

  if (!auth.token) {
    if (to.meta.guest) {
      return true
    }

    return { name: 'Login' }
  }

  let veterinario

  try {
    // Consulta o backend, não apenas a sessão local.
    const { data } = await authService.me()

    veterinario = data?.veterinario

    if (!veterinario?.id) {
      throw new Error('Sessão profissional inválida.')
    }

    auth.login(auth.token, veterinario)
  } catch (error) {
    auth.logout()

    if (to.meta.guest) {
      return true
    }

    return { name: 'Login' }
  }

  const destino = destinoDaConta(veterinario)

  if (to.meta.guest) {
    return { name: destino }
  }

  // Tela de confirmação de e-mail.
  if (to.name === 'VerificarEmail') {
    if (!contaAtiva(veterinario)) {
      return { name: 'SituacaoCrmv' }
    }

    if (emailConfirmado(veterinario)) {
      return { name: destino }
    }

    return true
  }

  // Tela da situação do CRMV.
  if (to.name === 'SituacaoCrmv') {
    if (!contaAtiva(veterinario)) {
      return true
    }

    if (!emailConfirmado(veterinario)) {
      return { name: 'VerificarEmail' }
    }

    if (destino === 'Dashboard') {
      return { name: 'Dashboard' }
    }

    return true
  }

  // Inclui Meu Perfil e todas as demais
  // telas profissionais protegidas.
  if (to.meta.requiresAuth) {
    if (destino !== 'Dashboard') {
      return { name: destino }
    }
  }

  return true
})

export default router
