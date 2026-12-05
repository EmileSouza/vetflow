<template>
  <div class="flex min-h-screen bg-[#F9FAFB]">
    <AppSidebar />

    <main class="min-w-0 flex-1">
      <AppHeader title="Cadastrar tutor" />

      <div class="p-6">
        <div
          class="mx-auto max-w-4xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm"
        >
          <h2 class="mb-2 text-xl font-semibold text-slate-900">
            Dados do tutor
          </h2>

          <p class="mb-6 text-sm text-slate-500">
            O cadastro ficará associado à sua conta profissional.
          </p>

          <form
            class="space-y-6"
            novalidate
            @submit.prevent="salvar"
          >
            <!-- NOME -->
            <div>
              <label
                for="tutor-nome"
                class="mb-2 block text-sm font-medium"
              >
                Nome completo *
              </label>

              <input
                id="tutor-nome"
                v-model.trim="form.nome"
                data-cy="tutor-nome"
                required
                maxlength="255"
                class="campo"
                :class="{ 'campo-invalido': mensagemErro('nome') }"
                :aria-invalid="Boolean(mensagemErro('nome'))"
                :aria-describedby="
                  mensagemErro('nome') ? 'tutor-nome-erro' : undefined
                "
                placeholder="Nome do tutor"
                @input="aoEditarCampo('nome')"
                @blur="aoSairDoCampo('nome')"
              />

              <p
                v-if="mensagemErro('nome')"
                id="tutor-nome-erro"
                role="alert"
                class="mensagem-erro"
              >
                {{ mensagemErro('nome') }}
              </p>
            </div>

            <div class="grid gap-5 md:grid-cols-2">
              <!-- CPF -->
              <div>
                <label
                  for="tutor-cpf"
                  class="mb-2 block text-sm font-medium"
                >
                  CPF *
                </label>

                <input
                  id="tutor-cpf"
                  :value="form.cpf"
                  data-cy="tutor-cpf"
                  required
                  maxlength="14"
                  inputmode="numeric"
                  class="campo"
                  :class="{ 'campo-invalido': mensagemErro('cpf') }"
                  :aria-invalid="Boolean(mensagemErro('cpf'))"
                  :aria-describedby="
                    mensagemErro('cpf')
                      ? 'tutor-cpf-erro tutor-cpf-ajuda'
                      : 'tutor-cpf-ajuda'
                  "
                  placeholder="000.000.000-00"
                  @input="atualizarCpf"
                  @blur="aoSairDoCampo('cpf')"
                />

                <p
                  v-if="mensagemErro('cpf')"
                  id="tutor-cpf-erro"
                  role="alert"
                  data-cy="tutor-cpf-erro"
                  class="mensagem-erro"
                >
                  {{ mensagemErro('cpf') }}
                </p>

                <p
                  id="tutor-cpf-ajuda"
                  class="mt-1 text-xs text-slate-500"
                >
                  11 números com dígitos verificadores válidos.
                </p>
              </div>

              <!-- CELULAR -->
              <div>
                <label
                  for="tutor-telefone"
                  class="mb-2 block text-sm font-medium"
                >
                  Celular com DDD *
                </label>

                <input
                  id="tutor-telefone"
                  :value="form.telefone"
                  data-cy="tutor-telefone"
                  required
                  maxlength="15"
                  inputmode="numeric"
                  type="tel"
                  class="campo"
                  :class="{ 'campo-invalido': mensagemErro('telefone') }"
                  :aria-invalid="Boolean(mensagemErro('telefone'))"
                  :aria-describedby="
                    mensagemErro('telefone')
                      ? 'tutor-telefone-erro tutor-telefone-ajuda'
                      : 'tutor-telefone-ajuda'
                  "
                  placeholder="(31) 98765-4321"
                  @input="atualizarCelular"
                  @blur="aoSairDoCampo('telefone')"
                />

                <p
                  v-if="mensagemErro('telefone')"
                  id="tutor-telefone-erro"
                  role="alert"
                  class="mensagem-erro"
                >
                  {{ mensagemErro('telefone') }}
                </p>

                <p
                  id="tutor-telefone-ajuda"
                  class="mt-1 text-xs text-slate-500"
                >
                  Dois números do DDD e nove do celular.
                </p>
              </div>
            </div>

            <!-- EMAIL -->
            <div>
              <label
                for="tutor-email"
                class="mb-2 block text-sm font-medium"
              >
                E-mail *
              </label>

              <input
                id="tutor-email"
                v-model.trim="form.email"
                data-cy="tutor-email"
                required
                type="email"
                maxlength="255"
                class="campo"
                :class="{ 'campo-invalido': mensagemErro('email') }"
                :aria-invalid="Boolean(mensagemErro('email'))"
                :aria-describedby="
                  mensagemErro('email') ? 'tutor-email-erro' : undefined
                "
                placeholder="tutor@email.com"
                @input="aoEditarCampo('email')"
                @blur="aoSairDoCampo('email')"
              />

              <p
                v-if="mensagemErro('email')"
                id="tutor-email-erro"
                role="alert"
                class="mensagem-erro"
              >
                {{ mensagemErro('email') }}
              </p>
            </div>

            <!-- ENDERECO -->
            <div class="border-t border-slate-200 pt-6">
              <h3 class="text-lg font-semibold text-slate-900">
                Endereço do tutor
              </h3>

              <p class="mb-5 mt-1 text-sm text-slate-500">
                Digite o CEP para preencher automaticamente o endereço.
              </p>

              <!-- CEP -->
              <div class="mb-5 flex flex-wrap items-end gap-3">
                <div class="w-full max-w-xs">
                  <label
                    for="tutor-cep"
                    class="mb-2 block text-sm font-medium"
                  >
                    CEP
                  </label>

                  <input
                    id="tutor-cep"
                    :value="endereco.cep"
                    data-cy="tutor-cep"
                    maxlength="9"
                    inputmode="numeric"
                    class="campo"
                    :class="{ 'campo-invalido': mensagemErro('cep') }"
                    :aria-invalid="Boolean(mensagemErro('cep'))"
                    :aria-describedby="
                      mensagemErro('cep') ? 'tutor-cep-erro' : undefined
                    "
                    placeholder="00000-000"
                    @input="atualizarCep"
                    @blur="buscarCep"
                  />

                  <p
                    v-if="mensagemErro('cep')"
                    id="tutor-cep-erro"
                    role="alert"
                    data-cy="tutor-cep-erro"
                    class="mensagem-erro"
                  >
                    {{ mensagemErro('cep') }}
                  </p>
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

              <!-- ENDERECO ESTRUTURADO -->
              <div class="grid gap-5 md:grid-cols-2">
                <div class="md:col-span-2">
                  <label
                    for="tutor-logradouro"
                    class="mb-2 block text-sm font-medium"
                  >
                    Logradouro
                  </label>

                  <input
                    id="tutor-logradouro"
                    v-model.trim="endereco.logradouro"
                    maxlength="255"
                    class="campo"
                    placeholder="Rua, avenida..."
                    @input="limparErroServidor('endereco')"
                  />
                </div>

                <div>
                  <label
                    for="tutor-numero"
                    class="mb-2 block text-sm font-medium"
                  >
                    Número
                  </label>

                  <input
                    id="tutor-numero"
                    v-model.trim="endereco.numero"
                    maxlength="20"
                    class="campo"
                    placeholder="125 ou S/N"
                    @input="limparErroServidor('endereco')"
                  />
                </div>

                <div>
                  <label
                    for="tutor-complemento"
                    class="mb-2 block text-sm font-medium"
                  >
                    Complemento
                  </label>

                  <input
                    id="tutor-complemento"
                    v-model.trim="endereco.complemento"
                    maxlength="100"
                    class="campo"
                    placeholder="Casa, apartamento, bloco..."
                    @input="limparErroServidor('endereco')"
                  />
                </div>

                <div>
                  <label
                    for="tutor-bairro"
                    class="mb-2 block text-sm font-medium"
                  >
                    Bairro
                  </label>

                  <input
                    id="tutor-bairro"
                    v-model.trim="endereco.bairro"
                    maxlength="100"
                    class="campo"
                    @input="limparErroServidor('endereco')"
                  />
                </div>

                <div>
                  <label
                    for="tutor-cidade"
                    class="mb-2 block text-sm font-medium"
                  >
                    Cidade
                  </label>

                  <input
                    id="tutor-cidade"
                    v-model.trim="endereco.cidade"
                    maxlength="100"
                    class="campo"
                    @input="limparErroServidor('endereco')"
                  />
                </div>

                <div>
                  <label
                    for="tutor-uf"
                    class="mb-2 block text-sm font-medium"
                  >
                    UF
                  </label>

                  <input
                    id="tutor-uf"
                    :value="endereco.uf"
                    maxlength="2"
                    class="campo"
                    placeholder="MG"
                    @input="atualizarUf"
                  />
                </div>
              </div>

              <!-- ENDERECO MANUAL -->
              <div class="mt-5">
                <label
                  for="tutor-endereco"
                  class="mb-2 block text-sm font-medium"
                >
                  Endereço completo (alternativa manual)
                </label>

                <textarea
                  id="tutor-endereco"
                  v-model.trim="form.enderecoManual"
                  rows="2"
                  class="campo"
                  :class="{ 'campo-invalido': mensagemErro('endereco') }"
                  :aria-invalid="Boolean(mensagemErro('endereco'))"
                  :aria-describedby="
                    mensagemErro('endereco')
                      ? 'tutor-endereco-erro'
                      : undefined
                  "
                  placeholder="Use este campo caso prefira informar o endereço manualmente."
                  @input="limparErroServidor('endereco')"
                ></textarea>

                <p
                  v-if="mensagemErro('endereco')"
                  id="tutor-endereco-erro"
                  role="alert"
                  class="mensagem-erro"
                >
                  {{ mensagemErro('endereco') }}
                </p>

                <p class="mt-1 text-xs text-slate-500">
                  Se preencher os campos acima, eles terão preferência
                  sobre este texto.
                </p>
              </div>
            </div>

            <!-- ERRO GERAL -->
            <div
              v-if="erro"
              role="alert"
              class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700"
            >
              {{ erro }}
            </div>

            <!-- ACOES -->
            <div
              class="flex justify-end gap-3 border-t border-slate-100 pt-5"
            >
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

// Dados do tutor.
const form = reactive({
  nome: '',
  cpf: '',
  telefone: '',
  email: '',
  enderecoManual: ''
})

// Dados do endereco.
const endereco = reactive({
  cep: '',
  logradouro: '',
  numero: '',
  complemento: '',
  bairro: '',
  cidade: '',
  uf: ''
})

// Erros locais de validacao.
const erros = reactive({
  nome: '',
  cpf: '',
  telefone: '',
  email: '',
  cep: '',
  endereco: ''
})

// Erros retornados pelo Laravel.
const errosServidor = reactive({
  nome: '',
  cpf: '',
  telefone: '',
  email: '',
  cep: '',
  endereco: ''
})

// Controla quais campos ja foram verificados.
const camposTocados = reactive({
  nome: false,
  cpf: false,
  telefone: false,
  email: false,
  cep: false
})

// Retorna o erro especifico para cada campo.
function mensagemErro(campo) {
  if (campo === 'cep') {
    return (
      errosServidor.cep ||
      erros.cep ||
      erroCep.value
    )
  }

  return errosServidor[campo] || erros[campo] || ''
}

// Remove o erro da API quando o usuario altera o campo.
function limparErroServidor(campo) {
  if (campo in errosServidor) {
    errosServidor[campo] = ''
  }

  erro.value = ''
}

// Validacoes locais.
function validarCampo(campo) {
  let mensagem = ''

  if (campo === 'nome') {
    if (!form.nome.trim()) {
      mensagem = 'Informe o nome completo do tutor.'
    }
  }

  if (campo === 'cpf') {
    if (!somenteNumeros(form.cpf)) {
      mensagem = 'Informe o CPF do tutor.'
    } else if (!cpfValido(form.cpf)) {
      mensagem = 'CPF inválido. Confira os 11 números informados.'
    }
  }

  if (campo === 'telefone') {
    if (!somenteNumeros(form.telefone)) {
      mensagem = 'Informe o celular do tutor.'
    } else if (!celularValido(form.telefone)) {
      mensagem =
        'Informe um celular válido com DDD, no formato (31) 98765-4321.'
    }
  }

  if (campo === 'email') {
    const email = form.email.trim()

    if (!email) {
      mensagem = 'Informe o e-mail do tutor.'
    } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
      mensagem = 'Informe um endereço de e-mail válido.'
    }
  }

  if (campo === 'cep') {
    // O CEP permanece opcional.
    if (endereco.cep && !cepValido(endereco.cep)) {
      mensagem = 'O CEP precisa ter exatamente 8 números.'
    }
  }

  erros[campo] = mensagem

  return !mensagem
}

// Revalida o campo enquanto o usuario o corrige,
// mas so depois de ele ja ter sido verificado.
function aoEditarCampo(campo) {
  limparErroServidor(campo)

  if (camposTocados[campo]) {
    validarCampo(campo)
  }
}

// Valida quando o usuario sai do campo.
function aoSairDoCampo(campo) {
  camposTocados[campo] = true
  validarCampo(campo)
}

// Mantem a mascara de CPF existente.
function atualizarCpf(evento) {
  const valor = formatarCpf(evento.target.value)

  form.cpf = valor
  evento.target.value = valor

  aoEditarCampo('cpf')
}

// Mantem a mascara de celular existente.
function atualizarCelular(evento) {
  const valor = formatarCelular(evento.target.value)

  form.telefone = valor
  evento.target.value = valor

  aoEditarCampo('telefone')
}

// Mantem a mascara de CEP existente.
function atualizarCep(evento) {
  const valor = formatarCep(evento.target.value)

  endereco.cep = valor
  evento.target.value = valor

  erroCep.value = ''

  aoEditarCampo('cep')
}

// Mantem a UF em letras maiusculas.
function atualizarUf(evento) {
  const valor = evento.target.value
    .replace(/[^a-z]/gi, '')
    .slice(0, 2)
    .toUpperCase()

  endereco.uf = valor
  evento.target.value = valor

  limparErroServidor('endereco')
}

// Busca automatica de endereco pelo ViaCEP.
async function buscarCep() {
  const cep = somenteNumeros(endereco.cep)

  erroCep.value = ''
  camposTocados.cep = true

  if (!cep) {
    erros.cep = ''
    return
  }

  if (!validarCampo('cep')) {
    return
  }

  if (buscandoCep.value) {
    return
  }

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

    // Evita preencher um endereco antigo quando
    // o usuario altera o CEP durante a consulta.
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

    limparErroServidor('endereco')

    // Numero e complemento continuam editaveis.
  } catch (error) {
    // Ignora erro de uma busca que ficou antiga.
    if (somenteNumeros(endereco.cep) !== cep) {
      return
    }

    erroCep.value =
      'Não foi possível buscar o CEP. Preencha o endereço manualmente.'
  } finally {
    buscandoCep.value = false
  }
}

// Preserva a montagem do endereco atual.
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

// Captura mensagens de validacao da API quando
// o Laravel disponibiliza os erros por campo.
function aplicarErrosServidor(error) {
  const dadosErros =
    error?.errors ||
    error?.data?.errors ||
    error?.response?.data?.errors

  if (!dadosErros || typeof dadosErros !== 'object') {
    return
  }

  for (const [campo, mensagens] of Object.entries(dadosErros)) {
    if (!(campo in errosServidor)) {
      continue
    }

    errosServidor[campo] = Array.isArray(mensagens)
      ? String(mensagens[0] || '')
      : String(mensagens || '')

    if (campo in camposTocados) {
      camposTocados[campo] = true
    }
  }
}

// Salva o tutor.
async function salvar() {
  if (salvando.value || buscandoCep.value) {
    return
  }

  erro.value = ''

  const campos = [
    'nome',
    'cpf',
    'telefone',
    'email',
    'cep'
  ]

  // Todos os campos sao verificados ao tentar salvar.
  const resultados = campos.map((campo) => {
    camposTocados[campo] = true
    return validarCampo(campo)
  })

  const formularioValido = resultados.every(Boolean)

  if (!formularioValido) {
    erro.value =
      'Corrija os campos destacados em vermelho antes de salvar.'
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
    aplicarErrosServidor(error)

    erro.value =
      error?.message ||
      'Não foi possível cadastrar o tutor. Confira os dados e tente novamente.'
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
  transition:
    border-color 0.15s ease,
    box-shadow 0.15s ease;
}

.campo:focus {
  border-color: #10b981;
  box-shadow: 0 0 0 3px #d1fae5;
}

/* Destaque visual dos campos invalidos. */
.campo.campo-invalido {
  border: 2px solid #dc2626;
  background-color: #fffafa;
}

/* O campo continua vermelho mesmo com foco. */
.campo.campo-invalido:focus {
  border-color: #dc2626;
  box-shadow: 0 0 0 3px #fee2e2;
}

.mensagem-erro {
  margin-top: 0.375rem;
  color: #b91c1c;
  font-size: 0.75rem;
  line-height: 1.25rem;
  font-weight: 500;
}
</style>
