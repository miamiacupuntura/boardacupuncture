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
curl -fsSL --retry 2 'https://raw.githubusercontent.com/miamiacupuntura/boardacupuncture/90c19d21354df703c2a0f0a122bce6cd18155605/exam9-fourth.enc' -o "$temp/encrypted"
printf '%s  %s\n' 'd5595ee021ae69e78197caa2fa4dbfb3510e10a8c593cf2a109eed450486e543' "$temp/encrypted" | sha256sum -c --status
printf '%s\n' "$1" > "$temp/key"
openssl enc -d -aes-256-cbc -pbkdf2 -iter 200000 -pass "file:$temp/key" -in "$temp/encrypted" -out "$temp/prepared.json"
php -r '
    $items = json_decode(file_get_contents($argv[1]), true, 32, JSON_THROW_ON_ERROR);
    if (!is_array($items) || !array_is_list($items) || count($items) !== 10) exit(1);
' "$temp/prepared.json"


library='blocks/myprogress/foundations-question-drafts.php'
if grep -Fq 'function block_myprogress_foundations_question_identities(' "$library"     && grep -Fq "\$identities(\$row['question'])" "$library"; then
    install_tmp=$(mktemp "blocks/myprogress/.exam9-review-fix.XXXXXX")
    cp -p -- "$library" "$install_tmp"
    php -r '
        $source = file_get_contents($argv[1]);
        $fixed = str_replace("\$identities(\$row[\x27question\x27])",
            "block_myprogress_foundations_question_identities(\$row[\x27question\x27])", $source, $count);
        if ($count !== 1) exit(1);
        echo $fixed;
    ' "$library" > "$install_tmp"
    php -l "$install_tmp" > /dev/null
    mv -f -- "$install_tmp" "$library"
    install_tmp=''
fi

batch_path="$data_dir/foundations-exam-9-prepared-fourth-batch.json"
if [[ ! -e "$batch_path" ]] || ! cmp -s "$temp/prepared.json" "$batch_path"; then
    install_tmp=$(mktemp "$data_dir/.foundations-exam-9.XXXXXX")
    cat "$temp/prepared.json" > "$install_tmp"
    if (( EUID == 0 )); then chown "$moodle_user" "$install_tmp"; fi
    mv -f -- "$install_tmp" "$batch_path"
    install_tmp=''
fi

printf '%s\n' 'Cuarta tanda del Examen 9 preparada. Abre Moodle y pulsa «Cargar borradores del Examen 9».' \
 'https://www.acupuncturetests.com/blocks/myprogress/admin-foundations-question-bank.php?lang=es&exam=9&panel=laterquestions#foundations-later-questions'
