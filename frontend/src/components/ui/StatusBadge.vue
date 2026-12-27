<script setup>
/** 페이지 상태 배지. 상태 이름과 색은 여기서만 정해요. */
defineProps({
  status: { type: String, required: true },
})

const labels = { published: '발행됨', draft: '초안' }
const variants = { published: 'badge--success', draft: 'badge--neutral' }
</script>

<template>
  <span class="badge" :class="variants[status] || 'badge--neutral'">{{ labels[status] || status }}</span>
</template>
