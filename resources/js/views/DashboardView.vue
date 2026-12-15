<template>
  <div class="flex min-h-screen bg-[#F9FAFB]">
    <AppSidebar />

    <main class="min-w-0 flex-1">
      <AppHeader
        title="Dashboard"
        actionLabel="+ Novo tutor"
        actionRoute="/tutores/novo"
      />

      <div class="p-6">
        <!-- Saudação personalizada -->
        <div class="mb-6">
          <h2
            data-cy="saudacao-dashboard"
            class="text-2xl font-semibold text-slate-900"
          >
            Olá, Dr. {{ primeiroNome }}! 👋
          </h2>

          <p class="mt-1 text-sm text-slate-500">
            Bem-vindo ao VetFlow.
            Confira os dados dos seus atendimentos.
          </p>
        </div>

        <!-- Erro no carregamento -->
        <div
          v-if="erro"
          role="alert"
          class="mb-6 rounded-xl border border-red-200 bg-red-50 p-4"
        >
          <p class="text-sm font-medium text-red-800">
            {{ erro }}
          </p>

          <button
            type="button"
            :disabled="carregando"
            class="mt-3 rounded-lg border border-red-300 px-4 py-2 text-sm font-semibold text-red-800 hover:bg-red-100 disabled:opacity-50"
            @click="carregarDashboard"
          >
            Tentar novamente
          </button>
        </div>

        <!-- Indicadores reais -->
        <div class="mb-6 grid gap-4 md:grid-cols-3">
          <!-- Pets -->
          <div
            class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm"
          >
            <p class="text-sm text-slate-500">
              Pets com agendamentos
            </p>

            <p
              data-cy="total-pets"
              class="mt-2 text-3xl font-bold text-slate-900"
            >
              {{
                carregando
                  ? '...'
                  : resumo?.pets_com_agendamentos ?? '—'
              }}
            </p>

            <p class="mt-2 text-xs text-slate-400">
              Pets distintos com agendamentos na sua conta.
            </p>
          </div>

          <!-- Agendamentos -->
          <div
            class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm"
          >
            <p class="text-sm text-slate-500">
              Agendamentos
            </p>

            <p
              data-cy="total-agendamentos"
              class="mt-2 text-3xl font-bold text-slate-900"
            >
              {{
                carregando
                  ? '...'
                  : resumo?.agendamentos_total ?? '—'
              }}
            </p>

            <p class="mt-2 text-xs text-slate-400">
              Total de agendamentos no seu histórico.
            </p>
          </div>

          <!-- Atendimentos hoje -->
          <div
            class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm"
          >
            <p class="text-sm text-slate-500">
              Atendimentos hoje
            </p>

            <p
              data-cy="atendimentos-hoje"
              class="mt-2 text-3xl font-bold text-slate-900"
            >
              {{
                carregando
                  ? '...'
                  : resumo?.atendimentos_hoje ?? '—'
              }}
            </p>

            <p class="mt-2 text-xs text-slate-400">
              Agendamentos concluídos hoje.
            </p>
          </div>
        </div>

        <!-- Próximos atendimentos -->
        <div
          class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm"
        >
          <div
            class="mb-4 flex flex-wrap items-center justify-between gap-3"
          >
            <h3 class="text-lg font-semibold text-slate-900">
              Próximos atendimentos
            </h3>

            <RouterLink
              to="/agenda"
              class="text-sm font-medium text-blue-600 hover:underline"
            >
              Ver todos
            </RouterLink>
          </div>

          <!-- Carregamento -->
          <div
            v-if="carregando"
            role="status"
            class="py-8 text-center text-sm text-slate-500"
          >
            Carregando seus agendamentos...
          </div>

          <!-- Erro -->
          <div
            v-else-if="erro"
            class="py-8 text-center text-sm text-slate-500"
          >
            Não foi possível carregar os atendimentos.
          </div>

          <!-- Sem agendamentos -->
          <div
            v-else-if="!resumo?.proximos_agendamentos?.length"
            class="rounded-lg border border-dashed border-slate-200 bg-slate-50 px-4 py-8 text-center"
          >
            <p class="font-medium text-slate-700">
              Nenhum próximo atendimento encontrado.
            </p>

            <p class="mt-1 text-sm text-slate-500">
              Seus novos agendamentos aparecerão aqui.
            </p>
          </div>

          <!-- Agendamentos reais -->
          <div v-else class="space-y-3">
            <div
              v-for="appointment in resumo.proximos_agendamentos"
              :key="appointment.id"
              data-cy="proximo-atendimento"
              class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-slate-200 px-4 py-3"
            >
              <div class="flex items-center gap-4">
                <span
                  class="min-w-24 text-sm font-semibold text-slate-600"
                >
                  {{ formatarDataHora(appointment.data_hora) }}
                </span>

                <div>
                  <p class="font-medium text-slate-900">
                    {{
                      appointment.pet_nome ||
                      'Pet não informado'
                    }}
                  </p>

                  <p class="text-sm text-slate-500">
                    {{
                      appointment.tutor_nome ||
                      'Tutor não informado'
                    }}
                  </p>
                </div>
              </div>

              <span
                class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-700"
              >
                {{ formatarStatus(appointment.status) }}
              </span>
            </div>
          </div>
        </div>
      </div>
    </main>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'

import { useAuthStore } from '../stores/auth'

import AppSidebar from '../components/layout/AppSidebar.vue'
import AppHeader from '../components/layout/AppHeader.vue'

import {
  partesDataHora
} from '../utils/fusoHorarioAgenda.js'

const auth = useAuthStore()

const user = computed(() => auth.user)

// Exemplo:
// "Lucas Henrique Martins" -> "Lucas"
const primeiroNome = computed(() => {
  const nome = String(user.value?.nome || '').trim()

  return nome.split(/\s+/)[0] || 'profissional'
})

const resumo = ref(null)
const carregando = ref(true)
const erro = ref('')

async function carregarDashboard() {
  carregando.value = true
  erro.value = ''

  try {
    const response = await fetch(
      '/api/dashboard-profissional',
      {
        method: 'GET',
        headers: {
          Accept: 'application/json',
          Authorization: `Bearer ${auth.token}`
        }
      }
    )

    if (!response.ok) {
      throw new Error(
        `Falha ao carregar Dashboard: ${response.status}`
      )
    }

    const resultado = await response.json()

    if (
      !resultado?.data ||
      typeof resultado.data.agendamentos_total !== 'number' ||
      typeof resultado.data.pets_com_agendamentos !== 'number' ||
      typeof resultado.data.atendimentos_hoje !== 'number' ||
      !Array.isArray(resultado.data.proximos_agendamentos)
    ) {
      throw new Error('Resposta inválida da API.')
    }

    resumo.value = resultado.data
  } catch (error) {
    resumo.value = null

    erro.value =
      'Não foi possível carregar os dados do Dashboard.'
  } finally {
    carregando.value = false
  }
}

// Converte o instante UTC recebido da API
// para o horário operacional do VetFlow.
//
// Preserva o formato visual DD/MM HH:mm.
function formatarDataHora(valor) {
  if (!valor) {
    return 'Sem data'
  }

  const partes = partesDataHora(valor)

  if (!partes) {
    return 'Data inválida'
  }

  return (
    `${partes.dia}/${partes.mes} ` +
    `${partes.hora}:${partes.minuto}`
  )
}

function formatarStatus(status) {
  const nomes = {
    pendente: 'Pendente',
    confirmado: 'Confirmado',
    concluído: 'Concluído',
    concluido: 'Concluído',
    cancelado: 'Cancelado'
  }

  return nomes[status] || status || 'Não informado'
}

onMounted(carregarDashboard)
</script>
