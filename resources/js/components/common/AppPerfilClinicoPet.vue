<template>
  <div class="vf-clinical-profile">

    <!-- Características clínicas -->

    <section class="clinical-section">
      <div class="clinical-heading">
        <span class="clinical-icon">
          <AppIcon name="paw" :size="22" />
        </span>

        <div>
          <h3>Perfil clínico</h3>

          <p v-if="!somenteLeitura">
            Informações opcionais sobre o paciente.
          </p>
        </div>
      </div>

      <div class="clinical-grid">

        <label class="clinical-field">
          <span>Sexo</span>

          <select
            v-if="!somenteLeitura"
            :value="dados.sexo"
            :disabled="disabled"
            data-cy="pet-sexo"
            class="clinical-input"
            @change="atualizar('sexo', $event.target.value)"
          >
            <option value="">Não informado</option>
            <option value="macho">Macho</option>
            <option value="femea">Fêmea</option>
          </select>

          <strong v-else>
            {{ dados.sexo === 'macho'
              ? 'Macho'
              : dados.sexo === 'femea'
                ? 'Fêmea'
                : 'Não informado'
            }}
          </strong>

          <span v-if="erros.sexo" class="clinical-error" role="alert">
            {{ erros.sexo }}
          </span>
        </label>

        <label class="clinical-field">
          <span>Castração</span>

          <select
            v-if="!somenteLeitura"
            :value="dados.castrado"
            :disabled="disabled"
            data-cy="pet-castrado"
            class="clinical-input"
            @change="atualizar('castrado', $event.target.value)"
          >
            <option value="">Não informado</option>
            <option value="1">Sim</option>
            <option value="0">Não</option>
          </select>

          <strong v-else>
            {{ dados.castrado === '1'
              ? 'Sim'
              : dados.castrado === '0'
                ? 'Não'
                : 'Não informado'
            }}
          </strong>

          <span v-if="erros.castrado" class="clinical-error" role="alert">
            {{ erros.castrado }}
          </span>
        </label>

        <label class="clinical-field">
          <span>Peso inicial (kg)</span>

          <input
            v-if="!somenteLeitura"
            :value="dados.peso_inicial_kg"
            :disabled="disabled"
            data-cy="pet-peso-inicial"
            type="number"
            min="0.01"
            max="999.99"
            step="0.01"
            placeholder="0,00"
            :class="[
              'clinical-input',
              { 'clinical-input-invalid': erros.peso_inicial_kg }
            ]"
            @input="atualizar('peso_inicial_kg', $event.target.value)"
          />

          <strong v-else>
            {{ pesoFormatado }}
          </strong>

          <span
            v-if="erros.peso_inicial_kg"
            class="clinical-error"
            role="alert"
          >
            {{ erros.peso_inicial_kg }}
          </span>
        </label>

        <label class="clinical-field">
          <span>Data da pesagem</span>

          <input
            v-if="!somenteLeitura"
            :value="dados.peso_inicial_data"
            :disabled="disabled || !dados.peso_inicial_kg"
            :max="hoje"
            data-cy="pet-data-pesagem"
            type="date"
            :class="[
              'clinical-input',
              { 'clinical-input-invalid': erros.peso_inicial_data }
            ]"
            @input="atualizar('peso_inicial_data', $event.target.value)"
          />

          <strong v-else>
            {{ formatarData(dados.peso_inicial_data) }}
          </strong>

          <span
            v-if="erros.peso_inicial_data"
            class="clinical-error"
            role="alert"
          >
            {{ erros.peso_inicial_data }}
          </span>
        </label>

        <div v-if="somenteLeitura" class="clinical-field">
          <span>Idade</span>
          <strong>{{ idade }}</strong>
        </div>

      </div>
    </section>

    <!-- Alertas clínicos e histórico -->

    <section
      v-for="secao in secoes"
      :key="secao.titulo"
      class="clinical-section"
    >
      <div class="clinical-heading">
        <span
          :class="[
            'clinical-icon',
            { 'clinical-icon-alert': secao.alerta }
          ]"
        >
          <AppIcon :name="secao.icone" :size="22" />
        </span>

        <div>
          <h3>{{ secao.titulo }}</h3>

          <p v-if="!somenteLeitura">
            {{ secao.descricao }}
          </p>
        </div>
      </div>

      <div class="clinical-history-grid">
        <div
          v-for="item in secao.campos"
          :key="item.campo"
          :class="[
            'clinical-history-item',
            {
              'clinical-warning':
                somenteLeitura && temAlerta(item)
            }
          ]"
        >
          <div class="clinical-item-title">
            <label :for="`clinico-${item.campo}`">
              {{ item.titulo }}
            </label>

            <small v-if="!somenteLeitura">
              {{
                estaNaoInformado(item)
                  ? 0
                  : dados[item.campo].length
              }}/3000
            </small>
          </div>

          <template v-if="!somenteLeitura">
            <textarea
              :id="`clinico-${item.campo}`"
              :value="dados[item.campo]"
              :disabled="disabled"
              :data-cy="`pet-clinico-${item.campo}`"
              :placeholder="item.placeholder"
              :aria-invalid="Boolean(erros[item.campo])"
              :class="[
                'clinical-input',
                { 'clinical-input-invalid': erros[item.campo] }
              ]"
              maxlength="3000"
              rows="3"
              @input="atualizar(item.campo, $event.target.value)"
            ></textarea>

            <div class="clinical-shortcuts">

              <button
                v-if="item.ausencia"
                type="button"
                class="clinical-choice clinical-choice-absence"
                :disabled="disabled"
                :aria-pressed="estaAusenciaConhecida(item)"
                @click="atualizar(item.campo, item.ausencia)"
              >
                <span class="clinical-choice-indicator"></span>

                {{ item.ausencia }}
              </button>

              <button
                type="button"
                class="clinical-choice clinical-choice-unknown"
                :disabled="disabled"
                :aria-pressed="estaNaoInformado(item)"
                @click="atualizar(item.campo, 'Não informado')"
              >
                <span class="clinical-choice-indicator"></span>

                Não informado
              </button>

            </div>

            <span
              v-if="erros[item.campo]"
              class="clinical-error"
              role="alert"
            >
              {{ erros[item.campo] }}
            </span>
          </template>

          <p
            v-else
            class="clinical-value"
            :data-cy="`pet-clinico-valor-${item.campo}`"
          >
            {{ dados[item.campo]?.trim() || 'Não informado' }}
          </p>
        </div>
      </div>
    </section>

  </div>
</template>

<script setup>
import { computed } from 'vue'
import AppIcon from './AppIcon.vue'

import {
  camposHistoricoClinico,
  criarPerfilClinico
} from '../../utils/perfilClinicoPet'

import {
  partesDataHora
} from '../../utils/fusoHorarioAgenda.js'

const props = defineProps({
  modelValue: {
    type: Object,
    default: () => ({})
  },

  somenteLeitura: {
    type: Boolean,
    default: false
  },

  disabled: {
    type: Boolean,
    default: false
  },

  erros: {
    type: Object,
    default: () => ({})
  },

  dataNascimento: {
    type: String,
    default: ''
  }
})

const emit = defineEmits([
  'update:modelValue',
  'limpar-erro'
])

const dados = computed(() =>
  criarPerfilClinico(props.modelValue)
)

const hoje = partesDataHora(new Date())?.data || ''

const secoes = [
  {
    titulo: 'Alertas clínicos',
    icone: 'clipboard',
    alerta: true,
    descricao: 'Alergias, contraindicações e restrições conhecidas.',
    campos: camposHistoricoClinico.filter(item => item.alerta)
  },
  {
    titulo: 'Histórico de saúde',
    icone: 'clipboard',
    alerta: false,
    descricao: 'Condições de saúde e informações complementares.',
    campos: camposHistoricoClinico.filter(item => !item.alerta)
  }
]

function atualizar(campo, valor) {
  const novoPerfil = {
    ...dados.value,
    [campo]: valor
  }

  if (campo === 'peso_inicial_kg' && valor === '') {
    novoPerfil.peso_inicial_data = ''
    emit('limpar-erro', 'peso_inicial_data')
  }

  emit('update:modelValue', novoPerfil)
  emit('limpar-erro', campo)
}

function estaNaoInformado(item) {
  const valor = String(
    dados.value[item.campo] || ''
  ).trim().toLowerCase()

  return !valor || valor === 'não informado'
}

function estaAusenciaConhecida(item) {
  if (!item.ausencia) return false

  return String(dados.value[item.campo] || '')
    .trim()
    .toLowerCase() === item.ausencia.toLowerCase()
}

function temAlerta(item) {
  if (!item.alerta) return false

  const valor = dados.value[item.campo]?.trim().toLowerCase()

  return Boolean(valor) &&
    !estaNaoInformado(item) &&
    !estaAusenciaConhecida(item)
}

function formatarData(valor) {
  if (!valor) return 'Não informado'

  const [ano, mes, dia] = String(valor)
    .slice(0, 10)
    .split('-')

  return ano && mes && dia
    ? `${dia}/${mes}/${ano}`
    : 'Não informado'
}

const pesoFormatado = computed(() => {
  const valor = dados.value.peso_inicial_kg

  if (valor === '') return 'Não informado'

  const peso = Number(valor)

  if (!Number.isFinite(peso) || peso <= 0) {
    return 'Não informado'
  }

  return `${peso.toLocaleString('pt-BR')} kg`
})

const idade = computed(() => {
  const nascimento = props.dataNascimento?.slice(0, 10)

  if (!nascimento || !hoje || nascimento > hoje) {
    return 'Não informado'
  }

  const [anoN, mesN, diaN] =
    nascimento.split('-').map(Number)

  const [anoA, mesA, diaA] =
    hoje.split('-').map(Number)

  let meses = (anoA - anoN) * 12 + mesA - mesN

  if (diaA < diaN) meses--

  if (!Number.isFinite(meses) || meses < 0) {
    return 'Não informado'
  }

  const anos = Math.floor(meses / 12)
  const restantes = meses % 12

  if (!meses) return 'Menos de 1 mês'

  const partes = []

  if (anos) {
    partes.push(`${anos} ${anos === 1 ? 'ano' : 'anos'}`)
  }

  if (restantes) {
    partes.push(`${restantes} ${restantes === 1 ? 'mês' : 'meses'}`)
  }

  return partes.join(' e ')
})
</script>

<style scoped>
.vf-clinical-profile {
  display: grid;
  gap: 18px;
  min-width: 0;
}

.clinical-section {
  padding: 20px;
  min-width: 0;
  border: 1px solid var(--vf-border);
  border-radius: 15px;
  background: var(--vf-surface);
  color: var(--vf-text);
}

.clinical-heading {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 20px;
}

.clinical-heading h3 {
  font-size: 16px;
  font-weight: 700;
  color: var(--vf-text);
}

.clinical-heading p {
  margin-top: 4px;
  color: var(--vf-text-secondary);
  font-size: 12px;
}

.clinical-icon {
  display: grid;
  place-items: center;
  width: 44px;
  height: 44px;
  flex-shrink: 0;
  border-radius: 11px;
  background: var(--vf-primary-light);
  color: var(--vf-success);
}

.clinical-icon-alert {
  background: #fee2e2;
  color: #b91c1c;
}

.clinical-grid,
.clinical-history-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16px;
}

.clinical-field,
.clinical-history-item {
  display: flex;
  flex-direction: column;
  min-width: 0;
  gap: 8px;
  color: var(--vf-text);
  font-size: 13px;
}

.clinical-field > span:first-child,
.clinical-history-item > label {
  font-weight: 600;
}

.clinical-field strong {
  font-size: 14px;
  overflow-wrap: anywhere;
}

.clinical-history-item {
  padding: 13px;
  border: 1px solid var(--vf-border);
  border-radius: 11px;
}

.clinical-input {
  display: block;
  width: 100%;
  min-width: 0;
  min-height: 43px;
  padding: 10px 12px;
  border: 1px solid var(--vf-border);
  border-radius: 9px;
  background: var(--vf-surface);
  color: var(--vf-text);
  font-size: 13px;
  outline: none;
}

.clinical-input:focus {
  border-color: var(--vf-primary);
  box-shadow: 0 0 0 3px var(--vf-primary-light);
}

.clinical-input-invalid {
  border-color: #dc2626 !important;
}

.clinical-input:disabled,
.clinical-shortcuts button:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

textarea.clinical-input {
  min-height: 85px;
  resize: vertical;
}

.clinical-shortcuts {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 6px;
}

.clinical-shortcuts button {
  padding: 6px 9px;
  border: 1px solid var(--vf-border);
  border-radius: 7px;
  color: var(--vf-text);
  background: var(--vf-primary-light);
  font-size: 10px;
  font-weight: 500;
}

.clinical-shortcuts button:hover {
  border-color: var(--vf-primary);
}

.clinical-shortcuts small {
  margin-left: auto;
  color: var(--vf-text-secondary);
  font-size: 10px;
}

.clinical-value {
  color: var(--vf-text-secondary);
  white-space: pre-wrap;
  overflow-wrap: anywhere;
  line-height: 1.6;
}

.clinical-warning {
  border-left: 3px solid #dc2626;
}

.clinical-warning .clinical-item-title label {
  color: #dc2626;
}

.clinical-error {
  display: block;
  padding: 8px 10px;
  border: 1px solid #fca5a5;
  border-radius: 7px;
  background: #fee2e2 !important;
  color: #b91c1c !important;
  font-size: 12px;
  overflow-wrap: anywhere;
}

:global(.vf-professional[data-theme="dark"] .clinical-warning .clinical-item-title label) {
  color: #fca5a5;
}

@media (max-width: 767px) {
  .clinical-section {
    padding: 14px;
  }

  .clinical-grid,
  .clinical-history-grid {
    grid-template-columns: minmax(0, 1fr);
  }

  .clinical-input {
    font-size: 16px;
  }
}

.vf-clinical-profile {
  container-type: inline-size;
}

.clinical-section {
  padding: 22px;
  border-radius: 17px;
}

.clinical-heading {
  padding-bottom: 16px;
  border-bottom: 1px solid var(--vf-border);
}

.clinical-heading h3 {
  font-size: 17px;
  letter-spacing: -0.25px;
}

.clinical-history-item {
  padding: 16px;
  gap: 11px;
  border-radius: 13px;
  background: var(--vf-surface);
  transition: border-color 180ms ease;
}

.clinical-history-item:focus-within {
  border-color: var(--vf-primary);
}

.clinical-item-title {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 6px;
}

.clinical-item-title label {
  font-size: 13px;
  font-weight: 650;
  color: var(--vf-text);
}

.clinical-item-title small {
  color: var(--vf-text-secondary);
  font-size: 11px;
  font-variant-numeric: tabular-nums;
}

textarea.clinical-input {
  min-height: 96px;
  padding: 12px;
  background: var(--vf-surface);
  background: color-mix(
    in srgb,
    var(--vf-surface) 97%,
    var(--vf-text) 3%
  );
  border-radius: 10px;
  line-height: 1.6;
}

.clinical-shortcuts {
  display: flex;
  flex-wrap: wrap;
  align-items: stretch;
  gap: 8px;
}

.clinical-shortcuts .clinical-choice {
  display: inline-flex;
  align-items: center;
  justify-content: flex-start;
  gap: 7px;
  flex: 1 1 auto;
  min-height: 38px;
  padding: 8px 11px;
  border: 1px solid var(--vf-border);
  border-radius: 9px;
  background: var(--vf-surface);
  color: var(--vf-text-secondary);
  font-size: 11px;
  font-weight: 600;
  transition:
    background-color 180ms ease,
    border-color 180ms ease;
}

.clinical-choice-indicator {
  display: block;
  width: 12px;
  height: 12px;
  flex-shrink: 0;
  border: 1px solid currentColor;
  border-radius: 50%;
}

.clinical-shortcuts .clinical-choice-absence[aria-pressed="true"] {
  background: var(--vf-primary-light);
  border-color: var(--vf-primary);
  color: var(--vf-text);
}

.clinical-shortcuts .clinical-choice-unknown[aria-pressed="true"] {
  background: color-mix(
    in srgb,
    var(--vf-surface) 90%,
    var(--vf-text) 10%
  );
  border-color: var(--vf-text-secondary);
  color: var(--vf-text);
}

.clinical-choice-absence[aria-pressed="true"]
.clinical-choice-indicator {
  background: var(--vf-primary);
  border-color: var(--vf-primary);
  box-shadow: inset 0 0 0 2px var(--vf-surface);
}

.clinical-choice-unknown[aria-pressed="true"]
.clinical-choice-indicator {
  background: var(--vf-text-secondary);
  box-shadow: inset 0 0 0 2px var(--vf-surface);
}

.clinical-choice:focus-visible {
  outline: 2px solid var(--vf-focus);
  outline-offset: 2px;
}

@container (max-width: 540px) {
  .clinical-history-grid {
    grid-template-columns: minmax(0, 1fr);
  }
}

@media (max-width: 767px) {
  .clinical-section {
    padding: 12px;
  }

  .clinical-history-item {
    padding: 12px;
  }

  .clinical-shortcuts .clinical-choice {
    min-height: 44px;
  }
}

</style>