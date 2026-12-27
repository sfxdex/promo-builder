# 04. 입력값과 출력 안전 규칙

페이지 주인이 넣은 값이 공개 페이지, 미리보기, CSV 로 나갈 때 지키는 규칙입니다.
저장할 때 막고, 화면에 그릴 때 한 번 더 거릅니다. 저장 전 미리보기는 저장 규칙을 다 돌리지 않으므로 그리는 쪽 규칙이 마지막 방어선입니다.

## 주소

| 종류 | 허용 | 막음 | 관리 위치 |
|---|---|---|---|
| 링크 (버튼, 유튜브) | `https://`, `http://`, `/`로 시작하는 경로, `#앵커`, `tel:`, `mailto:` | `//외부주소`, `javascript:`, `ftp:` 등 그 밖의 전부 | `ViewHelper::LINK_URL_PATTERN` |
| 이미지 | `https://`, `/`로 시작하는 경로 | `http://`(HTTPS 페이지에서 Mixed Content 경고), `//외부주소`, 따옴표·괄호·공백이 들어간 주소 | `ViewHelper::IMAGE_URL_PATTERN` |

- 저장: 섹션 입력 항목 type 이 `url` 이면 `LinkUrl`, `image` 면 `ImageUrl` 규칙으로 검사합니다.
- 출력: 링크는 `ViewHelper::link()`, 이미지는 모든 `<img src>`와 배경에 `ViewHelper::safeImageUrl()`, 섹션 배경색은 `ViewHelper::safeColor()`를 씁니다.
- `#앵커`가 실제로 페이지에 있는지는 검사하지 않습니다. 섹션은 나중에 추가될 수 있고, 없는 앵커는 눌러도 이동만 안 할 뿐 위험하지 않습니다.

## 페이지 설정

- 페이지 주소(slug)는 소문자로 저장합니다. 대문자로 입력해도 소문자로 바꿉니다. 저장, 공개 주소 조회, 캐시 키가 모두 같은 소문자 값을 써서 대소문자만 다른 주소가 서로 다른 캐시를 보지 않게 합니다.
- 종료일만 바꿀 때도 이미 저장된 시작일보다 뒤여야 합니다.

- 변수 이름은 한 페이지 안에서 겹칠 수 없습니다.
- 섹션을 모두 숨기면 발행할 수 없습니다. 이미 발행된 페이지라면 공개 주소에는 이전 발행본이 그대로 보인다고 알려 줍니다.

## 업로드

- 이미지는 5MB 이하, jpg·png·gif·webp 만 받습니다.
- PHP(10MB)나 nginx(12MB)가 먼저 막아도 사용자에게는 같은 뜻의 한국어 안내가 나가야 합니다.
  - PHP 가 막으면 `validation.custom.file.uploaded`
  - nginx 가 막으면(413, JSON 아님) 프론트의 `MESSAGES.PAYLOAD_TOO_LARGE`
- 올린 이미지는 `/storage/` 공개 경로에 있습니다. 공개 페이지에 쓰는 이미지 전용이며, 비공개 파일 용도로 쓰지 않습니다.

## 신청자 데이터

- 이름 검색에서 `%`, `_`는 글자 그대로 찾습니다.
- CSV 의 칸이 `=`, `+`, `-`, `@`, 탭, 줄바꿈으로 시작하면 앞에 `'`를 붙여 엑셀이 수식으로 실행하지 않게 합니다.
- CSV 의 전화번호는 `010-1234-5678` 형식으로 내려 줍니다. 숫자만 있으면 엑셀이 앞자리 0 을 지웁니다.
- 같은 번호로 동시에 신청이 들어와도 한 건만 저장하고, 나머지는 "이미 신청한 번호" 안내(422)를 돌려줍니다. DB 유니크 제약이 최종 판단이고, 이때 에러 로그를 남기지 않습니다(로그에 신청자 정보가 남지 않게).

## 응답 보안 헤더

- 모든 응답에 `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin` 을 붙입니다.
  - Laravel 응답은 `SecurityHeaders` 미들웨어가, nginx 가 바로 내보내는 정적 파일(관리자 화면, `/storage`)은 `docker/nginx/static-headers.conf` 가 붙입니다.
- HSTS 는 Cloudflare(SSL/TLS > Edge Certificates)에서 켭니다. 앱 쪽에서는 붙이지 않습니다.
- 관리자 화면의 `index.html` 은 `Cache-Control: no-cache`, 빌드된 `/admin/assets/*` 는 `immutable` 로 내보냅니다. 배포 후 예전 `index.html` 이 없는 JS 파일을 찾지 않게 하기 위해서입니다.
- nginx 리다이렉트는 상대 주소(`absolute_redirect off`)로 보냅니다. 컨테이너 nginx 는 HTTP 로 받기 때문에 절대 주소면 `http://` 로 내려가는 단계가 생깁니다.
- 공개 페이지(`/p/*`)는 세션·CSRF 쿠키를 만들지 않습니다. 익명 방문마다 세션이 쌓이지 않고, 나중에 CDN 캐시를 켜도 쿠키가 캐시에 섞이지 않게 하기 위해서입니다. 신청·방문 API(`/api/public/*`)는 원래 CSRF 검사를 하지 않습니다.
- CORS 는 같은 도메인(`APP_URL`)만 허용합니다. 관리자 화면과 공개 페이지가 모두 같은 도메인이라 다른 출처를 열 이유가 없습니다.
- CSP 는 아직 넣지 않습니다. 글꼴 CDN, 유튜브 영상, 페이지 테마의 인라인 스타일을 모두 허용 목록으로 정리한 뒤에 넣습니다.

## 접속 IP

- Laravel 은 `X-Forwarded-For` 같은 프록시 헤더를 믿지 않습니다. 누구나 보낼 수 있는 헤더라 요청 제한을 우회할 수 있기 때문입니다.
- 실제 IP 는 nginx 가 정합니다. 운영에서는 nginx `real_ip` 설정으로 Cloudflare 대역에서 온 요청만 `CF-Connecting-IP`를 믿고, 그 값이 `REMOTE_ADDR`로 PHP 에 전달됩니다.
