<template>
  <div class="prontuario-esmeralda flex min-h-screen">
    <AppSidebar />

    <main class="min-w-0 flex-1">
      <AppHeader
        :title="
          registroFinalizado && agendamentoVinculado
            ? 'Prontuário finalizado'
            : modoAtendimento === 'vinculado' || formularioAberto
              ? 'Atendimento clínico'
              : 'Central de prontuários'
        "
      />

      <div class="p-4 sm:p-6 lg:p-8">
        <div class="mx-auto max-w-6xl space-y-6">
          <!-- Cabeçalho -->
          <header class="flex flex-wrap items-start justify-between gap-4">
            <div class="space-y-1">
              <p class="text-xs font-semibold uppercase tracking-widest text-emerald-700">
                VetFlow · Área clínica
              </p>

              <h2
                data-cy="atendimento-titulo"
                class="text-2xl font-bold tracking-tight text-slate-900"
              >
                {{
                  modoAtendimento === 'vinculado' && agendamentoVinculado
                    ? `Atendimento — ${agendamentoVinculado.pet.nome}`
                    : 'Central de prontuários'
                }}
              </h2>

              <p
                v-if="agendamentoVinculado"
                data-cy="atendimento-resumo"
                class="text-sm text-slate-500"
              >
                {{
                  agendamentoVinculado.pet.tutor?.nome ||
                  'Tutor não informado'
                }}
                <span class="mx-1">·</span>
                {{
                  formatarDataAgendamento(
                    agendamentoVinculado.data_hora
                  )
                }}
              </p>

              <p v-else class="text-sm text-slate-500">
                Consulte e organize os registros dos pacientes.
              </p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
              <span
                v-if="registroFinalizado && agendamentoVinculado"
                class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-800"
              >
                Finalizado
              </span>

              <span
                v-else-if="prontuarioEmEdicaoId && formularioAberto"
                data-cy="atendimento-status-rascunho"
                class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800"
              >
                Rascunho
              </span>

              <button
                v-if="modoAtendimento === 'vinculado'"
                type="button"
                :disabled="salvando"
                class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-50"
                @click="voltarAgenda"
              >
                Voltar à Agenda
              </button>

              <button
                v-else
                type="button"
                :disabled="salvando || carregandoVinculo"
                class="rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700 disabled:opacity-50"
                @click="abrirFormulario"
              >
                {{
                  formularioAberto
                    ? 'Fechar formulário'
                    : '+ Nova consulta'
                }}
              </button>
            </div>
          </header>

          <!-- Mensagem temporária: desaparece em 5 segundos -->
          <div
            v-if="mensagemSucesso"
            data-cy="prontuario-sucesso"
            role="status"
            aria-live="polite"
            class="rounded-xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm font-medium text-emerald-800"
          >
            {{ mensagemSucesso }}
          </div>

          <div
            v-if="erroVinculo"
            data-cy="atendimento-erro-vinculo"
            role="alert"
            class="rounded-xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-700"
          >
            {{ erroVinculo }}
          </div>

          <div
            v-if="erroLista"
            role="alert"
            class="rounded-xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-700"
          >
            {{ erroLista }}
          </div>

          <div
            v-if="carregandoVinculo"
            data-cy="atendimento-carregando"
            role="status"
            class="rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-600"
          >
            Carregando o atendimento...
          </div>

          <!-- Atendimento em duas colunas -->
          <div
            v-if="
              !carregandoVinculo &&
              (
                (formularioAberto && !erroVinculo) ||
                (registroFinalizado && agendamentoVinculado)
              )
            "
            class="atendimento-layout"
            :class="{
              'atendimento-com-resumo': petIdResumo
            }"
          >
            <div
              class="atendimento-colunas"
              :class="{
                'duas-colunas': petIdResumo
              }"
            >
              <!-- Coluna esquerda: resumo do paciente -->
              <AppResumoClinicoPet
                v-if="petIdResumo"
                :pet-id="petIdResumo"
                :registros="registros"
                :registro-atual-id="prontuarioEmEdicaoId ?? registroFinalizado?.id"
                :carregando-historico="carregando"
                :erro-historico="erroLista"
                :historico-externo="modoAtendimento === 'vinculado'"
                @ver-historico="abrirHistoricoPeloResumo"
                @recarregar-historico="carregarRegistros"
              />

              <!-- Coluna direita: atendimento -->
              <div class="atendimento-dados">


          <!-- Ficha de um prontuário já finalizado -->
          <section
            v-if="
              registroFinalizado &&
              agendamentoVinculado &&
              !carregandoVinculo
            "
            data-cy="atendimento-finalizado"
            class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"
          >
            <div
              class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 bg-slate-50 px-5 py-4 sm:px-6"
            >
              <div>
                <h3 class="font-semibold text-slate-900">
                  Prontuário deste atendimento
                </h3>

                <p class="mt-0.5 text-xs text-slate-500">
                  Registro clínico somente para consulta
                </p>
              </div>

              <span class="text-xs font-medium text-slate-500">
                Somente leitura
              </span>
            </div>

            <div class="space-y-5 p-5 sm:p-6">
              <div class="grid gap-3 sm:grid-cols-3">
                <div class="rounded-xl bg-slate-50 p-4">
                  <p class="text-xs font-medium text-slate-500">
                    Motivo
                  </p>

                  <p class="mt-1 font-semibold text-slate-900">
                    {{
                      registroFinalizado.motivo ||
                      'Não informado'
                    }}
                  </p>
                </div>

                <div class="rounded-xl bg-slate-50 p-4">
                  <p class="text-xs font-medium text-slate-500">
                    Peso
                  </p>

                  <p class="mt-1 font-semibold text-slate-900">
                    {{ valorPeso(registroFinalizado) }}
                  </p>
                </div>

                <div class="rounded-xl bg-slate-50 p-4">
                  <p class="text-xs font-medium text-slate-500">
                    Temperatura
                  </p>

                  <p class="mt-1 font-semibold text-slate-900">
                    {{ valorTemperatura(registroFinalizado) }}
                  </p>
                </div>
              </div>

              <div class="grid gap-4 md:grid-cols-2">
                <div class="rounded-xl border border-slate-200 p-4">
                  <h4 class="font-semibold text-slate-900">
                    Observações clínicas
                  </h4>

                  <p class="mt-3 whitespace-pre-line text-sm leading-6 text-slate-600">
                    {{
                      registroFinalizado.observacoes ||
                      'Nenhuma observação registrada.'
                    }}
                  </p>
                </div>

                <div class="rounded-xl border border-slate-200 p-4">
                  <h4 class="font-semibold text-slate-900">
                    Conduta e orientações
                  </h4>

                  <ol
                    v-if="orientacoesDoRegistro(registroFinalizado).length"
                    class="mt-3 list-decimal space-y-2 pl-5 text-sm leading-6 text-slate-600"
                  >
                    <li
                      v-for="(item, i) in orientacoesDoRegistro(registroFinalizado)"
                      :key="i"
                      class="whitespace-pre-line"
                    >
                      {{ item }}
                    </li>
                  </ol>

                  <p v-else class="mt-3 text-sm text-slate-500">
                    Nenhuma orientação registrada.
                  </p>
                </div>
              </div>
            </div>
          </section>

          <!-- Formulário -->
          <form
            v-if="
              formularioAberto &&
              !carregandoVinculo &&
              !erroVinculo
            "
            data-cy="prontuario-formulario"
            class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6"
            @submit.prevent="enviarFormulario"
          >
            <div class="mb-5 border-b border-slate-100 pb-4">
              <h3 class="text-lg font-semibold text-slate-900">
                Dados clínicos
              </h3>

              <p class="mt-1 text-sm text-slate-500">
                Registre as informações da consulta.
              </p>
            </div>

            <div class="grid gap-5 md:grid-cols-2">
              <label
                v-if="modoAtendimento === 'avulso'"
                class="text-sm font-medium text-slate-700 md:col-span-2"
              >
                Pet *

                <select
                  v-model="form.pet_id"
                  data-cy="atendimento-pet"
                  required
                  class="campo mt-2"
                >
                  <option value="">Selecione um pet</option>

                  <option
                    v-for="pet in pets"
                    :key="pet.id"
                    :value="String(pet.id)"
                  >
                    {{ pet.nome }} —
                    {{ pet.tutor?.nome || 'Sem tutor' }}
                  </option>
                </select>
              </label>



              <label class="text-sm font-medium text-slate-700 md:col-span-2">
                Motivo da consulta *

                <input
                  v-model.trim="form.motivo"
                  data-cy="atendimento-motivo"
                  required
                  maxlength="255"
                  class="campo mt-2"
                  placeholder="Ex.: Consulta de rotina"
                />
              </label>

              <label class="text-sm font-medium text-slate-700">
                Peso (kg)

                <input
                  v-model="form.peso_kg"
                  data-cy="atendimento-peso"
                  type="number"
                  step="0.01"
                  min="0.01"
                  max="999.99"
                  class="campo mt-2"
                  placeholder="5.40"
                />
              </label>

              <label class="text-sm font-medium text-slate-700">
                Temperatura (°C)

                <input
                  v-model="form.temperatura_c"
                  data-cy="atendimento-temperatura"
                  type="number"
                  step="0.1"
                  min="20"
                  max="50"
                  class="campo mt-2"
                  placeholder="38.6"
                />
              </label>

              <label class="text-sm font-medium text-slate-700 md:col-span-2">
                Observações clínicas

                <textarea
                  v-model.trim="form.observacoes"
                  data-cy="atendimento-observacoes"
                  maxlength="10000"
                  rows="4"
                  class="campo mt-2"
                  placeholder="Descreva os achados do exame."
                />
              </label>
            </div>

            <!-- Orientações -->
            <section
              data-cy="secao-prescricao"
              class="mt-7 border-t border-slate-100 pt-6"
            >
              <div class="mb-4">
                <h4 class="font-semibold text-slate-900">
                  Conduta e orientações
                </h4>

                <p class="mt-1 text-sm text-slate-500">
                  Adicione cada orientação em um campo separado.
                </p>
              </div>

              <div class="space-y-3">
                <div
                  v-for="(item, i) in orientacoes"
                  :key="i"
                  class="rounded-xl border border-slate-200 bg-slate-50 p-3"
                >
                  <div class="mb-2 flex items-center justify-between gap-3">
                    <label
                      :for="`orientacao-${i}`"
                      class="text-sm font-semibold text-slate-700"
                    >
                      Orientação {{ i + 1 }}
                    </label>

                    <button
                      type="button"
                      :disabled="salvando"
                      class="text-xs font-semibold text-red-700 hover:underline disabled:opacity-50"
                      @click="removerOrientacao(i)"
                    >
                      Remover
                    </button>
                  </div>

                  <textarea
                    :id="`orientacao-${i}`"
                    v-model="orientacoes[i]"
                    data-cy="orientacao-item"
                    :disabled="salvando"
                    rows="2"
                    class="campo bg-white"
                    placeholder="Digite uma orientação..."
                  />
                </div>
              </div>

              <div class="mt-4 flex flex-wrap items-center gap-3">
                <button
                  type="button"
                  data-cy="orientacao-adicionar"
                  :disabled="salvando"
                  class="rounded-xl border border-emerald-300 px-4 py-2 text-sm font-semibold text-emerald-800 hover:bg-emerald-50 disabled:opacity-50"
                  @click="adicionarOrientacao"
                >
                  + Adicionar orientação
                </button>

                <button
                  type="button"
                  data-cy="preparar-receita"
                  :disabled="salvando || itensReceita.length === 0"
                  class="rounded-xl border border-blue-300 px-4 py-2 text-sm font-semibold text-blue-800 hover:bg-blue-50 disabled:opacity-50"
                  @click="mostrarPreviaReceita = true"
                >
                  Preparar receita
                </button>
              </div>

              <p class="mt-3 text-xs text-slate-500">
                Prévia das orientações. A emissão da receita formal
                será implementada separadamente.
              </p>
            </section>

            <div
              v-if="erroFormulario"
              role="alert"
              class="mt-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700"
            >
              {{ erroFormulario }}
            </div>

            <div
              class="mt-7 flex flex-wrap justify-end gap-3 border-t border-slate-100 pt-5"
            >
              <button
                type="button"
                :disabled="salvando"
                class="rounded-xl border border-slate-300 px-4 py-3 text-sm font-medium text-slate-700 disabled:opacity-50"
                @click="fecharFormulario"
              >
                {{
                  modoAtendimento === 'vinculado'
                    ? 'Voltar à Agenda'
                    : 'Cancelar'
                }}
              </button>

              <button
                v-if="
                  modoAtendimento === 'avulso' &&
                  !prontuarioEmEdicaoId
                "
                type="submit"
                :disabled="salvando || !pets.length"
                class="rounded-xl border border-emerald-300 px-4 py-3 text-sm font-semibold text-emerald-800 disabled:opacity-50"
              >
                Salvar consulta
              </button>

              <button
                type="button"
                data-cy="atendimento-salvar-rascunho"
                :disabled="salvando || !form.pet_id"
                class="rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-900 disabled:opacity-50"
                @click="salvarRascunho"
              >
                {{ salvando ? 'Salvando...' : 'Salvar rascunho' }}
              </button>

              <button
                type="button"
                data-cy="atendimento-finalizar"
                :disabled="salvando || !form.pet_id"
                class="rounded-xl bg-emerald-600 px-5 py-3 text-sm font-semibold text-white hover:bg-emerald-700 disabled:opacity-50"
                @click="solicitarFinalizacao"
              >
                Finalizar atendimento
              </button>
            </div>
          </form>

              </div>
            </div>
          </div>


          <!-- Paciente selecionado -->
          <section
            v-if="filtroPacienteAtivo && modoAtendimento === 'avulso'"
            data-cy="prontuario-paciente-selecionado"
            class="flex flex-wrap items-center justify-between gap-4 rounded-xl border p-4"
            style="background: var(--vf-surface); border-color: var(--vf-border); color: var(--vf-text)"
          >
            <div>
              <h3 class="font-semibold">
                Histórico do paciente
              </h3>

              <p class="mt-1 text-sm">
                {{
                  registrosDoPaciente[0]?.pet?.nome ||
                  'Paciente selecionado'
                }}
              </p>
            </div>

            <div class="flex flex-wrap gap-3">
              <RouterLink
                to="/pets"
                class="text-sm font-semibold hover:underline"
              >
                Voltar aos pets
              </RouterLink>

              <RouterLink
                to="/prontuarios"
                data-cy="prontuario-limpar-paciente"
                class="text-sm font-semibold hover:underline"
              >
                Ver todos os prontuários
              </RouterLink>
            </div>
          </section>

          <!-- Busca e filtros -->
          <section
            v-if="modoAtendimento === 'avulso' && !carregandoVinculo"
            class="space-y-5"
          >

            <div class="vf-record-stats">

              <article class="vf-record-stat">
                <span class="vf-record-icon">
                  <AppIcon name="paw" :size="22" />
                </span>

                <div>
                  <p>Pacientes</p>
                  <strong data-cy="prontuario-total-pacientes">
                    {{ carregando || erroLista ? '—' : indicadores.pacientes }}
                  </strong>
                </div>
              </article>

              <article class="vf-record-stat">
                <span class="vf-record-icon">
                  <AppIcon name="clipboard" :size="22" />
                </span>

                <div>
                  <p>Prontuários</p>
                  <strong data-cy="prontuario-total-registros">
                    {{ carregando || erroLista ? '—' : indicadores.prontuarios }}
                  </strong>
                </div>
              </article>

              <article class="vf-record-stat vf-stat-draft">
                <span class="vf-record-icon">
                  <AppIcon name="clock" :size="22" />
                </span>

                <div>
                  <p>Em andamento</p>
                  <strong data-cy="prontuario-total-rascunhos">
                    {{ carregando || erroLista ? '—' : indicadores.andamento }}
                  </strong>
                </div>
              </article>

              <article class="vf-record-stat">
                <span class="vf-record-icon">
                  <AppIcon name="clipboard" :size="22" />
                </span>

                <div>
                  <p>Finalizados</p>
                  <strong data-cy="prontuario-total-finalizados">
                    {{ carregando || erroLista ? '—' : indicadores.finalizados }}
                  </strong>
                </div>
              </article>
            </div>

            <div class="vf-record-filter">
              <div class="vf-filter-search">
                <label class="block">
                  <span class="sr-only">
                    Buscar prontuários
                  </span>

                  <input
                    v-model="busca"
                    data-cy="prontuario-busca"
                    type="search"
                    class="campo"
                    placeholder="Buscar pet, tutor, espécie, raça ou motivo..."
                  />
                </label>
              </div>

              <div class="vf-filter-fields">

                <label>
                  Veterinário

                  <input
                    :value="nomeVeterinario"
                    data-cy="prontuario-veterinario"
                    readonly
                    class="campo mt-2"
                  />
                </label>

                <label>
                  Status

                  <select
                    v-model="filtroStatus"
                    data-cy="prontuario-filtro-status"
                    class="campo mt-2"
                  >
                    <option value="todos">
                      Todos os status
                    </option>
                    <option value="rascunho">
                      Em andamento
                    </option>
                    <option value="finalizado">
                      Finalizados
                    </option>
                  </select>
                </label>

                <label>
                  Data inicial

                  <input
                    v-model="dataInicial"
                    type="date"
                    data-cy="prontuario-data-inicial"
                    class="campo mt-2"
                  />
                </label>

                <label>
                  Data final

                  <input
                    v-model="dataFinal"
                    type="date"
                    data-cy="prontuario-data-final"
                    :min="dataInicial || undefined"
                    :aria-invalid="Boolean(erroPeriodo)"
                    :class="[
                      'campo mt-2',
                      { 'vf-record-invalid': erroPeriodo }
                    ]"
                  />

                  <span
                    v-if="erroPeriodo"
                    role="alert"
                    class="vf-record-error"
                  >
                    {{ erroPeriodo }}
                  </span>
                </label>
              </div>

              <div class="vf-filter-footer">
                <span>
                  {{ registrosVisiveis.length }}
                  {{ registrosVisiveis.length === 1 ? 'registro encontrado' : 'registros encontrados' }}
                </span>

                <button
                  type="button"
                  data-cy="prontuario-limpar-filtros"
                  class="vf-record-secondary"
                  @click="limparFiltros"
                >
                  Limpar filtros
                </button>
              </div>
            </div>
          </section>

          <!-- Histórico -->
          <section
            v-if="!carregandoVinculo && !erroVinculo"
            class="space-y-4"
          >
            <button
              v-if="
                modoAtendimento === 'vinculado' &&
                agendamentoVinculado
              "
              type="button"
              ref="botaoHistoricoResumo"
              data-cy="alternar-historico-clinico"
              class="flex w-full items-center justify-between rounded-xl border border-slate-200 bg-white px-5 py-4 text-left text-sm font-semibold text-slate-800 hover:bg-slate-50"
              @click="historicoAberto = !historicoAberto"
            >
              <span>
                Histórico clínico anterior
                ({{ registrosVisiveis.length }})
              </span>

              <span class="text-emerald-700">
                {{ historicoAberto ? 'Ocultar' : 'Mostrar' }}
              </span>
            </button>

            <div
              v-if="
                modoAtendimento === 'avulso' ||
                historicoAberto
              "
              class="space-y-3"
            >
              <div
                v-if="carregando"
                role="status"
                class="py-8 text-center text-sm text-slate-500"
              >
                Carregando prontuários...
              </div>

              <div
                v-else-if="
                  registrosVisiveis.length === 0 &&
                  !erroLista
                "
                class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500"
              >
                {{
                  modoAtendimento === 'vinculado'
                    ? 'Nenhum prontuário anterior para este paciente.'
                    : 'Nenhum prontuário encontrado para os filtros.'
                }}
              </div>

              <section
                v-for="grupo in !carregando ? gruposPacientes : []"
                :key="grupo.id"
                data-cy="prontuario-grupo-paciente"
                class="vf-patient-record"
              >
                <div
                  v-if="modoAtendimento === 'avulso'"
                  class="vf-patient-record-header"
                  :class="{
                    'vf-patient-record-expanded':
                      grupoEstaAberto(grupo)
                  }"
                >
                  <AppAvatar
                    :src="grupo.pet.foto_publica_url || ''"
                    :name="grupo.pet.nome || ''"
                    type="pet"
                    :size="58"
                    shape="rounded"
                  />

                  <div class="vf-patient-record-info">
                    <strong>
                      {{ grupo.pet.nome || 'Pet não informado' }}
                    </strong>

                    <span>
                      Tutor: {{ grupo.pet.tutor?.nome || 'Não informado' }}
                    </span>

                    <span v-if="grupo.pet.especie || grupo.pet.raca">
                      {{
                        [grupo.pet.especie, grupo.pet.raca]
                          .filter(Boolean)
                          .join(' · ')
                      }}
                    </span>
                  </div>

                  <span class="vf-record-count">
                    {{ grupo.registros.length }}
                    {{
                      grupo.registros.length === 1
                        ? 'prontuário'
                        : 'prontuários'
                    }}
                  </span>

                  <button
                    type="button"
                    data-cy="prontuario-expandir-paciente"
                    class="vf-record-arrow"
                    :aria-expanded="grupoEstaAberto(grupo)"
                    :aria-label="
                      grupoEstaAberto(grupo)
                        ? `Recolher histórico de ${grupo.pet.nome}`
                        : `Expandir histórico de ${grupo.pet.nome}`
                    "
                    :aria-controls="`historico-pet-${grupo.id}`"
                    @click="alternarGrupo(grupo)"
                  >
                    <span
                      class="vf-record-chevron"
                      aria-hidden="true"
                    ></span>
                  </button>
                </div>

                <div
                  v-show="grupoEstaAberto(grupo)"
                  :id="`historico-pet-${grupo.id}`"
                  class="vf-record-history"
                >
                  <h3 class="vf-history-title">
                    Histórico de atendimentos
                  </h3>

                  <div class="vf-record-timeline">

              <article
                v-for="registro in grupo.registros"
                :key="registro.id"
                data-cy="prontuario-item"
                class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"
              >
                <div class="vf-record-appointment">
                  <div class="vf-record-appointment-info">
                    <p class="vf-record-date">
                      {{ formatarData(registro.data_consulta) }}
                    </p>

                    <h4>
                      {{ registro.motivo || 'Motivo não informado' }}
                    </h4>

                    <span
                      :class="[
                        'vf-record-status',
                        registro.status === 'rascunho'
                          ? 'vf-status-draft'
                          : 'vf-status-done'
                      ]"
                    >
                      {{
                        registro.status === 'rascunho'
                          ? 'Em andamento'
                          : 'Finalizado'
                      }}
                    </span>
                  </div>

                  <div class="vf-record-actions">
                    <button
                      v-if="
                        modoAtendimento === 'avulso' &&
                        registro.status === 'rascunho'
                      "
                      type="button"
                      data-cy="prontuario-continuar"
                      :disabled="salvando"
                      class="vf-record-secondary"
                      @click="continuarRascunho(registro)"
                    >
                      Continuar
                    </button>

                    <button
                      type="button"
                      data-cy="prontuario-ver-registro"
                      :aria-expanded="detalhesId === registro.id"
                      class="vf-record-primary"
                      @click="alternarDetalhes(registro.id)"
                    >
                      {{
                        detalhesId === registro.id
                          ? 'Ocultar'
                          : 'Ver prontuário'
                      }}
                    </button>
                  </div>
                </div>

                <div
                  v-if="detalhesId === registro.id"
                  class="space-y-4 border-t border-slate-100 p-4 sm:p-5"
                >
                  <div class="grid gap-3 sm:grid-cols-3">
                    <div class="rounded-xl bg-slate-50 p-3">
                      <p class="text-xs text-slate-500">
                        Motivo
                      </p>
                      <p class="mt-1 font-medium text-slate-900">
                        {{ registro.motivo }}
                      </p>
                    </div>

                    <div class="rounded-xl bg-slate-50 p-3">
                      <p class="text-xs text-slate-500">
                        Peso
                      </p>
                      <p class="mt-1 font-medium text-slate-900">
                        {{ valorPeso(registro) }}
                      </p>
                    </div>

                    <div class="rounded-xl bg-slate-50 p-3">
                      <p class="text-xs text-slate-500">
                        Temperatura
                      </p>
                      <p class="mt-1 font-medium text-slate-900">
                        {{ valorTemperatura(registro) }}
                      </p>
                    </div>
                  </div>

                  <div class="grid gap-4 md:grid-cols-2">
                    <div class="rounded-xl border border-slate-200 p-4">
                      <h5 class="font-semibold text-slate-900">
                        Observações clínicas
                      </h5>

                      <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-600">
                        {{
                          registro.observacoes ||
                          'Nenhuma observação registrada.'
                        }}
                      </p>
                    </div>

                    <div class="rounded-xl border border-slate-200 p-4">
                      <h5 class="font-semibold text-slate-900">
                        Conduta e orientações
                      </h5>

                      <ol
                        v-if="orientacoesDoRegistro(registro).length"
                        class="mt-2 list-decimal space-y-2 pl-5 text-sm leading-6 text-slate-600"
                      >
                        <li
                          v-for="(item, i) in orientacoesDoRegistro(registro)"
                          :key="i"
                          class="whitespace-pre-line"
                        >
                          {{ item }}
                        </li>
                      </ol>

                      <p v-else class="mt-2 text-sm text-slate-500">
                        Nenhuma orientação registrada.
                      </p>
                    </div>
                  </div>
                </div>
              </article>

                  </div>
                </div>
              </section>
            </div>
          </section>
        </div>
      </div>
    </main>

    <!-- Prévia das orientações -->
    <div
      v-if="mostrarPreviaReceita"
      class="fixed inset-0 z-40 flex items-center justify-center bg-slate-900/60 p-4"
      @click.self="mostrarPreviaReceita = false"
    >
      <section
        role="dialog"
        aria-modal="true"
        aria-labelledby="titulo-previa-receita"
        data-cy="receita-previa"
        class="w-full max-w-xl rounded-2xl bg-white p-6 shadow-xl"
      >
        <h2
          id="titulo-previa-receita"
          class="text-lg font-semibold text-slate-900"
        >
          Prévia das orientações
        </h2>

        <p class="mt-2 text-sm text-slate-600">
          Confira os itens antes de preparar uma
          receita veterinária formal.
        </p>

        <p
          v-if="agendamentoVinculado"
          class="mt-4 text-sm font-medium text-slate-800"
        >
          Paciente: {{ agendamentoVinculado.pet.nome }}
        </p>

        <ol
          class="mt-5 list-decimal space-y-3 pl-5 text-sm text-slate-800"
        >
          <li
            v-for="(item, i) in itensReceita"
            :key="i"
            class="whitespace-pre-line"
          >
            {{ item }}
          </li>
        </ol>

        <p class="mt-5 text-xs text-slate-500">
          Prévia do texto informado. Não é receita emitida,
          assinada ou validada.
        </p>

        <div class="mt-6 flex justify-end">
          <button
            type="button"
            data-cy="receita-fechar-previa"
            class="rounded-xl bg-emerald-600 px-5 py-2 text-sm font-semibold text-white"
            @click="mostrarPreviaReceita = false"
          >
            Voltar à edição
          </button>
        </div>
      </section>
    </div>

    <!-- Confirmação de finalização -->
    <div
      v-if="mostrarConfirmacaoFinalizacao"
      data-cy="modal-finalizacao"
      class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/70 p-4"
      @click.self="cancelarConfirmacaoFinalizacao"
    >
      <section
        role="dialog"
        aria-modal="true"
        aria-labelledby="titulo-modal-finalizacao"
        aria-describedby="descricao-modal-finalizacao"
        tabindex="-1"
        class="w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-2xl"
        @keydown.esc.prevent="cancelarConfirmacaoFinalizacao"
      >
        <div class="bg-gradient-to-r from-emerald-800 to-emerald-600 px-6 py-6 text-white">
          <div class="flex items-center gap-4">
            <div
              class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-white/20 bg-white/15"
              aria-hidden="true"
            >
              <svg
                xmlns="http://www.w3.org/2000/svg"
                width="25"
                height="25"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2.7"
                stroke-linecap="round"
                stroke-linejoin="round"
              >
                <path d="m5 12 4 4L19 6" />
              </svg>
            </div>

            <div class="min-w-0">
              <h2
                id="titulo-modal-finalizacao"
                class="text-xl font-bold leading-tight text-white"
              >
                Confirmar finalização
              </h2>

              <p class="mt-1 text-sm text-emerald-100">
                Atendimento veterinário · VetFlow
              </p>
            </div>
          </div>
        </div>

        <div class="px-6 py-6">
          <p
            id="descricao-modal-finalizacao"
            class="font-semibold text-slate-900"
          >
            Você está prestes a finalizar o atendimento
            de {{ nomePacienteFinalizacao }}.
          </p>

          <p class="mt-3 text-sm leading-6 text-slate-600">
            Ao confirmar:
          </p>

          <ul class="mt-4 space-y-3 text-sm leading-6 text-slate-700">
            <li>
              ✓ O prontuário será marcado como
              <strong>Finalizado</strong>.
            </li>

            <li v-if="agendamentoVinculado">
              ✓ A consulta será marcada como
              <strong>Concluída</strong> na Agenda.
            </li>

            <li>
              ✓ A edição comum do prontuário ficará
              <strong>bloqueada</strong>.
            </li>
          </ul>

          <div class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm leading-6 text-emerald-900">
            As alterações serão salvas antes da finalização.
            Se houver erro, o rascunho poderá ser retomado.
          </div>

          <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row">
            <button
              ref="botaoRevisarFinalizacao"
              type="button"
              data-cy="finalizacao-voltar"
              class="flex-1 rounded-xl border border-slate-300 px-4 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50 focus:outline-none focus:ring-4 focus:ring-emerald-200"
              @click="cancelarConfirmacaoFinalizacao"
            >
              Voltar e revisar
            </button>

            <button
              type="button"
              data-cy="finalizacao-confirmar"
              class="flex-1 rounded-xl bg-emerald-700 px-4 py-3 text-sm font-bold text-white hover:bg-emerald-800"
              @click="confirmarFinalizacao"
            >
              Sim, finalizar atendimento
            </button>
          </div>
        </div>
      </section>
    </div>
  </div>
</template>

<script setup>
import AppResumoClinicoPet from '../../components/common/AppResumoClinicoPet.vue'
import {
  computed,
  nextTick,
  onBeforeUnmount,
  onMounted,
  reactive,
  ref,
  watch
} from 'vue'

import {
  onBeforeRouteLeave,
  onBeforeRouteUpdate,
  useRoute,
  useRouter
} from 'vue-router'

import AppSidebar from '../../components/layout/AppSidebar.vue'
import AppHeader from '../../components/layout/AppHeader.vue'
import AppAvatar from '../../components/common/AppAvatar.vue'
import AppIcon from '../../components/common/AppIcon.vue'
import { useAuthStore } from '../../stores/auth'
import { profissionalApi } from '../../services/profissionalApi'
import {
  formatarDataHora,
  partesDataHora
} from '../../utils/fusoHorarioAgenda.js'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()

const nomeVeterinario = computed(() =>
  auth.user?.nome || 'Veterinário autenticado'
)

const registros = ref([])
const pets = ref([])

const carregando = ref(true)
const carregandoVinculo = ref(false)
const salvando = ref(false)

const formularioAberto = ref(false)

const erroLista = ref('')
const erroVinculo = ref('')
const erroFormulario = ref('')
const mensagemSucesso = ref('')

const detalhesId = ref(null)
const historicoAberto = ref(false)

const modoAtendimento = ref('avulso')
const agendamentoVinculado = ref(null)
const prontuarioEmEdicaoId = ref(null)
const registroFinalizado = ref(null)

const mostrarPreviaReceita = ref(false)
const mostrarConfirmacaoFinalizacao = ref(false)
const botaoRevisarFinalizacao = ref(null)

const orientacoes = ref([''])

const busca = ref('')
const filtroStatus = ref('todos')
const dataInicial = ref('')
const dataFinal = ref('')
const grupoAbertoId = ref(null)

const erroPeriodo = computed(() =>
  dataInicial.value &&
  dataFinal.value &&
  dataFinal.value < dataInicial.value
    ? 'A data final não pode ser anterior à inicial.'
    : ''
)

const assinaturaSalva = ref('')

let versaoVinculo = 0
let temporizadorSucesso = null

const form = reactive({
  pet_id: '',
  motivo: '',
  observacoes: '',
  peso_kg: '',
  temperatura_c: ''
})

const itensReceita = computed(() =>
  orientacoes.value
    .map(x => x.trim())
    .filter(Boolean)
)

const quantidadeRascunhos = computed(() =>
  registrosDoPaciente.value.filter(x => x.status === 'rascunho').length
)

const nomePacienteFinalizacao = computed(() => {
  if (agendamentoVinculado.value?.pet?.nome) {
    return agendamentoVinculado.value.pet.nome
  }

  return pets.value.find(
    x => String(x.id) === String(form.pet_id)
  )?.nome || 'este paciente'
})

function normalizarBusca(valor) {
  return String(valor || '')
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .toLowerCase()
}

const filtroPacienteAtivo = computed(() =>
  Object.prototype.hasOwnProperty.call(
    route.query,
    'pet_id'
  )
)

const registrosDoPaciente = computed(() => {
  if (!filtroPacienteAtivo.value) {
    return registros.value
  }

  const id = route.query.pet_id

  if (
    typeof id !== 'string' ||
    !/^[1-9]\d*$/.test(id)
  ) {
    return []
  }

  return registros.value.filter(registro =>
    String(registro.pet_id ?? registro.pet?.id) === id
  )
})

const registrosVisiveis = computed(() => {
  if (modoAtendimento.value === 'vinculado') {
    if (!agendamentoVinculado.value) return []

    const petId = Number(
      agendamentoVinculado.value.pet_id
    )

    return registros.value.filter(registro =>
      Number(registro.pet_id) === petId &&
      Number(registro.id) !==
        Number(prontuarioEmEdicaoId.value) &&
      Number(registro.id) !==
        Number(registroFinalizado.value?.id)
    )
  }

  const termo = normalizarBusca(busca.value.trim())

  if (erroPeriodo.value) return []

  return registrosDoPaciente.value.filter(registro => {
    if (dataInicial.value || dataFinal.value) {
      const data = partesDataHora(
        registro.data_consulta
      )?.data

      if (!data) return false

      if (dataInicial.value && data < dataInicial.value) {
        return false
      }

      if (dataFinal.value && data > dataFinal.value) {
        return false
      }
    }
    if (
      filtroStatus.value !== 'todos' &&
      registro.status !== filtroStatus.value
    ) {
      return false
    }

    return !termo || normalizarBusca([
      registro.pet?.nome,
      registro.pet?.tutor?.nome,
      registro.pet?.especie,
      registro.pet?.raca,
      registro.motivo
    ].join(' ')).includes(termo)
  })
})

const gruposPacientes = computed(() => {
  const mapa = new Map()

  for (const registro of registrosVisiveis.value) {
    const id = String(
      registro.pet_id ??
      registro.pet?.id ??
      `registro-${registro.id}`
    )

    if (!mapa.has(id)) {
      mapa.set(id, {
        id,
        pet: registro.pet || {},
        registros: []
      })
    }

    mapa.get(id).registros.push(registro)
  }

  return [...mapa.values()]
})

const indicadores = computed(() => ({
  pacientes: new Set(
    registros.value.map(item =>
      String(
        item.pet_id ??
        item.pet?.id ??
        `registro-${item.id}`
      )
    )
  ).size,

  prontuarios: registros.value.length,

  andamento: registros.value.filter(
    item => item.status === 'rascunho'
  ).length,

  finalizados: registros.value.filter(
    item => item.status === 'finalizado'
  ).length
}))

const grupoAberto = computed(() =>
  gruposPacientes.value.find(
    grupo => grupo.id === grupoAbertoId.value
  )?.id ?? null
)

function grupoEstaAberto(grupo) {
  return (
    modoAtendimento.value === 'vinculado' ||
    grupoAberto.value === grupo.id
  )
}

function alternarGrupo(grupo) {
  grupoAbertoId.value =
    grupoAberto.value === grupo.id
      ? null
      : grupo.id

  detalhesId.value = null
}

function limparFiltros() {
  busca.value = ''
  filtroStatus.value = 'todos'
  dataInicial.value = ''
  dataFinal.value = ''
  grupoAbertoId.value = null
  detalhesId.value = null
}

watch(
  () => route.query.pet_id,
  () => {
    limparFiltros()
  }
)

watch(
  [busca, filtroStatus, dataInicial, dataFinal],
  () => {
    grupoAbertoId.value = null
    detalhesId.value = null
  }
)

function assinaturaFormulario() {
  return JSON.stringify({
    ...form,
    orientacoes: orientacoes.value
  })
}

const alteracoesNaoSalvas = computed(() =>
  formularioAberto.value &&
  assinaturaFormulario() !== assinaturaSalva.value
)

function marcarFormularioComoSalvo() {
  assinaturaSalva.value = assinaturaFormulario()
}

function confirmarDescarte() {
  if (salvando.value) return false

  return (
    !alteracoesNaoSalvas.value ||
    window.confirm(
      'Existem alterações não salvas. Deseja sair e descartá-las?'
    )
  )
}

onBeforeRouteLeave(confirmarDescarte)
onBeforeRouteUpdate(confirmarDescarte)

watch(
  mostrarConfirmacaoFinalizacao,
  async aberta => {
    if (aberta) {
      await nextTick()
      botaoRevisarFinalizacao.value?.focus()
    }
  }
)

function limparMensagemSucesso() {
  if (temporizadorSucesso !== null) {
    clearTimeout(temporizadorSucesso)
  }

  temporizadorSucesso = null
  mensagemSucesso.value = ''
}

function mostrarSucesso(mensagem) {
  limparMensagemSucesso()

  mensagemSucesso.value = mensagem

  temporizadorSucesso = setTimeout(() => {
    mensagemSucesso.value = ''
    temporizadorSucesso = null
  }, 5000)
}

onBeforeUnmount(() => {
  versaoVinculo++
  limparMensagemSucesso()
})

function orientacoesDoTexto(texto) {
  return texto
    ? String(texto)
        .split(/\r?\n/)
        .map(x => x.trim())
        .filter(Boolean)
    : []
}

function orientacoesDoRegistro(registro) {
  return orientacoesDoTexto(registro.prescricao)
}

function preencherOrientacoes(texto) {
  const itens = orientacoesDoTexto(texto)
  orientacoes.value = itens.length ? itens : ['']
}

function adicionarOrientacao() {
  orientacoes.value.push('')
}

function removerOrientacao(i) {
  orientacoes.value.splice(i, 1)

  if (!orientacoes.value.length) {
    orientacoes.value.push('')
  }
}

function formularioVazio() {
  Object.assign(form, {
    pet_id: '',
    motivo: '',
    observacoes: '',
    peso_kg: '',
    temperatura_c: ''
  })

  orientacoes.value = ['']
  assinaturaSalva.value = ''
}

function preencherFormulario(registro) {
  Object.assign(form, {
    pet_id: String(registro.pet_id),
    motivo: registro.motivo || '',
    observacoes: registro.observacoes || '',
    peso_kg:
      registro.peso_kg == null
        ? ''
        : String(registro.peso_kg),
    temperatura_c:
      registro.temperatura_c == null
        ? ''
        : String(registro.temperatura_c)
  })

  preencherOrientacoes(registro.prescricao)
  marcarFormularioComoSalvo()
}

// Exibe a data clínica no fuso operacional do VetFlow.
function formatarData(valor) {
  if (!valor) return 'Data não informada'

  const resultado = formatarDataHora(valor)

  return resultado === '—'
    ? 'Data inválida'
    : resultado
}

// Converte o horário do agendamento para America/Sao_Paulo.
function formatarDataAgendamento(valor) {
  const resultado = formatarDataHora(valor)

  return resultado === '—'
    ? 'Data não informada'
    : resultado
}

function inicialPet(nome) {
  return String(nome || '?').charAt(0).toUpperCase()
}

function valorPeso(registro) {
  return registro.peso_kg == null
    ? 'Não informado'
    : `${registro.peso_kg} kg`
}

function valorTemperatura(registro) {
  return registro.temperatura_c == null
    ? 'Não informada'
    : `${registro.temperatura_c} °C`
}

function alternarDetalhes(id) {
  detalhesId.value =
    detalhesId.value === id ? null : id
}

async function carregarRegistros() {
  carregando.value = true
  erroLista.value = ''

  try {
    const resultado = await profissionalApi('prontuarios')

    if (!Array.isArray(resultado?.data)) {
      throw new Error(
        'A API retornou um histórico inválido.'
      )
    }

    registros.value = resultado.data
  } catch (error) {
    registros.value = []

    erroLista.value =
      error?.message ||
      'Não foi possível carregar os prontuários.'
  } finally {
    carregando.value = false
  }
}

async function carregarPets() {
  const resultado = await profissionalApi('pets')

  if (!Array.isArray(resultado?.data)) {
    throw new Error('A lista de pets é inválida.')
  }

  pets.value = resultado.data
}

async function carregarAtendimentoVinculado(id) {
  const minhaVersao = ++versaoVinculo

  modoAtendimento.value = 'vinculado'
  carregandoVinculo.value = true
  formularioAberto.value = false

  erroVinculo.value = ''
  erroFormulario.value = ''

  mostrarPreviaReceita.value = false
  mostrarConfirmacaoFinalizacao.value = false

  agendamentoVinculado.value = null
  prontuarioEmEdicaoId.value = null
  registroFinalizado.value = null
  historicoAberto.value = false

  limparMensagemSucesso()
  formularioVazio()

  if (!/^[1-9]\d*$/.test(String(id))) {
    erroVinculo.value =
      'O identificador do agendamento é inválido.'

    carregandoVinculo.value = false
    return
  }

  try {
    const [agendamento, resposta] = await Promise.all([
      profissionalApi(`agendamentos/${id}`),
      profissionalApi(`agendamentos/${id}/prontuario`)
    ])

    if (minhaVersao !== versaoVinculo) return

    if (
      Number(agendamento?.id) !== Number(id) ||
      !agendamento?.pet_id ||
      !agendamento?.pet
    ) {
      throw new Error(
        'A API retornou um agendamento inválido.'
      )
    }

    if (
      !resposta ||
      !Object.prototype.hasOwnProperty.call(
        resposta,
        'data'
      )
    ) {
      throw new Error(
        'A resposta do prontuário é inválida.'
      )
    }

    const prontuario = resposta.data

    if (
      prontuario &&
      (
        Number(prontuario.pet_id) !==
          Number(agendamento.pet_id) ||
        Number(prontuario.agendamento_id) !==
          Number(agendamento.id)
      )
    ) {
      throw new Error(
        'O prontuário recebido não corresponde a este agendamento.'
      )
    }

    agendamentoVinculado.value = agendamento

    if (prontuario?.status === 'finalizado') {
      registroFinalizado.value = prontuario
      return
    }

    if (
      !['pendente', 'confirmado'].includes(
        agendamento.status
      )
    ) {
      throw new Error(
        'Este agendamento está encerrado.'
      )
    }

    if (prontuario) {
      if (prontuario.status !== 'rascunho') {
        throw new Error(
          'Status do prontuário não reconhecido.'
        )
      }

      prontuarioEmEdicaoId.value = prontuario.id
      preencherFormulario(prontuario)
    } else {
      form.pet_id = String(agendamento.pet_id)
      form.motivo = agendamento.tipo || 'Consulta'
      marcarFormularioComoSalvo()
    }

    formularioAberto.value = true
  } catch (error) {
    if (minhaVersao !== versaoVinculo) return

    formularioAberto.value = false

    erroVinculo.value =
      error?.message ||
      'Não foi possível abrir o atendimento.'
  } finally {
    if (minhaVersao === versaoVinculo) {
      carregandoVinculo.value = false
    }
  }
}

watch(
  () => route.query.agendamento_id,
  id => {
    if (id == null || id === '') {
      ++versaoVinculo

      modoAtendimento.value = 'avulso'
      carregandoVinculo.value = false
      formularioAberto.value = false

      erroVinculo.value = ''
      agendamentoVinculado.value = null
      prontuarioEmEdicaoId.value = null
      registroFinalizado.value = null

      mostrarPreviaReceita.value = false
      mostrarConfirmacaoFinalizacao.value = false

      formularioVazio()
      return
    }

    if (typeof id !== 'string') {
      ++versaoVinculo

      modoAtendimento.value = 'vinculado'
      formularioAberto.value = false
      erroVinculo.value =
        'O identificador do agendamento é inválido.'
      return
    }

    carregarAtendimentoVinculado(id)
  },
  { immediate: true }
)

function voltarAgenda() {
  router.push('/agenda')
}

async function abrirFormulario() {
  if (salvando.value || carregandoVinculo.value) return

  if (formularioAberto.value) {
    fecharFormulario()
    return
  }

  erroFormulario.value = ''
  limparMensagemSucesso()

  try {
    await carregarPets()

    modoAtendimento.value = 'avulso'
    prontuarioEmEdicaoId.value = null
    registroFinalizado.value = null

    formularioVazio()
    marcarFormularioComoSalvo()
    formularioAberto.value = true
  } catch (error) {
    erroFormulario.value =
      error?.message ||
      'Não foi possível carregar os pets.'
  }
}

function fecharFormulario() {
  if (modoAtendimento.value === 'vinculado') {
    voltarAgenda()
    return
  }

  if (!confirmarDescarte()) return

  formularioAberto.value = false
  prontuarioEmEdicaoId.value = null
  erroFormulario.value = ''

  formularioVazio()
}

async function continuarRascunho(registro) {
  if (salvando.value) return

  if (registro.agendamento_id) {
    router.push({
      path: '/prontuarios',
      query: {
        agendamento_id: String(
          registro.agendamento_id
        )
      }
    })

    return
  }

  if (!confirmarDescarte()) return

  try {
    await carregarPets()

    modoAtendimento.value = 'avulso'
    prontuarioEmEdicaoId.value = registro.id

    preencherFormulario(registro)

    erroFormulario.value = ''
    formularioAberto.value = true
  } catch (error) {
    erroFormulario.value =
      error?.message ||
      'Não foi possível continuar o atendimento.'
  }
}

function dadosClinicos() {
  return {
    motivo: form.motivo.trim(),
    observacoes: form.observacoes.trim() || null,
    peso_kg:
      form.peso_kg === ''
        ? null
        : Number(form.peso_kg),
    temperatura_c:
      form.temperatura_c === ''
        ? null
        : Number(form.temperatura_c),
    prescricao:
      itensReceita.value.join('\n') || null
  }
}

function validarFormulario() {
  erroFormulario.value = ''

  if (!form.pet_id || !form.motivo.trim()) {
    erroFormulario.value =
      'Selecione o pet e informe o motivo da consulta.'
    return false
  }

  const peso = Number(form.peso_kg)
  const temperatura = Number(form.temperatura_c)

  if (
    form.peso_kg !== '' &&
    (
      !Number.isFinite(peso) ||
      peso < 0.01 ||
      peso > 999.99
    )
  ) {
    erroFormulario.value =
      'Informe um peso entre 0,01 e 999,99 kg.'
    return false
  }

  if (
    form.temperatura_c !== '' &&
    (
      !Number.isFinite(temperatura) ||
      temperatura < 20 ||
      temperatura > 50
    )
  ) {
    erroFormulario.value =
      'Informe uma temperatura entre 20 e 50 °C.'
    return false
  }

  if (
    dadosClinicos().prescricao?.length > 10000
  ) {
    erroFormulario.value =
      'O total das orientações ultrapassa 10.000 caracteres.'
    return false
  }

  return true
}

async function persistirRascunho() {
  const dados = dadosClinicos()

  if (prontuarioEmEdicaoId.value) {
    const resposta = await profissionalApi(
      `prontuarios/${prontuarioEmEdicaoId.value}/rascunho`,
      {
        method: 'PATCH',
        body: dados
      }
    )

    marcarFormularioComoSalvo()
    return resposta
  }

  const corpo = {
    pet_id: Number(form.pet_id),
    ...dados
  }

  if (
    modoAtendimento.value === 'vinculado' &&
    agendamentoVinculado.value
  ) {
    corpo.agendamento_id =
      agendamentoVinculado.value.id
  }

  const resposta = await profissionalApi(
    'prontuarios/rascunhos',
    {
      method: 'POST',
      body: corpo
    }
  )

  prontuarioEmEdicaoId.value = resposta.id
  marcarFormularioComoSalvo()

  return resposta
}

async function salvarRascunho() {
  if (salvando.value || !validarFormulario()) return

  salvando.value = true
  limparMensagemSucesso()

  try {
    await persistirRascunho()
    await carregarRegistros()

    mostrarSucesso('Rascunho salvo com sucesso.')
  } catch (error) {
    erroFormulario.value =
      error?.message ||
      'Não foi possível salvar o rascunho.'
  } finally {
    salvando.value = false
  }
}

function solicitarFinalizacao() {
  if (salvando.value || !validarFormulario()) return

  mostrarConfirmacaoFinalizacao.value = true
}

function cancelarConfirmacaoFinalizacao() {
  if (!salvando.value) {
    mostrarConfirmacaoFinalizacao.value = false
  }
}

async function confirmarFinalizacao() {
  if (
    salvando.value ||
    !mostrarConfirmacaoFinalizacao.value
  ) {
    return
  }

  if (!validarFormulario()) {
    mostrarConfirmacaoFinalizacao.value = false
    return
  }

  mostrarConfirmacaoFinalizacao.value = false
  salvando.value = true

  limparMensagemSucesso()

  try {
    const rascunho = await persistirRascunho()

    const finalizado = await profissionalApi(
      `prontuarios/${rascunho.id}/finalizar`,
      { method: 'POST' }
    )

    formularioAberto.value = false
    registroFinalizado.value = finalizado
    prontuarioEmEdicaoId.value = null

    if (agendamentoVinculado.value) {
      agendamentoVinculado.value = {
        ...agendamentoVinculado.value,
        status: 'concluido'
      }
    }

    await carregarRegistros()

    // A mensagem aparece uma vez e desaparece
    // automaticamente após cinco segundos.
    mostrarSucesso(
      'Atendimento finalizado com sucesso.'
    )
  } catch (error) {
    erroFormulario.value =
      error?.message ||
      'Não foi possível finalizar o atendimento.'
  } finally {
    salvando.value = false
  }
}

async function salvarConsulta() {
  if (salvando.value || !validarFormulario()) return

  if (
    modoAtendimento.value !== 'avulso' ||
    prontuarioEmEdicaoId.value
  ) {
    return
  }

  salvando.value = true
  limparMensagemSucesso()

  try {
    await profissionalApi('prontuarios', {
      method: 'POST',
      body: {
        pet_id: Number(form.pet_id),
        ...dadosClinicos()
      }
    })

    formularioAberto.value = false
    formularioVazio()

    await carregarRegistros()

    mostrarSucesso(
      'Consulta registrada com sucesso.'
    )
  } catch (error) {
    erroFormulario.value =
      error?.message ||
      'Não foi possível registrar a consulta.'
  } finally {
    salvando.value = false
  }
}

function enviarFormulario() {
  if (
    modoAtendimento.value === 'vinculado' ||
    prontuarioEmEdicaoId.value
  ) {
    salvarRascunho()
  } else {
    salvarConsulta()
  }
}

onMounted(carregarRegistros)

const botaoHistoricoResumo = ref(null)

async function abrirHistoricoPeloResumo() {
  historicoAberto.value = true

  await nextTick()

  botaoHistoricoResumo.value?.focus({
    preventScroll: true
  })

  botaoHistoricoResumo.value?.scrollIntoView({
    behavior: 'auto',
    block: 'center'
  })
}


const petIdResumo = computed(() => {
  if (carregandoVinculo.value || erroVinculo.value) {
    return null
  }

  if (modoAtendimento.value === 'vinculado') {
    return agendamentoVinculado.value?.pet_id ||
      agendamentoVinculado.value?.pet?.id ||
      null
  }

  if (formularioAberto.value) {
    return form.pet_id || null
  }

  return null
})

</script>

<style scoped>
.campo {
  display: block;
  width: 100%;
  padding: 0.75rem 1rem;
  border: 1px solid #cbd5e1;
  border-radius: 0.75rem;
  background: #f8fafc;
  outline: none;
}

.campo:focus {
  border-color: #10b981;
  box-shadow: 0 0 0 3px #d1fae5;
}

.campo:disabled {
  opacity: 0.65;
}

.prontuario-esmeralda,
.prontuario-esmeralda > main {
  min-width: 0;
  background: var(--vf-surface) !important;
  background: color-mix(
    in srgb,
    var(--vf-surface) 96%,
    #000000 4%
  ) !important;
  color: var(--vf-text);
}

.vf-record-stats {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 12px;
}

.vf-record-stat,
.vf-record-filter,
.vf-patient-record {
  min-width: 0;
  background: var(--vf-surface);
  border: 1px solid var(--vf-border);
  border-radius: 15px;
  box-shadow: var(--vf-shadow-sm);
}

.vf-record-stat {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 18px;
}

.vf-stat-draft {
  border-left: 3px solid #d97706;
}

.vf-record-stat p {
  color: var(--vf-text-secondary);
  font-size: 12px;
}

.vf-record-stat strong {
  display: block;
  margin-top: 4px;
  font-size: 25px;
  font-weight: 700;
  color: var(--vf-text);
}

.vf-record-icon {
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  width: 42px;
  height: 42px;
  border-radius: 10px;
  color: var(--vf-success);
  background: var(--vf-primary-light);
}

.vf-record-filter {
  padding: 18px;
}

.vf-filter-fields {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 12px;
  margin-top: 16px;
  align-items: start;
}

.vf-filter-fields label {
  min-width: 0;
  color: var(--vf-text-secondary);
  font-size: 12px;
  font-weight: 500;
}

.vf-filter-fields input[readonly] {
  background: var(--vf-primary-light);
  cursor: default;
}

.vf-filter-footer {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 10px;
  margin-top: 16px;
  color: var(--vf-text-secondary);
  font-size: 12px;
}

.vf-patient-record-header {
  display: flex;
  align-items: center;
  gap: 15px;
  width: 100%;
  padding: 20px;
  text-align: left;
  border-radius: 14px;
  min-width: 0;
}

.vf-patient-record-expanded {
  background: var(--vf-primary-light);
}

.vf-patient-record-info {
  display: flex;
  flex-direction: column;
  flex: 1;
  gap: 4px;
  min-width: 0;
  overflow-wrap: anywhere;
}

.vf-patient-record-info strong {
  color: var(--vf-text);
  font-size: 16px;
  font-weight: 700;
}

.vf-patient-record-info span {
  color: var(--vf-text-secondary);
  font-size: 12px;
}

.vf-record-count {
  padding: 6px 10px;
  border-radius: 99px;
  background: var(--vf-primary-light);
  color: var(--vf-text);
  font-size: 11px;
  font-weight: 600;
}

.vf-record-arrow {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 42px;
  height: 42px;
  flex-shrink: 0;
  border: 1px solid var(--vf-border);
  border-radius: 11px;
  background: var(--vf-primary-light);
  color: var(--vf-text);
  cursor: pointer;
  transition:
    background-color 180ms ease,
    border-color 180ms ease,
    color 180ms ease;
}

.vf-record-arrow:hover,
.vf-record-arrow[aria-expanded="true"] {
  background: var(--vf-primary);
  border-color: var(--vf-primary);
  color: #ffffff;
}

.vf-record-arrow:focus-visible {
  outline: 2px solid var(--vf-focus);
  outline-offset: 3px;
}

.vf-record-chevron {
  display: block;
  width: 10px;
  height: 10px;
  border-right: 2px solid currentColor;
  border-bottom: 2px solid currentColor;
  transform: translateY(-2px) rotate(45deg);
  transition: transform 180ms ease;
}

.vf-record-arrow[aria-expanded="true"] .vf-record-chevron {
  transform: translateY(2px) rotate(225deg);
}

@media (prefers-reduced-motion: reduce) {
  .vf-record-arrow,
  .vf-record-chevron {
    transition: none;
  }
}

.vf-record-history {
  padding: 20px;
  border-top: 1px solid var(--vf-border);
}

.vf-history-title {
  margin-bottom: 16px;
  color: var(--vf-text);
  font-size: 14px;
  font-weight: 700;
}

.vf-record-timeline {
  display: grid;
  gap: 14px;
  padding-left: 20px;
  border-left: 2px solid var(--vf-border);
}

.vf-record-timeline > article {
  position: relative;
  min-width: 0;
  overflow: visible !important;
}

.vf-record-timeline > article::before {
  position: absolute;
  top: 24px;
  left: -27px;
  width: 12px;
  height: 12px;
  border: 2px solid var(--vf-surface);
  border-radius: 50%;
  background: var(--vf-primary);
  content: '';
}

.vf-record-appointment {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 14px;
  padding: 18px;
}

.vf-record-appointment-info {
  flex: 1 1 150px;
  min-width: 0;
}

.vf-record-appointment-info h4 {
  margin: 6px 0 8px;
  color: var(--vf-text);
  font-size: 15px;
  font-weight: 700;
  overflow-wrap: anywhere;
}

.vf-record-date {
  font-size: 12px;
  color: var(--vf-text-secondary);
}

.vf-record-status {
  display: inline-flex;
  padding: 4px 9px;
  border-radius: 99px;
  font-weight: 600;
  font-size: 11px;
}

.vf-status-done {
  background: #d1fae5;
  color: #065f46;
}

.vf-status-draft {
  background: #fef3c7;
  color: #92400e;
}

.vf-record-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.vf-record-primary,
.vf-record-secondary {
  padding: 10px 15px;
  min-height: 40px;
  border-radius: 9px;
  font-size: 12px;
  font-weight: 600;
}

.vf-record-primary {
  background: var(--vf-primary);
  color: #ffffff;
}

.vf-record-primary:hover {
  background: var(--vf-primary-hover);
}

.vf-record-secondary {
  background: var(--vf-surface);
  border: 1px solid var(--vf-border);
  color: var(--vf-text);
}

.vf-record-secondary:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.vf-record-primary:focus-visible,
.vf-record-secondary:focus-visible,
.vf-patient-record-header:focus-visible {
  outline: 2px solid var(--vf-focus);
  outline-offset: 2px;
}

.campo {
  min-width: 0;
  max-width: 100%;
  background: var(--vf-surface);
  border-color: var(--vf-border);
  color: var(--vf-text);
}

.campo:focus {
  border-color: var(--vf-primary);
  box-shadow: 0 0 0 3px var(--vf-primary-light);
}

.vf-record-invalid {
  border-color: #dc2626 !important;
}

.vf-record-error {
  display: block;
  margin-top: 7px;
  padding: 9px;
  border: 1px solid #fca5a5;
  border-radius: 8px;
  background: #fee2e2 !important;
  color: #b91c1c !important;
  font-size: 12px;
}

@media (max-width: 1100px) {
  .vf-record-stats,
  .vf-filter-fields {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 767px) {
  .vf-record-stat {
    padding: 12px;
    gap: 8px;
  }

  .vf-record-stat strong {
    font-size: 21px;
  }

  .vf-record-icon {
    width: 33px;
    height: 33px;
  }

  .vf-filter-fields {
    grid-template-columns: minmax(0, 1fr);
  }

  .vf-patient-record-header {
    display: grid;
    grid-template-columns: 58px minmax(0, 1fr) 44px;
    padding: 14px;
    gap: 10px;
  }

  .vf-record-count {
    grid-column: 2;
    justify-self: start;
    grid-row: 2;
  }

  .vf-record-arrow {
    grid-column: 3;
    grid-row: 1;
  }

  .vf-record-history,
  .vf-record-appointment {
    padding: 12px;
  }

  .vf-record-actions {
    width: 100%;
  }

  .vf-record-actions button {
    flex: 1 1 auto;
    min-height: 44px;
  }

  .campo {
    font-size: 16px;
  }
}

@media (max-width: 380px) {
  .vf-record-stats {
    grid-template-columns: minmax(0, 1fr);
  }
}

/* ========================================
   VETFLOW - ATENDIMENTO 50/50
   ======================================== */

div:has(> .atendimento-layout.atendimento-com-resumo) {
  max-width: none;
  width: 100%;
}

.atendimento-layout {
  width: 100%;
  min-width: 0;
  container-name: atendimento;
  container-type: inline-size;
}

.atendimento-colunas {
  display: grid;
  grid-template-columns: minmax(0, 1fr);
  align-items: start;
  gap: 20px;
  min-width: 0;
}

.atendimento-dados {
  display: grid;
  gap: 20px;
  min-width: 0;
}

@container atendimento (min-width: 780px) {
  .atendimento-colunas.duas-colunas {
    grid-template-columns:
      minmax(0, 35fr) minmax(0, 65fr);
  }
}

@media (max-width: 767px) {
  .atendimento-colunas {
    gap: 16px;
  }
}

</style>
