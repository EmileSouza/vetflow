<template>
  <button
    type="button"
    data-cy="theme-toggle"
    class="theme-toggle"
    :aria-pressed="modoEscuro"
    aria-label="Modo escuro"
    :title="modoEscuro
      ? 'Ativar modo claro'
      : 'Ativar modo escuro'"
    @click="alternarTema"
  >
    <AppIcon
      :name="modoEscuro ? 'sun' : 'moon'"
      :size="21"
    />
  </button>
</template>

<script setup>
import AppIcon from './AppIcon.vue'

import {
  modoEscuro,
  alternarTema
} from '../../stores/theme'
</script>

<style scoped>
.theme-toggle {
  display: inline-flex;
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

.theme-toggle:hover {
  color: var(--vf-text);

  background: var(--vf-primary-light);

  border-color: var(--vf-focus);
}

.theme-toggle:focus-visible {
  outline: 2px solid var(--vf-focus);
  outline-offset: 3px;
}

@media (max-width: 767px) {
  .theme-toggle {
    width: 40px;
    height: 40px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .theme-toggle {
    transition: none;
  }
}
</style>