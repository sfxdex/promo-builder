import { beforeEach, describe, expect, it, vi } from 'vitest'
import { button, flushPromises, mountView, ok, validationError } from './helpers'
import PageListView from '../src/views/PageListView.vue'

const api = vi.hoisted(() => ({ get: vi.fn(), post: vi.fn(), put: vi.fn(), patch: vi.fn(), delete: vi.fn() }))
vi.mock('../src/api', async (importOriginal) => ({ ...(await importOriginal()), default: api }))
vi.mock('../src/builderOptions', async () => {
  const { builderOptions } = await import('./fixtures')
  return { getBuilderOptions: () => Promise.resolve(builderOptions) }
})

const pages = [
  { id: 1, title: '발행된 이벤트', slug: 'live', status: 'published', starts_at: null, ends_at: null, sections_count: 3, applications_count: 5 },
  { id: 2, title: '초안 이벤트', slug: 'draft', status: 'draft', starts_at: null, ends_at: null, sections_count: 0, applications_count: 0 },
]

beforeEach(() => {
  vi.clearAllMocks()
  api.get.mockImplementation(() => ok(pages))
  vi.spyOn(window, 'confirm').mockReturnValue(true)
  vi.spyOn(window, 'alert').mockImplementation(() => {})
})

describe('페이지 목록 화면', () => {
  it('목록과 각 페이지의 링크를 보여준다', async () => {
    const { wrapper } = await mountView(PageListView, { name: 'pages', path: '/pages' })

    expect(wrapper.findAll('tbody tr')).toHaveLength(2)
    expect(wrapper.find('a[href="/p/live"]').exists()).toBe(true)  // 발행된 페이지만 공개 링크
    expect(wrapper.find('a[href="/p/draft"]').exists()).toBe(false)
    expect(wrapper.find('a[href="/pages/1/applications"]').exists()).toBe(true)
    expect(wrapper.find('a[href="/pages/1/stats"]').exists()).toBe(true)
    expect(wrapper.findAll('tbody tr')[0].text()).toContain('상시') // 기간이 없으면
  })

  it('새 페이지 버튼으로 폼을 열고, 만들기를 누르면 에디터로 이동한다', async () => {
    api.post.mockImplementation(() => ok({ id: 3 }))
    const { wrapper, router } = await mountView(PageListView, { name: 'pages', path: '/pages' })

    await button(wrapper, '새 페이지').trigger('click')
    const inputs = wrapper.findAll('.create-form input')
    await inputs[0].setValue('봄 이벤트')
    await inputs[1].setValue('spring')
    await button(wrapper, '만들기').trigger('click')
    await flushPromises()

    expect(api.post).toHaveBeenCalledWith('/api/pages', { title: '봄 이벤트', slug: 'spring', template: 'event' })
    expect(router.currentRoute.value.fullPath).toBe('/pages/3')
  })

  it('만들기가 422 면 에러를 보여준다', async () => {
    api.post.mockImplementation(() => validationError({ slug: ['이미 사용 중인 주소입니다.'] }))
    const { wrapper } = await mountView(PageListView, { name: 'pages', path: '/pages' })

    await button(wrapper, '새 페이지').trigger('click')
    await button(wrapper, '만들기').trigger('click')
    await flushPromises()

    expect(wrapper.text()).toContain('이미 사용 중인 주소입니다.')
  })

  it('취소 버튼은 폼을 닫는다', async () => {
    const { wrapper } = await mountView(PageListView, { name: 'pages', path: '/pages' })

    await button(wrapper, '새 페이지').trigger('click')
    await button(wrapper, '취소').trigger('click')

    expect(wrapper.find('.create-form').exists()).toBe(false)
  })

  it('복사 버튼은 복사 후 새 페이지 에디터로 이동한다', async () => {
    api.post.mockImplementation(() => ok({ id: 9 }))
    const { wrapper, router } = await mountView(PageListView, { name: 'pages', path: '/pages' })

    await wrapper.findAll('tbody tr')[0].find('button[title="복사"]').trigger('click')
    await flushPromises()

    expect(api.post).toHaveBeenCalledWith('/api/pages/1/duplicate')
    expect(router.currentRoute.value.fullPath).toBe('/pages/9')
  })

  it('대시보드에서 새 페이지로 들어오면(?new=1) 만들기 폼이 열려 있다', async () => {
    const { wrapper } = await mountView(PageListView, { name: 'pages', path: '/pages?new=1' })

    expect(wrapper.find('.create-form').exists()).toBe(true)
  })

  it('상태 필터 버튼으로 발행됨 / 초안만 볼 수 있다', async () => {
    const { wrapper } = await mountView(PageListView, { name: 'pages', path: '/pages' })

    await wrapper.findAll('.segmented__item').find((b) => b.text().startsWith('발행됨')).trigger('click')
    expect(wrapper.findAll('tbody tr')).toHaveLength(1)
    expect(wrapper.text()).toContain('발행된 이벤트')

    await wrapper.findAll('.segmented__item').find((b) => b.text().startsWith('초안')).trigger('click')
    expect(wrapper.findAll('tbody tr')).toHaveLength(1)
    expect(wrapper.text()).toContain('초안 이벤트')

    await wrapper.findAll('.segmented__item').find((b) => b.text().startsWith('전체')).trigger('click')
    expect(wrapper.findAll('tbody tr')).toHaveLength(2)
  })

  it('검색어로 페이지를 찾는다', async () => {
    const { wrapper } = await mountView(PageListView, { name: 'pages', path: '/pages' })

    await wrapper.find('input[type="search"]').setValue('초안')
    expect(wrapper.findAll('tbody tr')).toHaveLength(1)

    await wrapper.find('input[type="search"]').setValue('없는 페이지')
    expect(wrapper.text()).toContain('조건에 맞는 페이지가 없습니다')
  })

  it('삭제 버튼은 확인 후 지우고 목록을 다시 불러온다', async () => {
    api.delete.mockImplementation(() => ok(null))
    const { wrapper } = await mountView(PageListView, { name: 'pages', path: '/pages' })

    await wrapper.findAll('tbody tr')[1].find('button[title="삭제"]').trigger('click')
    await flushPromises()

    expect(api.delete).toHaveBeenCalledWith('/api/pages/2')
    expect(api.get).toHaveBeenCalledTimes(2)
  })
})

describe('페이지가 하나도 없을 때', () => {
  beforeEach(() => {
    api.get.mockImplementation(() => ok([]))
  })

  it('빈 화면 카드만 보이고 위쪽 버튼과 필터·검색은 숨긴다', async () => {
    const { wrapper } = await mountView(PageListView, { name: 'pages', path: '/pages' })

    expect(wrapper.text()).toContain('아직 페이지가 없습니다')
    expect(wrapper.findAll('button').map((b) => b.text().trim())).not.toContain('새 페이지')
    expect(wrapper.find('.toolbar').exists()).toBe(false)
  })

  it('빈 화면의 새 페이지 만들기를 누르면 카드가 만들기 폼으로 바뀌고, 취소하면 돌아온다', async () => {
    const { wrapper } = await mountView(PageListView, { name: 'pages', path: '/pages' })

    await button(wrapper, '새 페이지 만들기').trigger('click')
    expect(wrapper.find('.create-form').exists()).toBe(true)
    expect(wrapper.text()).not.toContain('아직 페이지가 없습니다')

    await button(wrapper, '취소').trigger('click')
    expect(wrapper.find('.create-form').exists()).toBe(false)
    expect(wrapper.text()).toContain('아직 페이지가 없습니다')
  })
})
