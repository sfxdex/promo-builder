import { reactive } from 'vue'
import api, { getCsrfCookie } from './api'

/**
 * 로그인 상태를 여러 화면에서 같이 쓰기 위한 작은 저장소.
 * (규모가 커지면 Pinia 로 바꾸면 돼요)
 */
export const auth = reactive({
  user: null,
  checked: false, // 서버에 로그인 여부를 한 번 물어봤는지
  // 체험판 모드 정보 (docs/policies/05-trial-mode.md). 켜져 있으면 회원가입·비밀번호 찾기를 숨겨요.
  trial: { enabled: false, minutes: 0, notice: '', resumable: false },
})

export async function fetchMe() {
  try {
    const { data } = await api.get('/api/me')
    auth.user = data
  } catch {
    auth.user = null
  } finally {
    auth.checked = true
  }
}

export async function fetchTrialInfo() {
  try {
    const { data } = await api.get('/auth/trial')
    auth.trial = data
  } catch {
    auth.trial = { enabled: false, minutes: 0, notice: '', resumable: false }
  }
}

export async function startTrial() {
  await getCsrfCookie()
  const { data } = await api.post('/auth/trial/start')
  auth.user = data
}

export async function login(email, password) {
  await getCsrfCookie()
  const { data } = await api.post('/auth/login', { email, password })
  auth.user = data
}

export async function logout() {
  await api.post('/auth/logout')
  auth.user = null
  // 체험판은 로그아웃해도 쿠키가 남아서 "이어서 하기"로 바뀌어요.
  if (auth.trial.enabled) await fetchTrialInfo()
}
