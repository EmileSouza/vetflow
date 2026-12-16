<template>
  <!-- Fundo escurecido no celular -->
  <Transition name="overlay">
    <button
      v-if="isMobile && isSidebarOpen"
      type="button"
      class="sidebar-overlay"
      aria-label="Fechar menu ao tocar fora"
      data-cy="sidebar-overlay"
      @click="fecharComFoco"
    />
  </Transition>

  <!-- Menu profissional -->
  <aside
    id="professional-sidebar"
    data-cy="professional-sidebar"
    class="professional-sidebar border-r border-slate-200 bg-white"
    :class="isSidebarOpen ? 'is-open' : 'is-closed'"
    :aria-hidden="!isSidebarOpen"
    :inert="!isSidebarOpen"
  >
    <div class="sidebar-inner">

      <!-- Identidade do VetFlow -->
      <div
        class="flex min-h-[72px] items-center gap-3 border-b border-slate-200 px-4"
      >
        <div
          data-cy="sidebar-logo"
          class="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-xl"
        >
          <VetFlowLogo class="h-full w-full" />
        </div>

        <RouterLink
          to="/dashboard"
          class="font-bold text-slate-900 hover:text-emerald-700"
          @click="closeOnMobile"
        >
          VetFlow
        </RouterLink>

        <!-- Fechar menu -->
        <button
          type="button"
          data-cy="sidebar-close"
          aria-label="Fechar menu"
          class="ml-auto flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-600 hover:bg-slate-100"
          @click="fecharComFoco"
        >
          <svg
            xmlns="http://www.w3.org/2000/svg"
            width="20"
            height="20"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
          >
            <path d="M18 6 6 18" />
            <path d="m6 6 12 12" />
          </svg>
        </button>
      </div>

      <!-- Navegação -->
      <nav
        class="flex-1 space-y-1 px-3 py-5"
        aria-label="Menu profissional"
      >
        <RouterLink
          v-for="item in menu"
          :key="item.to"
          :to="item.to"
          :class="[
            'flex items-center gap-3 rounded-lg px-3 py-3 text-sm transition',
            ativo(item)
              ? 'bg-slate-100 font-semibold text-slate-900'
              : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900'
          ]"
          @click="closeOnMobile"
        >
          <span
            class="w-5 text-center"
            aria-hidden="true"
          >
            {{ item.icone }}
          </span>

          <span>{{ item.label }}</span>
        </RouterLink>
      </nav>

      <!-- Área da conta -->
      <div class="border-t border-slate-200 p-3">
        <RouterLink
          to="/meu-perfil"
          class="mb-3 flex items-center gap-3 rounded-lg p-2 hover:bg-slate-50"
          @click="closeOnMobile"
        >
          <div
            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-slate-200 text-sm font-semibold text-slate-700"
            aria-hidden="true"
          >
            {{ iniciais }}
          </div>

          <div class="min-w-0 flex-1">
            <p class="truncate text-sm font-semibold text-slate-900">
              {{ primeiroNome }}
            </p>

            <p class="text-xs text-slate-500">
              Meu perfil
            </p>
          </div>
        </RouterLink>

        <button
          type="button"
          class="w-full rounded-lg border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"
          @click="sair"
        >
          Sair
        </button>
      </div>

    </div>
  </aside>
</template>

<script setup>
import { computed, onMounted, onUnmounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'

import { useAuthStore } from '../../stores/auth'
import {
  isMobile,
  isSidebarOpen,
  closeSidebar,
  closeOnMobile
} from '../../stores/professionalSidebar'

import VetFlowLogo from '../common/VetFlowLogo.vue'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()

const menu = [
  {
    label: 'Dashboard',
    icone: '🏠',
    to: '/dashboard'
  },
  {
    label: 'Tutores',
    icone: '👥',
    to: '/tutores'
  },
  {
    label: 'Pets',
    icone: '🐾',
    to: '/pets'
  },
  {
    label: 'Agenda',
    icone: '🗓️',
    to: '/agenda'
  },
  {
    label: 'Disponibilidade',
    icone: '🕒',
    to: '/disponibilidade'
  },
  {
    label: 'Prontuários',
    icone: '📋',
    to: '/prontuarios'
  },
  {
    label: 'Meu Perfil',
    icone: '👤',
    to: '/meu-perfil'
  }
]

const nomeCompleto = computed(() =>
  String(auth.user?.nome || '').trim()
)

const primeiroNome = computed(() =>
  nomeCompleto.value.split(/\s+/)[0] || 'Profissional'
)

const iniciais = computed(() =>
  nomeCompleto.value
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((parte) => parte[0].toUpperCase())
    .join('') || 'V'
)

function ativo(item) {
  if (item.to === '/dashboard') {
    return route.path === '/dashboard'
  }

  return (
    route.path === item.to ||
    route.path.startsWith(`${item.to}/`)
  )
}

function fecharComFoco() {
  closeSidebar()

  document
    .querySelector('[data-cy="sidebar-toggle"]')
    ?.focus()
}

function aoPressionarTecla(evento) {
  if (
    evento.key === 'Escape' &&
    isMobile.value &&
    isSidebarOpen.value
  ) {
    fecharComFoco()
  }
}

onMounted(() => {
  window.addEventListener('keydown', aoPressionarTecla)
})

onUnmounted(() => {
  window.removeEventListener('keydown', aoPressionarTecla)
})

async function sair() {
  closeSidebar()
  auth.logout()

  await router.push('/login')
}
</script>

<style scoped>
/* DESKTOP: o menu participa do layout */
.professional-sidebar {
  width: 230px;
  min-width: 0;
  min-height: 100vh;
  flex-shrink: 0;
  overflow: hidden;

  transition: width 0.25s ease;
}

.professional-sidebar.is-closed {
  width: 0;
  border-right-width: 0;
}

.sidebar-inner {
  display: flex;
  flex-direction: column;

  width: 230px;
  min-height: 100vh;
}

.sidebar-overlay {
  display: none;
}

/* CELULAR: menu sobreposto */
@media (max-width: 767px) {
  .professional-sidebar {
    position: fixed;
    top: 0;
    bottom: 0;
    left: 0;
    z-index: 60;

    width: 230px;
    height: 100dvh;
    min-height: 0;

    overflow-x: hidden;
    overflow-y: auto;

    transform: translateX(-100%);

    box-shadow: 0 12px 35px rgba(15, 23, 42, 0.16);

    transition: transform 0.25s ease;
  }

  .professional-sidebar.is-open,
  .professional-sidebar.is-closed {
    width: 230px;
  }

  .professional-sidebar.is-open {
    transform: translateX(0);
  }

  .professional-sidebar.is-closed {
    box-shadow: none;
  }

  .sidebar-inner {
    min-height: 100%;
  }


.sidebar-overlay {
  display: block;

  position: fixed;
  top: 0;
  right: 0;
  bottom: 0;
  left: 230px;

  z-index: 50;

  width: auto;
  height: auto;

  border: none;
  background: rgba(15, 23, 42, 0.45);

  cursor: pointer;
}

  .overlay-enter-active,
  .overlay-leave-active {
    transition: opacity 0.25s ease;
  }

  .overlay-enter-from,
  .overlay-leave-to {
    opacity: 0;
  }
}

@media (prefers-reduced-motion: reduce) {
  .professional-sidebar,
  .overlay-enter-active,
  .overlay-leave-active {
    transition: none;
  }
}
</style>
