import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { apiError, button, flushPromises, mountView, ok, SERVER_MESSAGE, validationError } from './helpers'
import { toasts } from '../src/toast'
import { makePage, sectionTypes } from './fixtures'
import PageEditView from '../src/views/PageEditView.vue'

const api = vi.hoisted(() => ({ get: vi.fn(), post: vi.fn(), put: vi.fn(), patch: vi.fn(), delete: vi.fn() }))
vi.mock('../src/api', async (importOriginal) => ({ ...(await importOriginal()), default: api }))
vi.mock('../src/builderOptions', async () => {
  const { builderOptions } = await import('./fixtures')
  return { getBuilderOptions: () => Promise.resolve(builderOptions) }
})

const PREVIEW_HTML = '<p>미리보기 HTML</p>'

let page
let mounted = null

/** 미리보기 요청(POST .../preview)은 항상 HTML 을 돌려주고, 나머지 POST 만 handler 가 처리해요. */
function mockPost(handler = () => Promise.reject(new Error('예상하지 못한 POST'))) {
  api.post.mockImplementation((url, body) => (url.endsWith('/preview') ? ok({ html: PREVIEW_HTML }) : handler(url, body)))
}

function previewCalls() {
  return api.post.mock.calls.filter(([url]) => url === '/api/pages/1/preview')
}

afterEach(() => {
  // 자동 저장/미리보기 타이머가 다음 테스트로 넘어가지 않게 화면을 정리해요.
  mounted?.wrapper.unmount()
  mounted = null
  vi.useRealTimers()
})

beforeEach(() => {
  vi.clearAllMocks()
  page = makePage()
  mockPost()
  api.get.mockImplementation((url) => {
    if (url === '/api/pages/1') return ok(JSON.parse(JSON.stringify(page)))
    if (url === '/api/section-types') return ok(sectionTypes)
    return Promise.reject(new Error(`예상하지 못한 GET ${url}`))
  })
  vi.spyOn(window, 'confirm').mockReturnValue(true)
  vi.spyOn(window, 'alert').mockImplementation(() => {})
})

async function open() {
  mounted = await mountView(PageEditView, { name: 'page-edit', path: '/pages/1' })
  return mounted
}

/** 이 시점부터 setTimeout 만 가짜 시계로 (화면을 연 뒤에 써요) */
function useFakeTimeout() {
  vi.useFakeTimers({ toFake: ['setTimeout', 'clearTimeout'] })
}

describe('에디터 화면', () => {
  it('남의 페이지면 불러오는 중에 멈추지 않고 서버 문구를 보여준다', async () => {
    api.get.mockImplementation(() => apiError(403, 'FORBIDDEN', '이 작업을 할 권한이 없습니다.'))
    const { wrapper } = await open()

    expect(wrapper.text()).toContain('이 작업을 할 권한이 없습니다.')
    expect(wrapper.text()).not.toContain('불러오는 중')
  })

  it('페이지와 섹션 목록, 미리보기를 보여준다', async () => {
    const { wrapper } = await open()

    expect(wrapper.text()).toContain('신년 이벤트')
    expect(wrapper.findAll('.sidebar-item--section')).toHaveLength(2)
    // 미리보기는 화면 상태를 서버에 보내 받은 HTML 을 iframe 에 넣어요.
    expect(previewCalls()).toHaveLength(1)
    expect(previewCalls()[0][1]).toMatchObject({ title: '신년 이벤트', sections: expect.any(Array) })
    expect(wrapper.find('iframe').attributes('srcdoc')).toBe(PREVIEW_HTML)
  })

  it('PC / 모바일 버튼으로 미리보기 크기가 바뀐다', async () => {
    const { wrapper } = await open()
    expect(wrapper.find('.preview-frame--mobile').exists()).toBe(true)

    await button(wrapper, 'PC').trigger('click')
    expect(wrapper.find('.preview-frame--pc').exists()).toBe(true)
    expect(wrapper.find('.preview-frame--mobile').exists()).toBe(false)
    // PC 는 기본 해상도 폭(1920px)으로 그린 뒤 칸에 맞게 줄여서 보여줘요
    expect(wrapper.find('iframe').attributes('style')).toContain('width: 1920px')
    expect(wrapper.text()).toContain('1920px')

    await button(wrapper, '모바일').trigger('click')
    expect(wrapper.find('.preview-frame--mobile').exists()).toBe(true)
    expect(wrapper.find('iframe').attributes('style')).toBeUndefined()
  })

  it('PC 미리보기는 맞춤 / 100% 로 배율을 바꿀 수 있다', async () => {
    const { wrapper } = await open()
    await button(wrapper, 'PC').trigger('click')

    await button(wrapper, '100%').trigger('click')
    expect(wrapper.find('.preview-frame--actual').exists()).toBe(true)
    expect(wrapper.find('iframe').attributes('style')).not.toContain('scale')
    expect(wrapper.text()).toContain('1920px · 100%')

    await button(wrapper, '맞춤').trigger('click')
    expect(wrapper.find('.preview-frame--actual').exists()).toBe(false)
    expect(wrapper.find('iframe').attributes('style')).toContain('scale')
  })

  it('새로고침 버튼은 미리보기를 다시 그린다', async () => {
    const { wrapper } = await open()

    await wrapper.find('button[title="새로고침"]').trigger('click')
    await flushPromises()

    expect(previewCalls()).toHaveLength(2)
  })

  it('저장하기 전에도 입력한 내용이 미리보기에 반영된다', async () => {
    const { wrapper } = await open()
    await wrapper.findAll('.sidebar-item--section')[0].trigger('click')
    useFakeTimeout()

    await wrapper.find('.editor__form textarea').setValue('저장 전 내용')
    await vi.advanceTimersByTimeAsync(400)

    const [, body] = previewCalls().at(-1)
    expect(body.sections[0]).toMatchObject({ id: 10, content: expect.objectContaining({ body: '저장 전 내용' }) })
    expect(api.put).not.toHaveBeenCalled()
  })

  it('입력을 멈추면 자동으로 저장된다', async () => {
    api.put.mockImplementation((url, body) => ok({ ...page.sections[0], ...body }))
    const { wrapper } = await open()
    await wrapper.findAll('.sidebar-item--section')[0].trigger('click')
    useFakeTimeout()

    await wrapper.find('.editor__form textarea').setValue('자동 저장될 내용')
    expect(wrapper.text()).toContain('저장하지 않은 변경 사항이 있습니다')

    await vi.advanceTimersByTimeAsync(1500)
    await flushPromises()

    expect(api.put).toHaveBeenCalledWith('/api/pages/1/sections/10', {
      content: expect.objectContaining({ body: '자동 저장될 내용' }),
      is_visible: true,
    })
    expect(wrapper.text()).not.toContain('저장하지 않은 변경 사항이 있습니다')
    // 자동 저장은 알림을 띄우지 않아요.
    expect(toasts.map((t) => t.message)).not.toContain(SERVER_MESSAGE)
  })

  it('다른 섹션으로 가면 고치던 내용을 먼저 저장한다', async () => {
    api.put.mockImplementation((url, body) => ok({ ...page.sections[0], ...body }))
    const { wrapper } = await open()
    await wrapper.findAll('.sidebar-item--section')[0].trigger('click')
    await wrapper.find('.editor__form textarea').setValue('옮기기 전 내용')

    await wrapper.findAll('.sidebar-item--section')[1].trigger('click')
    await flushPromises()

    expect(api.put).toHaveBeenCalledWith('/api/pages/1/sections/10', expect.objectContaining({ content: expect.objectContaining({ body: '옮기기 전 내용' }) }))
    expect(wrapper.findAll('.sidebar-item--section')[1].classes()).toContain('is-active')
  })

  it('저장하지 않은 내용이 있으면 탭을 닫기 전에 브라우저가 물어본다', async () => {
    const { wrapper } = await open()
    await wrapper.find('.editor__form input').setValue('바뀐 제목')

    const event = new Event('beforeunload', { cancelable: true })
    window.dispatchEvent(event)

    expect(event.defaultPrevented).toBe(true)
  })

  it('페이지 설명과 공유 이미지를 설정 저장으로 보낸다', async () => {
    api.put.mockImplementation((url, body) => ok({ ...page, ...body }))
    const { wrapper } = await open()

    await wrapper.find('.settings-group--meta textarea').setValue('카카오톡에 보일 설명')
    await button(wrapper, '설정 저장').trigger('click')
    await flushPromises()

    expect(api.put).toHaveBeenCalledWith('/api/pages/1', expect.objectContaining({ og_description: '카카오톡에 보일 설명', og_image: null }))
  })

  it('페이지 설정은 묶음으로 나뉘고 위쪽 버튼으로 그 묶음에 간다', async () => {
    const { wrapper } = await open()
    const titles = wrapper.findAll('.settings-group__title').map((t) => t.text())
    expect(titles).toEqual(['기본 정보', '검색·공유', '섹션 변수', '디자인'])

    const target = wrapper.find('#settings-design').element
    target.scrollIntoView = vi.fn()
    await wrapper.findAll('.settings-nav__item').find((b) => b.text() === '디자인').trigger('click')
    expect(target.scrollIntoView).toHaveBeenCalled()
  })

  it('페이지 설정 저장 버튼은 설정을 PUT 한다', async () => {
    api.put.mockImplementation(() => ok({ ...page, title: '바뀐 제목' }))
    const { wrapper } = await open()

    await wrapper.find('.editor__form input').setValue('바뀐 제목')
    await button(wrapper, '설정 저장').trigger('click')
    await flushPromises()

    expect(api.put).toHaveBeenCalledWith('/api/pages/1', expect.objectContaining({ title: '바뀐 제목', slug: 'newyear' }))
  })

  it('변수 추가 / 삭제 버튼이 동작한다', async () => {
    const { wrapper } = await open()
    expect(wrapper.findAll('.variable-row')).toHaveLength(1)

    await button(wrapper, '변수 추가').trigger('click')
    expect(wrapper.findAll('.variable-row')).toHaveLength(2)

    await wrapper.findAll('.variable-row button')[0].trigger('click')
    expect(wrapper.findAll('.variable-row')).toHaveLength(1)
  })

  it('설정 저장이 422 면 입력창 아래에 에러를 보여준다', async () => {
    api.put.mockImplementation(() => validationError({ slug: ['이미 사용 중인 주소입니다.'] }))
    const { wrapper } = await open()

    await button(wrapper, '설정 저장').trigger('click')
    await flushPromises()

    expect(wrapper.text()).toContain('이미 사용 중인 주소입니다.')
  })

  it('섹션을 고르고 섹션 저장을 누르면 내용을 PUT 한다', async () => {
    api.put.mockImplementation((url, body) => ok({ ...page.sections[0], ...body }))
    const { wrapper } = await open()

    await wrapper.findAll('.sidebar-item--section')[0].trigger('click')
    await wrapper.find('.editor__form textarea').setValue('바뀐 내용')
    expect(wrapper.text()).toContain('저장하지 않은 변경 사항이 있습니다')

    await button(wrapper, '섹션 저장').trigger('click')
    await flushPromises()

    expect(api.put).toHaveBeenCalledWith('/api/pages/1/sections/10', {
      content: expect.objectContaining({ body: '바뀐 내용' }),
      is_visible: true,
    })
    expect(wrapper.text()).not.toContain('저장하지 않은 변경 사항이 있습니다')
  })

  it('섹션 추가 버튼은 고른 에셋으로 섹션을 만든다', async () => {
    mockPost(() => ok({ id: 12, type: 'faq', sort_order: 3, is_visible: true, content: { title: 'FAQ', items: [] } }))
    const { wrapper } = await open()

    // 섹션 추가를 누르면 에셋 팝업이 뜨고, 고른 에셋으로 섹션이 만들어지면 팝업이 닫혀요.
    await button(wrapper, '섹션 추가').trigger('click')
    const faqCard = wrapper.findAll('.section-gallery__item').find((item) => item.text().includes('자주 묻는 질문'))
    await faqCard.trigger('click')
    await flushPromises()

    expect(api.post).toHaveBeenCalledWith('/api/pages/1/sections', { type: 'faq' })
    expect(wrapper.findAll('.sidebar-item--section')).toHaveLength(3)
    expect(wrapper.find('[role="dialog"]').exists()).toBe(false)
  })

  it('섹션을 끌어다 놓으면 순서를 바꿔서 PUT 한다', async () => {
    api.put.mockImplementation((url, body) => ok(body.ids.map((id) => page.sections.find((s) => s.id === id))))
    const { wrapper } = await open()
    const items = wrapper.findAll('.sidebar-item--section')

    await items[1].trigger('dragstart')
    await items[0].trigger('drop')
    await flushPromises()

    expect(api.put).toHaveBeenCalledWith('/api/pages/1/sections-order', { ids: [11, 10] })
  })

  it('순서를 바꾸면 옮긴 섹션을 표시하고 되돌리기로 처음 순서로 돌아간다', async () => {
    api.put.mockImplementation((url, body) => ok(body.ids.map((id) => page.sections.find((s) => s.id === id)), { message: '순서를 변경했습니다.' }))
    const { wrapper } = await open()

    await wrapper.findAll('button[title="아래로"]')[0].trigger('click')
    await flushPromises()

    const items = wrapper.findAll('.sidebar-item--section')
    expect(items[1].classes()).toContain('is-moved')
    expect(items[1].text()).toContain('옮김')
    expect(wrapper.find('.order-notice').text()).toContain('순서를 변경했습니다.')

    await button(wrapper, '되돌리기').trigger('click')
    await flushPromises()

    expect(api.put).toHaveBeenLastCalledWith('/api/pages/1/sections-order', { ids: [10, 11] })
    expect(wrapper.find('.order-notice').exists()).toBe(false)
    expect(wrapper.findAll('.sidebar-item.is-moved')).toHaveLength(0)
  })

  it('표시 지우기는 옮김 표시만 없앤다', async () => {
    api.put.mockImplementation((url, body) => ok(body.ids.map((id) => page.sections.find((s) => s.id === id)), { message: '순서를 변경했습니다.' }))
    const { wrapper } = await open()

    await wrapper.findAll('button[title="아래로"]')[0].trigger('click')
    await flushPromises()
    await button(wrapper, '표시 지우기').trigger('click')

    expect(wrapper.findAll('.sidebar-item.is-moved')).toHaveLength(0)
    expect(api.put).toHaveBeenCalledTimes(1)
  })

  it('미리보기를 스크롤하면 보고 있는 섹션을 왼쪽에 표시한다', async () => {
    const { wrapper } = await open()
    const frame = wrapper.find('iframe').element
    const doc = frame.contentDocument
    doc.body.innerHTML = '<div data-section-id="10"></div><div data-section-id="11"></div>'
    const [first, second] = doc.querySelectorAll('[data-section-id]')
    first.getBoundingClientRect = () => ({ top: -500 })
    second.getBoundingClientRect = () => ({ top: -5 })

    await wrapper.find('iframe').trigger('load')
    frame.contentWindow.dispatchEvent(new Event('scroll'))
    await new Promise((resolve) => setTimeout(resolve, 30))
    await flushPromises()

    const viewing = wrapper.findAll('.sidebar-item.is-viewing')
    expect(viewing).toHaveLength(1)
    expect(viewing[0].text()).toContain('보는 중')
    expect(viewing[0].attributes('data-id')).toBe('11')
  })

  it('복제 버튼은 섹션을 복제해서 바로 아래에 붙인다', async () => {
    mockPost(() => ok({ ...page.sections[0], id: 30 }))
    const { wrapper } = await open()

    await wrapper.findAll('button[title="복제"]')[0].trigger('click')
    await flushPromises()

    expect(api.post).toHaveBeenCalledWith('/api/pages/1/sections/10/duplicate')
    expect(wrapper.findAll('.sidebar-item--section')).toHaveLength(3)
    expect(wrapper.findAll('.sidebar-item--section')[1].classes()).toContain('is-active')
  })

  it('디자인의 버튼색과 글꼴을 설정 저장으로 보낸다', async () => {
    api.put.mockImplementation((url, body) => ok({ ...page, ...body }))
    const { wrapper } = await open()

    await wrapper.find('.color-row .input').setValue('#8b5e34')
    await wrapper.find('select[class="input"]').setValue('noto_serif')
    await wrapper.find('select[name="apply_layout"]').setValue('sticky')
    await button(wrapper, '설정 저장').trigger('click')
    await flushPromises()

    expect(api.put).toHaveBeenCalledWith('/api/pages/1', expect.objectContaining({
      theme: { primary_color: '#8b5e34', font: 'noto_serif', apply_layout: 'sticky' },
    }))
  })

  it('섹션 추가 팝업은 에셋마다 모양 그림을 보여주고, ESC 나 닫기 버튼으로 닫힌다', async () => {
    const { wrapper } = await open()

    await button(wrapper, '섹션 추가').trigger('click')
    expect(wrapper.find('[role="dialog"]').exists()).toBe(true)
    expect(wrapper.findAll('.section-gallery__item .thumb')).toHaveLength(sectionTypes.length)

    document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape' }))
    await flushPromises()
    expect(wrapper.find('[role="dialog"]').exists()).toBe(false)

    await button(wrapper, '섹션 추가').trigger('click')
    await wrapper.find('[role="dialog"] button[aria-label="닫기"]').trigger('click')
    expect(wrapper.find('[role="dialog"]').exists()).toBe(false)
  })

  it('신청폼 섹션이 이미 있으면 섹션 추가 목록에서 신청폼을 고를 수 없다', async () => {
    page.sections.push({ id: 20, type: 'apply_form', sort_order: 3, is_visible: true, content: { title: '신청' } })
    api.get.mockImplementation((url) => {
      if (url === '/api/pages/1') return ok(JSON.parse(JSON.stringify(page)))
      if (url === '/api/section-types') return ok([...sectionTypes, { key: 'apply_form', label: '신청 폼', description: '', fields: [] }])
      return Promise.reject(new Error(`예상하지 못한 GET ${url}`))
    })
    const { wrapper } = await open()

    await button(wrapper, '섹션 추가').trigger('click')
    const applyItem = wrapper.findAll('.section-gallery__item').find((item) => item.text().includes('신청 폼'))

    expect(applyItem.attributes('disabled')).toBeDefined()
    expect(applyItem.text()).toContain('페이지에 하나만 넣을 수 있습니다')
  })

  it('섹션 추가가 거절되면 서버 문구를 알려준다', async () => {
    mockPost(() => apiError(422, 'APPLY_FORM_ALREADY_EXISTS', '신청 폼은 페이지에 하나만 넣을 수 있습니다.'))
    const { wrapper } = await open()

    await button(wrapper, '섹션 추가').trigger('click')
    await wrapper.findAll('.section-gallery__item')[0].trigger('click')
    await flushPromises()

    expect(toasts.map((t) => t.message)).toContain('신청 폼은 페이지에 하나만 넣을 수 있습니다.')
    expect(wrapper.findAll('.sidebar-item--section')).toHaveLength(2)
  })

  it('크게 보기 버튼은 미리보기만 넓게 보여준다', async () => {
    const { wrapper } = await open()

    await wrapper.find('button[title="크게 보기"]').trigger('click')
    expect(wrapper.find('.editor--wide-preview').exists()).toBe(true)

    await wrapper.find('button[title="편집 화면으로"]').trigger('click')
    expect(wrapper.find('.editor--wide-preview').exists()).toBe(false)
  })

  it('아래로 버튼은 순서를 바꿔서 PUT 한다', async () => {
    api.put.mockImplementation((url, body) => ok(body.ids.map((id) => page.sections.find((s) => s.id === id))))
    const { wrapper } = await open()

    await wrapper.findAll('button[title="아래로"]')[0].trigger('click')
    await flushPromises()

    expect(api.put).toHaveBeenCalledWith('/api/pages/1/sections-order', { ids: [11, 10] })
    expect(wrapper.findAll('.sidebar-item--section')[0].text()).toContain('자주 묻는 질문')
  })

  it('위로 버튼은 맨 위 섹션에서는 아무것도 하지 않는다', async () => {
    const { wrapper } = await open()

    await wrapper.findAll('button[title="위로"]')[0].trigger('click')
    await flushPromises()

    expect(api.put).not.toHaveBeenCalled()
  })

  it('숨기기 버튼은 is_visible 을 false 로 바꾼다', async () => {
    api.put.mockImplementation((url, body) => ok({ ...page.sections[0], is_visible: body.is_visible }))
    const { wrapper } = await open()

    await wrapper.findAll('button[title="숨기기"]')[0].trigger('click')
    await flushPromises()

    expect(api.put).toHaveBeenCalledWith('/api/pages/1/sections/10', expect.objectContaining({ is_visible: false }))
    expect(wrapper.findAll('.sidebar-item--section')[0].classes()).toContain('is-hidden')
  })

  it('섹션 삭제 버튼은 확인 후 DELETE 한다', async () => {
    api.delete.mockImplementation(() => ok(null))
    const { wrapper } = await open()

    await wrapper.findAll('.sidebar-item--section button[title="삭제"]')[0].trigger('click')
    await flushPromises()

    expect(window.confirm).toHaveBeenCalled()
    expect(api.delete).toHaveBeenCalledWith('/api/pages/1/sections/10')
    expect(wrapper.findAll('.sidebar-item--section')).toHaveLength(1)
  })

  it('삭제 확인에서 취소하면 지우지 않는다', async () => {
    window.confirm.mockReturnValue(false)
    const { wrapper } = await open()

    await wrapper.findAll('.sidebar-item--section button[title="삭제"]')[0].trigger('click')

    expect(api.delete).not.toHaveBeenCalled()
  })

  it('발행하기 버튼은 publish 를 호출한다', async () => {
    mockPost(() => ok({ ...page, status: 'published' }))
    const { wrapper } = await open()

    await button(wrapper, '발행하기').trigger('click')
    await flushPromises()

    expect(api.post).toHaveBeenCalledWith('/api/pages/1/publish')
    expect(wrapper.text()).toContain('발행됨')
    // 결과 문구는 화면에 직접 쓰지 않고 서버가 준 message 를 보여줘요.
    expect(toasts.map((t) => t.message)).toContain(SERVER_MESSAGE)
  })

  it('발행된 페이지는 발행 취소, 공개 페이지, 주소 복사가 동작한다', async () => {
    page = makePage({ status: 'published' })
    const writeText = vi.fn().mockResolvedValue()
    Object.defineProperty(navigator, 'clipboard', { value: { writeText }, configurable: true })
    mockPost(() => ok({ ...page, status: 'draft' }))
    const { wrapper } = await open()

    expect(wrapper.find('a[href$="/p/newyear"]').exists()).toBe(true)

    await button(wrapper, '공개 주소 복사').trigger('click')
    await flushPromises()
    expect(writeText).toHaveBeenCalledWith(expect.stringMatching(/\/p\/newyear$/))

    await button(wrapper, '인스타그램 링크 복사').trigger('click')
    await flushPromises()
    expect(writeText).toHaveBeenCalledWith(expect.stringContaining('/p/newyear?utm_source=instagram'))

    await button(wrapper, '발행 취소').trigger('click')
    await flushPromises()
    expect(api.post).toHaveBeenCalledWith('/api/pages/1/unpublish')
    expect(wrapper.text()).toContain('초안')
  })
})
