<template>
  <button
    :type="type"
    class="vf-button"
    :class="[
      `vf-button--${variant}`,
      `vf-button--${size}`,
      {
        'vf-button--block': block
      }
    ]"
    :disabled="disabled || loading"
    :aria-busy="loading"
  >
    <span
      v-if="loading"
      class="button-spinner"
      aria-hidden="true"
    />

    <AppIcon
      v-else-if="icon"
      :name="icon"
      :size="18"
      class="button-icon"
    />

    <span v-if="loading">
      {{ loadingLabel }}
    </span>

    <slot v-else>
      {{ label }}
    </slot>
  </button>
</template>

<script setup>
import AppIcon from './AppIcon.vue'

defineProps({
  type: {
    type: String,
    default: 'button'
  },

  variant: {
    type: String,
    default: 'primary',
    validator: (valor) =>
      [
        'primary',
        'secondary',
        'danger',
        'ghost'
      ].includes(valor)
  },

  size: {
    type: String,
    default: 'md',
    validator: (valor) =>
      ['sm', 'md', 'lg'].includes(valor)
  },

  label: {
    type: String,
    default: ''
  },

  icon: {
    type: String,
    default: ''
  },

  loading: {
    type: Boolean,
    default: false
  },

  loadingLabel: {
    type: String,
    default: 'Aguarde...'
  },

  disabled: {
    type: Boolean,
    default: false
  },

  block: {
    type: Boolean,
    default: false
  }
})
</script>

<style scoped>
.vf-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;

  gap: 8px;

  min-width: 0;

  border: 1px solid transparent;

  border-radius: var(--vf-radius-sm);

  font-weight: 600;
  line-height: 1.4;

  cursor: pointer;

  transition:
    background-color var(--vf-transition),
    color var(--vf-transition),
    border-color var(--vf-transition),
    box-shadow var(--vf-transition);
}

.vf-button--sm {
  min-height: 34px;
  padding: 7px 11px;
  font-size: 12px;
}

.vf-button--md {
  min-height: 42px;
  padding: 10px 16px;
  font-size: 13px;
}

.vf-button--lg {
  min-height: 48px;
  padding: 13px 20px;
  font-size: 14px;
}

.vf-button--block {
  width: 100%;
}

/* Primario */

.vf-button--primary {
  color: #ffffff;

  background: var(--vf-primary);

  box-shadow: var(--vf-shadow-sm);
}

.vf-button--primary:hover:not(:disabled) {
  background: var(--vf-primary-hover);
}

/* Secundario */

.vf-button--secondary {
  color: var(--vf-text-secondary);

  background: var(--vf-surface);

  border-color: var(--vf-border);
}

.vf-button--secondary:hover:not(:disabled) {
  background: var(--vf-surface-soft);
}

/* Exclusao */

.vf-button--danger {
  color: var(--vf-danger);

  background: var(--vf-danger-bg);
}

.vf-button--danger:hover:not(:disabled) {
  border-color: var(--vf-danger);
}

/* Discreto */

.vf-button--ghost {
  color: var(--vf-success);
  background: transparent;
}

.vf-button--ghost:hover:not(:disabled) {
  background: var(--vf-primary-light);
}

/* Botao indisponivel */

.vf-button:disabled {
  opacity: 0.55;

  cursor: not-allowed;

  box-shadow: none;
}

.vf-button:focus-visible {
  outline: 2px solid var(--vf-focus);

  outline-offset: 3px;
}

.button-icon {
  flex-shrink: 0;
}

/* Indicador de carregamento */

.button-spinner {
  flex-shrink: 0;

  width: 17px;
  height: 17px;

  border: 2px solid currentColor;
  border-right-color: transparent;

  border-radius: 50%;

  animation: button-spin 650ms linear infinite;
}

@keyframes button-spin {
  to {
    transform: rotate(360deg);
  }
}

@media (prefers-reduced-motion: reduce) {
  .vf-button {
    transition: none;
  }

  .button-spinner {
    animation: none;
  }
}
</style>