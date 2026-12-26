<template>
  <div
    class="pet-select"
    @focusout="verificarFoco"
  >
    <div
      class="pet-select-field"
      :class="{ aberto }"
    >
      <AppIcon name="search" :size="18" />

      <input
        :id="id"
        :aria-invalid="invalid || undefined"
        :aria-describedby="errorId || undefined"
        ref="campo"
        :value="texto"
        :disabled="disabled"
        :required="required"
        :aria-expanded="aberto"
        :aria-controls="`${id}-opcoes`"
        :aria-activedescendant="
          aberto && indiceAtivo >= 0
            ? `${id}-opcao-${indiceAtivo}`
            : undefined
        "
        aria-label="Pesquisar paciente"
        aria-autocomplete="list"
        aria-haspopup="listbox"
        role="combobox"
        type="text"
        autocomplete="off"
        placeholder="Pesquisar pet ou tutor..."
        class="pet-select-input"
        @focus="abrirLista"
        @click="abrirSeFechado"
        @input="digitar"
        @keydown.down.prevent="navegar(1)"
        @keydown.up.prevent="navegar(-1)"
        @keydown.enter="confirmarTeclado"
        @keydown.esc.stop.prevent="fecharLista"
      />

      <button
        v-if="texto && !disabled"
        type="button"
        class="pet-select-action"
        aria-label="Limpar paciente"
        @mousedown.prevent
        @click="limpar"
      >
        <AppIcon name="close" :size="16" />
      </button>

      <button
        type="button"
        class="pet-select-action"
        :disabled="disabled"
        :aria-label="aberto ? 'Fechar opções' : 'Abrir opções'"
        @mousedown.prevent
        @click="alternarLista"
      >
        <AppIcon name="chevronDown" :size="17" />
      </button>
    </div>

    <div
      v-show="aberto && !disabled"
      class="pet-select-dropdown"
    >
      <ul
        :id="`${id}-opcoes`"
        ref="lista"
        role="listbox"
        aria-label="Pacientes cadastrados"
        class="pet-select-options"
      >
        <li
          v-for="(pet, indice) in petsFiltrados"
          :id="`${id}-opcao-${indice}`"
          :key="pet.id"
          role="option"
          :aria-selected="String(pet.id) === modelValue"
          data-cy="pet-select-option"
          class="pet-select-option"
          :class="{
            ativa: indiceAtivo === indice,
            selecionada: String(pet.id) === modelValue
          }"
          @mouseenter="indiceAtivo = indice"
          @mousedown.prevent
          @click="selecionar(pet)"
        >
          <AppAvatar
            :src="pet.foto_publica_url || ''"
            :name="pet.nome || ''"
            type="pet"
            shape="rounded"
            :size="44"
          />

          <div class="pet-select-info">
            <strong>
              {{ pet.nome }}
            </strong>

            <span>
              Tutor: {{ pet.tutor?.nome || 'Não informado' }}
            </span>

            <small>
              {{ pet.especie || 'Espécie não informada' }}
              {{ pet.raca ? ` · ${pet.raca}` : '' }}
              · #{{ pet.id }}
            </small>
          </div>

          <AppIcon
            v-if="String(pet.id) === modelValue"
            name="check"
            :size="18"
          />
        </li>
      </ul>

      <div
        v-if="!petsFiltrados.length"
        class="pet-select-empty"
        role="status"
      >
        Nenhum paciente encontrado.
      </div>
    </div>
  </div>
</template>

<script setup>
import {
  computed,
  nextTick,
  ref,
  watch
} from 'vue'

import AppIcon from './AppIcon.vue'
import AppAvatar from './AppAvatar.vue'

const props = defineProps({
  id: {
    type: String,
    default: 'seletor-paciente'
  },

  modelValue: {
    type: String,
    default: ''
  },

  pets: {
    type: Array,
    default: () => []
  },

  disabled: {
    type: Boolean,
    default: false
  },

  invalid: {
    type: Boolean,
    default: false
  },

  errorId: {
    type: String,
    default: ''
  },

  required: {
    type: Boolean,
    default: false
  }
})

const emit = defineEmits([
  'update:modelValue'
])

const campo = ref(null)
const lista = ref(null)

const texto = ref('')
const aberto = ref(false)
const filtrando = ref(false)
const indiceAtivo = ref(-1)

function normalizar(valor) {
  return String(valor ?? '')
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .toLocaleLowerCase('pt-BR')
    .trim()
}

function identificacao(pet) {
  return `${pet.nome} — ${pet.tutor?.nome || 'Sem tutor'}`
}

const petsFiltrados = computed(() => {
  const termo = filtrando.value
    ? normalizar(texto.value)
    : ''

  return props.pets.filter(pet => {
    const dados = normalizar([
      pet.nome,
      pet.especie,
      pet.raca,
      pet.tutor?.nome,
      pet.tutor?.telefone,
      `#${pet.id}`
    ].filter(Boolean).join(' '))

    return !termo || dados.includes(termo)
  })
})

watch(
  [
    () => props.modelValue,
    () => props.pets
  ],
  () => {
    const pet = props.pets.find(
      item => String(item.id) === props.modelValue
    )

    if (pet) {
      texto.value = identificacao(pet)
    } else if (!aberto.value) {
      texto.value = ''
    }
  },
  { immediate: true }
)

function abrirLista() {
  if (props.disabled) return

  filtrando.value = !props.modelValue &&
    Boolean(texto.value.trim())

  indiceAtivo.value = -1
  aberto.value = true
}

function abrirSeFechado() {
  if (!aberto.value) {
    abrirLista()
  }
}

function fecharLista() {
  aberto.value = false
  indiceAtivo.value = -1

  // Texto livre nunca representa um paciente válido.
  if (!props.modelValue) {
    texto.value = ''
  }
}

function alternarLista() {
  if (props.disabled) return

  if (aberto.value) {
    fecharLista()
    return
  }

  campo.value?.focus()
  abrirLista()
}

function digitar(evento) {
  texto.value = evento.target.value
  aberto.value = true
  filtrando.value = true
  indiceAtivo.value = -1

  // Invalida a seleção anterior ao mudar a pesquisa.
  emit('update:modelValue', '')
}

function selecionar(pet) {
  if (props.disabled) return

  texto.value = identificacao(pet)

  emit('update:modelValue', String(pet.id))

  campo.value?.focus()

  aberto.value = false
  filtrando.value = false
  indiceAtivo.value = -1
}

function limpar() {
  texto.value = ''
  emit('update:modelValue', '')

  campo.value?.focus()

  filtrando.value = false
  indiceAtivo.value = -1
  aberto.value = true
}

function verificarFoco(evento) {
  if (
    !evento.currentTarget.contains(
      evento.relatedTarget
    )
  ) {
    fecharLista()
  }
}

async function navegar(direcao) {
  if (props.disabled) return

  if (!aberto.value) {
    abrirLista()
  }

  const total = petsFiltrados.value.length

  if (!total) {
    indiceAtivo.value = -1
    return
  }

  if (indiceAtivo.value === -1) {
    indiceAtivo.value =
      direcao === 1 ? 0 : total - 1
  } else {
    indiceAtivo.value =
      (indiceAtivo.value + direcao + total) % total
  }

  await nextTick()

  lista.value?.children[indiceAtivo.value]
    ?.scrollIntoView({
      block: 'nearest'
    })
}

function confirmarTeclado(evento) {
  if (!aberto.value) return

  evento.preventDefault()

  const pet =
    petsFiltrados.value[indiceAtivo.value]

  if (pet) {
    selecionar(pet)
  }
}
</script>

<style scoped>
.pet-select {
  position: relative;
  width: 100%;
  min-width: 0;
}

.pet-select-field {
  display: flex;
  align-items: center;
  gap: 8px;

  min-height: 46px;
  padding: 7px 12px;

  background: var(--vf-surface);
  color: var(--vf-text-secondary);

  border: 1px solid var(--vf-border);
  border-radius: 10px;
}

.pet-select-field:focus-within,
.pet-select-field.aberto {
  border-color: var(--vf-primary);
  outline: 2px solid var(--vf-focus);
}

.pet-select-input {
  flex: 1;
  min-width: 0;
  width: 100%;
  padding: 4px 0;

  background: transparent;
  color: var(--vf-text);

  border: 0;
  outline: none;

  font-size: 13px;
}

.pet-select-input::placeholder {
  color: var(--vf-text-muted);
}

.pet-select-action {
  display: inline-flex;
  align-items: center;
  justify-content: center;

  width: 27px;
  height: 30px;
  flex-shrink: 0;

  color: var(--vf-text-secondary);
  border-radius: 6px;
}

.pet-select-action:hover {
  color: var(--vf-primary);
  background: var(--vf-primary-light);
}

.pet-select-dropdown {
  position: absolute;
  z-index: 25;

  top: calc(100% + 8px);
  left: 0;
  right: 0;

  background: var(--vf-surface);

  border: 1px solid var(--vf-border);
  border-radius: 12px;

  box-shadow: 0 10px 30px rgb(0 0 0 / 12%);
}

.pet-select-options {
  max-height: 280px;
  padding: 6px;
  overflow-y: auto;
}

.pet-select-option {
  display: flex;
  align-items: center;
  gap: 12px;

  min-width: 0;
  padding: 10px;

  border-radius: 9px;

  color: var(--vf-text);

  cursor: pointer;
}

.pet-select-option:hover,
.pet-select-option.ativa,
.pet-select-option.selecionada {
  background: var(--vf-primary-light);
}

.pet-select-info {
  display: flex;
  flex-direction: column;
  flex: 1;

  min-width: 0;
  gap: 3px;
  overflow-wrap: anywhere;
}

.pet-select-info strong {
  font-size: 13px;
  font-weight: 600;
}

.pet-select-info span {
  color: var(--vf-text-secondary);
  font-size: 12px;
}

.pet-select-info small {
  color: var(--vf-text-muted);
  font-size: 11px;
}

.pet-select-empty {
  padding: 20px;

  color: var(--vf-text-secondary);

  font-size: 13px;
  text-align: center;
}

.pet-select-input:disabled,
.pet-select-action:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}
</style>