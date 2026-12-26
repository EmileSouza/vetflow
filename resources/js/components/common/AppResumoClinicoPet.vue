<template>
  <section
    class="resumo-clinico"
    data-cy="resumo-clinico-pet"
    aria-label="Resumo clínico do paciente"
  >
    <header class="resumo-titulo">
      <AppIcon name="clipboard" :size="22" />
      <h3>Resumo clínico do paciente</h3>
    </header>

    <div
      v-if="carregando"
      class="resumo-mensagem"
      role="status"
    >
      Carregando informações do paciente...
    </div>

    <div
      v-else-if="erro"
      class="resumo-erro"
      role="alert"
    >
      <p>{{ erro }}</p>

      <button
        type="button"
        class="resumo-botao"
        @click="tentativa++"
      >
        Tentar novamente
      </button>
    </div>

    <template v-else-if="pet">
      <!-- Identificação do paciente -->
      <div class="identificacao">
        <AppAvatar
          :src="pet.foto_publica_url || ''"
          :name="pet.nome"
          type="pet"
          shape="rounded"
          :size="76"
        />

        <div class="identificacao-dados">
          <span class="especie">
            {{ pet.especie || 'Espécie não informada' }}
          </span>

          <h4>{{ pet.nome }}</h4>

          <p>{{ pet.raca || 'Raça não informada' }}</p>

          <p>
            Tutor: {{ pet.tutor?.nome || 'Não informado' }}
          </p>
        </div>
      </div>

      <!-- Indicadores do paciente -->
      <div class="indicadores">
        <div class="indicador">
          <span>Idade</span>
          <strong>{{ idade }}</strong>
        </div>

        <div class="indicador">
          <span>Sexo</span>
          <strong>{{ sexo }}</strong>
        </div>

        <div class="indicador">
          <span>Castração</span>
          <strong>{{ castracao }}</strong>
        </div>

        <div class="indicador">
          <span>{{ tituloPeso }}</span>

          <strong data-cy="resumo-clinico-peso">
            {{
              pesoPrincipal
                ? formatarPeso(pesoPrincipal.peso)
                : 'Não informado'
            }}
          </strong>

          <small v-if="pesoPrincipal">
            {{ exibirData(pesoPrincipal.data) }}
          </small>

          <small v-if="carregandoHistorico">
            Consultando histórico...
          </small>

          <small v-else-if="erroHistorico">
            Histórico indisponível
          </small>
        </div>
      </div>

      <!-- Alertas clínicos -->
      <div
        class="bloco-alertas"
        :class="{ 'com-alerta': possuiAlertas }"
      >
        <div class="titulo-bloco">
          <AppIcon name="clipboard" :size="20" />
          <h4>Alertas clínicos</h4>
        </div>

        <div
          v-for="item in camposAlertas"
          :key="item.campo"
          class="alerta-item"
          :class="{ 'alerta-ativo': temAlerta(item) }"
        >
          <div class="alerta-cabecalho">
            <strong>{{ item.titulo }}</strong>

            <span
              v-if="temAlerta(item)"
              class="selo-alerta"
            >
              Atenção
            </span>
          </div>

          <p>{{ valorClinico(item.campo) }}</p>
        </div>
      </div>

      <!-- Histórico de saúde -->
      <div class="bloco-saude">
        <div class="titulo-bloco">
          <AppIcon name="clipboard" :size="20" />
          <h4>Histórico de saúde</h4>
        </div>

        <div class="grade-saude">
          <div
            v-for="item in camposSaude"
            :key="item.campo"
            class="saude-item"
          >
            <span>{{ item.titulo }}</span>
            <p>{{ valorClinico(item.campo) }}</p>
          </div>
        </div>
      </div>

      <!-- Atalhos -->
      <div class="atalhos">
        <button
          type="button"
          class="resumo-botao"
          data-cy="resumo-ver-prontuarios"
          :aria-expanded="
            historicoExterno
              ? undefined
              : painel === 'historico'
          "
          @click="abrirHistorico"
        >
          <AppIcon name="clipboard" :size="18" />

          Prontuários anteriores
        </button>

        <button
          type="button"
          class="resumo-botao"
          data-cy="resumo-evolucao-peso"
          :aria-expanded="painel === 'peso'"
          @click="alternarPainel('peso')"
        >
          <AppIcon name="calendar" :size="18" />

          Evolução do peso
        </button>
      </div>

      <!-- Evolução do peso -->
      <div
        v-if="painel === 'peso'"
        class="painel-clinico"
        data-cy="resumo-historico-peso"
      >
        <h4>Evolução do peso</h4>

        <p
          v-if="carregandoHistorico"
          class="resumo-mensagem"
        >
          Carregando histórico...
        </p>

        <div
          v-else-if="erroHistorico"
          class="resumo-erro"
        >
          Não foi possível carregar todas as pesagens.

          <button
            type="button"
            class="resumo-botao"
            @click="$emit('recarregar-historico')"
          >
            Tentar novamente
          </button>
        </div>

        <p
          v-else-if="!pesagens.length"
          class="resumo-mensagem"
        >
          Nenhuma pesagem registrada.
        </p>

        <div v-else class="lista-pesagens">
          <div
            v-for="pesagem in pesagens"
            :key="pesagem.id"
            class="linha-pesagem"
          >
            <div>
              <strong>{{ exibirData(pesagem.data) }}</strong>

              <small>{{ pesagem.origem }}</small>
            </div>

            <strong class="valor-pesagem">
              {{ formatarPeso(pesagem.peso) }}
            </strong>
          </div>
        </div>

        <p class="nota-clinica">
          Considera o peso inicial e as pesagens de
          prontuários finalizados.
        </p>

        <p
          v-if="pesagens.some(item => !item.data)"
          class="nota-clinica"
        >
          Pesagens sem data não determinam a ordem cronológica.
        </p>
      </div>

      <!-- Histórico das consultas avulsas -->
      <div
        v-if="painel === 'historico' && !historicoExterno"
        class="painel-clinico"
        data-cy="resumo-historico-prontuarios"
      >
        <h4>Prontuários anteriores</h4>

        <p
          v-if="carregandoHistorico"
          class="resumo-mensagem"
        >
          Carregando prontuários...
        </p>

        <div
          v-else-if="erroHistorico"
          class="resumo-erro"
        >
          Não foi possível carregar o histórico.

          <button
            type="button"
            class="resumo-botao"
            @click="$emit('recarregar-historico')"
          >
            Tentar novamente
          </button>
        </div>

        <p
          v-else-if="!prontuariosAnteriores.length"
          class="resumo-mensagem"
        >
          Nenhum prontuário anterior encontrado.
        </p>

        <template v-else>
          <details
            v-for="registro in prontuariosAnteriores"
            :key="registro.id"
            class="registro-anterior"
          >
            <summary>
              <div>
                <small>
                  {{ formatarDataHora(registro.data_consulta) }}
                </small>

                <strong>
                  {{ registro.motivo || 'Consulta' }}
                </strong>

                <span
                  class="status-registro"
                  :class="{
                    'status-rascunho':
                      registro.status === 'rascunho'
                  }"
                >
                  {{
                    registro.status === 'finalizado'
                      ? 'Finalizado'
                      : registro.status === 'rascunho'
                        ? 'Em andamento'
                        : 'Não informado'
                  }}
                </span>
              </div>

              <span class="registro-acao">
                Ver prontuário
              </span>
            </summary>

            <div class="registro-conteudo">
              <p>
                <strong>Peso:</strong>
                {{
                  pesoValido(registro.peso_kg)
                    ? formatarPeso(registro.peso_kg)
                    : 'Não informado'
                }}
              </p>

              <p>
                <strong>Temperatura:</strong>
                {{
                  registro.temperatura_c != null
                    ? `${registro.temperatura_c} °C`
                    : 'Não informada'
                }}
              </p>

              <p>
                <strong>Observações:</strong>
                {{ registro.observacoes || 'Não informado' }}
              </p>

              <p>
                <strong>Prescrição e orientações:</strong>
                {{ registro.prescricao || 'Não informado' }}
              </p>
            </div>
          </details>
        </template>
      </div>

      <p class="nota-clinica">
        Informações atuais do cadastro do paciente.
        Os registros de consultas anteriores permanecem
        independentes.
      </p>
    </template>
  </section>
</template>

<script setup>
import { computed, ref, watch } from 'vue'

import AppAvatar from './AppAvatar.vue'
import AppIcon from './AppIcon.vue'

import { profissionalApi } from '../../services/profissionalApi'

import {
  camposHistoricoClinico
} from '../../utils/perfilClinicoPet.js'

import {
  dataAtual,
  partesDataHora,
  interpretarDataApi,
  formatarDataHora,
  formatarDataCalendario
} from '../../utils/fusoHorarioAgenda.js'

const props = defineProps({
  petId: {
    type: [String, Number],
    required: true
  },

  registros: {
    type: Array,
    default: () => []
  },

  registroAtualId: {
    type: [String, Number],
    default: null
  },

  carregandoHistorico: {
    type: Boolean,
    default: false
  },

  erroHistorico: {
    type: String,
    default: ''
  },

  historicoExterno: {
    type: Boolean,
    default: false
  }
})

const emit = defineEmits([
  'ver-historico',
  'recarregar-historico'
])

const pet = ref(null)
const carregando = ref(true)
const erro = ref('')
const tentativa = ref(0)
const painel = ref('')

const camposAlertas = camposHistoricoClinico.filter(
  item => item.alerta
)

const camposSaude = camposHistoricoClinico.filter(
  item => !item.alerta
)

watch(
  [() => props.petId, tentativa],

  async ([id], _, onCleanup) => {
    let ativo = true

    onCleanup(() => {
      ativo = false
    })

    pet.value = null
    erro.value = ''
    painel.value = ''
    carregando.value = true

    try {
      if (!/^[1-9]\d*$/.test(String(id))) {
        throw new Error('Paciente inválido.')
      }

      const resultado = await profissionalApi(
        `pets/${id}`
      )

      const dados = resultado?.data ?? resultado

      if (
        !dados ||
        String(dados.id) !== String(id) ||
        !Object.hasOwn(dados, 'alergias')
      ) {
        throw new Error(
          'Não foi possível obter o perfil clínico.'
        )
      }

      if (ativo) {
        pet.value = dados
      }
    } catch {
      if (ativo) {
        erro.value =
          'Não foi possível carregar as informações clínicas do paciente.'
      }
    } finally {
      if (ativo) {
        carregando.value = false
      }
    }
  },

  {
    immediate: true,
    flush: 'sync'
  }
)

function normalizar(valor) {
  return String(valor ?? '')
    .trim()
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .toLowerCase()
}

function valorClinico(campo) {
  return (
    String(pet.value?.[campo] ?? '').trim() ||
    'Não informado'
  )
}

function temAlerta(item) {
  const valor = normalizar(
    pet.value?.[item.campo]
  )

  return Boolean(valor) &&
    valor !== 'nao informado' &&
    valor !== 'nao informada' &&
    valor !== normalizar(item.ausencia)
}

const possuiAlertas = computed(() =>
  camposAlertas.some(temAlerta)
)

function dataCalendario(valor) {
  const data = String(valor ?? '').slice(0, 10)

  return formatarDataCalendario(data) !== '—'
    ? data
    : ''
}

function exibirData(valor) {
  return valor
    ? formatarDataCalendario(valor)
    : 'Data não informada'
}

const idade = computed(() => {
  const nascimento = dataCalendario(
    pet.value?.data_nascimento
  )

  const hoje = dataAtual()

  if (!nascimento || nascimento > hoje) {
    return 'Não informada'
  }

  const [anoN, mesN, diaN] =
    nascimento.split('-').map(Number)

  const [anoH, mesH, diaH] =
    hoje.split('-').map(Number)

  let meses =
    (anoH - anoN) * 12 + mesH - mesN

  if (diaH < diaN) {
    meses--
  }

  if (meses < 1) {
    return 'Menos de 1 mês'
  }

  const anos = Math.floor(meses / 12)
  const restantes = meses % 12
  const partes = []

  if (anos) {
    partes.push(
      `${anos} ${anos === 1 ? 'ano' : 'anos'}`
    )
  }

  if (restantes) {
    partes.push(
      `${restantes} ${
        restantes === 1 ? 'mês' : 'meses'
      }`
    )
  }

  return partes.join(' e ')
})

const sexo = computed(() => {
  const valor = normalizar(pet.value?.sexo)

  if (valor === 'macho') return 'Macho'
  if (valor === 'femea') return 'Fêmea'

  return 'Não informado'
})

const castracao = computed(() => {
  const valor = pet.value?.castrado

  if ([true, 1, '1'].includes(valor)) {
    return 'Castrado'
  }

  if ([false, 0, '0'].includes(valor)) {
    return 'Não castrado'
  }

  return 'Não informado'
})

function instanteRegistro(registro) {
  return interpretarDataApi(
    registro.data_consulta
  )?.getTime() ?? 0
}

const registrosDoPet = computed(() => {
  if (
    props.carregandoHistorico ||
    props.erroHistorico
  ) {
    return []
  }

  return props.registros
    .filter(registro =>
      String(registro.pet_id ?? registro.pet?.id) ===
      String(props.petId)
    )
    .sort((a, b) =>
      instanteRegistro(b) - instanteRegistro(a)
    )
})

const prontuariosAnteriores = computed(() =>
  registrosDoPet.value.filter(registro =>
    String(registro.id) !==
    String(props.registroAtualId)
  )
)

function pesoValido(valor) {
  return valor !== null &&
    valor !== '' &&
    Number.isFinite(Number(valor)) &&
    Number(valor) > 0
}

function formatarPeso(valor) {
  return `${Number(valor).toLocaleString(
    'pt-BR',
    {
      minimumFractionDigits: 0,
      maximumFractionDigits: 2
    }
  )} kg`
}

const pesagens = computed(() => {
  const lista = []

  if (pesoValido(pet.value?.peso_inicial_kg)) {
    lista.push({
      id: 'peso-inicial',
      data: dataCalendario(
        pet.value.peso_inicial_data
      ),
      peso: Number(pet.value.peso_inicial_kg),
      instante: Number.NEGATIVE_INFINITY,
      origem: 'Peso inicial'
    })
  }

  for (const registro of registrosDoPet.value) {
    if (
      registro.status !== 'finalizado' ||
      !pesoValido(registro.peso_kg)
    ) {
      continue
    }

    lista.push({
      id: `prontuario-${registro.id}`,
      data:
        partesDataHora(
          registro.data_consulta
        )?.data || '',
      peso: Number(registro.peso_kg),
      instante: instanteRegistro(registro),
      origem: 'Consulta finalizada'
    })
  }

  return lista.sort((a, b) =>
    b.data.localeCompare(a.data) ||
    b.instante - a.instante
  )
})

const pesoPrincipal = computed(() =>
  pesagens.value[0] || null
)

const tituloPeso = computed(() => {
  const peso = pesoPrincipal.value

  if (peso?.origem === 'Peso inicial') {
    return 'Peso inicial'
  }

  if (peso && !peso.data) {
    return 'Peso registrado'
  }

  return 'Último peso'
})

function alternarPainel(nome) {
  painel.value = painel.value === nome
    ? ''
    : nome
}

function abrirHistorico() {
  if (props.historicoExterno) {
    painel.value = ''
    emit('ver-historico')
    return
  }

  alternarPainel('historico')
}
</script>

<style scoped>
.resumo-clinico {
  min-width: 0;
  display: grid;
  gap: 18px;
  padding: 22px;
  border: 1px solid var(--vf-border);
  border-radius: 16px;
  background: var(--vf-surface);
  color: var(--vf-text);
  box-shadow: var(--vf-shadow-sm);
  overflow-wrap: anywhere;
}

.resumo-titulo,
.titulo-bloco {
  display: flex;
  align-items: center;
  gap: 10px;
}

.resumo-titulo {
  padding-bottom: 14px;
  border-bottom: 1px solid var(--vf-border);
}

.resumo-titulo svg,
.titulo-bloco svg {
  flex-shrink: 0;
  color: var(--vf-primary);
}

.resumo-titulo h3 {
  font-size: 17px;
  font-weight: 700;
}

.titulo-bloco h4 {
  font-size: 14px;
  font-weight: 700;
}

.identificacao {
  display: flex;
  align-items: center;
  gap: 16px;
}

.identificacao-dados {
  min-width: 0;
}

.identificacao h4 {
  margin: 4px 0;
  font-size: 23px;
  font-weight: 700;
}

.identificacao p {
  margin-top: 3px;
  color: var(--vf-text-secondary);
  font-size: 13px;
}

.especie {
  display: inline-flex;
  padding: 3px 10px;
  border-radius: 20px;
  background: var(--vf-primary-light);
  color: var(--vf-success);
  font-size: 11px;
  font-weight: 600;
}

.indicadores {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 10px;
}

.indicador {
  display: flex;
  flex-direction: column;
  gap: 6px;
  padding: 13px;
  min-width: 0;
  background: var(--vf-bg, var(--vf-surface));
  border: 1px solid var(--vf-border);
  border-radius: 10px;
}

.indicador span,
.saude-item span,
.nota-clinica {
  font-size: 12px;
  color: var(--vf-text-secondary);
}

.indicador strong {
  font-size: 14px;
  font-weight: 700;
}

.indicador small,
.linha-pesagem small {
  color: var(--vf-text-secondary);
  font-size: 11px;
}

.bloco-alertas,
.bloco-saude,
.painel-clinico {
  display: grid;
  gap: 12px;
  padding: 16px;
  border: 1px solid var(--vf-border);
  border-radius: 12px;
}

.com-alerta {
  border-color: #ef4444;
  background: color-mix(
    in srgb,
    #ef4444 7%,
    var(--vf-surface)
  );
}

.alerta-item {
  padding: 12px;
  background: var(--vf-surface);
  border: 1px solid var(--vf-border);
  border-radius: 8px;
}

.alerta-ativo {
  border-left: 4px solid #ef4444;
}

.alerta-cabecalho {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
}

.alerta-cabecalho strong {
  font-size: 13px;
}

.alerta-item p {
  margin-top: 6px;
  font-size: 13px;
  white-space: pre-wrap;
}

.selo-alerta {
  padding: 4px 9px;
  border-radius: 20px;
  background: #fee2e2;
  color: #991b1b;
  font-size: 11px;
  font-weight: 700;
}

.grade-saude {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
}

.saude-item {
  min-width: 0;
  padding: 13px;
  border: 1px solid var(--vf-border);
  border-radius: 9px;
}

.saude-item p {
  margin-top: 6px;
  font-size: 13px;
  white-space: pre-wrap;
}

.atalhos {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 10px;
}

.resumo-botao {
  display: inline-flex;
  justify-content: center;
  align-items: center;
  gap: 8px;
  padding: 12px;
  border: 1px solid var(--vf-border);
  border-radius: 9px;
  background: var(--vf-primary-light);
  color: var(--vf-text);
  font-size: 13px;
  font-weight: 600;
  transition: border-color .2s;
}

.resumo-botao svg {
  flex-shrink: 0;
  color: var(--vf-primary);
}

.resumo-botao:hover {
  border-color: var(--vf-primary);
}

.resumo-botao:focus-visible,
.registro-anterior summary:focus-visible {
  outline: 2px solid var(--vf-focus);
  outline-offset: 3px;
}

.painel-clinico > h4 {
  font-size: 15px;
  font-weight: 700;
}

.lista-pesagens {
  display: grid;
  gap: 8px;
}

.linha-pesagem {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  padding: 12px;
  border: 1px solid var(--vf-border);
  border-radius: 8px;
  font-size: 13px;
}

.linha-pesagem small {
  display: block;
  margin-top: 4px;
}

.valor-pesagem {
  flex-shrink: 0;
  color: var(--vf-success);
}

.registro-anterior {
  border: 1px solid var(--vf-border);
  border-radius: 10px;
}

.registro-anterior summary {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 10px;
  padding: 14px;
  cursor: pointer;
  list-style: none;
}

.registro-anterior summary::-webkit-details-marker {
  display: none;
}

.registro-anterior summary strong,
.registro-anterior summary small {
  display: block;
}

.registro-anterior summary strong {
  margin-top: 5px;
  font-size: 13px;
}

.registro-anterior summary small {
  color: var(--vf-text-secondary);
}

.status-registro {
  display: inline-flex;
  margin-top: 6px;
  padding: 3px 8px;
  border-radius: 20px;
  background: var(--vf-primary-light);
  font-size: 11px;
}

.status-rascunho {
  background: #fef3c7;
  color: #92400e;
}

.registro-acao {
  flex-shrink: 0;
  font-size: 12px;
  font-weight: 600;
  color: var(--vf-success);
}

.registro-conteudo {
  display: grid;
  gap: 10px;
  padding: 14px;
  border-top: 1px solid var(--vf-border);
  font-size: 13px;
  white-space: pre-wrap;
}

.resumo-mensagem {
  padding: 18px;
  text-align: center;
  font-size: 13px;
  color: var(--vf-text-secondary);
}

.resumo-erro {
  display: grid;
  gap: 10px;
  padding: 14px;
  border: 1px solid #ef4444;
  border-radius: 10px;
  background: #fee2e2;
  color: #991b1b;
  font-size: 13px;
}

@media (max-width: 767px) {
  .resumo-clinico {
    padding: 15px;
    gap: 14px;
  }

  .indicadores {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .grade-saude,
  .atalhos {
    grid-template-columns: 1fr;
  }

  .registro-anterior summary {
    flex-wrap: wrap;
  }
}

/* Adapta o resumo à largura da coluna */

.resumo-clinico {
  container-name: resumo-pet;
  container-type: inline-size;
}

@container resumo-pet (max-width: 600px) {
  .indicadores {
    grid-template-columns:
      repeat(2, minmax(0, 1fr));
  }
}

@container resumo-pet (max-width: 420px) {
  .grade-saude,
  .atalhos {
    grid-template-columns: minmax(0, 1fr);
  }
}

</style>