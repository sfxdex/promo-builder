<script setup>
/** 모든 화면 맨 위의 제목 영역. 제목, 설명, 오른쪽 버튼(slot)을 같은 모양으로 맞춰요. */
import AppIcon from './AppIcon.vue'

defineProps({
  title: { type: String, required: true },
  description: { type: String, default: '' },
  back: { type: [String, Object], default: null },
  backLabel: { type: String, default: '목록으로' },
})
</script>

<template>
  <header class="page-header">
    <div>
      <RouterLink v-if="back" :to="back" class="page-header__back">
        <AppIcon name="back" :size="14" />
        {{ backLabel }}
      </RouterLink>
      <h1>{{ title }}</h1>
      <p v-if="description" class="page-header__description">{{ description }}</p>
    </div>
    <div v-if="$slots.default" class="page-header__actions">
      <slot />
    </div>
  </header>
</template>
