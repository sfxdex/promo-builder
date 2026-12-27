import { readdirSync, readFileSync, statSync } from 'node:fs'
import { join, relative } from 'node:path'
import { describe, expect, it } from 'vitest'

/** 법적 문구가 화면 코드에 있으면 실패해요. 서버 lang/ko/legal.php 에서 받아서 보여줘요. (AGENTS.md "법적 문구 규칙") */
export const LEGAL_PATTERN = /(약관|개인정보|처리방침|수집\s?항목|수집\s?목적|보유\s?기간|보관\s?기간|이용\s?기간|파기|제\s?3\s?자|위탁|동의합니다|동의하지\s?않|거부할\s?권리|법정대리인|통보\s?없이)/

const SRC = join(__dirname, '..', 'src')

function files(dir) {
  return readdirSync(dir).flatMap((name) => {
    const path = join(dir, name)
    if (statSync(path).isDirectory()) return files(path)
    return /\.(js|vue|css)$/.test(name) ? [path] : []
  })
}

// 주석을 같은 줄 수의 빈칸으로 바꿔요. (줄 번호가 밀리지 않게)
function stripComments(code) {
  const blank = (m) => m.replace(/[^\n]/g, ' ')
  return code
    .replace(/<!--[\s\S]*?-->/g, blank)
    .replace(/\/\*[\s\S]*?\*\//g, blank)
    .replace(/(^|[^:])\/\/.*$/gm, (m, before) => before + ' '.repeat(m.length - before.length))
}

export function legalLines(code) {
  const original = code.split('\n')
  return stripComments(code)
    .split('\n')
    .map((line, index) => (LEGAL_PATTERN.test(line) ? `${index + 1}  ${original[index].trim()}` : null))
    .filter(Boolean)
}

describe('법적 문구 규칙', () => {
  it('화면 코드에는 법적 문구를 직접 쓰지 않는다 (서버 lang/ko/legal.php 에서 받아서 보여줘요)', () => {
    const found = []
    for (const path of files(SRC)) {
      for (const hit of legalLines(readFileSync(path, 'utf8'))) {
        found.push(`${relative(SRC, path)}:${hit}`)
      }
    }
    expect(found, `법적 문구 규칙 위반 (lang/ko/legal.php 로 옮기세요):\n${found.join('\n')}`).toEqual([])
  })

  it('검사기가 법적 문구를 찾아내고 주석은 건너뛴다', () => {
    expect(legalLines('<span>[필수] 이용약관에 동의합니다.</span>')).toHaveLength(1)
    expect(legalLines("const text = '보유 기간: 1년'")).toHaveLength(1)
    expect(legalLines('<!-- 개인정보 설명 주석 -->\n// 약관 주석\n<p>이메일</p>')).toEqual([])
    expect(legalLines('<p>이메일을 입력해 주세요.</p>')).toEqual([])
  })
})
