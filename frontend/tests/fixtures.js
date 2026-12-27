// 테스트에서 쓰는 가짜 API 응답

export const sectionTypes = [
  {
    key: 'text_notice',
    label: '안내 문구',
    description: '',
    fields: [
      { name: 'title', label: '제목', type: 'text' },
      { name: 'body', label: '내용', type: 'textarea', required: true },
      { name: 'background_color', label: '배경색', type: 'color' },
    ],
    default_content: { title: '안내', body: '내용', background_color: '#ffffff' },
  },
  {
    key: 'faq',
    label: '자주 묻는 질문',
    description: '',
    fields: [
      { name: 'title', label: '제목', type: 'text' },
      { name: 'items', label: '질문', type: 'list', max: 3, fields: [
        { name: 'question', label: '질문', type: 'text', required: true },
        { name: 'answer', label: '답변', type: 'textarea', required: true },
      ] },
    ],
    default_content: { title: 'FAQ', items: [] },
  },
]

export function makePage(overrides = {}) {
  return {
    id: 1,
    title: '신년 이벤트',
    slug: 'newyear',
    status: 'draft',
    starts_at: null,
    ends_at: null,
    variables: [{ key: '기간', value: '1월' }],
    sections: [
      { id: 10, type: 'text_notice', sort_order: 1, is_visible: true, content: { title: '첫번째', body: 'a', background_color: '#ffffff' } },
      { id: 11, type: 'faq', sort_order: 2, is_visible: true, content: { title: '두번째', items: [] } },
    ],
    ...overrides,
  }
}

/** GET /api/builder-options 응답 (서버 config/builder.php 와 같은 모양) */
export const builderOptions = {
  fonts: [
    { key: 'pretendard', label: '프리텐다드 (깔끔한 기본)' },
    { key: 'noto_serif', label: '본명조 (고급스러운 느낌)' },
  ],
  templates: [
    { key: 'blank', label: '빈 페이지' },
    { key: 'event', label: '이벤트 기본 구성' },
  ],
  application_statuses: [
    { key: 'pending', label: '대기' },
    { key: 'confirmed', label: '확정' },
    { key: 'canceled', label: '취소' },
  ],
  apply_layouts: [
    { key: 'inline', label: '기본 (섹션 순서대로)' },
    { key: 'sticky', label: '따라다니기 (PC 오른쪽 고정, 모바일 하단 버튼)' },
  ],
  default_theme: { primary_color: '#1f5eff', font: 'pretendard', apply_layout: 'inline' },
  notices: { application_retention: '서버가 준 보관 기간 안내' },
}
