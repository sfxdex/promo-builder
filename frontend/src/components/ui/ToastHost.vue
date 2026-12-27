<script setup>
import { toasts } from '../../toast'
import AppIcon from './AppIcon.vue'
</script>

<template>
  <div class="toast-host" aria-live="polite">
    <div v-for="item in toasts" :key="item.id" class="toast" :class="`toast--${item.type}`" role="status">
      <span class="toast__icon"><AppIcon :name="item.type === 'success' ? 'check' : 'alert'" :size="16" /></span>
      {{ item.message }}
    </div>
  </div>
</template>
