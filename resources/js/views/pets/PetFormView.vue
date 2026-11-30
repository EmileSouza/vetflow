<template>
  <div class="flex min-h-screen bg-[#F9FAFB]">
    <AppSidebar />

    <main class="min-w-0 flex-1">
      <AppHeader title="Cadastrar pet" />

      <div class="p-6">
        <div class="mx-auto max-w-4xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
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

                  <span v-else class="text-6xl" aria-hidden="true">
                    🐾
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

                <label class="text-sm font-medium">
                  Espécie *
                  <select v-model="form.especie" required class="campo mt-2">
                    <option value="Cachorro">Cachorro</option>
                    <option value="Gato">Gato</option>
                    <option value="Outro">Outro</option>
                  </select>
                </label>

                <label class="text-sm font-medium">
                  Raça
                  <input
                    v-model.trim="form.raca"
                    maxlength="255"
                    class="campo mt-2"
                    placeholder="Ex.: Shih Tzu"
                  />
                </label>

                <label class="text-sm font-medium">
                  Data de nascimento
                  <input
                    v-model="form.data_nascimento"
                    type="date"
                    class="campo mt-2"
                  />
                </label>

                <label class="text-sm font-medium">
                  Tutor *
                  <select
                    v-model="form.tutor_id"
                    required
                    class="campo mt-2"
                  >
                    <option value="">Selecione um tutor</option>

                    <option
                      v-for="tutor in tutores"
                      :key="tutor.id"
                      :value="String(tutor.id)"
                    >
                      {{ tutor.nome }}
                    </option>
                  </select>
                </label>
              </div>
            </div>

            <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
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
import { onMounted, onUnmounted, reactive, ref } from 'vue'
import { useRouter } from 'vue-router'

import AppSidebar from '../../components/layout/AppSidebar.vue'
import AppHeader from '../../components/layout/AppHeader.vue'
import { profissionalApi } from '../../services/profissionalApi'

const router = useRouter()

const tutores = ref([])
const carregandoTutores = ref(true)
const salvando = ref(false)
const erro = ref('')
const foto = ref(null)
const fotoPreview = ref('')

const form = reactive({
  nome: '',
  especie: 'Cachorro',
  raca: '',
  data_nascimento: '',
  tutor_id: ''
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

  try {
    const resultado = await profissionalApi('tutores')

    if (!Array.isArray(resultado?.data)) {
      throw new Error('A listagem de tutores é inválida.')
    }

    tutores.value = resultado.data
  } catch (error) {
    erro.value = error.message
    tutores.value = []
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

  salvando.value = true

  try {
    const dados = new FormData()

    dados.append('nome', form.nome.trim())
    dados.append('especie', form.especie)
    dados.append('tutor_id', form.tutor_id)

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
    erro.value = error.message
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
</style>
