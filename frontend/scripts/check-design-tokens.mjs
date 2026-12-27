/** 디자인 규칙 검사: 색·글자 크기는 토큰만, 인라인 색·이모지 금지, 셀렉트 공통 모양. (frontend/DESIGN.md) */
import { readFileSync, readdirSync, statSync } from 'node:fs'
import { join, relative } from 'node:path'

const TOKEN_FILE = join('src', 'styles', 'tokens.css')

function collect(dir) {
  return readdirSync(dir).flatMap((name) => {
    const path = join(dir, name)
    if (statSync(path).isDirectory()) return collect(path)
    return /\.(vue|css)$/.test(name) ? [path] : []
  })
}

const rules = [
  { name: '색은 토큰으로 (tokens.css 밖에서 색 값 금지)', where: 'style', pattern: /#[0-9a-fA-F]{3,8}\b|\b(rgba?|hsla?)\(/ },
  { name: '글자 크기는 토큰으로 (var(--font-size-*))', where: 'style', pattern: /font-size:\s*\d/ },
  { name: '템플릿에 직접 색 넣기 금지', where: 'template', pattern: /style="[^"]*\b(color|background)\s*:/ },
  { name: '이모지 금지 (아이콘은 AppIcon)', where: 'template', pattern: /\p{Extended_Pictographic}/u },
]

/** .vue 파일을 template / style 부분으로 나눠요. .css 는 전부 style */
function sections(file, source) {
  if (file.endsWith('.css')) return [{ kind: 'style', start: 0, text: source }]

  const result = []
  for (const kind of ['template', 'style']) {
    const regex = new RegExp(`<${kind}[^>]*>([\\s\\S]*?)</${kind}>`, 'g')
    for (const match of source.matchAll(regex)) {
      const start = source.slice(0, match.index).split('\n').length - 1
      result.push({ kind, start, text: match[0] })
    }
  }
  return result
}

const problems = []

for (const file of collect('src')) {
  if (file === TOKEN_FILE) continue
  const source = readFileSync(file, 'utf8')

  for (const section of sections(file, source)) {
    section.text.split('\n').forEach((line, i) => {
      if (line.trim().startsWith('/*') || line.trim().startsWith('//')) return
      for (const rule of rules) {
        if (rule.where === section.kind && rule.pattern.test(line)) {
          problems.push(`X  ${relative('.', file)}:${section.start + i + 1}  [${rule.name}]  ${line.trim().slice(0, 80)}`)
        }
      }
    })
  }
}

// 5. 셀렉트 모양 통일: <select> 태그(여러 줄이어도)에 class="input..." 이 있어야 하고,
//    appearance 는 공통 스타일 파일(components.css) 에서만 써요.
const COMPONENT_FILE = join('src', 'styles', 'components.css')
for (const file of collect('src')) {
  const source = readFileSync(file, 'utf8')
  for (const match of source.matchAll(/<select\b[^>]*>/g)) {
    if (!/\bclass="[^"]*\binput\b/.test(match[0])) {
      const line = source.slice(0, match.index).split('\n').length
      problems.push(`X  ${relative('.', file)}:${line}  [셀렉트는 class="input" 공통 모양으로]  <select ...>`)
    }
  }
  if (file !== COMPONENT_FILE && file !== TOKEN_FILE) {
    for (const section of sections(file, source).filter((s) => s.kind === 'style')) {
      section.text.split('\n').forEach((line, i) => {
        if (/\bappearance\s*:/.test(line)) {
          problems.push(`X  ${relative('.', file)}:${section.start + i + 1}  [appearance 는 components.css 에서만]  ${line.trim().slice(0, 80)}`)
        }
      })
    }
  }
}

if (problems.length) {
  console.log(problems.join('\n'))
  console.log(`\n디자인 규칙 위반 ${problems.length}건. frontend/DESIGN.md 를 확인하세요.`)
  process.exit(1)
}

console.log('O  디자인 규칙 위반 없음')
