<template>
  <header
    class="professional-header"
    data-cy="professional-header"
  >
    <div class="header-content">

      <!-- Navegação e identificação da página -->
      <div class="header-leading">

        <button
          type="button"
          data-cy="sidebar-toggle"
          aria-controls="professional-sidebar"
          :aria-expanded="isSidebarOpen"
          :aria-label="isSidebarOpen ? 'Fechar menu' : 'Abrir menu'"
          class="header-icon-button"
          @click="toggleSidebar"
        >
          <AppIcon
            name="menu"
            :size="21"
          />
        </button>

        <div class="header-page">

          <p class="header-context">
            VetFlow / Área profissional
          </p>

          <h1 class="header-title">
            {{ title }}
          </h1>

        </div>
      <AppThemeToggle />
      </div>

      <!-- Ações da página -->
      <div class="header-actions">

        <button
          v-if="actionLabel"
          type="button"
          data-cy="header-primary-action" class="header-primary-button"
          @click="handleAction"
        >
          <AppIcon
            v-if="acaoAdicao"
            name="plus"
            :size="18"
          />

          <span>
            {{ textoAcao }}
          </span>
        </button>

      </div>

    </div>
  </header>
</template>

<script setup>
import { computed } from 'vue'

import { useRouter } from 'vue-router'

import AppIcon from '../common/AppIcon.vue'
import AppThemeToggle from '../common/AppThemeToggle.vue'

import {
  isSidebarOpen,
  toggleSidebar
} from '../../stores/professionalSidebar'

const props = defineProps({
  title: {
    type: String,
    default: 'Dashboard'
  },

  actionLabel: {
    type: String,
    default: ''
  },

  actionRoute: {
    type: String,
    default: ''
  }
})

const router = useRouter()

const acaoAdicao = computed(() =>
  props.actionLabel.trim().startsWith('+')
)

const textoAcao = computed(() =>
  props.actionLabel
    .trim()
    .replace(/^\+\s*/, '')
)

function handleAction() {
  if (props.actionRoute) {
    router.push(props.actionRoute)
  }
}
</script>

<style scoped>
/* ========================================
   VETFLOW ESMERALDA
   CABECALHO PROFISSIONAL
   ======================================== */

.professional-header {
  position: sticky;
  top: 0;

  z-index: 30;

  min-width: 0;

  background: var(--vf-surface);

  border-bottom: 1px solid
    var(--vf-border);

  box-shadow: var(--vf-shadow-sm);
}

.header-content {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;

  gap: 16px;

  min-height: 80px;

  padding: 14px 24px;
}

/* Navegação */

.header-leading {
  display: flex;
  align-items: center;

  flex: 1;

  min-width: 0;

  gap: 14px;
}

.header-icon-button {
  display: flex;
  align-items: center;
  justify-content: center;

  flex-shrink: 0;

  width: 42px;
  height: 42px;

  color: var(--vf-text-secondary);

  background: var(--vf-surface);

  border: 1px solid
    var(--vf-border);

  border-radius: var(--vf-radius-sm);

  transition:
    background-color var(--vf-transition),
    color var(--vf-transition),
    border-color var(--vf-transition);
}

.header-icon-button:hover {
  color: var(--vf-primary);

  background: var(--vf-primary-light);

  border-color: var(--vf-focus);
}

/* Identificação da página */

.header-page {
  flex: 1;

  min-width: 0;
}

.header-context {
  margin-bottom: 3px;

  color: var(--vf-text-muted);

  font-size: 11px;
  font-weight: 500;

  line-height: 1.4;
}

.header-title {
  color: var(--vf-text);

  font-size: 22px;
  font-weight: 700;

  letter-spacing: -0.6px;

  line-height: 1.3;

  overflow-wrap: anywhere;
}

/* Ações */

.header-actions {
  display: flex;
  align-items: center;
  justify-content: flex-end;

  gap: 10px;

  flex-shrink: 0;
}

.header-actions:empty {
  display: none;
}

.header-primary-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;

  gap: 8px;

  min-height: 42px;

  padding: 10px 17px;

  color: #ffffff;

  background: var(--vf-primary);

  font-size: 13px;
  font-weight: 600;

  border: 1px solid transparent;

  border-radius: var(--vf-radius-sm);

  box-shadow: var(--vf-shadow-sm);

  transition:
    background-color var(--vf-transition),
    box-shadow var(--vf-transition);
}

.header-primary-button:hover {
  background: var(--vf-primary-hover);

  box-shadow: var(--vf-shadow-md);
}

.header-primary-button svg {
  flex-shrink: 0;
}

/* Acessibilidade */

.header-icon-button:focus-visible,
.header-primary-button:focus-visible {
  outline: 2px solid var(--vf-focus);

  outline-offset: 3px;
}

/* ========================================
   RESPONSIVIDADE
   ======================================== */

@media (max-width: 767px) {
  .header-content {
    min-height: 70px;

    padding: 12px 16px;

    gap: 12px;
  }

  .header-leading {
    gap: 10px;
  }

  .header-context {
    font-size: 10px;
  }

  .header-title {
    font-size: 19px;
  }

  .header-icon-button {
    width: 40px;
    height: 40px;
  }

  .header-primary-button {
    font-size: 12px;

    padding: 10px 12px;
  }
}

@media (max-width: 480px) {
  .header-leading {
    flex-basis: 100%;
  }

  .header-actions {
    width: 100%;
  }

  .header-primary-button {
    width: 100%;
  }
}

@media (prefers-reduced-motion: reduce) {
  .header-icon-button,
  .header-primary-button {
    transition: none;
  }
}
</style>