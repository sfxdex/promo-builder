<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import api, { errorMessage, getCsrfCookie, validationErrors } from '../api'
import { auth } from '../auth'
import { toast } from '../toast'
import AuthLayout from '../components/AuthLayout.vue'

/** 회원가입 2단계: 가입 정보 → 인증 코드. 동의 항목 문구는 서버에서 받아요. (docs/policies/01-signup.md) */
const router = useRouter()
const step = ref('form')
const loading = ref(false)
const errors = ref({})
const formError = ref('')

const form = reactive({
  email: '',
  nickname: '',
  password: '',
  password_confirmation: '',
})
const code = ref('')

// ---------- 동의 항목 ----------
// [{ key: 'terms', label, items: [...] }, ...] → 체크 값은 form.agree_{key} 로 보내요.
const agreements = ref([])

onMounted(async () => {
  try {
    const { data } = await api.get('/auth/register/agreements')
    agreements.value = data
    for (const agreement of data) {
      form[`agree_${agreement.key}`] = false
    }
  } catch (e) {
    formError.value = errorMessage(e)
  }
})

// ---------- 남은 시간 (코드 유효 시간, 다시 받기 대기) ----------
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

const expiresText = computed(() => {
  const minutes = Math.floor(expiresLeft.value / 60)
  const seconds = String(expiresLeft.value % 60).padStart(2, '0')
  return `${minutes}:${seconds}`
})

function showErrors(e, fields) {
  const fieldErrors = validationErrors(e)
  errors.value = fieldErrors
  formError.value = fields.some((field) => fieldErrors[field]) ? '' : errorMessage(e)
}

// ---------- 1단계: 가입 정보 ----------
async function onRegister() {
  errors.value = {}
  formError.value = ''
  loading.value = true

  try {
    await getCsrfCookie()
    const { data, message } = await api.post('/auth/register', { ...form })
    toast.success(message)
    code.value = ''
    step.value = 'code'
    startTimers(data)
  } catch (e) {
    showErrors(e, Object.keys(form))
  } finally {
    loading.value = false
  }
}

// ---------- 2단계: 인증 코드 ----------
async function onVerify() {
  errors.value = {}
  formError.value = ''
  loading.value = true

  try {
    const response = await api.post('/auth/register/verify', { email: form.email, code: code.value })
    clearInterval(timer)

    if (response.code === 'REGISTRATION_COMPLETED') {
      auth.user = response.data
      toast.success(response.message)
      router.push({ name: 'pages' })
    } else {
      // 다른 브라우저에서 코드를 넣으면 가입만 되고 로그인은 직접 해야 해요.
      toast.success(response.message)
      router.push({ name: 'login' })
    }
  } catch (e) {
    showErrors(e, ['code'])
  } finally {
    loading.value = false
  }
}

async function onResend() {
  errors.value = {}
  formError.value = ''

  try {
    const { data, message } = await api.post('/auth/register/resend', { email: form.email })
    toast.success(message)
    code.value = ''
    startTimers(data)
  } catch (e) {
    showErrors(e, ['code'])
  }
}

function backToForm() {
  clearInterval(timer)
  errors.value = {}
  formError.value = ''
  step.value = 'form'
}
</script>

<template>
  <AuthLayout>
    <!-- 1단계: 가입 정보 -->
    <form v-if="step === 'form'" novalidate @submit.prevent="onRegister">
      <h2 class="auth-title">회원가입</h2>
      <p class="text-muted auth-subtitle">입력하신 이메일로 인증 코드를 보내 드립니다.</p>

      <label class="field">
        <span class="field__label">이메일</span>
        <input v-model="form.email" type="email" class="input" :class="{ 'is-invalid': errors.email }" autocomplete="email" placeholder="you@example.com" />
        <span v-if="errors.email" class="field__error">{{ errors.email[0] }}</span>
      </label>
      <label class="field">
        <span class="field__label">닉네임</span>
        <input v-model="form.nickname" class="input" :class="{ 'is-invalid': errors.nickname }" maxlength="20" autocomplete="nickname" />
        <span v-if="errors.nickname" class="field__error">{{ errors.nickname[0] }}</span>
        <span v-else class="field__hint">2~20자로 입력해 주세요. 다른 회원과 같아도 됩니다.</span>
      </label>
      <label class="field">
        <span class="field__label">비밀번호</span>
        <input v-model="form.password" type="password" class="input" :class="{ 'is-invalid': errors.password }" autocomplete="new-password" />
        <span v-if="errors.password" class="field__error">{{ errors.password[0] }}</span>
        <span v-else class="field__hint">8자 이상, 영문·숫자·특수문자를 모두 포함해 주세요.</span>
      </label>
      <label class="field">
        <span class="field__label">비밀번호 확인</span>
        <input v-model="form.password_confirmation" type="password" class="input" autocomplete="new-password" />
      </label>

      <div v-if="agreements.length" class="agree">
        <div v-for="agreement in agreements" :key="agreement.key" class="agree__item">
          <label class="checkbox">
            <input v-model="form[`agree_${agreement.key}`]" type="checkbox" :name="`agree_${agreement.key}`" />
            <span>{{ agreement.label }}</span>
          </label>
          <details v-if="agreement.items?.length" class="agree__detail">
            <summary>내용 보기</summary>
            <ul>
              <li v-for="item in agreement.items" :key="item">{{ item }}</li>
            </ul>
          </details>
          <span v-if="errors[`agree_${agreement.key}`]" class="field__error">{{ errors[`agree_${agreement.key}`][0] }}</span>
        </div>
      </div>

      <p v-if="formError" class="field__error auth-error" role="alert">{{ formError }}</p>

      <button class="btn btn--primary btn--block" :disabled="loading">
        {{ loading ? '보내는 중...' : '인증 코드 받기' }}
      </button>

      <p class="auth-switch text-sm text-muted">
        이미 계정이 있으시면 <RouterLink :to="{ name: 'login' }">로그인</RouterLink>해 주세요.
      </p>
    </form>

    <!-- 2단계: 인증 코드 -->
    <form v-else novalidate @submit.prevent="onVerify">
      <h2 class="auth-title">인증 코드 입력</h2>
      <p class="text-muted auth-subtitle">
        <strong class="text-strong">{{ form.email }}</strong> 로 보내 드린 8자리 코드를 입력해 주세요.
      </p>

      <label class="field">
        <span class="field__label">인증 코드</span>
        <input
          v-model="code"
          class="input code-input"
          :class="{ 'is-invalid': errors.code }"
          maxlength="20"
          autocomplete="one-time-code"
          autocapitalize="off"
          spellcheck="false"
          placeholder="메일의 코드를 붙여 넣어 주세요"
        />
        <span v-if="errors.code" class="field__error">{{ errors.code[0] }}</span>
        <span v-else-if="expiresLeft > 0" class="field__hint">대소문자까지 정확히 입력해 주세요. 남은 시간 {{ expiresText }}</span>
        <span v-else class="field__error">입력 시간이 지났습니다. 코드를 다시 받아 주세요.</span>
      </label>

      <p v-if="formError" class="field__error auth-error" role="alert">{{ formError }}</p>

      <button class="btn btn--primary btn--block" :disabled="loading">
        {{ loading ? '확인 중...' : '가입 완료' }}
      </button>

      <div class="code-actions">
        <button type="button" class="btn btn--ghost btn--sm" :disabled="resendLeft > 0" @click="onResend">
          {{ resendLeft > 0 ? `${resendLeft}초 후 다시 받기` : '코드 다시 받기' }}
        </button>
        <button type="button" class="btn btn--ghost btn--sm" @click="backToForm">이메일 다시 입력</button>
      </div>
      <p class="text-xs text-subtle code-help">메일이 보이지 않으면 스팸함도 확인해 주세요.</p>
    </form>
  </AuthLayout>
</template>

<style scoped>
.agree { display: flex; flex-direction: column; gap: var(--space-3); margin: var(--space-2) 0 var(--space-5); padding: var(--space-4); border: 1px solid var(--border-default); border-radius: var(--radius-md); }
.agree__detail { margin: var(--space-1) 0 0 var(--space-6); font-size: var(--font-size-xs); color: var(--text-muted); }
.agree__detail summary { cursor: pointer; }
.agree__detail ul { margin: var(--space-1) 0 0; padding-left: var(--space-4); }
.code-input { font-family: var(--font-mono); font-size: var(--font-size-lg); letter-spacing: 0.2em; }
.code-actions { display: flex; justify-content: space-between; margin-top: var(--space-4); }
.code-help { margin-top: var(--space-2); text-align: center; }
</style>
