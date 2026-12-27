import { beforeEach, describe, expect, it, vi } from 'vitest'
import { button, flushPromises, mountView, ok, validationError } from './helpers'
import AccountView from '../src/views/AccountView.vue'
import { auth } from '../src/auth'
import { toasts } from '../src/toast'

const api = vi.hoisted(() => ({ get: vi.fn(), post: vi.fn(), put: vi.fn(), delete: vi.fn() }))
vi.mock('../src/api', async (importOriginal) => ({ ...(await importOriginal()), default: api }))

beforeEach(() => {
  vi.clearAllMocks()
  auth.user = { id: 1, nickname: '홍길동', email: 'me@example.com' }
})

async function open() {
  return mountView(AccountView, { name: 'account', path: '/account' })
}

async function fill(wrapper, current, next) {
  await wrapper.find('input[name="current_password"]').setValue(current)
  await wrapper.find('input[name="password"]').setValue(next)
  await wrapper.find('input[name="password_confirmation"]').setValue(next)
}

describe('내 정보 화면', () => {
  it('이메일과 닉네임을 보여준다', async () => {
    const { wrapper } = await open()

    expect(wrapper.text()).toContain('me@example.com')
    expect(wrapper.text()).toContain('홍길동')
  })

  it('비밀번호 변경은 현재·새 비밀번호를 PUT 하고 입력칸을 비운다', async () => {
    api.put.mockImplementation(() => ok(null, { message: '비밀번호를 변경했습니다. 다른 기기에서는 다시 로그인해야 합니다.' }))
    const { wrapper } = await open()

    await fill(wrapper, 'oldpass12!', 'newpass12!')
    await button(wrapper, '비밀번호 변경').trigger('submit')
    await flushPromises()

    expect(api.put).toHaveBeenCalledWith('/api/me/password', {
      current_password: 'oldpass12!',
      password: 'newpass12!',
      password_confirmation: 'newpass12!',
    })
    expect(toasts.map((t) => t.message)).toContain('비밀번호를 변경했습니다. 다른 기기에서는 다시 로그인해야 합니다.')
    expect(wrapper.find('input[name="current_password"]').element.value).toBe('')
  })

  it('현재 비밀번호가 틀리면 칸 아래에 서버 문구를 보여준다', async () => {
    api.put.mockImplementation(() => validationError({ current_password: ['현재 비밀번호가 일치하지 않습니다.'] }))
    const { wrapper } = await open()

    await fill(wrapper, 'wrong', 'newpass12!')
    await button(wrapper, '비밀번호 변경').trigger('submit')
    await flushPromises()

    expect(wrapper.text()).toContain('현재 비밀번호가 일치하지 않습니다.')
  })
})
