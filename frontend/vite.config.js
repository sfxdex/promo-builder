import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'

// 관리자 화면은 nginx 를 거쳐 http://localhost:{APP_PORT}/admin/ 으로 열어요.
export default defineConfig({
  base: '/admin/',
  plugins: [vue()],
  server: {
    host: '0.0.0.0',
    port: 5173,
    strictPort: true,
    allowedHosts: true,
    // 브라우저는 nginx 포트로 접속하니까 HMR 웹소켓도 그 포트로 연결해요.
    hmr: {
      clientPort: Number(process.env.APP_PORT || 8080),
    },
  },
  // 버튼 테스트 (npm test). 브라우저 대신 jsdom 으로 화면을 그려서 클릭해 봐요.
  test: {
    environment: 'jsdom',
    include: ['tests/**/*.spec.js'],
  },
})
