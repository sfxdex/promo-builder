/** 서버 응답 없이 프론트에서만 생기는 문구(네트워크 끊김, 복사 등). 서버 결과는 응답의 message 를 써요. */
export const MESSAGES = {
  NETWORK_ERROR: '서버에 연결하지 못했습니다. 잠시 후 다시 시도해 주세요.',
  TRIAL_ENDED: '체험판 시간이 끝났습니다. 다시 시작해 주세요.',
  PAYLOAD_TOO_LARGE: '파일이 너무 큽니다. 이미지는 5MB 이하만 올릴 수 있습니다.',
  LINK_COPIED: '광고 링크를 복사했습니다.',
  URL_COPIED: '공개 주소를 복사했습니다.',
  COPY_MANUALLY: '아래 주소를 복사해 주세요.',
  LEAVE_UNSAVED: '저장하지 않은 내용이 있습니다. 그래도 이동하시겠습니까?',
}
