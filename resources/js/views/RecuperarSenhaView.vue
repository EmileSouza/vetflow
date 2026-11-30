<template>
  <div class="min-h-screen bg-slate-100 px-4 py-10">
    <div class="mx-auto flex min-h-[80vh] max-w-lg items-center">
      <div
        class="w-full rounded-3xl border border-slate-200 bg-white p-6 shadow-xl sm:p-9"
      >
        <div class="mb-7 text-center">
          <div
            class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-emerald-100 text-3xl"
          >
            🔐
          </div>

          <h1 class="text-3xl font-bold text-slate-900">
            Recuperar senha
          </h1>

          <p class="mt-3 text-sm leading-6 text-slate-500">
            Recupere o acesso à sua conta VetFlow com um
            código de segurança enviado por e-mail.
          </p>
        </div>

        <!-- ETAPA 1: SOLICITAR CÓDIGO -->
        <form
          v-if="etapa === 'email'"
          class="space-y-5"
          @submit.prevent="solicitarCodigo"
        >
          <div>
            <label
              for="email-recuperacao"
              class="mb-2 block text-sm font-semibold text-slate-700"
            >
              E-mail cadastrado
            </label>

            <input
              id="email-recuperacao"
              v-model.trim="form.email"
              type="email"
              required
              autocomplete="email"
              placeholder="seu@email.com"
              class="w-full rounded-xl border border-slate-300 bg-slate-50 px-4 py-3 text-slate-900 outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100"
            />
          </div>

          <button
            type="submit"
            :disabled="carregando"
            class="w-full rounded-xl bg-emerald-600 px-4 py-3 font-semibold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-60"
          >
            {{ carregando ? 'Processando...' : 'Enviar código' }}
          </button>
        </form>

        <!-- ETAPA 2: CÓDIGO E NOVA SENHA -->
        <form
          v-else-if="etapa === 'codigo'"
          class="space-y-5"
          @submit.prevent="redefinirSenha"
        >
          <div class="rounded-xl bg-emerald-50 p-4 text-sm text-emerald-900">
            Se o e-mail
            <strong>{{ form.email }}</strong>
            estiver cadastrado, você receberá um código.
            Confira também a pasta de spam.
          </div>

          <div>
            <label
              for="codigo-recuperacao"
              class="mb-2 block text-sm font-semibold text-slate-700"
            >
              Código de seis dígitos
            </label>

            <input
              id="codigo-recuperacao"
              v-model.trim="form.codigo"
              type="text"
              inputmode="numeric"
              autocomplete="one-time-code"
              maxlength="6"
              pattern="[0-9]{6}"
              required
              placeholder="000000"
              class="w-full rounded-xl border border-slate-300 bg-slate-50 px-4 py-3 text-center text-2xl font-bold tracking-[0.4em] text-slate-900 outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100"
            />

            <p class="mt-2 text-xs text-slate-500">
              O código é válido por 10 minutos e possui
              um limite de tentativas.
            </p>
          </div>

          <div>
            <label
              for="nova-senha"
              class="mb-2 block text-sm font-semibold text-slate-700"
            >
              Nova senha
            </label>

            <div class="flex gap-2">
              <input
                id="nova-senha"
                v-model="form.password"
                :type="mostrarSenha ? 'text' : 'password'"
                autocomplete="new-password"
                minlength="8"
                required
                placeholder="Mínimo de 8 caracteres"
                class="min-w-0 flex-1 rounded-xl border border-slate-300 bg-slate-50 px-4 py-3 text-slate-900 outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100"
              />

              <button
                type="button"
                class="rounded-xl border border-slate-300 px-3 text-sm text-slate-700 hover:bg-slate-50"
                @click="mostrarSenha = !mostrarSenha"
              >
                {{ mostrarSenha ? 'Ocultar' : 'Mostrar' }}
              </button>
            </div>
          </div>

          <div>
            <label
              for="confirmar-nova-senha"
              class="mb-2 block text-sm font-semibold text-slate-700"
            >
              Confirmar nova senha
            </label>

            <input
              id="confirmar-nova-senha"
              v-model="form.password_confirmation"
              :type="mostrarSenha ? 'text' : 'password'"
              autocomplete="new-password"
              minlength="8"
              required
              placeholder="Digite novamente"
              class="w-full rounded-xl border border-slate-300 bg-slate-50 px-4 py-3 text-slate-900 outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100"
            />
          </div>

          <button
            type="submit"
            :disabled="carregando"
            class="w-full rounded-xl bg-emerald-600 px-4 py-3 font-semibold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-60"
          >
            {{ carregando ? 'Validando...' : 'Redefinir senha' }}
          </button>

          <div class="flex flex-wrap justify-between gap-3 text-sm">
            <button
              type="button"
              :disabled="carregando"
              class="font-semibold text-emerald-700 hover:underline disabled:opacity-50"
              @click="solicitarCodigo"
            >
              Reenviar código
            </button>

            <button
              type="button"
              :disabled="carregando"
              class="font-medium text-slate-600 hover:underline disabled:opacity-50"
              @click="voltarParaEmail"
            >
              Alterar e-mail
            </button>
          </div>
        </form>

        <!-- ETAPA 3: SUCESSO -->
        <div
          v-else-if="etapa === 'concluido'"
          class="space-y-5 text-center"
        >
          <div class="text-5xl">✅</div>

          <h2 class="text-xl font-bold text-slate-900">
            Senha alterada!
          </h2>

          <p class="text-sm leading-6 text-slate-600">
            Sua senha foi redefinida com sucesso.
            Por segurança, as sessões anteriores
            foram encerradas.
          </p>

          <RouterLink
            to="/login"
            class="block rounded-xl bg-emerald-600 px-4 py-3 text-center font-semibold text-white hover:bg-emerald-700"
          >
            Fazer login
          </RouterLink>
        </div>

        <!-- MENSAGENS -->
        <div
          v-if="mensagem"
          class="mt-5 rounded-xl border p-4 text-sm"
          :class="
            tipoMensagem === 'erro'
              ? 'border-red-200 bg-red-50 text-red-700'
              : 'border-emerald-200 bg-emerald-50 text-emerald-800'
          "
          role="status"
          aria-live="polite"
        >
          {{ mensagem }}
        </div>

        <div
          v-if="etapa !== 'concluido'"
          class="mt-7 text-center"
        >
          <RouterLink
            to="/login"
            class="text-sm font-semibold text-emerald-700 hover:underline"
          >
            Voltar para o login
          </RouterLink>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { reactive, ref } from 'vue'
import { authService } from '../services/authService'

const etapa = ref('email')
const carregando = ref(false)
const mostrarSenha = ref(false)

const mensagem = ref('')
const tipoMensagem = ref('')

const form = reactive({
  email: '',
  codigo: '',
  password: '',
  password_confirmation: ''
})

function mostrarMensagem(tipo, texto) {
  tipoMensagem.value = tipo
  mensagem.value = texto
}

function limparMensagem() {
  mensagem.value = ''
  tipoMensagem.value = ''
}

function obterMensagemErro(error, padrao) {
  const erros = error.response?.data?.errors

  if (erros) {
    const primeiroErro = Object.values(erros)[0]?.[0]

    if (primeiroErro) {
      return primeiroErro
    }
  }

  return error.response?.data?.message || padrao
}

async function solicitarCodigo() {
  if (carregando.value) return

  limparMensagem()

  if (!form.email.trim()) {
    mostrarMensagem('erro', 'Informe seu e-mail.')
    return
  }

  carregando.value = true

  try {
    await authService.solicitarRecuperacao(
      form.email.trim().toLowerCase()
    )

    etapa.value = 'codigo'

    mostrarMensagem(
      'sucesso',
      'Se o e-mail estiver cadastrado, enviaremos um código de recuperação.'
    )
  } catch (error) {
    mostrarMensagem(
      'erro',
      obterMensagemErro(
        error,
        'Não foi possível processar sua solicitação.'
      )
    )
  } finally {
    carregando.value = false
  }
}

async function redefinirSenha() {
  if (carregando.value) return

  limparMensagem()

  if (!/^\d{6}$/.test(form.codigo)) {
    mostrarMensagem(
      'erro',
      'Digite um código válido de seis dígitos.'
    )
    return
  }

  if (form.password.length < 8) {
    mostrarMensagem(
      'erro',
      'Sua nova senha deve ter pelo menos 8 caracteres.'
    )
    return
  }

  if (form.password !== form.password_confirmation) {
    mostrarMensagem(
      'erro',
      'A confirmação da senha está diferente.'
    )
    return
  }

  carregando.value = true

  try {
    await authService.redefinirSenha({
      email: form.email.trim().toLowerCase(),
      codigo: form.codigo,
      password: form.password,
      password_confirmation: form.password_confirmation
    })

    form.codigo = ''
    form.password = ''
    form.password_confirmation = ''

    etapa.value = 'concluido'

    mostrarMensagem(
      'sucesso',
      'Sua senha foi alterada. Entre com a nova senha.'
    )
  } catch (error) {
    mostrarMensagem(
      'erro',
      obterMensagemErro(
        error,
        'Não foi possível redefinir a senha.'
      )
    )
  } finally {
    carregando.value = false
  }
}

function voltarParaEmail() {
  etapa.value = 'email'
  form.codigo = ''
  form.password = ''
  form.password_confirmation = ''
  limparMensagem()
}
</script>
