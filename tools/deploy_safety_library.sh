#!/usr/bin/env bash
# Install the bilingual Safety Library and verify its files on the local Apache vhost.
set -euo pipefail

revision='c26892fcee47e6c0e35f609ab9615fa889aea30e'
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
files=(audio-reviews/safety-library-overview-{en,es}.mp3 safety{,-es}.html)

for file in "${files[@]}"; do
  curl --fail --silent --show-error --location --max-time 30 "$source_url/$file" -o "$stage/$file"
  test -s "$stage/$file"
  chmod 644 "$stage/$file"
done
grep -q 'safety-library-index' "$stage/safety.html"
grep -q 'safety-library-index' "$stage/safety-es.html"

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

for file in "${files[@]}"; do
  curl --fail --silent --show-error --max-time 15 \
    --resolve www.acupuncturetests.com:443:127.0.0.1 \
    "${site%/}/study-guide/comparisons/$file?rev=$revision" -o "$stage/served"
  if ! cmp -s "$stage/served" "$destination/$file"; then
    printf 'El sitio está sirviendo otra versión de %s.\n' "$file" >&2
    exit 1
  fi
done
printf 'Publicado y verificado. Se sirven las dos páginas y los dos audios nuevos.\n'
