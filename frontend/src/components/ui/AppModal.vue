<script setup>
/** 화면 위에 뜨는 팝업. ESC, 바깥 클릭, X 버튼으로 닫히고, 열려 있는 동안 뒤 화면은 스크롤되지 않아요. (DESIGN.md "팝업") */
import { nextTick, onBeforeUnmount, ref, watch } from 'vue'
import AppIcon from './AppIcon.vue'

const props = defineProps({
  open: { type: Boolean, default: false },
  title: { type: String, required: true },
  description: { type: String, default: '' },
  size: { type: String, default: 'md' }, // md: 확인·짧은 폼, lg: 목록·카드 고르기
})
const emit = defineEmits(['close'])

const panel = ref(null)
let opener = null

function onKeydown(event) {
  if (event.key === 'Escape') emit('close')
}

watch(() => props.open, async (open) => {
  if (open) {
    opener = document.activeElement
    document.body.classList.add('has-modal')
    document.addEventListener('keydown', onKeydown)
    await nextTick()
    panel.value?.focus()
  } else {
    document.body.classList.remove('has-modal')
    document.removeEventListener('keydown', onKeydown)
    opener?.focus?.()
  }
}, { immediate: true })

onBeforeUnmount(() => {
  document.body.classList.remove('has-modal')
  document.removeEventListener('keydown', onKeydown)
})
</script>

<template>
  <div v-if="open" class="modal" @click.self="emit('close')">
    <div
      ref="panel"
      class="modal__panel"
      :class="`modal__panel--${size}`"
      role="dialog"
      aria-modal="true"
      aria-labelledby="modal-title"
      tabindex="-1"
    >
      <header class="modal__header">
        <div>
          <h2 id="modal-title" class="modal__title">{{ title }}</h2>
          <p v-if="description" class="text-muted text-sm">{{ description }}</p>
        </div>
        <button type="button" class="icon-btn" title="닫기" aria-label="닫기" @click="emit('close')">
          <AppIcon name="close" :size="18" />
        </button>
      </header>
      <div class="modal__body">
        <slot />
      </div>
    </div>
  </div>
</template>
