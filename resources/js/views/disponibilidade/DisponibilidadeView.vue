<template>
  <div class="disponibilidade-esmeralda flex min-h-screen">
    <AppSidebar />

    <main class="min-w-0 flex-1">
      <AppHeader title="Minha disponibilidade" />

      <div class="p-4 sm:p-6 lg:p-8">
        <div class="mx-auto max-w-5xl space-y-6">

          <!-- Apresentação -->
          <header>
            <p class="text-xs font-semibold uppercase tracking-widest text-emerald-700">
              Disponibilidade profissional
            </p>

            <h2 class="mt-2 text-2xl font-bold text-slate-900">
              Organize seu expediente
            </h2>

            <p class="mt-2 text-sm leading-6 text-slate-500">
              Defina os dias e períodos em que você
              está disponível para realizar atendimentos.
            </p>
          </header>

          <!-- Navegação -->
          <nav
            class="flex flex-wrap gap-6 border-b border-slate-200"
            aria-label="Configurações de disponibilidade"
          >
            <button
              type="button"
              data-cy="disponibilidade-aba-expediente"
              :aria-pressed="abaAtiva === 'expediente'"
              :class="[
                'border-b-2 px-1 pb-3 text-sm font-semibold transition',
                abaAtiva === 'expediente'
                  ? 'border-emerald-600 text-emerald-700'
                  : 'border-transparent text-slate-500 hover:text-emerald-700'
              ]"
              @click="selecionarAba('expediente')"
            >
              Horários semanais
            </button>

            <button
              type="button"
              data-cy="disponibilidade-aba-bloqueios"
              :aria-pressed="abaAtiva === 'bloqueios'"
              :class="[
                'border-b-2 px-1 pb-3 text-sm font-semibold transition',
                abaAtiva === 'bloqueios'
                  ? 'border-emerald-600 text-emerald-700'
                  : 'border-transparent text-slate-500 hover:text-emerald-700'
              ]"
              @click="selecionarAba('bloqueios')"
            >
              Bloqueios
            </button>
          </nav>

          <!-- Aba de expediente semanal -->
          <div
            v-show="abaAtiva === 'expediente'"
            class="space-y-6"
          >

            <!-- Carregamento -->
            <section
              v-if="carregando"
              data-cy="disponibilidade-carregando"
              role="status"
              class="rounded-xl border border-slate-200 bg-white p-8 text-center"
            >
              <div class="mx-auto h-8 w-8 animate-spin rounded-full border-4 border-emerald-100 border-t-emerald-600"></div>

              <p class="mt-4 text-sm text-slate-500">
                Carregando sua disponibilidade...
              </p>
            </section>

            <!-- Erro de carregamento -->
            <section
              v-else-if="erroCarregamento"
              data-cy="disponibilidade-erro-carregamento"
              role="alert"
              class="rounded-xl border border-red-200 bg-red-50 p-5"
            >
              <h3 class="font-semibold text-red-800">
                Não foi possível carregar seus horários
              </h3>

              <p class="mt-2 text-sm text-red-700">
                {{ erroCarregamento }}
              </p>

              <button
                type="button"
                class="mt-4 rounded-lg border border-red-300 bg-white px-4 py-2 text-sm font-semibold text-red-700"
                @click="carregarDisponibilidade"
              >
                Tentar novamente
              </button>
            </section>

            <!-- Formulário -->
            <form
              v-else
              data-cy="disponibilidade-formulario"
              class="space-y-6"
              novalidate
              @submit.prevent="solicitarSalvamento"
            >

              <!-- Situação da disponibilidade -->
              <section
                v-if="!configurada || mostrarAvisos"
                data-cy="disponibilidade-situacao"
                :class="[
                  'rounded-xl border p-4',
                  configurada
                    ? 'border-emerald-200 bg-emerald-50'
                    : 'border-amber-200 bg-amber-50'
                ]"
              >
                <template v-if="!configurada">
                  <h3 class="text-sm font-semibold text-amber-900">
                    Configure sua disponibilidade
                  </h3>

                  <p class="mt-1 text-sm leading-6 text-amber-800">
                    Você ainda não configurou seu expediente.
                    As regras anteriores da Agenda continuam
                    sendo utilizadas até o primeiro salvamento.
                  </p>
                </template>

                <template v-else>
                  <h3 class="text-sm font-semibold text-emerald-800">
                    Disponibilidade configurada
                  </h3>

                  <p class="mt-1 text-sm leading-6 text-emerald-700">
                    Seus novos agendamentos devem respeitar
                    os horários e bloqueios cadastrados.
                  </p>
                </template>
              </section>

              <!-- Fuso horário -->
              <div
                v-if="mostrarAvisos"
                data-cy="disponibilidade-aviso-fuso"
                class="flex items-start gap-3 rounded-xl border border-blue-100 bg-blue-50 p-4"
              >
                <span aria-hidden="true">🌐</span>

                <div>
                  <p class="text-sm font-semibold text-blue-900">
                    Horário de Brasília
                  </p>

                  <p class="mt-1 text-xs leading-5 text-blue-800">
                    Todos os horários são configurados no
                    fuso America/Sao_Paulo, independentemente
                    da localização do seu dispositivo.
                  </p>
                </div>
              </div>

              <!-- Indicadores -->
              <div class="vf-week-stats">
                <article class="vf-week-stat">
                  <span>Dias de atendimento</span>
                  <strong data-cy="disponibilidade-total-dias">
                    {{ totalDiasAtivos }}/7
                  </strong>
                </article>

                <article class="vf-week-stat">
                  <span>Períodos cadastrados</span>
                  <strong data-cy="disponibilidade-total-periodos">
                    {{ totalPeriodos }}
                  </strong>
                </article>

                <article class="vf-week-stat">
                  <span>Duração da consulta</span>
                  <strong>{{ duracao || '—' }} min</strong>
                </article>
              </div>

              <!-- Expediente semanal -->
              <section class="vf-week-card">

                <div class="vf-duration">
                  <div>
                    <label
                      for="duracao-consulta"
                      class="vf-section-title"
                    >
                      Duração da consulta
                    </label>

                    <p class="vf-muted">
                      15 a 240 minutos
                    </p>
                  </div>

                  <input
                    id="duracao-consulta"
                    v-model.number="duracao"
                    data-cy="disponibilidade-duracao"
                    type="number"
                    min="15"
                    max="240"
                    step="1"
                    :disabled="salvando"
                    :aria-invalid="Boolean(erroDuracao)"
                    :class="[
                      'vf-week-input vf-duration-input',
                      { 'vf-input-invalid': erroDuracao }
                    ]"
                    @input="limparMensagens"
                  />
                </div>

                <p
                  v-if="erroDuracao"
                  class="vf-week-error"
                  role="alert"
                >
                  {{ erroDuracao }}
                </p>

                <div class="vf-week-divider"></div>

                <h3 class="vf-section-title">
                  Expediente por dia
                </h3>

                <div
                  class="vf-week-tabs"
                  role="group"
                  aria-label="Selecionar dia da semana"
                >
                  <button
                    v-for="dia in dias"
                    :key="dia.numero"
                    type="button"
                    :data-cy="`disponibilidade-selecionar-${dia.numero}`"
                    :aria-label="`${dia.nome}: ${dia.ativo ? 'Disponível' : 'Fechado'}`"
                    :aria-pressed="diaSelecionado === dia.numero"
                    :class="[
                      'vf-week-tab',
                      {
                        'vf-week-tab-selected':
                          diaSelecionado === dia.numero,

                        'vf-week-tab-error':
                          diaComErro(dia)
                      }
                    ]"
                    @click="diaSelecionado = dia.numero"
                  >
                    <span>{{ dia.nome.slice(0, 3) }}</span>

                    <span
                      aria-hidden="true"
                      :class="[
                        'vf-week-dot',
                        { 'vf-week-dot-active': dia.ativo }
                      ]"
                    ></span>
                  </button>
                </div>

                <div class="vf-week-divider"></div>

                <!-- Editor do dia selecionado -->
                <div
                  v-for="dia in dias"
                  v-show="diaSelecionado === dia.numero"
                  :key="dia.numero"
                  :data-cy="`disponibilidade-dia-${dia.numero}`"
                  class="vf-day-editor"
                >
                  <div class="vf-day-heading">
                    <button
                      type="button"
                      role="switch"
                      :aria-checked="dia.ativo"
                      :aria-label="`Ativar atendimento em ${dia.nome}`"
                      :data-cy="`disponibilidade-ativar-${dia.numero}`"
                      :disabled="salvando"
                      class="vf-day-toggle"
                      @click="alternarDia(dia)"
                    >
                      <span
                        :class="[
                          'vf-day-checkbox',
                          { 'vf-day-checkbox-active': dia.ativo }
                        ]"
                        aria-hidden="true"
                      >
                        {{ dia.ativo ? '✓' : '' }}
                      </span>

                      <span>{{ dia.nome }}</span>
                    </button>

                    <span
                      :class="[
                        'vf-day-status',
                        { 'vf-day-status-active': dia.ativo }
                      ]"
                    >
                      {{ dia.ativo ? 'Disponível' : 'Fechado' }}
                    </span>
                  </div>

                  <div v-if="dia.ativo" class="vf-periods">
                    <div
                      v-for="(periodo, indice) in dia.periodos"
                      :key="periodo.chave"
                      data-cy="disponibilidade-periodo"
                    >
                      <div class="vf-period-row">

                        <label class="vf-period-field">
                          <span>Início</span>

                          <input
                            :id="`inicio-${periodo.chave}`"
                            v-model="periodo.hora_inicio"
                            data-cy="disponibilidade-hora-inicio"
                            type="time"
                            step="60"
                            :disabled="salvando"
                            :aria-invalid="campoPeriodoInvalido(dia, indice, 'inicio')"
                            :class="[
                              'vf-week-input',
                              {
                                'vf-input-invalid':
                                  campoPeriodoInvalido(dia, indice, 'inicio')
                              }
                            ]"
                            @input="limparMensagens"
                          />
                        </label>

                        <label class="vf-period-field">
                          <span>Fim</span>

                          <input
                            :id="`fim-${periodo.chave}`"
                            v-model="periodo.hora_fim"
                            data-cy="disponibilidade-hora-fim"
                            type="time"
                            step="60"
                            :disabled="salvando"
                            :aria-invalid="campoPeriodoInvalido(dia, indice, 'fim')"
                            :class="[
                              'vf-week-input',
                              {
                                'vf-input-invalid':
                                  campoPeriodoInvalido(dia, indice, 'fim')
                              }
                            ]"
                            @input="limparMensagens"
                          />
                        </label>

                        <button
                          type="button"
                          data-cy="disponibilidade-remover-periodo"
                          :aria-label="`Remover período ${indice + 1} de ${dia.nome}`"
                          :disabled="salvando"
                          class="vf-remove-period"
                          @click="removerPeriodo(dia, indice)"
                        >
                          ×
                        </button>

                      </div>

                      <p
                        v-for="mensagem in errosDoPeriodo(dia, indice)"
                        :key="mensagem"
                        class="vf-week-error"
                        role="alert"
                      >
                        {{ mensagem.split(': ')[1] || mensagem }}
                      </p>
                    </div>

                    <button
                      type="button"
                      data-cy="disponibilidade-adicionar-periodo"
                      :disabled="salvando || totalPeriodos >= 42"
                      class="vf-add-period"
                      @click="adicionarPeriodo(dia)"
                    >
                      + Adicionar período
                    </button>
                  </div>

                  <div v-else class="vf-day-empty">
                    Sem atendimento neste dia.
                  </div>

                  <p
                    v-for="mensagem in errosDoDia(dia)"
                    :key="mensagem"
                    class="vf-week-error"
                    role="alert"
                  >
                    {{ mensagem }}
                  </p>
                </div>

                <p
                  data-cy="disponibilidade-fuso-fixo"
                  class="vf-week-timezone"
                >
                  Horário de Brasília (America/Sao_Paulo)
                </p>

                <p class="vf-muted">
                  Máximo de 42 períodos por semana.
                </p>

              </section>

              <!-- Aviso sobre agenda fechada -->
              <div
                v-if="totalDiasAtivos === 0"
                class="rounded-xl border border-amber-200 bg-amber-50 p-4"
              >
                <p class="text-sm font-semibold text-amber-900">
                  Nenhum dia de atendimento selecionado
                </p>

                <p class="mt-1 text-xs leading-5 text-amber-800">
                  Ao salvar esta configuração, a agenda
                  ficará fechada para novos agendamentos.
                </p>
              </div>

              <!-- Erros -->
              <section
                v-if="errosGerais.length"
                data-cy="disponibilidade-erros"
                role="alert"
                class="rounded-xl border border-red-200 bg-red-50 p-4"
              >
                <h3 class="text-sm font-semibold text-red-800">
                  Não foi possível salvar
                </h3>

                <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-red-700">
                  <li
                    v-for="(erro, indice) in errosGerais"
                    :key="indice"
                  >
                    {{ erro }}
                  </li>
                </ul>
              </section>

              <!-- Sucesso -->
              <section
                v-if="mensagemSucesso"
                data-cy="disponibilidade-sucesso"
                role="status"
                class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800"
              >
                {{ mensagemSucesso }}
              </section>

              <!-- Confirmação de fechamento -->
              <section
                v-if="confirmandoFechamento"
                data-cy="disponibilidade-confirmar-fechamento"
                role="group"
                aria-label="Confirmar fechamento da agenda"
                class="rounded-xl border border-amber-300 bg-amber-50 p-5"
              >
                <h3 class="font-semibold text-amber-900">
                  Deseja fechar toda a agenda?
                </h3>

                <p class="mt-2 text-sm leading-6 text-amber-800">
                  Nenhum novo agendamento poderá ser
                  realizado até que você configure
                  novos horários de atendimento.
                </p>

                <div class="mt-4 flex flex-wrap gap-3">
                  <button
                    type="button"
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700"
                    @click="confirmandoFechamento = false"
                  >
                    Voltar
                  </button>

                  <button
                    type="button"
                    data-cy="disponibilidade-confirmar-salvar"
                    class="rounded-lg bg-amber-700 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-800"
                    @click="salvarDisponibilidade"
                  >
                    Confirmar fechamento
                  </button>
                </div>
              </section>

              <!-- Ações -->
              <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-xs text-slate-500">
                  {{
                    possuiAlteracoes
                      ? 'Você possui alterações não salvas.'
                      : 'Nenhuma alteração pendente.'
                  }}
                </p>

                <div class="flex flex-col gap-3 sm:flex-row">
                  <button
                    type="button"
                    data-cy="disponibilidade-restaurar"
                    :disabled="salvando || !possuiAlteracoes"
                    class="rounded-lg border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50"
                    @click="restaurarConfiguracao"
                  >
                    Descartar alterações
                  </button>

                  <button
                    type="submit"
                    data-cy="disponibilidade-salvar"
                    :disabled="
                      salvando ||
                      confirmandoFechamento ||
                      (configurada && !possuiAlteracoes)
                    "
                    class="rounded-lg vf-week-save px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#059669] disabled:cursor-not-allowed disabled:opacity-50"
                  >
                    {{
                      salvando
                        ? 'Salvando...'
                        : 'Salvar disponibilidade'
                    }}
                  </button>
                </div>
              </div>
            </form>
          </div>

          <!-- Aba de bloqueios -->
          <BloqueiosDisponibilidade
            v-if="bloqueiosIniciados"
            v-show="abaAtiva === 'bloqueios'"
          />

        </div>
      </div>
    </main>
  </div>
</template>
<script setup>
import {
  computed,
  onMounted,
  onUnmounted,
  ref
} from 'vue'

import AppSidebar from '../../components/layout/AppSidebar.vue'
import AppHeader from '../../components/layout/AppHeader.vue'
import BloqueiosDisponibilidade from './BloqueiosDisponibilidade.vue'

import {
  disponibilidadeService
} from '../../services/disponibilidadeService'

// Navegação entre as abas
const abaAtiva = ref('expediente')
const bloqueiosIniciados = ref(false)

function selecionarAba(aba) {
  abaAtiva.value = aba

  if (aba === 'bloqueios') {
    bloqueiosIniciados.value = true
  }
}

const DIAS_SEMANA = [
  { numero: 1, nome: 'Segunda-feira' },
  { numero: 2, nome: 'Terça-feira' },
  { numero: 3, nome: 'Quarta-feira' },
  { numero: 4, nome: 'Quinta-feira' },
  { numero: 5, nome: 'Sexta-feira' },
  { numero: 6, nome: 'Sábado' },
  { numero: 0, nome: 'Domingo' }
]

let proximaChave = 0

const dias = ref(criarDiasVazios())

const diaSelecionado = ref(1)

const duracao = ref(30)

const configurada = ref(false)

const carregando = ref(true)
const salvando = ref(false)

const erroCarregamento = ref('')
const erros = ref([])
const mensagemSucesso = ref('')

const confirmandoFechamento = ref(false)

const mostrarAvisos = ref(true)

let temporizadorAvisos = null
let temporizadorSucesso = null

function iniciarTemporizadorSucesso() {
  clearTimeout(temporizadorSucesso)

  temporizadorSucesso = setTimeout(() => {
    mensagemSucesso.value = ''
    temporizadorSucesso = null
  }, 5000)
}

function iniciarTemporizadorAvisos() {
  clearTimeout(temporizadorAvisos)

  mostrarAvisos.value = true

  temporizadorAvisos = setTimeout(() => {
    mostrarAvisos.value = false
  }, 5000)
}

const configuracaoOriginal = ref(null)
const assinaturaOriginal = ref('')

function criarDiasVazios() {
  return DIAS_SEMANA.map(dia => ({
    ...dia,
    ativo: false,
    periodos: []
  }))
}

function criarPeriodo(
  inicio = '08:00',
  fim = '12:00'
) {
  proximaChave++

  return {
    chave: proximaChave,
    hora_inicio: inicio,
    hora_fim: fim
  }
}

// O banco pode retornar HH:mm:ss.
// O formulário e a API utilizam HH:mm.
function normalizarHora(valor) {
  if (typeof valor !== 'string') {
    return ''
  }

  return valor.slice(0, 5)
}

const totalDiasAtivos = computed(() =>
  dias.value.filter(dia => dia.ativo).length
)

const totalPeriodos = computed(() =>
  dias.value.reduce((total, dia) => {
    return total + (
      dia.ativo ? dia.periodos.length : 0
    )
  }, 0)
)

function montarPayload() {
  return {
    duracao_consulta_minutos: Number(duracao.value),

    horarios: dias.value
      .filter(dia => dia.ativo)
      .flatMap(dia =>
        dia.periodos.map(periodo => ({
          dia_semana: dia.numero,
          hora_inicio: periodo.hora_inicio,
          hora_fim: periodo.hora_fim
        }))
      )
  }
}

const possuiAlteracoes = computed(() =>
  JSON.stringify(montarPayload()) !==
  assinaturaOriginal.value
)

function limparMensagens() {
  clearTimeout(temporizadorSucesso)
  temporizadorSucesso = null
  erros.value = []
  mensagemSucesso.value = ''
  confirmandoFechamento.value = false
}

function alternarDia(dia) {
  if (salvando.value) {
    return
  }

  limparMensagens()

  if (dia.ativo) {
    dia.ativo = false
    return
  }

  if (
    totalPeriodos.value +
    Math.max(dia.periodos.length, 1) > 42
  ) {
    erros.value = [
      'O limite é de 42 períodos por semana.'
    ]

    return
  }

  if (!dia.periodos.length) {
    dia.periodos.push(criarPeriodo())
  }

  dia.ativo = true
}

function adicionarPeriodo(dia) {
  if (salvando.value) {
    return
  }

  limparMensagens()

  if (totalPeriodos.value >= 42) {
    erros.value = [
      'O limite é de 42 períodos por semana.'
    ]

    return
  }

  if (!dia.periodos.length) {
    dia.periodos.push(criarPeriodo())
    return
  }

  // Um novo período começa vazio para evitar
  // cadastrar automaticamente horários conflitantes.
  dia.periodos.push(criarPeriodo('', ''))
}

function removerPeriodo(dia, indice) {
  if (salvando.value) {
    return
  }

  limparMensagens()

  dia.periodos.splice(indice, 1)

  if (!dia.periodos.length) {
    dia.ativo = false
  }
}

function aplicarConfiguracao(dados) {
  if (!dados || !Array.isArray(dados.horarios)) {
    throw new Error(
      'A API retornou uma configuração de disponibilidade inválida.'
    )
  }

  const novaDuracao = Number(
    dados.duracao_consulta_minutos ?? 30
  )

  if (
    !Number.isInteger(novaDuracao) ||
    novaDuracao < 15 ||
    novaDuracao > 240
  ) {
    throw new Error(
      'A duração retornada pela API é inválida.'
    )
  }

  const novosDias = criarDiasVazios()

  for (const horario of dados.horarios) {
    const dia = novosDias.find(
      item =>
        item.numero === Number(horario.dia_semana)
    )

    if (!dia) {
      throw new Error(
        'A API retornou um dia da semana inválido.'
      )
    }

    const inicio = normalizarHora(
      horario.hora_inicio
    )

    const fim = normalizarHora(
      horario.hora_fim
    )

    if (
      !horaValida(inicio) ||
      !horaValida(fim) ||
      inicio >= fim
    ) {
      throw new Error(
        'A API retornou um período de atendimento inválido.'
      )
    }

    dia.ativo = true

    dia.periodos.push(
      criarPeriodo(inicio, fim)
    )
  }

  for (const dia of novosDias) {
    dia.periodos.sort(
      (a, b) =>
        a.hora_inicio.localeCompare(b.hora_inicio)
    )
  }

  dias.value = novosDias
  duracao.value = novaDuracao

  configurada.value =
    dados.disponibilidade_configurada === true ||
    dados.disponibilidade_configurada === 1 ||
    dados.disponibilidade_configurada === '1'
}

function guardarConfiguracaoOriginal() {
  configuracaoOriginal.value = JSON.parse(
    JSON.stringify({
      dias: dias.value,
      duracao: duracao.value,
      configurada: configurada.value
    })
  )

  assinaturaOriginal.value = JSON.stringify(
    montarPayload()
  )
}

async function carregarDisponibilidade() {
  if (salvando.value) {
    return
  }

  carregando.value = true
  erroCarregamento.value = ''

  limparMensagens()

  try {
    const dados =
      await disponibilidadeService.consultar()

    aplicarConfiguracao(dados)
    guardarConfiguracaoOriginal()
    diaSelecionado.value = dias.value.find(dia => dia.ativo)?.numero ?? 1

    iniciarTemporizadorAvisos()
  } catch (erro) {
    erroCarregamento.value =
      erro.message ||
      'Não foi possível consultar sua disponibilidade.'
  } finally {
    carregando.value = false
  }
}

function restaurarConfiguracao() {
  if (
    salvando.value ||
    !configuracaoOriginal.value
  ) {
    return
  }

  const original = JSON.parse(
    JSON.stringify(configuracaoOriginal.value)
  )

  dias.value = original.dias
  duracao.value = original.duracao
  configurada.value = original.configurada

  limparMensagens()
}

function horaValida(hora) {
  return (
    typeof hora === 'string' &&
    /^([01]\d|2[0-3]):[0-5]\d$/.test(hora)
  )
}

function converterParaMinutos(hora) {
  const [horas, minutos] = hora
    .split(':')
    .map(Number)

  return horas * 60 + minutos
}

const erroDuracao = computed(() =>
  erros.value.find(mensagem =>
    mensagem.startsWith('A duração da consulta')
  ) || ''
)

function errosDoPeriodo(dia, indice) {
  return erros.value.filter(mensagem =>
    mensagem.startsWith(
      `${dia.nome}, período ${indice + 1}:`
    )
  )
}

function errosDoDia(dia) {
  return erros.value.filter(mensagem =>
    mensagem.startsWith(`${dia.nome}:`)
  )
}

function diaComErro(dia) {
  return erros.value.some(mensagem =>
    mensagem.startsWith(`${dia.nome}:`) ||
    mensagem.startsWith(`${dia.nome},`)
  )
}

function campoPeriodoInvalido(dia, indice, campo) {
  if (!errosDoPeriodo(dia, indice).length) {
    return false
  }

  const periodo = dia.periodos[indice]

  if (
    !horaValida(periodo.hora_inicio) ||
    !horaValida(periodo.hora_fim)
  ) {
    return campo === 'inicio'
      ? !horaValida(periodo.hora_inicio)
      : !horaValida(periodo.hora_fim)
  }

  return campo === 'fim'
}

const errosGerais = computed(() => {
  const errosLocais = new Set()

  if (erroDuracao.value) {
    errosLocais.add(erroDuracao.value)
  }

  for (const dia of dias.value) {
    for (const mensagem of errosDoDia(dia)) {
      errosLocais.add(mensagem)
    }

    if (dia.ativo) {
      dia.periodos.forEach((periodo, indice) => {
        for (const mensagem of errosDoPeriodo(dia, indice)) {
          errosLocais.add(mensagem)
        }
      })
    }
  }

  return erros.value.filter(
    mensagem => !errosLocais.has(mensagem)
  )
})

function selecionarDiaComErro() {
  if (erroDuracao.value) return

  const dia = dias.value.find(diaComErro)

  if (dia) {
    diaSelecionado.value = dia.numero
  }
}

function validarFormulario() {
  const mensagens = []

  const duracaoNumerica = Number(duracao.value)

  const duracaoValida =
    Number.isInteger(duracaoNumerica) &&
    duracaoNumerica >= 15 &&
    duracaoNumerica <= 240

  if (!duracaoValida) {
    mensagens.push(
      'A duração da consulta deve ser um número inteiro entre 15 e 240 minutos.'
    )
  }

  if (totalPeriodos.value > 42) {
    mensagens.push(
      'O limite é de 42 períodos por semana.'
    )
  }

  for (const dia of dias.value) {
    if (!dia.ativo) {
      continue
    }

    if (!dia.periodos.length) {
      mensagens.push(
        `${dia.nome}: adicione pelo menos um período.`
      )

      continue
    }

    const periodosValidos = []

    dia.periodos.forEach((periodo, indice) => {
      const identificacao =
        `${dia.nome}, período ${indice + 1}`

      if (
        !horaValida(periodo.hora_inicio) ||
        !horaValida(periodo.hora_fim)
      ) {
        mensagens.push(
          `${identificacao}: informe horários válidos de início e fim.`
        )

        return
      }

      const inicio = converterParaMinutos(
        periodo.hora_inicio
      )

      const fim = converterParaMinutos(
        periodo.hora_fim
      )

      if (fim <= inicio) {
        mensagens.push(
          `${identificacao}: o horário final deve ser posterior ao inicial.`
        )

        return
      }

      if (
        duracaoValida &&
        fim - inicio < duracaoNumerica
      ) {
        mensagens.push(
          `${identificacao}: o período precisa comportar pelo menos uma consulta de ${duracaoNumerica} minutos.`
        )
      }

      periodosValidos.push({
        inicio,
        fim
      })
    })

    periodosValidos.sort(
      (a, b) => a.inicio - b.inicio
    )

    let maiorFim = -1

    for (const periodo of periodosValidos) {
      if (periodo.inicio < maiorFim) {
        mensagens.push(
          `${dia.nome}: existem períodos de atendimento sobrepostos.`
        )

        break
      }

      maiorFim = Math.max(
        maiorFim,
        periodo.fim
      )
    }
  }

  erros.value = [...new Set(mensagens)]

  selecionarDiaComErro()

  return erros.value.length === 0
}

function solicitarSalvamento() {
  if (salvando.value || carregando.value) {
    return
  }

  limparMensagens()

  if (!validarFormulario()) {
    return
  }

  if (totalDiasAtivos.value === 0) {
    confirmandoFechamento.value = true
    return
  }

  salvarDisponibilidade()
}

async function salvarDisponibilidade() {
  if (salvando.value || carregando.value) {
    return
  }

  confirmandoFechamento.value = false

  mensagemSucesso.value = ''

  if (!validarFormulario()) {
    return
  }

  salvando.value = true

  try {
    const dados =
      await disponibilidadeService.salvarHorarios(
        montarPayload()
      )

    aplicarConfiguracao(dados)
    guardarConfiguracaoOriginal()

    mensagemSucesso.value =
      'Disponibilidade salva com sucesso!'

    iniciarTemporizadorSucesso()
  } catch (erro) {
    const mensagensApi = Object.values(
      erro.errors || {}
    )
      .flat()
      .filter(
        mensagem =>
          typeof mensagem === 'string'
      )

    erros.value = mensagensApi.length
      ? [...new Set(mensagensApi)]
      : [
          erro.message ||
          'Não foi possível salvar sua disponibilidade.'
        ]
  } finally {
    salvando.value = false
  }
}

onMounted(carregarDisponibilidade)

onUnmounted(() => {
  clearTimeout(temporizadorAvisos)
  clearTimeout(temporizadorSucesso)
})
</script>

<style scoped>
.disponibilidade-esmeralda,
.disponibilidade-esmeralda > main {
  min-width: 0;
  background: var(--vf-surface) !important;
  background: color-mix(
    in srgb,
    var(--vf-surface) 96%,
    #000000 4%
  ) !important;
  color: var(--vf-text);
}

.vf-week-stats {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 12px;
}

.vf-week-stat,
.vf-week-card {
  min-width: 0;
  border: 1px solid var(--vf-border);
  background: var(--vf-surface);
  border-radius: 16px;
  box-shadow: var(--vf-shadow-sm);
}

.vf-week-stat {
  display: flex;
  flex-direction: column;
  gap: 8px;
  padding: 18px;
}

.vf-week-stat span {
  color: var(--vf-text-secondary);
  font-size: 12px;
  font-weight: 500;
}

.vf-week-stat strong {
  color: var(--vf-text);
  font-size: 25px;
  font-weight: 700;
}

.vf-week-card {
  padding: 24px;
}

.vf-duration {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
}

.vf-section-title {
  color: var(--vf-text);
  font-size: 15px;
  font-weight: 650;
}

.vf-muted {
  margin-top: 5px;
  font-size: 12px;
  color: var(--vf-text-secondary);
}

.vf-week-input {
  width: 100%;
  min-width: 0;
  min-height: 44px;
  padding: 8px 10px;
  border: 1px solid var(--vf-border);
  border-radius: 9px;
  background: var(--vf-surface);
  color: var(--vf-text);
  font-size: 14px;
  outline: none;
}

.vf-week-input:focus {
  border-color: var(--vf-primary);
  box-shadow: 0 0 0 3px var(--vf-primary-light);
}

.vf-duration-input {
  width: 100px;
  flex-shrink: 0;
}

.vf-week-divider {
  height: 1px;
  margin: 20px 0;
  background: var(--vf-border);
}

.vf-week-tabs {
  display: grid;
  grid-template-columns: repeat(7, minmax(0, 1fr));
  gap: 8px;
  margin-top: 14px;
}

.vf-week-tab {
  display: flex;
  min-width: 0;
  min-height: 64px;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 8px;
  border: 1px solid var(--vf-border);
  border-radius: 12px;
  background: var(--vf-surface);
  color: var(--vf-text);
  font-size: 13px;
  transition: 150ms ease;
}

.vf-week-tab:hover,
.vf-week-tab-selected {
  border-color: var(--vf-primary);
  background: var(--vf-primary-light);
}

.vf-week-tab-selected {
  font-weight: 700;
}

.vf-week-dot {
  width: 6px;
  height: 6px;
  background: #94a3b8;
  border-radius: 50%;
}

.vf-week-dot-active {
  background: #10b981;
}

.vf-week-tab-error {
  border-color: #dc2626 !important;
}

.vf-week-tab-error .vf-week-dot {
  background: #dc2626;
}

.vf-day-heading {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 10px;
}

.vf-day-toggle {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  min-height: 44px;
  color: var(--vf-text);
  font-size: 14px;
  font-weight: 600;
}

.vf-day-checkbox {
  width: 19px;
  height: 19px;
  display: flex;
  align-items: center;
  justify-content: center;
  border: 1px solid var(--vf-border);
  border-radius: 4px;
  background: var(--vf-surface);
}

.vf-day-checkbox-active {
  background: var(--vf-primary);
  border-color: var(--vf-primary);
  color: #ffffff;
}

.vf-day-status {
  padding: 5px 10px;
  border-radius: 999px;
  background: var(--vf-surface);
  color: var(--vf-text-secondary);
  border: 1px solid var(--vf-border);
  font-size: 11px;
}

.vf-day-status-active {
  color: var(--vf-text);
  background: var(--vf-primary-light);
}

.vf-periods {
  display: grid;
  gap: 14px;
  margin-top: 18px;
}

.vf-period-row {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(0, 1fr) 44px;
  align-items: end;
  gap: 10px;
}

.vf-period-field {
  display: grid;
  min-width: 0;
  gap: 6px;
  color: var(--vf-text-secondary);
  font-size: 12px;
  font-weight: 500;
}

.vf-remove-period {
  height: 44px;
  border: 1px solid #fca5a5;
  border-radius: 9px;
  color: #ef4444;
  font-size: 23px;
}

.vf-remove-period:hover {
  background: #fee2e2;
  color: #b91c1c;
}

.vf-add-period {
  justify-self: center;
  min-height: 44px;
  padding: 8px 16px;
  border-radius: 9px;
  background: var(--vf-primary-light);
  color: var(--vf-text);
  font-size: 13px;
  font-weight: 600;
}

.vf-add-period:hover {
  box-shadow: inset 0 0 0 1px var(--vf-primary);
}

.vf-day-empty {
  margin-top: 12px;
  padding: 24px 12px;
  border: 1px dashed var(--vf-border);
  border-radius: 10px;
  color: var(--vf-text-secondary);
  text-align: center;
  font-size: 13px;
}

.vf-week-timezone {
  margin-top: 26px;
  color: var(--vf-text-secondary);
  font-size: 11px;
}

.vf-input-invalid {
  border-color: #dc2626 !important;
  box-shadow: 0 0 0 1px #dc2626;
}

.vf-week-error {
  margin-top: 8px;
  padding: 9px 12px;
  border: 1px solid #fca5a5;
  border-radius: 8px;
  background: #fee2e2 !important;
  color: #b91c1c !important;
  font-size: 12px;
  overflow-wrap: anywhere;
}

.vf-week-save {
  background: var(--vf-primary);
  color: #ffffff;
}

.vf-week-card button:focus-visible {
  outline: 2px solid var(--vf-focus);
  outline-offset: 2px;
}

.vf-week-card button:disabled,
.vf-week-card input:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

@media (max-width: 767px) {
  .vf-week-card {
    padding: 16px;
  }

  .vf-week-stats {
    gap: 8px;
  }

  .vf-week-stat {
    padding: 12px;
  }

  .vf-week-stat span {
    font-size: 11px;
  }

  .vf-week-stat strong {
    font-size: 19px;
  }

  .vf-week-tabs {
    gap: 4px;
  }

  .vf-week-tab {
    min-height: 54px;
    font-size: 11px;
    border-radius: 8px;
  }

  .vf-week-input {
    font-size: 16px;
    padding: 8px 6px;
  }

  .vf-period-row {
    gap: 6px;
  }
}

@media (max-width: 380px) {
  .vf-week-card {
    padding: 12px;
  }

  .vf-week-stats {
    grid-template-columns: 1fr;
  }

  .vf-week-stat {
    flex-direction: row;
    align-items: center;
    justify-content: space-between;
  }

  .vf-period-row {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .vf-remove-period {
    grid-column: 2;
    justify-self: end;
    width: 44px;
  }

  .vf-duration-input {
    width: 80px;
  }
}
</style>
