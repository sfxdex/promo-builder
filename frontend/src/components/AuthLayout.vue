<script setup>
import AppIcon from './ui/AppIcon.vue'

/** 로그인, 회원가입 화면이 같이 쓰는 틀. 왼쪽은 서비스 소개, 오른쪽에 화면별 폼(slot)이 들어가요. */
const features = [
  { icon: 'layers', text: '섹션을 쌓아서 프로모션 페이지 만들기' },
  { icon: 'link', text: 'SNS 광고별 링크로 유입 경로 확인' },
  { icon: 'inbox', text: '신청자 정보를 안전하게 모아보기' },
]
</script>

<template>
  <div class="auth">
    <section class="auth__brand">
      <div class="auth__logo">
        <span class="sidebar__logo"><AppIcon name="logo" :size="18" /></span>
        Promo Builder
      </div>
      <h1 class="auth__headline">광고에서 신청까지,<br />한 페이지로 관리합니다</h1>
      <ul class="auth__features">
        <li v-for="feature in features" :key="feature.text">
          <AppIcon :name="feature.icon" />
          {{ feature.text }}
        </li>
      </ul>
    </section>

    <section class="auth__panel">
      <div class="auth__form">
        <slot />
      </div>
    </section>
  </div>
</template>

<style scoped>
.auth { display: grid; grid-template-columns: 1fr 1fr; min-height: 100vh; }
.auth__brand {
  display: flex;
  flex-direction: column;
  justify-content: center;
  gap: var(--space-8);
  padding: var(--space-10);
  background: var(--color-primary-500);
  color: var(--text-on-primary);
}
.auth__logo { display: flex; align-items: center; gap: var(--space-2); font-weight: var(--font-weight-bold); font-size: var(--font-size-lg); }
.auth__logo .sidebar__logo { background: var(--bg-surface); color: var(--color-primary-500); }
.auth__headline { color: var(--text-on-primary); font-size: var(--font-size-2xl); line-height: var(--line-height-tight); }
.auth__features { display: flex; flex-direction: column; gap: var(--space-3); margin: 0; padding: 0; list-style: none; color: var(--color-primary-100); }
.auth__features li { display: flex; align-items: center; gap: var(--space-3); }
.auth__panel { display: flex; align-items: center; justify-content: center; padding: var(--space-8); background: var(--bg-surface); }
.auth__form { width: 100%; max-width: 380px; }

@media (max-width: 760px) {
  .auth { grid-template-columns: 1fr; }
  .auth__brand { gap: var(--space-4); padding: var(--space-6); }
}
</style>
