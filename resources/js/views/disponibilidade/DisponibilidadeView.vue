<template>
  <div class="flex min-h-screen bg-[#F9FAFB]">
    <AppSidebar />

    <main class="min-w-0 flex-1">
      <AppHeader title="Minha disponibilidade" />

      <div class="p-4 sm:p-6 lg:p-8">
        <div class="mx-auto max-w-5xl space-y-6">

          <!-- Apresentação -->
          <header>
            <p class="text-xs font-semibold uppercase tracking-widest text-emerald-700">
              VetFlow · Organização profissional
            </p>

            <h2 class="mt-2 text-2xl font-bold text-slate-900">
              Organize seus horários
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

              <!-- Duração das consultas -->
              <section class="rounded-xl border border-slate-200 bg-white p-5 sm:p-6">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                  <div>
                    <h3 class="font-semibold text-slate-900">
                      Duração padrão da consulta
                    </h3>

                    <p class="mt-1 text-sm leading-6 text-slate-500">
                      Determine quanto tempo será reservado
                      para cada atendimento.
                    </p>
                  </div>

                  <div class="w-full sm:w-44">
                    <label
                      for="duracao-consulta"
                      class="mb-1 block text-xs font-medium text-slate-600"
                    >
                      Duração em minutos
                    </label>

                    <input
                      id="duracao-consulta"
                      v-model.number="duracao"
                      data-cy="disponibilidade-duracao"
                      type="number"
                      min="15"
                      max="240"
                      step="1"
                      :disabled="salvando"
                      class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 disabled:opacity-60"
                      @input="limparMensagens"
                    />

                    <p class="mt-1 text-xs text-slate-500">
                      Entre 15 e 240 minutos.
                    </p>
                  </div>
                </div>
              </section>

              <!-- Resumo -->
              <div class="grid grid-cols-2 gap-3">
                <div class="rounded-xl border border-slate-200 bg-white p-4">
                  <p class="text-xs font-medium text-slate-500">
                    Dias de atendimento
                  </p>

                  <p
                    data-cy="disponibilidade-total-dias"
                    class="mt-2 text-2xl font-bold text-slate-900"
                  >
                    {{ totalDiasAtivos }}/7
                  </p>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-4">
                  <p class="text-xs font-medium text-slate-500">
                    Períodos cadastrados
                  </p>

                  <p
                    data-cy="disponibilidade-total-periodos"
                    class="mt-2 text-2xl font-bold text-emerald-700"
                  >
                    {{ totalPeriodos }}
                  </p>
                </div>
              </div>

              <!-- Horários semanais -->
              <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                <header class="border-b border-slate-200 p-5 sm:p-6">
                  <h3 class="font-semibold text-slate-900">
                    Horários de atendimento
                  </h3>

                  <p class="mt-1 text-sm leading-6 text-slate-500">
                    Ative os dias desejados e adicione
                    um ou mais períodos de atendimento.
                  </p>

                  <p class="mt-2 text-xs text-slate-500">
                    Máximo de 42 períodos por semana.
                  </p>

                  <p
                    data-cy="disponibilidade-fuso-fixo"
                    class="mt-2 flex items-center gap-2 text-xs text-slate-500"
                  >
                    <span aria-hidden="true">🌐</span>
                    Horário de Brasília (America/Sao_Paulo)
                  </p>
                </header>

                <!-- Dias -->
                <div
                  v-for="dia in dias"
                  :key="dia.numero"
                  :data-cy="`disponibilidade-dia-${dia.numero}`"
                  class="border-b border-slate-100 p-4 last:border-b-0 sm:p-6"
                >
                  <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3">

                      <!-- Ativar/desativar dia -->
                      <button
                        type="button"
                        role="switch"
                        :aria-checked="dia.ativo"
                        :aria-label="`Ativar atendimento em ${dia.nome}`"
                        :data-cy="`disponibilidade-ativar-${dia.numero}`"
                        :disabled="salvando"
                        :class="[
                          'relative h-6 w-11 shrink-0 rounded-full transition focus:outline-none focus:ring-2 focus:ring-emerald-400 focus:ring-offset-2 disabled:opacity-60',
                          dia.ativo
                            ? 'bg-emerald-600'
                            : 'bg-slate-300'
                        ]"
                        @click="alternarDia(dia)"
                      >
                        <span
                          :class="[
                            'absolute top-0.5 h-5 w-5 rounded-full bg-white shadow transition-all',
                            dia.ativo
                              ? 'left-[22px]'
                              : 'left-0.5'
                          ]"
                        ></span>
                      </button>

                      <span class="text-sm font-semibold text-slate-900">
                        {{ dia.nome }}
                      </span>
                    </div>

                    <span
                      :class="[
                        'rounded-full px-2.5 py-1 text-xs font-medium',
                        dia.ativo
                          ? 'bg-emerald-50 text-emerald-700'
                          : 'bg-slate-100 text-slate-500'
                      ]"
                    >
                      {{ dia.ativo ? 'Disponível' : 'Fechado' }}
                    </span>
                  </div>

                  <!-- Períodos do dia -->
                  <div
                    v-if="dia.ativo"
                    class="mt-4 space-y-3 sm:pl-14"
                  >
                    <div
                      v-for="(periodo, indice) in dia.periodos"
                      :key="periodo.chave"
                      data-cy="disponibilidade-periodo"
                      class="rounded-lg border border-slate-200 bg-slate-50 p-3"
                    >
                      <div class="flex flex-wrap items-end gap-3">

                        <!-- Hora inicial -->
                        <div class="min-w-0 flex-1 basis-24">
                          <label
                            :for="`inicio-${periodo.chave}`"
                            class="mb-1 block text-xs font-medium text-slate-600"
                          >
                            Início
                          </label>

                          <input
                            :id="`inicio-${periodo.chave}`"
                            v-model="periodo.hora_inicio"
                            data-cy="disponibilidade-hora-inicio"
                            type="time"
                            step="60"
                            :disabled="salvando"
                            class="w-full min-w-0 rounded-lg border border-slate-300 bg-white px-2 py-2 text-sm outline-none focus:border-emerald-500 disabled:opacity-60"
                            @input="limparMensagens"
                          />
                        </div>

                        <!-- Hora final -->
                        <div class="min-w-0 flex-1 basis-24">
                          <label
                            :for="`fim-${periodo.chave}`"
                            class="mb-1 block text-xs font-medium text-slate-600"
                          >
                            Fim
                          </label>

                          <input
                            :id="`fim-${periodo.chave}`"
                            v-model="periodo.hora_fim"
                            data-cy="disponibilidade-hora-fim"
                            type="time"
                            step="60"
                            :disabled="salvando"
                            class="w-full min-w-0 rounded-lg border border-slate-300 bg-white px-2 py-2 text-sm outline-none focus:border-emerald-500 disabled:opacity-60"
                            @input="limparMensagens"
                          />
                        </div>

                        <!-- Remover período -->
                        <button
                          type="button"
                          data-cy="disponibilidade-remover-periodo"
                          :aria-label="`Remover período ${indice + 1} de ${dia.nome}`"
                          :disabled="salvando"
                          class="flex min-h-10 shrink-0 items-center justify-center rounded-lg border border-red-200 bg-white px-3 text-sm text-red-600 hover:bg-red-50 disabled:opacity-50"
                          @click="removerPeriodo(dia, indice)"
                        >
                          Remover
                        </button>
                      </div>
                    </div>

                    <button
                      type="button"
                      data-cy="disponibilidade-adicionar-periodo"
                      :disabled="salvando || totalPeriodos >= 42"
                      class="rounded-lg px-2 py-2 text-sm font-semibold text-emerald-700 hover:bg-emerald-50 disabled:cursor-not-allowed disabled:opacity-50"
                      @click="adicionarPeriodo(dia)"
                    >
                      + Adicionar período
                    </button>
                  </div>

                  <p
                    v-else
                    class="mt-2 text-xs text-slate-400 sm:pl-14"
                  >
                    Sem atendimento neste dia.
                  </p>
                </div>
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
                v-if="erros.length"
                data-cy="disponibilidade-erros"
                role="alert"
                class="rounded-xl border border-red-200 bg-red-50 p-4"
              >
                <h3 class="text-sm font-semibold text-red-800">
                  Não foi possível salvar
                </h3>

                <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-red-700">
                  <li
                    v-for="(erro, indice) in erros"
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
                    class="rounded-lg bg-[#10B981] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#059669] disabled:cursor-not-allowed disabled:opacity-50"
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
})
</script>