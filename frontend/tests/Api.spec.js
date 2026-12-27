import { describe, expect, it } from 'vitest'
import { errorCode, errorMessage, unwrapResponse, validationErrors } from '../src/api'
import { MESSAGES } from '../src/messages'

// 서버 응답 규칙: HTTP 상태 그대로 + body { code, message, data, errors }
describe('api.js 응답 처리', () => {
  it('성공 응답의 body 를 data, message, code 로 풀어준다', () => {
    const response = unwrapResponse({
      status: 201,
      data: { code: 'PAGE_CREATED', message: '페이지를 만들었습니다.', data: { id: 3 }, errors: null },
    })

    expect(response.data).toEqual({ id: 3 })
    expect(response.message).toBe('페이지를 만들었습니다.')
    expect(response.code).toBe('PAGE_CREATED')
  })

  it('규칙 모양이 아닌 응답(CSRF 쿠키 등)은 그대로 둔다', () => {
    const response = unwrapResponse({ status: 204, data: '' })

    expect(response.data).toBe('')
    expect(response.message).toBeUndefined()
  })

  it('에러는 서버의 code, message, errors 를 그대로 꺼낸다', () => {
    const error = {
      response: {
        status: 422,
        data: { code: 'DUPLICATE_APPLICATION', message: '이미 신청하신 번호입니다.', data: null, errors: { phone: ['이미 신청하신 번호입니다.'] } },
      },
    }

    expect(errorCode(error)).toBe('DUPLICATE_APPLICATION')
    expect(errorMessage(error)).toBe('이미 신청하신 번호입니다.')
    expect(validationErrors(error)).toEqual({ phone: ['이미 신청하신 번호입니다.'] })
  })

  it('서버 응답이 없으면(네트워크 문제) 프론트 문구를 쓴다', () => {
    const error = new Error('Network Error')

    expect(errorMessage(error)).toBe(MESSAGES.NETWORK_ERROR)
    expect(errorCode(error)).toBeNull()
    expect(validationErrors(error)).toEqual({})
  })

  it('nginx 가 막은 413 은 파일 크기 안내를 보여준다', () => {
    const error = { response: { status: 413, data: '<html>413 Request Entity Too Large</html>' } }

    expect(errorMessage(error)).toBe(MESSAGES.PAYLOAD_TOO_LARGE)
  })
})
