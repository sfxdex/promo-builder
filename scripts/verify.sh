#!/bin/bash
# =====================================================================
# 검수 스크립트 (루프 엔지니어링)
#
#   sh scripts/verify.sh          검수 실행 (시도 횟수 +1)
#   sh scripts/verify.sh --status 지금까지 기록만 보기 (횟수 안 늘어남)
#   sh scripts/verify.sh --reset  횟수 초기화 (사람만 실행. AI 는 hook 으로 막혀요)
#
# 검사 항목
#   1. 코드 스타일            Laravel Pint (PSR-12 + Laravel 규칙, strict_types)
#   2. 정적 분석              Larastan level 5 (잘못된 타입, 없는 메서드 호출)
#   3. 백엔드 테스트          php artisan test (모든 컨트롤러 기능 + 라우트 커버리지 + 응답 규칙)
#   4. 프론트 버튼 테스트     npm test (PC/모바일 포함 모든 버튼 + 문구 규칙)
#   5. API 연결 검사          프론트가 부르는 주소가 백엔드에 있는지
#   6. 디자인 규칙 검사       색/글자 크기는 토큰만, 이모지 금지 (frontend/DESIGN.md)
#   7. 프론트 빌드            npm run build
#
# 모두 통과하면 횟수가 0 으로 돌아가요.
# 실패한 채로 5번이 되면 더 이상 실행하지 않고, 사람에게 물어봐야 해요.
# =====================================================================

MAX_ATTEMPTS=5
LOOP_DIR=".claude/loop"
ATTEMPTS_FILE="$LOOP_DIR/attempts"
HISTORY_FILE="$LOOP_DIR/history.log"

cd "$(dirname "$0")/.." || exit 1
mkdir -p "$LOOP_DIR"
[ -f "$ATTEMPTS_FILE" ] || echo 0 > "$ATTEMPTS_FILE"
attempts=$(cat "$ATTEMPTS_FILE")

case "$1" in
    --reset)
        echo 0 > "$ATTEMPTS_FILE"
        echo "----- $(date '+%F %T') 사람이 횟수를 초기화했어요 -----" >> "$HISTORY_FILE"
        echo "시도 횟수를 0 으로 초기화했어요."
        exit 0
        ;;
    --status)
        echo "시도 횟수: $attempts / $MAX_ATTEMPTS"
        [ -f "$HISTORY_FILE" ] && tail -40 "$HISTORY_FILE"
        exit 0
        ;;
esac

if [ "$attempts" -ge "$MAX_ATTEMPTS" ]; then
    echo "=================================================================="
    echo "STOP: 검수를 ${MAX_ATTEMPTS}번 시도했는데 아직 통과하지 못했어요."
    echo "더 고치지 말고, 아래 기록을 보고 계속 실패하는 원인을 사용자에게 설명한 뒤 물어보세요."
    echo "사용자가 확인한 뒤 'sh scripts/verify.sh --reset' 을 직접 실행해야 다시 돌릴 수 있어요."
    echo "=================================================================="
    tail -60 "$HISTORY_FILE"
    exit 3
fi

attempts=$((attempts + 1))
echo "$attempts" > "$ATTEMPTS_FILE"
echo "===== 검수 ${attempts}번째 시도 / 최대 ${MAX_ATTEMPTS}번 ====="

# 프론트 테스트 도구가 아직 설치 안 됐으면 설치
if [ ! -d frontend/node_modules/vitest ]; then
    docker compose exec -T node npm install --no-audit --no-fund > /dev/null
fi

results=""
failed=0

run_step() {
    # $1: 이름, $2: 로그 파일, $3: 실패한 항목을 뽑는 정규식, 나머지: 명령
    local name="$1" log="$LOOP_DIR/$2" pattern="$3"
    shift 3

    if "$@" > "$log" 2>&1; then
        echo "O  $name"
        results="$results\n  O $name"
    else
        failed=$((failed+1))
        echo "X  $name   (로그: $log)"
        # 실패한 테스트/항목 이름을 최대 10개 뽑아서 기록
        local items
        items=$(grep -E "$pattern" "$log" | sed -E 's/[[:space:]]+[0-9.]+m?s$//' | head -10)
        echo "$items" | sed 's/^/     /'
        results="$results\n  X $name\n$(echo "$items" | sed 's/^/      /')"
    fi
}

# 정적 분석 도구가 없으면 무엇을 해야 하는지 알려주고 실패로 처리해요.
analyse() {
    if ! docker compose exec -T php test -x vendor/bin/phpstan; then
        echo "X Larastan 이 설치되지 않았어요. 사람이 'make install-tools' 를 실행해 주세요."
        return 1
    fi
    docker compose exec -T php vendor/bin/phpstan analyse --no-progress --memory-limit=1G
}

run_step "코드 스타일 (Pint, backend/AGENTS.md 코드 컨벤션)" lint.log '⨯|✗|FAIL|^X ' \
    docker compose exec -T php vendor/bin/pint --test

run_step "정적 분석 (Larastan level 5)" analyse.log '^ +[0-9]+ +|^X |ERROR' \
    analyse

run_step "백엔드 테스트 (모든 컨트롤러 기능, 라우트 커버리지, 응답 규칙)" backend-test.log '⨯|FAILED|Error' \
    docker compose exec -T php php artisan test

# 라우트 목록을 프론트 검사용으로 내보내기
docker compose exec -T php php artisan route:list --json --except-vendor > frontend/.routes.json 2> "$LOOP_DIR/routes.log"

run_step "프론트 버튼 테스트 (PC/모바일 포함 모든 버튼)" frontend-test.log '×|FAIL|Error' \
    docker compose exec -T node npm test

run_step "API 연결 검사 (프론트 호출 주소가 백엔드에 있는지)" api-contract.log '^X ' \
    docker compose exec -T node node scripts/check-api-contract.mjs .routes.json

run_step "디자인 규칙 검사 (토큰만 사용, frontend/DESIGN.md)" design-check.log '^X ' \
    docker compose exec -T node node scripts/check-design-tokens.mjs

run_step "프론트 빌드" frontend-build.log 'error|Error' \
    docker compose exec -T node npm run build

{
    echo "----- #${attempts} $(date '+%F %T') -----"
    printf '%b\n' "$results"
} >> "$HISTORY_FILE"

if [ "$failed" -eq 0 ]; then
    echo 0 > "$ATTEMPTS_FILE"
    echo "----- 모두 통과, 횟수 초기화 -----" >> "$HISTORY_FILE"
    echo ""
    echo "ALL PASS: 모든 검사를 통과했어요."
    exit 0
fi

left=$((MAX_ATTEMPTS - attempts))
echo ""
echo "FAIL: ${failed}개 항목이 실패했어요. 남은 시도: ${left}번"
if [ "$left" -eq 0 ]; then
    echo "이번이 마지막 시도였어요. 더 고치지 말고 사용자에게 원인을 설명하고 물어보세요."
fi
exit 1
