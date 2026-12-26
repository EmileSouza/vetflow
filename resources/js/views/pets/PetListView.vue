<template>
  <div class="pets-layout">
    <AppSidebar />

    <main class="min-w-0 flex-1">
      <AppHeader
        title="Pets"
        actionLabel="+ Cadastrar pet"
        actionRoute="/pets/novo"
      />

      <div class="pets-content">

        <!-- Apresentação -->
        <section class="page-intro">
          <div>
            <h2>Meus pacientes</h2>

            <p>
              Gerencie seus pacientes e acompanhe seus
              históricos de atendimento.
            </p>
          </div>

          <div class="intro-icon">
            <AppIcon name="paw" :size="30" />
          </div>
        </section>

        <!-- Indicadores -->
        <section class="stats-grid">

          <article class="stat-card">
            <div class="stat-icon">
              <AppIcon name="paw" :size="22" />
            </div>

            <div>
              <p>Pacientes cadastrados</p>

              <strong data-cy="total-pets-cadastrados">
                {{ carregando || erro ? '—' : pets.length }}
              </strong>
            </div>
          </article>

          <article class="stat-card">
            <div class="stat-icon">
              <AppIcon name="users" :size="22" />
            </div>

            <div>
              <p>Tutores vinculados</p>

              <strong>
                {{ carregando || erro ? '—' : totalTutores }}
              </strong>
            </div>
          </article>

          <article class="stat-card">
            <div class="stat-icon">
              <AppIcon name="clipboard" :size="22" />
            </div>

            <div>
              <p>Consultas realizadas</p>

              <strong data-cy="total-consultas-pets">
                {{ carregando || erro ? '—' : totalConsultas }}
              </strong>
            </div>
          </article>

        </section>

        <!-- Pesquisa e filtros -->
        <section class="filter-card">

          <div class="search-field">
            <AppIcon name="search" :size="20" />

            <input
              v-model.trim="busca"
              data-cy="pets-busca"
              type="search"
              aria-label="Buscar pacientes"
              placeholder="Buscar pet, tutor, espécie ou raça..."
            />
          </div>

          <!-- Espécie editável -->
          <div class="combobox-filter">
            <AppCombobox
              id="pets-especie"
              v-model="especieSelecionada"
              :options="especies"
              data-cy="pets-filtro-especie"
              placeholder="Todas as espécies"
              label="Filtrar por espécie"
            />
          </div>

          <div class="combobox-filter">
            <AppCombobox
              id="pets-raca"
              v-model="racaBusca"
              :options="racas"
              data-cy="pets-filtro-raca"
              placeholder="Todas as raças"
              label="Filtrar por raça"
            />
          </div>

          <button
            type="button"
            class="secondary-button"
            :disabled="carregando"
            @click="carregar"
          >
            Atualizar
          </button>

          <button
            v-if="busca || especieSelecionada || racaBusca"
            type="button"
            data-cy="pets-limpar-filtros"
            class="secondary-button"
            @click="limparFiltros"
          >
            Limpar filtros
          </button>

        </section>

        <!-- Erro -->
        <section
          v-if="erro"
          role="alert"
          class="error-card"
        >
          <AppIcon name="alert" :size="22" />

          <div>
            <strong>
              Não foi possível carregar os pacientes
            </strong>

            <p>{{ erro }}</p>

            <button
              type="button"
              class="secondary-button mt-3"
              @click="carregar"
            >
              Tentar novamente
            </button>
          </div>
        </section>

        <!-- Carregamento -->
        <div
          v-else-if="carregando"
          role="status"
          class="empty-state"
        >
          <div class="loading-spinner"></div>

          <p>Carregando pets...</p>
        </div>

        <!-- Estado vazio -->
        <section
          v-else-if="!filtrados.length"
          class="empty-state"
          data-cy="pets-lista-vazia"
        >
          <div class="empty-icon">
            <AppIcon name="paw" :size="34" />
          </div>

          <h3>Nenhum pet encontrado.</h3>

          <p v-if="busca || especieSelecionada || racaBusca">
            Nenhum paciente corresponde aos filtros.
          </p>

          <p v-else>
            Os animais cadastrados na sua conta
            aparecerão aqui.
          </p>

          <RouterLink
            v-if="!busca && !especieSelecionada && !racaBusca"
            to="/pets/novo"
            class="primary-button"
          >
            <AppIcon name="plus" :size="18" />
            Cadastrar pet
          </RouterLink>
        </section>

        <!-- Listagem -->
        <section v-else>

          <div class="list-heading">
            <h3>Pacientes</h3>

            <span>
              {{ filtrados.length }}
              {{ filtrados.length === 1 ? 'resultado' : 'resultados' }}
            </span>
          </div>

          <div class="patients-grid">

            <article
              v-for="pet in filtrados"
              :key="pet.id"
              data-cy="pet-card"
              class="patient-card"
            >

              <!-- Identificação do paciente -->
              <div class="patient-header">

                <div class="patient-avatar">

                  <img
                    v-if="
                      pet.foto_publica_url &&
                      !fotosComErro.includes(pet.id)
                    "
                    :src="pet.foto_publica_url"
                    :alt="`Foto de ${pet.nome}`"
                    @error="registrarErroFoto(pet.id)"
                  />

                  <div
                    v-else
                    class="avatar-fallback"
                    role="img"
                    :aria-label="`Sem foto para ${pet.nome}`"
                  >
                    <AppIcon name="paw" :size="36" />
                  </div>

                </div>

                <div class="patient-identity">

                  <span class="species-badge">
                    {{ pet.especie || 'Não informada' }}
                  </span>

                  <h3>{{ pet.nome }}</h3>

                  <p>
                    {{ pet.raca || 'Raça não informada' }}
                  </p>

                </div>

              </div>

              <!-- Tutor -->
              <div class="patient-information">

                <div class="information-icon">
                  <AppIcon name="user" :size="19" />
                </div>

                <div class="information-content">
                  <span>Tutor responsável</span>

                  <strong>
                    {{ pet.tutor?.nome || 'Não informado' }}
                  </strong>
                </div>

              </div>

              <!-- Histórico -->
              <div class="patient-information">

                <div class="information-icon">
                  <AppIcon name="clipboard" :size="19" />
                </div>

                <div class="information-content">
                  <span>Histórico de atendimento</span>

                  <strong data-cy="pet-consultas-realizadas">
                    {{ textoConsultas(pet) }}
                  </strong>
                </div>

              </div>

              <!-- Nascimento -->
              <div class="patient-information">

                <div class="information-icon">
                  <AppIcon name="calendar" :size="19" />
                </div>

                <div class="information-content">
                  <span>Data de nascimento</span>

                  <strong>
                    {{ formatarNascimento(pet.data_nascimento) }}
                  </strong>
                </div>

              </div>

              <!-- Ações -->
              <div class="patient-actions grid gap-2">

                <RouterLink
                  :to="{
                    name: 'PetDetail',
                    params: { id: pet.id }
                  }"
                  data-cy="pet-ver-detalhes"
                  class="primary-button"
                >
                  Ver detalhes

                  <AppIcon
                    name="chevronRight"
                    :size="17"
                  />
                </RouterLink>

                <RouterLink
                  :to="{
                    name: 'Prontuario',
                    query: { pet_id: String(pet.id) }
                  }"
                  data-cy="pet-ver-prontuario"
                  class="secondary-button w-full"
                >
                  Ver prontuário
                </RouterLink>

              </div>

            </article>

          </div>

        </section>

      </div>
    </main>
  </div>
</template>

<script setup>
import { catalogoPets } from '../../utils/catalogoPets.js'
import {
  computed,
  onMounted,
  ref
} from 'vue'

import AppSidebar from '../../components/layout/AppSidebar.vue'
import AppHeader from '../../components/layout/AppHeader.vue'
import AppIcon from '../../components/common/AppIcon.vue'
import AppCombobox from '../../components/common/AppCombobox.vue'

import {
  profissionalApi
} from '../../services/profissionalApi'

const pets = ref([])
const busca = ref('')
const especieSelecionada = ref('')
const racaBusca = ref('')
const erro = ref('')
const carregando = ref(true)
const fotosComErro = ref([])

// Normaliza textos para pesquisas sem diferenciar
// acentos ou letras maiúsculas.
function normalizar(valor) {
  return String(valor ?? '')
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .toLocaleLowerCase('pt-BR')
    .trim()
}

// Total de tutores distintos vinculados aos pets.
const totalTutores = computed(() => {
  const ids = pets.value
    .map(pet => pet.tutor_id ?? pet.tutor?.id)
    .filter(id => id != null)
    .map(String)

  return new Set(ids).size
})

// Confirma que a API retornou uma contagem válida.
function possuiContagem(pet) {
  return (
    Number.isInteger(pet.consultas_realizadas) &&
    pet.consultas_realizadas >= 0
  )
}

// Total de consultas finalizadas.
const totalConsultas = computed(() => {
  if (!pets.value.every(possuiContagem)) {
    return '—'
  }

  return pets.value.reduce(
    (total, pet) =>
      total + pet.consultas_realizadas,
    0
  )
})

// Sugestões de espécies cadastradas.


// Remove duplicidades, inclusive diferenças
// de acentos e letras maiúsculas.
function opcoesUnicas(valores) {
  const opcoes = new Map()

  valores.filter(Boolean).forEach(valor => {
    const texto = String(valor).trim()
    const chave = normalizar(texto)

    if (chave && !opcoes.has(chave)) {
      opcoes.set(chave, texto)
    }
  })

  return [...opcoes.values()].sort(
    (a, b) => a.localeCompare(b, 'pt-BR')
  )
}

// Combina sugestões predefinidas com as
// espécies realmente cadastradas.
const especies = computed(() =>
  opcoesUnicas([
    ...Object.keys(catalogoPets),
    ...pets.value.map(pet => pet.especie)
  ])
)

// Exibe sugestões de acordo com a espécie,
// sem restringir o preenchimento livre.
const racas = computed(() => {
  const especie = normalizar(especieSelecionada.value)

  const sugestoes = Object.entries(catalogoPets)
    .filter(([nome]) =>
      normalizar(nome).includes(especie)
    )
    .flatMap(([, lista]) => lista)

  const cadastradas = pets.value
    .filter(pet =>
      normalizar(pet.especie).includes(especie)
    )
    .map(pet => pet.raca)

  return opcoesUnicas([
    ...sugestoes,
    ...cadastradas
  ])
})

// Pesquisa combinada por nome, tutor, espécie e raça.
const filtrados = computed(() => {
  const termo = normalizar(busca.value)
  const especie = normalizar(especieSelecionada.value)
  const raca = normalizar(racaBusca.value)

  return pets.value.filter(pet =>
    [
      pet.nome,
      pet.especie,
      pet.raca,
      pet.tutor?.nome
    ].some(valor =>
      normalizar(valor).includes(termo)
    ) &&
    normalizar(pet.especie).includes(especie) &&
    normalizar(pet.raca).includes(raca)
  )
})

// Limpa todos os filtros.
function limparFiltros() {
  busca.value = ''
  especieSelecionada.value = ''
  racaBusca.value = ''
}

// Formatação da quantidade de consultas.
function textoConsultas(pet) {
  if (!possuiContagem(pet)) {
    return 'Não informado'
  }

  const total = pet.consultas_realizadas

  if (total === 0) {
    return 'Nenhuma consulta realizada'
  }

  return total === 1
    ? '1 consulta realizada'
    : `${total} consultas realizadas`
}

// Data de calendário, sem conversão de fuso horário.
function formatarNascimento(valor) {
  if (!valor) {
    return 'Não informada'
  }

  const partes = String(valor)
    .slice(0, 10)
    .match(/^(\d{4})-(\d{2})-(\d{2})$/)

  if (!partes) {
    return 'Data inválida'
  }

  const [, ano, mes, dia] = partes

  return `${dia}/${mes}/${ano}`
}

// Exibe a patinha quando uma imagem falhar.
function registrarErroFoto(id) {
  if (!fotosComErro.value.includes(id)) {
    fotosComErro.value.push(id)
  }
}

// Carrega os pacientes reais do veterinário.
async function carregar() {
  carregando.value = true
  erro.value = ''
  fotosComErro.value = []

  try {
    const resultado = await profissionalApi('pets')

    if (!Array.isArray(resultado?.data)) {
      throw new Error(
        'A API retornou uma listagem inválida.'
      )
    }

    pets.value = resultado.data

  } catch (error) {
    pets.value = []

    erro.value =
      error.message ||
      'Não foi possível consultar os pacientes.'

  } finally {
    carregando.value = false
  }
}

onMounted(carregar)
</script>

<style scoped>
/* =====================================
   VETFLOW ESMERALDA - PACIENTES
   ===================================== */

.pets-layout {
  display: flex;
  min-height: 100vh;
  background: var(--vf-bg, #f8fafc);
  color: var(--vf-text);
}

.pets-content {
  max-width: 1440px;
  margin: 0 auto;
  padding: 28px;
}

/* =====================================
   APRESENTAÇÃO
   ===================================== */

.page-intro {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 20px;
  margin-bottom: 26px;
}

.page-intro h2 {
  font-size: 28px;
  font-weight: 750;
  letter-spacing: -0.8px;
  color: var(--vf-text);
}

.page-intro p {
  margin-top: 6px;
  font-size: 14px;
  color: var(--vf-text-secondary);
}

.intro-icon {
  display: grid;
  place-items: center;
  flex-shrink: 0;
  width: 62px;
  height: 62px;
  border-radius: 18px;
  background: var(--vf-primary-light);
  color: var(--vf-primary);
}

/* =====================================
   INDICADORES
   ===================================== */

.stats-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 16px;
  margin-bottom: 24px;
}

.stat-card {
  display: flex;
  align-items: center;
  gap: 15px;
  min-width: 0;
  padding: 20px;
  background: var(--vf-surface);
  border: 1px solid var(--vf-border);
  border-radius: 16px;
  box-shadow: var(--vf-shadow-sm);
}

.stat-icon {
  display: grid;
  place-items: center;
  width: 48px;
  height: 48px;
  flex-shrink: 0;
  color: var(--vf-primary);
  background: var(--vf-primary-light);
  border-radius: 13px;
}

.stat-card p {
  font-size: 12px;
  font-weight: 500;
  color: var(--vf-text-secondary);
}

.stat-card strong {
  display: block;
  margin-top: 4px;
  font-size: 26px;
  font-weight: 700;
  color: var(--vf-text);
}

/* =====================================
   PESQUISA E FILTROS
   ===================================== */

.filter-card {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 12px;
  padding: 16px;
  margin-bottom: 24px;
  background: var(--vf-surface);
  border: 1px solid var(--vf-border);
  border-radius: 16px;
}

.search-field {
  display: flex;
  align-items: center;
  flex: 1 1 260px;
  min-width: 0;
  gap: 10px;
  padding: 0 14px;
  min-height: 44px;
  color: var(--vf-text-muted);
  border: 1px solid var(--vf-border);
  border-radius: 10px;
}

.search-field svg {
  flex-shrink: 0;
}

.search-field input {
  width: 100%;
  min-width: 0;
  border: 0;
  outline: none;
  background: transparent;
  color: var(--vf-text);
  font-size: 13px;
}

.search-field input::placeholder {
  color: var(--vf-text-muted);
}

.search-field:focus-within {
  border-color: var(--vf-primary);
}

.species-filter {
  flex: 1 1 150px;
  min-width: 0;
  width: 100%;
  max-width: 210px;
  min-height: 44px;
  padding: 10px 14px;
  border: 1px solid var(--vf-border);
  border-radius: 10px;
  background: var(--vf-surface);
  color: var(--vf-text);
  font-size: 13px;
}

.species-filter::placeholder {
  color: var(--vf-text-muted);
}

.species-filter:focus {
  outline: none;
  border-color: var(--vf-primary);
}

/* =====================================
   BOTÕES
   ===================================== */

.primary-button,
.secondary-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  min-height: 44px;
  padding: 11px 16px;
  border-radius: 10px;
  font-size: 13px;
  font-weight: 600;
  text-decoration: none;
  transition: background-color 0.2s;
}

.primary-button {
  color: #ffffff;
  background: var(--vf-primary);
  border: 1px solid transparent;
}

.primary-button:hover {
  background: var(--vf-primary-hover);
  color: #ffffff;
}

.secondary-button {
  color: var(--vf-text-secondary);
  background: var(--vf-surface);
  border: 1px solid var(--vf-border);
}

.secondary-button:hover {
  color: var(--vf-primary);
  background: var(--vf-primary-light);
}

.secondary-button:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.primary-button:focus-visible,
.secondary-button:focus-visible,
.species-filter:focus-visible {
  outline: 2px solid var(--vf-focus);
  outline-offset: 3px;
}

/* =====================================
   LISTAGEM DOS PACIENTES
   ===================================== */

.list-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 16px;
}

.list-heading h3 {
  font-size: 18px;
  font-weight: 700;
  color: var(--vf-text);
}

.list-heading span {
  font-size: 12px;
  color: var(--vf-text-muted);
}

.patients-grid {
  display: grid;
  grid-template-columns:
    repeat(auto-fit, minmax(min(100%, 300px), 1fr));
  gap: 20px;
}

.patient-card {
  display: flex;
  flex-direction: column;
  min-width: 0;
  padding: 22px;
  border: 1px solid var(--vf-border);
  border-radius: 18px;
  background: var(--vf-surface);
  box-shadow: var(--vf-shadow-sm);
  transition:
    border-color 0.2s,
    box-shadow 0.2s;
}

.patient-card:hover {
  border-color: var(--vf-primary);
  box-shadow: var(--vf-shadow-md);
}

.patient-header {
  display: flex;
  align-items: center;
  gap: 16px;
  padding-bottom: 20px;
  margin-bottom: 8px;
  border-bottom: 1px solid var(--vf-border);
}

.patient-avatar {
  width: 84px;
  height: 84px;
  flex-shrink: 0;
  overflow: hidden;
  border-radius: 20px;
  background: var(--vf-primary-light);
}

.patient-avatar img {
  display: block;
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.avatar-fallback {
  display: grid;
  place-items: center;
  width: 100%;
  height: 100%;
  color: var(--vf-primary);
}

.patient-identity {
  min-width: 0;
}

.patient-identity h3 {
  margin-top: 5px;
  font-size: 21px;
  line-height: 1.3;
  font-weight: 700;
  color: var(--vf-text);
  overflow-wrap: anywhere;
}

.patient-identity p {
  margin-top: 4px;
  font-size: 12px;
  color: var(--vf-text-muted);
  overflow-wrap: anywhere;
}

.species-badge {
  display: inline-block;
  padding: 4px 10px;
  border-radius: 20px;
  color: var(--vf-primary);
  background: var(--vf-primary-light);
  font-size: 11px;
  font-weight: 600;
  overflow-wrap: anywhere;
}

.patient-information {
  display: flex;
  align-items: center;
  gap: 12px;
  min-width: 0;
  padding: 12px 0;
}

.information-icon {
  display: grid;
  place-items: center;
  flex-shrink: 0;
  width: 36px;
  height: 36px;
  border-radius: 10px;
  color: var(--vf-primary);
  background: var(--vf-primary-light);
}

.information-content {
  min-width: 0;
}

.information-content span {
  display: block;
  color: var(--vf-text-muted);
  font-size: 11px;
}

.information-content strong {
  display: block;
  margin-top: 3px;
  color: var(--vf-text);
  font-size: 13px;
  font-weight: 600;
  overflow-wrap: anywhere;
}

.patient-actions {
  margin-top: auto;
  padding-top: 18px;
}

.patient-actions .primary-button {
  width: 100%;
}

/* =====================================
   ESTADO VAZIO E CARREGAMENTO
   ===================================== */

.empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 12px;
  padding: 48px 24px;
  text-align: center;
  background: var(--vf-surface);
  border: 1px dashed var(--vf-border);
  border-radius: 18px;
}

.empty-state h3 {
  font-size: 17px;
  font-weight: 700;
  color: var(--vf-text);
}

.empty-state p {
  font-size: 13px;
  color: var(--vf-text-secondary);
}

.empty-icon {
  display: grid;
  place-items: center;
  width: 72px;
  height: 72px;
  margin-bottom: 4px;
  border-radius: 22px;
  color: var(--vf-primary);
  background: var(--vf-primary-light);
}

.loading-spinner {
  width: 32px;
  height: 32px;
  border: 3px solid var(--vf-border);
  border-top-color: var(--vf-primary);
  border-radius: 50%;
  animation: girar 0.8s linear infinite;
}

@keyframes girar {
  to {
    transform: rotate(360deg);
  }
}

/* =====================================
   MENSAGENS DE ERRO
   ===================================== */

.error-card {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 20px;
  background: var(--vf-surface);
  border: 1px solid #dc2626;
  border-radius: 14px;
  color: var(--vf-text);
}

.error-card > svg {
  color: #dc2626;
  flex-shrink: 0;
}

.error-card p {
  margin-top: 6px;
  font-size: 13px;
  color: var(--vf-text-secondary);
}

/* =====================================
   MODO ESCURO
   ===================================== */

:global(.vf-professional[data-theme="dark"] .pets-layout) {
  background: #0f172a;
  color: #f1f5f9;
  color-scheme: dark;

  --pets-accent: #6ee7b7;
}

.intro-icon,
.stat-icon,
.avatar-fallback,
.information-icon,
.species-badge,
.empty-icon {
  color: var(--pets-accent, var(--vf-primary));
}

:global(.vf-professional[data-theme="dark"] .pets-layout .page-intro h2),
:global(.vf-professional[data-theme="dark"] .pets-layout .list-heading h3) {
  color: #f8fafc;
}

:global(.vf-professional[data-theme="dark"] .pets-layout .page-intro p),
:global(.vf-professional[data-theme="dark"] .pets-layout .list-heading span) {
  color: #cbd5e1;
}

:global(.vf-professional[data-theme="dark"] .pets-layout .search-field input) {
  background: transparent !important;
  color: #f1f5f9;
}

:global(.vf-professional[data-theme="dark"] .pets-layout .species-filter) {
  background: #1e293b;
  color: #f1f5f9;
}

:global(.vf-professional[data-theme="dark"] .pets-layout .search-field input::placeholder),
:global(.vf-professional[data-theme="dark"] .pets-layout .species-filter::placeholder) {
  color: #94a3b8;
}

:global(.vf-professional[data-theme="dark"] .pets-layout .species-badge) {
  background: #064e3b;
  color: #a7f3d0;
}

:global(.vf-professional[data-theme="dark"] .pets-layout .secondary-button:hover) {
  color: #a7f3d0;
  background: #064e3b;
}

:global(.vf-professional[data-theme="dark"] .pets-layout .error-card > svg) {
  color: #fca5a5;
}

/* =====================================
   RESPONSIVIDADE
   ===================================== */

@media (max-width: 1024px) {
  .stat-card {
    padding: 15px;
    gap: 10px;
  }

  .stat-icon {
    width: 40px;
    height: 40px;
  }
}

@media (max-width: 767px) {
  .pets-content {
    padding: 18px;
  }

  .page-intro h2 {
    font-size: 24px;
  }

  .page-intro p {
    font-size: 12px;
  }

  .intro-icon {
    width: 48px;
    height: 48px;
    border-radius: 13px;
  }

  .stats-grid {
    grid-template-columns: 1fr;
    gap: 10px;
    margin-bottom: 18px;
  }

  .stat-card {
    padding: 14px 16px;
  }

  .stat-card strong {
    font-size: 23px;
  }

  .filter-card {
    padding: 12px;
    gap: 10px;
  }

  .search-field,
  .species-filter,
  .filter-card .secondary-button {
    flex: 1 1 100%;
    width: 100%;
    min-width: 0;
    max-width: none;
  }

  .patients-grid {
    grid-template-columns: 1fr;
    gap: 14px;
  }

  .patient-card {
    padding: 18px;
  }

  .patient-avatar {
    width: 76px;
    height: 76px;
  }
}

/* Acessibilidade */
@media (prefers-reduced-motion: reduce) {
  .patient-card,
  .primary-button,
  .secondary-button {
    transition: none;
  }

  .loading-spinner {
    animation: none;
  }
}

.combobox-filter {
  flex: 1 1 150px;
  width: 100%;
  min-width: 0;
  max-width: 210px;
}

@media (max-width: 767px) {
  .combobox-filter {
    flex: 1 1 100%;
    max-width: none;
  }
}

</style>