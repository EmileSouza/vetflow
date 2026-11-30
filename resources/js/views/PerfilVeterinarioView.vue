<template>
  <div class="flex min-h-screen bg-[#F9FAFB]">
    <AppSidebar />

    <main class="min-w-0 flex-1">
      <AppHeader title="Meu Perfil" />

      <div class="mx-auto max-w-5xl p-6">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
          <div>
            <h2 class="text-2xl font-semibold text-slate-900">
              Meu perfil profissional
            </h2>

            <p class="mt-1 text-sm text-slate-500">
              Consulte seus dados de cadastro e a situação da conta.
            </p>
          </div>

          <button
            type="button"
            :disabled="carregando"
            class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-50"
            @click="carregarPerfil"
          >
            {{ carregando ? 'Atualizando...' : 'Atualizar dados' }}
          </button>
        </div>

        <div
          v-if="erro"
          role="alert"
          class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700"
        >
          {{ erro }}
        </div>

        <div
          v-if="carregando"
          role="status"
          class="rounded-xl border border-slate-200 bg-white p-10 text-center text-slate-500"
        >
          Carregando seu perfil...
        </div>

        <template v-else-if="veterinario && !erro">
          <section
            class="mb-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm"
          >
            <div class="flex flex-wrap items-center gap-5">
              <div
                class="flex h-20 w-20 items-center justify-center rounded-full bg-emerald-100 text-2xl font-bold text-emerald-800"
                aria-hidden="true"
              >
                {{ iniciais }}
              </div>

              <div class="min-w-0 flex-1">
                <h3 class="text-2xl font-semibold text-slate-900">
                  {{ veterinario.nome }}
                </h3>

                <p class="mt-1 text-sm text-slate-500">
                  {{ veterinario.especialidade || 'Especialidade não informada' }}
                </p>

                <p class="mt-1 text-sm text-slate-500">
                  CRMV: {{ veterinario.crmv || 'Não informado' }}
                </p>
              </div>

              <span
                :class="statusClasse"
                class="rounded-full px-3 py-2 text-xs font-semibold"
              >
                {{ statusTexto }}
              </span>
            </div>
          </section>

          <section
            class="mb-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm"
          >
            <h3 class="mb-5 text-lg font-semibold text-slate-900">
              Dados profissionais
            </h3>

            <dl class="grid gap-5 md:grid-cols-2">
              <div>
                <dt class="text-xs uppercase tracking-wide text-slate-500">
                  Nome completo
                </dt>
                <dd class="mt-2 font-medium text-slate-900">
                  {{ informar(veterinario.nome) }}
                </dd>
              </div>

              <div>
                <dt class="text-xs uppercase tracking-wide text-slate-500">
                  Registro CRMV
                </dt>
                <dd class="mt-2 font-medium text-slate-900">
                  {{ informar(veterinario.crmv) }}
                </dd>
              </div>

              <div>
                <dt class="text-xs uppercase tracking-wide text-slate-500">
                  Especialidade
                </dt>
                <dd class="mt-2 font-medium text-slate-900">
                  {{ informar(veterinario.especialidade) }}
                </dd>
              </div>

              <div>
                <dt class="text-xs uppercase tracking-wide text-slate-500">
                  Localização
                </dt>
                <dd class="mt-2 font-medium text-slate-900">
                  {{ localizacao }}
                </dd>
              </div>
            </dl>
          </section>

          <section
            class="mb-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm"
          >
            <h3 class="mb-5 text-lg font-semibold text-slate-900">
              Contato
            </h3>

            <dl class="grid gap-5 md:grid-cols-2">
              <div>
                <dt class="text-xs uppercase tracking-wide text-slate-500">
                  E-mail
                </dt>
                <dd class="mt-2 break-all font-medium text-slate-900">
                  {{ informar(veterinario.email) }}
                </dd>
              </div>

              <div>
                <dt class="text-xs uppercase tracking-wide text-slate-500">
                  Telefone
                </dt>
                <dd class="mt-2 font-medium text-slate-900">
                  {{ informar(veterinario.telefone) }}
                </dd>
              </div>
            </dl>
          </section>

          <section
            class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm"
          >
            <h3 class="mb-5 text-lg font-semibold text-slate-900">
              Situação da conta
            </h3>

            <dl class="grid gap-5 md:grid-cols-2">
              <div>
                <dt class="text-xs uppercase tracking-wide text-slate-500">
                  Verificação do e-mail
                </dt>
                <dd class="mt-2 font-medium text-slate-900">
                  {{ veterinario.email_verified_at
                    ? 'E-mail confirmado'
                    : 'E-mail não confirmado' }}
                </dd>
              </div>

              <div>
                <dt class="text-xs uppercase tracking-wide text-slate-500">
                  Situação do CRMV
                </dt>
                <dd class="mt-2 font-medium text-slate-900">
                  {{ situacaoCrmv }}
                </dd>
              </div>

              <div>
                <dt class="text-xs uppercase tracking-wide text-slate-500">
                  Conta
                </dt>
                <dd class="mt-2 font-medium text-slate-900">
                  {{ contaAtiva ? 'Ativa' : 'Inativa' }}
                </dd>
              </div>
            </dl>

            <p class="mt-6 rounded-lg bg-slate-50 p-4 text-sm text-slate-600">
              Os dados são consultados na sua conta autenticada.
              Alterações de CRMV e aprovação não estão disponíveis
              nesta página.
            </p>
          </section>

          <RouterLink
            to="/dashboard"
            class="mt-6 inline-block text-sm font-semibold text-blue-600 hover:underline"
          >
            ← Voltar ao Dashboard
          </RouterLink>
        </template>
      </div>
    </main>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'

import AppSidebar from '../components/layout/AppSidebar.vue'
import AppHeader from '../components/layout/AppHeader.vue'

import { authService } from '../services/authService'
import { useAuthStore } from '../stores/auth'

const auth = useAuthStore()

const veterinario = ref(null)
const carregando = ref(true)
const erro = ref('')

const iniciais = computed(() => {
  const nome = String(veterinario.value?.nome || '')

  return nome
    .trim()
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((parte) => parte[0].toUpperCase())
    .join('') || 'V'
})

const contaAtiva = computed(() =>
  [true, 1, '1'].includes(veterinario.value?.ativo)
)

const situacaoCrmv = computed(() => {
  const situacoes = {
    aprovado: 'Aprovado',
    pendente: 'Pendente',
    rejeitado: 'Rejeitado'
  }

  return situacoes[veterinario.value?.status_crmv]
    || 'Não informado'
})

const statusTexto = computed(() =>
  !contaAtiva.value
    ? 'Conta inativa'
    : situacaoCrmv.value === 'Aprovado'
      ? 'CRMV aprovado'
      : `CRMV ${situacaoCrmv.value.toLowerCase()}`
)

const statusClasse = computed(() =>
  contaAtiva.value && situacaoCrmv.value === 'Aprovado'
    ? 'bg-emerald-100 text-emerald-800'
    : 'bg-amber-100 text-amber-800'
)

const localizacao = computed(() => {
  const cidade = veterinario.value?.cidade
  const uf = veterinario.value?.uf

  if (cidade && uf) return `${cidade}/${uf}`

  return cidade || uf || 'Não informado'
})

function informar(valor) {
  return valor === null ||
    valor === undefined ||
    String(valor).trim() === ''
    ? 'Não informado'
    : String(valor)
}

async function carregarPerfil() {
  carregando.value = true
  erro.value = ''
  veterinario.value = null

  try {
    // Não confiar apenas nos dados da sessão
    // armazenados no navegador.
    const resposta = await authService.me()
    const dados = resposta.data?.veterinario

    if (!dados?.id) {
      throw new Error('Não foi possível identificar sua conta.')
    }

    veterinario.value = dados

    // Mantém a store sincronizada com a API.
    auth.login(auth.token, dados)
  } catch (error) {
    erro.value = error.response?.status === 401
      ? 'Sua sessão expirou. Faça login novamente.'
      : 'Não foi possível carregar seu perfil.'
  } finally {
    carregando.value = false
  }
}

onMounted(carregarPerfil)
</script>
