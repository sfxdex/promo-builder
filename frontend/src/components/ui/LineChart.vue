<script setup>
/**
 * 날짜별 추이 선 그래프 (라이브러리 없이 SVG 로 그려요).
 * series 는 최대 2개: 첫 번째는 파란 선 + 영역, 두 번째는 초록 선.
 */
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'

const props = defineProps({
  labels: { type: Array, required: true },             // ['12-01', '12-02', ...]
  series: { type: Array, required: true },             // [{ name: '방문', values: [..] }, ...]
  height: { type: Number, default: 220 },
})

const TICK_COUNT = 4
const padding = { top: 12, right: 16, bottom: 28, left: 40 }

// 그래프를 실제 화면 폭에 맞춰 그려요. (viewBox 를 늘려서 그리면 넓은 칸에서 글자까지 커져요)
const box = ref(null)
const width = ref(640)
let observer = null

onMounted(() => {
  if (typeof ResizeObserver === 'undefined' || !box.value) return
  observer = new ResizeObserver(([entry]) => {
    width.value = Math.max(320, Math.round(entry.contentRect.width))
  })
  observer.observe(box.value)
})
onBeforeUnmount(() => observer?.disconnect())

/**
 * 눈금 간격을 1, 2, 5, 10, 20, 50 ... 중에서 골라서 정수로 고르게 나오게 해요.
 * 예) 최대 7 -> 간격 2 -> 0, 2, 4, 6, 8 / 최대 2 -> 간격 1 -> 0, 1, 2, 3, 4
 */
function niceStep(raw) {
  const power = Math.pow(10, Math.floor(Math.log10(raw)))
  const fraction = raw / power
  const nice = fraction <= 1 ? 1 : fraction <= 2 ? 2 : fraction <= 5 ? 5 : 10
  return Math.max(1, nice * power)
}

const tickStep = computed(() => {
  const max = Math.max(1, ...props.series.flatMap((s) => s.values))
  return niceStep(max / TICK_COUNT)
})

const maxValue = computed(() => tickStep.value * TICK_COUNT)

const plotWidth = computed(() => width.value - padding.left - padding.right)
const plotHeight = computed(() => props.height - padding.top - padding.bottom)

function x(index) {
  const count = Math.max(1, props.labels.length - 1)
  return padding.left + (plotWidth.value * index) / count
}

function y(value) {
  return padding.top + plotHeight.value - (plotHeight.value * value) / maxValue.value
}

const gridLines = computed(() => Array.from({ length: TICK_COUNT + 1 }, (_, i) => {
  const value = tickStep.value * i
  return { y: y(value), label: value.toLocaleString('ko-KR') }
}))

const lines = computed(() => props.series.map((s, seriesIndex) => {
  const points = s.values.map((value, i) => `${x(i)},${y(value)}`).join(' ')
  const area = `${x(0)},${y(0)} ${points} ${x(s.values.length - 1)},${y(0)}`
  return { ...s, index: seriesIndex + 1, points, area }
}))

// 아래 날짜 글자는 7개 정도만 보여줘요.
const xLabels = computed(() => {
  const every = Math.max(1, Math.ceil(props.labels.length / 7))
  const last = props.labels.length - 1
  return props.labels.map((label, i) => ({
    label,
    x: x(i),
    // 마지막 날짜는 항상 보여주고, 그 바로 앞 눈금은 너무 붙으면 빼요.
    show: i === last || (i % every === 0 && last - i >= every),
    // 양 끝 글자가 그래프 밖으로 잘리지 않게 정렬을 바꿔요.
    anchor: i === 0 ? 'start' : i === last ? 'end' : 'middle',
  }))
})
</script>

<template>
  <div ref="box">
    <div class="chart-legend">
      <span v-for="line in lines" :key="line.name" class="chart-legend__item">
        <i class="chart-legend__swatch" :class="`chart-legend__swatch--${line.index}`"></i>
        {{ line.name }}
      </span>
    </div>
    <svg class="chart" :viewBox="`0 0 ${width} ${height}`" role="img" :aria-label="series.map((s) => s.name).join(', ') + ' 추이'">
      <g v-for="grid in gridLines" :key="grid.y">
        <line class="chart__grid" :x1="padding.left" :x2="width - padding.right" :y1="grid.y" :y2="grid.y" />
        <text class="chart__axis" :x="padding.left - 8" :y="grid.y + 4" text-anchor="end">{{ grid.label }}</text>
      </g>
      <template v-for="tick in xLabels" :key="tick.x">
        <text v-if="tick.show" class="chart__axis" :x="tick.x" :y="height - 8" :text-anchor="tick.anchor">{{ tick.label }}</text>
      </template>
      <template v-for="line in lines" :key="line.name">
        <polygon v-if="line.index === 1" class="chart__area" :points="line.area" />
        <polyline class="chart__line" :class="`chart__line--${line.index}`" :points="line.points" />
        <circle
          v-for="(value, i) in line.values"
          :key="i"
          :class="`chart__dot--${line.index}`"
          :cx="x(i)"
          :cy="y(value)"
          r="3"
        >
          <title>{{ labels[i] }} {{ line.name }} {{ value.toLocaleString('ko-KR') }}</title>
        </circle>
      </template>
    </svg>
  </div>
</template>
