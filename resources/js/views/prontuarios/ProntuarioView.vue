<template>
  <div class="flex min-h-screen bg-[#F9FAFB]">
    <AppSidebar />

    <main class="min-w-0 flex-1">
      <AppHeader title="Prontuários" />

      <div class="p-6">
        <div class="mx-auto max-w-5xl">
          <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <div>
              <h2 class="text-xl font-semibold text-slate-900">
                Histórico clínico
              </h2>

              <p class="mt-1 text-sm text-slate-500">
                Registros das consultas realizadas com seus pacientes.
              </p>
            </div>

            <button
              type="button"
              class="rounded-lg bg-emerald-600 px-5 py-3 text-sm font-semibold text-white hover:bg-emerald-700"
              @click="abrirFormulario"
            >
              {{ formularioAberto ? 'Fechar formulário' : '+ Nova consulta' }}
            </button>
          </div>

          <div
            v-if="erro"
            role="alert"
            class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700"
          >
            {{ erro }}
          </div>

          <!-- Nova consulta -->
          <form
            v-if="formularioAberto"
            class="mb-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm"
            @submit.prevent="salvarConsulta"
          >
            <h3 class="mb-5 text-lg font-semibold">
              Registrar consulta
            </h3>

            <div class="grid gap-5 md:grid-cols-2">
              <label class="text-sm font-medium md:col-span-2">
                Pet *
                <select
                  v-model="form.pet_id"
                  required
                  class="campo mt-2"
                >
                  <option value="">Selecione um pet</option>
                  <option
                    v-for="pet in pets"
                    :key="pet.id"
                    :value="String(pet.id)"
                  >
                    {{ pet.nome }} — {{ pet.tutor?.nome || 'Sem tutor' }}
                  </option>
                </select>
              </label>

              <label class="text-sm font-medium md:col-span-2">
                Motivo da consulta *
                <input
                  v-model.trim="form.motivo"
                  required
                  maxlength="255"
                  class="campo mt-2"
                  placeholder="Ex.: Consulta de rotina"
                />
              </label>

              <label class="text-sm font-medium">
                Peso (kg)
                <input
                  v-model="form.peso_kg"
                  type="number"
                  step="0.01"
                  min="0.01"
                  max="999.99"
                  class="campo mt-2"
                  placeholder="5.40"
                />
              </label>

              <label class="text-sm font-medium">
                Temperatura (°C)
                <input
                  v-model="form.temperatura_c"
                  type="number"
                  step="0.1"
                  min="20"
                  max="50"
                  class="campo mt-2"
                  placeholder="38.6"
                />
              </label>

              <label class="text-sm font-medium md:col-span-2">
                Observações clínicas
                <textarea
                  v-model.trim="form.observacoes"
                  maxlength="10000"
                  rows="4"
                  class="campo mt-2"
                  placeholder="Descreva o exame e as observações."
                />
              </label>

              <label class="text-sm font-medium md:col-span-2">
                Prescrição
                <textarea
                  v-model.trim="form.prescricao"
                  maxlength="10000"
                  rows="3"
                  class="campo mt-2"
                  placeholder="Informe as orientações e prescrições."
                />
              </label>
            </div>

            <div class="mt-5 flex justify-end gap-3">
              <button
                type="button"
                class="rounded-lg border border-slate-200 px-4 py-3 text-sm"
                @click="formularioAberto = false"
              >
                Cancelar
              </button>

              <button
                type="submit"
                :disabled="salvando || !pets.length"
                class="rounded-lg bg-emerald-600 px-5 py-3 text-sm font-semibold text-white disabled:opacity-60"
              >
                {{ salvando ? 'Salvando...' : 'Salvar consulta' }}
              </button>
            </div>
          </form>

          <div v-if="carregando" class="py-10 text-center text-slate-500">
            Carregando prontuários...
          </div>

          <div
            v-else-if="!registros.length && !erro"
            class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center"
          >
            <p class="font-semibold text-slate-900">
              Nenhuma consulta registrada.
            </p>
            <p class="mt-2 text-sm text-slate-500">
              O histórico clínico aparecerá aqui após a primeira consulta.
            </p>
          </div>

          <div v-else class="space-y-4">
            <article
              v-for="registro in registros"
              :key="registro.id"
              class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"
            >
              <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                  <p class="text-xs uppercase tracking-wide text-slate-500">
                    Pet
                  </p>

                  <h3 class="mt-1 text-xl font-semibold text-slate-900">
                    {{ registro.pet?.nome || 'Pet não informado' }}
                  </h3>

                  <p class="mt-1 text-sm text-slate-500">
                    Tutor: {{ registro.pet?.tutor?.nome || 'Não informado' }}
                  </p>

                  <p class="mt-2 text-sm text-slate-600">
                    {{ formatarData(registro.data_consulta) }}
                    · {{ registro.motivo }}
                  </p>
                </div>

                <button
                  type="button"
                  class="rounded-lg border border-slate-200 px-4 py-2 text-sm hover:bg-slate-50"
                  @click="alternarDetalhes(registro.id)"
                >
                  {{ detalhesId === registro.id ? 'Ocultar' : 'Ver prontuário' }}
                </button>
              </div>

              <div
                v-if="detalhesId === registro.id"
                class="mt-5 border-t border-slate-100 pt-5"
              >
                <div class="grid gap-4 md:grid-cols-3">
                  <div class="rounded-xl bg-slate-50 p-4">
                    <p class="text-xs uppercase text-slate-500">
                      Peso
                    </p>
                    <p class="mt-2 font-semibold">
                      {{ registro.peso_kg === null ? 'Não informado' : `${registro.peso_kg} kg` }}
                    </p>
                  </div>

                  <div class="rounded-xl bg-slate-50 p-4">
                    <p class="text-xs uppercase text-slate-500">
                      Temperatura
                    </p>
                    <p class="mt-2 font-semibold">
                      {{ registro.temperatura_c === null ? 'Não informada' : `${registro.temperatura_c} °C` }}
                    </p>
                  </div>

                  <div class="rounded-xl bg-slate-50 p-4">
                    <p class="text-xs uppercase text-slate-500">
                      Motivo
                    </p>
                    <p class="mt-2 font-semibold">
                      {{ registro.motivo }}
                    </p>
                  </div>
                </div>

                <div class="mt-4 grid gap-4 md:grid-cols-2">
                  <div class="rounded-xl border border-slate-200 p-4">
                    <h4 class="font-semibold">
                      Observações
                    </h4>

                    <p class="mt-3 whitespace-pre-line text-sm leading-6 text-slate-600">
                      {{ registro.observacoes || 'Nenhuma observação registrada.' }}
                    </p>
                  </div>

                  <div class="rounded-xl border border-slate-200 p-4">
                    <h4 class="font-semibold">
                      Prescrição
                    </h4>

                    <p class="mt-3 whitespace-pre-line text-sm leading-6 text-slate-600">
                      {{ registro.prescricao || 'Nenhuma prescrição registrada.' }}
                    </p>
                  </div>
                </div>
              </div>
            </article>
          </div>
        </div>
      </div>
    </main>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'

import AppSidebar from '../../components/layout/AppSidebar.vue'
import AppHeader from '../../components/layout/AppHeader.vue'
import { profissionalApi } from '../../services/profissionalApi'

const registros = ref([])
const pets = ref([])

const carregando = ref(true)
const salvando = ref(false)
const formularioAberto = ref(false)
const erro = ref('')
const detalhesId = ref(null)

const form = reactive({
  pet_id: '',
  motivo: '',
  observacoes: '',
  peso_kg: '',
  temperatura_c: '',
  prescricao: ''
})

function formatarData(valor) {
  if (!valor) return 'Data não informada'

  const d = new Date(valor)

  if (Number.isNaN(d.getTime())) {
    return 'Data inválida'
  }

  return new Intl.DateTimeFormat('pt-BR', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit'
  }).format(d)
}

function alternarDetalhes(id) {
  detalhesId.value = detalhesId.value === id
    ? null
    : id
}

async function carregarRegistros() {
  carregando.value = true
  erro.value = ''

  try {
    const resultado = await profissionalApi('prontuarios')

    if (!Array.isArray(resultado?.data)) {
      throw new Error('A API retornou um histórico inválido.')
    }

    registros.value = resultado.data
  } catch (error) {
    registros.value = []
    erro.value = error.message
  } finally {
    carregando.value = false
  }
}

async function abrirFormulario() {
  if (formularioAberto.value) {
    formularioAberto.value = false
    return
  }

  erro.value = ''

  try {
    const resultado = await profissionalApi('pets')

    if (!Array.isArray(resultado?.data)) {
      throw new Error('A lista de pets é inválida.')
    }

    pets.value = resultado.data
    formularioAberto.value = true
  } catch (error) {
    erro.value = error.message
  }
}

async function salvarConsulta() {
  if (salvando.value) return

  erro.value = ''

  if (!form.pet_id || !form.motivo.trim()) {
    erro.value = 'Selecione um pet e informe o motivo da consulta.'
    return
  }

  salvando.value = true

  try {
    await profissionalApi('prontuarios', {
      method: 'POST',
      body: {
        pet_id: Number(form.pet_id),
        motivo: form.motivo.trim(),
        observacoes: form.observacoes.trim() || null,
        peso_kg: form.peso_kg === ''
          ? null
          : Number(form.peso_kg),
        temperatura_c: form.temperatura_c === ''
          ? null
          : Number(form.temperatura_c),
        prescricao: form.prescricao.trim() || null
      }
    })

    Object.assign(form, {
      pet_id: '',
      motivo: '',
      observacoes: '',
      peso_kg: '',
      temperatura_c: '',
      prescricao: ''
    })

    formularioAberto.value = false

    await carregarRegistros()
  } catch (error) {
    erro.value = error.message
  } finally {
    salvando.value = false
  }
}

onMounted(carregarRegistros)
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
}
</style>
