#!/usr/bin/env bash
# Install the bilingual Safety Library and verify its files on the local Apache vhost.
set -euo pipefail

revision='164f08a3171d80d7b4b6a92235f594f093819e82'
source_url="https://raw.githubusercontent.com/miamiacupuntura/boardacupuncture/${revision}/study-guide/comparisons"
guide=${1:-/var/www/acupuncturetests-study-guide/current}
backups=${2:-/var/backups/acupuncturetests}
site=${3:-https://www.acupuncturetests.com}

release=$(readlink -e "$guide")
destination="$release/comparisons"
test -f "$destination/safety.html"
test -f "$destination/safety-es.html"
test -d "$destination/audio-reviews"

stage=$(mktemp -d "$destination/.safety-library.XXXXXX")
trap 'rm -rf -- "$stage"' EXIT
mkdir "$stage/audio-reviews"
files=(
  audio-reviews/safety-library-overview-{en,es}.mp3
  audio-reviews/safety-topic-{01..12}-{en,es}.mp3
  safety{,-es}.html
)

for file in "${files[@]}"; do
  curl --fail --silent --show-error --location --max-time 30 "$source_url/$file" -o "$stage/$file"
  test -s "$stage/$file"
  chmod 644 "$stage/$file"
done
for page in safety.html safety-es.html; do
  if [ "$(grep -c 'class="safety-topic-audio"' "$stage/$page")" -ne 12 ]; then
    printf 'Se esperaban 12 reproductores en %s.\n' "$page" >&2
    exit 1
  fi
done

mkdir -p "$backups"
backup=$(mktemp -d "$backups/safety-library.XXXXXX")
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
  for file in "${files[@]}"; do
    if ! curl --fail --silent --show-error --max-time 15 "$@" \
      "${site%/}/study-guide/comparisons/$file" -o "$stage/served"; then
      printf 'No se pudo consultar %s por %s.\n' "$file" "$route" >&2
      return 1
    fi
    if ! cmp -s "$stage/served" "$destination/$file"; then
      printf '%s devuelve una versión distinta de %s.\n' "$route" "$file" >&2
      return 1
    fi
  done
}

verify 'Apache local' --noproxy 'www.acupuncturetests.com,127.0.0.1,localhost' --resolve www.acupuncturetests.com:443:127.0.0.1
printf 'Apache local sirve las páginas y los audios en sus direcciones normales.\n'
verify 'La URL pública' --location
printf 'Publicado y verificado. Cada idioma tiene sus 12 audios individuales y el repaso general.\n'
