<script setup>
/** KPI 숫자 카드. 증감률(change)이 있으면 지난 기간 대비로 보여줘요. */
import { computed } from 'vue'
import AppIcon from './AppIcon.vue'

const props = defineProps({
  label: { type: String, required: true },
  value: { type: String, required: true },
  icon: { type: String, required: true },
  change: { type: Number, default: null },
  caption: { type: String, default: '' },
})

const changeClass = computed(() => {
  if (props.change === null) return ''
  return props.change >= 0 ? 'is-up' : 'is-down'
})

const changeText = computed(() => {
  if (props.change === null) return props.caption
  const sign = props.change > 0 ? '+' : ''
  return `${sign}${props.change}% 지난 기간 대비`
})
</script>

<template>
  <div class="card stat-card">
    <div class="stat-card__top">
      <span class="stat-card__label">{{ label }}</span>
      <span class="stat-card__icon"><AppIcon :name="icon" /></span>
    </div>
    <strong class="stat-card__value num">{{ value }}</strong>
    <span v-if="changeText" class="stat-card__change" :class="changeClass">{{ changeText }}</span>
  </div>
</template>
