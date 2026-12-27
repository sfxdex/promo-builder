#!/bin/bash
# =====================================================================
# 파일을 쓴 뒤(PostToolUse): backend/ 의 PHP 파일이면 Laravel Pint 로 바로 정렬해요.
# IDE 의 "저장할 때 자동 정렬" 과 같은 역할이에요. 코드 컨벤션: backend/AGENTS.md
#
# - 컨테이너가 꺼져 있거나 Pint 가 없으면 아무것도 하지 않아요. (작업을 막지 않음)
# - 항상 exit 0 이에요. 스타일은 make verify 의 Pint 검사가 최종으로 확인해요.
# =====================================================================

input=$(cat)
file=$(printf '%s' "$input" | grep -o '"file_path"[[:space:]]*:[[:space:]]*"[^"]*"' | head -1 | sed -E 's/.*"file_path"[[:space:]]*:[[:space:]]*"([^"]*)"/\1/')

case "$file" in
    *.blade.php) exit 0 ;;          # Blade 는 Pint 대상이 아니에요
    */backend/*.php) ;;
    *) exit 0 ;;
esac

project="${CLAUDE_PROJECT_DIR:-$(pwd)}"
relative="${file#*/backend/}"       # 컨테이너 안에서는 /var/www/backend 기준

cd "$project" 2>/dev/null || exit 0
docker compose ps --status running --services 2>/dev/null | grep -qx php || exit 0

docker compose exec -T php sh -c "[ -x vendor/bin/pint ] && vendor/bin/pint -q '$relative'" > /dev/null 2>&1
exit 0
