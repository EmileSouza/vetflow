<template>
  <div class="flex min-h-screen bg-[#F9FAFB]">
    <AppSidebar />

    <main class="min-w-0 flex-1">
      <AppHeader
        title="Agenda"
        actionLabel="+ Novo agendamento"
        actionRoute="/agenda/novo"
      />

      <div class="p-6">
        <section
          class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"
        >
          <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
              <p class="text-sm text-slate-500">Hoje</p>

              <h2
                data-cy="agenda-hoje"
                class="mt-1 text-2xl font-semibold text-slate-900"
              >
                {{ dataAtual }}
              </h2>
            </div>

            <div class="flex items-center gap-3">
              <span class="text-sm text-slate-500">
                {{ agendamentos.length }}
                {{
                  agendamentos.length === 1
                    ? 'agendamento'
                    : 'agendamentos'
                }}
              </span>

              <button
                type="button"
                :disabled="carregando || salvandoReagendamento"
                class="rounded-lg border border-slate-200 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 disabled:opacity-50"
                @click="carregarAgendamentos"
              >
                Atualizar
              </button>
            </div>
          </div>
        </section>

        <!-- Mensagem de sucesso temporária -->
        <div
          v-if="mensagemSucesso"
          data-cy="agenda-mensagem-sucesso"
          role="status"
          aria-live="polite"
          class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800"
        >
          {{ mensagemSucesso }}
        </div>

        <div
          v-if="erro"
          role="alert"
          class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700"
        >
          <p>{{ erro }}</p>

          <button
            type="button"
            class="mt-2 font-semibold underline"
            @click="carregarAgendamentos"
          >
            Tentar novamente
          </button>
        </div>

        <div
          v-if="carregando"
          role="status"
          class="rounded-xl border border-slate-200 bg-white p-10 text-center text-sm text-slate-500"
        >
          Carregando agendamentos...
        </div>

        <div
          v-else-if="erro"
          class="rounded-xl border border-slate-200 bg-white p-10 text-center text-sm text-slate-500"
        >
          Não foi possível consultar sua agenda.
        </div>

        <div
          v-else-if="agendamentos.length === 0"
          data-cy="agenda-vazia"
          class="rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center"
        >
          <div class="mb-3 text-4xl" aria-hidden="true">
            📅
          </div>

          <h3 class="font-semibold text-slate-900">
            Nenhum agendamento cadastrado
          </h3>

          <p class="mt-2 text-sm text-slate-500">
            Os atendimentos cadastrados na sua conta
            aparecerão aqui.
          </p>

          <RouterLink
            to="/agenda/novo"
            class="mt-5 inline-block rounded-lg bg-emerald-600 px-5 py-3 text-sm font-semibold text-white hover:bg-emerald-700"
          >
            + Criar agendamento
          </RouterLink>
        </div>

        <!-- Lista de agendamentos -->
        <div v-else class="space-y-4">
          <article
            v-for="agendamento in agendamentos"
            :key="agendamento.id"
            data-cy="agenda-item"
            class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm"
          >
            <div class="flex flex-wrap items-center justify-between gap-4">
              <div class="flex items-center gap-4">
                <div
                  class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-sm font-semibold text-slate-700"
                >
                  {{ formatarHora(agendamento.data_hora).slice(0, 2) }}
                </div>

                <div>
                  <p class="text-xs text-slate-500">
                    {{ formatarData(agendamento.data_hora) }}
                  </p>

                  <p class="mt-1 text-lg font-semibold text-slate-900">
                    {{ formatarHora(agendamento.data_hora) }}
                  </p>

                  <p class="mt-1 font-medium text-slate-900">
                    {{
                      agendamento.pet?.nome ||
                      'Pet não informado'
                    }}
                  </p>

                  <p class="text-sm text-slate-500">
                    Tutor:
                    {{
                      agendamento.pet?.tutor?.nome ||
                      'Não informado'
                    }}
                  </p>
                </div>
              </div>

              <div class="flex flex-wrap items-center gap-3">
                <span
                  class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-medium text-emerald-800"
                >
                  {{ agendamento.tipo || 'Consulta' }}
                </span>

                <span
                  class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-700"
                >
                  {{ nomeStatus(agendamento.status) }}
                </span>

                <!-- Atendimento ainda aberto -->
                <button
                  v-if="podeReagendar(agendamento)"
                  type="button"
                  data-cy="agenda-iniciar-atendimento"
                  :disabled="salvandoReagendamento"
                  class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-50"
                  @click="abrirAtendimento(agendamento.id)"
                >
                  Iniciar atendimento
                </button>

                <!-- Consulta concluída -->
                <button
                  v-if="agendamentoConcluido(agendamento)"
                  type="button"
                  data-cy="agenda-ver-prontuario"
                  class="rounded-lg border border-blue-300 px-4 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-50"
                  @click="abrirAtendimento(agendamento.id)"
                >
                  Ver prontuário
                </button>

                <button
                  v-if="podeReagendar(agendamento)"
                  type="button"
                  data-cy="agenda-reagendar"
                  :disabled="salvandoReagendamento"
                  class="rounded-lg border border-emerald-300 px-4 py-2 text-sm font-medium text-emerald-800 hover:bg-emerald-50 disabled:opacity-50"
                  @click="abrirReagendamento(agendamento)"
                >
                  {{
                    reagendamentoId === agendamento.id
                      ? 'Fechar reagendamento'
                      : 'Reagendar'
                  }}
                </button>

                <button
                  type="button"
                  data-cy="agenda-ver"
                  class="rounded-lg border border-slate-200 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                  @click="alternarDetalhes(agendamento.id)"
                >
                  {{
                    detalhesId === agendamento.id
                      ? 'Ocultar'
                      : 'Ver'
                  }}
                </button>
              </div>
            </div>

            <!-- Formulário de reagendamento -->
            <form
              v-if="reagendamentoId === agendamento.id"
              data-cy="agenda-form-reagendar"
              class="mt-4 space-y-4 rounded-xl border border-emerald-200 bg-emerald-50/50 p-4"
              @submit.prevent="salvarReagendamento(agendamento)"
            >
              <h4 class="font-semibold text-slate-900">
                Reagendar atendimento
              </h4>

              <p class="text-sm text-slate-600">
                Horário atual:
                {{ formatarData(agendamento.data_hora) }}
                às
                {{ formatarHora(agendamento.data_hora) }}
              </p>

              <div class="grid gap-4 md:grid-cols-2">
                <label class="block text-sm font-medium text-slate-700">
                  Nova data *

                  <input
                    v-model="formReagendamento.data"
                    data-cy="reagendar-data"
                    type="date"
                    required
                    class="mt-2 block w-full rounded-lg border border-slate-300 bg-white p-3"
                  />
                </label>

                <label class="block text-sm font-medium text-slate-700">
                  Novo horário *

                  <input
                    v-model="formReagendamento.hora"
                    data-cy="reagendar-hora"
                    type="time"
                    required
                    class="mt-2 block w-full rounded-lg border border-slate-300 bg-white p-3"
                  />
                </label>
              </div>

              <label class="block text-sm font-medium text-slate-700">
                Motivo do reagendamento *

                <textarea
                  v-model.trim="formReagendamento.motivo"
                  data-cy="reagendar-motivo"
                  required
                  minlength="3"
                  maxlength="500"
                  rows="3"
                  placeholder="Ex.: Tutor solicitou mudança de horário"
                  class="mt-2 block w-full rounded-lg border border-slate-300 bg-white p-3"
                />
              </label>

              <p
                v-if="erroReagendamento"
                role="alert"
                class="text-sm text-red-700"
              >
                {{ erroReagendamento }}
              </p>

              <div class="flex flex-wrap justify-end gap-3">
                <button
                  type="button"
                  :disabled="salvandoReagendamento"
                  class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 disabled:opacity-50"
                  @click="fecharReagendamento"
                >
                  Cancelar
                </button>

                <button
                  type="submit"
                  data-cy="reagendar-salvar"
                  :disabled="salvandoReagendamento"
                  class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700 disabled:opacity-50"
                >
                  {{
                    salvandoReagendamento
                      ? 'Salvando...'
                      : 'Confirmar reagendamento'
                  }}
                </button>
              </div>
            </form>

            <!-- Detalhes do agendamento -->
            <div
              v-if="detalhesId === agendamento.id"
              class="mt-4 border-t border-slate-100 pt-4"
            >
              <h4 class="font-semibold text-slate-900">
                Detalhes do agendamento
              </h4>

              <div class="mt-3 space-y-2 text-sm text-slate-600">
                <p>
                  <strong>Tipo:</strong>
                  {{ agendamento.tipo || 'Consulta' }}
                </p>

                <p>
                  <strong>Status:</strong>
                  {{ nomeStatus(agendamento.status) }}
                </p>

                <p>
                  <strong>Data:</strong>
                  {{ formatarData(agendamento.data_hora) }}
                </p>

                <p>
                  <strong>Horário:</strong>
                  {{ formatarHora(agendamento.data_hora) }}
                </p>

                <!--
                  IMPORTANTE:
                  Observação administrativa da Agenda.
                  Não representa a observação clínica.
                -->
                <p
                  data-cy="agenda-observacao-agendamento"
                  class="whitespace-pre-line"
                >
                  <strong>Observação do agendamento:</strong>
                  {{
                    agendamento.observacao ||
                    'Nenhuma observação informada no agendamento.'
                  }}
                </p>
              </div>

              <!-- Indicação para consulta de dados clínicos -->
              <div
                v-if="agendamentoConcluido(agendamento)"
                data-cy="agenda-orientacao-prontuario"
                class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-blue-100 bg-blue-50 px-4 py-3"
              >
                <div>
                  <p class="text-sm font-semibold text-blue-900">
                    Informações clínicas
                  </p>

                  <p class="mt-1 text-xs leading-5 text-blue-800">
                    Observações do exame, peso, temperatura
                    e orientações são consultados no prontuário,
                    quando houver registro.
                  </p>
                </div>

                <button
                  type="button"
                  class="rounded-lg border border-blue-200 bg-white px-4 py-2 text-sm font-semibold text-blue-800 hover:bg-blue-100"
                  @click="abrirAtendimento(agendamento.id)"
                >
                  Abrir prontuário
                </button>
              </div>

              <!-- Histórico de reagendamentos -->
              <section
                data-cy="agenda-historico"
                class="mt-5 border-t border-slate-200 pt-4"
              >
                <h5 class="font-semibold text-slate-900">
                  Histórico de reagendamentos
                </h5>

                <p
                  v-if="carregandoHistorico"
                  class="mt-3 text-sm text-slate-500"
                >
                  Carregando histórico...
                </p>

                <div
                  v-else-if="erroHistorico"
                  role="alert"
                  class="mt-3 text-sm text-red-700"
                >
                  <p>{{ erroHistorico }}</p>

                  <button
                    type="button"
                    class="mt-2 font-semibold underline"
                    @click="carregarHistorico(agendamento.id)"
                  >
                    Tentar novamente
                  </button>
                </div>

                <p
                  v-else-if="historico.length === 0"
                  data-cy="agenda-historico-vazio"
                  class="mt-3 text-sm text-slate-500"
                >
                  Nenhuma remarcação registrada para esta consulta.
                </p>

                <ol
                  v-else
                  data-cy="agenda-historico-lista"
                  class="mt-3 space-y-3"
                >
                  <li
                    v-for="registro in historico"
                    :key="registro.id"
                    data-cy="agenda-historico-item"
                    class="rounded-xl border border-slate-200 bg-slate-50 p-3"
                  >
                    <p class="font-medium text-slate-900">
                      {{ formatarData(registro.data_hora_anterior) }}
                      às
                      {{ formatarHora(registro.data_hora_anterior) }}
                      →
                      {{ formatarData(registro.data_hora_nova) }}
                      às
                      {{ formatarHora(registro.data_hora_nova) }}
                    </p>

                    <p class="mt-2 whitespace-pre-line">
                      <strong>Motivo:</strong>
                      {{ registro.motivo }}
                    </p>

                    <p class="mt-1">
                      <strong>Responsável:</strong>
                      {{ registro.veterinario_nome }}
                    </p>

                    <p class="mt-1 text-xs text-slate-500">
                      Registrado em
                      {{ formatarData(registro.created_at) }}
                      às
                      {{ formatarHora(registro.created_at) }}
                    </p>
                  </li>
                </ol>
              </section>
            </div>
          </article>
        </div>
      </div>
    </main>
  </div>
</template>

<script setup>
import {
  computed,
  onBeforeUnmount,
  onMounted,
  reactive,
  ref
} from 'vue'

import { useRouter } from 'vue-router'

import AppSidebar from '../../components/layout/AppSidebar.vue'
import AppHeader from '../../components/layout/AppHeader.vue'
import { profissionalApi } from '../../services/profissionalApi'

import {
  FUSO_HORARIO_AGENDA,
  interpretarDataApi,
  partesDataHora,
  formatarData as formatarDataAgenda,
  formatarHora as formatarHoraAgenda,
  montarDataHoraLocal,
  horarioFuturo
} from '../../utils/fusoHorarioAgenda.js'

const router = useRouter()

const agendamentos = ref([])
const carregando = ref(true)
const erro = ref('')

const detalhesId = ref(null)
const mensagemSucesso = ref('')

const reagendamentoId = ref(null)
const salvandoReagendamento = ref(false)
const erroReagendamento = ref('')

const formReagendamento = reactive({
  data: '',
  hora: '',
  motivo: ''
})

const historico = ref([])
const carregandoHistorico = ref(false)
const erroHistorico = ref('')

let versaoConsultaHistorico = 0
let temporizadorSucesso = null
let temporizadorDataAtual = null

// Mantem a data do cabecalho atualizada,
// inclusive quando a tela permanece aberta.
const agora = ref(new Date())

const formatadorCabecalho = new Intl.DateTimeFormat(
  'pt-BR',
  {
    timeZone: FUSO_HORARIO_AGENDA,
    day: 'numeric',
    month: 'long'
  }
)

const dataAtual = computed(() => {
  return formatadorCabecalho.format(agora.value)
})

function limparMensagemSucesso() {
  if (temporizadorSucesso !== null) {
    clearTimeout(temporizadorSucesso)
    temporizadorSucesso = null
  }

  mensagemSucesso.value = ''
}

function mostrarMensagemSucesso(mensagem) {
  limparMensagemSucesso()

  mensagemSucesso.value = mensagem

  temporizadorSucesso = setTimeout(() => {
    mensagemSucesso.value = ''
    temporizadorSucesso = null
  }, 5000)
}

onBeforeUnmount(() => {
  limparMensagemSucesso()

  versaoConsultaHistorico++

  if (temporizadorDataAtual !== null) {
    clearInterval(temporizadorDataAtual)
    temporizadorDataAtual = null
  }
})

// Preserva as mensagens alternativas
// utilizadas pelo template original.
function formatarData(valor) {
  const resultado = formatarDataAgenda(valor)

  return resultado === '—'
    ? 'Data não informada'
    : resultado
}

function formatarHora(valor) {
  const resultado = formatarHoraAgenda(valor)

  return resultado === '—'
    ? '--:--'
    : resultado
}

// Ordena os agendamentos pelo instante real,
// independentemente do formato ISO recebido.
function compararAgendamentos(a, b) {
  const dataA = interpretarDataApi(a.data_hora)
  const dataB = interpretarDataApi(b.data_hora)

  // Datas invalidas ficam no final da listagem.
  if (!dataA && !dataB) return 0
  if (!dataA) return 1
  if (!dataB) return -1

  return dataA.getTime() - dataB.getTime()
}

function nomeStatus(status) {
  const nomes = {
    pendente: 'Pendente',
    confirmado: 'Confirmado',
    concluído: 'Concluído',
    concluido: 'Concluído',
    cancelado: 'Cancelado'
  }

  return nomes[status] || status || 'Não informado'
}

function podeReagendar(agendamento) {
  return ['pendente', 'confirmado'].includes(
    agendamento.status
  )
}

function agendamentoConcluido(agendamento) {
  return ['concluido', 'concluído'].includes(
    agendamento.status
  )
}

function abrirAtendimento(id) {
  router.push({
    path: '/prontuarios',
    query: {
      agendamento_id: String(id)
    }
  })
}

function alternarDetalhes(id) {
  if (detalhesId.value === id) {
    detalhesId.value = null
    versaoConsultaHistorico++
    return
  }

  detalhesId.value = id
  carregarHistorico(id)
}

async function carregarHistorico(id) {
  const minhaVersao = ++versaoConsultaHistorico

  historico.value = []
  erroHistorico.value = ''
  carregandoHistorico.value = true

  try {
    const resultado = await profissionalApi(
      `agendamentos/${id}/remarcacoes`
    )

    if (
      minhaVersao !== versaoConsultaHistorico ||
      detalhesId.value !== id
    ) {
      return
    }

    if (!Array.isArray(resultado?.data)) {
      throw new Error(
        'O histórico retornado pela API é inválido.'
      )
    }

    historico.value = resultado.data
  } catch (error) {
    if (
      minhaVersao !== versaoConsultaHistorico ||
      detalhesId.value !== id
    ) {
      return
    }

    erroHistorico.value =
      error?.message ||
      'Não foi possível carregar o histórico.'
  } finally {
    if (
      minhaVersao === versaoConsultaHistorico &&
      detalhesId.value === id
    ) {
      carregandoHistorico.value = false
    }
  }
}

function fecharReagendamento() {
  if (salvandoReagendamento.value) return

  reagendamentoId.value = null
  erroReagendamento.value = ''

  Object.assign(formReagendamento, {
    data: '',
    hora: '',
    motivo: ''
  })
}

function abrirReagendamento(agendamento) {
  if (salvandoReagendamento.value) return

  if (reagendamentoId.value === agendamento.id) {
    fecharReagendamento()
    return
  }

  // Converte a data UTC da API para
  // o horario brasileiro antes de preencher.
  const partes = partesDataHora(
    agendamento.data_hora
  )

  if (!partes) {
    erro.value =
      'Não foi possível identificar a data deste agendamento.'

    return
  }

  limparMensagemSucesso()

  erroReagendamento.value = ''
  reagendamentoId.value = agendamento.id

  Object.assign(formReagendamento, {
    data: partes.data,
    hora: partes.horario,
    motivo: ''
  })
}

async function salvarReagendamento(agendamento) {
  if (salvandoReagendamento.value) return

  erroReagendamento.value = ''

  const motivo = formReagendamento.motivo.trim()

  // Monta a data local sem depender
  // do fuso horario do navegador.
  const dataHora = montarDataHoraLocal(
    formReagendamento.data,
    formReagendamento.hora
  )

  // Valida a data e compara com
  // o horario atual brasileiro.
  if (
    !dataHora ||
    !horarioFuturo(
      formReagendamento.data,
      formReagendamento.hora
    )
  ) {
    erroReagendamento.value =
      'Informe uma data e um horário futuros válidos.'

    return
  }

  if (motivo.length < 3 || motivo.length > 500) {
    erroReagendamento.value =
      'Informe um motivo de 3 a 500 caracteres.'

    return
  }

  salvandoReagendamento.value = true

  try {
    await profissionalApi(
      `agendamentos/${agendamento.id}`,
      {
        method: 'PATCH',
        body: {
          data_hora: dataHora,
          motivo_remarcacao: motivo
        }
      }
    )

    reagendamentoId.value = null
    erroReagendamento.value = ''

    Object.assign(formReagendamento, {
      data: '',
      hora: '',
      motivo: ''
    })

    await carregarAgendamentos()

    if (!erro.value) {
      mostrarMensagemSucesso(
        'Consulta reagendada com sucesso.'
      )
    }
  } catch (error) {
    erroReagendamento.value =
      error?.message ||
      'Não foi possível reagendar a consulta.'
  } finally {
    salvandoReagendamento.value = false
  }
}

async function carregarAgendamentos() {
  carregando.value = true
  erro.value = ''
  detalhesId.value = null

  versaoConsultaHistorico++

  try {
    const resultado = await profissionalApi(
      'agendamentos'
    )

    if (!Array.isArray(resultado?.data)) {
      throw new Error(
        'A API retornou uma listagem de agendamentos inválida.'
      )
    }

    agendamentos.value = [
      ...resultado.data
    ].sort(compararAgendamentos)

  } catch (error) {
    agendamentos.value = []

    erro.value =
      error?.message ||
      'Não foi possível carregar a agenda.'
  } finally {
    carregando.value = false
  }
}

onMounted(() => {
  agora.value = new Date()

  // Atualiza o cabecalho a cada minuto.
  temporizadorDataAtual = setInterval(() => {
    agora.value = new Date()
  }, 60000)

  carregarAgendamentos()
})
</script>
