import { reactive } from 'vue'

/** 화면 오른쪽 아래에 잠깐 뜨는 알림. alert() 대신 써요. */
export const toasts = reactive([])
let nextId = 1

function show(type, message, duration = 3000) {
  const id = nextId++
  toasts.push({ id, type, message })
  setTimeout(() => {
    const index = toasts.findIndex((t) => t.id === id)
    if (index !== -1) toasts.splice(index, 1)
  }, duration)
}

export const toast = {
  success: (message) => show('success', message),
  error: (message) => show('error', message, 5000),
}
