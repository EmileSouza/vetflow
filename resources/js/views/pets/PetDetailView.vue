<template>
  <div class="pet-detail-layout flex min-h-screen">
    <AppSidebar />

    <main class="min-w-0 flex-1">
      <AppHeader title="Detalhes do pet" />

      <div class="p-6">
        <RouterLink
          to="/pets"
          class="detail-back mb-6 inline-flex items-center gap-2 text-sm font-semibold"
        >
          ← Voltar para pets
        </RouterLink>

        <div
          v-if="erro"
          role="alert"
          class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700"
        >
          {{ erro }}
        </div>

        <div
          v-if="carregando"
          class="py-10 text-center text-slate-500"
        >
          Carregando informações do pet...
        </div>

        <div
          v-else-if="pet"
          class="pet-detail-card mx-auto max-w-5xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm"
        >
          <div class="grid gap-6 md:grid-cols-[220px_1fr]">
            <div>
              <div
                class="detail-photo flex h-52 w-full items-center justify-center overflow-hidden rounded-2xl"
              >
                <img
                  v-if="imagemExibida && !fotoComErro"
                  :src="imagemExibida"
                  :alt="`Foto de ${pet.nome}`"
                  class="h-full w-full object-cover"
                  @error="fotoComErro = true"
                />

                <div v-else class="detail-avatar-fallback" role="img" :aria-label="`Sem foto para ${pet.nome}`"><AppIcon name="paw" :size="60" /></div>
              </div>

              <label
                v-if="editando"
                for="editar-foto-pet"
                class="mt-3 block cursor-pointer rounded-lg border border-slate-200 px-3 py-2 text-center text-sm"
              >
                Trocar foto
              </label>

              <input
                v-if="editando"
                id="editar-foto-pet"
                type="file"
                accept="image/jpeg,image/png,image/gif"
                class="sr-only"
                @change="selecionarFoto"
              />
            </div>

            <div v-if="!editando">
              <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
                <div>
                  <h2 class="text-3xl font-bold text-slate-900">
                    {{ pet.nome }}
                  </h2>

                  <p class="mt-2 text-slate-500">
                    {{ pet.especie }}
                    <span v-if="pet.raca"> · {{ pet.raca }}</span>
                  </p>
                </div>

                <button
                  type="button"
                  class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white"
                  @click="iniciarEdicao"
                >
                  Editar pet
                </button>
              </div>

              <div class="patient-detail-grid">

                <article class="detail-information">
                  <div class="detail-icon">
                    <AppIcon name="user" :size="22" />
                  </div>

                  <div>
                    <p>Tutor responsável</p>

                    <strong>
                      {{ pet.tutor?.nome || 'Não informado' }}
                    </strong>
                  </div>
                </article>

                <article class="detail-information">
                  <div class="detail-icon">
                    <AppIcon name="clipboard" :size="22" />
                  </div>

                  <div>
                    <p>Consultas realizadas</p>

                    <strong data-cy="detalhes-total-consultas">
                      {{ pet.consultas_realizadas ?? '—' }}
                    </strong>
                  </div>
                </article>

                <article class="detail-information">
                  <div class="detail-icon">
                    <AppIcon name="calendar" :size="22" />
                  </div>

                  <div>
                    <p>Data de nascimento</p>

                    <strong>
                      {{ formatarData(pet.data_nascimento) }}
                    </strong>
                  </div>
                </article>

                <article class="detail-information">
                  <div class="detail-icon">
                    <AppIcon name="camera" :size="22" />
                  </div>

                  <div>
                    <p>Foto do paciente</p>

                    <strong>
                      {{ pet.foto_url ? 'Cadastrada' : 'Não cadastrada' }}
                    </strong>
                  </div>
                </article>

              </div>
            </div>

            <form
              v-else
              class="space-y-4"
              @submit.prevent="salvarEdicao"
            >
              <label class="block text-sm font-medium">
                Nome *
                <input
                  v-model.trim="form.nome"
                  required
                  class="campo mt-1"
                />
              </label>

              <div class="text-sm font-medium">
                <label for="editar-pet-especie">
                  Espécie *
                </label>

                <AppCombobox
                  id="editar-pet-especie"
                  v-model="form.especie"
                  :options="sugestoesEspecies"
                  placeholder="Digite ou selecione"
                  label="Espécie"
                  class="mt-2"
                  required
                />
              </div>

              <div class="text-sm font-medium">
                <label for="editar-pet-raca">
                  Raça
                </label>

                <AppCombobox
                  id="editar-pet-raca"
                  v-model="form.raca"
                  :options="sugestoesRacas(form.especie)"
                  placeholder="Digite ou selecione"
                  label="Raça"
                  class="mt-2"
                />
              </div>

              <label class="block text-sm font-medium">
                Data de nascimento
                <input
                  v-model="form.data_nascimento"
                  type="date"
                  class="campo mt-1"
                />
              </label>

              <div class="text-sm font-medium">
                <label for="editar-pet-tutor">
                  Tutor responsável *
                </label>

                <AppTutorSelect
                  id="editar-pet-tutor"
                  v-model="form.tutor_id"
                  :tutores="tutores"
                  :disabled="salvando"
                  class="mt-2"
                  required
                />
              </div>

              <AppPerfilClinicoPet
                v-model="form.clinico"
                :disabled="salvando"
                :erros="errosClinicos"
                @limpar-erro="campo => delete errosClinicos[campo]"
              />

              <div class="flex flex-wrap gap-3 pt-3">
                <button
                  type="submit"
                  :disabled="salvando || !tutores.length"
                  class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-60"
                >
                  {{ salvando ? 'Salvando...' : 'Salvar alterações' }}
                </button>

                <button
                  type="button"
                  class="rounded-lg border border-slate-200 px-4 py-2 text-sm"
                  @click="cancelarEdicao"
                >
                  Cancelar
                </button>
              </div>
            </form>
          </div>

          <div v-if="!editando" class="mt-6 space-y-5">

            <AppPerfilClinicoPet
              :model-value="pet"
              :data-nascimento="pet.data_nascimento || ''"
              somente-leitura
            />

            <RouterLink
              :to="{
                path: '/prontuarios',
                query: { pet_id: String(pet.id) }
              }"
              class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-3 text-sm font-semibold text-white"
              data-cy="detalhes-ver-prontuario"
            >
              <AppIcon name="clipboard" :size="20" />

              Ver histórico de prontuários
            </RouterLink>

          </div>
        </div>
      </div>
    </main>
  </div>
</template>

<script setup>
import AppIcon from '../../components/common/AppIcon.vue'
import AppPerfilClinicoPet from '../../components/common/AppPerfilClinicoPet.vue'

import {
  criarPerfilClinico,
  anexarPerfilClinico,
  extrairErrosClinicos,
  erroGeralPerfilClinico
} from '../../utils/perfilClinicoPet'
import AppCombobox from '../../components/common/AppCombobox.vue'
import AppTutorSelect from '../../components/common/AppTutorSelect.vue'

import {
  sugestoesEspecies,
  sugestoesRacas
} from '../../utils/catalogoPets.js'
import {
  computed,
  onMounted,
  onUnmounted,
  reactive,
  ref
} from 'vue'
import { useRoute } from 'vue-router'

import AppSidebar from '../../components/layout/AppSidebar.vue'
import AppHeader from '../../components/layout/AppHeader.vue'
import { profissionalApi } from '../../services/profissionalApi'

const route = useRoute()

const pet = ref(null)
const tutores = ref([])
const carregando = ref(true)
const salvando = ref(false)
const editando = ref(false)
const erro = ref('')
const errosClinicos = ref({})

const fotoNova = ref(null)
const fotoPreview = ref('')
const fotoComErro = ref(false)

const form = reactive({
  nome: '',
  especie: 'Cachorro',
  raca: '',
  data_nascimento: '',
  tutor_id: '',
  clinico: criarPerfilClinico()
})

const imagemExibida = computed(() =>
  fotoPreview.value || pet.value?.foto_publica_url || ''
)

function formatarData(valor) {
  if (!valor) return 'Não informada'

  const [ano, mes, dia] = String(valor).slice(0, 10).split('-')

  return ano && mes && dia
    ? `${dia}/${mes}/${ano}`
    : 'Data inválida'
}

function limparPreview() {
  if (fotoPreview.value) {
    URL.revokeObjectURL(fotoPreview.value)
  }

  fotoPreview.value = ''
  fotoNova.value = null
}

async function carregar() {
  carregando.value = true
  erro.value = ''

  try {
    const resultado = await profissionalApi(
      `pets/${route.params.id}`
    )

    if (!resultado?.id) {
      throw new Error('Pet não encontrado.')
    }

    pet.value = resultado
    fotoComErro.value = false
  } catch (error) {
    pet.value = null
    erro.value = error.message
  } finally {
    carregando.value = false
  }
}

async function iniciarEdicao() {
  errosClinicos.value = {}
  erro.value = ''

  try {
    const resultado = await profissionalApi('tutores')
    tutores.value = resultado.data || []

    Object.assign(form, {
      nome: pet.value.nome || '',
      especie: pet.value.especie || 'Cachorro',
      raca: pet.value.raca || '',
      data_nascimento: pet.value.data_nascimento || '',
      tutor_id: String(pet.value.tutor_id),
      clinico: criarPerfilClinico(pet.value)
    })

    editando.value = true
  } catch (error) {
    erro.value = error.message
  }
}

function selecionarFoto(evento) {
  const arquivo = evento.target.files?.[0]

  if (!arquivo) return

  const tipos = [
    'image/jpeg',
    'image/png',
    'image/gif'
  ]

  if (!tipos.includes(arquivo.type) || arquivo.size > 2 * 1024 * 1024) {
    erro.value = 'Escolha uma foto JPG, PNG ou GIF com até 2 MB.'
    evento.target.value = ''
    return
  }

  limparPreview()
  erro.value = ''
  fotoComErro.value = false

  fotoNova.value = arquivo
  fotoPreview.value = URL.createObjectURL(arquivo)
}

function cancelarEdicao() {
  errosClinicos.value = {}
  limparPreview()
  fotoComErro.value = false
  erro.value = ''
  editando.value = false
}

async function salvarEdicao() {
  if (salvando.value) return

  erro.value = ''

  if (!form.nome.trim() || !form.especie.trim()) {
    erro.value = 'Preencha o nome e a espécie do paciente.'
    return
  }

  const tutorValido = tutores.value.some(
    tutor => String(tutor.id) === String(form.tutor_id)
  )

  if (!tutorValido) {
    erro.value = 'Selecione um tutor cadastrado.'
    return
  }

  errosClinicos.value = {}
  salvando.value = true

  try {
    const dados = new FormData()

    // Laravel reconhece o PUT por method spoofing.
    // Isso mantém o processamento de multipart
    // compatível com uploads no PHP.
    dados.append('_method', 'PUT')

    dados.append('nome', form.nome.trim())
    dados.append('especie', form.especie.trim())
    dados.append('tutor_id', form.tutor_id)

    anexarPerfilClinico(dados, form.clinico)

    if (form.raca.trim()) {
      dados.append('raca', form.raca.trim())
    }

    if (form.data_nascimento) {
      dados.append('data_nascimento', form.data_nascimento)
    }

    if (fotoNova.value) {
      dados.append('foto', fotoNova.value)
    }

    await profissionalApi(
      `pets/${route.params.id}`,
      {
        method: 'POST',
        body: dados
      }
    )

    limparPreview()
    editando.value = false

    await carregar()
  } catch (error) {
    errosClinicos.value = extrairErrosClinicos(error)
    erro.value = erroGeralPerfilClinico(error)
  } finally {
    salvando.value = false
  }
}

onMounted(carregar)
onUnmounted(limparPreview)
</script>

<style scoped>
.campo {
  display: block;
  width: 100%;
  border: 1px solid #cbd5e1;
  border-radius: 0.75rem;
  background: #f8fafc;
  padding: 0.75rem 1rem;
  outline: none;
}

.campo:focus {
  border-color: #10b981;
}

/* VetFlow Esmeralda - Detalhes do paciente */

.pet-detail-layout {
  background: var(--vf-bg, #f8fafc);
  color: var(--vf-text);
}

.pet-detail-card {
  background: var(--vf-surface);
  color: var(--vf-text);
  border-color: var(--vf-border);
}

.detail-back {
  color: var(--vf-primary);
}

.detail-photo {
  background: var(--vf-primary-light);
}

.detail-avatar-fallback {
  display: grid;
  place-items: center;
  color: var(--vf-primary);
}

.patient-detail-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 14px;
}

.detail-information {
  display: flex;
  align-items: center;
  gap: 12px;
  min-width: 0;
  padding: 16px;
  border: 1px solid var(--vf-border);
  border-radius: 14px;
  background: var(--vf-surface);
}

.detail-information > div:last-child {
  min-width: 0;
}

.detail-icon {
  display: grid;
  place-items: center;
  flex-shrink: 0;
  width: 44px;
  height: 44px;
  border-radius: 12px;
  color: var(--vf-primary);
  background: var(--vf-primary-light);
}

.detail-information p {
  font-size: 11px;
  color: var(--vf-text-muted);
}

.detail-information strong {
  display: block;
  margin-top: 4px;
  font-size: 14px;
  font-weight: 600;
  color: var(--vf-text);
  overflow-wrap: anywhere;
}

.campo {
  background: var(--vf-surface);
  color: var(--vf-text);
  border-color: var(--vf-border);
}

/* Tema escuro */

:global(.vf-professional[data-theme="dark"] .pet-detail-layout) {
  background: #0f172a;
}

:global(.vf-professional[data-theme="dark"] .detail-icon),
:global(.vf-professional[data-theme="dark"] .detail-avatar-fallback),
:global(.vf-professional[data-theme="dark"] .detail-back) {
  color: #6ee7b7;
}

/* Mobile */

@media (max-width: 767px) {
  .pet-detail-card {
    padding: 18px;
  }

  .patient-detail-grid {
    grid-template-columns: 1fr;
  }
}

</style>
