#!/bin/bash
# =====================================================================
# Claude Code PreToolUse hook (Write / Edit / MultiEdit)
# 비밀번호, API 키 같은 비밀 값을 일반 파일에 평문으로 쓰지 못하게 막아요.
# 비밀 값은 .env 에만 저장하고, 코드에서는 env() / config() 로 읽어요.
#   exit 0 : 허용 / exit 2 : 차단
# =====================================================================

input=$(cat)

# 수정하려는 파일 경로 꺼내기 ("file_path":"..." )
file_path=$(printf '%s' "$input" | grep -oE '"file_path"[[:space:]]*:[[:space:]]*"[^"]*"' | head -1 | sed -E 's/.*:[[:space:]]*"([^"]*)"/\1/')
file_name=$(basename "$file_path")

block() {
    echo "[차단됨] $file_path 에 $1" >&2
    echo "비밀 값은 .env 에만 넣고, 코드와 문서에서는 env('KEY') 나 config('...') 로 읽어주세요. 예시 파일(.env.example)에는 값을 비워두세요." >&2
    exit 2
}

# .env, .env.local, .env.testing 같은 실제 환경 파일은 비밀 값을 넣는 곳이라 허용해요.
# 단, 예시/템플릿 파일(.env.example, .env.docker)은 git 에 올라가니까 검사해요.
case "$file_name" in
    .env|.env.local|.env.testing|.env.production|.env.staging)
        exit 0
        ;;
esac

# 수정 내용만 검사 (content, new_string)
content=$(printf '%s' "$input" | tr -d '\r')

# 테스트 코드의 가짜 비밀번호(User::factory()->create(['password' => 'secret1234']))는
# 실제 비밀 값이 아니라서 1) 검사는 건너뛰어요. 2) 실제 키 형태 검사는 테스트도 해요.
is_test=0
case "$file_path" in
    */tests/*) is_test=1 ;;
esac

# 1) 이름이 비밀 값처럼 생긴 키에 실제 값이 들어간 경우
#    PASSWORD=abc12345, "api_key": "abcd...", DB_PASSWORD: something
#    값이 비어 있거나, env(...) / ${...} / config(...) 로 읽는 건 괜찮아요.
if [ "$is_test" = 0 ] && printf '%s' "$content" | grep -qiE '(password|passwd|pwd|secret|api[_-]?key|access[_-]?key|private[_-]?key|auth[_-]?token|client[_-]?secret)[a-z_]*[\\"'"'"']*[[:space:]]*(=>|=|:)[[:space:]]*(\\?["'"'"'])?[A-Za-z0-9!@#%^&*+/_.-]{6,}'; then
    # 허용 예외: 검증 규칙, 캐스팅, 변수 참조, 빈 값 안내 문구
    matched=$(printf '%s' "$content" | grep -oiE '(password|passwd|pwd|secret|api[_-]?key|access[_-]?key|private[_-]?key|auth[_-]?token|client[_-]?secret)[a-z_]*[\\"'"'"']*[[:space:]]*(=>|=|:)[[:space:]]*(\\?["'"'"'])?[A-Za-z0-9!@#%^&*+/_.-]{6,}')
    real=$(printf '%s\n' "$matched" | grep -viE '(=>|=|:)[[:space:]]*(\\?["'"'"'])?(env|config|null|required|nullable|string|hashed|confirmed|password_confirmation|current_password|bcrypt|secret_key_name|true|false|\$|\.\*)')
    if [ -n "$real" ]; then
        block "비밀 값을 평문으로 쓰려고 했어요: $(printf '%s' "$real" | head -1 | cut -c1-60)..."
    fi
fi

# 2) 형태만 봐도 실제 키인 값
printf '%s' "$content" | grep -qE 'sk-[A-Za-z0-9_-]{20,}'                      && block 'OpenAI/Anthropic 형식의 API 키가 있어요.'
printf '%s' "$content" | grep -qE 'AKIA[0-9A-Z]{16}'                           && block 'AWS 액세스 키가 있어요.'
printf '%s' "$content" | grep -qE 'gh[pousr]_[A-Za-z0-9]{30,}'                 && block 'GitHub 토큰이 있어요.'
printf '%s' "$content" | grep -qE 'xox[baprs]-[A-Za-z0-9-]{10,}'               && block 'Slack 토큰이 있어요.'
printf '%s' "$content" | grep -qE 'AIza[0-9A-Za-z_-]{35}'                      && block 'Google API 키가 있어요.'
printf '%s' "$content" | grep -qE 'base64:[A-Za-z0-9+/]{40,}={0,2}'            && block 'Laravel APP_KEY 값이 있어요.'
printf '%s' "$content" | grep -qE -- '-----BEGIN [A-Z ]*PRIVATE KEY-----'      && block '개인 키(PRIVATE KEY)가 있어요.'

exit 0
