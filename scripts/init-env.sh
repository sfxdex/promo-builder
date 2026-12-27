#!/bin/sh
# 루트 .env 가 없으면 .env.example 로 만들고, 비어 있는 비밀번호는 랜덤 값으로 채워요.
# 비밀번호는 .env 에만 저장되고 화면에는 출력하지 않아요. (.env 는 git 에 올라가지 않아요)
set -e

if [ -f .env ]; then
    echo ".env 가 이미 있어서 그대로 써요."
    exit 0
fi

random_value() {
    openssl rand -hex 16
}

# 맥(BSD sed)과 리눅스(GNU sed)의 sed -i 문법이 달라서 awk 로 새 파일을 만들어요.
awk -v db="$(random_value)" -v root="$(random_value)" '
    /^MYSQL_PASSWORD=$/      { print "MYSQL_PASSWORD=" db; next }
    /^MYSQL_ROOT_PASSWORD=$/ { print "MYSQL_ROOT_PASSWORD=" root; next }
    { print }
' .env.example > .env

echo ".env 를 만들었어요. DB 비밀번호는 랜덤으로 채웠어요."
