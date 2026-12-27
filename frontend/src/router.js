import { createRouter, createWebHistory } from 'vue-router'
import { auth, fetchMe, fetchTrialInfo } from './auth'
import LoginView from './views/LoginView.vue'
import RegisterView from './views/RegisterView.vue'
import ForgotPasswordView from './views/ForgotPasswordView.vue'
import AccountView from './views/AccountView.vue'
import DashboardView from './views/DashboardView.vue'
import PageListView from './views/PageListView.vue'
import PageEditView from './views/PageEditView.vue'
import ApplicationsView from './views/ApplicationsView.vue'
import StatsView from './views/StatsView.vue'

const router = createRouter({
  history: createWebHistory('/admin/'),
  routes: [
    { path: '/login', name: 'login', component: LoginView, meta: { guest: true } },
    { path: '/register', name: 'register', component: RegisterView, meta: { guest: true, serviceOnly: true } },
    { path: '/forgot-password', name: 'forgot-password', component: ForgotPasswordView, meta: { guest: true, serviceOnly: true } },
    { path: '/account', name: 'account', component: AccountView },
    { path: '/', name: 'dashboard', component: DashboardView },
    { path: '/pages', name: 'pages', component: PageListView },
    { path: '/pages/:id', name: 'page-edit', component: PageEditView, props: true },
    { path: '/pages/:id/applications', name: 'applications', component: ApplicationsView, props: true },
    { path: '/pages/:id/stats', name: 'stats', component: StatsView, props: true },
    { path: '/:pathMatch(.*)*', redirect: '/' },
  ],
})

// 로그인 안 했으면 로그인 화면으로
router.beforeEach(async (to) => {
  if (!auth.checked) {
    await Promise.all([fetchMe(), fetchTrialInfo()])
  }

  // 체험판 모드에서는 회원가입·비밀번호 찾기 화면이 없어요.
  if (to.meta.serviceOnly && auth.trial.enabled) {
    return { name: 'login' }
  }

  if (!to.meta.guest && !auth.user) {
    return { name: 'login' }
  }

  if (to.meta.guest && auth.user) {
    return { name: 'dashboard' }
  }
})

export default router
