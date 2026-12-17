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
curl -fsSL --retry 2 'https://raw.githubusercontent.com/miamiacupuntura/boardacupuncture/9bd364ae4fe134ef11ed5ab10ee3b90d1a6416b4/exam8-scorm.enc' -o "$temp/encrypted"
printf '%s  %s\n' '693ebbc2ab1deac5520d7881d152229cc92e3964fdd4b7ab31822f854cee8787' "$temp/encrypted" | sha256sum -c --status
printf '%s\n' "$1" > "$temp/key"
openssl enc -d -aes-256-cbc -pbkdf2 -iter 200000 -pass "file:$temp/key" -in "$temp/encrypted" -out "$temp/prepared.json"
php -r '
    $items = json_decode(file_get_contents($argv[1]), true, 32, JSON_THROW_ON_ERROR);
    if (!is_array($items) || !array_is_list($items) || count($items) !== 5) exit(1);
    foreach ([[$items[0], $items[3], $items[4]], [$items[1], $items[2]]] as $i => $batch) {
        $json = json_encode($batch, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        if (file_put_contents($argv[$i + 2], $json) !== strlen($json)) exit(1);
    }
' "$temp/prepared.json" "$temp/scorm.json" "$temp/scorm-extra.json"

plugin_files=(admin-foundations-question-bank.php)
mkdir -p "$temp/moodle/blocks/myprogress"
for name in "${plugin_files[@]}"; do
    cp -- "blocks/myprogress/$name" "$temp/moodle/blocks/myprogress/$name"
done

cat > "$temp/button.patch" <<'PATCH'
diff --git a/blocks/myprogress/admin-foundations-question-bank.php b/blocks/myprogress/admin-foundations-question-bank.php
index 1b1fc940..70798413 100644
--- a/blocks/myprogress/admin-foundations-question-bank.php
+++ b/blocks/myprogress/admin-foundations-question-bank.php
@@ -48,6 +48,8 @@ $preparedbatchfiles = $examnumber === 7 ? array_values(array_filter([
     "$CFG->dataroot/foundations-exam-$examnumber-prepared-next-batch.json",
     "$CFG->dataroot/foundations-exam-$examnumber-prepared-third-batch.json",
     "$CFG->dataroot/foundations-exam-$examnumber-prepared-fourth-batch.json",
+    "$CFG->dataroot/foundations-exam-$examnumber-prepared-scorm-batch.json",
+    "$CFG->dataroot/foundations-exam-$examnumber-prepared-scorm-extra-batch.json",
 ], 'is_readable')) : []);
 $quizavailable = !$quizpublishedonly && optional_param('quizavailable',
     !$quizreserveonly && !is_file($examfile) && !preg_match('/\AFQ-[a-f0-9]{24}\z/', $quizquery), PARAM_BOOL);
@@ -307,6 +309,9 @@ if ($action === 'copylaterdrafts') {
                     if (preg_match('/\AFQ-[a-f0-9]{24}\z/', $item['sourceReference'] ?? '')) {
                         $question['copiedFromQuizSourceId'] = $item['sourceReference'];
                     }
+                    if (preg_match('/\A[a-f0-9]{64}\z/', $item['sourceFingerprint'] ?? '')) {
+                        $question['copiedFromQuizFingerprint'] = $item['sourceFingerprint'];
+                    }
                     $prepared[$qid] = $question;
                 }
                 [, , $shortlist] = block_myprogress_foundations_later_shortlist(
PATCH

needs_patch=true
if patch -d "$temp/moodle" -p1 --batch --forward --dry-run < "$temp/button.patch" > "$temp/patch.log" 2>&1; then
    patch -d "$temp/moodle" -p1 --batch --forward < "$temp/button.patch" > "$temp/patch.log" 2>&1
elif patch -d "$temp/moodle" -p1 --batch --reverse --dry-run < "$temp/button.patch" > "$temp/patch.log" 2>&1; then
    needs_patch=false
else
    die 'Este instalador requiere el botón de la cuarta tanda del Examen 8. No se cambió ningún archivo.'
fi

for name in "${plugin_files[@]}"; do
    php -l "$temp/moodle/blocks/myprogress/$name" > /dev/null
done

for group in scorm scorm-extra; do
    batch_path="$data_dir/foundations-exam-8-prepared-$group-batch.json"
    if [[ ! -e "$batch_path" ]] || ! cmp -s "$temp/$group.json" "$batch_path"; then
        install_tmp=$(mktemp "$data_dir/.foundations-exam-8.XXXXXX")
        cat "$temp/$group.json" > "$install_tmp"
        if (( EUID == 0 )); then chown "$moodle_user" "$install_tmp"; fi
        mv -f -- "$install_tmp" "$batch_path"
        install_tmp=''
    fi
done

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

printf '%s\n' 'Candidatas del Quiz / SCORM preparadas. Abre Moodle y pulsa «Cargar borradores del Examen 8».' \
 'https://www.acupuncturetests.com/blocks/myprogress/admin-foundations-question-bank.php?lang=es&exam=8&panel=laterquestions#foundations-later-questions'
