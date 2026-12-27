---
name: admin-design-system
description: 관리자 화면(Vue, frontend/)의 UI 를 새로 만들거나 고칠 때 사용. 화면 추가, 버튼/카드/표/폼/차트 추가, 스타일 수정, 문구 수정, "디자인 맞춰줘", "톤앤매너" 요청. 공개 프로모션 페이지(backend/resources/views)는 해당하지 않음.
---

# 관리자 디자인 시스템 따르기

작업 전에 `frontend/DESIGN.md` 를 읽어요. 규칙과 이유가 거기 있고, 이 스킬은 작업 순서예요.

## 1. 먼저 있는 걸 찾기

새로 만들기 전에 아래에 이미 있는지 확인해요.

- 컴포넌트: `frontend/src/components/ui/` (PageHeader, StatCard, LineChart, StatusBadge, EmptyState, AppModal, LoadError, AppIcon, ToastHost)
- 클래스: `frontend/src/styles/components.css` (btn, icon-btn, card, badge, table, segmented, field, input, progress, list-row, empty-state)
- 레이아웃: `frontend/src/styles/layout.css` (content, page-header, grid--stats, grid--main, stack, toolbar)
- 표시 함수: `frontend/src/format.js` (formatNumber, formatPercent, formatDate, formatDateTime, formatPhone, sourceLabel)

같은 모양이 두 번째로 필요해지면 그때 공통 컴포넌트로 뽑아요. 한 번 쓰는 건 화면의 `<style scoped>` 에 둬요.

## 2. 화면 뼈대

```vue
<template>
  <div class="content">
    <PageHeader title="화면 제목" description="이 화면에서 하는 일 한 줄" :back="{ name: 'pages' }">
      <button class="btn btn--primary"><AppIcon name="plus" :size="16" /> 주요 행동</button>
    </PageHeader>

    <div class="stack">
      <div class="grid grid--stats"> StatCard 4개 </div>
      <section class="card">
        <header class="card__header"><h2 class="card__title">카드 제목</h2></header>
        <div class="card__body"> 내용 </div>
      </section>
    </div>
  </div>
</template>
```

## 3. 체크리스트

- [ ] 색, 글자 크기, 간격, 모서리는 `var(--토큰)` 만 썼다. 새 값이 필요하면 `tokens.css` 에 토큰을 추가하고 DESIGN.md 표에도 적었다
- [ ] Primary 버튼은 화면에 하나
- [ ] 아이콘은 `AppIcon` 만. 아이콘 버튼에는 `title`, `aria-label`
- [ ] 결과 알림은 `toast`, 되돌릴 수 없는 동작은 `confirm` 으로 결과까지 설명
- [ ] 빈 상태는 `EmptyState` 로 "무엇이 없는지 + 다음 행동"
- [ ] 숫자, 날짜, 전화번호, 유입 경로는 `format.js` 함수로
- [ ] 문구는 정중한 표현(합니다, 해 주세요. AGENTS.md "문구 톤앤매너"), 버튼은 동사, 이모지 없음
- [ ] 개인정보는 필요한 화면에서만, 요약 화면에서는 가린 값
- [ ] 760px 폭에서 깨지지 않는다
- [ ] 새 버튼은 `frontend/tests/` 에 버튼 테스트를 추가했다

## 4. 확인

```bash
docker compose exec node node scripts/check-design-tokens.mjs   # 디자인 규칙
docker compose exec node npm test                               # 버튼 테스트
```

마지막에는 `verify-loop` 스킬로 전체 검수를 돌려요.

## 하지 말 것

- 다른 UI 라이브러리(Element, Vuetify, Tailwind 등), 다른 아이콘 세트, 차트 라이브러리 추가 (필요하면 사용자에게 먼저 물어봐요)
- 화면마다 다른 버튼/카드 모양 만들기
- `alert()` 사용
- 레퍼런스 템플릿의 그라데이션, 여러 색 차트, 일러스트 가져오기 (DESIGN.md 1장 참고)
