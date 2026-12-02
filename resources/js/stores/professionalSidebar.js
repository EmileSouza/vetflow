import { ref } from 'vue'

const consultaMobile =
  typeof window !== 'undefined'
    ? window.matchMedia('(max-width: 767px)')
    : null

export const isMobile = ref(
  consultaMobile?.matches ?? false
)

export const isSidebarOpen = ref(!isMobile.value)

export function toggleSidebar() {
  isSidebarOpen.value = !isSidebarOpen.value
}

export function closeSidebar() {
  isSidebarOpen.value = false
}

export function closeOnMobile() {
  if (isMobile.value) {
    closeSidebar()
  }
}

// Ao alternar entre celular e desktop,
// aplicar o comportamento adequado.
if (consultaMobile) {
  consultaMobile.addEventListener('change', (evento) => {
    isMobile.value = evento.matches
    isSidebarOpen.value = !evento.matches
  })
}
