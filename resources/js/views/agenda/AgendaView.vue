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
        <!-- Data e atualização -->
        <section
          class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"
        >
          <div
            class="flex flex-wrap items-center justify-between gap-4"
          >
            <div>
              <p class="text-sm text-slate-500">
                Hoje
              </p>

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
                :disabled="carregando"
                class="rounded-lg border border-slate-200 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 disabled:opacity-50"
                @click="carregarAgendamentos"
              >
                Atualizar
              </button>
            </div>
          </div>
        </section>

        <!-- Erro de API -->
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

        <!-- Carregamento -->
        <div
          v-if="carregando"
          role="status"
          class="rounded-xl border border-slate-200 bg-white p-10 text-center text-sm text-slate-500"
        >
          Carregando agendamentos...
        </div>

        <!-- Erro: não mostrar dados fictícios -->
        <div
          v-else-if="erro"
          class="rounded-xl border border-slate-200 bg-white p-10 text-center text-sm text-slate-500"
        >
          Não foi possível consultar sua agenda.
        </div>

        <!-- Agenda vazia -->
        <div
          v-else-if="agendamentos.length === 0"
          data-cy="agenda-vazia"
          class="rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center"
        >
          <div
            class="mb-3 text-4xl"
            aria-hidden="true"
          >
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

        <!-- Dados reais -->
        <div v-else class="space-y-4">
          <article
            v-for="agendamento in agendamentos"
            :key="agendamento.id"
            data-cy="agenda-item"
            class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm"
          >
            <div
              class="flex flex-wrap items-center justify-between gap-4"
            >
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

                  <p
                    class="mt-1 text-lg font-semibold text-slate-900"
                  >
                    {{ formatarHora(agendamento.data_hora) }}
                  </p>

                  <p
                    class="mt-1 font-medium text-slate-900"
                  >
                    {{ agendamento.pet?.nome || 'Pet não informado' }}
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

              <div
                class="flex flex-wrap items-center gap-3"
              >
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

                <button
                  type="button"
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

            <!-- Detalhes do agendamento real -->
            <div
              v-if="detalhesId === agendamento.id"
              class="mt-4 border-t border-slate-100 pt-4"
            >
              <h4 class="font-semibold text-slate-900">
                Detalhes do atendimento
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

                <p class="whitespace-pre-line">
                  <strong>Observação:</strong>
                  {{
                    agendamento.observacao ||
                    'Nenhuma observação registrada.'
                  }}
                </p>
              </div>
            </div>
          </article>
        </div>
      </div>
    </main>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'

import AppSidebar from '../../components/layout/AppSidebar.vue'
import AppHeader from '../../components/layout/AppHeader.vue'
import { profissionalApi } from '../../services/profissionalApi'

const agendamentos = ref([])
const carregando = ref(true)
const erro = ref('')
const detalhesId = ref(null)

const dataAtual = computed(() => {
  return new Intl.DateTimeFormat('pt-BR', {
    day: 'numeric',
    month: 'long'
  }).format(new Date())
})

/*
 * O campo MySQL DATETIME representa o horário
 * registrado na agenda.
 *
 * Extraímos data e hora do próprio valor para
 * evitar deslocamentos acidentais de fuso horário
 * ao transformar a string em Date no navegador.
 */
function partesDataHora(valor) {
  if (!valor) {
    return null
  }

  const texto = String(valor)

  const encontrado = texto.match(
    /^(\d{4})-(\d{2})-(\d{2})[T ](\d{2}):(\d{2})/
  )

  if (!encontrado) {
    return null
  }

  return {
    ano: encontrado[1],
    mes: encontrado[2],
    dia: encontrado[3],
    hora: encontrado[4],
    minuto: encontrado[5]
  }
}

function formatarData(valor) {
  const partes = partesDataHora(valor)

  if (!partes) {
    return 'Data não informada'
  }

  return `${partes.dia}/${partes.mes}/${partes.ano}`
}

function formatarHora(valor) {
  const partes = partesDataHora(valor)

  if (!partes) {
    return '--:--'
  }

  return `${partes.hora}:${partes.minuto}`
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

function alternarDetalhes(id) {
  detalhesId.value =
    detalhesId.value === id ? null : id
}

async function carregarAgendamentos() {
  if (carregando.value && !erro.value) {
    // A primeira carga é iniciada pelo onMounted.
    // Uma atualização simultânea não é necessária.
  }

  carregando.value = true
  erro.value = ''
  detalhesId.value = null

  try {
    const resultado = await profissionalApi('agendamentos')

    if (!Array.isArray(resultado?.data)) {
      throw new Error(
        'A API retornou uma listagem de agendamentos inválida.'
      )
    }

    agendamentos.value = [...resultado.data].sort(
      (a, b) =>
        String(a.data_hora).localeCompare(
          String(b.data_hora)
        )
    )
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
  carregarAgendamentos()
})
</script>
