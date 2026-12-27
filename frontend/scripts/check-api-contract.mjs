/** 프론트가 부르는 주소가 백엔드 라우트(.routes.json)에 실제로 있는지 검사해요. (버튼 테스트는 API 를 mock 해서 못 잡는 빈틈) */
import { readFileSync, readdirSync, statSync } from 'node:fs'
import { join } from 'node:path'

const routesFile = process.argv[2] || '.routes.json'
const routes = JSON.parse(readFileSync(routesFile, 'utf8'))

// Laravel 패키지가 만드는 주소 (route:list --except-vendor 에서 빠져요)
const builtIn = [{ methods: ['GET'], uri: 'sanctum/csrf-cookie' }]

const backend = [
  ...routes.map((r) => ({ methods: r.method.split('|'), uri: r.uri.replace(/^\//, '') })),
  ...builtIn,
]

// src 안의 .vue, .js 파일 모으기
function collect(dir) {
  return readdirSync(dir).flatMap((name) => {
    const path = join(dir, name)
    if (statSync(path).isDirectory()) return collect(path)
    return /\.(vue|js)$/.test(name) ? [path] : []
  })
}

// 'api.post(`/api/pages/${id}/publish`)' 처럼 문자열로 쓴 주소 찾기
const callPattern = /(?:api\.(get|post|put|patch|delete)\(\s*)?[`'"](\/(?:api|auth|sanctum|preview|p)\/[^`'"]*)[`'"]/g

const calls = []
for (const file of collect('src')) {
  const source = readFileSync(file, 'utf8')
  for (const match of source.matchAll(callPattern)) {
    const method = (match[1] || 'get').toUpperCase()
    // ${...} 는 변수 자리 -> {param}, 쿼리스트링은 버림
    const uri = match[2].split('?')[0].replace(/\$\{[^}]+\}/g, '{param}').replace(/^\/|\/$/g, '')
    calls.push({ file, method, uri })
  }
}

function sameUri(frontUri, backUri) {
  const a = frontUri.split('/')
  const b = backUri.split('/')
  if (a.length !== b.length) return false
  return a.every((seg, i) => {
    const isParam = /^\{.+\}$/.test(b[i])
    return isParam ? true : seg === b[i]
  })
}

let failed = 0
for (const call of calls) {
  const found = backend.some((r) => r.methods.includes(call.method) && sameUri(call.uri, r.uri))
  if (found) {
    console.log(`O  ${call.method.padEnd(6)} /${call.uri}`)
  } else {
    failed++
    console.log(`X  ${call.method.padEnd(6)} /${call.uri}   <- 백엔드에 없는 주소 (${call.file})`)
  }
}

console.log(`\n프론트 API 호출 ${calls.length}개 중 ${failed}개가 백엔드 라우트와 맞지 않아요.`)
process.exit(failed > 0 ? 1 : 0)
