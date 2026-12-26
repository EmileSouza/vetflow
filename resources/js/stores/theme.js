import { computed, ref } from 'vue'

const CHAVE_TEMA = 'vetflow_theme'

const consultaSistema =
  typeof window !== 'undefined'
    ? window.matchMedia('(prefers-color-scheme: dark)')
    : null

function carregarPreferencia() {
  try {
    const valor = window.localStorage.getItem(CHAVE_TEMA)

    if (['light', 'dark', 'system'].includes(valor)) {
      return valor
    }
  } catch {
    // O sistema continua funcionando mesmo quando
    // o armazenamento local estiver indisponível.
  }

  return 'system'
}

export const preferenciaTema = ref(
  carregarPreferencia()
)

const sistemaEscuro = ref(
  consultaSistema?.matches ?? false
)

export const temaAtual = computed(() => {
  if (preferenciaTema.value === 'system') {
    return sistemaEscuro.value
      ? 'dark'
      : 'light'
  }

  return preferenciaTema.value
})

export const modoEscuro = computed(() =>
  temaAtual.value === 'dark'
)

export function definirTema(novoTema) {
  if (!['light', 'dark', 'system'].includes(novoTema)) {
    return
  }

  preferenciaTema.value = novoTema

  try {
    window.localStorage.setItem(
      CHAVE_TEMA,
      novoTema
    )
  } catch {
    // A preferência permanece disponível
    // durante a sessão atual.
  }
}

export function alternarTema() {
  definirTema(
    modoEscuro.value
      ? 'light'
      : 'dark'
  )
}

function atualizarTemaSistema(evento) {
  sistemaEscuro.value = evento.matches
}

export function inicializarTema() {
  if (!consultaSistema) {
    return () => {}
  }

  sistemaEscuro.value = consultaSistema.matches

  consultaSistema.addEventListener(
    'change',
    atualizarTemaSistema
  )

  return () => {
    consultaSistema.removeEventListener(
      'change',
      atualizarTemaSistema
    )
  }
}