import { afterEach, describe, expect, it, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import { nextTick } from 'vue'
import ToastHost from '../src/components/ui/ToastHost.vue'
import { toast, toasts } from '../src/toast'

afterEach(() => {
  vi.useRealTimers()
  toasts.splice(0)
})

describe('알림 (토스트)', () => {
  it('알림을 보여주고 잠시 뒤에 사라진다', async () => {
    vi.useFakeTimers()
    const wrapper = mount(ToastHost)

    toast.success('저장했습니다.')
    await nextTick()
    expect(wrapper.find('.toast--success').text()).toContain('저장했습니다.')

    vi.advanceTimersByTime(3100)
    await nextTick()
    expect(wrapper.find('.toast').exists()).toBe(false)
  })

  it('에러 알림은 더 오래 보인다', async () => {
    vi.useFakeTimers()
    const wrapper = mount(ToastHost)

    toast.error('저장하지 못했어요.')
    vi.advanceTimersByTime(3100)
    await nextTick()
    expect(wrapper.find('.toast--error').exists()).toBe(true)
  })
})
