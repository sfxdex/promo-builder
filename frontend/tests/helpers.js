import { h } from 'vue'
import { createMemoryHistory, createRouter, RouterView } from 'vue-router'
import { flushPromises, mount } from '@vue/test-utils'

const Empty = { render: () => h('div') }

/**
 * 실제 앱과 같은 이름의 라우트를 만들고, 테스트할 화면만 진짜 컴포넌트로 넣어요.
 * 예) mountView(PageEditView, { name: 'page-edit', path: '/pages/1' })
 */
export async function mountView(component, { name, path }) {
  const routes = [
    { path: '/', name: 'dashboard', component: Empty },
    { path: '/pages', name: 'pages', component: Empty },
    { path: '/login', name: 'login', component: Empty },
    { path: '/register', name: 'register', component: Empty },
    { path: '/forgot-password', name: 'forgot-password', component: Empty },
    { path: '/account', name: 'account', component: Empty },
    { path: '/pages/:id', name: 'page-edit', component: Empty, props: true },
    { path: '/pages/:id/applications', name: 'applications', component: Empty, props: true },
    { path: '/pages/:id/stats', name: 'stats', component: Empty, props: true },
  ].map((route) => (route.name === name ? { ...route, component } : route))

  const router = createRouter({ history: createMemoryHistory(), routes })
  router.push(path)
  await router.isReady()

  const wrapper = mount({ render: () => h(RouterView) }, {
    global: { plugins: [router] },
    attachTo: document.body,
  })
  await flushPromises()

  return { wrapper, router }
}

/** 화면에 보이는 글자로 버튼 찾기. 없으면 테스트가 바로 실패해요. */
export function button(wrapper, text) {
  const found = wrapper.findAll('button').find((b) => b.text().trim() === text)
  if (!found) {
    throw new Error(`'${text}' 버튼을 찾을 수 없어요.`)
  }
  return found
}

/** 서버가 보냈다고 가정하는 결과 문구. 화면이 이 값을 그대로 보여주는지 확인할 때 써요. */
export const SERVER_MESSAGE = '서버가 정한 결과 문구'

/**
 * api.js 의 unwrapResponse 를 거친 성공 응답 모양
 *   { data, message, code }
 */
export function ok(data, { message = SERVER_MESSAGE, code = 'OK' } = {}) {
  return Promise.resolve({ data, message, code })
}

/** 서버 응답 규칙을 따른 에러 응답 (HTTP 상태 + { code, message, data, errors }) */
export function apiError(status, code, message, errors = null) {
  const error = new Error(String(status))
  error.response = { status, data: { code, message, data: null, errors } }
  return Promise.reject(error)
}

/** 422 검증 에러 모양 */
export function validationError(errors) {
  return apiError(422, 'VALIDATION_FAILED', '입력한 내용을 다시 확인해 주세요.', errors)
}

export { flushPromises }
