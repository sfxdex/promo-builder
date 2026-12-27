#!/bin/bash
# =====================================================================
# Claude Code PreToolUse hook (Bash)
# 되돌릴 수 없는 위험한 명령을 실행 전에 막아요.
#   exit 0 : 실행 허용
#   exit 2 : 실행 차단 (stderr 메시지가 Claude 에게 전달돼요)
# jq 없이 동작하도록 입력 JSON 전체를 grep 으로 검사해요.
# =====================================================================

input=$(cat)

block() {
    echo "[차단됨] $1" >&2
    echo "이 작업은 사람이 직접 판단해서 실행해야 해요. 필요하면 사용자에게 이유를 설명하고 직접 실행해 달라고 요청하세요." >&2
    exit 2
}

check() {
    # $1: 정규식(대소문자 무시), $2: 차단 사유
    if printf '%s' "$input" | grep -qiE -- "$1"; then
        block "$2"
    fi
}

# ---------- 데이터베이스: 실제 데이터 삭제 ----------
check 'drop[[:space:]]+(database|schema|table|view)'          'DROP 은 금지예요. 스키마 변경은 새 마이그레이션 파일로 해주세요.'
check 'truncate[[:space:]]+(table[[:space:]]+)?[`a-z_]'        'TRUNCATE 는 금지예요. 데이터를 지우지 않아요.'
check 'delete[[:space:]]+from[[:space:]]+[`a-z0-9_.]+[`]?[[:space:]]*(;|\\|"|'"'"'|$)' 'WHERE 없는 DELETE 는 금지예요.'
# WHERE 없는 UPDATE: "UPDATE 테이블 SET ..." 부분을 꺼내서, 그 문장 안에 WHERE 가 없으면 막아요.
# (정규식만으로는 "WHERE 가 없다"를 표현하기 어려워서 두 단계로 검사해요)
update_statements=$(printf '%s' "$input" | grep -oiE 'update[[:space:]]+[`a-z0-9_.]+[`]?[[:space:]]+set[[:space:]]([^;"\\]|\\.)*' || true)
if [ -n "$update_statements" ] && printf '%s\n' "$update_statements" | grep -viqE '[[:space:]]where[[:space:]]'; then
    block 'WHERE 없는 UPDATE 는 금지예요. 테이블 전체가 바뀌어요.'
fi

# Laravel 코드로 전체 데이터를 지우거나 바꾸는 것 (php artisan tinker 등)
check '::truncate\('                                           'Model::truncate() 는 테이블을 비워요. 금지예요.'
check 'DB::table\([^)]*\)->(delete|update|truncate)\('       'where 없는 DB::table()->delete()/update() 는 금지예요.'
check '::query\(\)->(delete|update)\('                         'where 없는 Model::query()->delete()/update() 는 금지예요.'
check '::(all|get)\(\)->each->(delete|update)'                 '전체 행 delete/update 는 금지예요.'

check 'migrate:(fresh|reset|refresh|rollback)'                 'migrate:fresh/reset/refresh/rollback 은 DB 데이터를 지워요. 금지예요.'
check 'db:wipe'                                                'db:wipe 는 DB 를 통째로 지워요. 금지예요.'
check 'make[[:space:]]+fresh'                                  'make fresh 는 migrate:fresh 를 실행해요. 금지예요.'

# ---------- Docker: 볼륨(MySQL, Redis 데이터) 삭제 ----------
check 'docker([[:space:]]+compose|-compose)[[:space:]]+down[^;&|]*[[:space:]](-v|--volumes)' 'docker compose down -v 는 MySQL 데이터 볼륨을 지워요. 금지예요.'
check 'docker[[:space:]]+volume[[:space:]]+(rm|prune)'         'Docker 볼륨 삭제는 금지예요.'
check 'docker[[:space:]]+system[[:space:]]+prune'              'docker system prune 은 금지예요.'

# ---------- 파일 삭제 ----------
check 'rm[[:space:]]+(-[a-z]*r[a-z]*f|-[a-z]*f[a-z]*r|-r[[:space:]]+-f|-f[[:space:]]+-r|--recursive)' 'rm -rf 는 금지예요. 지울 파일이 있으면 사용자에게 목록을 보여주고 요청하세요.'

# ---------- Git: 기록 덮어쓰기 ----------
check 'git[[:space:]]+push[^;&|]*[[:space:]](--force|-f)([[:space:]]|$|")' 'git push --force 는 금지예요.'
check 'git[[:space:]]+reset[[:space:]]+--hard'                 'git reset --hard 는 작업 내용을 날려요. 금지예요.'
check 'git[[:space:]]+clean[[:space:]]+-[a-z]*f'               'git clean -f 는 추적 안 되는 파일을 지워요. 금지예요.'

# ---------- 비밀 값 노출 ----------
# .env 내용을 화면에 출력하지 않아요. (.env.example, .env.docker 는 괜찮아요)
check '(cat|less|more|head|tail|bat|grep|awk|sed|nl|strings|xxd|od)[[:space:]][^;&|]*\.env([[:space:]]|$|"|;|\|)' '.env 파일 내용을 출력하지 않아요. 비밀 값이 대화에 남아요.'
check '(printenv|^env$|"env"|[[:space:]]env[[:space:]]*$)'    '환경 변수 전체 출력은 금지예요. 비밀 값이 대화에 남아요.'
check 'git[[:space:]]+add[^;&|]*\.env([[:space:]]|$|")'       '.env 는 git 에 올리지 않아요.'
check 'git[[:space:]]+add[[:space:]]+(-f|--force)'             'git add -f 로 .gitignore 를 무시하지 않아요.'

# ---------- 검수 루프 / 안전장치 ----------
# 5번 제한을 AI 가 스스로 풀지 못하게 해요. 초기화는 사람이 직접 해요.
check 'verify\.sh[^;&|]*--reset'                               '검수 횟수 초기화는 사람만 할 수 있어요. 5번 실패했다면 원인을 정리해서 사용자에게 물어보세요.'
check 'make[[:space:]]+verify-reset'                           '검수 횟수 초기화는 사람만 할 수 있어요. 5번 실패했다면 원인을 정리해서 사용자에게 물어보세요.'
check '\.claude/loop/attempts'                                 '검수 횟수 파일은 직접 건드리지 않아요. scripts/verify.sh --status 로 확인하세요.'
check '(sed[[:space:]]+-i|>|tee|cp|mv|rm|chmod|truncate)[^;&|]*(\.claude/(hooks|settings\.json|loop)|scripts/verify\.sh)' '안전장치 파일(hook, 설정, 검수 스크립트)은 AI 가 수정할 수 없어요.'

exit 0
