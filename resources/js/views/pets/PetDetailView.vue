<template>
  <div class="flex min-h-screen bg-[#F9FAFB]">
    <AppSidebar />

    <main class="min-w-0 flex-1">
      <AppHeader title="Detalhes do pet" />

      <div class="p-6">
        <RouterLink
          to="/pets"
          class="mb-6 inline-block text-sm font-semibold text-blue-600 hover:underline"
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
          class="mx-auto max-w-4xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm"
        >
          <div class="grid gap-6 md:grid-cols-[220px_1fr]">
            <div>
              <div
                class="flex h-52 w-full items-center justify-center overflow-hidden rounded-2xl bg-slate-100"
              >
                <img
                  v-if="imagemExibida && !fotoComErro"
                  :src="imagemExibida"
                  :alt="`Foto de ${pet.nome}`"
                  class="h-full w-full object-cover"
                  @error="fotoComErro = true"
                />

                <span v-else class="text-6xl">🐾</span>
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

              <div class="space-y-4 text-sm">
                <p>
                  <strong>Tutor:</strong>
                  {{ pet.tutor?.nome || 'Não informado' }}
                </p>

                <p>
                  <strong>Data de nascimento:</strong>
                  {{ formatarData(pet.data_nascimento) }}
                </p>

                <p>
                  <strong>Foto:</strong>
                  {{ pet.foto_url ? 'Cadastrada' : 'Não cadastrada' }}
                </p>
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

              <label class="block text-sm font-medium">
                Espécie *
                <select v-model="form.especie" required class="campo mt-1">
                  <option value="Cachorro">Cachorro</option>
                  <option value="Gato">Gato</option>
                  <option value="Outro">Outro</option>
                </select>
              </label>

              <label class="block text-sm font-medium">
                Raça
                <input v-model.trim="form.raca" class="campo mt-1" />
              </label>

              <label class="block text-sm font-medium">
                Data de nascimento
                <input
                  v-model="form.data_nascimento"
                  type="date"
                  class="campo mt-1"
                />
              </label>

              <label class="block text-sm font-medium">
                Tutor *
                <select
                  v-model="form.tutor_id"
                  required
                  class="campo mt-1"
                >
                  <option
                    v-for="tutor in tutores"
                    :key="tutor.id"
                    :value="String(tutor.id)"
                  >
                    {{ tutor.nome }}
                  </option>
                </select>
              </label>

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
        </div>
      </div>
    </main>
  </div>
</template>

<script setup>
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

const fotoNova = ref(null)
const fotoPreview = ref('')
const fotoComErro = ref(false)

const form = reactive({
  nome: '',
  especie: 'Cachorro',
  raca: '',
  data_nascimento: '',
  tutor_id: ''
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
  erro.value = ''

  try {
    const resultado = await profissionalApi('tutores')
    tutores.value = resultado.data || []

    Object.assign(form, {
      nome: pet.value.nome || '',
      especie: pet.value.especie || 'Cachorro',
      raca: pet.value.raca || '',
      data_nascimento: pet.value.data_nascimento || '',
      tutor_id: String(pet.value.tutor_id)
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
  limparPreview()
  fotoComErro.value = false
  erro.value = ''
  editando.value = false
}

async function salvarEdicao() {
  if (salvando.value) return

  salvando.value = true
  erro.value = ''

  try {
    const dados = new FormData()

    // Laravel reconhece o PUT por method spoofing.
    // Isso mantém o processamento de multipart
    // compatível com uploads no PHP.
    dados.append('_method', 'PUT')

    dados.append('nome', form.nome.trim())
    dados.append('especie', form.especie)
    dados.append('tutor_id', form.tutor_id)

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
    erro.value = error.message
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
</style>
