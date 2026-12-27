import { beforeEach, describe, expect, it, vi } from 'vitest'
import { button, flushPromises, mountView, ok } from './helpers'
import DashboardView from '../src/views/DashboardView.vue'

const api = vi.hoisted(() => ({ get: vi.fn(), post: vi.fn(), put: vi.fn(), delete: vi.fn() }))
vi.mock('../src/api', async (importOriginal) => ({ ...(await importOriginal()), default: api }))

function dashboard(overrides = {}) {
  return {
    days: 14,
    pages: { total: 3, published: 2 },
    visits: { value: 1200, previous: 1000, change_rate: 20 },
    unique_visitors: { value: 800, previous: 900, change_rate: -11.1 },
    applications: { value: 40, previous: 0, change_rate: null },
    conversion_rate: 5,
    daily: [
      { date: '2027-01-01', visits: 100, applications: 3 },
      { date: '2027-01-02', visits: 120, applications: 5 },
    ],
    top_pages: [{ id: 7, title: '신년 이벤트', slug: 'newyear', status: 'published', visits: 900, unique_visitors: 600, applications: 30, conversion_rate: 5 }],
    recent_applications: [{ id: 1, page_id: 7, page_title: '신년 이벤트', name: '홍*동', phone: '010-****-5678', utm_source: 'kakao', created_at: '2027-01-02T01:00:00Z' }],
    ...overrides,
  }
}

beforeEach(() => {
  vi.clearAllMocks()
  api.get.mockImplementation((url, config) => {
    if (url === '/api/dashboard') return ok({ ...dashboard(), days: config.params.days })
    return Promise.reject(new Error(`예상하지 못한 GET ${url}`))
  })
})

describe('대시보드 화면', () => {
  it('페이지별 전환율은 서버가 계산한 값(신청 / 순방문자)을 그대로 보여준다', async () => {
    api.get.mockImplementation(() => ok(dashboard({
      top_pages: [{ id: 7, title: '신년 이벤트', slug: 'newyear', status: 'published', visits: 900, unique_visitors: 240, applications: 30, conversion_rate: 12.5 }],
    })))
    const { wrapper } = await mountView(DashboardView, { name: 'dashboard', path: '/' })

    expect(wrapper.find('table').text()).toContain('12.5%')
  })

  it('KPI 와 지난 기간 대비 증감을 보여준다', async () => {
    const { wrapper } = await mountView(DashboardView, { name: 'dashboard', path: '/' })

    expect(api.get).toHaveBeenCalledWith('/api/dashboard', { params: { days: 14 } })
    expect(wrapper.text()).toContain('1,200')            // 천 단위 콤마
    expect(wrapper.text()).toContain('+20% 지난 기간 대비')
    expect(wrapper.find('.stat-card__change.is-down').text()).toContain('-11.1%')
    expect(wrapper.text()).toContain('지난 기간 기록 없음') // 증감률이 null 이면
    expect(wrapper.text()).toContain('5%')
  })

  it('추이 차트, 최근 신청(가린 정보), 방문 많은 페이지를 보여준다', async () => {
    const { wrapper } = await mountView(DashboardView, { name: 'dashboard', path: '/' })

    expect(wrapper.find('svg.chart').exists()).toBe(true)
    expect(wrapper.findAll('polyline')).toHaveLength(2)
    expect(wrapper.text()).toContain('홍*동')
    expect(wrapper.text()).toContain('카카오')
    expect(wrapper.find('a[href="/pages/7/applications"]').exists()).toBe(true)
    expect(wrapper.find('a[href="/pages/7"]').text()).toBe('신년 이벤트')
    expect(wrapper.find('a[href="/pages/7/stats"]').exists()).toBe(true)
  })

  it('기간 버튼을 누르면 다시 불러온다', async () => {
    const { wrapper } = await mountView(DashboardView, { name: 'dashboard', path: '/' })

    await button(wrapper, '7일').trigger('click')
    await flushPromises()
    expect(api.get).toHaveBeenLastCalledWith('/api/dashboard', { params: { days: 7 } })
    expect(wrapper.find('.segmented__item.is-active').text()).toBe('7일')

    await button(wrapper, '30일').trigger('click')
    await flushPromises()
    expect(api.get).toHaveBeenLastCalledWith('/api/dashboard', { params: { days: 30 } })
  })

  it('새 페이지 버튼은 목록에서 만들기 폼을 연다', async () => {
    const { wrapper, router } = await mountView(DashboardView, { name: 'dashboard', path: '/' })

    await button(wrapper, '새 페이지').trigger('click')
    await flushPromises()

    expect(router.currentRoute.value.fullPath).toBe('/pages?new=1')
  })

  it('데이터가 없으면 빈 상태 안내와 만들기 버튼을 보여준다', async () => {
    api.get.mockImplementation(() => ok(dashboard({ top_pages: [], recent_applications: [] })))
    const { wrapper, router } = await mountView(DashboardView, { name: 'dashboard', path: '/' })

    expect(wrapper.text()).toContain('아직 신청이 없습니다')
    expect(wrapper.text()).toContain('아직 페이지가 없습니다')

    await button(wrapper, '새 페이지 만들기').trigger('click')
    await flushPromises()
    expect(router.currentRoute.value.fullPath).toBe('/pages?new=1')
  })
})
