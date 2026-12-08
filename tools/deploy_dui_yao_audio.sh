#!/usr/bin/env bash
# Publish the Duì Yào indexes, individual chapters, and recordings to the active release.
set -euo pipefail

revision='76ed21c470d3b1735658e8a01c32ec9e22b0692d'
source_url="https://raw.githubusercontent.com/miamiacupuntura/boardacupuncture/${revision}/study-guide/comparisons"
guide=${1:-/var/www/acupuncturetests-study-guide/current}
backups=${2:-/var/backups/acupuncturetests}
site=${3:-https://www.acupuncturetests.com}

die() {
  printf 'Duì Yào: %s\n' "$1" >&2
  exit 1
}

release=$(readlink -e "$guide") || die "No se encontró la versión activa en $guide."
destination="$release/comparisons"
[ -d "$destination" ] || die "No se encontró el directorio de comparaciones en $destination."
printf 'Versión activa: %s\n' "$release"

stage=$(mktemp -d "$destination/.dui-yao-audio.XXXXXX")
trap 'rm -rf -- "$stage"' EXIT
mkdir "$stage/audio-reviews"
indexes=(dui-yao{,-es}.html)
files=("${indexes[@]}")

download() {
  local prefix=$1 directory=$2
  shift 2
  local file url pid failed=0
  local -a transfers=()
  for file in "${files[@]}"; do
    url="$prefix/$file"
    if [[ "$prefix" != "$source_url" && "$file" == audio-reviews/dui-yao-pair-*.mp3 ]]; then
      url+='?v=pinyin'
      [[ "$file" != audio-reviews/dui-yao-pair-01-*.mp3 ]] || url+='-guizhi'
    fi
    (
      if ! curl --fail --silent --show-error --max-time 45 "$@" \
        --output "$directory/$file" "$url"; then
        printf 'Falló la descarga de %s.\n' "$file" >&2
        exit 1
      fi
      if [ ! -s "$directory/$file" ]; then
        printf 'Se recibió un archivo vacío: %s.\n' "$file" >&2
        exit 1
      fi
    ) &
    transfers+=("$!")
    if [ "${#transfers[@]}" -eq 8 ]; then
      for pid in "${transfers[@]}"; do
        wait "$pid" || failed=1
      done
      [ "$failed" -eq 0 ] || return 1
      transfers=()
    fi
  done
  for pid in "${transfers[@]}"; do
    wait "$pid" || failed=1
  done
  return "$failed"
}

printf 'Descargando los índices de Duì Yào.\n'
download "$source_url" "$stage" --location || die 'La descarga de los índices quedó incompleta.'

details=()
for page in "${indexes[@]}"; do
  count=$(awk '{total += gsub(/class="dui-pair-audio"/, "")} END {print total + 0}' "$stage/$page")
  [ "$count" -eq 51 ] || die "Se esperaban 51 reproductores en $page. Se encontraron $count."
  mapfile -t links < <(
    grep -oE '<a class="comparison-card__open" href="[a-z0-9-]+-dui-yao(-es)?[.]html"' "$stage/$page" |
      cut -d '"' -f 4 | sort -u
  )
  [ "${#links[@]}" -eq 51 ] || die "Se esperaban 51 fichas distintas en $page."
  for link in "${links[@]}"; do
    case "$page:$link" in
      dui-yao.html:*-es.html|dui-yao-es.html:*-dui-yao.html) die "El idioma de $link no coincide con $page." ;;
    esac
    details+=("$link")
  done
done

files=(
  audio-reviews/dui-yao-clinical-blocks-{en,es}.mp3
  audio-reviews/dui-yao-pair-{01..51}-{en,es}.mp3
  "${details[@]}"
)
printf 'Descargando las fichas y sus audios.\n'
download "$source_url" "$stage" --location || die 'La descarga de las fichas o los audios quedó incompleta.'
for file in "${details[@]}"; do
  count=$(awk '{total += gsub(/class="dui-pair-audio"/, "")} END {print total + 0}' "$stage/$file")
  [ "$count" -eq 1 ] || die "Se esperaba un reproductor en $file."
done

files+=("${indexes[@]}")
for file in "${files[@]}"; do
  chmod 644 "$stage/$file"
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
mkdir -p "$destination/audio-reviews"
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

printf 'Comprobando las direcciones normales de Duì Yào.\n'
verify 'Apache local' --noproxy 'www.acupuncturetests.com,127.0.0.1,localhost' \
  --resolve www.acupuncturetests.com:443:127.0.0.1
verify 'La URL pública' --location
printf 'Publicado y verificado. Las 51 parejas tienen la pronunciación en pinyin en el índice y en las fichas, en ambos idiomas.\n'
