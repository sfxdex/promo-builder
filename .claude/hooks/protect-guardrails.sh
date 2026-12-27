#!/bin/bash
# =====================================================================
# Claude Code PreToolUse hook (Write / Edit / MultiEdit)
# 안전장치 파일(hook, 권한 설정, 검수 스크립트, 검수 횟수 기록)은 AI 가 고치지 못하게 막아요.
# 이 파일들을 AI 가 고칠 수 있으면 "5번 제한"이나 "데이터 삭제 금지"를 스스로 풀 수 있기 때문이에요.
# 바꿔야 하면 사람이 직접 고쳐요.
# =====================================================================

input=$(cat)

file_path=$(printf '%s' "$input" | grep -oE '"file_path"[[:space:]]*:[[:space:]]*"[^"]*"' | head -1 | sed -E 's/.*:[[:space:]]*"([^"]*)"/\1/')

case "$file_path" in
    */.claude/hooks/*|*/.claude/settings.json|*/.claude/loop/*|*/scripts/verify.sh)
        echo "[차단됨] $file_path 는 안전장치 파일이라 AI 가 수정할 수 없어요." >&2
        echo "바꿔야 하는 이유와 바꿀 내용을 사용자에게 보여주고, 사용자가 직접 수정하게 해주세요." >&2
        exit 2
        ;;
esac

exit 0
