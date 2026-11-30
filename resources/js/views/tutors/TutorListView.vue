<template>
  <div class="flex min-h-screen bg-[#F9FAFB]">
    <AppSidebar />

    <main class="min-w-0 flex-1">
      <AppHeader
        title="Tutores"
        actionLabel="+ Novo tutor"
        actionRoute="/tutores/novo"
      />

      <div class="p-6">
        <div class="mb-6 flex flex-wrap items-center gap-3">
          <input
            v-model.trim="busca"
            type="search"
            placeholder="Buscar tutor por nome, CPF ou e-mail..."
            class="w-full max-w-lg rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:border-emerald-500"
          />

          <button
            type="button"
            :disabled="carregando"
            class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-medium disabled:opacity-50"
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

        <div v-if="carregando" class="py-10 text-center text-slate-500">
          Carregando tutores...
        </div>

        <div
          v-else-if="!filtrados.length"
          class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center"
        >
          <p class="font-semibold text-slate-800">
            Nenhum tutor encontrado.
          </p>
          <p class="mt-2 text-sm text-slate-500">
            Cadastre um tutor para começar a organizar seus pacientes.
          </p>
        </div>

        <div v-else class="grid gap-4 lg:grid-cols-2">
          <article
            v-for="tutor in filtrados"
            :key="tutor.id"
            class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"
          >
            <div class="flex flex-wrap items-start justify-between gap-3">
              <div>
                <h2 class="text-lg font-semibold text-slate-900">
                  {{ tutor.nome }}
                </h2>
                <p class="mt-1 text-sm text-slate-500">
                  {{ tutor.telefone }}
                </p>
              </div>

              <div class="flex gap-3 text-sm font-medium">
                <button
                  type="button"
                  class="text-blue-600 hover:underline"
                  @click="alternarDetalhes(tutor.id)"
                >
                  {{ detalhesId === tutor.id ? 'Ocultar' : 'Ver dados' }}
                </button>

                <button
                  type="button"
                  class="text-emerald-700 hover:underline"
                  @click="editar(tutor)"
                >
                  Editar
                </button>
              </div>
            </div>

            <div
              v-if="detalhesId === tutor.id"
              class="mt-4 space-y-2 border-t border-slate-100 pt-4 text-sm text-slate-700"
            >
              <p><strong>CPF:</strong> {{ tutor.cpf }}</p>
              <p><strong>E-mail:</strong> {{ tutor.email }}</p>
              <p><strong>Endereço:</strong> {{ tutor.endereco || 'Não informado' }}</p>
            </div>
          </article>
        </div>

        <div
          v-if="editandoId !== null"
          class="mt-6 rounded-2xl border border-emerald-200 bg-white p-6 shadow-sm"
        >
          <h3 class="mb-5 text-lg font-semibold">
            Editar tutor
          </h3>

          <form class="grid gap-4 md:grid-cols-2" @submit.prevent="salvarEdicao">
            <label class="text-sm font-medium">
              Nome
              <input v-model.trim="edicao.nome" required class="campo mt-1" />
            </label>

            <label class="text-sm font-medium">
              CPF
              <input v-model.trim="edicao.cpf" required maxlength="14" class="campo mt-1" />
            </label>

            <label class="text-sm font-medium">
              Telefone
              <input v-model.trim="edicao.telefone" required class="campo mt-1" />
            </label>

            <label class="text-sm font-medium">
              E-mail
              <input v-model.trim="edicao.email" required type="email" class="campo mt-1" />
            </label>

            <label class="text-sm font-medium md:col-span-2">
              Endereço
              <textarea v-model.trim="edicao.endereco" rows="2" class="campo mt-1" />
            </label>

            <div class="flex gap-3 md:col-span-2">
              <button
                type="submit"
                :disabled="salvando"
                class="rounded-lg bg-emerald-600 px-5 py-3 text-sm font-semibold text-white disabled:opacity-60"
              >
                {{ salvando ? 'Salvando...' : 'Salvar alterações' }}
              </button>

              <button
                type="button"
                class="rounded-lg border border-slate-200 px-5 py-3 text-sm"
                @click="editandoId = null"
              >
                Cancelar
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
import AppSidebar from '../../components/layout/AppSidebar.vue'
import AppHeader from '../../components/layout/AppHeader.vue'
import { profissionalApi } from '../../services/profissionalApi'

const tutores = ref([])
const carregando = ref(true)
const salvando = ref(false)
const erro = ref('')
const busca = ref('')
const detalhesId = ref(null)
const editandoId = ref(null)

const edicao = reactive({
  nome: '',
  cpf: '',
  telefone: '',
  email: '',
  endereco: ''
})

const filtrados = computed(() => {
  const termo = busca.value.toLocaleLowerCase('pt-BR')

  return tutores.value.filter((tutor) =>
    [tutor.nome, tutor.cpf, tutor.email]
      .some((valor) =>
        String(valor || '').toLocaleLowerCase('pt-BR').includes(termo)
      )
  )
})

async function carregar() {
  carregando.value = true
  erro.value = ''

  try {
    const resultado = await profissionalApi('tutores')

    if (!Array.isArray(resultado?.data)) {
      throw new Error('A API retornou uma listagem inválida.')
    }

    tutores.value = resultado.data
  } catch (error) {
    tutores.value = []
    erro.value = error.message
  } finally {
    carregando.value = false
  }
}

function alternarDetalhes(id) {
  detalhesId.value = detalhesId.value === id ? null : id
}

function editar(tutor) {
  editandoId.value = tutor.id

  Object.assign(edicao, {
    nome: tutor.nome || '',
    cpf: tutor.cpf || '',
    telefone: tutor.telefone || '',
    email: tutor.email || '',
    endereco: tutor.endereco || ''
  })
}

async function salvarEdicao() {
  if (salvando.value) return

  salvando.value = true
  erro.value = ''

  try {
    await profissionalApi(`tutores/${editandoId.value}`, {
      method: 'PUT',
      body: {
        nome: edicao.nome,
        cpf: edicao.cpf,
        telefone: edicao.telefone,
        email: edicao.email,
        endereco: edicao.endereco || null
      }
    })

    editandoId.value = null
    await carregar()
  } catch (error) {
    erro.value = error.message
  } finally {
    salvando.value = false
  }
}

onMounted(carregar)
</script>

<style scoped>
.campo {
  display: block;
  width: 100%;
  padding: 0.75rem;
  border: 1px solid #cbd5e1;
  border-radius: 0.75rem;
  background: #f8fafc;
  outline: none;
}
.campo:focus {
  border-color: #10b981;
}
</style>
