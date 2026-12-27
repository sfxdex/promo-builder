import axios from 'axios'
import { MESSAGES } from './messages'

/** Laravel API 호출용 axios. 세션 쿠키와 XSRF 토큰이 자동으로 같이 가요. (Sanctum SPA 인증) */
const api = axios.create({
  withCredentials: true,
  withXSRFToken: true,
  headers: {
    Accept: 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
  },
})

/** 서버 body { code, message, data } 를 풀어서 const { data, message, code } = await api.get(...) 로 쓰게 해요. */
export function unwrapResponse(response) {
  const body = response.data
  if (body && typeof body === 'object' && 'code' in body && 'data' in body) {
    response.code = body.code
    response.message = body.message
    response.data = body.data
  }
  return response
}

api.interceptors.response.use(unwrapResponse)

/** 로그인 전에 CSRF 쿠키를 먼저 받아와야 해요. */
export function getCsrfCookie() {
  return api.get('/sanctum/csrf-cookie')
}

/** 입력칸별 에러를 { 'content.title': ['메시지'] } 형태로 꺼내요. */
export function validationErrors(error) {
  return error.response?.data?.errors || {}
}

/** 에러 결과 코드. 분기할 때 써요. 예) errorCode(e) === 'DUPLICATE_APPLICATION' */
export function errorCode(error) {
  return error.response?.data?.code || null
}

/** 에러를 사람이 읽을 메시지 하나로. 서버 응답이 없으면(네트워크 문제) 프론트 문구를 써요. */
export function errorMessage(error) {
  if (error.response?.data?.message) return error.response.data.message
  // nginx 가 큰 파일을 앞에서 막으면 JSON 이 아닌 413 이 와요.
  return error.response?.status === 413 ? MESSAGES.PAYLOAD_TOO_LARGE : MESSAGES.NETWORK_ERROR
}

export default api
