<template>
  <div class="tutor-select">

    <AppCombobox
      :id="id"
      :model-value="texto"
      :options="opcoes"
      :disabled="disabled"
      :required="required"
      :allow-custom="false"
      icon="users"
      label="Selecionar tutor"
      placeholder="Buscar tutor por nome ou telefone..."
      @update:model-value="alterarTexto"
    />

    <p
      v-if="texto && !tutorSelecionado"
      class="tutor-ajuda"
    >
      Selecione um tutor cadastrado na lista.
    </p>

    <div
      v-if="tutorSelecionado"
      class="tutor-confirmado"
      data-cy="tutor-selecionado"
    >
      <AppIcon name="check" :size="15" />

      <span>
        Tutor selecionado: {{ tutorSelecionado.nome }}
      </span>
    </div>

  </div>
</template>

<script setup>
import {
  computed,
  ref,
  watch
} from 'vue'

import AppCombobox from './AppCombobox.vue'
import AppIcon from './AppIcon.vue'

const props = defineProps({
  id: {
    type: String,
    required: true
  },

  modelValue: {
    type: [String, Number],
    default: ''
  },

  tutores: {
    type: Array,
    default: () => []
  },

  disabled: {
    type: Boolean,
    default: false
  },

  required: {
    type: Boolean,
    default: false
  }
})

const emit = defineEmits([
  'update:modelValue'
])

const texto = ref('')

function identificarTutor(tutor) {
  const partes = [
    tutor.nome || 'Tutor sem nome'
  ]

  if (tutor.telefone) {
    partes.push(tutor.telefone)
  }

  const cpf = String(tutor.cpf || '')
    .replace(/\D/g, '')

  if (cpf.length === 11) {
    partes.push(`CPF final ${cpf.slice(-4)}`)
  }

  // Identificador único para evitar seleção
  // incorreta de tutores com nomes iguais.
  partes.push(`#${tutor.id}`)

  return partes.join(' · ')
}

const registros = computed(() =>
  props.tutores
    .filter(tutor => tutor.id != null)
    .map(tutor => ({
      id: String(tutor.id),
      descricao: identificarTutor(tutor),
      tutor
    }))
)

const opcoes = computed(() =>
  registros.value.map(
    registro => registro.descricao
  )
)

const tutorSelecionado = computed(() =>
  registros.value.find(registro =>
    registro.id === String(props.modelValue)
  )?.tutor || null
)

function alterarTexto(valor) {
  texto.value = valor

  const encontrado = registros.value.find(
    registro => registro.descricao === valor
  )

  // Texto digitado livremente não é um tutor válido.
  emit(
    'update:modelValue',
    encontrado?.id || ''
  )
}

// Preserva o tutor previamente selecionado,
// inclusive quando o cadastro é aberto pela tela de tutores.
watch(
  () => [props.modelValue, props.tutores],
  ([id]) => {
    const encontrado = registros.value.find(
      registro => registro.id === String(id)
    )

    if (encontrado) {
      texto.value = encontrado.descricao
    }
  },
  { immediate: true }
)
</script>

<style scoped>
.tutor-select {
  min-width: 0;
}

.tutor-ajuda {
  margin-top: 8px;
  color: var(--vf-text-muted);
  font-size: 12px;
}

.tutor-confirmado {
  display: flex;
  align-items: center;
  gap: 7px;

  margin-top: 8px;

  color: var(--vf-primary);

  font-size: 12px;
  font-weight: 500;

  overflow-wrap: anywhere;
}

.tutor-confirmado svg {
  flex-shrink: 0;
}

:global(.vf-professional[data-theme="dark"] .tutor-confirmado) {
  color: #6ee7b7;
}
</style>