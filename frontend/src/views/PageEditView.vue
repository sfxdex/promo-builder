<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue'
import { onBeforeRouteLeave } from 'vue-router'
import api, { errorMessage, validationErrors } from '../api'
import { getBuilderOptions } from '../builderOptions'
import FieldInput from '../components/FieldInput.vue'
import SectionForm from '../components/SectionForm.vue'
import AppIcon from '../components/ui/AppIcon.vue'
import AppModal from '../components/ui/AppModal.vue'
import SectionThumb from '../components/SectionThumb.vue'
import LoadError from '../components/ui/LoadError.vue'
import StatusBadge from '../components/ui/StatusBadge.vue'
import { toast } from '../toast'
import { MESSAGES } from '../messages'

const props = defineProps({ id: { type: String, required: true } })

// 입력을 멈추고 이만큼 지나면 미리보기를 다시 그리고(ms), 자동 저장해요.
const PREVIEW_DELAY = 400
const AUTOSAVE_DELAY = 1500

const page = ref(null)
const sections = ref([])
const sectionTypes = ref([])
const loading = ref(true)
const loadError = ref('')

// 왼쪽에서 고른 것: 'settings' 또는 섹션 id
const selected = ref('settings')

// 페이지 설정 묶음. 위쪽 버튼을 누르면 그 묶음으로 스크롤해요.
const settingsGroups = computed(() => [
  { key: 'basic', label: '기본 정보' },
  { key: 'meta', label: '검색·공유' },
  { key: 'variables', label: '섹션 변수' },
  { key: 'design', label: '디자인' },
  ...(page.value?.status === 'published' ? [{ key: 'utm', label: '광고용 링크' }] : []),
])

function scrollToGroup(key) {
  document.getElementById(`settings-${key}`)?.scrollIntoView({ behavior: 'smooth', block: 'start' })
}
// 오른쪽 폼에서 고치고 있는 섹션 내용 (저장 전 복사본)
const draft = ref(null)
const dirty = ref(false)
const errors = ref({})
const saving = ref(false)
// 저장 요청 중에 또 고쳤는지 알기 위한 번호. 응답이 늦게 와도 그 사이 입력을 덮어쓰지 않게 해요.
let editVersion = 0

const settings = reactive({
  title: '',
  slug: '',
  starts_at: '',
  ends_at: '',
  variables: [],
  theme: { primary_color: '', font: '', apply_layout: 'inline' },
  og_description: '',
  og_image: '',
})
const fonts = ref([])
const applyLayouts = ref([]) // 신청폼 위치 (docs/policies/02-apply-layout.md)
const APPLY_FORM = 'apply_form'
const hasApplyForm = computed(() => sections.value.some((section) => section.type === APPLY_FORM))
const shareImageField = { name: 'og_image', label: '공유 썸네일 이미지', type: 'image', help: '가로 1200 x 세로 630 px을 권장합니다.' }

// ---------- 미리보기 ----------
// 저장 전 내용도 보이도록, 화면 상태를 서버에 보내 HTML 을 받아 iframe srcdoc 에 넣어요.
const previewHtml = ref('')
const previewFrame = ref(null)
const previewMode = ref('mobile')
// PC 미리보기: 'fit' = 칸에 맞게 축소, 'actual' = 실제 크기(100%) + 가로 스크롤
const pcZoom = ref('fit')
// 크게 보기: 왼쪽 목록과 가운데 폼을 숨기고 미리보기를 넓게 (PC 화면을 크게 확인할 때)
const previewWide = ref(false)
let previewRequest = 0
let previewTimer = null
let autosaveTimer = null
let scrollTarget = null // 다음 미리보기에서 스크롤할 섹션 id
let keepScrollY = 0

// PC 미리보기는 가장 많이 쓰는 PC 해상도 폭(1920px, FHD)으로 그려요.
// (그냥 칸 폭으로 그리면 좁아서 모바일 화면과 똑같이 보여요)
const PC_WIDTH = 1920
const previewBox = ref(null)
const previewSize = reactive({ width: 0, height: 0 })
let previewObserver = null

watch(previewBox, (element) => {
  previewObserver?.disconnect()
  if (!element || typeof ResizeObserver === 'undefined') return
  previewObserver = new ResizeObserver(([entry]) => {
    previewSize.width = entry.contentRect.width
    previewSize.height = entry.contentRect.height
  })
  previewObserver.observe(element)
})

// 100% 로 바꾸면 페이지 가운데부터 보이게 가로 스크롤을 가운데로 옮겨요.
watch([pcZoom, previewMode, previewWide], async () => {
  if (previewMode.value !== 'pc' || pcZoom.value !== 'actual') return
  await nextTick()
  const box = previewBox.value
  if (box) box.scrollLeft = Math.max(0, (box.scrollWidth - box.clientWidth) / 2)
})

const pcScale = computed(() => {
  if (pcZoom.value === 'actual' || !previewSize.width) return 1
  return Math.min(1, previewSize.width / PC_WIDTH)
})

const previewFrameStyle = computed(() => {
  if (previewMode.value !== 'pc') return null
  if (pcZoom.value === 'actual') return { width: `${PC_WIDTH}px`, height: '100%' }
  return {
    width: `${PC_WIDTH}px`,
    height: previewSize.height ? `${previewSize.height / pcScale.value}px` : '100%',
    transform: `scale(${pcScale.value})`,
    transformOrigin: 'top left',
  }
})
// 섹션 추가 팝업(에셋 고르기)을 열었는지
const showGallery = ref(false)
// 드래그 중인 섹션의 위치
const dragIndex = ref(null)

const typeMap = computed(() => {
  const map = {}
  sectionTypes.value.forEach((type) => (map[type.key] = type))
  return map
})

// variables.0.key 같은 변수 관련 에러 중 첫 번째
const variableError = computed(() => {
  const key = Object.keys(errors.value).find((k) => k.startsWith('variables'))
  return key ? errors.value[key][0] : ''
})

const selectedSection = computed(() => sections.value.find((s) => s.id === selected.value) || null)
const publicUrl = computed(() => (page.value ? `${window.location.origin}/p/${page.value.slug}` : ''))

const utmSources = [
  { key: 'instagram', label: '인스타그램' },
  { key: 'naver', label: '네이버' },
  { key: 'kakao', label: '카카오' },
  { key: 'facebook', label: '페이스북' },
]

// 서버 객체를 그대로 고치지 않으려고 깊은 복사
function clone(value) {
  return JSON.parse(JSON.stringify(value))
}

// '2027-01-02T00:00:00.000000Z' -> '2027-01-02T09:00' (브라우저 시간 기준, datetime-local 용)
function toLocalInput(iso) {
  if (!iso) return ''
  const date = new Date(iso)
  const pad = (n) => String(n).padStart(2, '0')
  return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`
}

function fillSettings() {
  settings.title = page.value.title
  settings.slug = page.value.slug
  settings.starts_at = toLocalInput(page.value.starts_at)
  settings.ends_at = toLocalInput(page.value.ends_at)
  settings.variables = clone(page.value.variables || [])
  settings.theme = {
    primary_color: page.value.theme?.primary_color || '',
    font: page.value.theme?.font || '',
    apply_layout: page.value.theme?.apply_layout || 'inline',
  }
  settings.og_description = page.value.og_description || ''
  settings.og_image = page.value.og_image || ''
}

async function load() {
  loading.value = true
  let pageRes, typesRes, options
  try {
    ;[pageRes, typesRes, options] = await Promise.all([
      api.get(`/api/pages/${props.id}`),
      api.get('/api/section-types'),
      getBuilderOptions(),
    ])
  } catch (e) {
    loadError.value = errorMessage(e)
    return
  }
  fonts.value = options.fonts
  applyLayouts.value = options.apply_layouts || []
  page.value = pageRes.data
  sections.value = pageRes.data.sections
  sectionTypes.value = typesRes.data
  fillSettings()
  loading.value = false
  renderPreview()
}

/** 지금 화면 상태(저장 전 포함)로 미리보기를 그려요. */
async function renderPreview() {
  clearTimeout(previewTimer)
  const requestNo = ++previewRequest
  const payload = {
    title: settings.title,
    variables: settings.variables.filter((v) => v.key),
    theme: settings.theme,
    sections: sections.value.map((section) => ({
      id: section.id,
      type: section.type,
      is_visible: section.is_visible,
      content: section.id === selected.value && draft.value ? draft.value : section.content,
    })),
  }

  try {
    const { data } = await api.post(`/api/pages/${props.id}/preview`, payload)
    // 늦게 도착한 예전 응답은 버려요.
    if (requestNo !== previewRequest || !data?.html) return
    keepScrollY = previewFrame.value?.contentWindow?.scrollY || 0
    previewHtml.value = data.html
  } catch {
    // 입력 중간 상태라 검증에 걸릴 수 있어요. 이전 미리보기를 그대로 둬요.
  }
}

function schedulePreview() {
  clearTimeout(previewTimer)
  previewTimer = setTimeout(renderPreview, PREVIEW_DELAY)
}

/** 미리보기가 다 그려지면 고른 섹션으로 가거나, 보던 위치를 지켜요. */
function onPreviewLoad() {
  const frame = previewFrame.value?.contentWindow
  if (!frame) return
  applyPreviewMarks()
  frame.addEventListener('scroll', onPreviewScroll, { passive: true })
  if (scrollTarget && scrollPreviewTo(scrollTarget)) {
    scrollTarget = null
  } else {
    frame.scrollTo(0, keepScrollY)
  }
  updateViewing()
}

function scrollPreviewTo(sectionId) {
  const element = previewFrame.value?.contentDocument?.querySelector(`[data-section-id="${sectionId}"]`)
  if (!element) return false
  element.scrollIntoView({ block: 'start' })
  return true
}

// ---------- 고치기, 자동 저장 ----------
/** 입력할 때마다: 미리보기는 금방, 저장은 입력을 멈추면 자동으로 */
function markDirty() {
  dirty.value = true
  editVersion++
  schedulePreview()
  clearTimeout(autosaveTimer)
  autosaveTimer = setTimeout(() => saveCurrent({ auto: true }), AUTOSAVE_DELAY)
}

function saveCurrent({ auto = false } = {}) {
  return selected.value === 'settings' ? saveSettings({ auto }) : saveSection({ auto })
}

/** 다른 섹션으로 가거나 발행하기 전에, 남은 변경을 먼저 저장해요. 실패하면 false */
async function flushSave() {
  clearTimeout(autosaveTimer)
  if (!dirty.value) return true
  return saveCurrent({ auto: true })
}

function select(target) {
  if (selected.value === target) return
  if (dirty.value) {
    // 저장이 끝난 뒤에 넘어가요. 저장에 실패하면 에러를 보여주고 그대로 머물러요.
    flushSave().then((saved) => saved && switchTo(target))
    return
  }
  switchTo(target)
}

function switchTo(target) {
  selected.value = target
  errors.value = {}
  dirty.value = false
  draft.value = target === 'settings' ? null : clone(sections.value.find((s) => s.id === target).content)
  if (target !== 'settings' && !scrollPreviewTo(target)) scrollTarget = target
}

function onDraftChange(value) {
  draft.value = value
  markDirty()
}

// ---------- 페이지 설정 ----------
async function saveSettings({ auto = false } = {}) {
  clearTimeout(autosaveTimer)
  errors.value = {}
  saving.value = true
  const version = editVersion
  try {
    const { data, message } = await api.put(`/api/pages/${props.id}`, {
      ...settings,
      starts_at: settings.starts_at || null,
      ends_at: settings.ends_at || null,
      og_description: settings.og_description || null,
      og_image: settings.og_image || null,
    })
    page.value = { ...data, sections: page.value.sections }
    // 저장하는 동안 또 입력했다면 그 입력을 지키고, 다음 자동 저장에 맡겨요.
    if (version === editVersion) {
      fillSettings()
      dirty.value = false
    }
    if (!auto) toast.success(message)
    return true
  } catch (e) {
    errors.value = validationErrors(e)
    if (!Object.keys(errors.value).length) toast.error(errorMessage(e))
    return false
  } finally {
    saving.value = false
  }
}

function addVariable() {
  settings.variables.push({ key: '', value: '' })
  markDirty()
}

function removeVariable(index) {
  settings.variables.splice(index, 1)
  markDirty()
}

// ---------- 섹션 ----------
async function addSection(typeKey) {
  if (!(await flushSave())) return
  let response
  try {
    response = await api.post(`/api/pages/${props.id}/sections`, { type: typeKey })
  } catch (e) {
    toast.error(errorMessage(e))
    return
  }
  const { data } = response
  showGallery.value = false
  sections.value.push(data)
  dirty.value = false
  scrollTarget = data.id
  switchTo(data.id)
  renderPreview()
}

async function saveSection({ auto = false } = {}) {
  clearTimeout(autosaveTimer)
  const section = selectedSection.value
  if (!section) return true
  errors.value = {}
  saving.value = true
  const version = editVersion
  try {
    const { data, message } = await api.put(`/api/pages/${props.id}/sections/${section.id}`, {
      content: draft.value,
      is_visible: section.is_visible,
    })
    Object.assign(section, data)
    if (version === editVersion) dirty.value = false
    if (!auto) toast.success(message)
    return true
  } catch (e) {
    errors.value = validationErrors(e)
    if (!Object.keys(errors.value).length) toast.error(errorMessage(e))
    return false
  } finally {
    saving.value = false
  }
}

async function toggleVisible(section) {
  const { data } = await api.put(`/api/pages/${props.id}/sections/${section.id}`, {
    content: section.content,
    is_visible: !section.is_visible,
  })
  Object.assign(section, data)
  renderPreview()
}

function moveSection(index, direction) {
  const target = index + direction
  if (target < 0 || target >= sections.value.length) return
  return reorder(index, target)
}

/** from 자리의 섹션을 to 자리로 옮기고 서버에 순서를 저장해요. (화살표, 드래그 공통) */
async function reorder(from, to) {
  if (from === to) return
  const before = sections.value.map((s) => s.id)
  const list = [...sections.value]
  const [moved] = list.splice(from, 1)
  list.splice(to, 0, moved)
  sections.value = list

  try {
    const { data, message } = await api.put(`/api/pages/${props.id}/sections-order`, { ids: list.map((s) => s.id) })
    sections.value = data
    // 되돌리기는 표시가 생기기 전 순서로 돌아가요. (여러 번 옮겨도 처음 순서로)
    if (!previousOrder) previousOrder = before
    if (!movedIds.value.includes(moved.id)) movedIds.value = [...movedIds.value, moved.id]
    orderNotice.value = message
    renderPreview()
  } catch (e) {
    toast.error(errorMessage(e))
    await load()
  }
}

// ---------- 옮긴 섹션 표시와 되돌리기 ----------
// 실수로 끌어서 옮겨도 알 수 있게, 옮긴 섹션을 목록과 미리보기에 표시해 둬요.
const movedIds = ref([])
const orderNotice = ref('') // 서버가 준 결과 문구
let previousOrder = null

async function undoOrder() {
  if (!previousOrder) return
  try {
    const { data, message } = await api.put(`/api/pages/${props.id}/sections-order`, { ids: previousOrder })
    sections.value = data
    clearMoved()
    renderPreview()
    toast.success(message)
  } catch (e) {
    toast.error(errorMessage(e))
    clearMoved()
    await load()
  }
}

function clearMoved() {
  movedIds.value = []
  orderNotice.value = ''
  previousOrder = null
}

/** 미리보기 안의 섹션에 '옮긴 섹션' 테두리를 붙이거나 떼요. */
function applyPreviewMarks() {
  const doc = previewFrame.value?.contentDocument
  if (!doc) return
  doc.querySelectorAll('[data-section-id]').forEach((element) => {
    element.classList.toggle('pb-preview-moved', movedIds.value.includes(Number(element.dataset.sectionId)))
  })
}

watch(movedIds, applyPreviewMarks)
// 섹션을 더하거나 지우면 되돌릴 순서가 맞지 않아서 표시를 지워요.
watch(() => sections.value.length, (now, before) => {
  if (before !== undefined && now !== before) clearMoved()
})

// ---------- 미리보기에서 보고 있는 섹션 ----------
// 오른쪽 미리보기를 스크롤하면 왼쪽 목록에 지금 보고 있는 섹션을 표시해요.
const viewingId = ref(null)
let viewingFrame = 0

function onPreviewScroll() {
  const raf = window.requestAnimationFrame
  if (!raf) return updateViewing()
  window.cancelAnimationFrame(viewingFrame)
  viewingFrame = raf(updateViewing)
}

/** 화면 위쪽 1/3 선을 지난 마지막 섹션을 '보고 있는 섹션'으로 봐요. */
function updateViewing() {
  const frame = previewFrame.value?.contentWindow
  const doc = previewFrame.value?.contentDocument
  if (!frame || !doc) return
  const elements = [...doc.querySelectorAll('[data-section-id]')]
  if (elements.length === 0) {
    viewingId.value = null
    return
  }
  const line = frame.innerHeight / 3
  let current = elements[0]
  for (const element of elements) {
    if (element.getBoundingClientRect().top > line) break
    current = element
  }
  viewingId.value = Number(current.dataset.sectionId)
}

// 목록이 길면 보고 있는 섹션이 왼쪽에서도 보이게 스크롤해요.
watch(viewingId, async (id) => {
  if (!id) return
  await nextTick()
  document.querySelector(`.sidebar-item[data-id="${id}"]`)?.scrollIntoView?.({ block: 'nearest' })
})

// ---------- 드래그로 순서 바꾸기 ----------
function onDragStart(index, event) {
  dragIndex.value = index
  if (event.dataTransfer) event.dataTransfer.effectAllowed = 'move'
}

function onDrop(index) {
  const from = dragIndex.value
  dragIndex.value = null
  if (from === null) return
  reorder(from, index)
}

/** 섹션 복제: 서버가 바로 아래에 붙여 주면, 목록을 다시 받아 순서를 맞춰요. */
async function duplicateSection(section) {
  if (!(await flushSave())) return
  const { data, message } = await api.post(`/api/pages/${props.id}/sections/${section.id}/duplicate`)
  const index = sections.value.findIndex((s) => s.id === section.id)
  sections.value.splice(index + 1, 0, data)
  toast.success(message)
  scrollTarget = data.id
  switchTo(data.id)
  renderPreview()
}

async function removeSection(section) {
  if (!confirm(`'${typeMap.value[section.type]?.label}' 섹션을 삭제하시겠습니까?\n삭제하면 되돌릴 수 없습니다.`)) return
  await api.delete(`/api/pages/${props.id}/sections/${section.id}`)
  sections.value = sections.value.filter((s) => s.id !== section.id)
  if (selected.value === section.id) {
    clearTimeout(autosaveTimer)
    switchTo('settings')
  }
  renderPreview()
}

function sectionTitle(section) {
  return section.content?.title?.split('\n')[0] || section.content?.eyebrow || ''
}

// ---------- 발행 ----------
async function publish() {
  // 자동 저장을 기다리지 않고 지금 변경부터 저장한 뒤 발행해요.
  if (!(await flushSave())) return
  try {
    const { data, message } = await api.post(`/api/pages/${props.id}/publish`)
    page.value = { ...data, sections: page.value.sections }
    toast.success(message)
  } catch (e) {
    toast.error(errorMessage(e))
  }
}

async function unpublish() {
  if (!confirm('발행을 취소하시겠습니까?\n공개 페이지가 더 이상 보이지 않습니다.')) return
  const { data, message } = await api.post(`/api/pages/${props.id}/unpublish`)
  page.value = { ...data, sections: page.value.sections }
  toast.success(message)
}

async function copyText(text, doneMessage) {
  try {
    await navigator.clipboard.writeText(text)
    toast.success(doneMessage)
  } catch {
    prompt(MESSAGES.COPY_MANUALLY, text)
  }
}

function copyPublicUrl() {
  return copyText(publicUrl.value, MESSAGES.URL_COPIED)
}

function copyUtmLink(source) {
  return copyText(`${publicUrl.value}?utm_source=${source}&utm_medium=sns`, MESSAGES.LINK_COPIED)
}

// ---------- 나가기 전에 ----------
// 브라우저 탭을 닫거나 새로고침할 때: 저장 안 된 내용이 있으면 브라우저가 한 번 물어봐요.
function onBeforeUnload(event) {
  if (!dirty.value && !saving.value) return
  event.preventDefault()
  event.returnValue = ''
}

// 관리자 안에서 다른 화면으로 갈 때: 먼저 저장해 보고, 실패하면 물어봐요.
onBeforeRouteLeave(async () => {
  if (await flushSave()) return true
  return confirm(MESSAGES.LEAVE_UNSAVED)
})

onMounted(() => {
  window.addEventListener('beforeunload', onBeforeUnload)
  load()
})

onBeforeUnmount(() => {
  window.removeEventListener('beforeunload', onBeforeUnload)
  clearTimeout(previewTimer)
  clearTimeout(autosaveTimer)
  previewObserver?.disconnect()
})
</script>

<template>
  <LoadError v-if="loadError" :message="loadError" />

  <p v-else-if="loading" class="content text-muted">불러오는 중...</p>

  <div v-else class="editor" :class="{ 'editor--wide-preview': previewWide }">
    <!-- 상단 바 -->
    <header class="editor__bar">
      <div class="editor__heading">
        <RouterLink :to="{ name: 'pages' }" class="icon-btn" title="목록으로" aria-label="목록으로">
          <AppIcon name="back" />
        </RouterLink>
        <div>
          <h1 class="editor__title">
            {{ page.title }}
            <StatusBadge :status="page.status" />
          </h1>
          <p class="text-subtle text-xs">/p/{{ page.slug }}</p>
        </div>
      </div>
      <div class="editor__actions">
        <a v-if="page.status === 'published'" :href="publicUrl" target="_blank" class="btn btn--ghost">
          <AppIcon name="external" :size="16" />
          공개 페이지
        </a>
        <button v-if="page.status === 'published'" class="btn btn--ghost" @click="copyPublicUrl">
          <AppIcon name="copy" :size="16" />
          공개 주소 복사
        </button>
        <button v-if="page.status === 'published'" class="btn btn--secondary" @click="unpublish">발행 취소</button>
        <button class="btn btn--primary" @click="publish">
          <AppIcon name="send" :size="16" />
          {{ page.status === 'published' ? '다시 발행' : '발행하기' }}
        </button>
      </div>
    </header>

    <div class="editor__body">
      <!-- 왼쪽: 섹션 목록 -->
      <aside class="editor__panel editor__sections">
        <button class="sidebar-item" :class="{ 'is-active': selected === 'settings' }" @click="select('settings')">
          <AppIcon name="settings" :size="16" />
          <strong>페이지 설정</strong>
        </button>

        <p class="editor__label">섹션 <span class="text-subtle">위에서부터 순서대로</span></p>

        <div v-if="orderNotice" class="order-notice" role="status">
          <p class="order-notice__text">
            <AppIcon name="alert" :size="14" />
            <span>{{ orderNotice }} 옮긴 섹션에 표시해 두었습니다.</span>
          </p>
          <div class="order-notice__actions">
            <button type="button" class="btn btn--secondary btn--sm" @click="undoOrder">되돌리기</button>
            <button type="button" class="btn btn--ghost btn--sm" @click="clearMoved">표시 지우기</button>
          </div>
        </div>

        <div
          v-for="(section, index) in sections"
          :key="section.id"
          class="sidebar-item sidebar-item--section"
          :class="{
            'is-active': selected === section.id,
            'is-hidden': !section.is_visible,
            'is-dragging': dragIndex === index,
            'is-moved': movedIds.includes(section.id),
            'is-viewing': viewingId === section.id,
          }"
          :data-id="section.id"
          draggable="true"
          title="끌어서 순서를 바꿀 수 있습니다"
          @click="select(section.id)"
          @dragstart="onDragStart(index, $event)"
          @dragover.prevent
          @drop.prevent="onDrop(index)"
          @dragend="dragIndex = null"
        >
          <span class="sidebar-item__index num">{{ index + 1 }}</span>
          <div class="sidebar-item__text">
            <strong class="sidebar-item__name">
              {{ typeMap[section.type]?.label || section.type }}
              <span v-if="movedIds.includes(section.id)" class="badge badge--warning badge--plain">옮김</span>
              <span v-if="viewingId === section.id" class="sidebar-item__viewing" title="오른쪽 미리보기에서 보고 있는 섹션입니다">
                <AppIcon name="eye" :size="12" />
                보는 중
              </span>
            </strong>
            <span class="text-muted text-xs truncate">{{ sectionTitle(section) || '내용 없음' }}</span>
          </div>
          <div class="sidebar-item__actions" @click.stop>
            <button class="icon-btn" title="위로" aria-label="위로" @click="moveSection(index, -1)"><AppIcon name="up" :size="14" /></button>
            <button class="icon-btn" title="아래로" aria-label="아래로" @click="moveSection(index, 1)"><AppIcon name="down" :size="14" /></button>
            <button
              class="icon-btn"
              :title="section.is_visible ? '숨기기' : '보이기'"
              :aria-label="section.is_visible ? '숨기기' : '보이기'"
              @click="toggleVisible(section)"
            >
              <AppIcon :name="section.is_visible ? 'eye' : 'eye-off'" :size="14" />
            </button>
            <button class="icon-btn" title="복제" aria-label="복제" @click="duplicateSection(section)"><AppIcon name="copy" :size="14" /></button>
            <button class="icon-btn icon-btn--danger" title="삭제" aria-label="삭제" @click="removeSection(section)"><AppIcon name="trash" :size="14" /></button>
          </div>
        </div>

        <div class="add-section">
          <button class="btn btn--secondary btn--block" aria-haspopup="dialog" @click="showGallery = true">
            <AppIcon name="plus" :size="16" />
            섹션 추가
          </button>
        </div>

        <!-- 에셋 고르기: 모양 그림, 이름, 설명을 보고 고를 수 있게 팝업에 카드로 보여줘요 -->
        <AppModal :open="showGallery" title="섹션 추가" description="고른 섹션은 페이지 맨 아래에 추가됩니다." size="lg" @close="showGallery = false">
          <div class="section-gallery" role="list">
            <button
              v-for="type in sectionTypes"
              :key="type.key"
              type="button"
              class="section-gallery__item"
              role="listitem"
              :disabled="type.key === APPLY_FORM && hasApplyForm"
              @click="addSection(type.key)"
            >
              <SectionThumb :type="type.key" />
              <strong class="section-gallery__name">{{ type.label }}</strong>
              <span v-if="type.key === APPLY_FORM && hasApplyForm" class="text-subtle text-xs">페이지에 하나만 넣을 수 있습니다</span>
              <span v-else class="text-muted text-xs">{{ type.description }}</span>
            </button>
          </div>
        </AppModal>
      </aside>

      <!-- 가운데: 편집 폼 -->
      <section class="editor__panel editor__form">
        <template v-if="selected === 'settings'">
          <h2 class="editor__form-title">페이지 설정</h2>
          <nav class="settings-nav" aria-label="페이지 설정 묶음">
            <button
              v-for="group in settingsGroups"
              :key="group.key"
              type="button"
              class="settings-nav__item"
              @click="scrollToGroup(group.key)"
            >
              {{ group.label }}
            </button>
          </nav>

          <!-- 1. 기본 정보: 관리자 목록과 주소, 진행 기간 -->
          <section id="settings-basic" class="settings-group">
            <header class="settings-group__header">
              <h3 class="settings-group__title">기본 정보</h3>
              <p class="settings-group__hint">관리자 목록에 보이는 이름과 페이지 주소, 진행 기간입니다.</p>
            </header>
            <label class="field">
              <span class="field__label">제목</span>
              <input v-model="settings.title" class="input" :class="{ 'is-invalid': errors.title }" @input="markDirty" />
              <span v-if="errors.title" class="field__error">{{ errors.title[0] }}</span>
              <span v-else class="field__hint">관리자 목록과 브라우저 탭에 같이 보여요.</span>
            </label>
            <label class="field">
              <span class="field__label">주소</span>
              <div class="input-group">
                <span class="input-group__addon">/p/</span>
                <input v-model="settings.slug" class="input" :class="{ 'is-invalid': errors.slug }" @input="markDirty" />
              </div>
              <span v-if="errors.slug" class="field__error">{{ errors.slug[0] }}</span>
            </label>
            <div class="field-row">
              <label class="field">
                <span class="field__label">시작</span>
                <input v-model="settings.starts_at" type="datetime-local" class="input" @input="markDirty" />
                <span class="field__hint">비워 두면 발행하는 즉시 시작합니다.</span>
              </label>
              <label class="field">
                <span class="field__label">종료</span>
                <input v-model="settings.ends_at" type="datetime-local" class="input" @input="markDirty" />
                <span v-if="errors.ends_at" class="field__error">{{ errors.ends_at[0] }}</span>
                <span v-else class="field__hint">지나면 종료 안내가 보여요.</span>
              </label>
            </div>
          </section>

          <!-- 2. 검색·공유: 발행 페이지 <head> 에 들어가는 정보 -->
          <section id="settings-meta" class="settings-group settings-group--meta">
            <header class="settings-group__header">
              <h3 class="settings-group__title">검색·공유</h3>
              <p class="settings-group__hint">검색 결과와 카카오톡·페이스북 공유에서 제목 아래에 보이는 설명과 이미지입니다.</p>
            </header>
            <label class="field">
              <span class="field__label">페이지 설명</span>
              <textarea
                v-model="settings.og_description"
                class="input"
                rows="2"
                maxlength="200"
                :class="{ 'is-invalid': errors.og_description }"
                placeholder="예) 1월 한 달, 첫 달 수강료 20% 할인"
                @input="markDirty"
              ></textarea>
              <span v-if="errors.og_description" class="field__error">{{ errors.og_description[0] }}</span>
              <span v-else class="field__hint">{{ (settings.og_description || '').length }} / 200자</span>
            </label>
            <FieldInput
              :field="shareImageField"
              :model-value="settings.og_image"
              :errors="errors"
              error-key="og_image"
              @update:model-value="(value) => { settings.og_image = value; markDirty() }"
            />
          </section>

          <!-- 3. 섹션 변수 -->
          <section id="settings-variables" class="settings-group">
            <header class="settings-group__header">
              <h3 class="settings-group__title">섹션 변수</h3>
              <p class="settings-group__hint">섹션 글자에 {기간}처럼 쓰면 아래 값으로 바뀝니다. 여러 섹션에 같은 문구를 쓸 때 한 번에 고칠 수 있습니다.</p>
            </header>
            <div v-for="(variable, index) in settings.variables" :key="index" class="variable-row">
              <input v-model="variable.key" class="input" placeholder="이름 예) 기간" aria-label="변수 이름" @input="markDirty" />
              <textarea v-model="variable.value" class="input variable-row__value" rows="1" placeholder="값 예) 1월 2일 ~ 1월 31일" aria-label="변수 값" @input="markDirty"></textarea>
              <button type="button" class="icon-btn icon-btn--danger" title="변수 삭제" aria-label="변수 삭제" @click="removeVariable(index)">
                <AppIcon name="close" :size="16" />
              </button>
            </div>
            <p v-if="settings.variables.length === 0" class="text-subtle text-sm settings-group__empty">아직 변수가 없습니다.</p>
            <button type="button" class="btn btn--ghost btn--sm" @click="addVariable">
              <AppIcon name="plus" :size="14" />
              변수 추가
            </button>
            <span v-if="variableError" class="field__error">{{ variableError }}</span>
          </section>

          <!-- 4. 디자인 -->
          <section id="settings-design" class="settings-group">
            <header class="settings-group__header">
              <h3 class="settings-group__title">디자인</h3>
              <p class="settings-group__hint">버튼과 강조 글자의 색, 페이지 전체 글꼴입니다.</p>
            </header>
            <div class="field-row">
              <label class="field">
                <span class="field__label">버튼·강조색</span>
                <div class="color-row">
                  <input v-model="settings.theme.primary_color" type="color" aria-label="버튼·강조색 고르기" @input="markDirty" />
                  <input
                    v-model="settings.theme.primary_color"
                    class="input"
                    :class="{ 'is-invalid': errors['theme.primary_color'] }"
                    placeholder="#1f5eff"
                    @input="markDirty"
                  />
                </div>
                <span v-if="errors['theme.primary_color']" class="field__error">{{ errors['theme.primary_color'][0] }}</span>
              </label>
              <label class="field">
                <span class="field__label">글꼴</span>
                <select v-model="settings.theme.font" class="input" @change="markDirty">
                  <option v-for="font in fonts" :key="font.key" :value="font.key">{{ font.label }}</option>
                </select>
              </label>
            </div>
            <label class="field">
              <span class="field__label">신청폼 위치</span>
              <select v-model="settings.theme.apply_layout" class="input" name="apply_layout" @change="markDirty">
                <option v-for="layout in applyLayouts" :key="layout.key" :value="layout.key">{{ layout.label }}</option>
              </select>
              <span v-if="errors['theme.apply_layout']" class="field__error">{{ errors['theme.apply_layout'][0] }}</span>
              <span v-else-if="!hasApplyForm" class="field__hint">신청폼 섹션이 있을 때만 적용됩니다.</span>
              <span v-else class="field__hint">따라다니기는 PC에서 오른쪽에 고정되고, 모바일에서는 하단 버튼으로 열립니다.</span>
            </label>
          </section>

          <!-- 5. 광고용 링크 (발행한 페이지만) -->
          <section v-if="page.status === 'published'" id="settings-utm" class="settings-group">
            <header class="settings-group__header">
              <h3 class="settings-group__title">광고용 링크</h3>
              <p class="settings-group__hint">SNS마다 다른 링크를 쓰면 통계에서 어디서 들어왔는지 나눠서 볼 수 있습니다.</p>
            </header>
            <div class="utm-box__buttons">
              <button v-for="source in utmSources" :key="source.key" class="btn btn--secondary btn--sm" @click="copyUtmLink(source.key)">
                {{ source.label }} 링크 복사
              </button>
            </div>
          </section>

          <div class="editor__save">
            <span v-if="saving" class="text-muted text-xs">저장 중...</span>
            <span v-else-if="dirty" class="text-muted text-xs">저장하지 않은 변경 사항이 있습니다</span>
            <span v-else class="text-subtle text-xs">입력을 멈추면 자동으로 저장됩니다</span>
            <button class="btn btn--primary" :disabled="saving" @click="saveSettings()">설정 저장</button>
          </div>

        </template>

        <template v-else-if="selectedSection && draft">
          <h2 class="editor__form-title">{{ typeMap[selectedSection.type]?.label }}</h2>
          <SectionForm
            :section-type="typeMap[selectedSection.type]"
            :model-value="draft"
            :errors="errors"
            @update:model-value="onDraftChange"
          />
          <div class="editor__save">
            <span v-if="saving" class="text-muted text-xs">저장 중...</span>
            <span v-else-if="dirty" class="text-muted text-xs">저장하지 않은 변경 사항이 있습니다</span>
            <span v-else class="text-subtle text-xs">입력을 멈추면 자동으로 저장됩니다</span>
            <button class="btn btn--primary" :disabled="saving" @click="saveSection()">섹션 저장</button>
          </div>
        </template>
      </section>

      <!-- 오른쪽: 미리보기 -->
      <section class="editor__preview">
        <div class="editor__preview-bar">
          <div class="segmented" role="group" aria-label="미리보기 크기">
            <button type="button" class="segmented__item" :class="{ 'is-active': previewMode === 'mobile' }" @click="previewMode = 'mobile'">
              <AppIcon name="mobile" :size="14" />
              모바일
            </button>
            <button type="button" class="segmented__item" :class="{ 'is-active': previewMode === 'pc' }" @click="previewMode = 'pc'">
              <AppIcon name="monitor" :size="14" />
              PC
            </button>
          </div>
          <div v-if="previewMode === 'pc'" class="preview-zoom">
            <div class="segmented" role="group" aria-label="PC 미리보기 배율">
              <button type="button" class="segmented__item" :class="{ 'is-active': pcZoom === 'fit' }" @click="pcZoom = 'fit'">맞춤</button>
              <button type="button" class="segmented__item" :class="{ 'is-active': pcZoom === 'actual' }" @click="pcZoom = 'actual'">100%</button>
            </div>
            <span class="text-subtle text-xs num">{{ PC_WIDTH }}px · {{ Math.round(pcScale * 100) }}%</span>
          </div>
          <button
            class="icon-btn"
            :title="previewWide ? '편집 화면으로' : '크게 보기'"
            :aria-label="previewWide ? '편집 화면으로' : '크게 보기'"
            :aria-pressed="previewWide"
            @click="previewWide = !previewWide"
          >
            <AppIcon :name="previewWide ? 'panel-open' : 'panel-close'" :size="16" />
          </button>
          <button class="icon-btn" title="새로고침" aria-label="새로고침" @click="renderPreview">
            <AppIcon name="refresh" :size="16" />
          </button>
        </div>
        <div class="preview-frame" :class="[`preview-frame--${previewMode}`, { 'preview-frame--actual': previewMode === 'pc' && pcZoom === 'actual' }]">
          <div ref="previewBox" class="preview-frame__box">
            <iframe ref="previewFrame" :srcdoc="previewHtml" title="미리보기" :style="previewFrameStyle" @load="onPreviewLoad"></iframe>
          </div>
        </div>
      </section>
    </div>
  </div>
</template>

<style scoped>
.editor { display: flex; flex-direction: column; height: 100vh; }
.editor__bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: var(--space-4);
  height: var(--topbar-height);
  padding: 0 var(--space-5);
  background: var(--bg-surface);
  border-bottom: 1px solid var(--border-default);
}
.editor__heading { display: flex; align-items: center; gap: var(--space-3); min-width: 0; }
.editor__title { display: flex; align-items: center; gap: var(--space-2); font-size: var(--font-size-lg); }
.editor__actions { display: flex; gap: var(--space-2); }

.editor__body { flex: 1; min-height: 0; display: grid; grid-template-columns: 280px minmax(360px, 1fr) minmax(420px, 1.15fr); }
.editor__panel { overflow-y: auto; background: var(--bg-surface); }
.editor__sections { padding: var(--space-4); border-right: 1px solid var(--border-default); }
.editor__form { padding: var(--space-6) var(--space-6) 0; border-right: 1px solid var(--border-default); }
.editor__form-title { margin-bottom: var(--space-5); }
.editor__label { margin: var(--space-5) var(--space-1) var(--space-2); font-size: var(--font-size-xs); font-weight: var(--font-weight-semibold); color: var(--text-muted); }

.sidebar-item {
  display: flex;
  align-items: center;
  gap: var(--space-2);
  width: 100%;
  padding: var(--space-3);
  margin-bottom: var(--space-2);
  border: 1px solid var(--border-default);
  border-radius: var(--radius-md);
  background: var(--bg-surface);
  text-align: left;
  color: var(--text-strong);
  cursor: pointer;
  transition: border-color var(--transition-fast), background var(--transition-fast);
}
.sidebar-item:hover { border-color: var(--border-strong); }
.sidebar-item.is-active { border-color: var(--color-primary-500); background: var(--color-primary-50); }
.sidebar-item--section { flex-wrap: wrap; }
.sidebar-item.is-hidden { opacity: 0.55; }
.sidebar-item__index {
  flex: 0 0 22px;
  height: 22px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: var(--radius-sm);
  background: var(--bg-muted);
  color: var(--text-muted);
  font-size: var(--font-size-xs);
  font-weight: var(--font-weight-bold);
}
.sidebar-item__text { flex: 1; min-width: 0; display: flex; flex-direction: column; font-size: var(--font-size-sm); }
.sidebar-item__actions { display: flex; gap: 2px; width: 100%; justify-content: flex-end; }
.add-section { display: flex; flex-direction: column; gap: var(--space-2); margin-top: var(--space-4); padding-top: var(--space-4); border-top: 1px dashed var(--border-default); }
.section-gallery { display: grid; grid-template-columns: repeat(3, 1fr); gap: var(--space-3); }
@media (min-width: 1100px) { .section-gallery { grid-template-columns: repeat(4, 1fr); } }
@media (max-width: 760px) { .section-gallery { grid-template-columns: repeat(2, 1fr); } }
.section-gallery__name { margin-top: var(--space-2); font-size: var(--font-size-sm); }
.section-gallery__item {
  display: flex;
  flex-direction: column;
  gap: 2px;
  padding: var(--space-3);
  border: 1px solid var(--border-default);
  border-radius: var(--radius-md);
  background: var(--bg-surface);
  text-align: left;
  color: var(--text-strong);
  cursor: pointer;
  transition: border-color var(--transition-fast), background var(--transition-fast);
}
.section-gallery__item:hover:not(:disabled),
.section-gallery__item:focus-visible { border-color: var(--color-primary-500); background: var(--color-primary-50); outline: none; }
.section-gallery__item:disabled { cursor: not-allowed; opacity: 0.55; }
.sidebar-item--section { cursor: grab; }
.sidebar-item.is-dragging { opacity: 0.4; }
/* 옮긴 섹션: 점선 테두리 (선택됨은 실선 파랑, 옮김은 점선 주황으로 구분) */
.sidebar-item.is-moved { border-style: dashed; border-color: var(--color-warning-500); }
.sidebar-item.is-moved.is-active { border-style: solid; border-color: var(--color-primary-500); }
/* 미리보기에서 보는 중: 왼쪽 안쪽 막대 */
.sidebar-item.is-viewing { box-shadow: inset 3px 0 0 var(--color-primary-500); }
.sidebar-item__name { display: flex; flex-wrap: wrap; align-items: center; gap: var(--space-1); }
.sidebar-item__viewing { display: inline-flex; align-items: center; gap: 2px; color: var(--color-primary-600); font-size: var(--font-size-xs); font-weight: var(--font-weight-medium); }
.order-notice {
  margin-bottom: var(--space-3);
  padding: var(--space-3);
  border: 1px solid var(--color-warning-500);
  border-radius: var(--radius-md);
  background: var(--color-warning-50);
}
.order-notice__text { display: flex; gap: var(--space-1); align-items: flex-start; font-size: var(--font-size-sm); color: var(--color-warning-700); }
.order-notice__actions { display: flex; gap: var(--space-2); margin-top: var(--space-2); }
.color-row { display: flex; gap: var(--space-2); }
.color-row input[type="color"] { flex: 0 0 44px; height: 38px; padding: 2px; border: 1px solid var(--border-default); border-radius: var(--radius-md); background: var(--bg-surface); }
/* 크게 보기: 미리보기만 넓게 */
.editor--wide-preview .editor__body { grid-template-columns: 1fr; }
.editor--wide-preview .editor__sections,
.editor--wide-preview .editor__form { display: none; }

/* 페이지 설정 묶음 */
.settings-nav {
  position: sticky;
  top: 0;
  z-index: 1;
  display: flex;
  flex-wrap: wrap;
  gap: var(--space-2);
  margin: 0 calc(var(--space-6) * -1) var(--space-4);
  padding: var(--space-3) var(--space-6);
  background: var(--bg-surface);
  border-bottom: 1px solid var(--border-default);
}
.settings-nav__item {
  padding: var(--space-1) var(--space-3);
  border: 1px solid var(--border-default);
  border-radius: var(--radius-full);
  background: var(--bg-surface);
  color: var(--text-muted);
  font-size: var(--font-size-xs);
  cursor: pointer;
  transition: border-color var(--transition-fast), color var(--transition-fast);
}
.settings-nav__item:hover { border-color: var(--color-primary-500); color: var(--color-primary-600); }
.settings-group {
  margin-bottom: var(--space-4);
  padding: var(--space-5);
  border: 1px solid var(--border-default);
  border-radius: var(--radius-lg);
  background: var(--bg-surface);
  scroll-margin-top: calc(var(--space-10) + var(--space-6));
}
.settings-group__header { margin-bottom: var(--space-4); }
.settings-group__title { font-size: var(--font-size-lg); }
.settings-group__hint { margin-top: var(--space-1); font-size: var(--font-size-xs); color: var(--text-muted); }
.settings-group__empty { margin-bottom: var(--space-2); }
.settings-group > .field:last-child,
.settings-group > .field-row:last-child .field { margin-bottom: 0; }
.variable-row { display: grid; grid-template-columns: minmax(96px, 0.7fr) minmax(0, 2.3fr) auto; gap: var(--space-2); align-items: start; margin-bottom: var(--space-2); }
/* 긴 문구도 잘리지 않게 값 칸은 내용만큼 늘어나요 */
.variable-row__value { min-height: 38px; resize: vertical; field-sizing: content; }

.editor__save {
  position: sticky;
  bottom: 0;
  display: flex;
  justify-content: flex-end;
  align-items: center;
  gap: var(--space-3);
  margin: 0 calc(var(--space-6) * -1);
  padding: var(--space-3) var(--space-6);
  background: var(--bg-surface);
  border-top: 1px solid var(--border-default);
}
.utm-box__buttons { display: flex; flex-wrap: wrap; gap: var(--space-2); }

.editor__preview { display: flex; flex-direction: column; min-height: 0; background: var(--bg-muted); }
.editor__preview-bar { display: flex; align-items: center; justify-content: space-between; padding: var(--space-3) var(--space-4); background: var(--bg-surface); border-bottom: 1px solid var(--border-default); }
.preview-frame { flex: 1; min-height: 0; display: flex; padding: var(--space-5); }
.preview-frame__box { position: relative; flex: 1; min-width: 0; min-height: 0; display: flex; justify-content: center; overflow: hidden; }
.preview-frame iframe { width: 100%; height: 100%; border: 0; border-radius: var(--radius-lg); background: var(--bg-surface); box-shadow: var(--shadow-md); }
.preview-frame--mobile iframe { max-width: 390px; }
.preview-frame--pc .preview-frame__box { justify-content: flex-start; }
.preview-frame--pc iframe { position: absolute; top: 0; left: 0; flex: none; max-width: none; }
.preview-zoom { display: flex; align-items: center; gap: var(--space-2); margin-left: auto; margin-right: var(--space-2); }
/* PC 100%: 실제 크기로 그리고 칸 안에서 가로/세로 스크롤 */
.preview-frame--actual .preview-frame__box { overflow: auto; }
.preview-frame--actual iframe { position: static; }
/* 가운데 칸이 좁을 때 시작/종료 날짜를 위아래로 */
.editor__form .field-row { grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); }

@media (max-width: 1100px) {
  .editor { height: auto; }
  .editor__body { grid-template-columns: 1fr; }
  .editor__preview { height: 80vh; }
}
</style>
