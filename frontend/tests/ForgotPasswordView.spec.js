import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { button, flushPromises, mountView, ok, validationError } from './helpers'
import ForgotPasswordView from '../src/views/ForgotPasswordView.vue'

const api = vi.hoisted(() => ({ get: vi.fn(), post: vi.fn(), put: vi.fn(), delete: vi.fn() }))
const getCsrfCookie = vi.hoisted(() => vi.fn())
vi.mock('../src/api', async (importOriginal) => ({ ...(await importOriginal()), default: api, getCsrfCookie }))

const SENT = { email: 'me@example.com', expires_in: 600, resend_after: 60 }
let wrapper

beforeEach(() => {
  vi.clearAllMocks()
  getCsrfCookie.mockResolvedValue({})
})
afterEach(() => {
  wrapper?.unmount()
  vi.useRealTimers()
})

async function goToResetStep() {
  const mounted = await mountView(ForgotPasswordView, { name: 'forgot-password', path: '/forgot-password' })
  wrapper = mounted.wrapper
  api.post.mockImplementation(() => ok(SENT, { code: 'PASSWORD_RESET_CODE_SENT' }))
  await wrapper.find('input[type="email"]').setValue('me@example.com')
  await button(wrapper, '인증 코드 받기').trigger('submit')
  await flushPromises()
  return mounted
}

describe('비밀번호 찾기 화면', () => {
  it('이메일을 보내면 코드와 새 비밀번호 입력 단계로 간다', async () => {
    await goToResetStep()

    expect(getCsrfCookie).toHaveBeenCalled()
    expect(api.post).toHaveBeenCalledWith('/auth/password/forgot', { email: 'me@example.com' })
    expect(wrapper.text()).toContain('새 비밀번호 설정')
    expect(wrapper.text()).toContain('남은 시간 10:00')
  })

  it('코드와 새 비밀번호로 바꾸면 로그인 화면으로 간다', async () => {
    const { router } = await goToResetStep()

    api.post.mockImplementation(() => ok(null, { code: 'PASSWORD_RESET_COMPLETED' }))
    await wrapper.find('input.code-input').setValue('Ab3dE7xQ')
    const passwords = wrapper.findAll('input[type="password"]')
    await passwords[0].setValue('newpass12!')
    await passwords[1].setValue('newpass12!')
    await button(wrapper, '비밀번호 변경').trigger('submit')
    await flushPromises()

    expect(api.post).toHaveBeenLastCalledWith('/auth/password/reset', {
      email: 'me@example.com',
      code: 'Ab3dE7xQ',
      password: 'newpass12!',
      password_confirmation: 'newpass12!',
    })
    expect(router.currentRoute.value.name).toBe('login')
  })

  it('틀린 코드면 서버 문구를 코드 칸 아래에 보여준다', async () => {
    await goToResetStep()

    api.post.mockImplementation(() => validationError({ code: ['인증 코드가 일치하지 않습니다. 4회 더 시도할 수 있습니다.'] }))
    await button(wrapper, '비밀번호 변경').trigger('submit')
    await flushPromises()

    expect(wrapper.text()).toContain('4회 더 시도할 수 있습니다.')
  })

  it('다시 받기는 60초 동안 막혀 있다가 열린다', async () => {
    vi.useFakeTimers({ toFake: ['setInterval', 'clearInterval'] })
    await goToResetStep()

    const resend = () => wrapper.findAll('button').find((b) => b.text().includes('다시 받기'))
    expect(resend().attributes('disabled')).toBeDefined()

    vi.advanceTimersByTime(60_000)
    await flushPromises()
    expect(resend().attributes('disabled')).toBeUndefined()

    await resend().trigger('click')
    await flushPromises()
    expect(api.post).toHaveBeenLastCalledWith('/auth/password/forgot', { email: 'me@example.com' })
  })
})
