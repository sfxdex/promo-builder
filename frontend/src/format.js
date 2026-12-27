/**
 * 숫자, 날짜, 전화번호 표시 규칙. 화면마다 다르게 보이지 않도록 여기 함수만 써요.
 * (규칙은 frontend/DESIGN.md 의 "글쓰기 규칙" 참고)
 */

export function formatNumber(value) {
  return Number(value || 0).toLocaleString('ko-KR')
}

export function formatPercent(value) {
  return `${Number(value || 0).toLocaleString('ko-KR', { maximumFractionDigits: 1 })}%`
}

function pad(n) {
  return String(n).padStart(2, '0')
}

/** 2027.01.02 */
export function formatDate(iso) {
  if (!iso) return '-'
  const date = new Date(iso)
  return `${date.getFullYear()}.${pad(date.getMonth() + 1)}.${pad(date.getDate())}`
}

/** 페이지 노출 기간. 둘 다 없으면 '상시' */
export function formatPeriod(startsAt, endsAt) {
  if (!startsAt && !endsAt) return '상시'
  if (!endsAt) return `${formatDate(startsAt)} ~`
  if (!startsAt) return `~ ${formatDate(endsAt)}`
  return `${formatDate(startsAt)} ~ ${formatDate(endsAt)}`
}

/** 2027.01.02 14:05 */
export function formatDateTime(iso) {
  if (!iso) return '-'
  const date = new Date(iso)
  return `${formatDate(iso)} ${pad(date.getHours())}:${pad(date.getMinutes())}`
}

/** '2027-01-02' -> '01.02' (차트 축) */
export function formatShortDate(ymd) {
  return ymd.slice(5).replace('-', '.')
}

/** 01012345678 -> 010-1234-5678 */
export function formatPhone(phone) {
  return String(phone || '').replace(/^(\d{3})(\d{3,4})(\d{4})$/, '$1-$2-$3')
}

const sourceLabels = {
  instagram: '인스타그램',
  naver: '네이버',
  kakao: '카카오',
  facebook: '페이스북',
}

/** utm_source -> 화면 이름. 없으면 '직접 유입' */
export function sourceLabel(source) {
  if (!source || source === '직접 유입') return '직접 유입'
  return sourceLabels[source] || source
}
