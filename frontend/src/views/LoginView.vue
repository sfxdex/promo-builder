<script setup>
import { computed, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { auth, login, startTrial } from '../auth'
import { errorMessage, validationErrors } from '../api'
import AuthLayout from '../components/AuthLayout.vue'

const router = useRouter()
const route = useRoute()
const email = ref('')
const password = ref('')
const error = ref('')
const loading = ref(false)

// 체험판 모드에서는 관리자 로그인 폼을 접어 두고, 링크를 누르거나 ?admin=1 로 들어오면 펼쳐요.
const adminOpen = ref(route.query.admin === '1')
const showLoginForm = computed(() => !auth.trial.enabled || adminOpen.value)

const trialLoading = ref(false)
const trialError = ref('')

async function onStartTrial() {
  trialError.value = ''
  trialLoading.value = true

  try {
    await startTrial()
    router.push({ name: 'dashboard' })
  } catch (e) {
    trialError.value = errorMessage(e)
  } finally {
    trialLoading.value = false
  }
}

async function onSubmit() {
  error.value = ''
  loading.value = true

  try {
    await login(email.value, password.value)
    router.push({ name: 'dashboard' })
  } catch (e) {
    const errors = validationErrors(e)
    error.value = errors.email?.[0] || errors.password?.[0] || errorMessage(e)
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <AuthLayout>
    <section v-if="auth.trial.enabled" class="auth-trial">
      <h2 class="auth-title">체험판으로 바로 써 보기</h2>
      <p class="text-muted auth-subtitle">회원가입 없이 페이지를 만들고 발행해 볼 수 있습니다. {{ auth.trial.notice }}</p>
      <p v-if="trialError" class="field__error auth-error" role="alert">{{ trialError }}</p>
      <button type="button" class="btn btn--primary btn--block" :disabled="trialLoading" @click="onStartTrial">
        {{ trialLoading ? '체험판 준비 중...' : auth.trial.resumable ? '체험판 이어서 하기' : '체험판 사용하기' }}
      </button>
    </section>

    <form v-if="showLoginForm" :class="{ 'auth-admin': auth.trial.enabled }" @submit.prevent="onSubmit">
      <h2 class="auth-title">{{ auth.trial.enabled ? '관리자 로그인' : '로그인' }}</h2>
      <p class="text-muted auth-subtitle">{{ auth.trial.enabled ? '관리자 계정으로 로그인해 주세요.' : '가입한 이메일로 로그인해 주세요.' }}</p>

      <label class="field">
        <span class="field__label">이메일</span>
        <input v-model="email" type="email" class="input" autocomplete="username" placeholder="you@example.com" required />
      </label>
      <label class="field">
        <span class="field__label">비밀번호</span>
        <input v-model="password" type="password" class="input" autocomplete="current-password" required />
      </label>

      <p v-if="error" class="field__error auth-error" role="alert">{{ error }}</p>

      <button class="btn btn--block" :class="auth.trial.enabled ? 'btn--secondary' : 'btn--primary'" :disabled="loading">
        {{ loading ? '로그인 중...' : '로그인' }}
      </button>

      <p v-if="!auth.trial.enabled" class="auth-forgot text-sm">
        <RouterLink :to="{ name: 'forgot-password' }">비밀번호 찾기</RouterLink>
      </p>

      <p v-if="!auth.trial.enabled" class="auth-switch text-sm text-muted">
        계정이 없으시면 <RouterLink :to="{ name: 'register' }">회원가입</RouterLink>을 진행해 주세요.
      </p>
    </form>

    <p v-else class="auth-admin-toggle text-sm">
      <button type="button" class="link-button" @click="adminOpen = true">관리자 로그인</button>
    </p>
  </AuthLayout>
</template>
