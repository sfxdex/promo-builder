<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import api, { errorMessage } from '../api'
import { formatNumber, formatPercent, formatShortDate, sourceLabel } from '../format'
import EmptyState from '../components/ui/EmptyState.vue'
import LineChart from '../components/ui/LineChart.vue'
import LoadError from '../components/ui/LoadError.vue'
import PageHeader from '../components/ui/PageHeader.vue'
import StatCard from '../components/ui/StatCard.vue'

const props = defineProps({ id: { type: String, required: true } })

const page = ref(null)
const stats = ref(null)
const loadError = ref('')
const days = ref(14)

async function load() {
  let pageRes, statsRes
  try {
    ;[pageRes, statsRes] = await Promise.all([
      page.value ? Promise.resolve({ data: page.value }) : api.get(`/api/pages/${props.id}`),
      api.get(`/api/pages/${props.id}/stats`, { params: { days: days.value } }),
    ])
  } catch (e) {
    loadError.value = errorMessage(e)
    return
  }
  page.value = pageRes.data
  stats.value = statsRes.data
}

const chartLabels = computed(() => stats.value.daily.map((d) => formatShortDate(d.date)))
const chartSeries = computed(() => [
  { name: '방문', values: stats.value.daily.map((d) => d.visits) },
  { name: '신청', values: stats.value.daily.map((d) => d.applications) },
])

// 유입 경로별 방문 비중 막대
const totalVisits = computed(() => Math.max(1, stats.value.total.visits))

watch(days, load)
onMounted(load)
</script>

<template>
  <LoadError v-if="loadError" :message="loadError" />

  <div v-else class="content">
    <PageHeader title="통계" :description="page ? page.title : ''" :back="{ name: 'pages' }">
      <select v-model.number="days" class="input input--auto" aria-label="기간">
        <option :value="7">최근 7일</option>
        <option :value="14">최근 14일</option>
        <option :value="30">최근 30일</option>
        <option :value="90">최근 90일</option>
      </select>
    </PageHeader>

    <p v-if="!stats" class="text-muted">불러오는 중...</p>

    <div v-else class="stack">
      <div class="grid grid--stats">
        <StatCard label="방문" icon="eye" :value="formatNumber(stats.total.visits)" />
        <StatCard label="순방문자" icon="users" :value="formatNumber(stats.total.unique_visitors)" />
        <StatCard label="신청" icon="inbox" :value="formatNumber(stats.total.applications)" />
        <StatCard label="전환율" icon="trend" :value="formatPercent(stats.total.conversion_rate)" caption="신청 / 순방문자" />
      </div>

      <section class="card">
        <header class="card__header">
          <h2 class="card__title">날짜별 추이</h2>
        </header>
        <div class="card__body">
          <LineChart :labels="chartLabels" :series="chartSeries" />
        </div>
      </section>

      <section class="card">
        <header class="card__header">
          <h2 class="card__title">유입 경로별</h2>
          <span class="text-muted text-xs">광고 링크의 utm_source 기준</span>
        </header>
        <div class="card__body--flush">
          <EmptyState v-if="!stats.by_source.length" icon="chart" title="아직 방문 기록이 없습니다" text="페이지를 발행하고 광고 링크를 공유해 보세요." />
          <div v-else class="table-wrap">
            <table class="table">
              <thead>
                <tr>
                  <th>유입 경로</th>
                  <th>방문 비중</th>
                  <th class="is-num">방문</th>
                  <th class="is-num">순방문자</th>
                  <th class="is-num">신청</th>
                  <th class="is-num">전환율</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="row in stats.by_source" :key="row.source">
                  <td class="text-strong">{{ sourceLabel(row.source) }}</td>
                  <td class="share">
                    <div class="progress"><div class="progress__bar" :style="{ width: (row.visits / totalVisits) * 100 + '%' }"></div></div>
                  </td>
                  <td class="is-num">{{ formatNumber(row.visits) }}</td>
                  <td class="is-num">{{ formatNumber(row.unique_visitors) }}</td>
                  <td class="is-num">{{ formatNumber(row.applications) }}</td>
                  <td class="is-num">{{ formatPercent(row.conversion_rate) }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </section>
    </div>
  </div>
</template>

<style scoped>
.share { width: 30%; }
</style>
