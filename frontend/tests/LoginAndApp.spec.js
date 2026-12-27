import { h } from 'vue'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'
import { mount } from '@vue/test-utils'
import { apiError, button, flushPromises, mountView, ok, validationError } from './helpers'
import LoginView from '../src/views/LoginView.vue'
import App from '../src/App.vue'
import { auth } from '../src/auth'

const api = vi.hoisted(() => ({ get: vi.fn(), post: vi.fn(), put: vi.fn(), delete: vi.fn() }))
const getCsrfCookie = vi.hoisted(() => vi.fn())
vi.mock('../src/api', async (importOriginal) => ({ ...(await importOriginal()), default: api, getCsrfCookie }))

beforeEach(() => {
  vi.clearAllMocks()
  getCsrfCookie.mockResolvedValue({})
  auth.user = null
  auth.trial = { enabled: false, minutes: 0, notice: '', resumable: false }
})

describe('체험판 모드의 로그인 화면', () => {
  beforeEach(() => {
    auth.trial = { enabled: true, minutes: 60, notice: '60분이 지나면 만든 페이지와 이미지가 모두 지워집니다.', resumable: false }
  })

  it('체험판 사용하기는 CSRF 쿠키를 받은 뒤 체험판을 만들고 대시보드로 이동한다', async () => {
    api.post.mockImplementation(() => ok({ id: 9, nickname: '체험판 사용자', is_trial: true, trial_expires_at: '2099-01-01T00:00:00Z' }))
    const { wrapper, router } = await mountView(LoginView, { name: 'login', path: '/login' })

    expect(wrapper.text()).toContain('60분이 지나면 만든 페이지와 이미지가 모두 지워집니다.')
    await button(wrapper, '체험판 사용하기').trigger('click')
    await flushPromises()

    expect(getCsrfCookie).toHaveBeenCalled()
    expect(api.post).toHaveBeenCalledWith('/auth/trial/start')
    expect(auth.user.is_trial).toBe(true)
    expect(router.currentRoute.value.name).toBe('dashboard')
  })

  it('이어서 들어갈 체험판이 있으면 버튼이 이어서 하기로 바뀐다', async () => {
    auth.trial.resumable = true
    const { wrapper } = await mountView(LoginView, { name: 'login', path: '/login' })

    expect(wrapper.text()).toContain('체험판 이어서 하기')
  })

  it('체험판 버튼만 보이고, 관리자 로그인은 링크를 눌러야 펼쳐진다', async () => {
    const { wrapper } = await mountView(LoginView, { name: 'login', path: '/login' })

    const links = wrapper.findAll('a').map((a) => a.text())
    expect(links).not.toContain('회원가입')
    expect(links).not.toContain('비밀번호 찾기')
    expect(wrapper.find('input[type="password"]').exists()).toBe(false)

    await button(wrapper, '관리자 로그인').trigger('click')
    expect(wrapper.find('input[type="password"]').exists()).toBe(true)
  })

  it('?admin=1 로 들어오면 관리자 로그인 폼이 펼쳐져 있다', async () => {
    const { wrapper } = await mountView(LoginView, { name: 'login', path: '/login?admin=1' })

    expect(wrapper.find('input[type="password"]').exists()).toBe(true)
  })

  it('체험판을 만들 수 없으면 서버 문구를 보여준다', async () => {
    api.post.mockImplementation(() => apiError(503, 'TRIAL_FULL', '지금 체험판 사용자가 많습니다. 잠시 후 다시 시도해 주세요.'))
    const { wrapper } = await mountView(LoginView, { name: 'login', path: '/login' })

    await button(wrapper, '체험판 사용하기').trigger('click')
    await flushPromises()

    expect(wrapper.text()).toContain('지금 체험판 사용자가 많습니다.')
  })
})

describe('로그인 화면', () => {
  it('로그인 버튼은 CSRF 쿠키를 받은 뒤 로그인하고 대시보드로 이동한다', async () => {
    api.post.mockImplementation(() => ok({ id: 1, nickname: '관리자' }))
    const { wrapper, router } = await mountView(LoginView, { name: 'login', path: '/login' })

    await wrapper.find('input[type="email"]').setValue('admin@example.com')
    await wrapper.find('input[type="password"]').setValue('test-password')
    await button(wrapper, '로그인').trigger('submit')
    await flushPromises()

    expect(getCsrfCookie).toHaveBeenCalled()
    expect(api.post).toHaveBeenCalledWith('/auth/login', { email: 'admin@example.com', password: 'test-password' })
    expect(auth.user.nickname).toBe('관리자')
    expect(router.currentRoute.value.name).toBe('dashboard')
  })

  it('비밀번호 찾기 링크는 비밀번호 찾기 화면으로 간다', async () => {
    const { wrapper, router } = await mountView(LoginView, { name: 'login', path: '/login' })

    await wrapper.findAll('a').find((a) => a.text() === '비밀번호 찾기').trigger('click')
    await flushPromises()

    expect(router.currentRoute.value.name).toBe('forgot-password')
  })

  it('사이드바의 내 이름을 누르면 내 정보 화면으로 간다', async () => {
    auth.user = { id: 1, nickname: '관리자', email: 'admin@example.com' }
    const { wrapper, router } = await mountApp()

    await wrapper.find('a.sidebar__user').trigger('click')
    await flushPromises()

    expect(router.currentRoute.value.name).toBe('account')
  })

  it('체험판이면 사이드바에 남은 시간을 보여주고, 시간이 끝나면 로그인 화면으로 보낸다', async () => {
    vi.useFakeTimers({ toFake: ['setInterval', 'clearInterval', 'Date'] })
    vi.setSystemTime(new Date('2027-01-01T00:00:00Z'))
    auth.user = { id: 9, nickname: '체험판 사용자', is_trial: true, trial_expires_at: '2027-01-01T00:00:03Z' }
    const { wrapper, router } = await mountApp()

    expect(wrapper.find('a.sidebar__user').exists()).toBe(false)
    vi.advanceTimersByTime(1000)
    await flushPromises()
    expect(wrapper.text()).toContain('남은 시간 00:02')

    vi.advanceTimersByTime(3000)
    await flushPromises()
    expect(auth.user).toBeNull()
    expect(router.currentRoute.value.name).toBe('login')
    vi.useRealTimers()
  })

  it('로그인 실패 메시지를 보여준다', async () => {
    api.post.mockImplementation(() => validationError({ email: ['이메일 또는 비밀번호가 올바르지 않습니다.'] }))
    const { wrapper, router } = await mountView(LoginView, { name: 'login', path: '/login' })

    await button(wrapper, '로그인').trigger('submit')
    await flushPromises()

    expect(wrapper.text()).toContain('이메일 또는 비밀번호가 올바르지 않습니다.')
    expect(router.currentRoute.value.name).toBe('login')
  })
})

async function mountApp() {
  const Empty = { render: () => h('div') }
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/', name: 'dashboard', component: Empty },
      { path: '/pages', name: 'pages', component: Empty },
      { path: '/login', name: 'login', component: Empty },
      { path: '/register', name: 'register', component: Empty },
      { path: '/account', name: 'account', component: Empty },
    ],
  })
  router.push('/')
  await router.isReady()
  return { wrapper: mount(App, { global: { plugins: [router] } }), router }
}

describe('LNB 접기 / 펴기', () => {
  beforeEach(() => {
    localStorage.clear()
    auth.user = { id: 1, nickname: '관리자', email: 'admin@example.com' }
  })

  it('접기 버튼을 누르면 아이콘만 남고, 다시 누르면 펴진다', async () => {
    const { wrapper } = await mountApp()
    const sidebar = () => wrapper.find('.sidebar')

    expect(sidebar().classes()).not.toContain('is-collapsed')
    expect(wrapper.find('button[title="메뉴 접기"]').attributes('aria-expanded')).toBe('true')

    await wrapper.find('button[title="메뉴 접기"]').trigger('click')
    expect(sidebar().classes()).toContain('is-collapsed')
    // 접히면 메뉴에 마우스를 올렸을 때 이름이 보이도록 title 이 붙어요
    expect(wrapper.find('.sidebar__link').attributes('title')).toBe('대시보드')
    expect(wrapper.find('button[title="메뉴 펴기"]').attributes('aria-expanded')).toBe('false')

    await wrapper.find('button[title="메뉴 펴기"]').trigger('click')
    expect(sidebar().classes()).not.toContain('is-collapsed')
    expect(wrapper.find('.sidebar__link').attributes('title')).toBeUndefined()
  })

  it('접은 상태는 새로고침해도 유지된다', async () => {
    const first = await mountApp()
    await first.wrapper.find('button[title="메뉴 접기"]').trigger('click')
    expect(localStorage.getItem('pb_sidebar_collapsed')).toBe('1')
    first.wrapper.unmount()

    const second = await mountApp()
    expect(second.wrapper.find('.sidebar').classes()).toContain('is-collapsed')
  })

  it('접힌 상태에서도 로그아웃 버튼이 동작한다', async () => {
    api.post.mockImplementation(() => ok(null))
    localStorage.setItem('pb_sidebar_collapsed', '1')
    const { wrapper, router } = await mountApp()

    await button(wrapper, '로그아웃').trigger('click')
    await flushPromises()

    expect(api.post).toHaveBeenCalledWith('/auth/logout')
    expect(router.currentRoute.value.name).toBe('login')
  })
})

describe('사이드바', () => {
  it('로그아웃 버튼은 로그아웃 후 로그인 화면으로 이동한다', async () => {
    api.post.mockImplementation(() => ok(null))
    auth.user = { id: 1, nickname: '관리자' }

    const Empty = { render: () => h('div') }
    const router = createRouter({
      history: createMemoryHistory(),
      routes: [
        { path: '/', name: 'dashboard', component: Empty },
        { path: '/pages', name: 'pages', component: Empty },
        { path: '/login', name: 'login', component: Empty },
        { path: '/account', name: 'account', component: Empty },
      ],
    })
    router.push('/')
    await router.isReady()
    const wrapper = mount(App, { global: { plugins: [router] } })

    // 사이드바 메뉴가 보이고, 지금 화면(대시보드)이 강조돼요.
    expect(wrapper.find('.sidebar__link.is-active').text()).toContain('대시보드')
    expect(wrapper.find('a[href="/pages"]').exists()).toBe(true)

    await button(wrapper, '로그아웃').trigger('click')
    await flushPromises()

    expect(api.post).toHaveBeenCalledWith('/auth/logout')
    expect(auth.user).toBeNull()
    expect(router.currentRoute.value.name).toBe('login')
  })
})
