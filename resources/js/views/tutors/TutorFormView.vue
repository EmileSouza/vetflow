<template>
  <div class="flex min-h-screen bg-[#F9FAFB]">
    <AppSidebar />

    <main class="min-w-0 flex-1">
      <AppHeader title="Cadastrar tutor" />

      <div class="p-6">
        <div class="mx-auto max-w-4xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
          <h2 class="mb-2 text-xl font-semibold text-slate-900">
            Dados do tutor
          </h2>

          <p class="mb-6 text-sm text-slate-500">
            O cadastro ficará associado à sua conta profissional.
          </p>

          <form class="space-y-6" @submit.prevent="salvar">
            <div>
              <label for="tutor-nome" class="mb-2 block text-sm font-medium">
                Nome completo *
              </label>

              <input
                id="tutor-nome"
                v-model.trim="form.nome"
                required
                maxlength="255"
                class="campo"
                placeholder="Nome do tutor"
              />
            </div>

            <div class="grid gap-5 md:grid-cols-2">
              <div>
                <label for="tutor-cpf" class="mb-2 block text-sm font-medium">
                  CPF *
                </label>

                <input
                  id="tutor-cpf"
                  :value="form.cpf"
                  required
                  maxlength="14"
                  inputmode="numeric"
                  class="campo"
                  placeholder="000.000.000-00"
                  @input="form.cpf = formatarCpf($event.target.value)"
                />

                <p class="mt-1 text-xs text-slate-500">
                  11 números com dígitos verificadores válidos.
                </p>
              </div>

              <div>
                <label for="tutor-telefone" class="mb-2 block text-sm font-medium">
                  Celular com DDD *
                </label>

                <input
                  id="tutor-telefone"
                  :value="form.telefone"
                  required
                  maxlength="15"
                  inputmode="numeric"
                  type="tel"
                  class="campo"
                  placeholder="(31) 98765-4321"
                  @input="form.telefone = formatarCelular($event.target.value)"
                />

                <p class="mt-1 text-xs text-slate-500">
                  Dois números do DDD e nove do celular.
                </p>
              </div>
            </div>

            <div>
              <label for="tutor-email" class="mb-2 block text-sm font-medium">
                E-mail *
              </label>

              <input
                id="tutor-email"
                v-model.trim="form.email"
                required
                type="email"
                maxlength="255"
                class="campo"
                placeholder="tutor@email.com"
              />
            </div>

            <div class="border-t border-slate-200 pt-6">
              <h3 class="text-lg font-semibold text-slate-900">
                Endereço do tutor
              </h3>

              <p class="mb-5 mt-1 text-sm text-slate-500">
                Digite o CEP para preencher automaticamente o endereço.
              </p>

              <div class="mb-5 flex flex-wrap items-end gap-3">
                <div class="w-full max-w-xs">
                  <label for="tutor-cep" class="mb-2 block text-sm font-medium">
                    CEP
                  </label>

                  <input
                    id="tutor-cep"
                    :value="endereco.cep"
                    maxlength="9"
                    inputmode="numeric"
                    class="campo"
                    placeholder="00000-000"
                    @input="endereco.cep = formatarCep($event.target.value)"
                    @blur="buscarCep"
                  />
                </div>

                <button
                  type="button"
                  :disabled="buscandoCep"
                  class="rounded-lg bg-blue-600 px-5 py-3 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-60"
                  @click="buscarCep"
                >
                  {{ buscandoCep ? 'Buscando...' : 'Buscar CEP' }}
                </button>
              </div>

              <p
                v-if="erroCep"
                role="alert"
                class="mb-4 text-sm text-red-700"
              >
                {{ erroCep }}
              </p>

              <div class="grid gap-5 md:grid-cols-2">
                <div class="md:col-span-2">
                  <label for="tutor-logradouro" class="mb-2 block text-sm font-medium">
                    Logradouro
                  </label>

                  <input
                    id="tutor-logradouro"
                    v-model.trim="endereco.logradouro"
                    maxlength="255"
                    class="campo"
                    placeholder="Rua, avenida..."
                  />
                </div>

                <div>
                  <label for="tutor-numero" class="mb-2 block text-sm font-medium">
                    Número
                  </label>

                  <input
                    id="tutor-numero"
                    v-model.trim="endereco.numero"
                    maxlength="20"
                    class="campo"
                    placeholder="125 ou S/N"
                  />
                </div>

                <div>
                  <label for="tutor-complemento" class="mb-2 block text-sm font-medium">
                    Complemento
                  </label>

                  <input
                    id="tutor-complemento"
                    v-model.trim="endereco.complemento"
                    maxlength="100"
                    class="campo"
                    placeholder="Casa, apartamento, bloco..."
                  />
                </div>

                <div>
                  <label for="tutor-bairro" class="mb-2 block text-sm font-medium">
                    Bairro
                  </label>

                  <input
                    id="tutor-bairro"
                    v-model.trim="endereco.bairro"
                    maxlength="100"
                    class="campo"
                  />
                </div>

                <div>
                  <label for="tutor-cidade" class="mb-2 block text-sm font-medium">
                    Cidade
                  </label>

                  <input
                    id="tutor-cidade"
                    v-model.trim="endereco.cidade"
                    maxlength="100"
                    class="campo"
                  />
                </div>

                <div>
                  <label for="tutor-uf" class="mb-2 block text-sm font-medium">
                    UF
                  </label>

                  <input
                    id="tutor-uf"
                    :value="endereco.uf"
                    maxlength="2"
                    class="campo"
                    placeholder="MG"
                    @input="endereco.uf = $event.target.value.replace(/[^a-z]/gi, '').slice(0, 2).toUpperCase()"
                  />
                </div>
              </div>

              <div class="mt-5">
                <label for="tutor-endereco" class="mb-2 block text-sm font-medium">
                  Endereço completo (alternativa manual)
                </label>

                <textarea
                  id="tutor-endereco"
                  v-model.trim="form.enderecoManual"
                  rows="2"
                  class="campo"
                  placeholder="Use este campo caso prefira informar o endereço manualmente."
                />

                <p class="mt-1 text-xs text-slate-500">
                  Se preencher os campos acima, eles terão preferência
                  sobre este texto.
                </p>
              </div>
            </div>

            <div
              v-if="erro"
              role="alert"
              class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700"
            >
              {{ erro }}
            </div>

            <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
              <RouterLink
                to="/tutores"
                class="rounded-lg border border-slate-200 px-5 py-3 text-sm font-semibold text-slate-700"
              >
                Cancelar
              </RouterLink>

              <button
                type="submit"
                :disabled="salvando || buscandoCep"
                class="rounded-lg bg-emerald-600 px-5 py-3 text-sm font-semibold text-white hover:bg-emerald-700 disabled:opacity-60"
              >
                {{ salvando ? 'Salvando...' : 'Salvar tutor' }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </main>
  </div>
</template>

<script setup>
import { reactive, ref } from 'vue'
import { useRouter } from 'vue-router'

import AppSidebar from '../../components/layout/AppSidebar.vue'
import AppHeader from '../../components/layout/AppHeader.vue'
import { profissionalApi } from '../../services/profissionalApi'

import {
  somenteNumeros,
  formatarCpf,
  cpfValido,
  formatarCelular,
  celularValido,
  formatarCep,
  cepValido
} from '../../utils/validacoesBr'

const router = useRouter()

const salvando = ref(false)
const buscandoCep = ref(false)
const erro = ref('')
const erroCep = ref('')

const form = reactive({
  nome: '',
  cpf: '',
  telefone: '',
  email: '',
  enderecoManual: ''
})

const endereco = reactive({
  cep: '',
  logradouro: '',
  numero: '',
  complemento: '',
  bairro: '',
  cidade: '',
  uf: ''
})

async function buscarCep() {
  const cep = somenteNumeros(endereco.cep)

  erroCep.value = ''

  if (!cep) return

  if (!cepValido(cep)) {
    erroCep.value = 'O CEP precisa ter exatamente 8 números.'
    return
  }

  if (buscandoCep.value) return

  buscandoCep.value = true

  try {
    const resposta = await fetch(
      `https://viacep.com.br/ws/${cep}/json/`,
      {
        headers: {
          Accept: 'application/json'
        }
      }
    )

    if (!resposta.ok) {
      throw new Error('Não foi possível consultar o CEP.')
    }

    const dados = await resposta.json()

    // Evita preencher endereço antigo se
    // o usuário mudou o CEP durante a busca.
    if (somenteNumeros(endereco.cep) !== cep) {
      return
    }

    if (dados.erro) {
      erroCep.value = 'CEP não encontrado.'
      return
    }

    endereco.logradouro = dados.logradouro || ''
    endereco.bairro = dados.bairro || ''
    endereco.cidade = dados.localidade || ''
    endereco.uf = dados.uf || ''

    // Número e complemento continuam editáveis.
  } catch (error) {
    erroCep.value =
      'Não foi possível buscar o CEP. Preencha o endereço manualmente.'
  } finally {
    buscandoCep.value = false
  }
}

function montarEndereco() {
  const possuiEnderecoEstruturado = [
    endereco.logradouro,
    endereco.numero,
    endereco.bairro,
    endereco.cidade,
    endereco.uf
  ].some((valor) => Boolean(valor.trim()))

  if (!possuiEnderecoEstruturado) {
    return form.enderecoManual.trim() || null
  }

  const partes = [
    endereco.logradouro,
    endereco.numero,
    endereco.complemento,
    endereco.bairro,
    endereco.cidade && endereco.uf
      ? `${endereco.cidade}/${endereco.uf}`
      : endereco.cidade || endereco.uf,
    endereco.cep ? `CEP ${endereco.cep}` : ''
  ]

  return partes.filter(Boolean).join(', ')
}

async function salvar() {
  if (salvando.value || buscandoCep.value) return

  erro.value = ''

  if (!cpfValido(form.cpf)) {
    erro.value = 'Informe um CPF válido com 11 números.'
    return
  }

  if (!celularValido(form.telefone)) {
    erro.value =
      'Informe um celular válido com DDD, no formato (31) 98765-4321.'
    return
  }

  if (endereco.cep && !cepValido(endereco.cep)) {
    erro.value = 'O CEP precisa ter 8 números.'
    return
  }

  salvando.value = true

  try {
    await profissionalApi('tutores', {
      method: 'POST',
      body: {
        nome: form.nome.trim(),
        cpf: formatarCpf(form.cpf),
        telefone: formatarCelular(form.telefone),
        email: form.email.trim().toLowerCase(),
        endereco: montarEndereco()
      }
    })

    await router.push('/tutores')
  } catch (error) {
    erro.value = error.message
  } finally {
    salvando.value = false
  }
}
</script>

<style scoped>
.campo {
  width: 100%;
  border: 1px solid #cbd5e1;
  border-radius: 0.75rem;
  background: #f8fafc;
  padding: 0.75rem 1rem;
  color: #0f172a;
  outline: none;
}

.campo:focus {
  border-color: #10b981;
  box-shadow: 0 0 0 3px #d1fae5;
}
</style>
