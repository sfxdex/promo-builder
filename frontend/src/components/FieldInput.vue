<script setup>
/** 에셋 fields() 정의 하나를 보고 맞는 입력창을 그려요. list 는 항목마다 이 컴포넌트를 다시 써요. */
import { ref } from 'vue'
import api, { errorMessage } from '../api'
import { toast } from '../toast'
import AppIcon from './ui/AppIcon.vue'

const props = defineProps({
  field: { type: Object, required: true },
  modelValue: { default: null },
  errors: { type: Object, default: () => ({}) },
  errorKey: { type: String, default: '' },
})

const emit = defineEmits(['update:modelValue'])
const uploading = ref(false)
const fileInput = ref(null)

// 이미지 보관함: 예전에 올린 이미지를 다시 고르기
const showLibrary = ref(false)
const libraryItems = ref(null) // null = 아직 안 불러옴
const libraryLoading = ref(false)

async function toggleLibrary() {
  showLibrary.value = !showLibrary.value
  if (!showLibrary.value || libraryItems.value) return

  libraryLoading.value = true
  try {
    const { data } = await api.get('/api/uploads')
    libraryItems.value = data.items
  } catch (e) {
    showLibrary.value = false
    toast.error(errorMessage(e))
  } finally {
    libraryLoading.value = false
  }
}

function pickFromLibrary(url) {
  update(url)
  showLibrary.value = false
}

function update(value) {
  emit('update:modelValue', value)
}

// ---------- 이미지 업로드 ----------
async function onFileChange(event) {
  const file = event.target.files[0]
  if (!file) return

  const formData = new FormData()
  formData.append('file', file)
  uploading.value = true

  try {
    const { data } = await api.post('/api/uploads', formData)
    update(data.url)
    libraryItems.value = null // 다음에 보관함을 열면 새 이미지까지 다시 불러와요
  } catch (e) {
    toast.error(e.response?.data?.errors?.file?.[0] || errorMessage(e))
  } finally {
    uploading.value = false
    event.target.value = ''
  }
}

// ---------- 리스트 (카드, 질문, 영상 등) ----------
function listItems() {
  return Array.isArray(props.modelValue) ? props.modelValue : []
}

function emptyItem() {
  const item = {}
  props.field.fields.forEach((child) => {
    // 고르는 칸은 서버가 정한 기본값으로 시작해요. (예: 답변 종류 = 짧은 글)
    item[child.name] = child.default ?? ''
  })
  return item
}

function addItem() {
  update([...listItems(), emptyItem()])
}

function removeItem(index) {
  const items = [...listItems()]
  items.splice(index, 1)
  update(items)
}

function moveItem(index, direction) {
  const items = [...listItems()]
  const target = index + direction
  if (target < 0 || target >= items.length) return
  ;[items[index], items[target]] = [items[target], items[index]]
  update(items)
}

function updateItem(index, name, value) {
  const items = [...listItems()]
  items[index] = { ...items[index], [name]: value }
  update(items)
}
</script>

<template>
  <div class="field">
    <span class="field__label">
      {{ field.label }}
      <em v-if="field.required" class="field__required">*</em>
    </span>

    <input
      v-if="field.type === 'text'"
      class="input"
      :class="{ 'is-invalid': errors[errorKey] }"
      :value="modelValue ?? ''"
      @input="update($event.target.value)"
    />

    <textarea
      v-else-if="field.type === 'textarea'"
      class="input"
      rows="3"
      :value="modelValue ?? ''"
      @input="update($event.target.value)"
    ></textarea>

    <input
      v-else-if="field.type === 'url'"
      class="input"
      placeholder="https://... 또는 #apply"
      :value="modelValue ?? ''"
      @input="update($event.target.value)"
    />

    <div v-else-if="field.type === 'color'" class="color-input">
      <input type="color" :value="modelValue || '#ffffff'" @input="update($event.target.value)" />
      <input class="input" :value="modelValue ?? ''" placeholder="#ffffff" @input="update($event.target.value)" />
    </div>

    <select
      v-else-if="field.type === 'select'"
      class="input"
      :value="modelValue ?? ''"
      @change="update($event.target.value)"
    >
      <option v-for="option in field.options" :key="option.value" :value="option.value">{{ option.label }}</option>
    </select>

    <div v-else-if="field.type === 'image'" class="image-input">
      <img v-if="modelValue" :src="modelValue" alt="" class="image-input__preview" />
      <div class="image-input__actions">
        <button type="button" class="btn btn--secondary btn--sm" :disabled="uploading" @click="fileInput.click()">
          <AppIcon name="image" :size="14" />
          {{ uploading ? '올리는 중...' : '이미지 올리기' }}
        </button>
        <button type="button" class="btn btn--ghost btn--sm" :aria-expanded="showLibrary" @click="toggleLibrary">보관함에서 고르기</button>
        <button v-if="modelValue" type="button" class="btn btn--ghost btn--sm" @click="update('')">지우기</button>
      </div>
      <input ref="fileInput" type="file" accept="image/*" hidden @change="onFileChange" />
      <div v-if="showLibrary" class="image-library">
        <p v-if="libraryLoading" class="text-muted text-xs">불러오는 중...</p>
        <p v-else-if="!libraryItems?.length" class="text-muted text-xs">아직 올린 이미지가 없습니다.</p>
        <div v-else class="image-library__grid">
          <button
            v-for="item in libraryItems"
            :key="item.id"
            type="button"
            class="image-library__item"
            :class="{ 'is-selected': item.url === modelValue }"
            :title="item.original_name"
            @click="pickFromLibrary(item.url)"
          >
            <img :src="item.url" :alt="item.original_name || ''" loading="lazy" />
          </button>
        </div>
      </div>
    </div>

    <div v-else-if="field.type === 'list'" class="list-input">
      <div v-for="(item, index) in listItems()" :key="index" class="list-input__item">
        <div class="list-input__head">
          <strong class="text-sm">{{ index + 1 }}번째</strong>
          <div>
            <button type="button" class="icon-btn" title="위로" aria-label="위로" @click="moveItem(index, -1)"><AppIcon name="up" :size="14" /></button>
            <button type="button" class="icon-btn" title="아래로" aria-label="아래로" @click="moveItem(index, 1)"><AppIcon name="down" :size="14" /></button>
            <button type="button" class="icon-btn icon-btn--danger" title="삭제" aria-label="삭제" @click="removeItem(index)"><AppIcon name="trash" :size="14" /></button>
          </div>
        </div>
        <FieldInput
          v-for="child in field.fields"
          :key="child.name"
          :field="child"
          :model-value="item[child.name]"
          :errors="errors"
          :error-key="`${errorKey}.${index}.${child.name}`"
          @update:model-value="(value) => updateItem(index, child.name, value)"
        />
      </div>
      <button
        v-if="listItems().length < (field.max || 20)"
        type="button"
        class="btn btn--ghost btn--sm"
        @click="addItem"
      >
        <AppIcon name="plus" :size="14" />
        {{ field.label }} 추가
      </button>
    </div>

    <span v-if="errors[errorKey]" class="field__error">{{ errors[errorKey][0] }}</span>
    <span v-else-if="field.help" class="field__hint">{{ field.help }}</span>
  </div>
</template>

<style scoped>
.color-input { display: flex; gap: var(--space-2); }
.image-library { margin-top: var(--space-2); padding: var(--space-3); border: 1px solid var(--border-default); border-radius: var(--radius-md); background: var(--bg-subtle); }
.image-library__grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(72px, 1fr)); gap: var(--space-2); max-height: 240px; overflow-y: auto; }
.image-library__item { padding: 0; border: 2px solid transparent; border-radius: var(--radius-sm); background: var(--bg-surface); cursor: pointer; aspect-ratio: 1; overflow: hidden; }
.image-library__item img { width: 100%; height: 100%; object-fit: cover; display: block; }
.image-library__item:hover, .image-library__item.is-selected { border-color: var(--color-primary-500); }
.color-input input[type="color"] {
  flex: 0 0 44px;
  height: var(--control-height);
  padding: 3px;
  border: 1px solid var(--border-default);
  border-radius: var(--radius-md);
  background: var(--bg-surface);
  cursor: pointer;
}
.image-input__preview {
  max-height: 140px;
  margin-bottom: var(--space-2);
  border: 1px solid var(--border-default);
  border-radius: var(--radius-md);
}
.image-input__actions { display: flex; flex-wrap: wrap; gap: var(--space-2); }
.list-input__item {
  padding: var(--space-3);
  margin-bottom: var(--space-2);
  border: 1px solid var(--border-default);
  border-radius: var(--radius-md);
  background: var(--bg-subtle);
}
.list-input__item .field { margin-bottom: var(--space-3); }
.list-input__head { display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--space-2); }
</style>
