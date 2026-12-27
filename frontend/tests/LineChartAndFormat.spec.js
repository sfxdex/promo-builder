import { describe, expect, it } from 'vitest'
import { mount } from '@vue/test-utils'
import LineChart from '../src/components/ui/LineChart.vue'
import { formatPeriod } from '../src/format'

function yLabels(wrapper) {
  return wrapper.findAll('text[text-anchor="end"]').map((t) => t.text())
}

describe('추이 그래프 (LineChart)', () => {
  it('세로축 눈금이 고른 정수 간격으로 나온다', () => {
    const wrapper = mount(LineChart, {
      props: { labels: ['01.01', '01.02', '01.03'], series: [{ name: '방문', values: [0, 7, 3] }] },
    })
    // 최대 7 -> 간격 2
    expect(yLabels(wrapper).slice(0, 5)).toEqual(['0', '2', '4', '6', '8'])
  })

  it('값이 작아도 소수 눈금이 생기지 않는다', () => {
    const wrapper = mount(LineChart, {
      props: { labels: ['01.01', '01.02'], series: [{ name: '방문', values: [0, 2] }] },
    })
    expect(yLabels(wrapper).slice(0, 5)).toEqual(['0', '1', '2', '3', '4'])
  })

  it('양 끝 날짜는 잘리지 않게 안쪽으로 정렬한다', () => {
    const labels = ['12.12', '12.13', '12.14']
    const wrapper = mount(LineChart, { props: { labels, series: [{ name: '방문', values: [1, 2, 3] }] } })
    expect(wrapper.find('text[text-anchor="start"]').text()).toBe('12.12')
    const ends = wrapper.findAll('text[text-anchor="end"]').map((t) => t.text())
    expect(ends).toContain('12.14')
  })
})

describe('기간 표시 (formatPeriod)', () => {
  it('시작/종료 유무에 따라 다르게 보여준다', () => {
    expect(formatPeriod(null, null)).toBe('상시')
    expect(formatPeriod('2026-12-22T00:00:00', null)).toBe('2026.12.22 ~')
    expect(formatPeriod(null, '2026-12-31T00:00:00')).toBe('~ 2026.12.31')
    expect(formatPeriod('2026-12-22T00:00:00', '2026-12-31T00:00:00')).toBe('2026.12.22 ~ 2026.12.31')
  })
})
