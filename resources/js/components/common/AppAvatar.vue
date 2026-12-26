<template>
  <div
    class="vf-avatar"
    :style="estilo"
    :role="decorative ? undefined : 'img'"
    :aria-label="decorative ? undefined : descricao"
    :aria-hidden="decorative ? 'true' : undefined"
  >
    <img
      v-if="exibirFoto"
      :key="urlFoto"
      :src="urlFoto"
      alt=""
      class="avatar-image"
      loading="lazy"
      @error="falhaImagem = true"
    />

    <AppIcon
      v-else-if="type === 'pet'"
      name="paw"
      :size="tamanhoIcone"
    />

    <span
      v-else-if="iniciais"
      class="avatar-initials"
    >
      {{ iniciais }}
    </span>

    <AppIcon
      v-else
      name="user"
      :size="tamanhoIcone"
    />
  </div>
</template>

<script setup>
import {
  computed,
  ref,
  watch
} from 'vue'

import AppIcon from './AppIcon.vue'

const props = defineProps({
  src: {
    type: String,
    default: ''
  },

  name: {
    type: String,
    default: ''
  },

  type: {
    type: String,
    default: 'person',
    validator: (valor) =>
      ['person', 'pet'].includes(valor)
  },

  size: {
    type: Number,
    default: 44
  },

  shape: {
    type: String,
    default: 'circle',
    validator: (valor) =>
      ['circle', 'rounded'].includes(valor)
  },

  decorative: {
    type: Boolean,
    default: true
  }
})

const falhaImagem = ref(false)

const urlFoto = computed(() =>
  typeof props.src === 'string'
    ? props.src.trim()
    : ''
)

watch(urlFoto, () => {
  falhaImagem.value = false
})

const exibirFoto = computed(() =>
  Boolean(urlFoto.value) &&
  !falhaImagem.value
)

const iniciais = computed(() =>
  String(props.name || '')
    .trim()
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((parte) => parte[0].toUpperCase())
    .join('')
)

const tamanho = computed(() => {
  return Number.isFinite(props.size)
    ? Math.max(24, props.size)
    : 44
})

const tamanhoIcone = computed(() =>
  Math.round(tamanho.value * 0.48)
)

const descricao = computed(() =>
  props.name
    ? `Avatar de ${props.name}`
    : props.type === 'pet'
      ? 'Avatar do animal'
      : 'Avatar do usuário'
)

const estilo = computed(() => ({
  width: `${tamanho.value}px`,

  height: `${tamanho.value}px`,

  fontSize: `${Math.round(tamanho.value * 0.34)}px`,

  borderRadius: props.shape === 'circle'
    ? '50%'
    : 'var(--vf-radius-md)'
}))
</script>

<style scoped>
.vf-avatar {
  position: relative;

  display: inline-flex;
  align-items: center;
  justify-content: center;

  flex-shrink: 0;

  overflow: hidden;

  color: var(--vf-success);

  background: var(--vf-primary-light);

  border: 1px solid var(--vf-border);

  user-select: none;
}

.avatar-image {
  display: block;

  width: 100%;
  height: 100%;

  object-fit: cover;
  object-position: center;
}

.avatar-initials {
  font-weight: 600;

  line-height: 1;
}
</style>