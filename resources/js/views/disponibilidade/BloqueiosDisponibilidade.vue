<template>
  <div class="vf-block-page space-y-6" data-cy="bloqueios-pagina">

    <!-- Apresentação -->
    <section
      class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6"
    >
      <h2 class="text-xl font-semibold text-slate-900">
        Bloqueios de agenda
      </h2>

      <p class="mt-2 text-sm leading-6 text-slate-500">
        Configure folgas, férias, feriados e compromissos
        que impedem novos agendamentos.
      </p>

      <p class="mt-3 text-xs text-slate-500">
        🌐 Horário de Brasília (America/Sao_Paulo)
      </p>
    </section>

    <!-- Indicadores -->
    <div class="vf-block-stats">
      <article class="vf-block-stat">
        <span class="vf-block-icon">
          <AppIcon name="calendar" :size="22" />
        </span>

        <div>
          <p>Bloqueios cadastrados</p>

          <strong>
            {{ carregando || erroLista ? '—' : bloqueios.length }}
          </strong>
        </div>
      </article>

      <article class="vf-block-stat">
        <span class="vf-block-icon">
          <AppIcon name="clock" :size="22" />
        </span>

        <div>
          <p>Programados</p>

          <strong data-cy="bloqueios-total-programados">
            {{ carregando || erroLista ? '—' : totalProgramados }}
          </strong>
        </div>
      </article>

      <article class="vf-block-stat">
        <span class="vf-block-icon">
          <AppIcon name="calendar" :size="22" />
        </span>

        <div>
          <p>Em andamento</p>

          <strong data-cy="bloqueios-total-em-andamento">
            {{ carregando || erroLista ? '—' : totalEmAndamento }}
          </strong>
        </div>
      </article>
    </div>

    <!-- Mensagem de sucesso -->
    <div
      v-if="mensagemSucesso"
      role="status"
      data-cy="bloqueios-sucesso"
      class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800"
    >
      {{ mensagemSucesso }}
    </div>

    <!-- Cadastro -->
    <section
      class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6"
    >
      <h3 class="text-lg font-semibold text-slate-900">
        Novo bloqueio
      </h3>

      <form
        class="mt-5 space-y-5"
        data-cy="bloqueios-formulario"
        novalidate
        @input="limparErros"
        @submit.prevent="salvarBloqueio"
      >

        <!-- Erros do formulário -->
        <div
          v-if="erroFormulario"
          role="alert"
          data-cy="bloqueios-erro-formulario"
          class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700"
        >
          {{ erroFormulario }}
        </div>

        <!-- Modalidade -->
        <fieldset>
          <legend class="mb-3 text-sm font-medium text-slate-700">
            Tipo de bloqueio
          </legend>

          <div class="grid gap-3 sm:grid-cols-3">
            <button
              v-for="tipo in tiposBloqueio"
              :key="tipo.valor"
              type="button"
              :disabled="ocupado"
              :data-cy="`bloqueios-tipo-${tipo.valor}`"
              :aria-pressed="form.tipo === tipo.valor"
              :class="[
                'vf-block-type rounded-xl border p-4 text-left transition',
                form.tipo === tipo.valor
                  ? 'border-emerald-500 bg-emerald-50'
                  : 'border-slate-200 hover:bg-slate-50'
              ]"
              @click="selecionarTipo(tipo.valor)"
            >
              <span class="vf-block-icon">
                <AppIcon :name="tipo.icone" :size="22" />
              </span>

              <span class="mt-2 block text-sm font-semibold text-slate-900">
                {{ tipo.nome }}
              </span>

              <span class="mt-1 block text-xs text-slate-500">
                {{ tipo.descricao }}
              </span>
            </button>
          </div>
        </fieldset>

        <!-- Datas e horários -->
        <fieldset
          :disabled="ocupado"
          class="grid gap-4 sm:grid-cols-2"
        >
          <label :class="[
            'text-sm font-medium text-slate-700',
            { 'sm:col-span-2': form.tipo !== 'periodo' }
          ]">
            {{ form.tipo === 'periodo' ? 'Data inicial' : 'Data do bloqueio' }}

            <input
              v-model="form.dataInicio"
              type="date"
              required
              data-cy="bloqueios-data-inicio"
              :aria-invalid="Boolean(errosCampos.dataInicio)"
              :class="[
                classeCampo,
                { 'vf-block-invalid': errosCampos.dataInicio }
              ]"
            />

            <span
              v-if="errosCampos.dataInicio"
              class="vf-block-error"
              role="alert"
            >
              {{ errosCampos.dataInicio }}
            </span>
          </label>

          <label
            v-if="form.tipo === 'periodo'"
            class="text-sm font-medium text-slate-700"
          >
            Data final

            <input
              v-model="form.dataFim"
              type="date"
              required
              :min="form.dataInicio || undefined"
              data-cy="bloqueios-data-fim"
              :aria-invalid="Boolean(errosCampos.dataFim)"
              :class="[
                classeCampo,
                { 'vf-block-invalid': errosCampos.dataFim }
              ]"
            />

            <span
              v-if="errosCampos.dataFim"
              class="vf-block-error"
              role="alert"
            >
              {{ errosCampos.dataFim }}
            </span>
          </label>

          <template v-if="form.tipo === 'horario'">
            <label class="text-sm font-medium text-slate-700">
              Horário inicial

              <input
                v-model="form.horaInicio"
                type="time"
                required
                data-cy="bloqueios-hora-inicio"
                :aria-invalid="Boolean(errosCampos.horaInicio)"
                :class="[
                  classeCampo,
                  { 'vf-block-invalid': errosCampos.horaInicio }
                ]"
              />

              <span
                v-if="errosCampos.horaInicio"
                class="vf-block-error"
                role="alert"
              >
                {{ errosCampos.horaInicio }}
              </span>
            </label>

            <label class="text-sm font-medium text-slate-700">
              Horário final

              <input
                v-model="form.horaFim"
                type="time"
                required
                data-cy="bloqueios-hora-fim"
                :aria-invalid="Boolean(errosCampos.horaFim)"
                :class="[
                  classeCampo,
                  { 'vf-block-invalid': errosCampos.horaFim }
                ]"
              />

              <span
                v-if="errosCampos.horaFim"
                class="vf-block-error"
                role="alert"
              >
                {{ errosCampos.horaFim }}
              </span>
            </label>
          </template>
        </fieldset>

        <p
          v-if="errosCampos.periodo"
          data-cy="bloqueios-erro-periodo"
          class="vf-block-error"
          role="alert"
        >
          {{ errosCampos.periodo }}
        </p>

        <p class="vf-block-info">
          {{
            form.tipo === 'horario'
              ? 'Somente o intervalo de horário informado será bloqueado.'
              : form.tipo === 'dia'
                ? 'O expediente do dia selecionado ficará indisponível.'
                : 'Todos os dias selecionados serão bloqueados, incluindo a data final.'
          }}
        </p>

        <!-- Motivo -->
        <label class="block text-sm font-medium text-slate-700">
          Motivo (opcional)

          <textarea
            v-model="form.motivo"
            :disabled="ocupado"
            maxlength="255"
            rows="3"
            data-cy="bloqueios-motivo"
            :aria-invalid="Boolean(errosCampos.motivo)"
            :class="[
              classeCampo,
              { 'vf-block-invalid': errosCampos.motivo }
            ]"
            placeholder="Ex.: Férias, feriado ou compromisso pessoal"
          ></textarea>

          <span
            v-if="errosCampos.motivo"
            class="vf-block-error"
            role="alert"
          >
            {{ errosCampos.motivo }}
          </span>

          <span class="mt-1 block text-right text-xs text-slate-400">
            {{ form.motivo.length }}/255
          </span>
        </label>

        <!-- Ações -->
        <div class="flex flex-wrap justify-end gap-3 border-t border-slate-100 pt-5">
          <button
            type="button"
            :disabled="ocupado"
            data-cy="bloqueios-limpar"
            class="rounded-lg border border-slate-200 px-5 py-3 text-sm font-semibold text-slate-600 disabled:opacity-50"
            @click="limparFormulario"
          >
            Limpar
          </button>

          <button
            type="submit"
            :disabled="ocupado || !!erroLista"
            data-cy="bloqueios-salvar"
            class="rounded-lg bg-emerald-600 px-5 py-3 text-sm font-semibold text-white hover:bg-emerald-700 disabled:opacity-50"
          >
            {{ salvando ? 'Salvando...' : 'Cadastrar bloqueio' }}
          </button>
        </div>
      </form>
    </section>

    <!-- Listagem -->
    <section
      class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6"
    >
      <div class="flex flex-wrap items-center justify-between gap-3">
        <h3 class="text-lg font-semibold text-slate-900">
          Bloqueios cadastrados
        </h3>

        <span
          v-if="!carregando && !erroLista"
          data-cy="bloqueios-total"
          class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600"
        >
          {{ bloqueios.length }} bloqueio(s)
        </span>
      </div>

      <p
        v-if="carregando"
        role="status"
        data-cy="bloqueios-carregando"
        class="py-8 text-center text-sm text-slate-500"
      >
        Carregando bloqueios...
      </p>

      <div
        v-else-if="erroLista"
        role="alert"
        data-cy="bloqueios-erro-lista"
        class="mt-4 rounded-xl border border-red-200 bg-red-50 p-4"
      >
        <p class="text-sm text-red-700">
          {{ erroLista }}
        </p>

        <button
          type="button"
          :disabled="ocupado"
          class="mt-3 rounded-lg border border-red-200 px-4 py-2 text-sm font-semibold text-red-700"
          @click="carregarBloqueios"
        >
          Tentar novamente
        </button>
      </div>

      <div
        v-else-if="!bloqueios.length"
        data-cy="bloqueios-vazio"
        class="mt-5 rounded-xl border border-dashed border-slate-200 bg-slate-50 p-8 text-center"
      >
        <span class="text-3xl">📅</span>

        <p class="mt-3 font-medium text-slate-700">
          Nenhum bloqueio cadastrado
        </p>

        <p class="mt-1 text-sm text-slate-500">
          Seus períodos de indisponibilidade aparecerão aqui.
        </p>
      </div>

      <div v-else class="mt-5 space-y-3">

        <div
          v-if="erroExclusao"
          role="alert"
          data-cy="bloqueios-erro-exclusao"
          class="rounded-lg bg-red-50 p-3 text-sm text-red-700"
        >
          {{ erroExclusao }}
        </div>

        <article
          v-for="bloqueio in bloqueios"
          :key="bloqueio.id"
          data-cy="bloqueios-item"
          class="rounded-xl border border-slate-200 p-4"
        >
          <div class="vf-block-item">
            <div class="vf-block-icon vf-block-item-icon">
              <AppIcon
                :name="tipoDoBloqueio(bloqueio) === 'Por horário' ? 'clock' : 'calendar'"
                :size="24"
              />
            </div>

            <div class="min-w-0 flex-1">
              <p class="break-words font-semibold text-slate-900">
                {{ bloqueio.motivo || 'Período indisponível' }}
              </p>

              <p class="vf-block-label">
                {{ tipoDoBloqueio(bloqueio) }}
              </p>

              <p
                data-cy="bloqueios-periodo-descricao"
                class="mt-1 break-words text-sm text-slate-500"
              >
                {{ descreverBloqueio(bloqueio) }}
              </p>
            </div>

            <span :class="[
              'vf-block-status',
              classeStatusBloqueio(bloqueio)
            ]">
              {{ statusBloqueio(bloqueio) }}
            </span>

            <button
              type="button"
              :disabled="ocupado"
              data-cy="bloqueios-excluir"
              class="rounded-lg border border-red-200 px-3 py-2 text-sm font-semibold text-red-600 hover:bg-red-50 disabled:opacity-50"
              @click="solicitarExclusao(bloqueio.id)"
            >
              Excluir
            </button>
          </div>

          <!-- Confirmação de exclusão -->
          <div
            v-if="confirmandoId === bloqueio.id"
            data-cy="bloqueios-confirmacao"
            class="mt-4 rounded-xl border border-red-200 bg-red-50 p-4"
          >
            <p class="font-semibold text-red-800">
              Confirmar exclusão?
            </p>

            <p class="mt-1 text-sm text-red-700">
              A remoção deste bloqueio permitirá novos
              agendamentos no período, respeitando as
              demais regras da agenda.
            </p>

            <div class="mt-4 flex flex-wrap justify-end gap-2">
              <button
                type="button"
                :disabled="ocupado"
                data-cy="bloqueios-cancelar-exclusao"
                class="rounded-lg border border-red-200 bg-white px-4 py-2 text-sm font-semibold text-red-700"
                @click="cancelarExclusao"
              >
                Cancelar
              </button>

              <button
                type="button"
                :disabled="ocupado"
                data-cy="bloqueios-confirmar-exclusao"
                class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50"
                @click="excluirBloqueio(bloqueio.id)"
              >
                {{ excluindoId === bloqueio.id ? 'Excluindo...' : 'Confirmar exclusão' }}
              </button>
            </div>
          </div>
        </article>
      </div>
    </section>
  </div>
</template>
<script setup>
import {
  computed,
  onMounted,
  onUnmounted,
  reactive,
  ref
} from 'vue'

import AppIcon from '../../components/common/AppIcon.vue'
import { disponibilidadeService } from '../../services/disponibilidadeService'

import {
  montarDataHoraLocal,
  formatarDataCalendario,
  partesDataHora
} from '../../utils/fusoHorarioAgenda.js'

const classeCampo =
  'mt-2 block w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm outline-none focus:border-emerald-500 disabled:opacity-60'

const tiposBloqueio = [
  {
    valor: 'horario',
    nome: 'Por horário',
    icone: 'clock',
    descricao: 'Um intervalo específico'
  },
  {
    valor: 'dia',
    nome: 'Dia inteiro',
    icone: 'calendar',
    descricao: 'Indisponibilidade durante todo o dia'
  },
  {
    valor: 'periodo',
    nome: 'Vários dias',
    icone: 'calendar',
    descricao: 'Férias ou ausências prolongadas'
  }
]

const bloqueios = ref([])
const agoraAtual = ref(new Date())
let temporizadorStatus = null

const totalProgramados = computed(() =>
  bloqueios.value.filter(
    item => statusBloqueio(item) === 'Programado'
  ).length
)

const totalEmAndamento = computed(() =>
  bloqueios.value.filter(
    item => statusBloqueio(item) === 'Em andamento'
  ).length
)
const carregando = ref(true)
const salvando = ref(false)
const excluindoId = ref(null)
const confirmandoId = ref(null)

const erroLista = ref('')
const erroFormulario = ref('')
const errosCampos = ref({})

function limparErros() {
  erroFormulario.value = ''
  errosCampos.value = {}
}
const erroExclusao = ref('')
const mensagemSucesso = ref('')

let temporizadorSucesso = null
let desmontado = false

const form = reactive({
  tipo: 'horario',
  dataInicio: '',
  dataFim: '',
  horaInicio: '',
  horaFim: '',
  motivo: ''
})

const ocupado = computed(() =>
  carregando.value ||
  salvando.value ||
  excluindoId.value !== null
)

function mostrarSucesso(mensagem) {
  if (desmontado) return

  clearTimeout(temporizadorSucesso)

  mensagemSucesso.value = mensagem

  temporizadorSucesso = setTimeout(() => {
    mensagemSucesso.value = ''
  }, 5000)
}

function selecionarTipo(tipo) {
  if (ocupado.value) return

  form.tipo = tipo
  limparErros()

  if (tipo !== 'periodo') {
    form.dataFim = ''
  } else if (!form.dataFim) {
    form.dataFim = form.dataInicio
  }

  if (tipo !== 'horario') {
    form.horaInicio = ''
    form.horaFim = ''
  }
}

function limparFormulario() {
  Object.assign(form, {
    tipo: 'horario',
    dataInicio: '',
    dataFim: '',
    horaInicio: '',
    horaFim: '',
    motivo: ''
  })

  limparErros()
}

function deslocarDia(data, deslocamento = 1) {
  if (!montarDataHoraLocal(data, '00:00')) {
    return null
  }

  const [ano, mes, dia] =
    data.split('-').map(Number)

  const resultado = new Date(
    Date.UTC(ano, mes - 1, dia + deslocamento)
  )

  const texto = resultado
    .toISOString()
    .slice(0, 10)

  return /^\d{4}-\d{2}-\d{2}$/.test(texto)
    ? texto
    : null
}

function montarDataApi(data, hora) {
  const resultado = montarDataHoraLocal(
    data,
    hora
  )

  return resultado
    ? resultado.replace('T', ' ').slice(0, 16)
    : null
}

function prepararDados() {
  const erros = {}
  const motivo = form.motivo.trim()

  if (motivo.length > 255) {
    erros.motivo = 'O motivo deve possuir até 255 caracteres.'
  }

  if (!montarDataApi(form.dataInicio, '00:00')) {
    erros.dataInicio = 'Informe uma data válida.'
  }

  let inicio = null
  let fim = null

  if (form.tipo === 'horario') {
    const horaValida = /^([01]\d|2[0-3]):[0-5]\d$/

    if (!horaValida.test(form.horaInicio)) {
      erros.horaInicio = 'Informe o horário inicial.'
    }

    if (!horaValida.test(form.horaFim)) {
      erros.horaFim = 'Informe o horário final.'
    }

    if (
      !erros.horaInicio &&
      !erros.horaFim &&
      form.horaFim <= form.horaInicio
    ) {
      erros.horaFim =
        'O horário final deve ser posterior ao inicial.'
    }

    if (!Object.keys(erros).length) {
      inicio = montarDataApi(
        form.dataInicio,
        form.horaInicio
      )

      // O intervalo pertence ao mesmo dia.
      fim = montarDataApi(
        form.dataInicio,
        form.horaFim
      )
    }
  } else {
    const ultimoDia = form.tipo === 'dia'
      ? form.dataInicio
      : form.dataFim

    if (form.tipo === 'periodo') {
      if (!montarDataApi(ultimoDia, '00:00')) {
        erros.dataFim = 'Informe uma data final válida.'
      } else if (ultimoDia < form.dataInicio) {
        erros.dataFim =
          'A data final não pode ser anterior à inicial.'
      }
    }

    if (!Object.keys(erros).length) {
      inicio = montarDataApi(
        form.dataInicio,
        '00:00'
      )

      // A data final selecionada é inclusiva.
      fim = montarDataApi(
        deslocarDia(ultimoDia),
        '00:00'
      )
    }
  }

  if (!Object.keys(erros).length && (!inicio || !fim)) {
    erros.periodo = 'Informe datas e horários válidos.'
  }

  if (!Object.keys(erros).length && fim <= inicio) {
    erros.periodo =
      'O fim do bloqueio deve ser posterior ao início.'
  }

  errosCampos.value = erros

  if (Object.keys(erros).length) {
    return null
  }

  return {
    inicio_em: inicio,
    fim_em: fim,
    motivo: motivo || null
  }
}

function apresentarErroApi(error) {
  const campos = {}
  const gerais = []

  for (const [campo, mensagens] of Object.entries(error?.errors || {})) {
    const texto = [...new Set(
      Array.isArray(mensagens) ? mensagens : [mensagens]
    )].filter(Boolean).join(' ')

    if (!texto) continue

    if (campo === 'inicio_em' || campo === 'fim_em') {
      campos.periodo = [...new Set(
        [campos.periodo, texto].filter(Boolean)
      )].join(' ')
    } else if (campo === 'motivo') {
      campos.motivo = texto
    } else {
      gerais.push(texto)
    }
  }

  errosCampos.value = campos

  erroFormulario.value =
    [...new Set(gerais)].join(' ') ||
    (
      Object.keys(campos).length
        ? ''
        : error?.message ||
          'Não foi possível cadastrar o bloqueio.'
    )
}

function bloqueioValido(bloqueio) {
  return Boolean(
    bloqueio &&
    ['number', 'string'].includes(typeof bloqueio.id) &&
    typeof bloqueio.inicio_em === 'string' &&
    typeof bloqueio.fim_em === 'string'
  )
}

function ordenarBloqueios() {
  bloqueios.value.sort(
    (a, b) =>
      a.inicio_em.localeCompare(b.inicio_em)
  )
}

async function carregarBloqueios() {
  carregando.value = true
  erroLista.value = ''

  try {
    const resultado =
      await disponibilidadeService.listarBloqueios()

    if (
      !Array.isArray(resultado?.bloqueios) ||
      !resultado.bloqueios.every(bloqueioValido)
    ) {
      throw new Error(
        'A API retornou uma listagem inválida.'
      )
    }

    bloqueios.value = resultado.bloqueios
    ordenarBloqueios()
  } catch (error) {
    erroLista.value =
      error?.message ||
      'Não foi possível carregar os bloqueios.'
  } finally {
    carregando.value = false
  }
}

async function salvarBloqueio() {
  if (ocupado.value || erroLista.value) return

  limparErros()
  erroExclusao.value = ''
  mensagemSucesso.value = ''

  let dados

  try {
    dados = prepararDados()
  } catch (error) {
    erroFormulario.value = error.message
    return
  }

  if (!dados) return

  salvando.value = true

  try {
    const resultado =
      await disponibilidadeService.criarBloqueio(dados)

    if (!bloqueioValido(resultado?.bloqueio)) {
      await carregarBloqueios()

      throw new Error(
        'Resposta inesperada da API. Confira a listagem antes de tentar novamente.'
      )
    }

    bloqueios.value = [
      ...bloqueios.value.filter(
        item => item.id !== resultado.bloqueio.id
      ),
      resultado.bloqueio
    ]

    ordenarBloqueios()
    limparFormulario()

    mostrarSucesso(
      'Bloqueio cadastrado com sucesso.'
    )
  } catch (error) {
    apresentarErroApi(error)
  } finally {
    salvando.value = false
  }
}

function solicitarExclusao(id) {
  if (ocupado.value) return

  erroExclusao.value = ''
  confirmandoId.value = id
}

function cancelarExclusao() {
  if (ocupado.value) return

  confirmandoId.value = null
  erroExclusao.value = ''
}

async function excluirBloqueio(id) {
  if (
    ocupado.value ||
    confirmandoId.value !== id
  ) {
    return
  }

  excluindoId.value = id
  erroExclusao.value = ''
  mensagemSucesso.value = ''

  try {
    await disponibilidadeService
      .excluirBloqueio(id)

    bloqueios.value =
      bloqueios.value.filter(
        item => item.id !== id
      )

    confirmandoId.value = null

    mostrarSucesso(
      'Bloqueio excluído com sucesso.'
    )
  } catch (error) {
    erroExclusao.value =
      error?.message ||
      'Não foi possível excluir o bloqueio.'
  } finally {
    excluindoId.value = null
  }
}

function formatarDataLocal(valor) {
  const partes = String(valor || '').match(
    /^(\d{4}-\d{2}-\d{2}) (\d{2}:\d{2})$/
  )

  if (!partes) {
    return 'Data não informada'
  }

  return `${formatarDataCalendario(partes[1])} às ${partes[2]}`
}

function tipoDoBloqueio(bloqueio) {
  const inicio = bloqueio.inicio_em
  const fim = bloqueio.fim_em

  if (
    inicio.endsWith(' 00:00') &&
    fim.endsWith(' 00:00')
  ) {
    const primeiraData = inicio.slice(0, 10)
    const ultimaData = deslocarDia(
      fim.slice(0, 10),
      -1
    )

    return primeiraData === ultimaData
      ? 'Dia inteiro'
      : 'Vários dias'
  }

  return 'Por horário'
}

function descreverBloqueio(bloqueio) {
  const inicio = bloqueio.inicio_em
  const fim = bloqueio.fim_em

  const dataInicial = inicio.slice(0, 10)
  const dataFinal = fim.slice(0, 10)

  const tipo = tipoDoBloqueio(bloqueio)

  if (tipo === 'Dia inteiro') {
    return formatarDataCalendario(dataInicial)
  }

  if (tipo === 'Vários dias') {
    const ultimaData = deslocarDia(dataFinal, -1)

    return (
      `${formatarDataCalendario(dataInicial)} até ` +
      formatarDataCalendario(ultimaData)
    )
  }

  if (dataInicial === dataFinal) {
    return (
      `${formatarDataCalendario(dataInicial)} · ` +
      `${inicio.slice(11, 16)} às ${fim.slice(11, 16)}`
    )
  }

  // Preserva a apresentação de bloqueios antigos
  // que atravessavam mais de uma data.
  return (
    `${formatarDataLocal(inicio)} até ` +
    formatarDataLocal(fim)
  )
}

function classeStatusBloqueio(bloqueio) {
  const status = statusBloqueio(bloqueio)

  if (status === 'Programado') {
    return 'vf-block-status-programado'
  }

  if (status === 'Em andamento') {
    return 'vf-block-status-ativo'
  }

  return 'vf-block-status-encerrado'
}

function statusBloqueio(bloqueio) {
  const agora = partesDataHora(agoraAtual.value)

  if (!agora) return 'Bloqueado'

  const referencia =
    `${agora.data} ${agora.horario}`

  if (bloqueio.fim_em <= referencia) {
    return 'Encerrado'
  }

  if (bloqueio.inicio_em <= referencia) {
    return 'Em andamento'
  }

  return 'Programado'
}

onMounted(() => {
  carregarBloqueios()

  temporizadorStatus = setInterval(() => {
    agoraAtual.value = new Date()
  }, 1000)
})

onUnmounted(() => {
  desmontado = true
  clearInterval(temporizadorStatus)
  clearTimeout(temporizadorSucesso)
})
</script>
<style scoped>
.vf-block-invalid {
  border-color: #dc2626 !important;
  box-shadow: 0 0 0 1px #dc2626;
}

.vf-block-error {
  display: block;
  margin-top: 7px;
  padding: 10px 12px;
  border: 1px solid #fca5a5;
  border-radius: 8px;
  background: #fee2e2 !important;
  color: #b91c1c !important;
  font-weight: 400;
  font-size: 12px;
  overflow-wrap: anywhere;
}

.vf-block-info {
  padding: 12px;
  border-radius: 9px;
  background: var(--vf-primary-light);
  color: var(--vf-text);
  font-size: 12px;
  line-height: 1.7;
}

.vf-block-page {
  min-width: 0;
  color: var(--vf-text);
  background: transparent;
}

.vf-block-stats {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 12px;
}

.vf-block-stat {
  display: flex;
  align-items: center;
  gap: 12px;
  min-width: 0;
  padding: 18px;
  border: 1px solid var(--vf-border);
  border-radius: 15px;
  background: var(--vf-surface);
  box-shadow: var(--vf-shadow-sm);
}

.vf-block-stat p {
  color: var(--vf-text-secondary);
  font-size: 12px;
}

.vf-block-stat strong {
  display: block;
  margin-top: 5px;
  color: var(--vf-text);
  font-size: 26px;
  font-weight: 700;
}

.vf-block-icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 42px;
  height: 42px;
  flex-shrink: 0;
  border-radius: 11px;
  background: var(--vf-primary-light);
  color: var(--vf-success);
}

.vf-block-type {
  min-width: 0;
}

.vf-block-type[aria-pressed="true"] {
  border-color: var(--vf-primary) !important;
  background: var(--vf-primary-light) !important;
}

.vf-block-item {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 14px;
  min-width: 0;
}

.vf-block-item-icon {
  width: 48px;
  height: 48px;
}

.vf-block-label {
  margin-top: 4px;
  color: var(--vf-text-secondary);
  font-size: 11px;
  font-weight: 600;
}

.vf-block-status {
  display: inline-flex;
  align-items: center;
  padding: 5px 12px;
  border-radius: 999px;
  font-weight: 600;
  font-size: 11px;
  white-space: nowrap;
}

.vf-block-status-programado {
  background: #fef3c7;
  color: #92400e;
}

.vf-block-status-ativo {
  background: #d1fae5;
  color: #065f46;
}

.vf-block-status-encerrado {
  background: #e2e8f0;
  color: #475569;
}

.vf-block-page input,
.vf-block-page textarea {
  min-width: 0;
  max-width: 100%;
}

@media (max-width: 767px) {
  .vf-block-stats {
    grid-template-columns: 1fr;
    gap: 8px;
  }

  .vf-block-stat {
    padding: 13px;
  }

  .vf-block-stat strong {
    font-size: 21px;
  }

  .vf-block-item {
    display: grid;
    grid-template-columns: 48px minmax(0, 1fr);
    gap: 10px;
  }

  .vf-block-item > .vf-block-status {
    grid-column: 1 / -1;
    justify-self: start;
  }

  .vf-block-item > button {
    grid-column: 1 / -1;
    width: 100%;
    min-height: 44px;
  }

  .vf-block-page input,
  .vf-block-page textarea {
    font-size: 16px;
  }
}
</style>