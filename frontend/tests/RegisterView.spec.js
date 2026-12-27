import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { apiError, button, flushPromises, mountView, ok, validationError } from './helpers'
import RegisterView from '../src/views/RegisterView.vue'
import { auth } from '../src/auth'

const api = vi.hoisted(() => ({ get: vi.fn(), post: vi.fn(), put: vi.fn(), delete: vi.fn() }))
const getCsrfCookie = vi.hoisted(() => vi.fn())
vi.mock('../src/api', async (importOriginal) => ({ ...(await importOriginal()), default: api, getCsrfCookie }))

const SENT = { email: 'new@example.com', expires_in: 600, resend_after: 60 }
const AGREEMENTS = [
  { key: 'terms', label: '[필수] 이용약관에 동의합니다.', items: ['약관 내용'] },
  { key: 'privacy', label: '[필수] 개인정보 수집·이용에 동의합니다.', items: ['수집 항목: 이메일'] },
]

let wrapper
beforeEach(() => {
  vi.clearAllMocks()
  getCsrfCookie.mockResolvedValue({})
  api.get.mockImplementation(() => ok(AGREEMENTS))
  auth.user = null
})
afterEach(() => {
  wrapper?.unmount()
  vi.useRealTimers()
})

async function open() {
  const mounted = await mountView(RegisterView, { name: 'register', path: '/register' })
  wrapper = mounted.wrapper
  return mounted
}

async function fillForm() {
  await wrapper.find('input[type="email"]').setValue('new@example.com')
  await wrapper.find('input[autocomplete="nickname"]').setValue('새회원')
  const passwords = wrapper.findAll('input[type="password"]')
  await passwords[0].setValue('secret12!')
  await passwords[1].setValue('secret12!')
  for (const name of ['agree_terms', 'agree_privacy']) {
    await wrapper.find(`input[name="${name}"]`).setValue(true)
  }
}

async function goToCodeStep() {
  api.post.mockImplementation(() => ok(SENT, { code: 'REGISTRATION_CODE_SENT' }))
  await fillForm()
  await button(wrapper, '인증 코드 받기').trigger('submit')
  await flushPromises()
}

describe('회원가입 화면', () => {
  it('동의 항목은 서버에서 받은 문구로 보여준다', async () => {
    await open()

    expect(api.get).toHaveBeenCalledWith('/auth/register/agreements')
    expect(wrapper.text()).toContain('[필수] 이용약관에 동의합니다.')
    expect(wrapper.text()).toContain('[필수] 개인정보 수집·이용에 동의합니다.')
    expect(wrapper.findAll('input[type="checkbox"]')).toHaveLength(2)
  })

  it('인증 코드 받기는 CSRF 쿠키를 받고 입력값과 동의를 보낸 뒤 코드 입력 단계로 간다', async () => {
    await open()
    await goToCodeStep()

    expect(getCsrfCookie).toHaveBeenCalled()
    expect(api.post).toHaveBeenCalledWith('/auth/register', {
      email: 'new@example.com',
      nickname: '새회원',
      password: 'secret12!',
      password_confirmation: 'secret12!',
      agree_terms: true,
      agree_privacy: true,
    })
    expect(wrapper.text()).toContain('인증 코드 입력')
    expect(wrapper.text()).toContain('new@example.com')
    expect(wrapper.text()).toContain('남은 시간 10:00')
  })

  it('서버가 준 입력칸 에러를 칸 아래에 보여준다', async () => {
    api.post.mockImplementation(() => validationError({
      password: ['특수문자를 하나 이상 넣어 주세요.'],
      agree_privacy: ['개인정보 수집·이용에 동의해 주세요.'],
    }))
    await open()

    await button(wrapper, '인증 코드 받기').trigger('submit')
    await flushPromises()

    expect(wrapper.text()).toContain('특수문자를 하나 이상 넣어 주세요.')
    expect(wrapper.text()).toContain('개인정보 수집·이용에 동의해 주세요.')
    expect(wrapper.text()).toContain('회원가입')
  })

  it('같은 브라우저에서 가입을 마치면 로그인 상태로 페이지 목록에 간다', async () => {
    const { router } = await open()
    await goToCodeStep()

    api.post.mockImplementation(() => ok({ id: 7, nickname: '새회원', email: 'new@example.com' }, { code: 'REGISTRATION_COMPLETED' }))
    await wrapper.find('input.code-input').setValue('abcd2345')
    await button(wrapper, '가입 완료').trigger('submit')
    await flushPromises()

    expect(api.post).toHaveBeenLastCalledWith('/auth/register/verify', { email: 'new@example.com', code: 'abcd2345' })
    expect(auth.user.nickname).toBe('새회원')
    expect(router.currentRoute.value.name).toBe('pages')
  })

  it('다른 브라우저에서 가입을 마치면 로그인 화면으로 보낸다', async () => {
    const { router } = await open()
    await goToCodeStep()

    api.post.mockImplementation(() => ok({ logged_in: false }, { code: 'REGISTRATION_COMPLETED_LOGIN_REQUIRED' }))
    await wrapper.find('input.code-input').setValue('ABCD2345')
    await button(wrapper, '가입 완료').trigger('submit')
    await flushPromises()

    expect(auth.user).toBeNull()
    expect(router.currentRoute.value.name).toBe('login')
  })

  it('틀린 코드면 서버 문구를 코드 칸 아래에 보여준다', async () => {
    await open()
    await goToCodeStep()

    api.post.mockImplementation(() => validationError({ code: ['인증 코드가 맞지 않아요. 4번 더 시도할 수 있어요.'] }))
    await button(wrapper, '가입 완료').trigger('submit')
    await flushPromises()

    expect(wrapper.text()).toContain('4번 더 시도할 수 있어요.')
  })

  it('다시 받기 버튼은 60초 동안 막혀 있다가 열린다', async () => {
    vi.useFakeTimers({ toFake: ['setInterval', 'clearInterval'] })
    await open()
    await goToCodeStep()

    const resend = () => wrapper.findAll('button').find((b) => b.text().includes('다시 받기'))
    expect(resend().attributes('disabled')).toBeDefined()
    expect(resend().text()).toBe('60초 후 다시 받기')

    vi.advanceTimersByTime(60_000)
    await flushPromises()

    expect(resend().attributes('disabled')).toBeUndefined()
    expect(wrapper.text()).toContain('남은 시간 9:00')

    api.post.mockImplementation(() => ok(SENT, { code: 'REGISTRATION_CODE_SENT' }))
    await resend().trigger('click')
    await flushPromises()

    expect(api.post).toHaveBeenLastCalledWith('/auth/register/resend', { email: 'new@example.com' })
    expect(resend().text()).toBe('60초 후 다시 받기')
  })

  it('다시 받기가 거절되면 서버 문구를 보여준다', async () => {
    vi.useFakeTimers({ toFake: ['setInterval', 'clearInterval'] })
    await open()
    await goToCodeStep()
    vi.advanceTimersByTime(60_000)
    await flushPromises()

    api.post.mockImplementation(() => apiError(429, 'VERIFICATION_SEND_LIMIT', '코드를 너무 많이 요청했어요. 1시간 후에 다시 시도해 주세요.'))
    await button(wrapper, '코드 다시 받기').trigger('click')
    await flushPromises()

    expect(wrapper.text()).toContain('코드를 너무 많이 요청했어요.')
  })

  it('이메일 다시 입력은 입력해 둔 값을 그대로 둔 채 1단계로 돌아간다', async () => {
    await open()
    await goToCodeStep()

    await button(wrapper, '이메일 다시 입력').trigger('click')

    expect(wrapper.text()).toContain('회원가입')
    expect(wrapper.find('input[type="email"]').element.value).toBe('new@example.com')
  })
})
