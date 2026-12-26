<template>
  <div class="dashboard-shell">

    <AppSidebar />

    <main class="dashboard-main">

      <AppHeader
        title="Dashboard"
        actionLabel="+ Novo tutor"
        actionRoute="/tutores/novo"
      />

      <div class="dashboard-content">

        <!-- Saudacao profissional -->
        <section class="dashboard-welcome">

          <div>
            <h2
              data-cy="saudacao-dashboard"
              class="welcome-title"
            >
              Olá, Dr. {{ primeiroNome }}!
            </h2>

            <p class="welcome-description">
              Acompanhe seus pacientes e organize
              seus atendimentos.
            </p>
          </div>

          <div class="welcome-date">
            <AppIcon name="calendar" :size="18" />

            <span>{{ dataAtualBrasil }}</span>
          </div>

        </section>

        <!-- Erro da API -->
        <section
          v-if="erro"
          role="alert"
          class="dashboard-alert"
        >
          <AppIcon
            name="alert"
            :size="22"
          />

          <div class="alert-content">
            <p>{{ erro }}</p>

            <AppButton
              variant="secondary"
              size="sm"
              :loading="carregando"
              @click="carregarDashboard"
            >
              Tentar novamente
            </AppButton>
          </div>
        </section>

        <!-- Indicadores reais -->
        <section
          class="metrics-grid"
          aria-label="Indicadores profissionais"
        >
          <AppCard
            v-for="metrica in metricas"
            :key="metrica.chave"
            class="metric-card"
          >
            <div class="metric-heading">

              <div
                class="metric-icon"
                :class="`metric-icon--${metrica.cor}`"
              >
                <AppIcon
                  :name="metrica.icone"
                  :size="22"
                />
              </div>

            </div>

            <p class="metric-label">
              {{ metrica.label }}
            </p>

            <p
              :data-cy="metrica.seletor"
              class="metric-value"
              :aria-busy="carregando"
            >
              {{
                carregando
                  ? '...'
                  : metrica.valor ?? '—'
              }}
            </p>

            <p class="metric-description">
              {{ metrica.descricao }}
            </p>

          </AppCard>
        </section>

        <!-- Area principal -->
        <div class="dashboard-grid">

          <!-- Proximos atendimentos -->
          <AppCard class="appointments-card">

            <template #header>

              <div>
                <h3 class="section-title">
                  Próximos atendimentos
                </h3>

                <p class="section-description">
                  Seus próximos compromissos.
                </p>
              </div>

              <RouterLink
                to="/agenda"
                class="section-link"
              >
                Ver todos

                <AppIcon
                  name="chevronRight"
                  :size="16"
                />
              </RouterLink>

            </template>

            <!-- Carregamento -->
            <div
              v-if="carregando"
              class="loading-state"
              role="status"
            >
              <span
                class="dashboard-spinner"
                aria-hidden="true"
              />

              <p>
                Carregando seus agendamentos...
              </p>

            </div>

            <!-- Falha no carregamento -->
            <div
              v-else-if="erro"
              class="empty-state"
            >
              <div class="empty-icon">
                <AppIcon
                  name="alert"
                  :size="26"
                />
              </div>

              <p class="empty-title">
                Não foi possível carregar os atendimentos.
              </p>

            </div>

            <!-- Nenhuma consulta -->
            <div
              v-else-if="!resumo?.proximos_agendamentos?.length"
              class="empty-state"
            >
              <div class="empty-icon">
                <AppIcon
                  name="calendar"
                  :size="30"
                />
              </div>

              <p class="empty-title">
                Nenhum próximo atendimento encontrado.
              </p>

              <p class="empty-description">
                Seus novos agendamentos aparecerão aqui.
              </p>

              <RouterLink
                to="/agenda"
                class="empty-action"
              >
                <AppIcon
                  name="calendar"
                  :size="17"
                />

                Abrir agenda
              </RouterLink>

            </div>

            <!-- Listagem real -->
            <div
              v-else
              class="appointment-list"
            >
              <article
                v-for="appointment in resumo.proximos_agendamentos"
                :key="appointment.id"
                data-cy="proximo-atendimento"
                class="appointment-item"
              >
                <div class="appointment-pet">

                  <AppAvatar
                    :src="appointment.pet_foto_publica_url || ''"
                    :name="appointment.pet_nome || ''"
                    type="pet"
                    :size="52"
                    shape="rounded"
                    data-cy="appointment-avatar"
                  />

                  <div class="appointment-person">

                    <RouterLink
  v-if="appointment.pet_id != null"
  :to="{
    name: 'PetDetail',
    params: {
      id: appointment.pet_id
    }
  }"
  class="pet-name pet-detail-link"
  data-cy="dashboard-pet-link"
>
  {{
    appointment.pet_nome ||
    'Pet não informado'
  }}

  <AppIcon
    name="chevronRight"
    :size="14"
  />
</RouterLink>

<p v-else class="pet-name">
  {{
    appointment.pet_nome ||
    'Pet não informado'
  }}
</p>

                    <p class="tutor-name">
                      {{
                        appointment.tutor_nome ||
                        'Tutor não informado'
                      }}
                    </p>

                    <p
                      v-if="appointment.tipo"
                      class="appointment-type"
                    >
                      {{ appointment.tipo }}
                    </p>

                  </div>

                </div>

                <div class="appointment-details">

                  <div class="appointment-date">
                    <AppIcon
                      name="clock"
                      :size="16"
                    />

                    <time
                      :datetime="appointment.data_hora"
                    >
                      {{
                        formatarDataHora(
                          appointment.data_hora
                        )
                      }}
                    </time>
                  </div>

                  <AppStatusBadge
                    :status="appointment.status || ''"
                  />

                </div>

              </article>
            </div>

          </AppCard>

          <!-- Acesso rapido -->
          <AppCard class="quick-actions-card">

            <template #header>

              <div>
                <h3 class="section-title">
                  Acesso rápido
                </h3>

                <p class="section-description">
                  Gerencie sua rotina.
                </p>
              </div>

            </template>

            <div class="quick-actions-list">

              <RouterLink
                v-for="acao in acoesRapidas"
                :key="acao.to"
                :to="acao.to"
                class="quick-action"
              >
                <div class="quick-action-icon">
                  <AppIcon
                    :name="acao.icone"
                    :size="21"
                  />
                </div>

                <div class="quick-action-content">

                  <span class="quick-action-title">
                    {{ acao.label }}
                  </span>

                  <span class="quick-action-description">
                    {{ acao.descricao }}
                  </span>

                </div>

                <AppIcon
                  name="chevronRight"
                  :size="17"
                  class="quick-action-chevron"
                />

              </RouterLink>

            </div>

          </AppCard>

        </div>

      </div>

    </main>
  </div>
</template>

<script setup>
import {
  computed,
  onMounted,
  ref
} from 'vue'

import { useAuthStore } from '../stores/auth'

import AppSidebar from '../components/layout/AppSidebar.vue'
import AppHeader from '../components/layout/AppHeader.vue'

import AppCard from '../components/common/AppCard.vue'
import AppIcon from '../components/common/AppIcon.vue'
import AppAvatar from '../components/common/AppAvatar.vue'
import AppButton from '../components/common/AppButton.vue'
import AppStatusBadge from '../components/common/AppStatusBadge.vue'

import {
  partesDataHora
} from '../utils/fusoHorarioAgenda.js'

const auth = useAuthStore()

const user = computed(() => auth.user)

const primeiroNome = computed(() => {
  const nome = String(
    user.value?.nome || ''
  ).trim()

  return nome.split(/\s+/)[0] || 'profissional'
})

const resumo = ref(null)
const carregando = ref(true)
const erro = ref('')

const dataAtualBrasil = ref('')

function atualizarDataAtual() {
  dataAtualBrasil.value =
    new Intl.DateTimeFormat('pt-BR', {
      timeZone: 'America/Sao_Paulo',
      weekday: 'long',
      day: 'numeric',
      month: 'long'
    }).format(new Date())
}

// Indicadores vinculados exclusivamente
// aos dados retornados pela API.
const metricas = computed(() => [
  {
    chave: 'pets',

    label: 'Pets com agendamentos',

    valor: resumo.value?.pets_com_agendamentos,

    descricao: 'Pacientes distintos na sua agenda',

    icone: 'paw',

    cor: 'green',

    seletor: 'total-pets'
  },

  {
    chave: 'agendamentos',

    label: 'Agendamentos',

    valor: resumo.value?.agendamentos_total,

    descricao: 'Total no histórico da sua agenda',

    icone: 'calendar',

    cor: 'blue',

    seletor: 'total-agendamentos'
  },

  {
    chave: 'concluidos',

    label: 'Atendimentos hoje',

    valor: resumo.value?.atendimentos_hoje,

    descricao: 'Consultas concluídas hoje',

    icone: 'check',

    cor: 'green',

    seletor: 'atendimentos-hoje'
  },

  {
    chave: 'ativos-hoje',

    label: 'Consultas previstas hoje',

    valor: resumo.value?.agendamentos_ativos_hoje,

    descricao: 'Pendentes e confirmadas no dia',

    icone: 'clock',

    cor: 'amber',

    seletor: 'agendamentos-ativos-hoje'
  }
])

const acoesRapidas = [
  {
    label: 'Cadastrar pet',

    descricao: 'Adicione um novo paciente',

    icone: 'paw',

    to: '/pets/novo'
  },

  {
    label: 'Minha agenda',

    descricao: 'Gerencie seus atendimentos',

    icone: 'calendar',

    to: '/agenda'
  },

  {
    label: 'Disponibilidade',

    descricao: 'Configure seus horários',

    icone: 'clock',

    to: '/disponibilidade'
  },

  {
    label: 'Prontuários',

    descricao: 'Consulte históricos clínicos',

    icone: 'clipboard',

    to: '/prontuarios'
  }
]

async function carregarDashboard() {
  carregando.value = true
  erro.value = ''

  atualizarDataAtual()

  try {
    const response = await fetch(
      '/api/dashboard-profissional',
      {
        method: 'GET',

        headers: {
          Accept: 'application/json',

          Authorization: `Bearer ${auth.token}`
        }
      }
    )

    if (!response.ok) {
      throw new Error(
        `Falha ao carregar Dashboard: ${response.status}`
      )
    }

    const resultado = await response.json()

    if (
      !resultado?.data ||
      typeof resultado.data.agendamentos_total !== 'number' ||
      typeof resultado.data.pets_com_agendamentos !== 'number' ||
      typeof resultado.data.atendimentos_hoje !== 'number' ||
      !Array.isArray(
        resultado.data.proximos_agendamentos
      )
    ) {
      throw new Error(
        'Resposta inválida da API.'
      )
    }

    resumo.value = resultado.data

  } catch {
    resumo.value = null

    erro.value =
      'Não foi possível carregar os dados do Dashboard.'

  } finally {
    carregando.value = false
  }
}

// Preserva o horario operacional brasileiro.
function formatarDataHora(valor) {
  if (!valor) {
    return 'Sem data'
  }

  const partes = partesDataHora(valor)

  if (!partes) {
    return 'Data inválida'
  }

  return (
    `${partes.dia}/${partes.mes} ` +
    `${partes.hora}:${partes.minuto}`
  )
}

onMounted(carregarDashboard)
</script>

<style scoped>
/* ========================================
   VETFLOW ESMERALDA
   DASHBOARD PROFISSIONAL
   ======================================== */

.dashboard-shell {
  display: flex;

  min-height: 100vh;
  min-height: 100dvh;

  background: var(--vf-background);
}

.dashboard-main {
  flex: 1;

  min-width: 0;
}

.dashboard-content {
  width: 100%;
  max-width: 1600px;

  margin: 0 auto;

  padding: 28px;
}

/* Saudacao */

.dashboard-welcome {
  display: flex;
  align-items: center;
  justify-content: space-between;

  flex-wrap: wrap;

  gap: 16px;

  margin-bottom: 28px;
}

.welcome-title {
  color: var(--vf-text);

  font-size: 30px;
  font-weight: 700;

  letter-spacing: -1px;
  line-height: 1.3;
}

.welcome-description {
  margin-top: 6px;

  color: var(--vf-text-muted);

  font-size: 14px;
  line-height: 1.6;
}

.welcome-date {
  display: flex;
  align-items: center;

  gap: 8px;

  padding: 12px 15px;

  color: var(--vf-text-secondary);

  background: var(--vf-surface);

  font-size: 12px;
  font-weight: 500;

  border: 1px solid var(--vf-border);

  border-radius: var(--vf-radius-md);

  text-transform: capitalize;
}

/* Indicadores */

.metrics-grid {
  display: grid;

  grid-template-columns:
    repeat(4, minmax(0, 1fr));

  gap: 18px;

  margin-bottom: 24px;
}

.metric-card {
  min-width: 0;

  transition:
    box-shadow var(--vf-transition);
}

.metric-card:hover {
  box-shadow: var(--vf-shadow-md);
}

.metric-heading {
  display: flex;
  align-items: center;

  margin-bottom: 16px;
}

.metric-icon {
  display: flex;
  align-items: center;
  justify-content: center;

  width: 46px;
  height: 46px;

  border-radius: var(--vf-radius-md);
}

.metric-icon--green {
  color: var(--vf-success);

  background: var(--vf-primary-light);
}

.metric-icon--blue {
  color: var(--vf-info);

  background: var(--vf-info-bg);
}

.metric-icon--amber {
  color: var(--vf-warning);

  background: var(--vf-warning-bg);
}

.metric-label {
  color: var(--vf-text-secondary);

  font-size: 13px;
  font-weight: 500;
}

.metric-value {
  margin-top: 8px;

  color: var(--vf-text);

  font-size: 32px;
  font-weight: 700;

  font-variant-numeric: tabular-nums;

  line-height: 1.2;
}

.metric-description {
  margin-top: 10px;

  color: var(--vf-text-muted);

  font-size: 11px;
  line-height: 1.5;
}

/* Area principal */

.dashboard-grid {
  display: grid;

  grid-template-columns:
    minmax(0, 1.8fr)
    minmax(0, 1fr);

  align-items: start;

  gap: 24px;
}

.appointments-card,
.quick-actions-card {
  min-width: 0;
}

.section-title {
  color: var(--vf-text);

  font-size: 17px;
  font-weight: 600;

  letter-spacing: -0.3px;
}

.section-description {
  margin-top: 4px;

  color: var(--vf-text-muted);

  font-size: 12px;
}

.section-link {
  display: inline-flex;
  align-items: center;

  gap: 5px;

  color: var(--vf-success);

  font-size: 12px;
  font-weight: 600;

  text-decoration: none;
}

.section-link:hover {
  text-decoration: underline;
}

/* Proximos atendimentos */

.appointment-list {
  display: flex;
  flex-direction: column;

  gap: 10px;
}

.appointment-item {
  display: flex;
  align-items: center;
  justify-content: space-between;

  flex-wrap: wrap;

  gap: 12px;

  min-width: 0;

  padding: 14px;

  border: 1px solid var(--vf-border);

  border-radius: var(--vf-radius-md);

  transition:
    background-color var(--vf-transition),
    border-color var(--vf-transition);
}

.appointment-item:hover {
  background: var(--vf-surface-soft);
}

.appointment-pet {
  display: flex;
  align-items: center;

  flex: 1;

  min-width: 0;

  gap: 12px;
}

.appointment-person {
  min-width: 0;
}

.pet-name {
  color: var(--vf-text);

  font-size: 14px;
  font-weight: 600;

  overflow-wrap: anywhere;
}

.tutor-name {
  margin-top: 4px;

  color: var(--vf-text-muted);

  font-size: 12px;

  overflow-wrap: anywhere;
}

.appointment-type {
  margin-top: 5px;

  color: var(--vf-text-secondary);

  font-size: 11px;

  overflow-wrap: anywhere;
}

.appointment-details {
  display: flex;
  flex-direction: column;
  align-items: flex-end;

  flex-shrink: 0;

  gap: 8px;
}

.appointment-date {
  display: flex;
  align-items: center;

  gap: 5px;

  color: var(--vf-text-secondary);

  font-size: 12px;
  font-weight: 500;

  white-space: nowrap;
}

/* Atalhos */

.quick-actions-list {
  display: flex;
  flex-direction: column;

  gap: 10px;
}

.quick-action {
  display: flex;
  align-items: center;

  gap: 12px;

  padding: 12px;

  color: var(--vf-text);

  text-decoration: none;

  border: 1px solid var(--vf-border);

  border-radius: var(--vf-radius-md);

  transition:
    background-color var(--vf-transition),
    border-color var(--vf-transition);
}

.quick-action:hover {
  background: var(--vf-primary-light);

  border-color: var(--vf-focus);
}

.quick-action-icon {
  display: flex;
  align-items: center;
  justify-content: center;

  flex-shrink: 0;

  width: 42px;
  height: 42px;

  color: var(--vf-success);

  background: var(--vf-primary-light);

  border-radius: var(--vf-radius-sm);
}

.quick-action-content {
  display: flex;
  flex-direction: column;

  flex: 1;

  min-width: 0;

  gap: 4px;
}

.quick-action-title {
  color: var(--vf-text);

  font-size: 13px;
  font-weight: 600;
}

.quick-action-description {
  color: var(--vf-text-muted);

  font-size: 11px;
  line-height: 1.5;
}

.quick-action-chevron {
  flex-shrink: 0;

  color: var(--vf-text-muted);
}

/* Estados da interface */

.empty-state,
.loading-state {
  display: flex;
  flex-direction: column;

  align-items: center;
  justify-content: center;

  gap: 12px;

  min-height: 270px;

  padding: 28px 16px;

  text-align: center;
}

.empty-state {
  border: 1px dashed var(--vf-border);

  border-radius: var(--vf-radius-md);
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

.empty-title {
  color: var(--vf-text);

  font-size: 14px;
  font-weight: 600;
}

.empty-description,
.loading-state p {
  color: var(--vf-text-muted);

  font-size: 12px;
  line-height: 1.6;
}

.empty-action {
  display: inline-flex;
  align-items: center;

  gap: 8px;

  margin-top: 5px;

  padding: 10px 16px;

  color: #ffffff;

  background: var(--vf-primary);

  border-radius: var(--vf-radius-sm);

  font-size: 13px;
  font-weight: 600;

  text-decoration: none;
}

.empty-action:hover {
  background: var(--vf-primary-hover);
}

.dashboard-spinner {
  width: 32px;
  height: 32px;

  border: 3px solid var(--vf-border);
  border-top-color: var(--vf-focus);

  border-radius: 50%;

  animation: dashboard-spin 750ms linear infinite;
}

@keyframes dashboard-spin {
  to {
    transform: rotate(360deg);
  }
}

/* Alertas */

.dashboard-alert {
  display: flex;
  align-items: flex-start;

  gap: 12px;

  margin-bottom: 24px;

  padding: 16px;

  color: var(--vf-danger);

  background: var(--vf-danger-bg);

  border-radius: var(--vf-radius-md);
}

.dashboard-alert > svg {
  flex-shrink: 0;
}

.alert-content {
  display: flex;
  flex-direction: column;
  align-items: flex-start;

  gap: 12px;

  font-size: 13px;
}

/* Acessibilidade */

.section-link:focus-visible,
.quick-action:focus-visible,
.empty-action:focus-visible {
  outline: 2px solid var(--vf-focus);

  outline-offset: 3px;
}

/* ========================================
   RESPONSIVIDADE
   ======================================== */

@media (max-width: 1279px) {
  .metrics-grid {
    grid-template-columns:
      repeat(2, minmax(0, 1fr));
  }

  .dashboard-grid {
    grid-template-columns: minmax(0, 1fr);
  }
}

@media (max-width: 767px) {
  .dashboard-content {
    padding: 16px;
  }

  .dashboard-welcome {
    margin-bottom: 20px;
  }

  .welcome-title {
    font-size: 24px;
  }

  .welcome-description {
    font-size: 13px;
  }

  .metrics-grid {
    gap: 12px;
  }

  .metric-value {
    font-size: 27px;
  }

  .metric-icon {
    width: 40px;
    height: 40px;
  }

  .metric-label {
    font-size: 12px;
  }

  .dashboard-grid {
    gap: 16px;
  }

  .appointment-item {
    padding: 12px;
  }

  .appointment-details {
    flex-direction: row;
    align-items: center;
    justify-content: space-between;

    flex-basis: 100%;

    flex-wrap: wrap;

    padding-top: 10px;

    border-top: 1px solid var(--vf-border);
  }
}

@media (max-width: 350px) {
  .metrics-grid {
    grid-template-columns: minmax(0, 1fr);
  }

  .dashboard-content {
    padding: 12px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .metric-card,
  .appointment-item,
  .quick-action {
    transition: none;
  }

  .dashboard-spinner {
    animation: none;
  }
  .pet-detail-link {
  display: inline-flex;
  align-items: center;
  gap: 4px;

  color: var(--vf-success);

  text-decoration: none;
}

.pet-detail-link svg {
  flex-shrink: 0;
}

.pet-detail-link:hover {
  text-decoration: underline;
}

.pet-detail-link:focus-visible {
  outline: 2px solid var(--vf-focus);
  outline-offset: 3px;
  border-radius: 4px;
}
}
</style>