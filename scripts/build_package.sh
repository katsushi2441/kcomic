#!/usr/bin/env bash
# 配布用の zip を作る。鍵・データは入れない。
set -euo pipefail
cd "$(dirname "$0")/.."
out=outputs/kurage-comic.zip; tmp=$(mktemp -d); trap 'rm -rf "$tmp"' EXIT; d="$tmp/kurage-comic"; mkdir -p "$d/web" "$d/docs" "$d/tests" "$d/demo"
cp web/*.php web/kcomic_config.php.example web/kcomic-mascot.png web/.htaccess "$d/web/"; cp -r web/font "$d/web/"; rm -f "$d/web/kcomic_config.php"
cp README.md "$d/"; cp LICENSE "$d/"; cp docs/01_setup.md docs/02_mcp.md "$d/docs/"; cp tests/*.php tests/*.py "$d/tests/"; cp -r demo/. "$d/demo/"
if find "$d" \( -name '*.sqlite*' -o -name 'kcomic_data' -o -name '.env*' -o -name '__pycache__' \) | grep -q . || [ -e "$d/web/kcomic_config.php" ]; then echo "設定かデータが混ざった。止める" >&2; exit 1; fi
if grep -rIqE "sk-[A-Za-z0-9]{20}|/home/[a-z]+/|192\.168\.|RELAY_" "$d"; then echo "鍵か社内の場所らしい文字がある。止める" >&2; exit 1; fi
rm -f "$out"; (cd "$tmp" && zip -qrX - kurage-comic) > "$out"; unzip -l "$out"
