<template>
  <RouterView v-slot="{ Component }">

    <div
      v-if="areaProfissional"
      class="vf-professional"
      :data-theme="temaAtual"
      data-cy="professional-theme"
    >
      <component :is="Component" />
    </div>

    <component
      v-else
      :is="Component"
    />

  </RouterView>
</template>

<script setup>
import {
  computed,
  onMounted,
  onBeforeUnmount
} from 'vue'

import { useRoute } from 'vue-router'

import {
  temaAtual,
  inicializarTema
} from './stores/theme'

const route = useRoute()

const rotasProfissionais = [
  '/dashboard',
  '/tutores',
  '/pets',
  '/agenda',
  '/disponibilidade',
  '/prontuarios',
  '/meu-perfil'
]

const areaProfissional = computed(() =>
  rotasProfissionais.some((caminho) =>
    route.path === caminho ||
    route.path.startsWith(`${caminho}/`)
  )
)

let limparTema = null

onMounted(() => {
  limparTema = inicializarTema()
})

onBeforeUnmount(() => {
  limparTema?.()
})
</script>