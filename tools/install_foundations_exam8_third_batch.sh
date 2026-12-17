#!/usr/bin/env bash
set -euo pipefail
umask 077

die() { printf 'Instalación detenida. %s\n' "$*" >&2; exit 1; }
[[ ${1-} =~ ^[a-f0-9]{64}$ ]] || die 'Falta la clave del lote.'
[[ -f config.php && -f blocks/myprogress/admin-foundations-question-bank.php ]] || die 'Abre la carpeta de Moodle primero.'
moodle_root=$(pwd -P)
if (( EUID == 0 )); then
    moodle_user=${MOODLE_WEB_USER:-www-data}
    php_config=(runuser -u "$moodle_user" -- php)
else
    moodle_user=$(id -un)
    php_config=(php)
fi
data_dir=$("${php_config[@]}" -r 'define("CLI_SCRIPT", true); require $argv[1]; echo $CFG->dataroot;' "$moodle_root/config.php")
[[ -d "$data_dir" ]] || die 'No se encontró el directorio privado de Moodle.'
data_dir=$(cd "$data_dir" && pwd -P)
case "$data_dir/" in "$moodle_root/"*) die 'El directorio de datos debe quedar fuera de la carpeta web.' ;; esac

temp=$(mktemp -d)
install_tmp=''
trap 'rm -rf -- "$temp"; if [[ -n "$install_tmp" ]]; then rm -f -- "$install_tmp"; fi' EXIT
curl -fsSL --retry 2 'https://raw.githubusercontent.com/miamiacupuntura/boardacupuncture/e3f9f479f0ed0bdaffba8f8f63448a6f3f9dd27e/exam8-third.enc' -o "$temp/encrypted"
printf '%s  %s\n' 'c0d0031ad67436d0de955e14609bf03c332a63cec21fb9838e6a849c83cda33a' "$temp/encrypted" | sha256sum -c --status
printf '%s\n' "$1" > "$temp/key"
openssl enc -d -aes-256-cbc -pbkdf2 -iter 200000 -pass "file:$temp/key" -in "$temp/encrypted" -out "$temp/prepared.json"
php -r '
    $items = json_decode(file_get_contents($argv[1]), true, 32, JSON_THROW_ON_ERROR);
    if (!is_array($items) || !array_is_list($items) || count($items) !== 10) exit(1);
' "$temp/prepared.json"

plugin_files=(admin-foundations-question-bank.php)
mkdir -p "$temp/moodle/blocks/myprogress"
for name in "${plugin_files[@]}"; do
    cp -- "blocks/myprogress/$name" "$temp/moodle/blocks/myprogress/$name"
done

cat > "$temp/button.patch" <<'PATCH'
diff --git a/blocks/myprogress/admin-foundations-question-bank.php b/blocks/myprogress/admin-foundations-question-bank.php
index e9a29e2b..eba5619c 100644
--- a/blocks/myprogress/admin-foundations-question-bank.php
+++ b/blocks/myprogress/admin-foundations-question-bank.php
@@ -46,6 +46,7 @@ $preparedbatchfiles = $examnumber === 7 ? array_values(array_filter([
 ], 'is_readable')) : (in_array($examnumber, [8, 9, 10], true) ? array_values(array_filter([
     "$CFG->dataroot/foundations-exam-$examnumber-prepared-batch.json",
     "$CFG->dataroot/foundations-exam-$examnumber-prepared-next-batch.json",
+    "$CFG->dataroot/foundations-exam-$examnumber-prepared-third-batch.json",
 ], 'is_readable')) : []);
 $quizavailable = !$quizpublishedonly && optional_param('quizavailable',
     !$quizreserveonly && !is_file($examfile) && !preg_match('/\AFQ-[a-f0-9]{24}\z/', $quizquery), PARAM_BOOL);
PATCH

needs_patch=true
if patch -d "$temp/moodle" -p1 --batch --forward --dry-run < "$temp/button.patch" > "$temp/patch.log" 2>&1; then
    patch -d "$temp/moodle" -p1 --batch --forward < "$temp/button.patch" > "$temp/patch.log" 2>&1
elif patch -d "$temp/moodle" -p1 --batch --reverse --dry-run < "$temp/button.patch" > "$temp/patch.log" 2>&1; then
    needs_patch=false
else
    die 'Este instalador requiere el botón de la segunda tanda del Examen 8. No se cambió ningún archivo.'
fi

for name in "${plugin_files[@]}"; do
    php -l "$temp/moodle/blocks/myprogress/$name" > /dev/null
done

batch_path="$data_dir/foundations-exam-8-prepared-third-batch.json"
if [[ ! -e "$batch_path" ]] || ! cmp -s "$temp/prepared.json" "$batch_path"; then
    install_tmp=$(mktemp "$data_dir/.foundations-exam-8.XXXXXX")
    cat "$temp/prepared.json" > "$install_tmp"
    if (( EUID == 0 )); then chown "$moodle_user" "$install_tmp"; fi
    mv -f -- "$install_tmp" "$batch_path"
    install_tmp=''
fi

if "$needs_patch"; then
    for name in "${plugin_files[@]}"; do
        file="blocks/myprogress/$name"
        install_tmp=$(mktemp "blocks/myprogress/.foundations-exam-8.XXXXXX")
        cp -p -- "$file" "$install_tmp"
        cat "$temp/moodle/$file" > "$install_tmp"
        mv -f -- "$install_tmp" "$file"
        install_tmp=''
    done
fi

printf '%s\n' 'Tercera tanda del Examen 8 preparada. Abre Moodle y pulsa «Cargar borradores del Examen 8».' \
 'https://www.acupuncturetests.com/blocks/myprogress/admin-foundations-question-bank.php?lang=es&exam=8&panel=laterquestions#foundations-later-questions'
