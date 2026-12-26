<template>
  <svg
    xmlns="http://www.w3.org/2000/svg"
    :width="size"
    :height="size"
    viewBox="0 0 24 24"
    fill="none"
    stroke="currentColor"
    :stroke-width="strokeWidth"
    stroke-linecap="round"
    stroke-linejoin="round"
    aria-hidden="true"
    focusable="false"
  >
    <path
      v-for="(caminho, index) in caminhos"
      :key="index"
      :d="caminho"
    />
  </svg>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  name: {
    type: String,
    required: true
  },

  size: {
    type: [Number, String],
    default: 20
  },

  strokeWidth: {
    type: [Number, String],
    default: 1.8
  }
})

const icones = {
  dashboard: [
    'M3 3h7v7H3z',
    'M14 3h7v7h-7z',
    'M3 14h7v7H3z',
    'M14 14h7v7h-7z'
  ],

  users: [
    'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2',
    'M13 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0z',
    'M22 21v-2a4 4 0 0 0-3-3.87',
    'M16 3.13a4 4 0 0 1 0 7.75'
  ],

  paw: [
    'M8.5 6.5a2.5 3 0 1 1-5 0 2.5 3 0 0 1 5 0z',
    'M20.5 6.5a2.5 3 0 1 1-5 0 2.5 3 0 0 1 5 0z',
    'M13.5 4.5a2 2.5 0 1 1-4 0 2 2.5 0 0 1 4 0z',
    'M7 12c-2 2-4 4-3 6.5S9 21 12 19c3 2 7 2 8-0.5S19 14 17 12s-3-3-5-3-3 1-5 3z'
  ],

  calendar: [
    'M3 5h18v16H3z',
    'M16 3v4',
    'M8 3v4',
    'M3 10h18',
    'M8 15h2',
    'M14 15h2'
  ],

  clock: [
    'M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0z',
    'M12 6v6l4 2'
  ],

  clipboard: [
    'M9 4H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2h-3',
    'M9 2h6v5H9z',
    'M8 12h8',
    'M8 16h8'
  ],

  user: [
    'M20 21v-2a7 7 0 0 0-7-7h-2a7 7 0 0 0-7 7v2',
    'M16 6a4 4 0 1 1-8 0 4 4 0 0 1 8 0z'
  ],

  logout: [
    'M10 17l5-5-5-5',
    'M15 12H3',
    'M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4'
  ],

  menu: [
    'M4 6h16',
    'M4 12h16',
    'M4 18h16'
  ],

  close: [
    'M18 6 6 18',
    'M6 6l12 12'
  ],

  search: [
    'M17 10a7 7 0 1 1-14 0 7 7 0 0 1 14 0z',
    'M15 15l6 6'
  ],

  plus: [
    'M12 5v14',
    'M5 12h14'
  ],

  edit: [
    'M13 6l5 5',
    'M4 20l5-1 12-12-5-5L4 14z'
  ],

  trash: [
    'M3 6h18',
    'M9 6V3h6v3',
    'M5 6l1 15h12l1-15',
    'M10 10v7',
    'M14 10v7'
  ],

  chevronRight: [
    'M9 18l6-6-6-6'
  ],

  chevronDown: [
    'M6 9l6 6 6-6'
  ],

  chevronLeft: [
    'M15 18l-6-6 6-6'
  ],

  check: [
    'M5 12l4 4L19 6'
  ],

  sun: [
    'M16 12a4 4 0 1 1-8 0 4 4 0 0 1 8 0z',
    'M12 2v2',
    'M12 20v2',
    'M2 12h2',
    'M20 12h2',
    'M4.93 4.93l1.42 1.42',
    'M17.65 17.65l1.42 1.42',
    'M4.93 19.07l1.42-1.42',
    'M17.65 6.35l1.42-1.42'
  ],

  moon: [
    'M20.9 13.35A9 9 0 0 1 10.65 3.1 9 9 0 1 0 20.9 13.35z'
  ],

  bell: [
    'M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9',
    'M10 21h4'
  ],

  settings: [
    'M12 8a4 4 0 1 1 0 8 4 4 0 0 1 0-8z',
    'M10 2h4l1 3 3 1 3-1 2 4-2 2v2l2 2-2 4-3-1-3 1-1 3h-4l-1-3-3-1-3 1-2-4 2-2v-2L1 9l2-4 3 1 3-1z'
  ],

  alert: [
    'M12 3 2 21h20L12 3z',
    'M12 9v5',
    'M12 17v.1'
  ],

  info: [
    'M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0z',
    'M12 11v5',
    'M12 7v.1'
  ],

  camera: [
    'M3 7h4l2-3h6l2 3h4v14H3z',
    'M16 13a4 4 0 1 1-8 0 4 4 0 0 1 8 0z'
  ],

  heart: [
    'M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8L12 21l8.8-8.6a5.5 5.5 0 0 0 0-7.8z'
  ],

  globe: [
    'M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0z',
    'M2 12h20',
    'M12 2a15 15 0 0 1 0 20',
    'M12 2a15 15 0 0 0 0 20'
  ]
}

const caminhos = computed(() =>
  Object.hasOwn(icones, props.name)
    ? icones[props.name]
    : icones.info
)
</script>