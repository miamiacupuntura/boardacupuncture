#!/usr/bin/env bash
# Publish the two Duì Yào indexes and their recordings to the active release.
set -euo pipefail

revision='5e757ac0b6b35265c599099166d9f92b18de2877'
source_url="https://raw.githubusercontent.com/miamiacupuntura/boardacupuncture/${revision}/study-guide/comparisons"
guide=${1:-/var/www/acupuncturetests-study-guide/current}
backups=${2:-/var/backups/acupuncturetests}
site=${3:-https://www.acupuncturetests.com}

release=$(readlink -e "$guide")
destination="$release/comparisons"
test -f "$destination/dui-yao.html"
test -f "$destination/dui-yao-es.html"
test -d "$destination/audio-reviews"

stage=$(mktemp -d "$destination/.dui-yao-audio.XXXXXX")
trap 'rm -rf -- "$stage"' EXIT
mkdir "$stage/audio-reviews"
files=(
  audio-reviews/dui-yao-clinical-blocks-{en,es}.mp3
  audio-reviews/dui-yao-pair-{01..51}-{en,es}.mp3
  dui-yao{,-es}.html
)

download() {
  local prefix=$1 directory=$2
  shift 2
  local file
  local -a transfers=()
  for file in "${files[@]}"; do
    transfers+=(--output "$directory/$file" "$prefix/$file")
  done
  curl --fail --fail-early --silent --show-error --parallel --parallel-max 8 \
    --max-time 45 "$@" "${transfers[@]}"
}

download "$source_url" "$stage" --location
for file in "${files[@]}"; do
  test -s "$stage/$file"
  chmod 644 "$stage/$file"
done
for page in dui-yao.html dui-yao-es.html; do
  count=$(grep -o 'class="dui-pair-audio"' "$stage/$page" | wc -l)
  if [ "$count" -ne 51 ]; then
    printf 'Se esperaban 51 reproductores en %s.\n' "$page" >&2
    exit 1
  fi
done

mkdir -p "$backups"
backup=$(mktemp -d "$backups/dui-yao-audio.XXXXXX")
mkdir "$backup/audio-reviews"
for file in "${files[@]}"; do
  if [ -f "$destination/$file" ]; then
    cp -p "$destination/$file" "$backup/$file"
  fi
done
printf 'Respaldo en %s\n' "$backup"

if [ "$(readlink -e "$guide")" != "$release" ]; then
  printf 'La versión activa cambió durante la descarga. Ejecuta el comando de nuevo.\n' >&2
  exit 1
fi
for file in "${files[@]}"; do
  mv -fT "$stage/$file" "$destination/$file"
done

verify() {
  local route=$1
  shift
  local file
  if ! download "${site%/}/study-guide/comparisons" "$stage" "$@"; then
    printf 'No se pudo verificar la biblioteca por %s.\n' "$route" >&2
    return 1
  fi
  for file in "${files[@]}"; do
    if ! cmp -s "$stage/$file" "$destination/$file"; then
      printf '%s devuelve una versión distinta de %s.\n' "$route" "$file" >&2
      return 1
    fi
  done
}

verify 'Apache local' --noproxy 'www.acupuncturetests.com,127.0.0.1,localhost' \
  --resolve www.acupuncturetests.com:443:127.0.0.1
verify 'La URL pública' --location
printf 'Publicado y verificado. Los 51 pares tienen su audio en cada idioma.\n'
