import { readdirSync, readFileSync, statSync } from 'node:fs'
import { join, relative } from 'node:path'
import { describe, expect, it } from 'vitest'

/** 결과/에러 문구를 화면 코드에 직접 쓰면 실패해요. 서버 message 나 src/messages.js 를 써요. */
const SRC = join(__dirname, '..', 'src')
const ALLOWED = ['messages.js'] // 문구를 모아두는 파일

function files(dir) {
  return readdirSync(dir).flatMap((name) => {
    const path = join(dir, name)
    if (statSync(path).isDirectory()) return files(path)
    return /\.(js|vue)$/.test(name) ? [path] : []
  })
}

// .vue 는 <script> 안만 검사해요. (템플릿의 빈 상태 안내 같은 화면 글자는 문구 규칙 대상이 아니에요)
function scriptOnly(path, code) {
  if (!path.endsWith('.vue')) return code
  return code.replace(/^([\s\S]*?)(<script[^>]*>)|(<\/script>)([\s\S]*)$/g, (m, before, open, close, after) =>
    open ? before.replace(/[^\n]/g, '') + open : close + after.replace(/[^\n]/g, ''),
  )
}

// 주석은 검사에서 빼요.
function stripComments(code) {
  return code.replace(/\/\*[\s\S]*?\*\//g, (m) => m.replace(/[^\n]/g, '')).replace(/(^|[^:])\/\/.*$/gm, '$1')
}

const RULES = [
  { name: 'toast 에 문구를 직접 넣음 (서버 message 나 MESSAGES 를 쓰세요)', pattern: /toast\.(success|error|info|warning)\(\s*['"`]/ },
  { name: 'alert 로 문구를 직접 띄움 (toast 와 서버 message 를 쓰세요)', pattern: /\balert\(\s*['"`]/ },
  { name: '|| 뒤에 한글 기본 문구를 직접 씀 (MESSAGES 에 두세요)', pattern: /\|\|\s*['"`][^'"`]*[가-힣]/ },
]

function violations() {
  const found = []
  for (const path of files(SRC)) {
    const file = relative(SRC, path)
    if (ALLOWED.includes(file)) continue
    const lines = stripComments(scriptOnly(path, readFileSync(path, 'utf8'))).split('\n')
    lines.forEach((line, index) => {
      for (const rule of RULES) {
        if (rule.pattern.test(line)) found.push(`${file}:${index + 1}  ${rule.name}\n    ${line.trim()}`)
      }
    })
  }
  return found
}

describe('응답 문구 규칙', () => {
  it('화면 코드에 결과/에러 문구를 직접 쓰지 않는다', () => {
    const found = violations()
    expect(found, `\n${found.join('\n')}`).toEqual([])
  })
})
