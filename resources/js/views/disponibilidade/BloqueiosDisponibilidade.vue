<template>
  <div class="space-y-6" data-cy="bloqueios-pagina">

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
                'rounded-xl border p-4 text-left transition',
                form.tipo === tipo.valor
                  ? 'border-emerald-500 bg-emerald-50'
                  : 'border-slate-200 hover:bg-slate-50'
              ]"
              @click="selecionarTipo(tipo.valor)"
            >
              <span class="block text-xl">
                {{ tipo.icone }}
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
          <label class="text-sm font-medium text-slate-700">
            {{ form.tipo === 'dia' ? 'Data' : 'Data inicial' }}

            <input
              v-model="form.dataInicio"
              type="date"
              required
              data-cy="bloqueios-data-inicio"
              :class="classeCampo"
            />
          </label>

          <label
            v-if="form.tipo !== 'dia'"
            class="text-sm font-medium text-slate-700"
          >
            Data final

            <input
              v-model="form.dataFim"
              type="date"
              required
              :min="form.dataInicio || undefined"
              data-cy="bloqueios-data-fim"
              :class="classeCampo"
            />
          </label>

          <template v-if="form.tipo === 'horario'">
            <label class="text-sm font-medium text-slate-700">
              Horário inicial

              <input
                v-model="form.horaInicio"
                type="time"
                required
                data-cy="bloqueios-hora-inicio"
                :class="classeCampo"
              />
            </label>

            <label class="text-sm font-medium text-slate-700">
              Horário final

              <input
                v-model="form.horaFim"
                type="time"
                required
                data-cy="bloqueios-hora-fim"
                :class="classeCampo"
              />
            </label>
          </template>
        </fieldset>

        <p
          v-if="form.tipo !== 'horario'"
          class="rounded-lg bg-slate-50 p-3 text-xs leading-5 text-slate-600"
        >
          O bloqueio considera todos os horários dos dias
          selecionados, incluindo a data final.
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
            :class="classeCampo"
            placeholder="Ex.: Férias, feriado ou compromisso pessoal"
          ></textarea>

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
          <div class="flex flex-wrap items-center gap-4">
            <div class="rounded-xl bg-emerald-50 p-3 text-xl">
              📅
            </div>

            <div class="min-w-0 flex-1">
              <p class="break-words font-semibold text-slate-900">
                {{ bloqueio.motivo || 'Período indisponível' }}
              </p>

              <p class="mt-1 text-sm text-slate-500">
                Início: {{ formatarDataLocal(bloqueio.inicio_em) }}
              </p>

              <p class="mt-1 text-sm text-slate-500">
                Fim: {{ formatarDataLocal(bloqueio.fim_em) }}
              </p>
            </div>

            <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-medium text-amber-800">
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
    icone: '🕐',
    descricao: 'Um intervalo específico'
  },
  {
    valor: 'dia',
    nome: 'Dia inteiro',
    icone: '📅',
    descricao: 'Indisponibilidade durante todo o dia'
  },
  {
    valor: 'periodo',
    nome: 'Vários dias',
    icone: '🌴',
    descricao: 'Férias ou ausências prolongadas'
  }
]

const bloqueios = ref([])
const carregando = ref(true)
const salvando = ref(false)
const excluindoId = ref(null)
const confirmandoId = ref(null)

const erroLista = ref('')
const erroFormulario = ref('')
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
  erroFormulario.value = ''

  if (tipo === 'dia') {
    form.dataFim = ''
  }

  if (tipo !== 'horario') {
    form.horaInicio = ''
    form.horaFim = ''
  }

  if (
    tipo !== 'dia' &&
    !form.dataFim &&
    form.dataInicio
  ) {
    form.dataFim = form.dataInicio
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

  erroFormulario.value = ''
}

function proximoDia(data) {
  if (!montarDataHoraLocal(data, '00:00')) {
    return null
  }

  const [ano, mes, dia] =
    data.split('-').map(Number)

  const resultado = new Date(
    Date.UTC(ano, mes - 1, dia + 1)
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
  const motivo = form.motivo.trim()

  if (motivo.length > 255) {
    throw new Error(
      'O motivo deve possuir até 255 caracteres.'
    )
  }

  if (!form.dataInicio) {
    throw new Error(
      'Informe a data inicial do bloqueio.'
    )
  }

  let inicio = null
  let fim = null

  if (form.tipo === 'horario') {
    if (
      !form.dataFim ||
      !form.horaInicio ||
      !form.horaFim
    ) {
      throw new Error(
        'Preencha as datas e os horários do bloqueio.'
      )
    }

    inicio = montarDataApi(
      form.dataInicio,
      form.horaInicio
    )

    fim = montarDataApi(
      form.dataFim,
      form.horaFim
    )
  } else {
    const ultimoDia = form.tipo === 'dia'
      ? form.dataInicio
      : form.dataFim

    if (!ultimoDia) {
      throw new Error(
        'Informe a data final do bloqueio.'
      )
    }

    if (ultimoDia < form.dataInicio) {
      throw new Error(
        'A data final não pode ser anterior à inicial.'
      )
    }

    inicio = montarDataApi(
      form.dataInicio,
      '00:00'
    )

    fim = montarDataApi(
      proximoDia(ultimoDia),
      '00:00'
    )
  }

  if (!inicio || !fim) {
    throw new Error(
      'Informe datas e horários válidos.'
    )
  }

  if (fim <= inicio) {
    throw new Error(
      'O fim do bloqueio deve ser posterior ao início.'
    )
  }

  return {
    inicio_em: inicio,
    fim_em: fim,
    motivo: motivo || null
  }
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

  erroFormulario.value = ''
  erroExclusao.value = ''
  mensagemSucesso.value = ''

  let dados

  try {
    dados = prepararDados()
  } catch (error) {
    erroFormulario.value = error.message
    return
  }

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
    erroFormulario.value =
      error?.message ||
      'Não foi possível cadastrar o bloqueio.'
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

function statusBloqueio(bloqueio) {
  const agora = partesDataHora(new Date())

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

onMounted(carregarBloqueios)

onUnmounted(() => {
  desmontado = true
  clearTimeout(temporizadorSucesso)
})
</script>