<template>
  <div
    class="vf-card"
    :class="[
      `vf-card--${padding}`,
      {
        'vf-card--shadow': shadow
      }
    ]"
  >
    <div
      v-if="$slots.header || title"
      class="card-header"
    >
      <slot name="header">
        <h2 class="card-title">
          {{ title }}
        </h2>
      </slot>
    </div>

    <slot />

    <div
      v-if="$slots.footer"
      class="card-footer"
    >
      <slot name="footer" />
    </div>
  </div>
</template>

<script setup>
defineProps({
  title: {
    type: String,
    default: ''
  },

  padding: {
    type: String,
    default: 'md',
    validator: (valor) =>
      ['none', 'sm', 'md', 'lg'].includes(valor)
  },

  shadow: {
    type: Boolean,
    default: true
  }
})
</script>

<style scoped>
.vf-card {
  min-width: 0;

  color: var(--vf-text);

  background: var(--vf-surface);

  border: 1px solid var(--vf-border);

  border-radius: var(--vf-radius-lg);
}

.vf-card--shadow {
  box-shadow: var(--vf-shadow-sm);
}

.vf-card--none {
  padding: 0;
}

.vf-card--sm {
  padding: 12px;
}

.vf-card--md {
  padding: 20px;
}

.vf-card--lg {
  padding: 28px;
}

.card-header {
  display: flex;
  align-items: center;
  justify-content: space-between;

  flex-wrap: wrap;

  gap: 12px;

  margin-bottom: 18px;
}

.card-title {
  color: var(--vf-text);

  font-size: 16px;
  font-weight: 600;

  letter-spacing: -0.3px;
}

.card-footer {
  margin-top: 18px;
  padding-top: 16px;

  border-top: 1px solid var(--vf-border);
}

@media (max-width: 767px) {
  .vf-card--md {
    padding: 16px;
  }

  .vf-card--lg {
    padding: 20px;
  }
}
</style>