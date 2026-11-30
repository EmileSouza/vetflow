<template>
  <div class="min-h-screen bg-slate-100 px-4 py-10">
    <div class="mx-auto flex min-h-[80vh] max-w-lg items-center">
      <div
        class="w-full rounded-3xl border border-slate-200 bg-white p-7 shadow-xl sm:p-9"
      >
        <div class="mb-7 text-center">
          <div
            class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-emerald-100 text-3xl"
          >
            ✉️
          </div>

          <h1 class="text-3xl font-bold text-slate-900">
            Confirmar e-mail
          </h1>

          <p class="mt-3 text-sm leading-6 text-slate-600">
            Confirme que o endereço de e-mail pertence a você.
          </p>
        </div>

        <!-- Confirmação concluída -->
        <div
          v-if="confirmado"
          class="space-y-5 text-center"
        >
          <div class="text-5xl">✅</div>

          <h2 class="text-xl font-bold text-slate-900">
            E-mail confirmado!
          </h2>

          <p class="text-sm leading-6 text-slate-600">
            Seu endereço foi confirmado com sucesso.
            A aprovação do CRMV é uma etapa independente.
          </p>

          <RouterLink
            :to="{ name: destino }"
            class="block rounded-xl bg-emerald-600 px-4 py-3 font-semibold text-white hover:bg-emerald-700"
          >
            Continuar
          </RouterLink>
        </div>

        <!-- Confirmação pendente -->
        <div v-else class="space-y-5">
          <div
            class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-center"
          >
            <p class="text-xs text-slate-500">
              E-mail cadastrado
            </p>

            <p
              class="mt-1 break-all text-sm font-semibold text-slate-900"
            >
              {{ email || 'Não informado' }}
            </p>
          </div>

          <div
            class="rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm leading-6 text-blue-900"
          >
            Solicite um código e confira a caixa de entrada
            do Mailpit ou do serviço de e-mail configurado.
            Digite os seis números abaixo.
          </div>

          <button
            type="button"
            :disabled="carregandoEnvio || carregandoConfirmacao"
            class="w-full rounded-xl border border-emerald-300 bg-emerald-50 px-4 py-3 font-semibold text-emerald-800 hover:bg-emerald-100 disabled:cursor-not-allowed disabled:opacity-60"
            @click="enviarCodigo"
          >
            {{
              carregandoEnvio
                ? 'Enviando...'
                : codigoSolicitado
                  ? 'Reenviar código'
                  : 'Enviar código para meu e-mail'
            }}
          </button>

          <form
            class="space-y-5"
            @submit.prevent="confirmarCodigo"
          >
            <div>
              <label
                for="codigo-email"
                class="mb-2 block text-sm font-semibold text-slate-700"
              >
                Código de confirmação
              </label>

              <input
                id="codigo-email"
                v-model.trim="codigo"
                type="text"
                inputmode="numeric"
                autocomplete="one-time-code"
                required
                maxlength="6"
                pattern="[0-9]{6}"
                placeholder="000000"
                class="w-full rounded-xl border border-slate-300 bg-slate-50 px-4 py-3 text-center text-2xl font-bold tracking-[0.4em] text-slate-900 outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100"
              />

              <p class="mt-2 text-xs text-slate-500">
                O código expira em 10 minutos.
                Após cinco tentativas incorretas,
                será necessário solicitar outro.
              </p>
            </div>

            <button
              type="submit"
              :disabled="carregandoConfirmacao || carregandoEnvio"
              class="w-full rounded-xl bg-emerald-600 px-4 py-3 font-semibold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-60"
            >
              {{
                carregandoConfirmacao
                  ? 'Confirmando...'
                  : 'Confirmar e-mail'
              }}
            </button>
          </form>

          <p class="text-center text-xs leading-5 text-slate-500">
            Enquanto o e-mail não estiver confirmado,
            as funcionalidades profissionais permanecerão
            bloqueadas, mesmo com CRMV aprovado.
          </p>

          <RouterLink
            :to="{ name: 'Landing' }"
            class="block text-center text-sm font-medium text-slate-600 hover:underline"
          >
            Voltar ao início
          </RouterLink>
        </div>

        <!-- Mensagens -->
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

        <button
          type="button"
          :disabled="saindo"
          class="mt-6 w-full text-center text-sm font-medium text-slate-500 hover:underline disabled:opacity-60"
          @click="sair"
        >
          {{ saindo ? 'Saindo...' : 'Sair da conta' }}
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue'
import { useRouter } from 'vue-router'

import { useAuthStore } from '../stores/auth'
import { authService } from '../services/authService'

const auth = useAuthStore()
const router = useRouter()

const codigo = ref('')
const confirmado = ref(false)
const codigoSolicitado = ref(false)

const carregandoEnvio = ref(false)
const carregandoConfirmacao = ref(false)
const saindo = ref(false)

const mensagem = ref('')
const tipoMensagem = ref('')

const email = computed(() => auth.user?.email || '')

const destino = computed(() => {
  const veterinario = auth.user || {}

  const ativo =
    veterinario.ativo === true ||
    veterinario.ativo === 1 ||
    veterinario.ativo === '1'

  return (
    ativo &&
    veterinario.email_verified_at &&
    veterinario.status_crmv === 'aprovado'
  )
    ? 'Dashboard'
    : 'SituacaoCrmv'
})

function mostrarMensagem(tipo, texto) {
  tipoMensagem.value = tipo
  mensagem.value = texto
}

function obterMensagemErro(error, padrao) {
  const status = error.response?.status

  // Não mostrar mensagens internas de exceções
  // do Laravel, SMTP ou do servidor.
  if (!status || status >= 500) {
    return padrao
  }

  if (status === 429) {
    return 'Aguarde antes de solicitar ou tentar novamente.'
  }

  const erros = error.response?.data?.errors

  if (erros) {
    const primeiroErro = Object.values(erros)[0]?.[0]

    if (primeiroErro) {
      return primeiroErro
    }
  }

  return error.response?.data?.message || padrao
}

// Confere no Laravel se o e-mail realmente
// foi marcado como verificado.
async function sincronizarConfirmacao() {
  const { data } = await authService.me()
  const veterinario = data?.veterinario

  if (!veterinario?.id || !veterinario.email_verified_at) {
    return false
  }

  auth.login(auth.token, veterinario)
  confirmado.value = true

  return true
}

async function enviarCodigo() {
  if (
    carregandoEnvio.value ||
    carregandoConfirmacao.value ||
    confirmado.value
  ) {
    return
  }

  mensagem.value = ''
  carregandoEnvio.value = true

  try {
    await authService.solicitarCodigoVerificacao()

    codigoSolicitado.value = true

    mostrarMensagem(
      'sucesso',
      'Código solicitado. Confira sua caixa de entrada.'
    )
  } catch (error) {
    if (error.response?.status === 409) {
      try {
        if (await sincronizarConfirmacao()) {
          mostrarMensagem(
            'sucesso',
            'Este e-mail já está confirmado.'
          )
          return
        }
      } catch (consultaErro) {
        // A mensagem amigável será exibida abaixo.
      }
    }

    mostrarMensagem(
      'erro',
      obterMensagemErro(
        error,
        'Não foi possível enviar o código. Tente mais tarde.'
      )
    )
  } finally {
    carregandoEnvio.value = false
  }
}

async function confirmarCodigo() {
  if (
    carregandoConfirmacao.value ||
    carregandoEnvio.value ||
    confirmado.value
  ) {
    return
  }

  mensagem.value = ''

  if (!/^\d{6}$/.test(codigo.value)) {
    mostrarMensagem(
      'erro',
      'Digite um código válido de seis dígitos.'
    )
    return
  }

  carregandoConfirmacao.value = true

  try {
    await authService.confirmarEmail(codigo.value)

    const atualizado = await sincronizarConfirmacao()

    if (!atualizado) {
      mostrarMensagem(
        'erro',
        'O código foi aceito, mas não foi possível confirmar a atualização da conta. Atualize a página.'
      )
      return
    }

    codigo.value = ''

    mostrarMensagem(
      'sucesso',
      'Seu e-mail foi confirmado com sucesso!'
    )
  } catch (error) {
    if (error.response?.status === 409) {
      try {
        if (await sincronizarConfirmacao()) {
          mostrarMensagem(
            'sucesso',
            'Este e-mail já estava confirmado.'
          )
          return
        }
      } catch (consultaErro) {
        // A mensagem amigável será exibida abaixo.
      }
    }

    mostrarMensagem(
      'erro',
      obterMensagemErro(
        error,
        'Não foi possível confirmar o e-mail.'
      )
    )
  } finally {
    carregandoConfirmacao.value = false
  }
}

async function sair() {
  if (saindo.value) return

  saindo.value = true

  try {
    await authService.logout()
  } catch (error) {
    // Encerra a sessão local mesmo se o token expirou.
  } finally {
    auth.logout()

    await router.replace({
      name: 'Login'
    })

    saindo.value = false
  }
}
</script>
