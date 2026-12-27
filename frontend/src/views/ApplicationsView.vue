<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import api, { errorMessage } from '../api'
import { getBuilderOptions } from '../builderOptions'
import { toast } from '../toast'
import { formatDateTime, formatNumber, formatPhone, sourceLabel } from '../format'
import AppIcon from '../components/ui/AppIcon.vue'
import EmptyState from '../components/ui/EmptyState.vue'
import LoadError from '../components/ui/LoadError.vue'
import PageHeader from '../components/ui/PageHeader.vue'

const props = defineProps({ id: { type: String, required: true } })

const page = ref(null)
const result = ref(null) // 서버 data: { items: [...], pagination: { current_page, last_page, per_page, total } }
const loadError = ref('')
const statuses = ref([]) // [{ key: 'pending', label: '대기' }, ...] 서버 설정에서 받아요
const retentionNotice = ref('') // 보관 기간 안내. 법적 문구라 서버(lang/ko/legal.php)에서 받아요

// 거르기, 찾기
const statusFilter = ref('all')
const keyword = ref('')
const searchedKeyword = ref('')
const isFiltered = computed(() => statusFilter.value !== 'all' || searchedKeyword.value !== '')

// 메모를 고치고 있는 신청 id 와 입력 중인 메모
const memoEditing = ref(null)
const memoDrafts = reactive({})

// 신청 폼에 추가 질문이 있을 때만 "추가 답변" 칸을 보여줘요.
const hasAnswers = computed(() => result.value?.items.some((item) => item.answers?.length) ?? false)

// 여러 개 고르기는 배열로 와요.
function answerText(value) {
  return Array.isArray(value) ? value.join(', ') : value || '-'
}

async function load(pageNumber = 1) {
  // 거르기를 안 쓸 때는 page 만 보내요.
  const params = { page: pageNumber }
  if (statusFilter.value !== 'all') params.status = statusFilter.value
  if (searchedKeyword.value) params.q = searchedKeyword.value

  let pageRes, listRes, options
  try {
    ;[pageRes, listRes, options] = await Promise.all([
      page.value ? Promise.resolve({ data: page.value }) : api.get(`/api/pages/${props.id}`),
      api.get(`/api/pages/${props.id}/applications`, { params }),
      getBuilderOptions(),
    ])
  } catch (e) {
    loadError.value = errorMessage(e)
    return
  }
  page.value = pageRes.data
  result.value = listRes.data
  statuses.value = options.application_statuses
  retentionNotice.value = options.notices?.application_retention ?? ''
}

function changeFilter(status) {
  statusFilter.value = status
  load(1)
}

function search() {
  searchedKeyword.value = keyword.value.trim()
  load(1)
}

/** 상태나 메모 저장 (PATCH). 성공하면 그 줄만 바꿔요. */
async function updateApplication(application, changes) {
  try {
    const { data, message } = await api.patch(`/api/pages/${props.id}/applications/${application.id}`, changes)
    Object.assign(application, data)
    toast.success(message)
    return true
  } catch (e) {
    toast.error(errorMessage(e))
    return false
  }
}

function editMemo(application) {
  memoEditing.value = application.id
  memoDrafts[application.id] = application.memo || ''
}

async function saveMemo(application) {
  if (await updateApplication(application, { memo: memoDrafts[application.id] || null })) {
    memoEditing.value = null
  }
}

async function remove(application) {
  if (!confirm(`${application.name}님의 신청을 삭제하시겠습니까?\n삭제하면 되돌릴 수 없습니다.`)) return
  const { message } = await api.delete(`/api/pages/${props.id}/applications/${application.id}`)
  toast.success(message)
  await load(result.value.pagination.current_page)
}

onMounted(() => load())
</script>

<template>
  <LoadError v-if="loadError" :message="loadError" />

  <div v-else class="content">
    <PageHeader
      title="신청 목록"
      :description="page ? page.title : ''"
      :back="{ name: 'pages' }"
    >
      <a :href="`/api/pages/${id}/applications/export`" class="btn btn--secondary">
        <AppIcon name="download" :size="16" />
        CSV 다운로드
      </a>
    </PageHeader>

    <section class="card">
      <p v-if="!result" class="text-muted loading">불러오는 중...</p>

      <EmptyState v-else-if="!result.items.length && !isFiltered" title="아직 신청이 없습니다" text="광고 링크를 공유하면 신청이 여기에 쌓입니다." />

      <template v-else>
        <div class="toolbar">
          <div class="segmented" role="group" aria-label="처리 상태로 거르기">
            <button type="button" class="segmented__item" :class="{ 'is-active': statusFilter === 'all' }" @click="changeFilter('all')">전체</button>
            <button
              v-for="status in statuses"
              :key="status.key"
              type="button"
              class="segmented__item"
              :class="{ 'is-active': statusFilter === status.key }"
              @click="changeFilter(status.key)"
            >
              {{ status.label }}
            </button>
          </div>
          <form class="search-form" role="search" @submit.prevent="search">
            <input v-model="keyword" class="input" type="search" placeholder="이름 또는 전화번호" aria-label="이름 또는 전화번호로 찾기" />
            <button class="btn btn--secondary">찾기</button>
          </form>
        </div>
        <div class="toolbar toolbar--sub">
          <span class="text-muted text-sm">{{ isFiltered ? '찾은 신청' : '전체' }} <strong class="text-strong num">{{ formatNumber(result.pagination.total) }}</strong>건</span>
          <span v-if="retentionNotice" class="text-subtle text-xs">{{ retentionNotice }}</span>
        </div>

        <EmptyState v-if="!result.items.length" title="조건에 맞는 신청이 없습니다" text="다른 상태를 고르거나 검색어를 바꿔 보세요." />

        <div v-else class="table-wrap">
          <table class="table">
            <thead>
              <tr>
                <th>신청일시</th>
                <th>이름</th>
                <th>전화번호</th>
                <th>유입 경로</th>
                <th v-if="hasAnswers">추가 답변</th>
                <th>상태</th>
                <th>메모</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="application in result.items" :key="application.id">
                <td class="text-sm num">{{ formatDateTime(application.created_at) }}</td>
                <td class="text-strong">{{ application.name }}</td>
                <td class="num"><a :href="`tel:${application.phone}`">{{ formatPhone(application.phone) }}</a></td>
                <td><span class="badge badge--primary badge--plain">{{ sourceLabel(application.utm_source) }}</span></td>
                <td v-if="hasAnswers" class="answers">
                  <p v-for="answer in application.answers" :key="answer.label" class="text-sm">
                    <span class="text-muted">{{ answer.label }}</span>
                    {{ answerText(answer.value) }}
                  </p>
                </td>
                <td>
                  <select
                    class="input input--sm status-select"
                    :value="application.status"
                    :aria-label="`${application.name}님 신청 상태`"
                    @change="updateApplication(application, { status: $event.target.value })"
                  >
                    <option v-for="status in statuses" :key="status.key" :value="status.key">{{ status.label }}</option>
                  </select>
                </td>
                <td class="memo">
                  <div v-if="memoEditing === application.id" class="memo__edit">
                    <textarea v-model="memoDrafts[application.id]" class="input" rows="2" maxlength="1000" :aria-label="`${application.name}님 메모`"></textarea>
                    <div class="memo__actions">
                      <button type="button" class="btn btn--ghost btn--sm" @click="memoEditing = null">취소</button>
                      <button type="button" class="btn btn--primary btn--sm" @click="saveMemo(application)">메모 저장</button>
                    </div>
                  </div>
                  <button v-else type="button" class="memo__view" :title="`${application.name}님 메모 고치기`" @click="editMemo(application)">
                    <span v-if="application.memo" class="text-sm">{{ application.memo }}</span>
                    <span v-else class="text-subtle text-xs">메모 추가</span>
                  </button>
                </td>
                <td>
                  <div class="table__actions">
                    <button class="icon-btn icon-btn--danger" title="삭제" aria-label="삭제" @click="remove(application)">
                      <AppIcon name="trash" :size="16" />
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div v-if="result.pagination.last_page > 1" class="pagination">
          <button class="btn btn--secondary btn--sm" :disabled="result.pagination.current_page === 1" @click="load(result.pagination.current_page - 1)">이전</button>
          <span class="text-sm num">{{ result.pagination.current_page }} / {{ result.pagination.last_page }}</span>
          <button class="btn btn--secondary btn--sm" :disabled="result.pagination.current_page === result.pagination.last_page" @click="load(result.pagination.current_page + 1)">다음</button>
        </div>
      </template>
    </section>
  </div>
</template>

<style scoped>
.search-form { display: flex; gap: var(--space-2); }
.search-form .input { width: 220px; }
.toolbar--sub { padding-top: 0; }
.status-select { min-width: 84px; }
.memo { min-width: 160px; max-width: 260px; }
.memo__view { width: 100%; padding: var(--space-1) var(--space-2); border: 1px dashed transparent; border-radius: var(--radius-sm); background: none; text-align: left; color: var(--text-strong); cursor: pointer; white-space: pre-wrap; }
.memo__view:hover { border-color: var(--border-strong); }
.memo__actions { display: flex; justify-content: flex-end; gap: var(--space-1); margin-top: var(--space-1); }
.answers p { margin: 0; }
.answers p + p { margin-top: 2px; }
.loading { padding: var(--space-6); }
</style>
