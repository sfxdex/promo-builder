import api from './api'

/**
 * 관리자 화면이 고르는 목록 (글꼴, 시작 구성, 신청 상태).
 * 목록은 서버 설정(config/builder.php) 한 곳에만 있고, 화면은 한 번 받아서 같이 써요.
 */
let cached = null

export function getBuilderOptions() {
  if (!cached) {
    cached = api.get('/api/builder-options').then(({ data }) => data).catch((error) => {
      cached = null // 실패하면 다음에 다시 받아요
      throw error
    })
  }
  return cached
}

/** 테스트에서 캐시를 비울 때 */
export function resetBuilderOptions() {
  cached = null
}
