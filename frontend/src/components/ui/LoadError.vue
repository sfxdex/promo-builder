<script setup>
/** 화면을 불러오지 못했을 때(권한 없음, 없는 페이지 등). 서버 문구와 함께 목록으로 돌아갈 길을 보여줘요. */
import EmptyState from './EmptyState.vue'

defineProps({ message: { type: String, required: true } })
</script>

<template>
  <div class="content">
    <EmptyState icon="alert" :title="message">
      <RouterLink :to="{ name: 'pages' }" class="btn btn--secondary">페이지 목록으로</RouterLink>
    </EmptyState>
  </div>
</template>
