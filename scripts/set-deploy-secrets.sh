#!/usr/bin/env bash
# .env 의 FTP_* 와 .env.production 의 DEPLOY_TOKEN·APP_URL 을 GitHub Actions 비밀값으로 등록 (값은 출력하지 않음)
# 사용: ./scripts/set-deploy-secrets.sh [--check]   --check 는 등록하지 않고 빠진 값만 확인
set -euo pipefail
cd "$(dirname "$0")/.."

read_env() { tr -d '\r' < "$1" | sed -n "s/^$2=//p" | tail -1 | sed -E "s/^\"(.*)\"$/\1/; s/^'(.*)'$/\1/"; }

names=(FTP_HOST FTP_USER FTP_PASSWORD FTP_REMOTE_DIR FTP_PROTOCOL DEPLOY_TOKEN)
declare -A values
for name in FTP_HOST FTP_USER FTP_PASSWORD FTP_PROTOCOL; do values[$name]=$(read_env .env "$name"); done
dir=$(read_env .env FTP_REMOTE_DIR)
values[FTP_REMOTE_DIR]=${dir:+${dir%/}/}
values[DEPLOY_TOKEN]=$(read_env .env.production DEPLOY_TOKEN)
url=$(read_env .env.production APP_URL)

fail=0
for name in "${names[@]}"; do
  [ -n "${values[$name]}" ] || [ "$name" = FTP_PROTOCOL ] || { echo "빈 값: $name" >&2; fail=1; }
done
[ -n "$url" ] || { echo "빈 값: APP_URL (.env.production)" >&2; fail=1; }
[ "$fail" = 0 ] || exit 1
[ "${1:-}" != --check ] || { echo "등록할 값이 모두 있음 (DEPLOY_URL=$url)"; exit 0; }

for name in "${names[@]}"; do
  [ -z "${values[$name]}" ] || printf '%s' "${values[$name]}" | gh secret set "$name"
done
printf '%s' "$url" | gh variable set DEPLOY_URL
