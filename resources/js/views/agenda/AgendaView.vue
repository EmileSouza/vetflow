<template>
  <div class="agenda-esmeralda flex min-h-screen" @click="fecharMenuAgenda">
    <AppSidebar />

    <main class="agenda-main min-w-0 flex-1">
      <AppHeader
        title="Agenda"
        actionLabel="+ Novo agendamento"
        actionRoute="/agenda/novo"
      />

      <div class="agenda-content">
        <section class="agenda-intro">
          <div>
            <h2 class="agenda-title">
              Agenda de atendimentos
            </h2>

            <p class="agenda-description">
              Organize e acompanhe as consultas dos seus pacientes.
            </p>
          </div>

          <div class="agenda-today">
            <span>Hoje</span>

            <strong data-cy="agenda-hoje">
              {{ dataAtual }}
            </strong>
          </div>
        </section>

        <div class="agenda-stats">

          <article class="agenda-stat">
            <span>Agendamentos cadastrados</span>

            <strong data-cy="agenda-total">
              {{ carregando || erro ? '—' : agendamentos.length }}
            </strong>
          </article>

          <article class="agenda-stat">
            <span>Atendimentos previstos hoje</span>

            <strong data-cy="agenda-previstos-hoje">
              {{ carregando || erro ? '—' : previstosHoje }}
            </strong>
          </article>

          <article class="agenda-stat agenda-stat-pendente">
            <span>Atendimentos a realizar</span>

            <strong data-cy="agenda-total-a-realizar">
              {{ carregando || erro ? '—' : totalARealizar }}
            </strong>
          </article>

          <article class="agenda-stat">
            <span>Atendimentos concluídos</span>

            <strong data-cy="agenda-total-concluidos">
              {{ carregando || erro ? '—' : totalConcluidos }}
            </strong>
          </article>

          <article class="agenda-stat agenda-stat-cancelado">
            <span>Atendimentos cancelados</span>

            <strong data-cy="agenda-total-cancelados">
              {{ carregando || erro ? '—' : totalCancelados }}
            </strong>
          </article>

        </div>

        <section class="agenda-filter-panel">

          <label class="agenda-search">
            <span class="sr-only">Buscar agendamentos</span>

            <input
              v-model="buscaAgenda"
              data-cy="agenda-busca"
              type="search"
              placeholder="Buscar pet, tutor ou atendimento..."
              :disabled="reagendamentoId !== null"
              class="agenda-field"
            />
          </label>

          <label>
            <span class="sr-only">Filtrar por data</span>

            <input
              v-model="filtroDataAgenda"
              data-cy="agenda-filtro-data"
              type="date"
              :disabled="reagendamentoId !== null"
              class="agenda-field"
            />
          </label>

          <label>
            <span class="sr-only">Filtrar por status</span>

            <select
              v-model="filtroStatusAgenda"
              data-cy="agenda-filtro-status"
              :disabled="reagendamentoId !== null"
              class="agenda-field"
            >
              <option value="">Todos os status</option>
              <option value="pendente">Pendente</option>
              <option value="confirmado">Confirmado</option>
              <option value="concluido">Concluído</option>
              <option value="cancelado">Cancelado</option>
            </select>
          </label>

          <button
            type="button"
            data-cy="agenda-limpar-filtros"
            class="agenda-secondary-button"
            :disabled="reagendamentoId !== null"
            @click="limparFiltrosAgenda"
          >
            Limpar filtros
          </button>

          <button
            type="button"
            class="agenda-secondary-button"
            :disabled="carregando || salvandoReagendamento || reagendamentoId !== null"
            @click="carregarAgendamentos"
          >
            Atualizar
          </button>

        </section>

        <!-- Mensagem de sucesso temporária -->
        <div
          v-if="mensagemSucesso"
          data-cy="agenda-mensagem-sucesso"
          role="status"
          aria-live="polite"
          class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800"
        >
          {{ mensagemSucesso }}
        </div>

        <div
          v-if="erro"
          role="alert"
          class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700"
        >
          <p>{{ erro }}</p>

          <button
            type="button"
            class="mt-2 font-semibold underline"
            @click="carregarAgendamentos"
          >
            Tentar novamente
          </button>
        </div>

        <div
          v-if="carregando"
          role="status"
          class="rounded-xl border border-slate-200 bg-white p-10 text-center text-sm text-slate-500"
        >
          Carregando agendamentos...
        </div>

        <div
          v-else-if="erro"
          class="rounded-xl border border-slate-200 bg-white p-10 text-center text-sm text-slate-500"
        >
          Não foi possível consultar sua agenda.
        </div>

        <div
          v-else-if="agendamentos.length === 0"
          data-cy="agenda-vazia"
          class="rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center"
        >
          <div class="mb-3 text-4xl" aria-hidden="true">
            📅
          </div>

          <h3 class="font-semibold text-slate-900">
            Nenhum agendamento cadastrado
          </h3>

          <p class="mt-2 text-sm text-slate-500">
            Os atendimentos cadastrados na sua conta
            aparecerão aqui.
          </p>

          <RouterLink
            to="/agenda/novo"
            class="mt-5 inline-block rounded-lg bg-emerald-600 px-5 py-3 text-sm font-semibold text-white hover:bg-emerald-700"
          >
            + Criar agendamento
          </RouterLink>
        </div>

        <div
          v-else-if="!agendamentosFiltrados.length"
          data-cy="agenda-sem-resultados"
          class="agenda-empty"
        >
          <h3 class="font-semibold">
            Nenhum agendamento encontrado
          </h3>

          <p class="mt-2 text-sm">
            Não há resultados para os filtros selecionados.
          </p>

          <button
            type="button"
            class="agenda-secondary-button mt-4"
            @click="limparFiltrosAgenda"
          >
            Limpar filtros
          </button>
        </div>

        <!-- Lista de agendamentos -->
        <div v-else class="space-y-4">

          <div class="agenda-list-heading">
            <h3>Atendimentos</h3>

            <span data-cy="agenda-quantidade-resultados">
              {{ agendamentosFiltrados.length }}
              {{ agendamentosFiltrados.length === 1 ? 'resultado' : 'resultados' }}
            </span>
          </div>
          <section
            v-for="grupo in agendamentosAgrupados"
            :key="grupo.chave"
            data-cy="agenda-grupo-pet"
            class="agenda-patient-group"
          >
            <header class="agenda-group-header">

              <div class="agenda-patient">

                <AppAvatar
                  data-cy="agenda-foto-pet"
                  :src="grupo.pet?.foto_publica_url || ''"
                  :name="grupo.pet?.nome || ''"
                  type="pet"
                  shape="rounded"
                  :size="58"
                />

                <div class="min-w-0">
                  <h4
                    data-cy="agenda-grupo-nome"
                    class="agenda-patient-name"
                  >
                    {{ grupo.pet?.nome || 'Pet não informado' }}
                  </h4>

                  <p class="agenda-patient-tutor">
                    Tutor: {{ grupo.pet?.tutor?.nome || 'Não informado' }}
                  </p>
                </div>

              </div>

              <span
                data-cy="agenda-grupo-quantidade"
                class="agenda-group-count"
              >
                {{ grupo.agendamentos.length }}
                {{
                  grupo.agendamentos.length === 1
                    ? 'agendamento'
                    : 'agendamentos'
                }}
              </span>

            </header>

          <article
            v-for="agendamento in grupo.agendamentos"
            :key="agendamento.id"
            data-cy="agenda-item"
            class="agenda-card"
          >

            <div class="agenda-summary">

              <div class="agenda-summary-info">

                <div class="agenda-hour">
                  <strong>
                    {{ formatarHora(agendamento.data_hora) }}
                  </strong>

                  <span>
                    {{ formatarData(agendamento.data_hora) }}
                  </span>
                </div>

                <div class="agenda-appointment-info">
                  <h5 class="agenda-appointment-type">
                    {{ agendamento.tipo || 'Consulta' }}
                  </h5>

                <span
                  v-if="
                    agendamentoAberto(agendamento) &&
                    agendamento.atendimento_em_andamento
                  "
                  data-cy="agenda-atendimento-em-andamento"
                  class="inline-flex items-center gap-1 rounded-full px-3 py-1 text-xs font-semibold"
                  style="background-color: #fef3c7; color: #92400e"
                >
                  Em andamento
                </span>
                  <span v-else
                    data-cy="agenda-status"
                    class="agenda-status"
                    :class="`agenda-status-${normalizarStatusAgenda(agendamento.status)}`"
                  >
                    {{ nomeStatus(agendamento.status) }}
                  </span>

                  <span class="sr-only">
                    Paciente: {{ agendamento.pet?.nome || 'Não informado' }}.
                    Tutor: {{ agendamento.pet?.tutor?.nome || 'Não informado' }}.
                  </span>
                </div>

              </div>

              <div class="agenda-summary-actions">

                <!-- Acao principal -->



                <button
                  v-if="agendamentoAberto(agendamento)"
                  type="button"
                  data-cy="agenda-iniciar-atendimento"
                  class="agenda-primary-button"
                  :disabled="salvandoReagendamento || salvandoCancelamento"
                  @click="abrirAtendimento(agendamento.id)"
                >
                  {{
                    agendamento.atendimento_em_andamento
                      ? 'Continuar atendimento'
                      : 'Iniciar atendimento'
                  }}
                </button>

                <button
                  v-else-if="agendamentoConcluido(agendamento)"
                  type="button"
                  data-cy="agenda-ver-prontuario"
                  class="agenda-primary-button"
                  @click="abrirAtendimento(agendamento.id)"
                >
                  Ver prontuário
                </button>

                <!-- Menu de acoes secundarias -->

                <div
                  class="agenda-menu-wrapper"
                  @click.stop
                  @keydown.esc.stop.prevent="fecharMenuComEscape"
                  @focusout="verificarSaidaMenu"
                >
                  <button
                    type="button"
                    data-cy="agenda-menu-acoes"
                    class="agenda-menu-trigger"
                    :aria-label="`Mais ações do agendamento de ${agendamento.pet?.nome || 'paciente'}`"
                    :aria-expanded="menuAgendamentoId === agendamento.id"
                    :aria-controls="`agenda-menu-${agendamento.id}`"
                    @click="alternarMenuAgenda(agendamento.id, $event)"
                  >
                    <span aria-hidden="true">⋯</span>
                  </button>

                  <div
                    v-if="menuAgendamentoId === agendamento.id"
                    :id="`agenda-menu-${agendamento.id}`"
                    data-cy="agenda-menu-opcoes"
                    class="agenda-menu-panel"
                    :class="{ 'agenda-menu-panel-acima': menuAbreAcima }"
                    :style="{ maxHeight: `${menuAlturaMaxima}px` }"
                  >
                    <button
                      type="button"
                      data-cy="agenda-ver"
                      class="agenda-menu-item"
                      @click="executarAcaoAgenda(agendamento, 'detalhes', $event)"
                    >
                      {{
                        detalhesId === agendamento.id
                          ? 'Ocultar detalhes'
                          : 'Ver detalhes'
                      }}
                    </button>

                    <button
                      v-if="podeReagendar(agendamento)"
                      type="button"
                      data-cy="agenda-reagendar"
                      class="agenda-menu-item"
                      :disabled="salvandoReagendamento || salvandoCancelamento"
                      @click="executarAcaoAgenda(agendamento, 'reagendar', $event)"
                    >
                      {{
                        reagendamentoId === agendamento.id
                          ? 'Fechar reagendamento'
                          : 'Reagendar'
                      }}
                    </button>

                    <template v-if="podeReagendar(agendamento)">

                      <div class="agenda-menu-divider"></div>

                      <button
                        type="button"
                        data-cy="agenda-cancelar"
                        class="agenda-menu-item agenda-menu-danger"
                        :disabled="salvandoReagendamento || salvandoCancelamento || reagendamentoId !== null"
                        @click="executarAcaoAgenda(agendamento, 'cancelar', $event)"
                      >
                        Cancelar agendamento
                      </button>

                    </template>
                  </div>
                </div>

              </div>

            </div>

            <!-- Formulário de reagendamento -->
            <form
              v-if="reagendamentoId === agendamento.id"
              data-cy="agenda-form-reagendar"
              class="mt-4 space-y-4 rounded-xl border border-emerald-200 bg-emerald-50/50 p-4"
              @submit.prevent="salvarReagendamento(agendamento)"
            >
              <h4 class="font-semibold text-slate-900">
                Reagendar atendimento
              </h4>

              <p class="text-sm text-slate-600">
                Horário atual:
                {{ formatarData(agendamento.data_hora) }}
                às
                {{ formatarHora(agendamento.data_hora) }}
              </p>

              <div class="grid gap-4 md:grid-cols-2">
                <label class="block text-sm font-medium text-slate-700">
                  Nova data *

                  <input
                    v-model="formReagendamento.data"
                    data-cy="reagendar-data"
                    type="date"
                    required
                    class="mt-2 block w-full rounded-lg border border-slate-300 bg-white p-3"
                  />
                </label>

                <label class="block text-sm font-medium text-slate-700">
                  Novo horário *

                  <input
                    v-model="formReagendamento.hora"
                    data-cy="reagendar-hora"
                    type="time"
                    required
                    class="mt-2 block w-full rounded-lg border border-slate-300 bg-white p-3"
                  />
                </label>
              </div>

              <label class="block text-sm font-medium text-slate-700">
                Motivo do reagendamento *

                <textarea
                  v-model.trim="formReagendamento.motivo"
                  data-cy="reagendar-motivo"
                  required
                  minlength="3"
                  maxlength="500"
                  rows="3"
                  placeholder="Ex.: Tutor solicitou mudança de horário"
                  class="mt-2 block w-full rounded-lg border border-slate-300 bg-white p-3"
                />
              </label>

              <p
                v-if="erroReagendamento"
                role="alert"
                class="text-sm text-red-700"
              >
                {{ erroReagendamento }}
              </p>

              <div class="flex flex-wrap justify-end gap-3">
                <button
                  type="button"
                  :disabled="salvandoReagendamento"
                  class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 disabled:opacity-50"
                  @click="fecharReagendamento"
                >
                  Cancelar
                </button>

                <button
                  type="submit"
                  data-cy="reagendar-salvar"
                  :disabled="salvandoReagendamento"
                  class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700 disabled:opacity-50"
                >
                  {{
                    salvandoReagendamento
                      ? 'Salvando...'
                      : 'Confirmar reagendamento'
                  }}
                </button>
              </div>
            </form>

            <!-- Detalhes do agendamento -->
            <div
              v-if="detalhesId === agendamento.id"
              class="mt-4 border-t border-slate-100 pt-4"
            >
              <h4 class="font-semibold text-slate-900">
                Detalhes do agendamento
              </h4>

              <div class="mt-3 space-y-2 text-sm text-slate-600">
                <p>
                  <strong>Tipo:</strong>
                  {{ agendamento.tipo || 'Consulta' }}
                </p>

                <p>
                  <strong>Status:</strong>
                  {{ nomeStatus(agendamento.status) }}
                </p>

                <p>
                  <strong>Data:</strong>
                  {{ formatarData(agendamento.data_hora) }}
                </p>

                <p>
                  <strong>Horário:</strong>
                  {{ formatarHora(agendamento.data_hora) }}
                </p>

                <!--
                  IMPORTANTE:
                  Observação administrativa da Agenda.
                  Não representa a observação clínica.
                -->
                <p
                  data-cy="agenda-observacao-agendamento"
                  class="whitespace-pre-line"
                >
                  <strong>Observação do agendamento:</strong>
                  {{
                    agendamento.observacao ||
                    'Nenhuma observação informada no agendamento.'
                  }}
                </p>
              </div>

              <!-- Indicação para consulta de dados clínicos -->
              <div
                v-if="agendamentoConcluido(agendamento)"
                data-cy="agenda-orientacao-prontuario"
                class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-blue-100 bg-blue-50 px-4 py-3"
              >
                <div>
                  <p class="text-sm font-semibold text-blue-900">
                    Informações clínicas
                  </p>

                  <p class="mt-1 text-xs leading-5 text-blue-800">
                    Observações do exame, peso, temperatura
                    e orientações são consultados no prontuário,
                    quando houver registro.
                  </p>
                </div>

                <button
                  type="button"
                  class="rounded-lg border border-blue-200 bg-white px-4 py-2 text-sm font-semibold text-blue-800 hover:bg-blue-100"
                  @click="abrirAtendimento(agendamento.id)"
                >
                  Abrir prontuário
                </button>
              </div>

              <section
                v-if="agendamento.status === 'cancelado'"
                data-cy="agenda-detalhes-cancelamento"
                class="agenda-cancel-history"
              >
                <h5 class="font-semibold">
                  Informações do cancelamento
                </h5>

                <p class="mt-2 text-sm whitespace-pre-wrap break-words">
                  <strong>Motivo:</strong>
                  {{
                    agendamento.motivo_cancelamento ||
                    'Motivo não registrado.'
                  }}
                </p>
              </section>

              <!-- Histórico de reagendamentos -->
              <section
                data-cy="agenda-historico"
                class="mt-5 border-t border-slate-200 pt-4"
              >
                <h5 class="font-semibold text-slate-900">
                  Histórico de reagendamentos
                </h5>

                <p
                  v-if="carregandoHistorico"
                  class="mt-3 text-sm text-slate-500"
                >
                  Carregando histórico...
                </p>

                <div
                  v-else-if="erroHistorico"
                  role="alert"
                  class="mt-3 text-sm text-red-700"
                >
                  <p>{{ erroHistorico }}</p>

                  <button
                    type="button"
                    class="mt-2 font-semibold underline"
                    @click="carregarHistorico(agendamento.id)"
                  >
                    Tentar novamente
                  </button>
                </div>

                <p
                  v-else-if="historico.length === 0"
                  data-cy="agenda-historico-vazio"
                  class="mt-3 text-sm text-slate-500"
                >
                  Nenhuma remarcação registrada para esta consulta.
                </p>

                <ol
                  v-else
                  data-cy="agenda-historico-lista"
                  class="mt-3 space-y-3"
                >
                  <li
                    v-for="registro in historico"
                    :key="registro.id"
                    data-cy="agenda-historico-item"
                    class="rounded-xl border border-slate-200 bg-slate-50 p-3"
                  >
                    <p class="font-medium text-slate-900">
                      {{ formatarData(registro.data_hora_anterior) }}
                      às
                      {{ formatarHora(registro.data_hora_anterior) }}
                      →
                      {{ formatarData(registro.data_hora_nova) }}
                      às
                      {{ formatarHora(registro.data_hora_nova) }}
                    </p>

                    <p class="mt-2 whitespace-pre-line">
                      <strong>Motivo:</strong>
                      {{ registro.motivo }}
                    </p>

                    <p class="mt-1">
                      <strong>Responsável:</strong>
                      {{ registro.veterinario_nome }}
                    </p>

                    <p class="mt-1 text-xs text-slate-500">
                      Registrado em
                      {{ formatarData(registro.created_at) }}
                      às
                      {{ formatarHora(registro.created_at) }}
                    </p>
                  </li>
                </ol>
              </section>
            </div>
          </article>

          </section>

        </div>
      </div>
          <dialog
        ref="dialogoCancelamento"
        data-cy="agenda-modal-cancelamento"
        class="agenda-cancel-dialog"
        aria-labelledby="agenda-cancel-title"
        @cancel.prevent="fecharCancelamento" @keydown.esc.stop.prevent="fecharCancelamento"
      >
        <form
          v-if="agendamentoCancelando"
          @submit.prevent="confirmarCancelamento"
        >
          <div class="agenda-cancel-heading">
            <h3 id="agenda-cancel-title">
              Cancelar agendamento
            </h3>

            <p>
              Confirme os dados do atendimento.
            </p>
          </div>

          <div class="agenda-cancel-patient">
            <AppAvatar
              :src="agendamentoCancelando.pet?.foto_publica_url || ''"
              :name="agendamentoCancelando.pet?.nome || ''"
              type="pet"
              shape="rounded"
              :size="48"
            />

            <div class="min-w-0">
              <strong>
                {{ agendamentoCancelando.pet?.nome || 'Pet não informado' }}
              </strong>

              <p>
                {{ agendamentoCancelando.tipo || 'Consulta' }}
              </p>

              <p>
                {{ formatarData(agendamentoCancelando.data_hora) }}
                às
                {{ formatarHora(agendamentoCancelando.data_hora) }}
              </p>
            </div>
          </div>

          <label
            for="agenda-motivo-cancelamento"
            class="agenda-cancel-label"
          >
            Motivo do cancelamento *
          </label>

          <textarea
            id="agenda-motivo-cancelamento"
            v-model.trim="motivoCancelamento"
            data-cy="agenda-motivo-cancelamento"
            class="agenda-field"
            rows="4"
            minlength="3"
            maxlength="500"
            required
            autofocus
            :disabled="salvandoCancelamento"
            placeholder="Informe o motivo do cancelamento..."
          ></textarea>

          <p class="agenda-cancel-counter">
            {{ motivoCancelamento.length }}/500
          </p>

          <div class="agenda-cancel-notice">
            O horário será liberado e o histórico do atendimento
            será preservado.
          </div>

          <p
            v-if="erroCancelamento"
            data-cy="agenda-erro-cancelamento"
            role="alert"
            class="agenda-cancel-error"
          >
            {{ erroCancelamento }}
          </p>

          <div class="agenda-cancel-actions">
            <button
              type="button"
              data-cy="agenda-manter-agendamento"
              class="agenda-secondary-button"
              :disabled="salvandoCancelamento"
              @click="fecharCancelamento"
            >
              Manter agendamento
            </button>

            <button
              type="submit"
              data-cy="agenda-confirmar-cancelamento"
              class="agenda-danger-primary"
              :disabled="salvandoCancelamento"
            >
              {{
                salvandoCancelamento
                  ? 'Cancelando...'
                  : 'Confirmar cancelamento'
              }}
            </button>
          </div>
        </form>
      </dialog>

    </main>
  </div>
</template>

<script setup>
import {
  computed,
  nextTick,
  onBeforeUnmount,
  onMounted,
  reactive,
  ref
} from 'vue'

import { useRouter } from 'vue-router'

import AppSidebar from '../../components/layout/AppSidebar.vue'
import AppAvatar from '../../components/common/AppAvatar.vue'
import AppHeader from '../../components/layout/AppHeader.vue'
import { profissionalApi } from '../../services/profissionalApi'

import {
  FUSO_HORARIO_AGENDA,
  interpretarDataApi,
  partesDataHora,
  formatarData as formatarDataAgenda,
  formatarHora as formatarHoraAgenda,
  montarDataHoraLocal,
  horarioFuturo
} from '../../utils/fusoHorarioAgenda.js'

const router = useRouter()

const buscaAgenda = ref('')
const filtroDataAgenda = ref('')
const filtroStatusAgenda = ref('')

function normalizarBuscaAgenda(valor) {
  return String(valor || '')
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .toLowerCase()
    .trim()
}

function normalizarStatusAgenda(status) {
  const valor = normalizarBuscaAgenda(status)

  return ['pendente', 'confirmado', 'concluido', 'cancelado']
    .includes(valor)
      ? valor
      : 'desconhecido'
}

const previstosHoje = computed(() => {
  const hoje = partesDataHora(agora.value.toISOString())?.data

  if (!hoje) return 0

  return agendamentos.value.filter(agendamento =>
    agendamentoAberto(agendamento) &&
    partesDataHora(agendamento.data_hora)?.data === hoje
  ).length
})

const totalARealizar = computed(() =>
  agendamentos.value.filter(agendamento =>
    agendamentoAberto(agendamento)
  ).length
)

const totalCancelados = computed(() =>
  agendamentos.value.filter(agendamento =>
    normalizarStatusAgenda(agendamento.status) === 'cancelado'
  ).length
)

const totalConcluidos = computed(() =>
  agendamentos.value.filter(agendamentoConcluido).length
)

const agendamentosFiltrados = computed(() => {
  const termo = normalizarBuscaAgenda(buscaAgenda.value)

  return agendamentos.value.filter(agendamento => {
    const texto = normalizarBuscaAgenda([
      agendamento.pet?.nome,
      agendamento.pet?.tutor?.nome,
      agendamento.tipo
    ].filter(Boolean).join(' '))

    const correspondeBusca =
      !termo || texto.includes(termo)

    const correspondeData =
      !filtroDataAgenda.value ||
      partesDataHora(agendamento.data_hora)?.data === filtroDataAgenda.value

    const correspondeStatus =
      !filtroStatusAgenda.value ||
      normalizarStatusAgenda(agendamento.status) === filtroStatusAgenda.value

    return (
      correspondeBusca &&
      correspondeData &&
      correspondeStatus
    )
  })
})

const agendamentosAgrupados = computed(() => {
  const grupos = new Map()

  for (const agendamento of agendamentosFiltrados.value) {
    const petId =
      agendamento.pet_id ??
      agendamento.pet?.id

    const chave =
      petId !== null &&
      petId !== undefined &&
      petId !== ''
        ? `pet-${String(petId)}`
        : `agendamento-${agendamento.id}`

    if (!grupos.has(chave)) {
      grupos.set(chave, {
        chave,
        pet: agendamento.pet || null,
        agendamentos: []
      })
    }

    grupos.get(chave)
      .agendamentos.push(agendamento)
  }

  return Array.from(grupos.values())
})

function limparFiltrosAgenda() {
  buscaAgenda.value = ''
  filtroDataAgenda.value = ''
  filtroStatusAgenda.value = ''
}

const dialogoCancelamento = ref(null)
const menuAgendamentoId = ref(null)

const menuAbreAcima = ref(false)
const menuAlturaMaxima = ref(220)

async function alternarMenuAgenda(id, evento) {
  if (menuAgendamentoId.value === id) {
    fecharMenuAgenda()
    return
  }

  const botao = evento.currentTarget

  menuAbreAcima.value = false
  menuAlturaMaxima.value = 220
  menuAgendamentoId.value = id

  await nextTick()

  if (menuAgendamentoId.value !== id) return

  const painel = botao
    .closest('.agenda-menu-wrapper')
    ?.querySelector('.agenda-menu-panel')

  if (!painel) return

  const posicao = botao.getBoundingClientRect()

  const limiteInferior = Math.min(
    window.innerHeight,
    botao.closest('main')
      ?.getBoundingClientRect().bottom ??
      window.innerHeight
  )

  const alturaNecessaria = painel.scrollHeight + 2

  const espacoAbaixo =
    limiteInferior - posicao.bottom - 16

  const espacoAcima = posicao.top - 16

  menuAbreAcima.value =
    espacoAbaixo < alturaNecessaria &&
    espacoAcima > espacoAbaixo

  menuAlturaMaxima.value = Math.max(
    60,
    menuAbreAcima.value
      ? espacoAcima
      : espacoAbaixo
  )
}

function fecharMenuAgenda() {
  menuAgendamentoId.value = null
}

function fecharMenuComEscape(evento) {
  const botao = evento.currentTarget
    .querySelector('[data-cy="agenda-menu-acoes"]')

  fecharMenuAgenda()
  botao?.focus()
}

function verificarSaidaMenu(evento) {
  if (
    evento.relatedTarget &&
    !evento.currentTarget.contains(evento.relatedTarget)
  ) {
    fecharMenuAgenda()
  }
}

function executarAcaoAgenda(agendamento, acao, evento) {
  const botao = evento.currentTarget
    .closest('.agenda-menu-wrapper')
    ?.querySelector('[data-cy="agenda-menu-acoes"]')

  fecharMenuAgenda()
  botao?.focus()

  if (acao === 'detalhes') {
    alternarDetalhes(agendamento.id)
  }

  if (acao === 'reagendar') {
    abrirReagendamento(agendamento)
  }

  if (acao === 'cancelar') {
    abrirCancelamento(agendamento)
  }
}

const agendamentoCancelando = ref(null)
const motivoCancelamento = ref('')
const erroCancelamento = ref('')
const salvandoCancelamento = ref(false)

async function abrirCancelamento(agendamento) {
  if (
    !podeReagendar(agendamento) ||
    salvandoCancelamento.value ||
    reagendamentoId.value !== null
  ) {
    return
  }

  agendamentoCancelando.value = agendamento
  motivoCancelamento.value = ''
  erroCancelamento.value = ''

  await nextTick()

  if (!dialogoCancelamento.value?.open) {
    dialogoCancelamento.value?.showModal()
  }
}

function fecharCancelamento() {
  if (salvandoCancelamento.value) {
    return
  }

  dialogoCancelamento.value?.close()

  agendamentoCancelando.value = null
  motivoCancelamento.value = ''
  erroCancelamento.value = ''
}

async function confirmarCancelamento() {
  if (
    salvandoCancelamento.value ||
    !agendamentoCancelando.value
  ) {
    return
  }

  const motivo = motivoCancelamento.value.trim()

  if (motivo.length < 3 || motivo.length > 500) {
    erroCancelamento.value =
      'Informe um motivo de 3 a 500 caracteres.'

    return
  }

  const id = agendamentoCancelando.value.id

  salvandoCancelamento.value = true
  erroCancelamento.value = ''

  let sucesso = false

  try {
    const resultado = await profissionalApi(
      `agendamentos/${id}/cancelar`,
      {
        method: 'POST',
        body: { motivo }
      }
    )

    if (
      String(resultado?.data?.id) !== String(id) ||
      resultado?.data?.status !== 'cancelado'
    ) {
      throw new Error(
        'Resposta de cancelamento inválida. Atualize a agenda.'
      )
    }

    // Atualiza somente o atendimento confirmado pela API.
    // Os indicadores e filtros sao recalculados automaticamente.
    agendamentos.value = agendamentos.value.map(item =>
      String(item.id) === String(id)
        ? {
            ...item,
            status: resultado.data.status,
            motivo_cancelamento:
              resultado.data.motivo_cancelamento
          }
        : item
    )

    sucesso = true

    mostrarMensagemSucesso(
      'Agendamento cancelado com sucesso.'
    )
  } catch (error) {
    erroCancelamento.value =
      error?.message ||
      'Não foi possível cancelar o agendamento.'
  } finally {
    salvandoCancelamento.value = false

    if (sucesso) {
      fecharCancelamento()
    }
  }
}

const agendamentos = ref([])
const carregando = ref(true)
const erro = ref('')

const detalhesId = ref(null)
const mensagemSucesso = ref('')

const reagendamentoId = ref(null)
const salvandoReagendamento = ref(false)
const erroReagendamento = ref('')

const formReagendamento = reactive({
  data: '',
  hora: '',
  motivo: ''
})

const historico = ref([])
const carregandoHistorico = ref(false)
const erroHistorico = ref('')

let versaoConsultaHistorico = 0
let temporizadorSucesso = null
let temporizadorDataAtual = null

// Mantem a data do cabecalho atualizada,
// inclusive quando a tela permanece aberta.
const agora = ref(new Date())

const formatadorCabecalho = new Intl.DateTimeFormat(
  'pt-BR',
  {
    timeZone: FUSO_HORARIO_AGENDA,
    day: 'numeric',
    month: 'long'
  }
)

const dataAtual = computed(() => {
  return formatadorCabecalho.format(agora.value)
})

function limparMensagemSucesso() {
  if (temporizadorSucesso !== null) {
    clearTimeout(temporizadorSucesso)
    temporizadorSucesso = null
  }

  mensagemSucesso.value = ''
}

function mostrarMensagemSucesso(mensagem) {
  limparMensagemSucesso()

  mensagemSucesso.value = mensagem

  temporizadorSucesso = setTimeout(() => {
    mensagemSucesso.value = ''
    temporizadorSucesso = null
  }, 5000)
}

onBeforeUnmount(() => {
  limparMensagemSucesso()

  versaoConsultaHistorico++

  if (temporizadorDataAtual !== null) {
    clearInterval(temporizadorDataAtual)
    temporizadorDataAtual = null
  }
})

// Preserva as mensagens alternativas
// utilizadas pelo template original.
function formatarData(valor) {
  const resultado = formatarDataAgenda(valor)

  return resultado === '—'
    ? 'Data não informada'
    : resultado
}

function formatarHora(valor) {
  const resultado = formatarHoraAgenda(valor)

  return resultado === '—'
    ? '--:--'
    : resultado
}

// Ordena os agendamentos pelo instante real,
// independentemente do formato ISO recebido.
function compararAgendamentos(a, b) {
  const dataA = interpretarDataApi(a.data_hora)
  const dataB = interpretarDataApi(b.data_hora)

  // Datas invalidas ficam no final da listagem.
  if (!dataA && !dataB) return 0
  if (!dataA) return 1
  if (!dataB) return -1

  return dataA.getTime() - dataB.getTime()
}

function nomeStatus(status) {
  const nomes = {
    pendente: 'Pendente',
    confirmado: 'Confirmado',
    concluído: 'Concluído',
    concluido: 'Concluído',
    cancelado: 'Cancelado'
  }

  return nomes[status] || status || 'Não informado'
}

function agendamentoAberto(agendamento) {
  return ['pendente', 'confirmado'].includes(
    agendamento?.status
  )
}

function podeReagendar(agendamento) {
  return agendamentoAberto(agendamento) &&
    !agendamento.atendimento_em_andamento
}

function agendamentoConcluido(agendamento) {
  return ['concluido', 'concluído'].includes(
    agendamento.status
  )
}

function abrirAtendimento(id) {
  router.push({
    path: '/prontuarios',
    query: {
      agendamento_id: String(id)
    }
  })
}

function alternarDetalhes(id) {
  if (detalhesId.value === id) {
    detalhesId.value = null
    versaoConsultaHistorico++
    return
  }

  detalhesId.value = id
  carregarHistorico(id)
}

async function carregarHistorico(id) {
  const minhaVersao = ++versaoConsultaHistorico

  historico.value = []
  erroHistorico.value = ''
  carregandoHistorico.value = true

  try {
    const resultado = await profissionalApi(
      `agendamentos/${id}/remarcacoes`
    )

    if (
      minhaVersao !== versaoConsultaHistorico ||
      detalhesId.value !== id
    ) {
      return
    }

    if (!Array.isArray(resultado?.data)) {
      throw new Error(
        'O histórico retornado pela API é inválido.'
      )
    }

    historico.value = resultado.data
  } catch (error) {
    if (
      minhaVersao !== versaoConsultaHistorico ||
      detalhesId.value !== id
    ) {
      return
    }

    erroHistorico.value =
      error?.message ||
      'Não foi possível carregar o histórico.'
  } finally {
    if (
      minhaVersao === versaoConsultaHistorico &&
      detalhesId.value === id
    ) {
      carregandoHistorico.value = false
    }
  }
}

function fecharReagendamento() {
  if (salvandoReagendamento.value) return

  reagendamentoId.value = null
  erroReagendamento.value = ''

  Object.assign(formReagendamento, {
    data: '',
    hora: '',
    motivo: ''
  })
}

function abrirReagendamento(agendamento) {
  if (!podeReagendar(agendamento)) return

  if (salvandoReagendamento.value) return

  if (reagendamentoId.value === agendamento.id) {
    fecharReagendamento()
    return
  }

  // Converte a data UTC da API para
  // o horario brasileiro antes de preencher.
  const partes = partesDataHora(
    agendamento.data_hora
  )

  if (!partes) {
    erro.value =
      'Não foi possível identificar a data deste agendamento.'

    return
  }

  limparMensagemSucesso()

  erroReagendamento.value = ''
  reagendamentoId.value = agendamento.id

  Object.assign(formReagendamento, {
    data: partes.data,
    hora: partes.horario,
    motivo: ''
  })
}

async function salvarReagendamento(agendamento) {
  if (!podeReagendar(agendamento)) {
    erroReagendamento.value =
      'Este atendimento não pode ser reagendado.'

    return
  }

  if (salvandoReagendamento.value) return

  erroReagendamento.value = ''

  const motivo = formReagendamento.motivo.trim()

  // Monta a data local sem depender
  // do fuso horario do navegador.
  const dataHora = montarDataHoraLocal(
    formReagendamento.data,
    formReagendamento.hora
  )

  // Valida a data e compara com
  // o horario atual brasileiro.
  if (
    !dataHora ||
    !horarioFuturo(
      formReagendamento.data,
      formReagendamento.hora
    )
  ) {
    erroReagendamento.value =
      'Informe uma data e um horário futuros válidos.'

    return
  }

  if (motivo.length < 3 || motivo.length > 500) {
    erroReagendamento.value =
      'Informe um motivo de 3 a 500 caracteres.'

    return
  }

  salvandoReagendamento.value = true

  try {
    await profissionalApi(
      `agendamentos/${agendamento.id}`,
      {
        method: 'PATCH',
        body: {
          data_hora: dataHora,
          motivo_remarcacao: motivo
        }
      }
    )

    reagendamentoId.value = null
    erroReagendamento.value = ''

    Object.assign(formReagendamento, {
      data: '',
      hora: '',
      motivo: ''
    })

    await carregarAgendamentos()

    if (!erro.value) {
      mostrarMensagemSucesso(
        'Consulta reagendada com sucesso.'
      )
    }
  } catch (error) {
    erroReagendamento.value =
      error?.message ||
      'Não foi possível reagendar a consulta.'
  } finally {
    salvandoReagendamento.value = false
  }
}

async function carregarAgendamentos() {
  carregando.value = true
  erro.value = ''
  detalhesId.value = null

  versaoConsultaHistorico++

  try {
    const resultado = await profissionalApi(
      'agendamentos'
    )

    if (!Array.isArray(resultado?.data)) {
      throw new Error(
        'A API retornou uma listagem de agendamentos inválida.'
      )
    }

    agendamentos.value = [
      ...resultado.data
    ].sort(compararAgendamentos)

  } catch (error) {
    agendamentos.value = []

    erro.value =
      error?.message ||
      'Não foi possível carregar a agenda.'
  } finally {
    carregando.value = false
  }
}

onMounted(() => {
  agora.value = new Date()

  // Atualiza o cabecalho a cada minuto.
  temporizadorDataAtual = setInterval(() => {
    agora.value = new Date()
  }, 60000)

  carregarAgendamentos()
})
</script>


<style scoped>
.agenda-esmeralda {
  background: var(--vf-bg, #f8fafc);
  color: var(--vf-text);
}

.agenda-content {
  width: 100%;
  min-width: 0;
  max-width: 1600px;
  margin: 0 auto;
  padding: 28px;
}

.agenda-intro {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 16px;
  margin-bottom: 24px;
}

.agenda-title {
  color: var(--vf-text);
  font-size: 25px;
  font-weight: 700;
  letter-spacing: -0.7px;
}

.agenda-description {
  margin-top: 6px;
  color: var(--vf-text-secondary);
  font-size: 14px;
}

.agenda-today {
  display: flex;
  flex-direction: column;
  gap: 4px;
  padding: 12px 18px;
  background: var(--vf-primary-light);
  color: var(--vf-text);
  border-radius: 14px;
}

.agenda-today span {
  font-size: 12px;
  color: var(--vf-text-secondary);
}

.agenda-today strong {
  font-size: 15px;
}

.agenda-stats {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(100%, 190px), 1fr));
  gap: 16px;
  margin-bottom: 24px;
}

.agenda-stat {
  min-width: 0;
  padding: 20px;
  border: 1px solid var(--vf-border);
  border-radius: 16px;
  background: var(--vf-surface);
  box-shadow: var(--vf-shadow-sm);
}

.agenda-stat span {
  display: block;
  color: var(--vf-text-secondary);
  font-size: 13px;
}

.agenda-stat strong {
  display: block;
  margin-top: 8px;
  font-size: 30px;
  font-weight: 700;
  color: var(--vf-text);
}

.agenda-filter-panel {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 12px;
  padding: 16px;
  margin-bottom: 24px;
  background: var(--vf-surface);
  border: 1px solid var(--vf-border);
  border-radius: 16px;
}

.agenda-filter-panel label {
  display: block;
  min-width: 0;
}

.agenda-search {
  flex: 1 1 220px;
}

.agenda-field {
  display: block;
  width: 100%;
  min-width: 0;
  min-height: 44px;
  padding: 10px 12px;
  background: var(--vf-surface);
  color: var(--vf-text);
  border: 1px solid var(--vf-border);
  border-radius: 10px;
  font-size: 13px;
}

.agenda-field:focus {
  outline: 2px solid var(--vf-focus);
  outline-offset: 2px;
}

.agenda-list-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 8px;
}

.agenda-list-heading h3 {
  font-size: 17px;
  font-weight: 700;
  color: var(--vf-text);
}

.agenda-list-heading span {
  color: var(--vf-text-secondary);
  font-size: 12px;
}

.agenda-card {
  min-width: 0;
  padding: 20px;
  background: var(--vf-surface);
  border: 1px solid var(--vf-border);
  border-radius: 16px;
  box-shadow: var(--vf-shadow-sm);
  transition: border-color 150ms ease;
}

.agenda-card:hover {
  border-color: var(--vf-primary);
}

.agenda-identification {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  flex: 1 1 290px;
  min-width: 0;
  gap: 16px;
}

.agenda-hour {
  display: flex;
  flex-direction: column;
  align-items: center;
  flex-shrink: 0;
  gap: 4px;
  min-width: 104px;
  padding: 12px;
  background: var(--vf-primary-light);
  color: var(--vf-text);
  border-radius: 12px;
}

.agenda-hour strong {
  font-size: 21px;
  font-weight: 700;
}

.agenda-hour span {
  font-size: 11px;
  color: var(--vf-text-secondary);
}

.agenda-patient {
  display: flex;
  align-items: center;
  flex: 1 1 160px;
  min-width: 0;
  gap: 12px;
}

.agenda-patient-name {
  color: var(--vf-text);
  font-size: 16px;
  font-weight: 700;
  overflow-wrap: anywhere;
}

.agenda-patient-tutor {
  margin-top: 4px;
  color: var(--vf-text-secondary);
  font-size: 12px;
  overflow-wrap: anywhere;
}

.agenda-status {
  display: inline-flex;
  align-items: center;
  padding: 5px 11px;
  border-radius: 999px;
  font-size: 11px;
  font-weight: 600;
}

.agenda-status-pendente {
  background: #fef3c7;
  color: #92400e;
}

.agenda-status-confirmado {
  background: #dbeafe;
  color: #1e40af;
}

.agenda-status-concluido {
  background: #dcfce7;
  color: #166534;
}

.agenda-status-cancelado {
  background: #fee2e2;
  color: #991b1b;
}

.agenda-status-desconhecido {
  background: var(--vf-primary-light);
  color: var(--vf-text);
}

.agenda-primary-button,
.agenda-secondary-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-height: 40px;
  padding: 10px 14px;
  border-radius: 10px;
  font-size: 12px;
  font-weight: 600;
  transition: background-color 150ms ease;
}

.agenda-primary-button {
  background: var(--vf-primary);
  color: #ffffff;
  border: 1px solid transparent;
}

.agenda-primary-button:hover {
  background: var(--vf-primary-hover);
}

.agenda-secondary-button {
  background: var(--vf-surface);
  color: var(--vf-text);
  border: 1px solid var(--vf-border);
}

.agenda-secondary-button:hover {
  background: var(--vf-primary-light);
}

.agenda-primary-button:disabled,
.agenda-secondary-button:disabled,
.agenda-field:disabled {
  cursor: not-allowed;
  opacity: 0.55;
}

.agenda-primary-button:focus-visible,
.agenda-secondary-button:focus-visible {
  outline: 2px solid var(--vf-focus);
  outline-offset: 3px;
}

.agenda-empty {
  padding: 40px 20px;
  text-align: center;
  color: var(--vf-text);
  background: var(--vf-surface);
  border: 1px dashed var(--vf-border);
  border-radius: 16px;
}

@media (max-width: 767px) {
  .agenda-content {
    padding: 16px;
  }

  .agenda-title {
    font-size: 21px;
  }

  .agenda-stats {
    grid-template-columns: 1fr;
    gap: 10px;
  }

  .agenda-stat {
    padding: 16px;
  }

  .agenda-filter-panel label,
  .agenda-filter-panel button {
    flex: 1 1 100%;
    width: 100%;
  }

  .agenda-card {
    padding: 14px;
  }

  .agenda-identification {
    flex-basis: 100%;
    gap: 12px;
  }

  .agenda-hour {
    min-width: 90px;
    padding: 10px;
  }

  .agenda-hour strong {
    font-size: 18px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .agenda-card,
  .agenda-primary-button,
  .agenda-secondary-button {
    transition: none;
  }
}

/* ========================================
   AGENDA ESMERALDA
   AGRUPAMENTO POR PACIENTE
   ======================================== */

.agenda-esmeralda,
.agenda-esmeralda .agenda-main,
.agenda-esmeralda .agenda-content {
  background-color: var(--vf-surface) !important;

  background-color: color-mix(
    in srgb,
    var(--vf-surface) 96%,
    #000000 4%
  ) !important;

  color: var(--vf-text);
}

.agenda-main {
  min-height: 100vh;
}

.agenda-patient-group {
  overflow: hidden;
  min-width: 0;

  background: var(--vf-surface);

  border: 1px solid var(--vf-border);
  border-radius: 16px;

  box-shadow: var(--vf-shadow-sm);
}

.agenda-group-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;

  gap: 14px;
  padding: 20px;

  background: var(--vf-surface);
}

.agenda-group-header .agenda-patient-name {
  font-size: 18px;
  font-weight: 700;
}

.agenda-group-count {
  display: inline-flex;
  align-items: center;

  flex-shrink: 0;

  padding: 6px 12px;

  color: var(--vf-text);
  background: var(--vf-primary-light);

  border-radius: 999px;

  font-size: 12px;
  font-weight: 600;
}

.agenda-patient-group .agenda-card {
  padding: 18px 20px;

  background: transparent;

  border: 0;
  border-top: 1px solid var(--vf-border);
  border-radius: 0;

  box-shadow: none;
}

.agenda-patient-group .agenda-card:hover {
  background: var(--vf-primary-light);
  border-top-color: var(--vf-border);
}

.agenda-patient-group .agenda-identification {
  flex: 1 1 120px;
}

.agenda-patient-group .agenda-hour {
  min-width: 112px;
}

.agenda-title,
.agenda-list-heading h3,
.agenda-patient-name {
  color: var(--vf-text);
}

.agenda-description,
.agenda-list-heading span,
.agenda-patient-tutor {
  color: var(--vf-text-secondary);
}

@media (max-width: 767px) {
  .agenda-group-header {
    padding: 16px;
  }

  .agenda-patient-group .agenda-card {
    padding: 14px;
  }

  .agenda-patient-group .agenda-identification {
    flex-basis: 100%;
  }

  .agenda-group-count {
    font-size: 11px;
  }

  .agenda-patient-group .agenda-hour {
    min-width: 100px;
  }
}


.agenda-stat-pendente {
  border-left: 3px solid #d97706;
}


.agenda-stat-cancelado {
  border-left: 3px solid #dc2626;
}


/* Cancelamento de agendamentos */

.agenda-danger-button,
.agenda-danger-primary {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-height: 40px;
  padding: 10px 14px;
  border-radius: 10px;
  font-size: 12px;
  font-weight: 600;
  transition: background 150ms ease;
}

.agenda-danger-button {
  color: #dc2626;
  border: 1px solid #dc2626;
  background: transparent;
}

.agenda-danger-button:hover {
  color: #ffffff;
  background: #dc2626;
}

.agenda-danger-primary {
  color: #ffffff;
  background: #dc2626;
  border: 1px solid #dc2626;
}

.agenda-danger-primary:hover {
  background: #b91c1c;
}

.agenda-danger-button:disabled,
.agenda-danger-primary:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}

.agenda-danger-button:focus-visible,
.agenda-danger-primary:focus-visible {
  outline: 2px solid #dc2626;
  outline-offset: 3px;
}

.agenda-cancel-dialog {
  position: fixed;
  inset: 0;
  margin: auto;
  width: 480px;
  max-width: calc(100% - 32px);
  max-height: 90vh;
  overflow-y: auto;
  padding: 24px;
  color: var(--vf-text);
  background: var(--vf-surface);
  border: 1px solid var(--vf-border);
  border-radius: 18px;
  box-shadow: 0 20px 70px rgb(0 0 0 / 25%);
}

.agenda-cancel-dialog::backdrop {
  background: rgb(0 0 0 / 60%);
}

.agenda-cancel-heading {
  margin-bottom: 20px;
}

.agenda-cancel-heading h3 {
  font-size: 20px;
  font-weight: 700;
}

.agenda-cancel-heading p,
.agenda-cancel-patient p {
  margin-top: 4px;
  font-size: 12px;
  color: var(--vf-text-secondary);
}

.agenda-cancel-patient {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 14px;
  margin-bottom: 20px;
  border: 1px solid var(--vf-border);
  border-radius: 12px;
  background: var(--vf-primary-light);
}

.agenda-cancel-label {
  display: block;
  margin-bottom: 8px;
  font-size: 13px;
  font-weight: 600;
}

.agenda-cancel-counter {
  margin-top: 6px;
  text-align: right;
  font-size: 11px;
  color: var(--vf-text-secondary);
}

.agenda-cancel-notice {
  margin-top: 16px;
  padding: 12px;
  border: 1px solid #d97706;
  border-radius: 10px;
  color: var(--vf-text);
  font-size: 12px;
  line-height: 1.6;
}

.agenda-cancel-error {
  margin-top: 12px;
  padding: 12px;
  border: 1px solid #ef4444;
  border-radius: 10px;
  color: var(--vf-text);
  font-size: 13px;
}

.agenda-cancel-actions {
  display: flex;
  justify-content: flex-end;
  flex-wrap: wrap;
  gap: 10px;
  margin-top: 24px;
}

.agenda-cancel-history {
  margin-top: 16px;
  padding: 14px;
  border: 1px solid #dc2626;
  border-radius: 10px;
  color: var(--vf-text);
}

@media (max-width: 480px) {
  .agenda-cancel-dialog {
    padding: 18px;
  }

  .agenda-cancel-actions button {
    width: 100%;
  }
}


/* ========================================
   AGENDA ESMERALDA - MODELO MINIMALISTA
   ======================================== */

.agenda-patient-group {
  overflow: visible;
}

.agenda-group-header {
  border-radius: 16px 16px 0 0;
}

.agenda-patient-group .agenda-card:last-child {
  border-radius: 0 0 16px 16px;
}

.agenda-patient-group .agenda-card:hover {
  background: transparent;
}

.agenda-summary {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto;
  align-items: center;
  gap: 20px;
  min-width: 0;
}

.agenda-summary-info {
  display: flex;
  align-items: center;
  gap: 20px;
  min-width: 0;
}

.agenda-appointment-info {
  min-width: 0;
}

.agenda-appointment-type {
  margin-bottom: 7px;
  color: var(--vf-text);
  font-size: 14px;
  font-weight: 600;
  overflow-wrap: anywhere;
}

.agenda-summary-actions {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 10px;
}

.agenda-menu-wrapper {
  position: relative;
  flex-shrink: 0;
}

.agenda-menu-trigger {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 42px;
  height: 42px;
  border: 1px solid var(--vf-border);
  border-radius: 10px;
  background: var(--vf-surface);
  color: var(--vf-text);
}

.agenda-menu-trigger span {
  font-size: 26px;
  line-height: 1;
  font-weight: 700;
}

.agenda-menu-trigger:hover,
.agenda-menu-trigger[aria-expanded="true"] {
  background: var(--vf-primary-light);
  border-color: var(--vf-primary);
}

.agenda-menu-panel {
  position: absolute;
  z-index: 25;
  top: calc(100% + 8px);
  right: 0;
  width: 210px;
  padding: 6px;
  background: var(--vf-surface);
  border: 1px solid var(--vf-border);
  border-radius: 12px;
  box-shadow: 0 10px 30px rgb(0 0 0 / 16%);
}

.agenda-menu-item {
  display: block;
  width: 100%;
  min-height: 40px;
  padding: 10px 12px;
  text-align: left;
  color: var(--vf-text);
  font-size: 13px;
  font-weight: 500;
  border: 0;
  border-radius: 7px;
  background: transparent;
}

.agenda-menu-item:hover {
  background: var(--vf-primary-light);
}

.agenda-menu-item:disabled {
  cursor: not-allowed;
  opacity: 0.5;
}

.agenda-menu-trigger:focus-visible,
.agenda-menu-item:focus-visible {
  outline: 2px solid var(--vf-primary);
  outline-offset: 2px;
}

.agenda-menu-divider {
  height: 1px;
  margin: 4px;
  background: var(--vf-border);
}

.agenda-menu-danger {
  color: var(--vf-text);
  border-left: 2px solid #dc2626;
}

.agenda-menu-danger:hover {
  background: #dc2626;
  color: #ffffff;
}

@media (max-width: 767px) {
  .agenda-summary {
    grid-template-columns: minmax(0, 1fr);
    gap: 14px;
  }

  .agenda-summary-info {
    gap: 14px;
  }

  .agenda-summary-actions {
    padding-top: 12px;
    border-top: 1px solid var(--vf-border);
  }

  .agenda-summary-actions > .agenda-primary-button {
    flex: 1;
  }
}


.agenda-menu-panel {
  overflow-y: auto;
  overscroll-behavior: contain;
}

.agenda-menu-panel-acima {
  top: auto;
  bottom: calc(100% + 8px);
}

</style>
