<template>
  <div class="flex min-h-screen bg-[#F9FAFB]">
    <AppSidebar />

    <main class="min-w-0 flex-1">
      <AppHeader title="Novo agendamento" />

      <div class="p-6">
        <div class="mx-auto max-w-4xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
          <h2 class="mb-2 text-xl font-semibold">
            Agendar atendimento
          </h2>

          <p class="mb-6 text-sm text-slate-500">
            Selecione um animal cadastrado na sua conta.
          </p>

          <div
            v-if="erro"
            role="alert"
            class="mb-5 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700"
          >
            {{ erro }}
          </div>

          <p v-if="carregando" class="mb-5 text-sm text-slate-500">
            Carregando pets...
          </p>

          <div
            v-if="!carregando && !pets.length"
            class="mb-5 rounded-lg bg-amber-50 p-4 text-sm text-amber-900"
          >
            Nenhum pet cadastrado. Você precisa cadastrar um
            tutor e um pet antes de agendar.

            <RouterLink to="/pets/novo" class="font-bold underline">
              Cadastrar pet
            </RouterLink>
          </div>

          <form class="space-y-5" @submit.prevent="salvar">
            <div class="grid gap-5 md:grid-cols-2">
              <label class="text-sm font-medium">
                Pet *
                <select v-model="form.pet_id" required class="campo mt-2">
                  <option value="">Selecione o pet</option>
                  <option
                    v-for="pet in pets"
                    :key="pet.id"
                    :value="String(pet.id)"
                  >
                    {{ pet.nome }} — {{ pet.tutor?.nome || 'Sem tutor' }}
                  </option>
                </select>
              </label>

              <label class="text-sm font-medium">
                Tutor
                <input
                  :value="petSelecionado?.tutor?.nome || ''"
                  readonly
                  class="campo mt-2"
                  placeholder="Selecione primeiro um pet"
                />
              </label>

              <label class="text-sm font-medium">
                Data *
                <input
                  v-model="form.data"
                  type="date"
                  required
                  class="campo mt-2"
                />
              </label>

              <label class="text-sm font-medium">
                Hora *
                <input
                  v-model="form.hora"
                  type="time"
                  required
                  class="campo mt-2"
                />
              </label>

              <p class="text-xs text-slate-500 md:col-span-2">
                Os horários seguem o horário de Brasília
                (America/Sao_Paulo).
              </p>

              <label class="text-sm font-medium">
                Tipo de atendimento
                <select v-model="form.tipo" class="campo mt-2">
                  <option value="Consulta">Consulta</option>
                  <option value="Retorno">Retorno</option>
                  <option value="Vacinação">Vacinação</option>
                  <option value="Exame">Exame</option>
                </select>
              </label>

              <label class="text-sm font-medium">
                Status
                <select v-model="form.status" class="campo mt-2">
                  <option value="pendente">Pendente</option>
                  <option value="confirmado">Confirmado</option>
                </select>
              </label>

              <label class="text-sm font-medium md:col-span-2">
                Observação
                <textarea
                  v-model.trim="form.observacao"
                  maxlength="2000"
                  rows="4"
                  class="campo mt-2"
                  placeholder="Descreva o motivo do agendamento."
                />
              </label>
            </div>

            <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
              <RouterLink
                to="/agenda"
                class="rounded-lg border border-slate-200 px-5 py-3 text-sm font-semibold"
              >
                Cancelar
              </RouterLink>

              <button
                type="submit"
                :disabled="salvando || carregando || !pets.length"
                class="rounded-lg bg-emerald-600 px-5 py-3 text-sm font-semibold text-white disabled:opacity-60"
              >
                {{ salvando ? 'Salvando...' : 'Salvar agendamento' }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </main>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useRouter } from 'vue-router'

import AppSidebar from '../../components/layout/AppSidebar.vue'
import AppHeader from '../../components/layout/AppHeader.vue'
import { profissionalApi } from '../../services/profissionalApi'

import {
  montarDataHoraLocal,
  horarioFuturo
} from '../../utils/fusoHorarioAgenda.js'

const router = useRouter()

const pets = ref([])
const carregando = ref(true)
const salvando = ref(false)
const erro = ref('')

const form = reactive({
  pet_id: '',
  data: '',
  hora: '',
  tipo: 'Consulta',
  status: 'pendente',
  observacao: ''
})

const petSelecionado = computed(() =>
  pets.value.find(
    (pet) => String(pet.id) === form.pet_id
  )
)

async function carregarPets() {
  carregando.value = true
  erro.value = ''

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
      error?.message ||
      'Não foi possível carregar os pets.'
  } finally {
    carregando.value = false
  }
}

async function salvar() {
  // Impede envios duplicados ou durante o carregamento.
  if (salvando.value || carregando.value) return

  erro.value = ''

  // Valida os campos obrigatórios.
  if (!form.pet_id || !form.data || !form.hora) {
    erro.value = 'Preencha o pet, a data e o horário.'
    return
  }

  // Confirma que o pet selecionado existe na listagem.
  if (!petSelecionado.value) {
    erro.value = 'Selecione um pet válido.'
    return
  }

  // Monta a data no formato local esperado pelo Laravel.
  // Não depende do fuso horário do navegador.
  const dataHora = montarDataHoraLocal(
    form.data,
    form.hora
  )

  // Rejeita datas e horários inexistentes.
  if (!dataHora) {
    erro.value = 'Informe uma data e um horário válidos.'
    return
  }

  // Valida o horário futuro considerando America/Sao_Paulo.
  if (!horarioFuturo(form.data, form.hora)) {
    erro.value = 'Escolha um horário futuro.'
    return
  }

  salvando.value = true

  try {
    await profissionalApi('agendamentos', {
      method: 'POST',
      body: {
        pet_id: Number(form.pet_id),
        data_hora: dataHora,
        status: form.status,
        tipo: form.tipo,
        observacao: form.observacao.trim() || null
      }
    })

    // Só abre a Agenda depois que a API
    // confirma que o registro foi criado.
    await router.push('/agenda')
  } catch (error) {
    erro.value =
      error?.message ||
      'Não foi possível salvar o agendamento.'
  } finally {
    salvando.value = false
  }
}

onMounted(carregarPets)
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
