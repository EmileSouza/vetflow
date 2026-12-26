<template>
  <Transition name="overlay">
    <button
      v-if="isMobile && isSidebarOpen"
      type="button"
      class="sidebar-overlay"
      aria-label="Fechar menu ao tocar fora"
      data-cy="sidebar-overlay"
      @click="fecharComFoco"
    />
  </Transition>

  <aside
    id="professional-sidebar"
    data-cy="professional-sidebar"
    class="professional-sidebar"
    :class="isSidebarOpen ? 'is-open' : 'is-closed'"
    :aria-hidden="!isSidebarOpen"
    :inert="!isSidebarOpen"
  >
    <div class="sidebar-inner">

      <!-- Identidade visual -->
      <div class="sidebar-brand">

        <RouterLink
          to="/dashboard"
          class="brand-link"
          @click="closeOnMobile"
        >
          <div
            data-cy="sidebar-logo"
            class="brand-logo"
          >
            <VetFlowLogo class="h-full w-full" />
          </div>

          <div class="brand-content">
            <span class="brand-title">
              VetFlow
            </span>

            <span class="brand-subtitle">
              Área profissional
            </span>
          </div>
        </RouterLink>

        <button
          type="button"
          data-cy="sidebar-close"
          aria-label="Fechar menu"
          class="sidebar-close"
          @click="fecharComFoco"
        >
          <AppIcon name="close" :size="18" />
        </button>

      </div>

      <!-- Navegação -->
      <nav
        class="sidebar-nav"
        aria-label="Menu profissional"
      >
        <p class="nav-heading">
          Principal
        </p>

        <RouterLink
          v-for="item in menuPrincipal"
          :key="item.to"
          :to="item.to"
          class="nav-link"
          :class="{ 'nav-link-active': ativo(item) }"
          :aria-current="ativo(item) ? 'page' : undefined"
          @click="closeOnMobile"
        >
          <AppIcon
            :name="item.icone"
            :size="20"
            class="nav-icon"
          />

          <span>
            {{ item.label }}
          </span>

          <span
            v-if="ativo(item)"
            class="nav-active-indicator"
            aria-hidden="true"
          />
        </RouterLink>

        <p class="nav-heading nav-heading-account">
          Conta
        </p>

        <RouterLink
          v-for="item in menuConta"
          :key="item.to"
          :to="item.to"
          class="nav-link"
          :class="{ 'nav-link-active': ativo(item) }"
          :aria-current="ativo(item) ? 'page' : undefined"
          @click="closeOnMobile"
        >
          <AppIcon
            :name="item.icone"
            :size="20"
            class="nav-icon"
          />

          <span>
            {{ item.label }}
          </span>

          <span
            v-if="ativo(item)"
            class="nav-active-indicator"
            aria-hidden="true"
          />
        </RouterLink>
      </nav>

      <!-- Perfil profissional -->
      <div class="sidebar-footer">

        <RouterLink
          to="/meu-perfil"
          class="sidebar-profile"
          @click="closeOnMobile"
        >
          <AppAvatar
            class="profile-avatar"
            :name="nomeCompleto || 'V'"
            :src="auth.user?.foto_publica_url || ''"
            :size="40"
            type="person"
            shape="circle"
            data-cy="sidebar-profile-avatar"
          />

          <div class="profile-content">
            <p class="profile-name">
              {{ primeiroNome }}
            </p>

            <p class="profile-role">
              Veterinário
            </p>
          </div>

          <AppIcon
            name="chevronRight"
            :size="16"
            class="profile-chevron"
          />
        </RouterLink>

        <button
          type="button"
          class="sidebar-logout"
          @click="sair"
        >
          <AppIcon name="logout" :size="18" />
          <span>Sair</span>
        </button>

      </div>

    </div>
  </aside>
</template>

<script setup>
import AppAvatar from '../common/AppAvatar.vue'
import {
  computed,
  onMounted,
  onUnmounted
} from 'vue'

import {
  useRoute,
  useRouter
} from 'vue-router'

import { useAuthStore } from '../../stores/auth'

import {
  isMobile,
  isSidebarOpen,
  closeSidebar,
  closeOnMobile
} from '../../stores/professionalSidebar'

import VetFlowLogo from '../common/VetFlowLogo.vue'
import AppIcon from '../common/AppIcon.vue'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()

const menuPrincipal = [
  {
    label: 'Dashboard',
    icone: 'dashboard',
    to: '/dashboard'
  },
  {
    label: 'Tutores',
    icone: 'users',
    to: '/tutores'
  },
  {
    label: 'Pets',
    icone: 'paw',
    to: '/pets'
  },
  {
    label: 'Agenda',
    icone: 'calendar',
    to: '/agenda'
  },
  {
    label: 'Disponibilidade',
    icone: 'clock',
    to: '/disponibilidade'
  },
  {
    label: 'Prontuários',
    icone: 'clipboard',
    to: '/prontuarios'
  }
]

const menuConta = [
  {
    label: 'Meu Perfil',
    icone: 'user',
    to: '/meu-perfil'
  }
]

const nomeCompleto = computed(() =>
  String(auth.user?.nome || '').trim()
)

const primeiroNome = computed(() =>
  nomeCompleto.value.split(/\s+/)[0] || 'Profissional'
)



function ativo(item) {
  if (item.to === '/dashboard') {
    return route.path === '/dashboard'
  }

  return (
    route.path === item.to ||
    route.path.startsWith(`${item.to}/`)
  )
}

function fecharComFoco() {
  closeSidebar()

  document
    .querySelector('[data-cy="sidebar-toggle"]')
    ?.focus()
}

function aoPressionarTecla(evento) {
  if (
    evento.key === 'Escape' &&
    isMobile.value &&
    isSidebarOpen.value
  ) {
    fecharComFoco()
  }
}

onMounted(() => {
  window.addEventListener(
    'keydown',
    aoPressionarTecla
  )
})

onUnmounted(() => {
  window.removeEventListener(
    'keydown',
    aoPressionarTecla
  )
})

async function sair() {
  closeSidebar()

  auth.logout()

  await router.push('/login')
}
</script>

<style scoped>
/* ========================================
   VETFLOW ESMERALDA - MENU LATERAL
   ======================================== */

.professional-sidebar {
  position: sticky;
  top: 0;
  align-self: flex-start;

  flex-shrink: 0;

  width: var(--vf-sidebar-width);
  min-width: 0;
  min-height: 0;

  height: 100vh;
  height: 100dvh;

  overflow: hidden;

  background: var(--vf-sidebar-bg);
  color: var(--vf-sidebar-text);

  transition: width 250ms ease;
}

.professional-sidebar.is-closed {
  width: 0;
}

.sidebar-inner {
  display: flex;
  flex-direction: column;

  width: var(--vf-sidebar-width);
  height: 100%;

  overflow-x: hidden;
  overflow-y: auto;

  scrollbar-width: thin;
  scrollbar-color:
    var(--vf-sidebar-hover)
    transparent;
}

/* Identidade visual */

.sidebar-brand {
  display: flex;
  align-items: center;
  gap: 5px;

  flex-shrink: 0;

  min-height: 80px;

  padding: 16px 12px;

  border-bottom: 1px solid
    var(--vf-sidebar-border);
}

.brand-link {
  display: flex;
  align-items: center;
  gap: 10px;

  flex: 1;
  min-width: 0;

  text-decoration: none;
}

.brand-logo {
  display: flex;
  align-items: center;
  justify-content: center;

  flex-shrink: 0;

  width: 40px;
  height: 40px;

  padding: 3px;
  overflow: hidden;

  background: #ffffff;

  border-radius: 12px;
}

.brand-content {
  display: flex;
  flex-direction: column;

  min-width: 0;
}

.brand-title {
  color: var(--vf-sidebar-title);

  font-size: 21px;
  font-weight: 700;
  line-height: 1.2;

  letter-spacing: -0.7px;
}

.brand-subtitle {
  margin-top: 3px;

  color: #a7f3d0;

  font-size: 10px;
  font-weight: 400;

  white-space: nowrap;
}

.sidebar-close {
  display: flex;
  align-items: center;
  justify-content: center;

  flex-shrink: 0;

  width: 30px;
  height: 30px;

  color: var(--vf-sidebar-text);

  border: 0;
  border-radius: 8px;

  transition:
    background-color var(--vf-transition),
    color var(--vf-transition);
}

.sidebar-close:hover {
  color: #ffffff;
  background: var(--vf-sidebar-hover);
}

/* Navegação */

.sidebar-nav {
  flex: 1;

  padding: 24px 12px;
}

.nav-heading {
  margin: 0 0 10px 12px;

  color: #a7f3d0;

  font-size: 10px;
  font-weight: 600;

  text-transform: uppercase;
  letter-spacing: 1.2px;
}

.nav-heading-account {
  margin-top: 30px;
}

.nav-link {
  position: relative;

  display: flex;
  align-items: center;
  gap: 12px;

  min-height: 46px;

  margin-bottom: 5px;
  padding: 11px 12px;

  color: var(--vf-sidebar-text);

  font-size: 13px;
  font-weight: 500;

  text-decoration: none;

  border-radius: 9px;

  transition:
    background-color var(--vf-transition),
    color var(--vf-transition);
}

.nav-link:hover {
  background: var(--vf-sidebar-hover);
  color: #ffffff;
}

.nav-link-active {
  background: var(--vf-sidebar-active);
  color: #ffffff;

  font-weight: 600;
}

.nav-icon {
  flex-shrink: 0;
}

.nav-active-indicator {
  position: absolute;

  top: 11px;
  right: 0;
  bottom: 11px;

  width: 3px;

  background: #a7f3d0;

  border-radius: 3px 0 0 3px;
}

/* Área profissional */

.sidebar-footer {
  flex-shrink: 0;

  padding: 14px 12px 18px;

  border-top: 1px solid
    var(--vf-sidebar-border);
}

.sidebar-profile {
  display: flex;
  align-items: center;
  gap: 10px;

  padding: 10px 6px;
  margin-bottom: 12px;

  text-decoration: none;

  border-radius: 10px;

  transition:
    background-color var(--vf-transition);
}

.sidebar-profile:hover {
  background: var(--vf-sidebar-hover);
}

.profile-avatar {
  display: flex;
  align-items: center;
  justify-content: center;

  flex-shrink: 0;

  width: 40px;
  height: 40px;

  color: #ffffff;
  background: var(--vf-sidebar-active);

  font-size: 14px;
  font-weight: 600;

  border: 1px solid
    var(--vf-sidebar-border);

  border-radius: 50%;
}

.profile-content {
  flex: 1;
  min-width: 0;
}

.profile-name {
  overflow: hidden;

  color: #ffffff;

  font-size: 13px;
  font-weight: 600;

  text-overflow: ellipsis;
  white-space: nowrap;
}

.profile-role {
  margin-top: 3px;

  color: #a7f3d0;
  font-size: 11px;
}

.profile-chevron {
  flex-shrink: 0;
  color: #a7f3d0;
}

.sidebar-logout {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 9px;

  width: 100%;
  min-height: 42px;

  color: var(--vf-sidebar-text);

  font-size: 13px;
  font-weight: 500;

  border: 1px solid
    var(--vf-sidebar-border);

  border-radius: 9px;

  transition:
    background-color var(--vf-transition),
    color var(--vf-transition);
}

.sidebar-logout:hover {
  color: #ffffff;

  background: rgba(255, 255, 255, 0.10);
}

/* Acessibilidade */

.brand-link:focus-visible,
.nav-link:focus-visible,
.sidebar-close:focus-visible,
.sidebar-profile:focus-visible,
.sidebar-logout:focus-visible {
  outline: 2px solid #a7f3d0;
  outline-offset: 2px;
}

/* Overlay mobile */

.sidebar-overlay {
  display: none;
}

/* ========================================
   RESPONSIVIDADE
   ======================================== */

@media (max-width: 767px) {
  .professional-sidebar {
    position: fixed;

    top: 0;
    bottom: 0;
    left: 0;

    z-index: 60;

    width: var(--vf-sidebar-width);

    height: 100vh;
    height: 100dvh;

    transform: translateX(-100%);

    transition: transform 250ms ease;
  }

  .professional-sidebar.is-open,
  .professional-sidebar.is-closed {
    width: var(--vf-sidebar-width);
  }

  .professional-sidebar.is-open {
    transform: translateX(0);

    box-shadow:
      8px 0 30px rgba(15, 23, 42, 0.20);
  }

  .professional-sidebar.is-closed {
    box-shadow: none;
  }

.sidebar-overlay {
  display: block;
  position: fixed;

  top: 0;
  right: 0;
  bottom: 0;
  left: var(--vf-sidebar-width);

  z-index: 50;

  width: auto;
  height: auto;

  border: 0;

  background: rgba(15, 23, 42, 0.50);

  cursor: pointer;
}
}

/* Animação do overlay */

.overlay-enter-active,
.overlay-leave-active {
  transition: opacity 250ms ease;
}

.overlay-enter-from,
.overlay-leave-to {
  opacity: 0;
}

@media (prefers-reduced-motion: reduce) {
  .professional-sidebar,
  .overlay-enter-active,
  .overlay-leave-active,
  .nav-link,
  .sidebar-close,
  .sidebar-profile,
  .sidebar-logout {
    transition: none;
  }
}
</style>