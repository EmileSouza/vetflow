<template>
  <header
    class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-white px-4 py-3 sm:px-6 sm:py-4"
  >
    <div class="flex min-w-0 flex-1 items-center gap-3">

      <!-- Botão hambúrguer -->
      <button
        type="button"
        data-cy="sidebar-toggle"
        aria-controls="professional-sidebar"
        :aria-expanded="isSidebarOpen"
        :aria-label="isSidebarOpen ? 'Fechar menu' : 'Abrir menu'"
        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-slate-200 text-slate-700 transition hover:bg-slate-100"
        @click="toggleSidebar"
      >
        <svg
          xmlns="http://www.w3.org/2000/svg"
          width="21"
          height="21"
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          stroke-width="2"
          stroke-linecap="round"
          stroke-linejoin="round"
          aria-hidden="true"
        >
          <path d="M4 6h16" />
          <path d="M4 12h16" />
          <path d="M4 18h16" />
        </svg>
      </button>

      <!-- Título da página -->
      <h1
        class="min-w-0 break-words text-xl font-bold text-slate-900 sm:text-2xl"
      >
        {{ title }}
      </h1>
    </div>

    <!-- Ação da página -->
    <button
      v-if="actionLabel"
      type="button"
      class="w-full rounded-lg bg-[#10B981] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#059669] sm:w-auto"
      @click="handleAction"
    >
      {{ actionLabel }}
    </button>

  </header>
</template>

<script setup>
import { useRouter } from 'vue-router'

import {
  isSidebarOpen,
  toggleSidebar
} from '../../stores/professionalSidebar'

const props = defineProps({
  title: {
    type: String,
    default: 'Dashboard'
  },
  actionLabel: {
    type: String,
    default: ''
  },
  actionRoute: {
    type: String,
    default: ''
  }
})

const router = useRouter()

const handleAction = () => {
  if (props.actionRoute) {
    router.push(props.actionRoute)
  }
}
</script>
