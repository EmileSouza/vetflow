<template>
  <div class="perfil-layout">
    <AppSidebar />

    <main class="perfil-main">
      <AppHeader title="Meu Perfil" />

      <div class="perfil-container">
        <!-- Cabeçalho -->
        <header class="pagina-cabecalho">
          <div>
            <h2>Meu perfil profissional</h2>

            <p>
              Gerencie suas informações pessoais e profissionais.
            </p>
          </div>

          <button
            type="button"
            class="botao-secundario"
            :disabled="ocupado || editando || !!fotoSelecionada"
            @click="carregarPerfil"
          >
            Atualizar dados
          </button>
        </header>

        <!-- Carregamento -->
        <div
          v-if="carregando"
          class="perfil-card mensagem-central"
          role="status"
        >
          Carregando seu perfil...
        </div>

        <!-- Erros gerais -->
        <div
          v-if="erroGeral"
          class="mensagem-erro"
          role="alert"
        >
          {{ erroGeral }}
        </div>

        <template v-if="perfil && !carregando">
          <!-- Identificação profissional -->
          <section class="perfil-hero">
            <div class="hero-identificacao">
              <AppAvatar
                :src="previewFoto || perfil.foto_publica_url || ''"
                :name="perfil.nome"
                :size="92"
                type="person"
                :decorative="false"
                data-cy="perfil-avatar"
              />

              <div class="hero-dados">
                <h3>{{ perfil.nome }}</h3>

                <p>Médico veterinário</p>

                <p>
                  {{
                    perfil.especialidade ||
                    'Especialidade não informada'
                  }}
                </p>

                <div class="hero-status">
                  <span
                    class="status-hero"
                    :class="{ 'status-atencao': !contaAtiva }"
                  >
                    {{ contaAtiva ? 'Conta ativa' : 'Conta inativa' }}
                  </span>

                  <span
                    class="status-hero"
                    :class="{
                      'status-atencao':
                        perfil.status_crmv !== 'aprovado'
                    }"
                  >
                    CRMV {{ situacaoCrmv.toLowerCase() }}
                  </span>
                </div>
              </div>
            </div>

            <div class="foto-acoes">
              <input
                ref="inputFoto"
                type="file"
                accept="image/jpeg,image/png,image/webp"
                hidden
                @change="selecionarFoto"
              />

              <button
                type="button"
                class="botao-hero"
                data-cy="perfil-alterar-foto"
                :disabled="ocupado"
                @click="inputFoto?.click()"
              >
                Alterar foto
              </button>

              <button
                v-if="perfil.foto_publica_url && !fotoSelecionada"
                type="button"
                class="botao-hero"
                :disabled="ocupado"
                @click="confirmandoRemocao = true"
              >
                Remover foto
              </button>

              <template v-if="fotoSelecionada">
                <button
                  type="button"
                  class="botao-hero"
                  data-cy="perfil-salvar-foto"
                  :disabled="ocupado"
                  @click="salvarFoto"
                >
                  {{ operacaoFoto ? 'Enviando...' : 'Salvar foto' }}
                </button>

                <button
                  type="button"
                  class="botao-hero"
                  :disabled="ocupado"
                  @click="limparFoto"
                >
                  Cancelar
                </button>
              </template>
            </div>

            <small class="foto-ajuda">
              JPG, PNG ou WebP. Máximo de 2 MB.
            </small>

            <div
              v-if="erroFoto"
              class="mensagem-erro"
              role="alert"
            >
              {{ erroFoto }}
            </div>

            <div
              v-if="confirmandoRemocao"
              class="confirmacao-foto"
            >
              <p>Deseja remover sua foto de perfil?</p>

              <div class="grupo-botoes">
                <button
                  type="button"
                  class="botao-hero"
                  :disabled="ocupado"
                  @click="confirmandoRemocao = false"
                >
                  Manter foto
                </button>

                <button
                  type="button"
                  class="botao-perigo"
                  :disabled="ocupado"
                  @click="removerFoto"
                >
                  Confirmar remoção
                </button>
              </div>
            </div>
          </section>

          <!-- Formulário do perfil -->
          <form
            class="perfil-card"
            @submit.prevent="salvarPerfil"
          >
            <div class="card-cabecalho">
              <div class="card-titulo">
                <AppIcon name="user" :size="22" />
                <h3>Dados pessoais</h3>
              </div>

              <button
                v-if="!editando"
                type="button"
                class="botao-secundario"
                data-cy="perfil-editar"
                :disabled="ocupado"
                @click="iniciarEdicao"
              >
                Editar perfil
              </button>
            </div>

            <div class="grade-campos">
              <label>
                Nome completo *

                <input
                  v-model.trim="form.nome"
                  data-cy="perfil-nome"
                  class="campo-perfil"
                  :class="{ 'campo-invalido': erros.nome }"
                  :readonly="!editando"
                  :disabled="ocupado"
                  :aria-invalid="Boolean(erros.nome)"
                  maxlength="255"
                  required
                  @input="limparErro('nome')"
                />

                <span v-if="erros.nome" class="erro-campo">
                  {{ erros.nome }}
                </span>
              </label>

              <label>
                Telefone

                <input
                  v-model.trim="form.telefone"
                  data-cy="perfil-telefone"
                  class="campo-perfil"
                  :class="{ 'campo-invalido': erros.telefone }"
                  :readonly="!editando"
                  :disabled="ocupado"
                  :aria-invalid="Boolean(erros.telefone)"
                  type="tel"
                  placeholder="Não informado"
                  maxlength="30"
                  @input="limparErro('telefone')"
                />

                <span v-if="erros.telefone" class="erro-campo">
                  {{ erros.telefone }}
                </span>
              </label>

              <label class="campo-largo">
                E-mail

                <input
                  :value="perfil.email"
                  data-cy="perfil-email"
                  class="campo-perfil campo-protegido"
                  type="email"
                  readonly
                />

                <span class="campo-ajuda">
                  E-mail protegido para segurança da conta.
                </span>
              </label>

              <label class="campo-largo">
                Especialidade

                <input
                  v-model.trim="form.especialidade"
                  data-cy="perfil-especialidade"
                  class="campo-perfil"
                  :class="{ 'campo-invalido': erros.especialidade }"
                  :readonly="!editando"
                  :disabled="ocupado"
                  :aria-invalid="Boolean(erros.especialidade)"
                  maxlength="255"
                  placeholder="Não informada"
                  @input="limparErro('especialidade')"
                />

                <span
                  v-if="erros.especialidade"
                  class="erro-campo"
                >
                  {{ erros.especialidade }}
                </span>
              </label>

              <label>
                Cidade *

                <input
                  v-model.trim="form.cidade"
                  data-cy="perfil-cidade"
                  class="campo-perfil"
                  :class="{ 'campo-invalido': erros.cidade }"
                  :readonly="!editando"
                  :disabled="ocupado"
                  :aria-invalid="Boolean(erros.cidade)"
                  maxlength="100"
                  placeholder="Não informada"
                  required
                  @input="limparErro('cidade')"
                />

                <span v-if="erros.cidade" class="erro-campo">
                  {{ erros.cidade }}
                </span>
              </label>

              <label>
                Estado (UF) *

                <select
                  v-model="form.uf"
                  data-cy="perfil-uf"
                  class="campo-perfil"
                  :class="{ 'campo-invalido': erros.uf }"
                  :disabled="!editando || ocupado"
                  :aria-invalid="Boolean(erros.uf)"
                  required
                  @change="limparErro('uf')"
                >
                  <option value="">
                    Selecione
                  </option>

                  <option
                    v-for="uf in estados"
                    :key="uf"
                    :value="uf"
                  >
                    {{ uf }}
                  </option>
                </select>

                <span v-if="erros.uf" class="erro-campo">
                  {{ erros.uf }}
                </span>
              </label>
            </div>

            <div
              v-if="editando"
              class="formulario-acoes"
            >
              <button
                type="button"
                class="botao-secundario"
                :disabled="ocupado"
                @click="cancelarEdicao"
              >
                Cancelar
              </button>

              <button
                type="submit"
                data-cy="perfil-salvar"
                class="botao-principal"
                :disabled="ocupado"
              >
                {{
                  salvando
                    ? 'Salvando...'
                    : 'Salvar alterações'
                }}
              </button>
            </div>
          </form>

          <!-- Registro profissional -->
          <section class="perfil-card">
            <div class="card-cabecalho">
              <div class="card-titulo">
                <AppIcon name="clipboard" :size="22" />
                <h3>Registro profissional</h3>
              </div>
            </div>

            <div class="grade-campos">
              <label>
                Número do CRMV

                <input
                  :value="perfil.crmv || 'Não informado'"
                  class="campo-perfil campo-protegido"
                  data-cy="perfil-crmv"
                  readonly
                />
              </label>

              <label>
                UF do CRMV

                <input
                  :value="perfil.crmv_uf || 'Não informada'"
                  class="campo-perfil campo-protegido"
                  readonly
                />
              </label>
            </div>

            <p class="campo-ajuda">
              O registro profissional e sua aprovação
              são protegidos contra alterações nesta página.
            </p>
          </section>

          <!-- Situação da conta -->
          <section class="perfil-card">
            <div class="card-cabecalho">
              <div class="card-titulo">
                <AppIcon name="user" :size="22" />
                <h3>Situação da conta</h3>
              </div>
            </div>

            <div class="grade-status">
              <div class="status-card">
                <span>Conta profissional</span>

                <strong
                  class="selo"
                  :class="contaAtiva ? 'selo-verde' : 'selo-vermelho'"
                >
                  {{ contaAtiva ? 'Ativa' : 'Inativa' }}
                </strong>
              </div>

              <div class="status-card">
                <span>Verificação de e-mail</span>

                <strong
                  class="selo"
                  :class="
                    perfil.email_verified_at
                      ? 'selo-verde'
                      : 'selo-amarelo'
                  "
                >
                  {{
                    perfil.email_verified_at
                      ? 'Confirmado'
                      : 'Não confirmado'
                  }}
                </strong>
              </div>

              <div class="status-card">
                <span>Registro profissional</span>

                <strong
                  class="selo"
                  :class="
                    perfil.status_crmv === 'aprovado'
                      ? 'selo-verde'
                      : 'selo-amarelo'
                  "
                >
                  {{ situacaoCrmv }}
                </strong>
              </div>
            </div>
          </section>

          <RouterLink
            to="/dashboard"
            class="link-voltar"
          >
            ← Voltar ao Dashboard
          </RouterLink>
        </template>

        <!-- Mensagem temporária de sucesso -->
        <Transition name="mensagem">
          <div
            v-if="sucesso"
            class="perfil-sucesso"
            data-cy="perfil-sucesso"
            role="status"
            aria-live="polite"
          >
            {{ sucesso }}
          </div>
        </Transition>
      </div>
    </main>
  </div>
</template>

<script setup>
import {
  computed,
  onMounted,
  onBeforeUnmount,
  reactive,
  ref
} from 'vue'

import AppSidebar from '../components/layout/AppSidebar.vue'
import AppHeader from '../components/layout/AppHeader.vue'
import AppAvatar from '../components/common/AppAvatar.vue'
import AppIcon from '../components/common/AppIcon.vue'

import { profissionalApi } from '../services/profissionalApi'
import { useAuthStore } from '../stores/auth'

const auth = useAuthStore()

const perfil = ref(null)
const carregando = ref(true)
const salvando = ref(false)
const operacaoFoto = ref(false)
const editando = ref(false)

const erroGeral = ref('')
const erroFoto = ref('')
const erros = ref({})
const sucesso = ref('')

const inputFoto = ref(null)
const fotoSelecionada = ref(null)
const previewFoto = ref('')
const confirmandoRemocao = ref(false)

let temporizadorSucesso = null

const estados = [
  'AC', 'AL', 'AP', 'AM', 'BA',
  'CE', 'DF', 'ES', 'GO', 'MA',
  'MT', 'MS', 'MG', 'PA', 'PB',
  'PR', 'PE', 'PI', 'RJ', 'RN',
  'RS', 'RO', 'RR', 'SC', 'SP',
  'SE', 'TO'
]

const form = reactive({
  nome: '',
  telefone: '',
  especialidade: '',
  cidade: '',
  uf: ''
})

const ocupado = computed(() =>
  carregando.value ||
  salvando.value ||
  operacaoFoto.value
)

const contaAtiva = computed(() =>
  [true, 1, '1'].includes(perfil.value?.ativo)
)

const situacaoCrmv = computed(() => {
  const nomes = {
    aprovado: 'Aprovado',
    pendente: 'Pendente',
    rejeitado: 'Rejeitado'
  }

  return nomes[perfil.value?.status_crmv] ||
    'Não informado'
})

function preencherFormulario() {
  Object.assign(form, {
    nome: perfil.value?.nome || '',
    telefone: perfil.value?.telefone || '',
    especialidade: perfil.value?.especialidade || '',
    cidade: perfil.value?.cidade || '',
    uf: perfil.value?.uf || ''
  })
}

function aplicarPerfil(dados, preencher = true) {
  if (
    !dados?.id ||
    !auth.token ||
    (
      auth.user?.id &&
      String(auth.user.id) !== String(dados.id)
    )
  ) {
    throw new Error('Perfil profissional inválido.')
  }

  perfil.value = dados

  auth.login(auth.token, {
    ...auth.user,
    ...dados
  })

  if (preencher) {
    preencherFormulario()
  }
}

function mostrarSucesso(mensagem) {
  clearTimeout(temporizadorSucesso)

  sucesso.value = mensagem

  temporizadorSucesso = setTimeout(() => {
    sucesso.value = ''
  }, 5000)
}

async function carregarPerfil() {
  if (editando.value || fotoSelecionada.value) return

  carregando.value = true
  erroGeral.value = ''

  try {
    const resultado = await profissionalApi('meu-perfil')

    aplicarPerfil(resultado?.data)
  } catch (error) {
    erroGeral.value = error.message ||
      'Não foi possível carregar seu perfil.'
  } finally {
    carregando.value = false
  }
}

function iniciarEdicao() {
  preencherFormulario()

  erros.value = {}
  erroGeral.value = ''
  editando.value = true
}

function cancelarEdicao() {
  preencherFormulario()

  erros.value = {}
  erroGeral.value = ''
  editando.value = false
}

function limparErro(campo) {
  delete erros.value[campo]
}

function mensagemCampo(mensagens) {
  return Array.isArray(mensagens)
    ? mensagens[0]
    : mensagens
}

async function salvarPerfil() {
  if (!editando.value || ocupado.value) return

  salvando.value = true

  erroGeral.value = ''
  erros.value = {}

  try {
    const resultado = await profissionalApi('meu-perfil', {
      method: 'PATCH',

      body: {
        nome: form.nome.trim(),
        telefone: form.telefone.trim() || null,
        especialidade: form.especialidade.trim() || null,
        cidade: form.cidade.trim(),
        uf: form.uf
      }
    })

    aplicarPerfil(resultado?.data)

    editando.value = false

    mostrarSucesso('Perfil atualizado com sucesso!')
  } catch (error) {
    const gerais = []

    for (const [campo, mensagens] of Object.entries(
      error.errors || {}
    )) {
      const mensagem = mensagemCampo(mensagens)

      if (Object.hasOwn(form, campo)) {
        erros.value[campo] = mensagem
      } else if (mensagem) {
        gerais.push(mensagem)
      }
    }

    if (gerais.length) {
      erroGeral.value = gerais.join(' ')
    } else if (!Object.keys(erros.value).length) {
      erroGeral.value = error.message ||
        'Não foi possível atualizar o perfil.'
    }
  } finally {
    salvando.value = false
  }
}

function limparFoto() {
  if (previewFoto.value) {
    URL.revokeObjectURL(previewFoto.value)
  }

  previewFoto.value = ''
  fotoSelecionada.value = null
  erroFoto.value = ''

  if (inputFoto.value) {
    inputFoto.value.value = ''
  }
}

function selecionarFoto(evento) {
  const arquivo = evento.target.files?.[0]

  if (!arquivo) return

  limparFoto()

  confirmandoRemocao.value = false

  const tiposPermitidos = [
    'image/jpeg',
    'image/png',
    'image/webp'
  ]

  if (!tiposPermitidos.includes(arquivo.type)) {
    erroFoto.value =
      'Selecione uma imagem JPG, PNG ou WebP.'

    return
  }

  if (arquivo.size > 2 * 1024 * 1024) {
    erroFoto.value =
      'A imagem deve possuir no máximo 2 MB.'

    return
  }

  fotoSelecionada.value = arquivo

  previewFoto.value = URL.createObjectURL(arquivo)
}

async function salvarFoto() {
  if (!fotoSelecionada.value || ocupado.value) return

  operacaoFoto.value = true
  erroFoto.value = ''

  try {
    const dados = new FormData()

    dados.append('foto', fotoSelecionada.value)

    const resultado = await profissionalApi(
      'meu-perfil/foto',
      {
        method: 'POST',
        body: dados
      }
    )

    // Não perde uma edição dos dados pessoais em andamento.
    aplicarPerfil(resultado?.data, false)

    limparFoto()

    mostrarSucesso('Foto atualizada com sucesso!')
  } catch (error) {
    erroFoto.value =
      mensagemCampo(error.errors?.foto) ||
      error.message ||
      'Não foi possível atualizar a foto.'
  } finally {
    operacaoFoto.value = false
  }
}

async function removerFoto() {
  if (!confirmandoRemocao.value || ocupado.value) return

  operacaoFoto.value = true
  erroFoto.value = ''

  try {
    const resultado = await profissionalApi(
      'meu-perfil/foto',
      {
        method: 'DELETE'
      }
    )

    aplicarPerfil(resultado?.data, false)

    limparFoto()

    confirmandoRemocao.value = false

    mostrarSucesso('Foto removida com sucesso!')
  } catch (error) {
    erroFoto.value = error.message ||
      'Não foi possível remover a foto.'
  } finally {
    operacaoFoto.value = false
  }
}

onMounted(carregarPerfil)

onBeforeUnmount(() => {
  clearTimeout(temporizadorSucesso)

  if (previewFoto.value) {
    URL.revokeObjectURL(previewFoto.value)
  }
})
</script>

<style scoped>
.perfil-layout {
  display: flex;
  min-height: 100vh;
  background: var(--vf-bg, var(--vf-surface));
  color: var(--vf-text);
}

.perfil-main {
  flex: 1;
  min-width: 0;
}

.perfil-container {
  display: grid;
  gap: 20px;
  max-width: 1000px;
  margin: 0 auto;
  padding: 28px;
}

.pagina-cabecalho,
.card-cabecalho {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 14px;
}

.pagina-cabecalho h2 {
  font-size: 24px;
  font-weight: 700;
}

.pagina-cabecalho p {
  margin-top: 5px;
  font-size: 13px;
  color: var(--vf-text-secondary);
}

/* Identificação */

.perfil-hero {
  display: grid;
  gap: 18px;
  padding: 26px;
  border-radius: 16px;
  background: #075b46;
  color: #fff;
}

.hero-identificacao {
  display: flex;
  align-items: center;
  gap: 20px;
}

.hero-dados {
  min-width: 0;
  overflow-wrap: anywhere;
}

.hero-dados h3 {
  font-size: 24px;
  font-weight: 700;
}

.hero-dados p {
  margin-top: 4px;
  font-size: 13px;
  color: #d1fae5;
}

.hero-status {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-top: 12px;
}

.status-hero {
  padding: 5px 10px;
  border-radius: 20px;
  background: #d1fae5;
  color: #065f46;
  font-size: 11px;
  font-weight: 600;
}

.status-atencao {
  background: #fef3c7;
  color: #92400e;
}

.foto-acoes,
.grupo-botoes {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
}

.foto-ajuda {
  color: #d1fae5;
  font-size: 12px;
}

.confirmacao-foto {
  display: grid;
  gap: 12px;
  padding: 15px;
  border: 1px solid #ffffff50;
  border-radius: 10px;
}

/* Botões */

.botao-principal,
.botao-secundario,
.botao-hero,
.botao-perigo {
  min-height: 42px;
  padding: 10px 16px;
  border-radius: 9px;
  font-size: 13px;
  font-weight: 600;
  transition: background-color .2s;
}

.botao-principal {
  background: var(--vf-primary);
  color: #fff;
}

.botao-principal:hover {
  background: var(--vf-primary-hover);
}

.botao-secundario {
  border: 1px solid var(--vf-border);
  background: var(--vf-surface);
  color: var(--vf-text);
}

.botao-secundario:hover {
  background: var(--vf-primary-light);
}

.botao-hero {
  border: 1px solid #ffffff55;
  color: #fff;
  background: #ffffff12;
}

.botao-hero:hover {
  background: #ffffff25;
}

.botao-perigo {
  color: #fff;
  background: #b91c1c;
}

button:disabled {
  opacity: .55;
  cursor: not-allowed;
}

/* Cartões */

.perfil-card {
  display: grid;
  gap: 20px;
  min-width: 0;
  padding: 24px;
  border: 1px solid var(--vf-border);
  border-radius: 16px;
  background: var(--vf-surface);
  box-shadow: var(--vf-shadow-sm);
}

.card-cabecalho {
  padding-bottom: 16px;
  border-bottom: 1px solid var(--vf-border);
}

.card-titulo {
  display: flex;
  align-items: center;
  gap: 10px;
}

.card-titulo svg {
  color: var(--vf-primary);
  flex-shrink: 0;
}

.card-titulo h3 {
  font-size: 16px;
  font-weight: 700;
}

/* Campos */

.grade-campos {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 20px;
}

.grade-campos label {
  display: grid;
  align-content: start;
  gap: 7px;
  min-width: 0;
  font-size: 13px;
  font-weight: 600;
}

.campo-largo {
  grid-column: 1 / -1;
}

.campo-perfil {
  width: 100%;
  min-width: 0;
  min-height: 44px;
  padding: 11px 13px;
  border: 1px solid var(--vf-border);
  border-radius: 9px;
  background: var(--vf-surface);
  color: var(--vf-text);
  font-size: 14px;
  font-weight: 400;
}

.campo-perfil:read-only,
.campo-perfil:disabled,
.campo-protegido {
  background: var(--vf-bg, var(--vf-surface));
  color: var(--vf-text-secondary);
  opacity: 1;
}

select.campo-perfil:not(:disabled) {
  background: var(--vf-surface);
  color: var(--vf-text);
}

.campo-perfil:focus,
button:focus-visible {
  outline: 2px solid var(--vf-focus);
  outline-offset: 2px;
}

.campo-ajuda {
  font-size: 12px;
  font-weight: 400;
  color: var(--vf-text-secondary);
}

.campo-invalido {
  border-color: #dc2626;
}

.erro-campo,
.mensagem-erro {
  display: block;
  padding: 10px 12px;
  border: 1px solid #fca5a5;
  border-radius: 8px;
  color: #991b1b;
  background: #fee2e2;
  font-size: 12px;
  font-weight: 500;
}

.formulario-acoes {
  display: flex;
  flex-wrap: wrap;
  justify-content: flex-end;
  gap: 12px;
  padding-top: 18px;
  border-top: 1px solid var(--vf-border);
}

/* Situação da conta */

.grade-status {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 12px;
}

.status-card {
  display: grid;
  justify-items: start;
  align-content: start;
  gap: 10px;
  padding: 16px;
  border: 1px solid var(--vf-border);
  border-radius: 10px;
}

.status-card > span {
  color: var(--vf-text-secondary);
  font-size: 12px;
}

.selo {
  padding: 5px 10px;
  border-radius: 20px;
  font-size: 12px;
}

.selo-verde {
  color: #065f46;
  background: #d1fae5;
}

.selo-amarelo {
  color: #92400e;
  background: #fef3c7;
}

.selo-vermelho {
  color: #991b1b;
  background: #fee2e2;
}

/* Mensagens */

.mensagem-central {
  padding: 40px;
  text-align: center;
  color: var(--vf-text-secondary);
}

.perfil-sucesso {
  position: fixed;
  z-index: 50;
  right: 24px;
  bottom: 24px;
  max-width: calc(100vw - 48px);
  padding: 16px 22px;
  border: 1px solid #34d399;
  border-radius: 12px;
  background: #065f46;
  color: #fff;
  box-shadow: var(--vf-shadow-md);
  font-size: 14px;
}

.mensagem-enter-active,
.mensagem-leave-active {
  transition: opacity .2s ease;
}

.mensagem-enter-from,
.mensagem-leave-to {
  opacity: 0;
}

.link-voltar {
  color: var(--vf-primary);
  font-size: 13px;
  font-weight: 600;
}

/* Responsividade */

@media (max-width: 767px) {
  .perfil-container {
    padding: 16px;
    gap: 16px;
  }

  .perfil-card,
  .perfil-hero {
    padding: 18px;
  }

  .grade-campos,
  .grade-status {
    grid-template-columns: minmax(0, 1fr);
  }

  .hero-identificacao {
    gap: 14px;
    flex-wrap: wrap;
  }

  .hero-dados h3 {
    font-size: 20px;
  }

  .pagina-cabecalho h2 {
    font-size: 21px;
  }

  .formulario-acoes button {
    flex: 1;
  }
}

@media (prefers-reduced-motion: reduce) {
  .mensagem-enter-active,
  .mensagem-leave-active,
  button {
    transition: none;
  }
}
</style>