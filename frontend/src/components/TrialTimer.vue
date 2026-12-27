<script setup>
/** 체험판 남은 시간. 0이 되면 end 를 알려서 로그인 화면으로 보내요. (docs/policies/05-trial-mode.md) */
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'

const props = defineProps({ expiresAt: { type: String, required: true } })
const emit = defineEmits(['end'])

const now = ref(Date.now())
let timer = null

const secondsLeft = computed(() => Math.max(0, Math.floor((new Date(props.expiresAt).getTime() - now.value) / 1000)))
const label = computed(() => {
  const minutes = String(Math.floor(secondsLeft.value / 60)).padStart(2, '0')
  const seconds = String(secondsLeft.value % 60).padStart(2, '0')
  return `${minutes}:${seconds}`
})

onMounted(() => {
  timer = setInterval(() => {
    now.value = Date.now()
    if (secondsLeft.value === 0) {
      clearInterval(timer)
      emit('end')
    }
  }, 1000)
})
onBeforeUnmount(() => clearInterval(timer))
</script>

<template>
  <div class="trial-timer" role="timer">
    <p class="text-strong text-sm">체험판</p>
    <p class="text-muted text-xs">남은 시간 <span class="trial-timer__time">{{ label }}</span></p>
  </div>
</template>
