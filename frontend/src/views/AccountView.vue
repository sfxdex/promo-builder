<script setup>
import { reactive, ref } from 'vue'
import api, { errorMessage, validationErrors } from '../api'
import { auth } from '../auth'
import { toast } from '../toast'
import PageHeader from '../components/ui/PageHeader.vue'

/** 내 정보와 비밀번호 변경. 바꿔도 지금 기기는 로그인 유지돼요. (docs/policies/03-password.md) */
const form = reactive({ current_password: '', password: '', password_confirmation: '' })
const errors = ref({})
const saving = ref(false)

async function changePassword() {
  errors.value = {}
  saving.value = true

  try {
    const { message } = await api.put('/api/me/password', { ...form })
    toast.success(message)
    Object.assign(form, { current_password: '', password: '', password_confirmation: '' })
  } catch (e) {
    errors.value = validationErrors(e)
    if (!Object.keys(errors.value).length) toast.error(errorMessage(e))
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <div class="content">
    <PageHeader title="내 정보" description="계정 정보를 확인하고 비밀번호를 변경합니다." />

    <section class="card account-card">
      <div class="card__header"><h2 class="card__title">계정</h2></div>
      <div class="card__body">
        <dl class="account-info">
          <dt>이메일</dt>
          <dd>{{ auth.user?.email }}</dd>
          <dt>닉네임</dt>
          <dd>{{ auth.user?.nickname }}</dd>
        </dl>
      </div>
    </section>

    <section v-if="!auth.user?.is_trial" class="card account-card">
      <div class="card__header"><h2 class="card__title">비밀번호 변경</h2></div>
      <form class="card__body" novalidate @submit.prevent="changePassword">
        <label class="field">
          <span class="field__label">현재 비밀번호</span>
          <input v-model="form.current_password" type="password" name="current_password" class="input" :class="{ 'is-invalid': errors.current_password }" autocomplete="current-password" />
          <span v-if="errors.current_password" class="field__error">{{ errors.current_password[0] }}</span>
        </label>
        <label class="field">
          <span class="field__label">새 비밀번호</span>
          <input v-model="form.password" type="password" name="password" class="input" :class="{ 'is-invalid': errors.password }" autocomplete="new-password" />
          <span v-if="errors.password" class="field__error">{{ errors.password[0] }}</span>
          <span v-else class="field__hint">8자 이상, 영문·숫자·특수문자를 모두 포함해 주세요. 변경하면 다른 기기에서는 다시 로그인해야 합니다.</span>
        </label>
        <label class="field">
          <span class="field__label">새 비밀번호 확인</span>
          <input v-model="form.password_confirmation" type="password" name="password_confirmation" class="input" autocomplete="new-password" />
        </label>
        <button class="btn btn--primary" :disabled="saving">{{ saving ? '변경하는 중...' : '비밀번호 변경' }}</button>
      </form>
    </section>
  </div>
</template>

<style scoped>
.account-card { max-width: 560px; margin-bottom: var(--space-5); }
.account-info { display: grid; grid-template-columns: 80px 1fr; gap: var(--space-2) var(--space-4); margin: 0; font-size: var(--font-size-sm); }
.account-info dt { color: var(--text-muted); }
.account-info dd { margin: 0; color: var(--text-strong); }
</style>
