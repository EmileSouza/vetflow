<template>
  <div class="pet-clinical-layout flex min-h-screen">
    <AppSidebar />

    <main class="min-w-0 flex-1">
      <AppHeader title="Cadastrar pet" />

      <div class="p-6">
        <div class="pet-form-card mx-auto max-w-4xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
          <h2 class="mb-2 text-xl font-semibold">
            Dados do animal
          </h2>

          <p class="mb-6 text-sm text-slate-500">
            Cadastre um pet para um dos seus tutores.
          </p>

          <div v-if="carregandoTutores" class="mb-5 text-sm text-slate-500">
            Carregando tutores...
          </div>

          <div
            v-if="erro"
            role="alert"
            class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700"
          >
            {{ erro }}
          </div>

          <div
            v-if="!carregandoTutores && !tutores.length"
            class="mb-5 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900"
          >
            Você precisa cadastrar um tutor antes de adicionar um pet.

            <RouterLink
              to="/tutores/novo"
              class="ml-1 font-bold underline"
            >
              Cadastrar tutor
            </RouterLink>
          </div>

          <form class="space-y-6" @submit.prevent="salvar">
            <div class="grid gap-6 md:grid-cols-[220px_1fr]">
              <div class="flex flex-col items-center">
                <div
                  class="flex h-52 w-52 items-center justify-center overflow-hidden rounded-2xl border border-dashed border-slate-300 bg-slate-50"
                >
                  <img
                    v-if="fotoPreview"
                    :src="fotoPreview"
                    alt="Prévia da foto do pet"
                    class="h-full w-full object-cover"
                  />

                  <span v-else class="pet-photo-placeholder" aria-hidden="true">
                    <AppIcon name="paw" :size="60" />
                  </span>
                </div>

                <label
                  for="foto-pet"
                  class="mt-3 cursor-pointer rounded-lg border border-slate-200 px-4 py-2 text-sm font-medium hover:bg-slate-50"
                >
                  Escolher foto
                </label>

                <input
                  id="foto-pet"
                  type="file"
                  accept="image/jpeg,image/png,image/gif"
                  class="sr-only"
                  @change="selecionarFoto"
                />

                <p class="mt-2 text-center text-xs text-slate-500">
                  JPG, PNG ou GIF. Máximo de 2 MB.
                </p>

                <p
                  v-if="foto"
                  class="mt-1 max-w-52 break-all text-center text-xs text-emerald-700"
                >
                  {{ foto.name }}
                </p>
              </div>

              <div class="grid gap-5 md:grid-cols-2">
                <label class="text-sm font-medium md:col-span-2">
                  Nome *
                  <input
                    v-model.trim="form.nome"
                    required
                    maxlength="255"
                    class="campo mt-2"
                    placeholder="Ex.: Mel"
                  />
                </label>

                <div class="text-sm font-medium">
                  <label for="pet-especie">
                    Espécie *
                  </label>

                  <AppCombobox
                    id="pet-especie"
                    v-model="form.especie"
                    :options="sugestoesEspecies"
                    placeholder="Digite ou selecione"
                    label="Espécie"
                    data-cy="pet-especie"
                    class="mt-2"
                    required
                  />
                </div>

                <div class="text-sm font-medium">
                  <label for="pet-raca">
                    Raça
                  </label>

                  <AppCombobox
                    id="pet-raca"
                    v-model="form.raca"
                    :options="sugestoesRacas(form.especie)"
                    placeholder="Digite ou selecione"
                    label="Raça"
                    data-cy="pet-raca"
                    class="mt-2"
                  />
                </div>

                <label class="text-sm font-medium">
                  Data de nascimento
                  <input
                    v-model="form.data_nascimento"
                    type="date"
                    class="campo mt-2"
                  />
                </label>

                <div class="text-sm font-medium">
                  <label for="pet-tutor">
                    Tutor responsável *
                  </label>

                  <AppTutorSelect
                    id="pet-tutor"
                    v-model="form.tutor_id"
                    :tutores="tutores"
                    :disabled="carregandoTutores || salvando"
                    data-cy="pet-tutor"
                    class="mt-2"
                    required
                  />
                </div>
              </div>
            </div>

            <AppPerfilClinicoPet
              v-model="form.clinico"
              :disabled="salvando"
              :erros="errosClinicos"
              @limpar-erro="campo => delete errosClinicos[campo]"
            />

            <div class="flex flex-wrap justify-end gap-3 border-t border-slate-100 pt-5">
              <RouterLink
                to="/pets"
                class="rounded-lg border border-slate-200 px-5 py-3 text-sm font-semibold"
              >
                Cancelar
              </RouterLink>

              <button
                type="submit"
                :disabled="salvando || carregandoTutores || !tutores.length"
                class="rounded-lg bg-emerald-600 px-5 py-3 text-sm font-semibold text-white hover:bg-emerald-700 disabled:opacity-60"
              >
                {{ salvando ? 'Salvando pet...' : 'Salvar pet' }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </main>
  </div>
</template>

<script setup>
import AppCombobox from '../../components/common/AppCombobox.vue'
import AppTutorSelect from '../../components/common/AppTutorSelect.vue'
import AppIcon from '../../components/common/AppIcon.vue'
import AppPerfilClinicoPet from '../../components/common/AppPerfilClinicoPet.vue'

import {
  criarPerfilClinico,
  anexarPerfilClinico,
  extrairErrosClinicos,
  erroGeralPerfilClinico
} from '../../utils/perfilClinicoPet'

import {
  sugestoesEspecies,
  sugestoesRacas
} from '../../utils/catalogoPets.js'
import { onMounted, onUnmounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'

import AppSidebar from '../../components/layout/AppSidebar.vue'
import AppHeader from '../../components/layout/AppHeader.vue'
import { profissionalApi } from '../../services/profissionalApi'

const router = useRouter()
const route = useRoute()

const tutores = ref([])
const carregandoTutores = ref(true)
const salvando = ref(false)
const erro = ref('')
const errosClinicos = ref({})
const foto = ref(null)
const fotoPreview = ref('')

const form = reactive({
  nome: '',
  especie: 'Cachorro',
  raca: '',
  data_nascimento: '',
  tutor_id: '',
  clinico: criarPerfilClinico()
})

function limparPreview() {
  if (fotoPreview.value) {
    URL.revokeObjectURL(fotoPreview.value)
  }

  fotoPreview.value = ''
}

function selecionarFoto(evento) {
  const arquivo = evento.target.files?.[0]

  limparPreview()
  foto.value = null
  erro.value = ''

  if (!arquivo) return

  const tiposPermitidos = [
    'image/jpeg',
    'image/png',
    'image/gif'
  ]

  if (!tiposPermitidos.includes(arquivo.type)) {
    erro.value = 'Escolha uma imagem JPG, PNG ou GIF.'
    evento.target.value = ''
    return
  }

  if (arquivo.size > 2 * 1024 * 1024) {
    erro.value = 'A imagem deve ter no máximo 2 MB.'
    evento.target.value = ''
    return
  }

  foto.value = arquivo
  fotoPreview.value = URL.createObjectURL(arquivo)
}

async function carregarTutores() {
  carregandoTutores.value = true
  erro.value = ''

  try {
    const resultado = await profissionalApi('tutores')

    if (!Array.isArray(resultado?.data)) {
      throw new Error('A listagem de tutores é inválida.')
    }

    tutores.value = resultado.data

    const tutorId = route.query.tutor_id

    if (typeof tutorId === 'string') {
      const tutorEncontrado = tutores.value.find(
        (tutor) => String(tutor.id) === tutorId
      )

      if (tutorEncontrado) {
        form.tutor_id = String(tutorEncontrado.id)
      } else {
        form.tutor_id = ''

        erro.value =
          'O tutor informado não está disponível. Selecione um dos seus tutores.'
      }
    } else if (tutorId !== undefined) {
      form.tutor_id = ''
      erro.value = 'Selecione um tutor válido.'
    }
  } catch (error) {
    erro.value =
      error?.message ||
      'Não foi possível carregar os tutores.'

    tutores.value = []
    form.tutor_id = ''
  } finally {
    carregandoTutores.value = false
  }
}

async function salvar() {
  if (salvando.value) return

  erro.value = ''

  if (!form.nome.trim() || !form.tutor_id) {
    erro.value = 'Preencha o nome do pet e selecione o tutor.'
    return
  }

  const tutorValido = tutores.value.some(
    (tutor) =>
      String(tutor.id) === String(form.tutor_id)
  )

  if (!tutorValido) {
    erro.value = 'Selecione um tutor válido da sua conta.'
    return
  }

  errosClinicos.value = {}
  salvando.value = true

  try {
    const dados = new FormData()

    dados.append('nome', form.nome.trim())
    dados.append('especie', form.especie)
    dados.append('tutor_id', form.tutor_id)

    anexarPerfilClinico(dados, form.clinico)

    if (form.raca.trim()) {
      dados.append('raca', form.raca.trim())
    }

    if (form.data_nascimento) {
      dados.append('data_nascimento', form.data_nascimento)
    }

    if (foto.value) {
      dados.append('foto', foto.value)
    }

    await profissionalApi('pets', {
      method: 'POST',
      body: dados
    })

    await router.push('/pets')
  } catch (error) {
    errosClinicos.value = extrairErrosClinicos(error)
    erro.value = erroGeralPerfilClinico(error)
  } finally {
    salvando.value = false
  }
}

onMounted(carregarTutores)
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
  color: #0f172a;
  outline: none;
}

.campo:focus {
  border-color: #10b981;
  box-shadow: 0 0 0 3px #d1fae5;
}

/* Identidade Esmeralda */

.pet-form-card {
  background: var(--vf-surface);
  border-color: var(--vf-border);
  color: var(--vf-text);
}

.pet-photo-placeholder {
  color: var(--vf-primary);
}

.campo {
  background: var(--vf-surface);
  color: var(--vf-text);
  border-color: var(--vf-border);
}

:global(.vf-professional[data-theme="dark"] .pet-photo-placeholder) {
  color: #6ee7b7;
}

@media (max-width: 767px) {
  .pet-form-card {
    padding: 18px;
  }
}


.pet-clinical-layout,
.pet-clinical-layout > main {
  background: var(--vf-surface) !important;
  background: color-mix(
    in srgb,
    var(--vf-surface) 96%,
    #000000 4%
  ) !important;
  color: var(--vf-text);
}

</style>
