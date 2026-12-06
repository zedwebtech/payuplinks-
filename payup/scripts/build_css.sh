#!/bin/bash
# Rebuild the static Tailwind CSS (assets/app.css) after adding new utility classes in PHP templates.
set -e
cd /app
TW=/tmp/twbuild
if [ ! -x "$TW/node_modules/.bin/tailwindcss" ]; then
  mkdir -p "$TW" && cd "$TW" && npm init -y >/dev/null 2>&1 && npm i tailwindcss@3 >/dev/null 2>&1 && cd /app
fi
"$TW/node_modules/.bin/tailwindcss" -c tailwind.config.js -i assets/tw-input.css -o assets/app.css --minify 2>&1 | grep -v "^$" | tail -3
# No motion: drop hover rules that move / scale / rotate things.
python3 - <<'PY'
import re
p = 'assets/app.css'
s = open(p, encoding='utf-8').read()
s = re.sub(r'[^{}]*:hover[^{}]*\{[^{}]*--tw-(?:translate|rotate|scale|skew)[^{}]*\}', '', s)
open(p, 'w', encoding='utf-8').write(s)
PY
python3 scripts/build_dark_css.py
ls -la assets/app.css assets/dark.css
