import { beforeEach, describe, expect, it, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import { button, flushPromises, ok } from './helpers'
import FieldInput from '../src/components/FieldInput.vue'

const api = vi.hoisted(() => ({ get: vi.fn(), post: vi.fn(), put: vi.fn(), delete: vi.fn() }))
vi.mock('../src/api', async (importOriginal) => ({ ...(await importOriginal()), default: api }))

beforeEach(() => vi.clearAllMocks())

const listField = {
  name: 'items',
  label: '질문',
  type: 'list',
  max: 3,
  fields: [{ name: 'question', label: '질문', type: 'text' }],
}

function lastValue(wrapper) {
  const events = wrapper.emitted('update:modelValue')
  return events[events.length - 1][0]
}

describe('입력 항목 (FieldInput)', () => {
  it('리스트 추가 버튼은 빈 항목을 붙인다', async () => {
    const wrapper = mount(FieldInput, { props: { field: listField, modelValue: [{ question: 'A' }] } })

    await button(wrapper, '질문 추가').trigger('click')

    expect(lastValue(wrapper)).toEqual([{ question: 'A' }, { question: '' }])
  })

  it('새 항목의 고르는 칸은 정해진 기본값으로 시작한다', async () => {
    const field = {
      name: 'questions',
      label: '추가 질문',
      type: 'list',
      max: 10,
      fields: [
        { name: 'label', label: '질문', type: 'text' },
        { name: 'type', label: '답변 종류', type: 'select', default: 'short_text', options: [{ value: 'short_text', label: '짧은 글' }] },
      ],
    }
    const wrapper = mount(FieldInput, { props: { field, modelValue: [] } })

    await button(wrapper, '추가 질문 추가').trigger('click')

    expect(lastValue(wrapper)).toEqual([{ label: '', type: 'short_text' }])
  })

  it('최대 개수가 되면 추가 버튼이 사라진다', () => {
    const wrapper = mount(FieldInput, { props: { field: listField, modelValue: [{}, {}, {}] } })

    expect(wrapper.findAll('button').some((b) => b.text() === '질문 추가')).toBe(false)
  })

  it('리스트 위/아래/삭제 버튼이 동작한다', async () => {
    const items = [{ question: 'A' }, { question: 'B' }]
    const wrapper = mount(FieldInput, { props: { field: listField, modelValue: items } })

    await wrapper.findAll('button[title="아래로"]')[0].trigger('click')
    expect(lastValue(wrapper)).toEqual([{ question: 'B' }, { question: 'A' }])

    await wrapper.findAll('button[title="위로"]')[1].trigger('click')
    expect(lastValue(wrapper)).toEqual([{ question: 'B' }, { question: 'A' }])

    await wrapper.findAll('button[title="삭제"]')[0].trigger('click')
    expect(lastValue(wrapper)).toEqual([{ question: 'B' }])
  })

  it('이미지 올리기는 업로드 후 주소를 넘겨준다', async () => {
    api.post.mockImplementation(() => ok({ url: '/storage/uploads/a.jpg' }))
    const wrapper = mount(FieldInput, { props: { field: { name: 'image', label: '이미지', type: 'image' }, modelValue: '' } })

    const input = wrapper.find('input[type="file"]')
    const file = new File(['x'], 'a.jpg', { type: 'image/jpeg' })
    Object.defineProperty(input.element, 'files', { value: [file] })
    await input.trigger('change')
    await flushPromises()

    expect(api.post).toHaveBeenCalledWith('/api/uploads', expect.any(FormData))
    expect(lastValue(wrapper)).toBe('/storage/uploads/a.jpg')
  })

  it('보관함에서 고르기는 예전에 올린 이미지를 골라 넣는다', async () => {
    api.get.mockImplementation(() => ok({ items: [{ id: 1, url: '/storage/uploads/old.jpg', original_name: 'old.jpg' }], pagination: {} }))
    const field = { name: 'image', label: '이미지', type: 'image' }
    const wrapper = mount(FieldInput, { props: { field, modelValue: '' } })

    await button(wrapper, '보관함에서 고르기').trigger('click')
    await flushPromises()
    expect(api.get).toHaveBeenCalledWith('/api/uploads')

    await wrapper.find('.image-library__item').trigger('click')
    expect(lastValue(wrapper)).toBe('/storage/uploads/old.jpg')
    expect(wrapper.find('.image-library').exists()).toBe(false)
  })

  it('보관함이 비어 있으면 안내를 보여준다', async () => {
    api.get.mockImplementation(() => ok({ items: [], pagination: {} }))
    const wrapper = mount(FieldInput, { props: { field: { name: 'image', label: '이미지', type: 'image' }, modelValue: '' } })

    await button(wrapper, '보관함에서 고르기').trigger('click')
    await flushPromises()

    expect(wrapper.text()).toContain('아직 올린 이미지가 없습니다.')
  })

  it('이미지 지우기 버튼은 빈 값으로 바꾼다', async () => {
    const wrapper = mount(FieldInput, { props: { field: { name: 'image', label: '이미지', type: 'image' }, modelValue: '/storage/a.jpg' } })

    await button(wrapper, '지우기').trigger('click')

    expect(lastValue(wrapper)).toBe('')
  })

  it('검증 에러가 있으면 보여준다', () => {
    const wrapper = mount(FieldInput, {
      props: {
        field: { name: 'title', label: '제목', type: 'text' },
        modelValue: '',
        errors: { 'content.title': ['제목은 필수예요.'] },
        errorKey: 'content.title',
      },
    })

    expect(wrapper.text()).toContain('제목은 필수예요.')
  })
})
