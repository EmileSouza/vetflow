<template>
  <div
    class="vf-combobox"
    @focusout="verificarFoco"
  >
    <div
      class="combobox-field"
      :class="{ 'combobox-open': aberto }"
    >
      <AppIcon
        v-if="icon"
        :name="icon"
        :size="17"
        class="combobox-icon"
      />

      <input
        :id="id"
        :aria-invalid="invalid || undefined"
        :aria-describedby="errorId || undefined"
        ref="campo"
        :value="modelValue"
        :placeholder="placeholder"
        :aria-label="label || placeholder"
        :aria-expanded="aberto"
        :aria-controls="`${id}-opcoes`"
        :aria-activedescendant="
          aberto && indiceAtivo >= 0
            ? `${id}-opcao-${indiceAtivo}`
            : undefined
        "
        :disabled="disabled"
        :required="required"
        type="text"
        role="combobox"
        aria-autocomplete="list"
        aria-haspopup="listbox"
        autocomplete="off"
        maxlength="255"
        class="combobox-input"
        @input="digitar"
        @focus="abrirLista"
        @click="abrirSeFechado"
        @keydown.down.prevent="navegar(1)"
        @keydown.up.prevent="navegar(-1)"
        @keydown.enter="confirmarTeclado"
        @keydown.esc.stop.prevent="fecharLista"
      />

      <button
        v-if="modelValue && !disabled"
        type="button"
        class="combobox-action"
        aria-label="Limpar campo"
        @mousedown.prevent
        @click="limpar"
      >
        <AppIcon name="close" :size="15" />
      </button>

      <button
        type="button"
        class="combobox-action"
        :disabled="disabled"
        :aria-label="aberto ? 'Fechar opções' : 'Abrir opções'"
        :aria-expanded="aberto"
        @mousedown.prevent
        @click="alternarLista"
      >
        <AppIcon
          name="chevronDown"
          :size="17"
          :class="{ rotacionado: aberto }"
        />
      </button>

    </div>

    <!-- Menu personalizado -->
    <div
      v-show="aberto && !disabled"
      class="combobox-dropdown"
    >

      <ul
        :id="`${id}-opcoes`"
        ref="lista"
        role="listbox"
        :aria-label="label || placeholder"
        class="combobox-options"
      >

        <li
          v-for="(opcao, indice) in opcoesFiltradas"
          :id="`${id}-opcao-${indice}`"
          :key="opcao"
          role="option"
          :aria-selected="modelValue === opcao"
          class="combobox-option"
          :class="{
            selecionada: modelValue === opcao,
            ativa: indiceAtivo === indice
          }"
          @mouseenter="indiceAtivo = indice"
          @mousedown.prevent
          @click="selecionar(opcao)"
        >
          <span>{{ opcao }}</span>

          <AppIcon
            v-if="modelValue === opcao"
            name="check"
            :size="16"
          />
        </li>

      </ul>

      <div
        v-if="!opcoesFiltradas.length"
        class="combobox-empty"
        role="status"
      >
        <p>Nenhuma sugestão encontrada.</p>

        <button
          v-if="allowCustom && modelValue.trim()"
          type="button"
          class="combobox-custom"
          @mousedown.prevent
          @click="selecionar(modelValue.trim())"
        >
          <AppIcon name="check" :size="16" />

          Usar "{{ modelValue.trim() }}"
        </button>

        <span v-else>
          {{ allowCustom ? 'Digite uma opção personalizada.' : 'Selecione uma opção cadastrada.' }}
        </span>
      </div>

    </div>

  </div>
</template>

<script setup>
import {
  computed,
  nextTick,
  ref
} from 'vue'

import AppIcon from './AppIcon.vue'

const props = defineProps({
  id: {
    type: String,
    required: true
  },

  modelValue: {
    type: String,
    default: ''
  },

  options: {
    type: Array,
    default: () => []
  },

  placeholder: {
    type: String,
    default: 'Digite ou selecione'
  },

  label: {
    type: String,
    default: ''
  },

  icon: {
    type: String,
    default: ''
  },

  disabled: {
    type: Boolean,
    default: false
  },

  allowCustom: {
    type: Boolean,
    default: true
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

const aberto = ref(false)
const filtrar = ref(false)
const indiceAtivo = ref(-1)

function normalizar(valor) {
  return String(valor ?? '')
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .toLocaleLowerCase('pt-BR')
    .trim()
}

const opcoesFiltradas = computed(() => {
  const termo = filtrar.value
    ? normalizar(props.modelValue)
    : ''

  return props.options.filter(opcao =>
    normalizar(opcao).includes(termo)
  )
})

function abrirLista() {
  if (props.disabled) return

  filtrar.value = false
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
  emit(
    'update:modelValue',
    evento.target.value
  )

  filtrar.value = true
  indiceAtivo.value = -1
  aberto.value = true
}

function selecionar(opcao) {
  emit('update:modelValue', opcao)

  campo.value?.focus()
  fecharLista()
}

function limpar() {
  emit('update:modelValue', '')

  campo.value?.focus()
  abrirLista()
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

  const total = opcoesFiltradas.value.length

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

  const opcao =
    opcoesFiltradas.value[indiceAtivo.value]

  if (opcao !== undefined) {
    selecionar(opcao)
  } else if (props.allowCustom) {
    selecionar(props.modelValue.trim())
  }
}
</script>

<style scoped>
/* =====================================
   VETFLOW - CAMPO PESQUISÁVEL
   ===================================== */

.vf-combobox {
  position: relative;
  width: 100%;
  min-width: 0;
}

.combobox-field {
  display: flex;
  align-items: center;
  gap: 7px;

  min-height: 44px;

  padding: 5px 10px;

  background: var(--vf-surface);
  color: var(--vf-text);

  border: 1px solid var(--vf-border);
  border-radius: 10px;

  transition:
    border-color 0.2s,
    box-shadow 0.2s;
}

.combobox-field:focus-within,
.combobox-open {
  border-color: var(--vf-primary);

  box-shadow: 0 0 0 3px
    rgba(5, 150, 105, 0.12);
}

.combobox-icon {
  flex-shrink: 0;
  color: var(--vf-primary);
}

.combobox-input {
  flex: 1;
  width: 100%;
  min-width: 0;

  padding: 7px 0;

  border: 0 !important;
  outline: none !important;

  background: transparent !important;
  color: var(--vf-text);

  font-size: 13px;

  box-shadow: none !important;
}

.combobox-input::placeholder {
  color: var(--vf-text-muted);
}

.combobox-action {
  display: grid;
  place-items: center;

  flex-shrink: 0;

  width: 28px;
  height: 30px;

  color: var(--vf-text-secondary);

  border-radius: 6px;
}

.combobox-action:hover {
  background: var(--vf-primary-light);
  color: var(--vf-primary);
}

.combobox-action:focus-visible {
  outline: 2px solid var(--vf-focus);
}

.combobox-action:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.combobox-action svg {
  transition: transform 0.2s;
}

.rotacionado {
  transform: rotate(180deg);
}

/* =====================================
   LISTA DE OPÇÕES
   ===================================== */

.combobox-dropdown {
  position: absolute;

  top: calc(100% + 7px);
  left: 0;
  right: 0;

  z-index: 25;

  padding: 6px;

  background: var(--vf-surface);

  border: 1px solid var(--vf-border);
  border-radius: 12px;

  box-shadow: var(--vf-shadow-md);
}

.combobox-options {
  display: flex;
  flex-direction: column;
  gap: 2px;

  max-height: 240px;

  overflow-y: auto;
  overscroll-behavior: contain;

  scrollbar-width: thin;
}

.combobox-option {
  display: flex;
  align-items: center;
  justify-content: space-between;

  gap: 8px;

  min-height: 38px;

  padding: 9px 11px;

  border-radius: 7px;

  color: var(--vf-text);

  font-size: 13px;

  cursor: pointer;

  overflow-wrap: anywhere;
}

.combobox-option:hover,
.combobox-option.ativa {
  color: var(--vf-primary);
  background: var(--vf-primary-light);
}

.combobox-option.selecionada {
  color: var(--vf-primary);
  background: var(--vf-primary-light);

  font-weight: 600;
}

.combobox-option svg {
  flex-shrink: 0;
}

.combobox-empty {
  padding: 10px;

  color: var(--vf-text-muted);
  font-size: 12px;

  overflow-wrap: anywhere;
}

.combobox-custom {
  display: flex;
  align-items: center;
  gap: 8px;

  width: 100%;

  margin-top: 8px;
  padding: 10px;

  border-radius: 7px;

  background: var(--vf-primary-light);
  color: var(--vf-primary);

  font-size: 12px;
  font-weight: 600;

  text-align: left;

  overflow-wrap: anywhere;
}

/* =====================================
   MODO ESCURO
   ===================================== */

:global(.vf-professional[data-theme="dark"] .vf-combobox .combobox-field) {
  background: #1e293b;
  border-color: #334155;
}

:global(.vf-professional[data-theme="dark"] .vf-combobox .combobox-open) {
  border-color: #10b981;
}

:global(.vf-professional[data-theme="dark"] .vf-combobox .combobox-input) {
  color: #f1f5f9;
}

:global(.vf-professional[data-theme="dark"] .vf-combobox .combobox-dropdown) {
  background: #1e293b;
  border-color: #334155;
}

:global(.vf-professional[data-theme="dark"] .vf-combobox .combobox-option) {
  color: #e2e8f0;
}

:global(.vf-professional[data-theme="dark"] .vf-combobox .combobox-option:hover),
:global(.vf-professional[data-theme="dark"] .vf-combobox .combobox-option.ativa),
:global(.vf-professional[data-theme="dark"] .vf-combobox .combobox-option.selecionada),
:global(.vf-professional[data-theme="dark"] .vf-combobox .combobox-custom),
:global(.vf-professional[data-theme="dark"] .vf-combobox .combobox-action:hover) {
  background: #064e3b;
  color: #a7f3d0;
}

:global(.vf-professional[data-theme="dark"] .vf-combobox .combobox-icon) {
  color: #6ee7b7;
}

/* =====================================
   RESPONSIVIDADE
   ===================================== */

@media (max-width: 767px) {
  .combobox-options {
    max-height: 200px;
  }

  .combobox-input {
    font-size: 16px;
  }

  .combobox-option {
    min-height: 44px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .combobox-field,
  .combobox-action svg {
    transition: none;
  }
}
</style>