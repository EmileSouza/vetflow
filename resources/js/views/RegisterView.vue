<template>
  <div class="min-h-screen bg-slate-100 px-4 py-10">
    <div class="mx-auto max-w-xl">
      <div
        class="rounded-3xl border border-slate-200 bg-white p-6 shadow-xl shadow-slate-200/60 sm:p-9"
      >
        <div class="mb-8 text-center">
          <div
            class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-100 text-3xl"
          >
            🐾
          </div>

          <h1 class="text-3xl font-bold text-slate-900">
            Criar sua conta
          </h1>

          <p class="mt-3 text-sm leading-6 text-slate-500">
            Cadastre-se no VetFlow. Depois, confirme seu
            e-mail e aguarde a análise do CRMV.
          </p>
        </div>

        <form
          class="space-y-5"
          @submit.prevent="handleRegister"
        >
          <!-- Nome -->
          <div>
            <label
              for="nome"
              class="mb-2 block text-sm font-medium text-slate-700"
            >
              Nome completo *
            </label>

            <input
              id="nome"
              v-model.trim="form.nome"
              type="text"
              required
              maxlength="255"
              autocomplete="name"
              placeholder="Seu nome completo"
              :class="classeCampo"
            />
          </div>

          <!-- CRMV -->
          <div>
            <label
              for="crmv"
              class="mb-2 block text-sm font-medium text-slate-700"
            >
              CRMV *
            </label>

            <input
              id="crmv"
              v-model.trim="form.crmv"
              type="text"
              required
              maxlength="50"
              placeholder="Ex.: 12345"
              :class="classeCampo"
            />

            <p class="mt-2 text-xs text-slate-500">
              O registro informado será analisado
              pela equipe administrativa.
            </p>
          </div>

          <!-- E-mail -->
          <div>
            <label
              for="email"
              class="mb-2 block text-sm font-medium text-slate-700"
            >
              E-mail *
            </label>

            <input
              id="email"
              v-model.trim="form.email"
              type="email"
              required
              maxlength="255"
              autocomplete="email"
              placeholder="seu@email.com"
              :class="classeCampo"
            />
          </div>

          <!-- Telefone -->
          <div>
            <label
              for="telefone"
              class="mb-2 block text-sm font-medium text-slate-700"
            >
              Telefone
            </label>

            <input
              id="telefone"
              v-model.trim="form.telefone"
              type="tel"
              maxlength="30"
              autocomplete="tel"
              placeholder="(00) 00000-0000"
              :class="classeCampo"
            />
          </div>

          <!-- Especialidade -->
          <div>
            <label
              for="especialidade"
              class="mb-2 block text-sm font-medium text-slate-700"
            >
              Especialidade
            </label>

            <input
              id="especialidade"
              v-model.trim="form.especialidade"
              type="text"
              maxlength="255"
              placeholder="Ex.: Clínica de pequenos animais"
              :class="classeCampo"
            />
          </div>

          <!-- Localização -->
          <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="sm:col-span-2">
              <label
                for="cidade"
                class="mb-2 block text-sm font-medium text-slate-700"
              >
                Cidade *
              </label>

              <input
                id="cidade"
                v-model.trim="form.cidade"
                type="text"
                required
                maxlength="100"
                autocomplete="address-level2"
                placeholder="Ex.: Ibirité"
                :class="classeCampo"
              />
            </div>

            <div>
              <label
                for="uf"
                class="mb-2 block text-sm font-medium text-slate-700"
              >
                Estado *
              </label>

              <select
                id="uf"
                v-model="form.uf"
                required
                autocomplete="address-level1"
                :class="classeCampo"
              >
                <option value="" disabled>
                  UF
                </option>

                <option
                  v-for="uf in estados"
                  :key="uf"
                  :value="uf"
                >
                  {{ uf }}
                </option>
              </select>
            </div>
          </div>

          <!-- Senha -->
          <div>
            <label
              for="password"
              class="mb-2 block text-sm font-medium text-slate-700"
            >
              Senha *
            </label>

            <div class="relative">
              <input
                id="password"
                v-model="form.password"
                :type="showPassword ? 'text' : 'password'"
                required
                minlength="8"
                autocomplete="new-password"
                placeholder="Mínimo de 8 caracteres"
                :class="classeCampo"
                class="pr-24"
              />

              <button
                type="button"
                :aria-label="
                  showPassword
                    ? 'Ocultar senha'
                    : 'Mostrar senha'
                "
                class="absolute right-3 top-1/2 -translate-y-1/2 text-sm font-semibold text-emerald-700"
                @click="showPassword = !showPassword"
              >
                {{ showPassword ? 'Ocultar' : 'Mostrar' }}
              </button>
            </div>
          </div>

          <!-- Confirmação de senha -->
          <div>
            <label
              for="password_confirmation"
              class="mb-2 block text-sm font-medium text-slate-700"
            >
              Confirmar senha *
            </label>

            <div class="relative">
              <input
                id="password_confirmation"
                v-model="form.password_confirmation"
                :type="
                  showConfirmPassword
                    ? 'text'
                    : 'password'
                "
                required
                minlength="8"
                autocomplete="new-password"
                placeholder="Digite sua senha novamente"
                :class="classeCampo"
                class="pr-24"
              />

              <button
                type="button"
                :aria-label="
                  showConfirmPassword
                    ? 'Ocultar confirmação da senha'
                    : 'Mostrar confirmação da senha'
                "
                class="absolute right-3 top-1/2 -translate-y-1/2 text-sm font-semibold text-emerald-700"
                @click="
                  showConfirmPassword = !showConfirmPassword
                "
              >
                {{
                  showConfirmPassword
                    ? 'Ocultar'
                    : 'Mostrar'
                }}
              </button>
            </div>
          </div>

          <div
            class="rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm leading-6 text-blue-900"
          >
            Ao concluir o cadastro, você poderá confirmar
            seu e-mail. As funcionalidades profissionais
            somente serão disponibilizadas após a
            aprovação do CRMV.
          </div>

          <button
            type="submit"
            :disabled="loading"
            class="w-full rounded-xl bg-emerald-600 px-4 py-3 font-semibold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-60"
          >
            {{
              loading
                ? 'Criando conta...'
                : 'Criar conta'
            }}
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
          Já possui uma conta?

          <RouterLink
            :to="{ name: 'Login' }"
            class="font-semibold text-emerald-700 hover:underline"
          >
            Entrar
          </RouterLink>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { reactive, ref } from 'vue'
import { useRouter } from 'vue-router'

import { authService } from '../services/authService'
import { useAuthStore } from '../stores/auth'

const router = useRouter()
const auth = useAuthStore()

const classeCampo =
  'w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-slate-800 outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100'

const estados = [
  'AC', 'AL', 'AP', 'AM', 'BA', 'CE', 'DF',
  'ES', 'GO', 'MA', 'MT', 'MS', 'MG', 'PA',
  'PB', 'PR', 'PE', 'PI', 'RJ', 'RN', 'RS',
  'RO', 'RR', 'SC', 'SP', 'SE', 'TO'
]

const form = reactive({
  nome: '',
  email: '',
  password: '',
  password_confirmation: '',
  crmv: '',
  telefone: '',
  especialidade: '',
  cidade: '',
  uf: ''
})

const showPassword = ref(false)
const showConfirmPassword = ref(false)
const loading = ref(false)

const status = ref({
  type: '',
  message: ''
})

function obterMensagemErro(error) {
  const erros = error.response?.data?.errors

  if (erros) {
    const primeiroErro = Object.values(erros)[0]?.[0]

    if (primeiroErro) {
      return primeiroErro
    }
  }

  return (
    error.response?.data?.message ||
    'Não foi possível realizar o cadastro.'
  )
}

async function handleRegister() {
  if (loading.value) return

  status.value = {
    type: '',
    message: ''
  }

  if (
    !form.nome ||
    !form.email ||
    !form.password ||
    !form.password_confirmation ||
    !form.crmv ||
    !form.cidade ||
    !form.uf
  ) {
    status.value = {
      type: 'error',
      message: 'Preencha todos os campos obrigatórios.'
    }
    return
  }

  if (form.password.length < 8) {
    status.value = {
      type: 'error',
      message: 'A senha deve ter pelo menos 8 caracteres.'
    }
    return
  }

  if (form.password !== form.password_confirmation) {
    status.value = {
      type: 'error',
      message: 'As senhas não são iguais.'
    }
    return
  }

  loading.value = true

  try {
    const payload = {
      ...form,
      email: form.email.trim().toLowerCase()
    }

    const { data } = await authService.register(payload)

    if (!data?.token || !data?.veterinario) {
      throw new Error('Resposta de cadastro inválida.')
    }

    auth.login(data.token, data.veterinario)

    // A conta foi criada, mas o CRMV permanece
    // pendente até a verificação administrativa.
    await router.replace({
      name: 'VerificarEmail'
    })
  } catch (error) {
    status.value = {
      type: 'error',
      message: obterMensagemErro(error)
    }
  } finally {
    loading.value = false
  }
}
</script>
