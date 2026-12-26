<template>
  <div class="appointment-esmeralda flex min-h-screen">
    <AppSidebar />

    <main class="appointment-main min-w-0 flex-1">
      <AppHeader title="Novo agendamento" />

      <div class="appointment-content">

        <RouterLink
          to="/agenda"
          class="appointment-back"
        >
          <span aria-hidden="true">←</span>
          Voltar à agenda
        </RouterLink>

        <header class="appointment-intro">
          <h2>Novo agendamento</h2>

          <p>
            Organize o próximo atendimento do seu paciente.
          </p>
        </header>

        <div
          v-if="erro"
          data-cy="agendamento-erro"
          role="alert"
          class="appointment-error"
        >
          {{ erro }}
        </div>

        <p
          v-if="carregando"
          role="status"
          class="appointment-notice"
        >
          Carregando pacientes...
        </p>

        <div
          v-else-if="!pets.length && erro"
          class="appointment-notice"
        >
          Não foi possível consultar seus pacientes.

          <button
            type="button"
            class="appointment-secondary"
            @click="carregarPets"
          >
            Tentar novamente
          </button>
        </div>

        <div
          v-else-if="!pets.length"
          class="appointment-notice"
        >
          Nenhum paciente cadastrado.

          <RouterLink
            to="/pets/novo"
            class="appointment-back"
          >
            Cadastrar pet
          </RouterLink>
        </div>

        <form
          data-cy="agendamento-formulario"
          class="appointment-form" novalidate @submit.prevent="salvar"
        >

          <!-- Identificacao do paciente -->

          <section class="appointment-section">

            <header class="appointment-section-heading">
              <div class="appointment-section-icon">
                <AppIcon name="paw" :size="22" />
              </div>

              <h3>Identificação do paciente</h3>
            </header>

            <label
              for="agendamento-pet"
              class="appointment-label"
            >
              Selecione o pet *
            </label>

            <AppPetSelect
                  :class="{ 'appointment-invalid': errosCampos.pet_id }"
                  :invalid="Boolean(errosCampos.pet_id)"
                  :error-id="errosCampos.pet_id ? 'agendamento-pet-erro' : ''"
              id="agendamento-pet"
              v-model="form.pet_id"
              :pets="pets"
              :disabled="carregando || salvando || !pets.length"
              data-cy="agendamento-seletor-pet"
              required
            />
                <p
                  v-if="errosCampos.pet_id"
                  id="agendamento-pet-erro"
                  data-cy="agendamento-erro-pet_id"
                  role="alert"
                  class="appointment-field-error"
                >
                  {{ errosCampos.pet_id }}
                </p>

            <div
              v-if="petSelecionado"
              data-cy="agendamento-pet-selecionado"
              class="appointment-selected-pet"
            >
              <AppAvatar
                :src="petSelecionado.foto_publica_url || ''"
                :name="petSelecionado.nome"
                type="pet"
                shape="rounded"
                :size="64"
              />

              <div class="appointment-pet-info">
                <strong>
                  {{ petSelecionado.nome }}
                </strong>

                <span>
                  {{ petSelecionado.especie }}
                  {{ petSelecionado.raca ? ` · ${petSelecionado.raca}` : '' }}
                </span>

                <span>
                  Tutor:
                  {{ petSelecionado.tutor?.nome || 'Não informado' }}
                </span>
              </div>

              <AppIcon
                name="check"
                :size="21"
                class="appointment-check"
              />
            </div>

          </section>

          <!-- Dados do atendimento -->

          <section class="appointment-section">

            <header class="appointment-section-heading">
              <div class="appointment-section-icon">
                <AppIcon name="calendar" :size="22" />
              </div>

              <h3>Dados do atendimento</h3>
            </header>

            <div class="appointment-grid">

              <div class="appointment-full">
                <label
                  for="agendamento-tipo"
                  class="appointment-label"
                >
                  Tipo de atendimento *
                </label>

                <AppCombobox
                  :class="{ 'appointment-invalid': errosCampos.tipo }"
                  :invalid="Boolean(errosCampos.tipo)"
                  :error-id="errosCampos.tipo ? 'agendamento-tipo-erro' : ''"
                  id="agendamento-tipo"
                  v-model="form.tipo"
                  :options="tiposAtendimento"
                  :allow-custom="true"
                  :disabled="salvando"
                  label="Tipo de atendimento"
                  placeholder="Digite ou selecione um tipo"
                  data-cy="agendamento-tipo"
                  required
                />
                <p
                  v-if="errosCampos.tipo"
                  id="agendamento-tipo-erro"
                  data-cy="agendamento-erro-tipo"
                  role="alert"
                  class="appointment-field-error"
                >
                  {{ errosCampos.tipo }}
                </p>

                <p class="appointment-help">
                  Selecione uma sugestão ou digite outro tipo.
                  Máximo de 50 caracteres.
                </p>
              </div>

              <div>
                <label
                  for="agendamento-data"
                  class="appointment-label"
                >
                  Data *
                </label>

                <input
                  :class="{ 'appointment-invalid': errosCampos.data }"
                  :aria-invalid="Boolean(errosCampos.data)"
                  :aria-describedby="errosCampos.data ? 'agendamento-data-erro' : undefined"
                  id="agendamento-data"
                  v-model="form.data"
                  data-cy="agendamento-data"
                  type="date"
                  required
                  :disabled="salvando"
                  class="appointment-field"
                />
                <p
                  v-if="errosCampos.data"
                  id="agendamento-data-erro"
                  data-cy="agendamento-erro-data"
                  role="alert"
                  class="appointment-field-error"
                >
                  {{ errosCampos.data }}
                </p>
              </div>

              <div>
                <label
                  for="agendamento-hora"
                  class="appointment-label"
                >
                  Horário *
                </label>

                <input
                  :class="{ 'appointment-invalid': errosCampos.hora }"
                  :aria-invalid="Boolean(errosCampos.hora)"
                  :aria-describedby="errosCampos.hora ? 'agendamento-hora-erro' : undefined"
                  id="agendamento-hora"
                  v-model="form.hora"
                  data-cy="agendamento-hora"
                  type="time"
                  required
                  :disabled="salvando"
                  class="appointment-field"
                />
                <p
                  v-if="errosCampos.hora"
                  id="agendamento-hora-erro"
                  data-cy="agendamento-erro-hora"
                  role="alert"
                  class="appointment-field-error"
                >
                  {{ errosCampos.hora }}
                </p>
              </div>

              <p class="appointment-help appointment-full">
                Horário de Brasília (America/Sao_Paulo).
              </p>

              <div class="appointment-full">
                <label
                  for="agendamento-status"
                  class="appointment-label"
                >
                  Status
                </label>

                <select
                  :class="{ 'appointment-invalid': errosCampos.status }"
                  :aria-invalid="Boolean(errosCampos.status)"
                  :aria-describedby="errosCampos.status ? 'agendamento-status-erro' : undefined"
                  id="agendamento-status"
                  v-model="form.status"
                  data-cy="agendamento-status"
                  :disabled="salvando"
                  class="appointment-field"
                >
                  <option value="pendente">Pendente</option>
                  <option value="confirmado">Confirmado</option>
                </select>
                <p
                  v-if="errosCampos.status"
                  id="agendamento-status-erro"
                  data-cy="agendamento-erro-status"
                  role="alert"
                  class="appointment-field-error"
                >
                  {{ errosCampos.status }}
                </p>
              </div>

              <div class="appointment-full">
                <label
                  for="agendamento-observacao"
                  class="appointment-label"
                >
                  Observações
                </label>

                <textarea
                  :class="{ 'appointment-invalid': errosCampos.observacao }"
                  :aria-invalid="Boolean(errosCampos.observacao)"
                  :aria-describedby="errosCampos.observacao ? 'agendamento-observacao-erro' : undefined"
                  id="agendamento-observacao"
                  v-model.trim="form.observacao"
                  data-cy="agendamento-observacao"
                  maxlength="2000"
                  rows="4"
                  :disabled="salvando"
                  class="appointment-field"
                  placeholder="Informações adicionais sobre o atendimento..."
                ></textarea>
                <p
                  v-if="errosCampos.observacao"
                  id="agendamento-observacao-erro"
                  data-cy="agendamento-erro-observacao"
                  role="alert"
                  class="appointment-field-error"
                >
                  {{ errosCampos.observacao }}
                </p>

                <p class="appointment-counter">
                  {{ form.observacao.length }}/2000
                </p>
              </div>

            </div>

          </section>

          <!-- Acoes -->

          <footer class="appointment-actions">

            <RouterLink
              v-if="!salvando"
              to="/agenda"
              class="appointment-secondary"
            >
              Cancelar
            </RouterLink>

            <button
              type="submit"
              data-cy="agendamento-salvar"
              :disabled="salvando || carregando || !pets.length"
              class="appointment-primary"
            >
              {{
                salvando
                  ? 'Salvando...'
                  : 'Confirmar agendamento'
              }}
            </button>

          </footer>

        </form>

      </div>
    </main>
  </div>
</template>

<script setup>
import { computed, nextTick, onMounted, reactive, ref, watch } from 'vue'
import { useRouter } from 'vue-router'

import AppSidebar from '../../components/layout/AppSidebar.vue'
import AppHeader from '../../components/layout/AppHeader.vue'
import AppPetSelect from '../../components/common/AppPetSelect.vue'
import AppAvatar from '../../components/common/AppAvatar.vue'
import AppCombobox from '../../components/common/AppCombobox.vue'
import AppIcon from '../../components/common/AppIcon.vue'
import { profissionalApi } from '../../services/profissionalApi'

import {
  montarDataHoraLocal,
  partesDataHora,
  horarioFuturo
} from '../../utils/fusoHorarioAgenda.js'

const router = useRouter()

const pets = ref([])
const carregando = ref(true)
const salvando = ref(false)
const erro = ref('')

const tiposAtendimento = [
  'Consulta',
  'Retorno',
  'Vacinação',
  'Exame'
]

const errosCampos = reactive({})

function limparErrosCampos() {
  Object.keys(errosCampos).forEach(campo => {
    delete errosCampos[campo]
  })
}

function avisarCampo(campo, mensagem) {
  errosCampos[campo] = mensagem
}

function limparErroCampo(campo) {
  delete errosCampos[campo]
}

const idsCampos = {
  pet_id: 'agendamento-pet',
  tipo: 'agendamento-tipo',
  data: 'agendamento-data',
  hora: 'agendamento-hora',
  status: 'agendamento-status',
  observacao: 'agendamento-observacao'
}

async function focarPrimeiroErro() {
  const campo = Object.keys(idsCampos)
    .find(chave => errosCampos[chave])

  if (!campo) return

  await nextTick()

  const elemento = document
    .getElementById(idsCampos[campo])

  elemento?.focus({ preventScroll: true })

  elemento?.scrollIntoView({
    block: 'center',
    behavior: 'auto'
  })
}

function tratarErroApi(error) {
  const correspondencias = {
    pet_id: 'pet_id',
    tipo: 'tipo',
    data_hora: 'hora',
    data: 'data',
    hora: 'hora',
    veterinario_id: 'hora',
    status: 'status',
    observacao: 'observacao'
  }

  const validacoes = error?.errors

  let encontrouCampo = false
  const errosGerais = []

  if (validacoes && typeof validacoes === 'object') {
    for (const [chave, mensagens] of Object.entries(validacoes)) {
      const campo = correspondencias[chave]

      const mensagem = Array.isArray(mensagens)
        ? mensagens.join(' ')
        : String(mensagens)

      if (campo) {
        avisarCampo(campo, mensagem)
        encontrouCampo = true
      } else {
        errosGerais.push(mensagem)
      }
    }
  }

  if (errosGerais.length) {
    erro.value = errosGerais.join(' ')
  } else if (!encontrouCampo) {
    erro.value =
      error?.message ||
      'Não foi possível salvar o agendamento.'
  }

  focarPrimeiroErro()
}

const form = reactive({
  pet_id: '',
  data: '',
  hora: '',
  tipo: 'Consulta',
  status: 'pendente',
  observacao: ''
})

const petSelecionado = computed(() =>
  pets.value.find(
    (pet) => String(pet.id) === form.pet_id
  )
)

async function carregarPets() {
  carregando.value = true
  erro.value = ''

  try {
    const resultado = await profissionalApi('pets')

    if (!Array.isArray(resultado?.data)) {
      throw new Error(
        'A API retornou uma listagem inválida.'
      )
    }

    pets.value = resultado.data
  } catch (error) {
    pets.value = []

    erro.value =
      error?.message ||
      'Não foi possível carregar os pets.'
  } finally {
    carregando.value = false
  }
}

async function salvar() {
  if (salvando.value || carregando.value) return

  erro.value = ''
  limparErrosCampos()

  if (!form.pet_id || !petSelecionado.value) {
    avisarCampo(
      'pet_id',
      'Selecione um paciente cadastrado.'
    )
  }

  const tipo = String(form.tipo || '').trim()

  if (!tipo) {
    avisarCampo(
      'tipo',
      'Informe o tipo de atendimento.'
    )
  } else if (Array.from(tipo).length > 50) {
    avisarCampo(
      'tipo',
      'Informe um tipo de atendimento com até 50 caracteres.'
    )
  }

  if (!form.data) {
    avisarCampo(
      'data',
      'Informe a data do atendimento.'
    )
  }

  if (!form.hora) {
    avisarCampo(
      'hora',
      'Informe o horário do atendimento.'
    )
  }

  if (!['pendente', 'confirmado'].includes(form.status)) {
    avisarCampo(
      'status',
      'Selecione um status válido.'
    )
  }

  if (form.observacao.length > 2000) {
    avisarCampo(
      'observacao',
      'A observação deve possuir até 2000 caracteres.'
    )
  }

  if (Object.keys(errosCampos).length) {
    await focarPrimeiroErro()
    return
  }

  const dataHora = montarDataHoraLocal(
    form.data,
    form.hora
  )

  if (!dataHora) {
    avisarCampo(
      'hora',
      'Informe uma data e um horário válidos.'
    )

    await focarPrimeiroErro()
    return
  }

  if (!horarioFuturo(form.data, form.hora)) {
    const hojeBrasilia = partesDataHora(
      new Date().toISOString()
    )?.data

    if (hojeBrasilia && form.data < hojeBrasilia) {
      avisarCampo(
        'data',
        'Escolha o dia de hoje ou uma data futura.'
      )
    } else {
      avisarCampo(
        'hora',
        'Escolha um horário futuro.'
      )
    }

    await focarPrimeiroErro()
    return
  }

  salvando.value = true

  try {
    await profissionalApi('agendamentos', {
      method: 'POST',
      body: {
        pet_id: Number(form.pet_id),
        data_hora: dataHora,
        status: form.status,
        tipo,
        observacao: form.observacao.trim() || null
      }
    })

    // Só abre a Agenda depois que a API
    // confirma que o registro foi criado.
    await router.push('/agenda')
  } catch (error) {
    tratarErroApi(error)
  } finally {
    salvando.value = false
  }
}

watch(() => form.pet_id, () => limparErroCampo('pet_id'))
watch(() => form.tipo, () => limparErroCampo('tipo'))
watch(() => form.status, () => limparErroCampo('status'))
watch(() => form.observacao, () => limparErroCampo('observacao'))

watch(() => form.data, () => {
  limparErroCampo('data')
  limparErroCampo('hora')
})

watch(() => form.hora, () => {
  limparErroCampo('hora')
})

onMounted(carregarPets)
</script>

<style scoped>
.appointment-esmeralda,
.appointment-esmeralda .appointment-main {
  background-color: var(--vf-surface) !important;

  background-color: color-mix(
    in srgb,
    var(--vf-surface) 96%,
    #000000 4%
  ) !important;

  color: var(--vf-text);
}

.appointment-main {
  min-height: 100vh;
}

.appointment-content {
  width: 100%;
  max-width: 1000px;
  min-width: 0;

  margin: 0 auto;
  padding: 30px;
}

.appointment-back {
  display: inline-flex;
  align-items: center;
  gap: 8px;

  color: var(--vf-text-secondary);

  font-size: 13px;
  font-weight: 600;
}

.appointment-back:hover {
  color: var(--vf-text);
  text-decoration: underline;
}

.appointment-intro {
  margin: 22px 0;
}

.appointment-intro h2 {
  color: var(--vf-text);
  font-size: 26px;
  font-weight: 700;
  letter-spacing: -0.6px;
}

.appointment-intro p {
  margin-top: 6px;
  color: var(--vf-text-secondary);
  font-size: 14px;
}

.appointment-form {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.appointment-section {
  min-width: 0;

  padding: 24px;

  background: var(--vf-surface);

  border: 1px solid var(--vf-border);
  border-radius: 16px;

  box-shadow: var(--vf-shadow-sm);
}

.appointment-section-heading {
  display: flex;
  align-items: center;
  gap: 12px;

  margin-bottom: 22px;
}

.appointment-section-heading h3 {
  color: var(--vf-text);
  font-size: 17px;
  font-weight: 700;
}

.appointment-section-icon {
  display: flex;
  align-items: center;
  justify-content: center;

  width: 44px;
  height: 44px;
  flex-shrink: 0;

  color: var(--vf-text);
  background: var(--vf-primary-light);

  border-radius: 12px;
}

.appointment-label {
  display: block;

  margin-bottom: 8px;

  color: var(--vf-text);

  font-size: 13px;
  font-weight: 600;
}

.appointment-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 20px;
}

.appointment-full {
  grid-column: 1 / -1;
}

.appointment-field {
  display: block;

  min-height: 44px;
  width: 100%;
  min-width: 0;
  max-width: 100%;

  padding: 12px;

  background: var(--vf-surface);
  color: var(--vf-text);

  border: 1px solid var(--vf-border);
  border-radius: 10px;

  font-size: 13px;
}

.appointment-field:focus {
  border-color: var(--vf-primary);
  outline: 2px solid var(--vf-focus);
}

.appointment-field:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

textarea.appointment-field {
  resize: vertical;
}

.appointment-help {
  margin-top: 7px;
  color: var(--vf-text-secondary);
  font-size: 12px;
}

.appointment-counter {
  margin-top: 6px;
  text-align: right;
  color: var(--vf-text-muted);
  font-size: 11px;
}

.appointment-selected-pet {
  display: flex;
  align-items: center;
  gap: 16px;

  padding: 16px;
  margin-top: 18px;

  background: var(--vf-primary-light);

  border: 1px solid var(--vf-border);
  border-radius: 12px;
}

.appointment-pet-info {
  display: flex;
  flex-direction: column;
  gap: 5px;

  flex: 1;
  min-width: 0;

  overflow-wrap: anywhere;
}

.appointment-pet-info strong {
  color: var(--vf-text);
  font-size: 17px;
  font-weight: 700;
}

.appointment-pet-info span {
  color: var(--vf-text-secondary);
  font-size: 12px;
}

.appointment-check {
  flex-shrink: 0;
  color: var(--vf-success);
}

.appointment-actions {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  flex-wrap: wrap;
  gap: 12px;

  padding: 18px 0;
}

.appointment-primary,
.appointment-secondary {
  display: inline-flex;
  align-items: center;
  justify-content: center;

  min-height: 44px;

  padding: 12px 22px;

  font-size: 13px;
  font-weight: 600;

  border-radius: 10px;
}

.appointment-primary {
  color: #ffffff;

  background: var(--vf-primary);

  border: 1px solid transparent;
}

.appointment-primary:hover {
  background: var(--vf-primary-hover);
}

.appointment-secondary {
  color: var(--vf-text);

  background: var(--vf-surface);

  border: 1px solid var(--vf-border);
}

.appointment-secondary:hover {
  background: var(--vf-primary-light);
}

.appointment-primary:disabled {
  cursor: not-allowed;
  opacity: 0.55;
}

.appointment-error,
.appointment-notice {
  padding: 16px;
  margin-bottom: 20px;

  background: var(--vf-surface);
  color: var(--vf-text);

  border: 1px solid var(--vf-border);
  border-radius: 12px;

  font-size: 13px;
  line-height: 1.6;
}

.appointment-error {
  border-left: 4px solid #dc2626;
}

.appointment-notice {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 12px;
}

@media (max-width: 767px) {
  .appointment-content {
    padding: 16px;
  }

  .appointment-section {
    padding: 18px;
  }

  .appointment-intro h2 {
    font-size: 22px;
  }

  .appointment-grid {
    grid-template-columns: minmax(0, 1fr);
    gap: 16px;
  }

  .appointment-selected-pet {
    gap: 12px;
    padding: 12px;
  }

  .appointment-actions {
    flex-direction: column-reverse;
    align-items: stretch;
  }

  .appointment-actions > * {
    width: 100%;
  }
}

/* Padrao de validacao VetFlow */

.appointment-error,
.appointment-field-error {
  background: #fee2e2 !important;
  color: #991b1b !important;

  border: 1px solid #f87171;
  border-radius: 8px;

  font-size: 12px;
  font-weight: 500;
  line-height: 1.6;

  overflow-wrap: anywhere;
}

.appointment-error {
  padding: 14px;
}

.appointment-field-error {
  margin-top: 8px;
  padding: 10px 12px;
}

.appointment-field.appointment-invalid {
  border-color: #dc2626 !important;
}

.appointment-invalid :deep(.pet-select-field),
.appointment-invalid :deep(.combobox-field) {
  border-color: #dc2626 !important;
}

.appointment-field.appointment-invalid:focus {
  outline-color: #f87171;
}

</style>
