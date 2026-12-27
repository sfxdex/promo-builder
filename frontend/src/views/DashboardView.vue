<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import api from '../api'
import AppIcon from '../components/ui/AppIcon.vue'
import EmptyState from '../components/ui/EmptyState.vue'
import LineChart from '../components/ui/LineChart.vue'
import PageHeader from '../components/ui/PageHeader.vue'
import StatCard from '../components/ui/StatCard.vue'
import StatusBadge from '../components/ui/StatusBadge.vue'
import { formatDateTime, formatNumber, formatPercent, formatShortDate, sourceLabel } from '../format'

const router = useRouter()
const days = ref(14)
const data = ref(null)

async function load() {
  const response = await api.get('/api/dashboard', { params: { days: days.value } })
  data.value = response.data
}

const chartLabels = computed(() => data.value.daily.map((d) => formatShortDate(d.date)))
const chartSeries = computed(() => [
  { name: '방문', values: data.value.daily.map((d) => d.visits) },
  { name: '신청', values: data.value.daily.map((d) => d.applications) },
])

const publishedRate = computed(() => {
  const { total, published } = data.value.pages
  return total ? Math.round((published / total) * 100) : 0
})

function goCreatePage() {
  router.push({ name: 'pages', query: { new: '1' } })
}

watch(days, load)
onMounted(load)
</script>

<template>
  <div class="content">
    <PageHeader title="대시보드" :description="`최근 ${days}일 동안 모든 프로모션 페이지의 방문과 신청 현황입니다.`">
      <div class="segmented" role="group" aria-label="기간">
        <button
          v-for="option in [7, 14, 30]"
          :key="option"
          type="button"
          class="segmented__item"
          :class="{ 'is-active': days === option }"
          @click="days = option"
        >
          {{ option }}일
        </button>
      </div>
      <button class="btn btn--primary" @click="goCreatePage">
        <AppIcon name="plus" :size="16" />
        새 페이지
      </button>
    </PageHeader>

    <p v-if="!data" class="text-muted">불러오는 중...</p>

    <div v-else class="stack">
      <div class="grid grid--stats">
        <StatCard label="방문" icon="eye" :value="formatNumber(data.visits.value)" :change="data.visits.change_rate" caption="지난 기간 기록 없음" />
        <StatCard label="순방문자" icon="users" :value="formatNumber(data.unique_visitors.value)" :change="data.unique_visitors.change_rate" caption="지난 기간 기록 없음" />
        <StatCard label="신청" icon="inbox" :value="formatNumber(data.applications.value)" :change="data.applications.change_rate" caption="지난 기간 기록 없음" />
        <StatCard label="전환율" icon="trend" :value="formatPercent(data.conversion_rate)" caption="신청 / 순방문자" />
      </div>

      <div class="grid grid--main">
        <section class="card">
          <header class="card__header">
            <h2 class="card__title">방문과 신청 추이</h2>
          </header>
          <div class="card__body">
            <LineChart :labels="chartLabels" :series="chartSeries" />
          </div>
        </section>

        <section class="card">
          <header class="card__header">
            <h2 class="card__title">최근 신청</h2>
            <span class="text-muted text-xs">이름과 번호는 가려서 보여요</span>
          </header>
          <div class="card__body--flush">
            <EmptyState v-if="!data.recent_applications.length" title="아직 신청이 없습니다" text="광고 링크를 공유하면 여기에 쌓입니다." />
            <RouterLink
              v-for="item in data.recent_applications"
              :key="item.id"
              :to="{ name: 'applications', params: { id: item.page_id } }"
              class="list-row"
            >
              <span class="list-row__avatar">{{ item.name.slice(0, 1) }}</span>
              <div class="list-row__body">
                <p class="text-strong text-sm">{{ item.name }} <span class="text-muted num">{{ item.phone }}</span></p>
                <p class="text-muted text-xs truncate">{{ item.page_title }} · {{ formatDateTime(item.created_at) }}</p>
              </div>
              <span class="badge badge--primary badge--plain">{{ sourceLabel(item.utm_source) }}</span>
            </RouterLink>
          </div>
        </section>
      </div>

      <section class="card">
        <header class="card__header">
          <h2 class="card__title">방문 많은 페이지</h2>
          <div class="published-summary">
            <span class="text-muted text-sm">발행 {{ data.pages.published }} / 전체 {{ data.pages.total }}</span>
            <div class="progress"><div class="progress__bar" :style="{ width: publishedRate + '%' }"></div></div>
          </div>
        </header>
        <div class="card__body--flush">
          <EmptyState v-if="!data.top_pages.length" icon="pages" title="아직 페이지가 없습니다" text="첫 프로모션 페이지를 만들어 보세요.">
            <button class="btn btn--primary btn--sm" @click="goCreatePage">새 페이지 만들기</button>
          </EmptyState>
          <div v-else class="table-wrap">
            <table class="table">
              <thead>
                <tr>
                  <th>페이지</th>
                  <th>상태</th>
                  <th class="is-num">방문</th>
                  <th class="is-num">신청</th>
                  <th class="is-num">전환율</th>
                  <th></th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="page in data.top_pages" :key="page.id">
                  <td>
                    <RouterLink :to="{ name: 'page-edit', params: { id: page.id } }" class="table__title">{{ page.title }}</RouterLink>
                    <p class="text-subtle text-xs">/p/{{ page.slug }}</p>
                  </td>
                  <td><StatusBadge :status="page.status" /></td>
                  <td class="is-num">{{ formatNumber(page.visits) }}</td>
                  <td class="is-num">{{ formatNumber(page.applications) }}</td>
                  <td class="is-num">{{ formatPercent(page.conversion_rate) }}</td>
                  <td>
                    <div class="table__actions">
                      <RouterLink :to="{ name: 'stats', params: { id: page.id } }" class="icon-btn" title="통계" aria-label="통계">
                        <AppIcon name="chart" :size="16" />
                      </RouterLink>
                    </div>
                  </td>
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
.published-summary { display: flex; align-items: center; gap: var(--space-3); }
.published-summary .progress { width: 120px; }
</style>
