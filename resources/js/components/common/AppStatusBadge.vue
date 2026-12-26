<template>
  <span
    class="vf-status"
    :class="`vf-status--${configuracao.tipo}`"
  >
    <span
      class="status-dot"
      aria-hidden="true"
    />

    {{ configuracao.label }}
  </span>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  status: {
    type: String,
    default: ''
  }
})

const configuracoes = {
  confirmado: {
    label: 'Confirmado',
    tipo: 'success'
  },

  pendente: {
    label: 'Pendente',
    tipo: 'warning'
  },

  concluido: {
    label: 'Concluído',
    tipo: 'info'
  },

  cancelado: {
    label: 'Cancelado',
    tipo: 'danger'
  },

  finalizado: {
    label: 'Finalizado',
    tipo: 'success'
  },

  ativo: {
    label: 'Ativo',
    tipo: 'success'
  },

  inativo: {
    label: 'Inativo',
    tipo: 'neutral'
  },

  programado: {
    label: 'Programado',
    tipo: 'warning'
  },

  encerrado: {
    label: 'Encerrado',
    tipo: 'neutral'
  }
}

const statusNormalizado = computed(() =>
  String(props.status || '')
    .trim()
    .toLowerCase()
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
)

const configuracao = computed(() => {
  const chave = statusNormalizado.value

  if (Object.hasOwn(configuracoes, chave)) {
    return configuracoes[chave]
  }

  return {
    label: String(props.status || '').trim() ||
      'Não informado',

    tipo: 'neutral'
  }
})
</script>

<style scoped>
.vf-status {
  display: inline-flex;
  align-items: center;

  gap: 6px;

  max-width: 100%;

  padding: 5px 10px;

  font-size: 11px;
  font-weight: 600;
  line-height: 1.4;

  border-radius: var(--vf-radius-full);

  overflow-wrap: anywhere;
}

.status-dot {
  flex-shrink: 0;

  width: 6px;
  height: 6px;

  background: currentColor;

  border-radius: 50%;
}

.vf-status--success {
  color: var(--vf-success);

  background: var(--vf-success-bg);
}

.vf-status--warning {
  color: var(--vf-warning);

  background: var(--vf-warning-bg);
}

.vf-status--info {
  color: var(--vf-info);

  background: var(--vf-info-bg);
}

.vf-status--danger {
  color: var(--vf-danger);

  background: var(--vf-danger-bg);
}

.vf-status--neutral {
  color: var(--vf-text-secondary);

  background: var(--vf-surface-soft);
}
</style>