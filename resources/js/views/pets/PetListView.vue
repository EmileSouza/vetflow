<template>
  <div class="flex min-h-screen bg-[#F9FAFB]">
    <AppSidebar />

    <main class="min-w-0 flex-1">
      <AppHeader
        title="Pets"
        actionLabel="+ Cadastrar pet"
        actionRoute="/pets/novo"
      />

      <div class="p-6">
        <div class="mb-6 flex flex-wrap gap-3">
          <input
            v-model.trim="busca"
            type="search"
            placeholder="Buscar pet ou tutor..."
            class="w-full max-w-md rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:border-emerald-500"
          />

          <button
            type="button"
            :disabled="carregando"
            class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm disabled:opacity-50"
            @click="carregar"
          >
            Atualizar
          </button>
        </div>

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
          Carregando pets...
        </div>

        <div
          v-else-if="!filtrados.length"
          class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center"
        >
          <p class="font-semibold text-slate-800">
            Nenhum pet encontrado.
          </p>

          <p class="mt-2 text-sm text-slate-500">
            Os animais cadastrados na sua conta aparecerão aqui.
          </p>
        </div>

        <div
          v-else
          class="grid gap-5 md:grid-cols-2 xl:grid-cols-3"
        >
          <article
            v-for="pet in filtrados"
            :key="pet.id"
            class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"
          >
            <div
              class="flex h-44 items-center justify-center overflow-hidden bg-slate-100"
            >
              <img
                v-if="pet.foto_publica_url && !fotosComErro.includes(pet.id)"
                :src="pet.foto_publica_url"
                :alt="`Foto de ${pet.nome}`"
                class="h-full w-full object-cover"
                @error="registrarErroFoto(pet.id)"
              />

              <span
                v-else
                class="text-6xl"
                role="img"
                :aria-label="`Sem foto para ${pet.nome}`"
              >
                🐾
              </span>
            </div>

            <div class="p-5">
              <div class="flex items-start justify-between gap-3">
                <div>
                  <h2 class="text-lg font-semibold text-slate-900">
                    {{ pet.nome }}
                  </h2>

                  <p class="mt-1 text-sm text-slate-500">
                    {{ pet.especie }}
                    <span v-if="pet.raca"> · {{ pet.raca }}</span>
                  </p>
                </div>

                <span
                  class="rounded-full bg-slate-100 px-3 py-1 text-xs text-slate-600"
                >
                  {{ pet.especie }}
                </span>
              </div>

              <p class="mt-4 text-sm text-slate-600">
                Tutor:
                <strong>{{ pet.tutor?.nome || 'Não informado' }}</strong>
              </p>

              <div class="mt-5 flex justify-end">
                <RouterLink
                  :to="`/pets/${pet.id}`"
                  class="text-sm font-semibold text-blue-600 hover:underline"
                >
                  Ver detalhes
                </RouterLink>
              </div>
            </div>
          </article>
        </div>
      </div>
    </main>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import AppSidebar from '../../components/layout/AppSidebar.vue'
import AppHeader from '../../components/layout/AppHeader.vue'
import { profissionalApi } from '../../services/profissionalApi'

const pets = ref([])
const busca = ref('')
const erro = ref('')
const carregando = ref(true)
const fotosComErro = ref([])

const filtrados = computed(() => {
  const termo = busca.value.toLocaleLowerCase('pt-BR')

  return pets.value.filter((pet) =>
    [pet.nome, pet.especie, pet.raca, pet.tutor?.nome]
      .some((valor) =>
        String(valor || '')
          .toLocaleLowerCase('pt-BR')
          .includes(termo)
      )
  )
})

function registrarErroFoto(id) {
  if (!fotosComErro.value.includes(id)) {
    fotosComErro.value.push(id)
  }
}

async function carregar() {
  carregando.value = true
  erro.value = ''
  fotosComErro.value = []

  try {
    const resultado = await profissionalApi('pets')

    if (!Array.isArray(resultado?.data)) {
      throw new Error('A API retornou uma listagem inválida.')
    }

    pets.value = resultado.data
  } catch (error) {
    pets.value = []
    erro.value = error.message
  } finally {
    carregando.value = false
  }
}

onMounted(carregar)
</script>
