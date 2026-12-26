<template>
  <div class="tutors-shell">
    <AppSidebar />

    <main class="tutors-main">

      <AppHeader
        title="Tutores"
        actionLabel="+ Novo tutor"
        actionRoute="/tutores/novo"
      />

      <div class="tutors-content">

        <!-- Apresentacao -->
        <section class="page-heading">
          <h2 class="page-title">
            Meus tutores
          </h2>

          <p class="page-description">
            Gerencie seus tutores e acompanhe
            os animais vinculados.
          </p>
        </section>

        <!-- Indicadores -->
        <section class="metrics-grid">

          <AppCard>
            <div class="metric-icon">
              <AppIcon name="users" :size="22" />
            </div>

            <p class="metric-label">
              Total de tutores
            </p>

            <p
              class="metric-value"
              data-cy="total-tutores"
            >
              {{ carregando ? '...' : erro ? '—' : tutores.length }}
            </p>
          </AppCard>

          <AppCard>
            <div class="metric-icon">
              <AppIcon name="paw" :size="22" />
            </div>

            <p class="metric-label">
              Pets vinculados
            </p>

            <p
              class="metric-value"
              data-cy="total-pets-vinculados"
            >
              {{ carregando ? '...' : erro ? '—' : totalPets }}
            </p>
          </AppCard>

          <AppCard>
            <div class="metric-icon">
              <AppIcon name="search" :size="22" />
            </div>

            <p class="metric-label">
              Resultados
            </p>

            <p
              class="metric-value"
              data-cy="total-tutores-filtrados"
            >
              {{ carregando ? '...' : erro ? '—' : filtrados.length }}
            </p>
          </AppCard>

        </section>

        <!-- Busca -->
        <AppCard
          padding="sm"
          class="search-card"
        >
          <div class="search-toolbar">

            <div class="search-field">
              <AppIcon name="search" :size="19" />

              <input
                v-model.trim="busca"
                type="search"
                data-cy="buscar-tutor"
                aria-label="Buscar tutor"
                placeholder="Buscar por nome, CPF, telefone ou e-mail..."
              />
            </div>

            <AppButton
              variant="secondary"
              :loading="carregando"
              loading-label="Atualizando..."
              :disabled="salvando"
              @click="carregar"
            >
              Atualizar
            </AppButton>

          </div>
        </AppCard>

        <!-- Falha de carregamento -->
        <div
          v-if="erro"
          role="alert"
          class="alert-error"
        >
          {{ erro }}
        </div>

        <!-- Formulario de edicao -->
        <AppCard
          v-if="editandoId !== null"
          title="Editar tutor"
          class="edit-card"
        >

          <form
            class="edit-form"
            @submit.prevent="salvarEdicao"
          >
            <div
              v-if="erroEdicao"
              role="alert"
              class="alert-error full-width"
            >
              {{ erroEdicao }}
            </div>

            <label>
              Nome completo *

              <input
                v-model.trim="edicao.nome"
                ref="campoNomeEdicao"
                required
                maxlength="255"
                class="campo"
              />
            </label>

            <label>
              CPF *

              <input
                v-model.trim="edicao.cpf"
                required
                maxlength="14"
                class="campo"
              />
            </label>

            <label>
              Telefone *

              <input
                v-model.trim="edicao.telefone"
                required
                type="tel"
                maxlength="20"
                class="campo"
              />
            </label>

            <label>
              E-mail *

              <input
                v-model.trim="edicao.email"
                required
                type="email"
                maxlength="255"
                class="campo"
              />
            </label>

            <label class="full-width">
              Endereço

              <textarea
                v-model.trim="edicao.endereco"
                rows="3"
                class="campo"
              />
            </label>

            <div class="edit-actions full-width">

              <AppButton
                variant="secondary"
                :disabled="salvando"
                @click="cancelarEdicao"
              >
                Cancelar
              </AppButton>

              <AppButton
                type="submit"
                icon="check"
                :loading="salvando"
                loading-label="Salvando..."
              >
                Salvar alterações
              </AppButton>

            </div>
          </form>

        </AppCard>

        <!-- Carregamento -->
        <AppCard v-if="carregando">
          <div
            class="empty-state"
            role="status"
          >
            Carregando tutores...
          </div>
        </AppCard>

        <!-- Erro na listagem -->
        <AppCard v-else-if="erro">
          <div class="empty-state">
            <AppIcon name="alert" :size="32" />

            <p>
              Não foi possível carregar os tutores.
            </p>

            <AppButton @click="carregar">
              Tentar novamente
            </AppButton>
          </div>
        </AppCard>

        <!-- Estado vazio -->
        <AppCard v-else-if="!filtrados.length">
          <div class="empty-state">

            <div class="empty-icon">
              <AppIcon name="users" :size="32" />
            </div>

            <h3>Nenhum tutor encontrado.</h3>

            <p v-if="busca">
              Tente buscar utilizando outros dados.
            </p>

            <p v-else>
              Cadastre um tutor para começar
              a organizar seus pacientes.
            </p>

            <AppButton
              v-if="busca"
              variant="secondary"
              @click="busca = ''"
            >
              Limpar busca
            </AppButton>

            <RouterLink
              v-else
              :to="{ name: 'TutorCreate' }"
              class="primary-link"
            >
              <AppIcon name="plus" :size="18" />

              Cadastrar tutor
            </RouterLink>

          </div>
        </AppCard>

        <!-- Listagem dos tutores -->
        <section
          v-else
          class="tutors-grid"
        >
          <AppCard
            v-for="tutor in filtrados"
            :key="tutor.id"
            class="tutor-card"
            data-cy="tutor-card"
          >

            <!-- Identificacao -->
            <div class="tutor-header">

              <AppAvatar
                :name="tutor.nome"
                :size="48"
              />

              <div class="tutor-identity">
                <h3 class="tutor-name">
                  {{ tutor.nome }}
                </h3>

                <p class="tutor-contact">
                  {{ tutor.telefone || 'Telefone não informado' }}
                </p>

                <p class="tutor-contact">
                  {{ tutor.email || 'E-mail não informado' }}
                </p>
              </div>

              <span class="pet-count">
                <AppIcon name="paw" :size="14" />

                {{ petsDoTutor(tutor).length }}

                {{
                  petsDoTutor(tutor).length === 1
                    ? 'pet'
                    : 'pets'
                }}
              </span>

            </div>

            <!-- Animais vinculados -->
            <section class="linked-pets">

              <h4 class="section-title">
                Pets vinculados
              </h4>

              <div
                v-if="petsDoTutor(tutor).length"
                class="linked-pets-grid"
              >

                <RouterLink
                  v-for="pet in petsDoTutor(tutor)"
                  :key="pet.id"
                  :to="{
                    name: 'PetDetail',
                    params: { id: pet.id }
                  }"
                  class="linked-pet"
                  data-cy="tutor-pet-link"
                >
                  <AppAvatar
                    :src="pet.foto_publica_url || ''"
                    :name="pet.nome || ''"
                    type="pet"
                    shape="rounded"
                    :size="42"
                  />

                  <div class="pet-info">

                    <span class="pet-name">
                      {{ pet.nome }}
                    </span>

                    <span class="pet-species">
                      {{ pet.especie || 'Espécie não informada' }}
                    </span>

                  </div>

                  <AppIcon
                    name="chevronRight"
                    :size="15"
                    class="pet-arrow"
                  />
                </RouterLink>

              </div>

              <p
                v-else
                class="no-pets"
                data-cy="tutor-sem-pets"
              >
                Nenhum pet vinculado a este tutor.
              </p>

            </section>

            <!-- Dados adicionais -->
            <div
              v-if="detalhesId === tutor.id"
              class="tutor-details"
              data-cy="tutor-detalhes"
            >
              <div>
                <span>CPF</span>

                <p>{{ tutor.cpf || 'Não informado' }}</p>
              </div>

              <div>
                <span>E-mail</span>

                <p>{{ tutor.email || 'Não informado' }}</p>
              </div>

              <div class="full-width">
                <span>Endereço</span>

                <p>{{ tutor.endereco || 'Não informado' }}</p>
              </div>
            </div>

            <!-- Acoes -->
            <div class="tutor-actions">

              <RouterLink
                :to="{
                  name: 'PetCreate',
                  query: {
                    tutor_id: String(tutor.id)
                  }
                }"
                class="link-pet"
                data-cy="vincular-pet"
              >
                <AppIcon name="plus" :size="16" />

                Vincular pet
              </RouterLink>

              <div class="secondary-actions">

                <AppButton
                  variant="ghost"
                  size="sm"
                  icon="edit"
                  :disabled="salvando"
                  @click="editar(tutor)"
                >
                  Editar
                </AppButton>

                <AppButton
                  variant="secondary"
                  size="sm"
                  :aria-expanded="detalhesId === tutor.id"
                  @click="alternarDetalhes(tutor.id)"
                >
                  {{
                    detalhesId === tutor.id
                      ? 'Ocultar'
                      : 'Ver dados'
                  }}
                </AppButton>

              </div>
            </div>

          </AppCard>
        </section>

      </div>
    </main>
  </div>
</template>

<script setup>
import {
  computed,
  nextTick,
  onMounted,
  reactive,
  ref
} from 'vue'

import AppSidebar from '../../components/layout/AppSidebar.vue'
import AppHeader from '../../components/layout/AppHeader.vue'

import AppAvatar from '../../components/common/AppAvatar.vue'
import AppButton from '../../components/common/AppButton.vue'
import AppCard from '../../components/common/AppCard.vue'
import AppIcon from '../../components/common/AppIcon.vue'

import {
  profissionalApi
} from '../../services/profissionalApi'

const tutores = ref([])

const carregando = ref(true)
const salvando = ref(false)

const erro = ref('')
const erroEdicao = ref('')

const busca = ref('')

const detalhesId = ref(null)
const editandoId = ref(null)

const campoNomeEdicao = ref(null)

const edicao = reactive({
  nome: '',
  cpf: '',
  telefone: '',
  email: '',
  endereco: ''
})

function petsDoTutor(tutor) {
  return Array.isArray(tutor.pets)
    ? tutor.pets
    : []
}

const totalPets = computed(() =>
  tutores.value.reduce(
    (total, tutor) =>
      total + petsDoTutor(tutor).length,
    0
  )
)

// Busca sem diferenciar acentos,
// letras maiusculas ou minusculas.
function normalizarTexto(valor) {
  return String(valor ?? '')
    .trim()
    .toLocaleLowerCase('pt-BR')
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
}

function somenteNumeros(valor) {
  return String(valor ?? '')
    .replace(/\D/g, '')
}

const filtrados = computed(() => {
  const termo = normalizarTexto(busca.value)

  if (!termo) {
    return tutores.value
  }

  const numeros = somenteNumeros(termo)

  const buscaNumerica =
    numeros.length > 0 &&
    /^[\d\s().+-]+$/.test(termo)

  return tutores.value.filter((tutor) => {

    const encontrouTexto = [
      tutor.nome,
      tutor.cpf,
      tutor.email,
      tutor.telefone
    ].some((valor) =>
      normalizarTexto(valor).includes(termo)
    )

    const encontrouNumero =
      buscaNumerica &&
      [
        tutor.cpf,
        tutor.telefone
      ].some((valor) =>
        somenteNumeros(valor).includes(numeros)
      )

    return encontrouTexto || encontrouNumero
  })
})

async function carregar() {
  carregando.value = true
  erro.value = ''

  try {
    const resultado =
      await profissionalApi('tutores')

    if (!Array.isArray(resultado?.data)) {
      throw new Error(
        'A API retornou uma listagem inválida.'
      )
    }

    tutores.value = resultado.data

  } catch (error) {
    tutores.value = []

    erro.value =
      error?.message ||
      'Não foi possível carregar os tutores.'

  } finally {
    carregando.value = false
  }
}

function alternarDetalhes(id) {
  detalhesId.value =
    detalhesId.value === id
      ? null
      : id
}

async function editar(tutor) {
  if (salvando.value) return

  erroEdicao.value = ''

  editandoId.value = tutor.id

  Object.assign(edicao, {
    nome: tutor.nome || '',
    cpf: tutor.cpf || '',
    telefone: tutor.telefone || '',
    email: tutor.email || '',
    endereco: tutor.endereco || ''
  })

  await nextTick()

  campoNomeEdicao.value?.focus()
}

function cancelarEdicao() {
  if (salvando.value) return

  editandoId.value = null
  erroEdicao.value = ''
}

async function salvarEdicao() {
  if (
    salvando.value ||
    editandoId.value === null
  ) {
    return
  }

  salvando.value = true
  erroEdicao.value = ''

  try {
    await profissionalApi(
      `tutores/${editandoId.value}`,
      {
        method: 'PUT',

        body: {
          nome: edicao.nome,
          cpf: edicao.cpf,
          telefone: edicao.telefone,
          email: edicao.email,
          endereco: edicao.endereco || null
        }
      }
    )

    editandoId.value = null

    await carregar()

  } catch (error) {
    erroEdicao.value =
      error?.message ||
      'Não foi possível atualizar o tutor.'

  } finally {
    salvando.value = false
  }
}

onMounted(carregar)
</script>

<style scoped>
.tutors-shell {
  display: flex;

  min-height: 100vh;
  min-height: 100dvh;

  background: var(--vf-background);
}

.tutors-main {
  flex: 1;
  min-width: 0;
}

.tutors-content {
  max-width: 1600px;
  margin: 0 auto;
  padding: 28px;
}

.page-heading {
  margin-bottom: 24px;
}

.page-title {
  color: var(--vf-text);
  font-size: 28px;
  font-weight: 700;
  letter-spacing: -0.7px;
}

.page-description {
  margin-top: 6px;
  color: var(--vf-text-muted);
  font-size: 14px;
}

/* Indicadores */

.metrics-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 18px;
  margin-bottom: 24px;
}

.metric-icon {
  display: flex;
  align-items: center;
  justify-content: center;

  width: 44px;
  height: 44px;

  margin-bottom: 12px;

  color: var(--vf-success);
  background: var(--vf-primary-light);

  border-radius: var(--vf-radius-md);
}

.metric-label {
  color: var(--vf-text-secondary);
  font-size: 13px;
}

.metric-value {
  margin-top: 7px;
  color: var(--vf-text);
  font-size: 30px;
  font-weight: 700;
}

/* Busca */

.search-card {
  margin-bottom: 24px;
}

.search-toolbar {
  display: flex;
  align-items: center;
  gap: 12px;
}

.search-field {
  display: flex;
  align-items: center;

  flex: 1;
  min-width: 0;
  gap: 10px;

  padding: 0 12px;

  color: var(--vf-text-muted);

  background: var(--vf-input-bg);

  border: 1px solid var(--vf-border);
  border-radius: var(--vf-radius-sm);
}

.search-field svg {
  flex-shrink: 0;
}

.search-field:focus-within {
  border-color: var(--vf-focus);
}

.search-field input {
  width: 100%;
  min-width: 0;

  padding: 11px 0;

  color: var(--vf-text);
  background: transparent;
  font-size: 13px;

  outline: none;
  border: 0;
}

.search-field input::placeholder {
  color: var(--vf-text-muted);
}

/* Tutores */

.tutors-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  align-items: start;
  gap: 20px;
}

.tutor-card {
  min-width: 0;
}

.tutor-header {
  display: flex;
  align-items: flex-start;

  flex-wrap: wrap;
  gap: 12px;
}

.tutor-identity {
  flex: 1;
  min-width: 0;
}

.tutor-name {
  color: var(--vf-text);

  font-size: 16px;
  font-weight: 650;
  overflow-wrap: anywhere;
}

.tutor-contact {
  margin-top: 4px;
  color: var(--vf-text-muted);
  font-size: 12px;
  overflow-wrap: anywhere;
}

.pet-count {
  display: inline-flex;
  align-items: center;
  gap: 5px;

  padding: 6px 10px;

  color: var(--vf-success);
  background: var(--vf-primary-light);

  border-radius: var(--vf-radius-full);

  font-size: 11px;
  font-weight: 600;
}

/* Pets vinculados */

.linked-pets {
  margin-top: 18px;
  padding-top: 18px;

  border-top: 1px solid var(--vf-border);
}

.section-title {
  margin-bottom: 12px;
  color: var(--vf-text-secondary);
  font-size: 13px;
  font-weight: 600;
}

.linked-pets-grid {
  display: grid;

  grid-template-columns: repeat(2, minmax(0, 1fr));

  gap: 10px;
}

.linked-pet {
  display: flex;
  align-items: center;

  min-width: 0;
  gap: 9px;

  padding: 10px;

  color: var(--vf-text);
  background: var(--vf-surface-soft);

  border: 1px solid var(--vf-border);
  border-radius: var(--vf-radius-md);

  text-decoration: none;
}

.linked-pet:hover {
  background: var(--vf-primary-light);
  border-color: var(--vf-focus);
}

.pet-info {
  display: flex;
  flex-direction: column;

  flex: 1;
  min-width: 0;

  gap: 3px;
}

.pet-name {
  color: var(--vf-text);
  font-size: 13px;
  font-weight: 600;
  overflow-wrap: anywhere;
}

.pet-species {
  color: var(--vf-text-muted);
  font-size: 11px;
  overflow-wrap: anywhere;
}

.pet-arrow {
  flex-shrink: 0;
  color: var(--vf-success);
}

.no-pets {
  padding: 16px;

  color: var(--vf-text-muted);
  background: var(--vf-surface-soft);

  border-radius: var(--vf-radius-sm);

  font-size: 12px;
  text-align: center;
}

/* Dados adicionais */

.tutor-details {
  display: grid;

  grid-template-columns: repeat(2, minmax(0, 1fr));

  gap: 14px;

  margin-top: 18px;
  padding: 16px;

  color: var(--vf-text);

  background: var(--vf-surface-soft);

  border-radius: var(--vf-radius-md);
}

.tutor-details span {
  color: var(--vf-text-muted);
  font-size: 11px;
  font-weight: 600;
}

.tutor-details p {
  margin-top: 4px;
  font-size: 13px;
  overflow-wrap: anywhere;
}

/* Acoes */

.tutor-actions {
  display: flex;
  align-items: center;
  justify-content: space-between;

  flex-wrap: wrap;
  gap: 10px;

  margin-top: 18px;
  padding-top: 14px;

  border-top: 1px solid var(--vf-border);
}

.secondary-actions {
  display: flex;
  align-items: center;
  gap: 5px;
}

.link-pet {
  display: inline-flex;
  align-items: center;
  gap: 6px;

  padding: 8px 0;

  color: var(--vf-success);
  font-size: 12px;
  font-weight: 600;

  text-decoration: none;
}

.link-pet:hover {
  text-decoration: underline;
}

.primary-link {
  display: inline-flex;
  align-items: center;
  gap: 8px;

  padding: 11px 16px;

  color: #ffffff;
  background: var(--vf-primary);

  font-size: 13px;
  font-weight: 600;

  border-radius: var(--vf-radius-sm);
}

.primary-link:hover {
  background: var(--vf-primary-hover);
}

/* Formulario */

.edit-card {
  margin-bottom: 24px;

  scroll-margin-top: 150px;
}

.edit-form {
  display: grid;

  grid-template-columns: repeat(2, minmax(0, 1fr));

  gap: 18px;
}

.edit-form label {
  color: var(--vf-text-secondary);
  font-size: 13px;
  font-weight: 500;
}

.full-width {
  grid-column: 1 / -1;
}

.campo {
  display: block;

  width: 100%;

  margin-top: 7px;
  padding: 11px 13px;

  color: var(--vf-text);
  background: var(--vf-input-bg);

  border: 1px solid var(--vf-border);
  border-radius: var(--vf-radius-sm);

  outline: none;
}

.campo:focus {
  border-color: var(--vf-focus);
  outline: 1px solid var(--vf-focus);
}

.edit-actions {
  display: flex;
  justify-content: flex-end;
  flex-wrap: wrap;
  gap: 10px;
}

/* Estados */

.alert-error {
  margin-bottom: 20px;
  padding: 14px;

  color: var(--vf-danger);
  background: var(--vf-danger-bg);

  border-radius: var(--vf-radius-md);

  font-size: 13px;
}

.empty-state {
  display: flex;
  flex-direction: column;

  align-items: center;
  justify-content: center;

  gap: 14px;

  min-height: 240px;
  padding: 24px;

  color: var(--vf-text-muted);

  font-size: 13px;

  text-align: center;
}

.empty-state h3 {
  color: var(--vf-text);
  font-size: 16px;
  font-weight: 600;
}

.empty-icon {
  display: flex;
  align-items: center;
  justify-content: center;

  width: 64px;
  height: 64px;

  color: var(--vf-success);
  background: var(--vf-primary-light);

  border-radius: var(--vf-radius-lg);
}

.linked-pet:focus-visible,
.link-pet:focus-visible,
.primary-link:focus-visible {
  outline: 2px solid var(--vf-focus);
  outline-offset: 3px;
}

/* Responsividade */

@media (max-width: 1279px) {
  .tutors-grid {
    grid-template-columns: minmax(0, 1fr);
  }
}

@media (max-width: 767px) {
  .tutors-content {
    padding: 16px;
  }

  .page-title {
    font-size: 24px;
  }

  .metrics-grid {
    gap: 9px;
  }

  .metric-value {
    font-size: 24px;
  }

  .metric-label {
    font-size: 11px;
  }

  .metric-icon {
    width: 36px;
    height: 36px;
  }

  .search-toolbar {
    flex-wrap: wrap;
  }

  .search-field {
    flex-basis: 100%;
  }

  .edit-form {
    grid-template-columns: minmax(0, 1fr);
  }

  .tutors-grid {
    gap: 14px;
  }

  .linked-pets-grid {
    grid-template-columns: minmax(0, 1fr);
  }
}

@media (max-width: 400px) {
  .metrics-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .metrics-grid > :last-child {
    grid-column: 1 / -1;
  }

  .tutor-details {
    grid-template-columns: minmax(0, 1fr);
  }

  .edit-actions > * {
    flex: 1;
  }
}
</style>