import { createApp } from 'vue'
import App from './App.vue'
import router from './router'
import api from './api'
import { auth } from './auth'
import { toast } from './toast'
import { errorCode, errorMessage } from './api'
import './styles/index.css'

// 세션이 끝나 401 이 오면 로그인 화면으로 보내요. 로그인 확인(/api/me)과 로그인 없이 쓰는 화면은 제외해요.
api.interceptors.response.use(
  (response) => response,
  (error) => {
    const isLoginCheck = error.config?.url === '/api/me'
    if (error.response?.status === 401 && !isLoginCheck && !router.currentRoute.value.meta.guest) {
      auth.user = null
      if (errorCode(error) === 'TRIAL_EXPIRED') toast.error(errorMessage(error))
      router.push({ name: 'login' })
    }
    return Promise.reject(error)
  },
)

createApp(App).use(router).mount('#app')
