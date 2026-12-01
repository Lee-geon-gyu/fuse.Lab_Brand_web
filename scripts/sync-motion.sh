#!/usr/bin/env bash
# 형제 폴더 fuselab-motion 의 디더판(dither/)을 public/motion/ 으로 복사 (메인 히어로 배경 모션)
#   - fuselab-motion/publish-pages.sh 와 같은 방식: dither/index.html 이 부르는 스크립트를 js/ 한 폴더로 모으고 경로를 고침
#   - 히어로에서는 /motion/index.html?clean=1 을 iframe 으로 띄움 (resources/views/site/home/partials/hero.blade.php)
# 사용: ./scripts/sync-motion.sh [모션 폴더 경로]   (기본 ../fuselab-motion)
set -euo pipefail
cd "$(dirname "$0")/.."
src="${1:-../fuselab-motion}"
dest=public/motion

[ -f "$src/dither/index.html" ] || { echo "모션 폴더를 찾을 수 없음: $src/dither/index.html" >&2; exit 1; }

rm -rf "$dest"
mkdir -p "$dest/js"
for file in $(grep -o 'src="[^"]*\.js"' "$src/dither/index.html" | sed 's/^src="//; s/"$//'); do
  cp "$src/dither/$file" "$dest/js/$(basename "$file")"
done
sed 's#src="\.\./js/#src="js/#' "$src/dither/index.html" > "$dest/index.html"
# 움직임 줄이기 설정용 정지 이미지 한 장만 (히어로가 쓰는 것)
cp "$src/dither/stills/03-live.png" "$dest/03-live.png"

rev=$(git -C "$src" rev-parse --short HEAD 2>/dev/null || echo unknown)
echo "$rev" > "$dest/REVISION"
echo "public/motion 갱신: fuselab-motion $rev ($(ls "$dest/js" | wc -l | tr -d ' ')개 스크립트)"
