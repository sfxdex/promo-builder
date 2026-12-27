import { beforeEach, describe, expect, it, vi } from 'vitest'
import { apiError, button, flushPromises, mountView, ok } from './helpers'
import { makePage } from './fixtures'
import ApplicationsView from '../src/views/ApplicationsView.vue'
import StatsView from '../src/views/StatsView.vue'

const api = vi.hoisted(() => ({ get: vi.fn(), post: vi.fn(), put: vi.fn(), patch: vi.fn(), delete: vi.fn() }))
vi.mock('../src/api', async (importOriginal) => ({ ...(await importOriginal()), default: api }))
vi.mock('../src/builderOptions', async () => {
  const { builderOptions } = await import('./fixtures')
  return { getBuilderOptions: () => Promise.resolve(builderOptions) }
})

function applicationsPage(currentPage) {
  return {
    items: [
      { id: currentPage * 100, name: '홍길동', phone: '01012345678', utm_source: 'instagram', created_at: '2027-01-02T01:00:00Z' },
    ],
    pagination: { current_page: currentPage, last_page: 2, per_page: 20, total: 21 },
  }
}

const stats = {
  days: 14,
  total: { visits: 10, unique_visitors: 8, applications: 2, conversion_rate: 25 },
  by_source: [{ source: 'instagram', visits: 7, unique_visitors: 6, applications: 2, conversion_rate: 33.3 }],
  daily: [{ date: '2027-01-02', visits: 10, unique_visitors: 8, applications: 2 }],
}

beforeEach(() => {
  vi.clearAllMocks()
  vi.spyOn(window, 'confirm').mockReturnValue(true)
  api.get.mockImplementation((url, config) => {
    if (url === '/api/pages/1') return ok(makePage())
    if (url === '/api/pages/1/applications') return ok(applicationsPage(config?.params?.page || 1))
    if (url === '/api/pages/1/stats') return ok({ ...stats, days: config?.params?.days })
    return Promise.reject(new Error(`예상하지 못한 GET ${url}`))
  })
})

describe('남의 페이지 주소로 들어오면', () => {
  const FORBIDDEN = '이 작업을 할 권한이 없습니다.'

  beforeEach(() => {
    api.get.mockImplementation(() => apiError(403, 'FORBIDDEN', FORBIDDEN))
  })

  it('신청 목록은 불러오는 중에 멈추지 않고 서버 문구와 목록 링크를 보여준다', async () => {
    const { wrapper } = await mountView(ApplicationsView, { name: 'applications', path: '/pages/1/applications' })

    expect(wrapper.text()).toContain(FORBIDDEN)
    expect(wrapper.text()).not.toContain('불러오는 중')
    expect(wrapper.find('a[href$="/pages"]').exists()).toBe(true)
  })

  it('통계도 서버 문구를 보여준다', async () => {
    const { wrapper } = await mountView(StatsView, { name: 'stats', path: '/pages/1/stats' })

    expect(wrapper.text()).toContain(FORBIDDEN)
    expect(wrapper.text()).not.toContain('불러오는 중')
  })
})

describe('신청 목록 화면', () => {
  it('신청 목록과 CSV 다운로드 링크를 보여준다', async () => {
    const { wrapper } = await mountView(ApplicationsView, { name: 'applications', path: '/pages/1/applications' })

    expect(wrapper.text()).toContain('홍길동')
    expect(wrapper.text()).toContain('010-1234-5678')
    expect(wrapper.find('a[href="/api/pages/1/applications/export"]').exists()).toBe(true)
  })

  it('추가 질문 답변이 있으면 추가 답변 칸에 보여준다', async () => {
    api.get.mockImplementation((url) => {
      if (url === '/api/pages/1') return ok(makePage())
      const list = applicationsPage(1)
      list.items[0].answers = [
        { label: '인원', type: 'number', value: '4' },
        { label: '알레르기', type: 'multi_choice', value: ['갑각류', '견과류'] },
      ]
      return ok(list)
    })
    const { wrapper } = await mountView(ApplicationsView, { name: 'applications', path: '/pages/1/applications' })

    expect(wrapper.text()).toContain('추가 답변')
    expect(wrapper.text()).toContain('인원 4')
    expect(wrapper.text()).toContain('갑각류, 견과류')
  })

  it('보관 기간 안내는 서버가 준 문구를 보여준다', async () => {
    const { wrapper } = await mountView(ApplicationsView, { name: 'applications', path: '/pages/1/applications' })

    expect(wrapper.text()).toContain('서버가 준 보관 기간 안내')
  })

  it('상태를 바꾸면 PATCH 하고 서버 문구를 알려준다', async () => {
    api.patch.mockImplementation((url, body) => ok({ ...applicationsPage(1).items[0], ...body }))
    const { wrapper } = await mountView(ApplicationsView, { name: 'applications', path: '/pages/1/applications' })

    await wrapper.find('.status-select').setValue('confirmed')
    await flushPromises()

    expect(api.patch).toHaveBeenCalledWith('/api/pages/1/applications/100', { status: 'confirmed' })
  })

  it('메모를 추가하고 저장한다', async () => {
    api.patch.mockImplementation((url, body) => ok({ ...applicationsPage(1).items[0], ...body }))
    const { wrapper } = await mountView(ApplicationsView, { name: 'applications', path: '/pages/1/applications' })

    await wrapper.find('.memo__view').trigger('click')
    await wrapper.find('.memo textarea').setValue('창가 자리 요청')
    await button(wrapper, '메모 저장').trigger('click')
    await flushPromises()

    expect(api.patch).toHaveBeenCalledWith('/api/pages/1/applications/100', { memo: '창가 자리 요청' })
    expect(wrapper.find('.memo textarea').exists()).toBe(false)
    expect(wrapper.text()).toContain('창가 자리 요청')
  })

  it('상태 버튼과 검색으로 걸러서 다시 불러온다', async () => {
    const { wrapper } = await mountView(ApplicationsView, { name: 'applications', path: '/pages/1/applications' })

    await button(wrapper, '확정').trigger('click')
    await flushPromises()
    expect(api.get).toHaveBeenLastCalledWith('/api/pages/1/applications', { params: { page: 1, status: 'confirmed' } })

    await wrapper.find('.search-form input').setValue('홍길동')
    await wrapper.find('.search-form').trigger('submit')
    await flushPromises()
    expect(api.get).toHaveBeenLastCalledWith('/api/pages/1/applications', { params: { page: 1, status: 'confirmed', q: '홍길동' } })
  })

  it('추가 질문이 없으면 추가 답변 칸을 숨긴다', async () => {
    const { wrapper } = await mountView(ApplicationsView, { name: 'applications', path: '/pages/1/applications' })

    expect(wrapper.text()).not.toContain('추가 답변')
  })

  it('다음 / 이전 버튼으로 페이지를 넘긴다', async () => {
    const { wrapper } = await mountView(ApplicationsView, { name: 'applications', path: '/pages/1/applications' })

    await button(wrapper, '다음').trigger('click')
    await flushPromises()
    expect(api.get).toHaveBeenLastCalledWith('/api/pages/1/applications', { params: { page: 2 } })
    expect(wrapper.text()).toContain('2 / 2')

    await button(wrapper, '이전').trigger('click')
    await flushPromises()
    expect(api.get).toHaveBeenLastCalledWith('/api/pages/1/applications', { params: { page: 1 } })
  })

  it('삭제 버튼은 확인 후 지우고 다시 불러온다', async () => {
    api.delete.mockImplementation(() => ok(null))
    const { wrapper } = await mountView(ApplicationsView, { name: 'applications', path: '/pages/1/applications' })

    await wrapper.find('button[title="삭제"]').trigger('click')
    await flushPromises()

    expect(api.delete).toHaveBeenCalledWith('/api/pages/1/applications/100')
  })
})

describe('통계 화면', () => {
  it('합계와 유입 경로별 통계를 보여준다', async () => {
    const { wrapper } = await mountView(StatsView, { name: 'stats', path: '/pages/1/stats' })

    expect(api.get).toHaveBeenCalledWith('/api/pages/1/stats', { params: { days: 14 } })
    expect(wrapper.text()).toContain('25%')
    expect(wrapper.text()).toContain('인스타그램') // utm_source 를 한국어 이름으로
  })

  it('기간을 바꾸면 다시 불러온다', async () => {
    const { wrapper } = await mountView(StatsView, { name: 'stats', path: '/pages/1/stats' })

    await wrapper.find('select').setValue('30')
    await flushPromises()

    expect(api.get).toHaveBeenLastCalledWith('/api/pages/1/stats', { params: { days: 30 } })
  })
})
