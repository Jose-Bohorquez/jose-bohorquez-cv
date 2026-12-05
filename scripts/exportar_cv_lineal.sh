#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
HTML_FILE="${ROOT_DIR}/cv_bd_06.html"
PNG_FILE="${ROOT_DIR}/cv_bd_06_full.png"
PDF_FILE="${ROOT_DIR}/cv_bd_06_lineal.pdf"

if ! command -v chromium >/dev/null 2>&1; then
  echo "chromium no esta instalado o no esta en PATH" >&2
  exit 1
fi

if ! command -v convert >/dev/null 2>&1; then
  echo "ImageMagick convert no esta instalado o no esta en PATH" >&2
  exit 1
fi

chromium \
  --headless \
  --no-sandbox \
  --disable-gpu \
  --window-size=794,12000 \
  --screenshot="${PNG_FILE}" \
  "file://${HTML_FILE}"

convert "${PNG_FILE}" -trim +repage -bordercolor white -border 20 "${PDF_FILE}"

echo "PDF Full (Digital) generado en:"
echo "${PDF_FILE}"
