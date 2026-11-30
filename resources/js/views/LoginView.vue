<template>
  <div class="min-h-screen bg-slate-100">
    <div
      class="mx-auto grid min-h-screen max-w-6xl grid-cols-1 overflow-hidden lg:grid-cols-2"
    >
      <!-- Identidade do VetFlow -->
      <div
        class="relative hidden items-center justify-center bg-gradient-to-br from-emerald-500 via-teal-600 to-sky-700 p-10 text-white lg:flex"
      >
        <div class="relative max-w-md">
          <div
            class="mb-6 flex h-16 w-16 items-center justify-center rounded-2xl bg-white/10 text-4xl"
          >
            🐾
          </div>

          <h1 class="text-4xl font-bold">
            VetFlow
          </h1>

          <p class="mt-4 text-lg leading-7 text-emerald-50">
            Gestão moderna para profissionais veterinários,
            com controle de tutores, pets e agendamentos.
          </p>

          <div class="mt-8 space-y-4 text-sm text-emerald-50">
            <p>✓ Agenda centralizada</p>
            <p>✓ Organização de tutores e pets</p>
            <p>✓ Gestão de atendimentos</p>
          </div>
        </div>
      </div>

      <!-- Formulário -->
      <div class="flex items-center justify-center p-6 sm:p-10">
        <div
          class="w-full max-w-md rounded-3xl border border-slate-200 bg-white p-7 shadow-xl shadow-slate-200/60"
        >
          <div class="mb-8 text-center">
            <div
              class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-100 text-3xl"
            >
              🐾
            </div>

            <h2
              class="text-3xl font-bold tracking-tight text-slate-900"
            >
              Bem-vindo de volta!
            </h2>

            <p class="mt-2 text-sm text-slate-500">
              Entre com suas credenciais profissionais.
            </p>
          </div>

          <form
            class="space-y-5"
            @submit.prevent="handleLogin"
          >
            <div>
              <label
                for="email"
                class="mb-2 block text-sm font-medium text-slate-700"
              >
                E-mail
              </label>

              <input
                id="email"
                v-model.trim="form.email"
                type="email"
                required
                autocomplete="email"
                placeholder="seu@email.com"
                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-slate-800 outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100"
              />
            </div>

            <div>
              <label
                for="password"
                class="mb-2 block text-sm font-medium text-slate-700"
              >
                Senha
              </label>

              <div class="relative">
                <input
                  id="password"
                  v-model="form.password"
                  :type="showPassword ? 'text' : 'password'"
                  required
                  autocomplete="current-password"
                  placeholder="Digite sua senha"
                  class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 pr-24 text-slate-800 outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100"
                />

                <button
                  type="button"
                  :aria-label="
                    showPassword
                      ? 'Ocultar senha'
                      : 'Mostrar senha'
                  "
                  class="absolute right-3 top-1/2 -translate-y-1/2 text-sm font-medium text-emerald-700"
                  @click="showPassword = !showPassword"
                >
                  {{ showPassword ? 'Ocultar' : 'Mostrar' }}
                </button>
              </div>
            </div>

            <div class="flex justify-end">
              <RouterLink
                :to="{ name: 'RecuperarSenha' }"
                class="text-sm font-semibold text-emerald-700 hover:underline"
              >
                Esqueceu a senha?
              </RouterLink>
            </div>

            <button
              type="submit"
              :disabled="loading"
              class="w-full rounded-xl bg-emerald-600 px-4 py-3 text-base font-semibold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-60"
            >
              {{ loading ? 'Entrando...' : 'Entrar' }}
            </button>
          </form>

          <div
            v-if="status.message"
            class="mt-5 rounded-xl border p-4 text-sm"
            :class="
              status.type === 'success'
                ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
                : 'border-red-200 bg-red-50 text-red-700'
            "
            role="status"
            aria-live="polite"
          >
            {{ status.message }}
          </div>

          <div class="mt-7 text-center text-sm text-slate-600">
            Não tem uma conta?

            <RouterLink
              :to="{ name: 'Register' }"
              class="font-semibold text-emerald-700 hover:underline"
            >
              Cadastre-se
            </RouterLink>
          </div>

          <div class="mt-5 text-center">
            <RouterLink
              :to="{ name: 'Landing' }"
              class="text-xs text-slate-500 hover:underline"
            >
              Voltar ao início
            </RouterLink>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { reactive, ref } from 'vue'
import { useRouter } from 'vue-router'

import { useAuthStore } from '../stores/auth'
import { authService } from '../services/authService'

const router = useRouter()
const auth = useAuthStore()

const form = reactive({
  email: '',
  password: ''
})

const showPassword = ref(false)
const loading = ref(false)

const status = ref({
  type: '',
  message: ''
})

async function handleLogin() {
  if (loading.value) return

  status.value = {
    type: '',
    message: ''
  }

  if (!form.email.trim() || !form.password) {
    status.value = {
      type: 'error',
      message: 'Informe e-mail e senha para continuar.'
    }
    return
  }

  loading.value = true

  try {
    const { data } = await authService.login({
      email: form.email.trim().toLowerCase(),
      password: form.password
    })

    if (!data?.token || !data?.veterinario) {
      throw new Error('Resposta de login inválida.')
    }

    // Armazena a nova sessão.
    auth.login(data.token, data.veterinario)

    // O Router consulta /api/me e decide:
    //
    // - VerificarEmail
    // - SituacaoCrmv
    // - Dashboard
    //
    // Não duplicamos as regras de acesso aqui.
    await router.replace({
      name: 'Dashboard'
    })
  } catch (error) {
    const erroServidor =
      !error.response ||
      error.response.status >= 500

    status.value = {
      type: 'error',
      message: erroServidor
        ? 'Não foi possível entrar agora. Tente novamente.'
        : error.response?.data?.message ||
          'Não foi possível entrar. Verifique seus dados.'
    }
  } finally {
    loading.value = false
  }
}
</script>
