<template>
  <aside
    class="flex min-h-screen w-[230px] shrink-0 flex-col border-r border-slate-200 bg-white"
  >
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
      >
        VetFlow
      </RouterLink>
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
  </aside>
</template>

<script setup>
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'

import { useAuthStore } from '../../stores/auth'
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

  return route.path === item.to ||
    route.path.startsWith(`${item.to}/`)
}

async function sair() {
  auth.logout()

  await router.push('/login')
}
</script>
