<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api, { errorMessage, validationErrors } from '../api'
import { getBuilderOptions } from '../builderOptions'
import { toast } from '../toast'
import { formatNumber, formatPeriod } from '../format'
import AppIcon from '../components/ui/AppIcon.vue'
import EmptyState from '../components/ui/EmptyState.vue'
import PageHeader from '../components/ui/PageHeader.vue'
import StatusBadge from '../components/ui/StatusBadge.vue'

const route = useRoute()
const router = useRouter()

const pages = ref([])
const loading = ref(true)
// 대시보드의 "새 페이지" 버튼으로 들어오면 만들기 폼을 바로 열어요. (?new=1)
const showCreate = ref(route.query.new === '1')
const form = reactive({ title: '', slug: '', template: 'event' })
// 시작 구성 (빈 페이지, 이벤트 기본 구성 ...) 목록은 서버 설정에서 받아요.
const templates = ref([])
const errors = ref({})
const filter = ref('all')
const keyword = ref('')

// 페이지가 하나도 없으면 빈 화면 카드 하나만 보여요. 버튼과 필터가 여러 개 겹치지 않게.
const isEmpty = computed(() => !loading.value && !pages.value.length)

const filters = [
  { value: 'all', label: '전체' },
  { value: 'published', label: '발행됨' },
  { value: 'draft', label: '초안' },
]

const filteredPages = computed(() => pages.value.filter((page) => {
  const matchStatus = filter.value === 'all' || page.status === filter.value
  const text = keyword.value.trim().toLowerCase()
  const matchKeyword = !text || page.title.toLowerCase().includes(text) || page.slug.includes(text)
  return matchStatus && matchKeyword
}))

function countOf(status) {
  return status === 'all' ? pages.value.length : pages.value.filter((p) => p.status === status).length
}

async function loadPages() {
  loading.value = true
  const [{ data }, options] = await Promise.all([api.get('/api/pages'), getBuilderOptions()])
  pages.value = data
  templates.value = options.templates
  loading.value = false
}

async function createPage() {
  errors.value = {}
  try {
    const { data } = await api.post('/api/pages', form)
    router.push({ name: 'page-edit', params: { id: data.id } })
  } catch (e) {
    errors.value = validationErrors(e)
    if (!Object.keys(errors.value).length) toast.error(errorMessage(e))
  }
}

async function duplicatePage(page) {
  if (!confirm(`'${page.title}' 페이지를 복사하시겠습니까?\n복사본은 초안으로 만들어집니다.`)) return
  const { data } = await api.post(`/api/pages/${page.id}/duplicate`)
  router.push({ name: 'page-edit', params: { id: data.id } })
}

async function deletePage(page) {
  if (!confirm(`'${page.title}' 페이지를 삭제하시겠습니까?\n섹션, 신청 정보, 방문 기록도 함께 삭제되며 되돌릴 수 없습니다.`)) return
  const { message } = await api.delete(`/api/pages/${page.id}`)
  toast.success(message)
  await loadPages()
}

onMounted(loadPages)
</script>

<template>
  <div class="content">
    <PageHeader title="프로모션 페이지" description="페이지를 만들고, 발행하고, 신청과 통계를 확인합니다.">
      <button v-if="!isEmpty" class="btn btn--primary" @click="showCreate = !showCreate">
        <AppIcon name="plus" :size="16" />
        새 페이지
      </button>
    </PageHeader>

    <form v-if="showCreate" class="card create-form" @submit.prevent="createPage">
      <div class="card__header">
        <h2 class="card__title">새 페이지 만들기</h2>
      </div>
      <div class="card__body">
        <div class="field-row">
          <label class="field">
            <span class="field__label">제목</span>
            <input v-model="form.title" class="input" :class="{ 'is-invalid': errors.title }" placeholder="예) 신년 맞이 등록 이벤트" />
            <span v-if="errors.title" class="field__error">{{ errors.title[0] }}</span>
          </label>
          <label class="field">
            <span class="field__label">주소</span>
            <div class="input-group">
              <span class="input-group__addon">/p/</span>
              <input v-model="form.slug" class="input" :class="{ 'is-invalid': errors.slug }" placeholder="newyear-2027" />
            </div>
            <span v-if="errors.slug" class="field__error">{{ errors.slug[0] }}</span>
            <span v-else class="field__hint">영문, 숫자, -, _ 만 사용할 수 있습니다.</span>
          </label>
        </div>
        <label class="field">
          <span class="field__label">시작 구성</span>
          <select v-model="form.template" class="input" aria-label="시작 구성">
            <option v-for="template in templates" :key="template.key" :value="template.key">{{ template.label }}</option>
          </select>
          <span class="field__hint">이벤트 기본 구성으로 시작하면 자주 쓰는 섹션이 미리 들어갑니다. 나중에 자유롭게 바꿀 수 있습니다.</span>
        </label>
        <div class="create-form__actions">
          <button type="button" class="btn btn--secondary" @click="showCreate = false">취소</button>
          <button class="btn btn--primary">만들기</button>
        </div>
      </div>
    </form>

    <section v-if="!(isEmpty && showCreate)" class="card">
      <div v-if="!isEmpty" class="toolbar">
        <div class="segmented" role="group" aria-label="상태">
          <button
            v-for="item in filters"
            :key="item.value"
            type="button"
            class="segmented__item"
            :class="{ 'is-active': filter === item.value }"
            @click="filter = item.value"
          >
            {{ item.label }} <span class="text-subtle">{{ countOf(item.value) }}</span>
          </button>
        </div>
        <input v-model="keyword" class="input input--auto search" type="search" placeholder="제목이나 주소로 찾기" aria-label="검색" />
      </div>

      <p v-if="loading" class="text-muted loading">불러오는 중...</p>

      <EmptyState v-else-if="isEmpty" icon="pages" title="아직 페이지가 없습니다" text="첫 프로모션 페이지를 만들어 보세요.">
        <button class="btn btn--primary btn--sm" @click="showCreate = true">새 페이지 만들기</button>
      </EmptyState>

      <EmptyState v-else-if="!filteredPages.length" icon="pages" title="조건에 맞는 페이지가 없습니다" text="필터나 검색어를 바꿔 보세요." />

      <div v-else class="table-wrap">
        <table class="table">
          <thead>
            <tr>
              <th>페이지</th>
              <th>상태</th>
              <th>기간</th>
              <th class="is-num">섹션</th>
              <th class="is-num">신청</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="page in filteredPages" :key="page.id">
              <td>
                <RouterLink :to="{ name: 'page-edit', params: { id: page.id } }" class="table__title">{{ page.title }}</RouterLink>
                <p class="text-subtle text-xs">/p/{{ page.slug }}</p>
              </td>
              <td><StatusBadge :status="page.status" /></td>
              <td class="text-sm num nowrap" :class="{ 'text-muted': !page.starts_at && !page.ends_at }">{{ formatPeriod(page.starts_at, page.ends_at) }}</td>
              <td class="is-num">{{ formatNumber(page.sections_count) }}</td>
              <td class="is-num">{{ formatNumber(page.applications_count) }}</td>
              <td>
                <div class="table__actions">
                  <a v-if="page.status === 'published'" :href="`/p/${page.slug}`" target="_blank" class="icon-btn" title="공개 페이지" aria-label="공개 페이지">
                    <AppIcon name="external" :size="16" />
                  </a>
                  <RouterLink :to="{ name: 'page-edit', params: { id: page.id } }" class="icon-btn" title="편집" aria-label="편집">
                    <AppIcon name="edit" :size="16" />
                  </RouterLink>
                  <RouterLink :to="{ name: 'applications', params: { id: page.id } }" class="icon-btn" title="신청 목록" aria-label="신청 목록">
                    <AppIcon name="inbox" :size="16" />
                  </RouterLink>
                  <RouterLink :to="{ name: 'stats', params: { id: page.id } }" class="icon-btn" title="통계" aria-label="통계">
                    <AppIcon name="chart" :size="16" />
                  </RouterLink>
                  <button class="icon-btn" title="복사" aria-label="복사" @click="duplicatePage(page)">
                    <AppIcon name="copy" :size="16" />
                  </button>
                  <button class="icon-btn icon-btn--danger" title="삭제" aria-label="삭제" @click="deletePage(page)">
                    <AppIcon name="trash" :size="16" />
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>
  </div>
</template>

<style scoped>
.create-form { margin-bottom: var(--space-5); }
.create-form__actions { display: flex; justify-content: flex-end; gap: var(--space-2); }
.search { width: 240px; }
.loading { padding: var(--space-6); }
</style>
