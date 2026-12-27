<script setup>
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { auth, logout } from './auth'
import AppIcon from './components/ui/AppIcon.vue'
import ToastHost from './components/ui/ToastHost.vue'
import TrialTimer from './components/TrialTimer.vue'
import { toast } from './toast'
import { MESSAGES } from './messages'

const route = useRoute()
const router = useRouter()

// 로그인 화면은 사이드바 없이 전체 화면으로
const showShell = computed(() => auth.user && !route.meta.guest)

const menu = [
  { label: '대시보드', icon: 'dashboard', to: { name: 'dashboard' }, routes: ['dashboard'] },
  { label: '프로모션 페이지', icon: 'pages', to: { name: 'pages' }, routes: ['pages', 'page-edit', 'applications', 'stats'] },
]

// ---------- LNB 접기 / 펴기 ----------
// 접은 상태는 브라우저(localStorage)에 저장해서 새로고침해도 유지돼요.
const COLLAPSE_KEY = 'pb_sidebar_collapsed'

function readCollapsed() {
  try {
    return localStorage.getItem(COLLAPSE_KEY) === '1'
  } catch {
    return false // 사생활 보호 모드 등에서 저장소가 막혀 있어도 에러 없이
  }
}

const collapsed = ref(readCollapsed())

watch(collapsed, (value) => {
  try {
    localStorage.setItem(COLLAPSE_KEY, value ? '1' : '0')
  } catch {
    // 저장 못 해도 지금 화면에서는 동작해요
  }
})

function toggleSidebar() {
  collapsed.value = !collapsed.value
}

async function onLogout() {
  await logout()
  router.push({ name: 'login' })
}

// 체험판 시간이 끝나면 서버에서도 지워지니 로그인 화면으로 보내요.
function onTrialEnd() {
  auth.user = null
  toast.error(MESSAGES.TRIAL_ENDED)
  router.push({ name: 'login' })
}
</script>

<template>
  <div v-if="showShell" class="shell" :class="{ 'is-collapsed': collapsed }">
    <aside id="lnb" class="sidebar" :class="{ 'is-collapsed': collapsed }">
      <div class="sidebar__brand">
        <span class="sidebar__logo"><AppIcon name="logo" :size="18" /></span>
        <span class="sidebar__name">Promo Builder</span>
        <button
          type="button"
          class="icon-btn sidebar__toggle"
          :title="collapsed ? '메뉴 펴기' : '메뉴 접기'"
          :aria-label="collapsed ? '메뉴 펴기' : '메뉴 접기'"
          :aria-expanded="String(!collapsed)"
          aria-controls="lnb"
          @click="toggleSidebar"
        >
          <AppIcon :name="collapsed ? 'panel-open' : 'panel-close'" />
        </button>
      </div>

      <p class="sidebar__section">메뉴</p>
      <nav class="sidebar__nav">
        <RouterLink
          v-for="item in menu"
          :key="item.label"
          :to="item.to"
          class="sidebar__link"
          :class="{ 'is-active': item.routes.includes(route.name) }"
          :title="collapsed ? item.label : null"
        >
          <AppIcon :name="item.icon" />
          <span>{{ item.label }}</span>
        </RouterLink>
      </nav>

      <div class="sidebar__footer">
        <TrialTimer v-if="auth.user.is_trial" class="sidebar__user" :expires-at="auth.user.trial_expires_at" @end="onTrialEnd" />
        <RouterLink v-else :to="{ name: 'account' }" class="sidebar__user" title="내 정보">
          <p class="text-strong text-sm truncate">{{ auth.user.nickname }}</p>
          <p class="text-muted text-xs truncate">{{ auth.user.email }}</p>
        </RouterLink>
        <button class="btn btn--ghost btn--sm sidebar__logout" :title="collapsed ? '로그아웃' : null" @click="onLogout">
          <AppIcon name="logout" :size="16" />
          <span class="sidebar__logout-text">로그아웃</span>
        </button>
      </div>
    </aside>

    <main class="shell__main">
      <RouterView />
    </main>
  </div>

  <!-- 로그아웃 직후처럼 로그인이 풀린 채 관리자 화면에 잠깐 머물 때는 아무것도 그리지 않아요. (화면이 다시 열리며 API 401 이 나는 것을 막아요) -->
  <RouterView v-else-if="route.meta.guest" />
  <ToastHost />
</template>
