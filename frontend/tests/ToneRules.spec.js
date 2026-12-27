import { readdirSync, readFileSync, statSync } from 'node:fs'
import { join, relative } from 'node:path'
import { describe, expect, it } from 'vitest'

/** 화면 문구에 해요체가 있으면 실패해요. 정중한 표현(합니다, 해 주세요)으로 써요. (AGENTS.md "문구 톤앤매너") */
export const CASUAL_PATTERN = /(해|어|아|에|예|돼|줘|봐|와|가|져|워|네|게|래|대|지|죠|려|까|나|써|겨|춰|둬|거|군|커|파|빠|내|러|라|싸|떠|퍼|잖|데)요(?=[\s.,!?'"<)`]|$)/

const SRC = join(__dirname, '..', 'src')

function files(dir) {
  return readdirSync(dir).flatMap((name) => {
    const path = join(dir, name)
    if (statSync(path).isDirectory()) return files(path)
    return /\.(js|vue)$/.test(name) ? [path] : []
  })
}

function stripComments(code) {
  const blank = (m) => m.replace(/[^\n]/g, ' ')
  return code
    .replace(/<!--[\s\S]*?-->/g, blank)
    .replace(/\/\*[\s\S]*?\*\//g, blank)
    .replace(/(^|[^:'"])\/\/.*$/gm, (m, before) => before + ' '.repeat(m.length - before.length))
}

export function casualLines(code) {
  const original = code.split('\n')
  return stripComments(code)
    .split('\n')
    .map((line, index) => (CASUAL_PATTERN.test(line) ? `${index + 1}  ${original[index].trim()}` : null))
    .filter(Boolean)
}

describe('문구 톤앤매너', () => {
  it('화면 문구는 정중한 표현(합니다, 해 주세요)으로 쓴다', () => {
    const found = []
    for (const path of files(SRC)) {
      for (const hit of casualLines(readFileSync(path, 'utf8'))) {
        found.push(`${relative(SRC, path)}:${hit}`)
      }
    }
    expect(found, `해요체 대신 정중한 표현으로 써 주세요:\n${found.join('\n')}`).toEqual([])
  })

  it('검사기가 해요체를 찾아내고 주석과 정중한 요청은 건너뛴다', () => {
    expect(casualLines('<p>아직 페이지가 없어요</p>')).toHaveLength(1)
    expect(casualLines("confirm('삭제할까요?')")).toHaveLength(1)
    expect(casualLines('<p>저장했습니다. 다시 시도해 주세요.</p>')).toEqual([])
    expect(casualLines('<p>첫 페이지를 만들어 보세요.</p>')).toEqual([])
    expect(casualLines('// 주석은 괜찮아요\n<!-- 여기도 괜찮아요 -->')).toEqual([])
  })
})
