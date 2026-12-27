<script setup>
import { computed, onBeforeUnmount, reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import api, { errorMessage, getCsrfCookie, validationErrors } from '../api'
import { toast } from '../toast'
import AuthLayout from '../components/AuthLayout.vue'

/** 비밀번호 찾기 2단계: 이메일 → 코드와 새 비밀번호. 바꾸면 로그인 화면으로 가요. (docs/policies/03-password.md) */
const router = useRouter()
const step = ref('email')
const loading = ref(false)
const errors = ref({})
const formError = ref('')
const email = ref('')
const form = reactive({ code: '', password: '', password_confirmation: '' })

const expiresLeft = ref(0)
const resendLeft = ref(0)
let timer = null

function startTimers({ expires_in: expiresIn, resend_after: resendAfter }) {
  expiresLeft.value = expiresIn
  resendLeft.value = resendAfter
  clearInterval(timer)
  timer = setInterval(() => {
    if (expiresLeft.value > 0) expiresLeft.value--
    if (resendLeft.value > 0) resendLeft.value--
  }, 1000)
}

onBeforeUnmount(() => clearInterval(timer))

const expiresText = computed(() => `${Math.floor(expiresLeft.value / 60)}:${String(expiresLeft.value % 60).padStart(2, '0')}`)

function showErrors(e, fields) {
  const fieldErrors = validationErrors(e)
  errors.value = fieldErrors
  formError.value = fields.some((field) => fieldErrors[field]) ? '' : errorMessage(e)
}

async function requestCode() {
  errors.value = {}
  formError.value = ''
  loading.value = true

  try {
    await getCsrfCookie()
    const { data, message } = await api.post('/auth/password/forgot', { email: email.value })
    toast.success(message)
    step.value = 'reset'
    startTimers(data)
  } catch (e) {
    showErrors(e, ['email'])
  } finally {
    loading.value = false
  }
}

async function onReset() {
  errors.value = {}
  formError.value = ''
  loading.value = true

  try {
    const { message } = await api.post('/auth/password/reset', { email: email.value, ...form })
    clearInterval(timer)
    toast.success(message)
    router.push({ name: 'login' })
  } catch (e) {
    showErrors(e, Object.keys(form))
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <AuthLayout>
    <form v-if="step === 'email'" novalidate @submit.prevent="requestCode">
      <h2 class="auth-title">비밀번호 찾기</h2>
      <p class="text-muted auth-subtitle">가입하신 이메일로 인증 코드를 보내 드립니다.</p>

      <label class="field">
        <span class="field__label">이메일</span>
        <input v-model="email" type="email" class="input" :class="{ 'is-invalid': errors.email }" autocomplete="username" placeholder="you@example.com" />
        <span v-if="errors.email" class="field__error">{{ errors.email[0] }}</span>
      </label>

      <p v-if="formError" class="field__error auth-error" role="alert">{{ formError }}</p>

      <button class="btn btn--primary btn--block" :disabled="loading">
        {{ loading ? '보내는 중...' : '인증 코드 받기' }}
      </button>

      <p class="auth-switch text-sm text-muted">
        비밀번호가 생각나셨다면 <RouterLink :to="{ name: 'login' }">로그인</RouterLink>해 주세요.
      </p>
    </form>

    <form v-else novalidate @submit.prevent="onReset">
      <h2 class="auth-title">새 비밀번호 설정</h2>
      <p class="text-muted auth-subtitle">
        <strong class="text-strong">{{ email }}</strong> 로 보내 드린 코드와 새 비밀번호를 입력해 주세요.
      </p>

      <label class="field">
        <span class="field__label">인증 코드</span>
        <input v-model="form.code" class="input code-input" :class="{ 'is-invalid': errors.code }" maxlength="20" autocomplete="one-time-code" autocapitalize="off" spellcheck="false" />
        <span v-if="errors.code" class="field__error">{{ errors.code[0] }}</span>
        <span v-else-if="expiresLeft > 0" class="field__hint">대소문자까지 정확히 입력해 주세요. 남은 시간 {{ expiresText }}</span>
        <span v-else class="field__error">입력 시간이 지났습니다. 코드를 다시 받아 주세요.</span>
      </label>
      <label class="field">
        <span class="field__label">새 비밀번호</span>
        <input v-model="form.password" type="password" class="input" :class="{ 'is-invalid': errors.password }" autocomplete="new-password" />
        <span v-if="errors.password" class="field__error">{{ errors.password[0] }}</span>
        <span v-else class="field__hint">8자 이상, 영문·숫자·특수문자를 모두 포함해 주세요.</span>
      </label>
      <label class="field">
        <span class="field__label">새 비밀번호 확인</span>
        <input v-model="form.password_confirmation" type="password" class="input" autocomplete="new-password" />
      </label>

      <p v-if="formError" class="field__error auth-error" role="alert">{{ formError }}</p>

      <button class="btn btn--primary btn--block" :disabled="loading">
        {{ loading ? '변경하는 중...' : '비밀번호 변경' }}
      </button>

      <div class="code-actions">
        <button type="button" class="btn btn--ghost btn--sm" :disabled="resendLeft > 0 || loading" @click="requestCode">
          {{ resendLeft > 0 ? `${resendLeft}초 후 다시 받기` : '코드 다시 받기' }}
        </button>
        <button type="button" class="btn btn--ghost btn--sm" @click="step = 'email'">이메일 다시 입력</button>
      </div>
    </form>
  </AuthLayout>
</template>

<style scoped>
.code-input { font-family: var(--font-mono); font-size: var(--font-size-lg); letter-spacing: 0.2em; }
.code-actions { display: flex; justify-content: space-between; margin-top: var(--space-4); }
</style>
