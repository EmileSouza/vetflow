<template>
  <div class="min-h-screen bg-slate-100 px-4 py-10">
    <div class="mx-auto flex min-h-[80vh] max-w-xl items-center">
      <div
        class="w-full rounded-3xl border border-slate-200 bg-white p-7 shadow-xl sm:p-10"
      >
        <div class="mb-7 text-center">
          <div
            class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-2xl text-3xl"
            :class="{
              'bg-amber-100': situacao === 'pendente',
              'bg-red-100': situacao === 'rejeitado' || situacao === 'inativo'
            }"
          >
            {{ icone }}
          </div>

          <h1 class="text-2xl font-bold text-slate-900">
            {{ titulo }}
          </h1>

          <p class="mt-3 text-sm leading-6 text-slate-600">
            {{ descricao }}
          </p>
        </div>

        <div
          class="space-y-3 rounded-2xl border border-slate-200 bg-slate-50 p-5"
        >
          <div>
            <p class="text-xs font-medium text-slate-500">
              Veterinário
            </p>

            <p class="mt-1 font-semibold text-slate-900">
              {{ veterinario.nome || 'Não informado' }}
            </p>
          </div>

          <div>
            <p class="text-xs font-medium text-slate-500">
              CRMV
            </p>

            <p class="mt-1 font-semibold text-slate-900">
              {{ veterinario.crmv || 'Não informado' }}
            </p>
          </div>

          <div>
            <p class="text-xs font-medium text-slate-500">
              Situação
            </p>

            <p
              class="mt-1 font-semibold"
              :class="{
                'text-amber-700': situacao === 'pendente',
                'text-red-700': situacao !== 'pendente'
              }"
            >
              {{ titulo }}
            </p>
          </div>
        </div>

        <div
          v-if="situacao === 'rejeitado' && veterinario.motivo_rejeicao_crmv"
          class="mt-5 rounded-xl border border-red-200 bg-red-50 p-4"
        >
          <h2 class="text-sm font-semibold text-red-900">
            Motivo informado na análise
          </h2>

          <p class="mt-2 whitespace-pre-line text-sm text-red-800">
            {{ veterinario.motivo_rejeicao_crmv }}
          </p>
        </div>

        <div
          v-if="situacao === 'pendente'"
          class="mt-5 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm leading-6 text-amber-900"
        >
          Sua inscrição foi recebida. A equipe administrativa
          precisa verificar seu registro profissional.
          Enquanto isso, as funcionalidades profissionais
          permanecem bloqueadas.
        </div>

        <div
          v-if="situacao === 'rejeitado'"
          class="mt-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm leading-6 text-red-900"
        >
          Seu CRMV precisa de regularização.
          Uma nova análise não é iniciada automaticamente
          por esta tela.
        </div>

        <div
          v-if="situacao === 'inativo'"
          class="mt-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm leading-6 text-red-900"
        >
          Esta conta está inativa e não pode utilizar
          as funcionalidades profissionais.
        </div>

        <div
          v-if="veterinario.ativo && !veterinario.email_verified_at"
          class="mt-5 rounded-xl border border-blue-200 bg-blue-50 p-4"
        >
          <h2 class="text-sm font-semibold text-blue-900">
            Confirmação de e-mail pendente
          </h2>

          <p class="mt-2 text-sm leading-6 text-blue-800">
            Confirme seu e-mail para manter seus dados de
            contato verificados. Isso não aprova o CRMV.
          </p>

          <RouterLink
            :to="{ name: 'VerificarEmail' }"
            class="mt-3 inline-block text-sm font-semibold text-blue-700 hover:underline"
          >
            Confirmar meu e-mail
          </RouterLink>
        </div>

        <div
          v-if="erroAtualizacao"
          class="mt-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700"
          role="alert"
        >
          {{ erroAtualizacao }}
        </div>

        <div class="mt-7 space-y-3">
          <button
            type="button"
            :disabled="carregando"
            class="w-full rounded-xl bg-emerald-600 px-4 py-3 font-semibold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-60"
            @click="atualizarSituacao"
          >
            {{
              carregando
                ? 'Consultando...'
                : 'Atualizar situação do cadastro'
            }}
          </button>

          <button
            type="button"
            :disabled="saindo"
            class="w-full rounded-xl border border-slate-300 px-4 py-3 font-semibold text-slate-700 transition hover:bg-slate-50 disabled:opacity-60"
            @click="sair"
          >
            {{ saindo ? 'Saindo...' : 'Sair da conta' }}
          </button>
        </div>

        <p class="mt-6 text-center text-xs leading-5 text-slate-500">
          A confirmação do e-mail e a aprovação do CRMV
          são etapas independentes.
        </p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue'
import { useRouter } from 'vue-router'

import { useAuthStore } from '../stores/auth'
import { authService } from '../services/authService'

const router = useRouter()
const auth = useAuthStore()

const carregando = ref(false)
const saindo = ref(false)
const erroAtualizacao = ref('')

const veterinario = computed(() => auth.user || {})

const situacao = computed(() => {
  if (!veterinario.value.ativo) {
    return 'inativo'
  }

  if (veterinario.value.status_crmv === 'rejeitado') {
    return 'rejeitado'
  }

  return 'pendente'
})

const titulo = computed(() => {
  const titulos = {
    pendente: 'CRMV aguardando análise',
    rejeitado: 'CRMV não aprovado',
    inativo: 'Conta inativa'
  }

  return titulos[situacao.value]
})

const descricao = computed(() => {
  const descricoes = {
    pendente:
      'Sua conta foi criada, mas ainda aguarda a verificação profissional.',
    rejeitado:
      'O registro profissional não foi aprovado na análise administrativa.',
    inativo:
      'O acesso profissional está indisponível para esta conta.'
  }

  return descricoes[situacao.value]
})

const icone = computed(() => {
  if (situacao.value === 'pendente') return '⏳'
  if (situacao.value === 'rejeitado') return '⚠️'
  return '🔒'
})

async function atualizarSituacao() {
  if (carregando.value) return

  carregando.value = true
  erroAtualizacao.value = ''

  try {
    const { data } = await authService.me()
    const vet = data.veterinario

    auth.login(auth.token, vet)

    if (vet.ativo && vet.status_crmv === 'aprovado') {
      await router.replace({ name: 'Dashboard' })
    }
  } catch (error) {
    erroAtualizacao.value =
      error.response?.data?.message ||
      'Não foi possível consultar sua situação agora.'
  } finally {
    carregando.value = false
  }
}

async function sair() {
  if (saindo.value) return

  saindo.value = true

  try {
    await authService.logout()
  } catch (error) {
    // Mesmo se o token já tiver expirado,
    // encerramos a sessão local.
  } finally {
    auth.logout()
    await router.replace({ name: 'Login' })
    saindo.value = false
  }
}
</script>
