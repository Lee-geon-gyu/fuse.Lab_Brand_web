#!/usr/bin/env bash
# 로컬 DB 를 database/dumps/fuselab.sql 로 덤프한다 (다른 PC 와 공유용).
# sessions·cache·cache_locks·password_reset_tokens 는 구조만 담고 데이터는 뺀다. 업로드 파일(storage)은 포함되지 않는다.
# 가져오기: docker compose exec -T db mariadb -ufuselab -psecret fuselab < database/dumps/fuselab.sql
set -euo pipefail
cd "$(dirname "$0")/.."
D="docker compose exec -T db mariadb-dump -ufuselab -psecret --default-character-set=utf8mb4 --skip-dump-date --skip-extended-insert --no-tablespaces --single-transaction --skip-comments"
mkdir -p database/dumps
{
  $D fuselab --ignore-table=fuselab.sessions --ignore-table=fuselab.cache --ignore-table=fuselab.cache_locks --ignore-table=fuselab.password_reset_tokens
  $D --no-data fuselab sessions cache cache_locks password_reset_tokens
} > database/dumps/fuselab.sql
echo "database/dumps/fuselab.sql 생성 완료"
