import { readdirSync, readFileSync, statSync } from 'node:fs'
import { join, relative } from 'node:path'
import { describe, expect, it } from 'vitest'

/** 주석 한 덩어리가 설명 2줄을 넘으면 실패해요. (AGENTS.md "주석 규칙", 백엔드는 CommentRulesTest.php) */
export const MAX_LINES = 2

const ROOT = join(__dirname, '..')
const DIRS = ['src', 'tests', 'scripts']

function files(dir) {
  return readdirSync(dir).flatMap((name) => {
    const path = join(dir, name)
    if (statSync(path).isDirectory()) return files(path)
    return /\.(js|mjs|vue|css)$/.test(name) ? [path] : []
  })
}

function proseLines(comment) {
  return comment
    .split('\n')
    .map((line) => line.trim().replace(/^(\/\*\*?|\*\/|\*|\/\/|<!--)/, '').replace(/(\*\/|-->)$/, '').trim())
    .filter((text) => text && !/^@(param|returns?|type|typedef|property|see)\b/.test(text)).length
}

export function longComments(code) {
  const blocks = []
  for (const match of code.matchAll(/\/\*[\s\S]*?\*\/|<!--[\s\S]*?-->/g)) {
    blocks.push([code.slice(0, match.index).split('\n').length, match[0]])
  }
  const lines = code.split('\n')
  for (let i = 0; i < lines.length; i++) {
    if (!/^\s*\/\//.test(lines[i])) continue
    const start = i
    while (i + 1 < lines.length && /^\s*\/\//.test(lines[i + 1])) i++
    blocks.push([start + 1, lines.slice(start, i + 1).join('\n')])
  }
  return blocks
    .map(([line, text]) => [line, proseLines(text)])
    .filter(([, count]) => count > MAX_LINES)
    .sort((a, b) => a[0] - b[0])
}

describe('주석 규칙', () => {
  it('주석은 2줄까지만 쓴다 (요약하거나 함수 이름으로 풀어 주세요)', () => {
    const found = []
    for (const dir of DIRS) {
      for (const path of files(join(ROOT, dir))) {
        for (const [line, count] of longComments(readFileSync(path, 'utf8'))) {
          found.push(`${relative(ROOT, path)}:${line}  주석 ${count}줄 (최대 ${MAX_LINES}줄)`)
        }
      }
    }
    expect(found, `주석 규칙 위반:\n${found.join('\n')}`).toEqual([])
  })

  it('검사기가 긴 주석을 찾아낸다', () => {
    expect(longComments('/**\n * 하나\n * 둘\n * 셋\n */')).toEqual([[1, 3]])
    expect(longComments('// 하나\n// 둘\n// 셋')).toEqual([[1, 3]])
    expect(longComments('<!-- 하나\n둘\n셋 -->')).toEqual([[1, 3]])
    expect(longComments('// 하나\n// 둘\nconst a = 1')).toEqual([])
  })
})
