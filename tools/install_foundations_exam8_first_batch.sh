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
curl -fsSL --retry 2 'https://raw.githubusercontent.com/miamiacupuntura/boardacupuncture/8f27508629fd8059f74ca0ad66022baaa879bb45/exam8-batch.enc' -o "$temp/encrypted"
printf '%s  %s\n' '8ae5856529ef96b58bbff1d2972792481659318e135d812445578802f7f09017' "$temp/encrypted" | sha256sum -c --status
printf '%s\n' "$1" > "$temp/key"
openssl enc -d -aes-256-cbc -pbkdf2 -iter 200000 -pass "file:$temp/key" -in "$temp/encrypted" -out "$temp/prepared.json"
php -r '
    $items = json_decode(file_get_contents($argv[1]), true, 32, JSON_THROW_ON_ERROR);
    if (!is_array($items) || !array_is_list($items) || count($items) !== 10) exit(1);
' "$temp/prepared.json"

plugin_files=(admin-foundations-question-bank.php foundations-later-questions.php)
mkdir -p "$temp/moodle/blocks/myprogress"
for name in "${plugin_files[@]}"; do
    cp -- "blocks/myprogress/$name" "$temp/moodle/blocks/myprogress/$name"
done

cat > "$temp/button.patch" <<'PATCH'
diff --git a/blocks/myprogress/admin-foundations-question-bank.php b/blocks/myprogress/admin-foundations-question-bank.php
index 306cf514..d8eec7d0 100644
--- a/blocks/myprogress/admin-foundations-question-bank.php
+++ b/blocks/myprogress/admin-foundations-question-bank.php
@@ -43,7 +43,9 @@ $preparedbatchfiles = $examnumber === 7 ? array_values(array_filter([
     "$CFG->dataroot/foundations-exam-7-prepared-next-batch.json",
     "$CFG->dataroot/foundations-exam-7-prepared-final-batch.json",
     "$CFG->dataroot/foundations-exam-7-prepared-replacement-batch.json",
-], 'is_readable')) : [];
+], 'is_readable')) : (in_array($examnumber, [8, 9, 10], true) ? array_values(array_filter([
+    "$CFG->dataroot/foundations-exam-$examnumber-prepared-batch.json",
+], 'is_readable')) : []);
 $quizavailable = !$quizpublishedonly && optional_param('quizavailable',
     !$quizreserveonly && !is_file($examfile) && !preg_match('/\AFQ-[a-f0-9]{24}\z/', $quizquery), PARAM_BOOL);
 $quizcoverage = optional_param('quizcoverage', '', PARAM_ALPHA);
diff --git a/blocks/myprogress/foundations-later-questions.php b/blocks/myprogress/foundations-later-questions.php
index 96ab43f7..1e18e6b9 100644
--- a/blocks/myprogress/foundations-later-questions.php
+++ b/blocks/myprogress/foundations-later-questions.php
@@ -81,7 +81,7 @@ $renderlaterrows = static function (array $rows) use ($savedquestions, $route, $
             <input type="hidden" name="sesskey" value="<?php echo s(sesskey()); ?>">
             <input type="hidden" name="action" value="copylaterdrafts">
             <button type="submit" name="loadprepared" value="1"><?php
-                echo s($copy('Load drafts for Exam 7', 'Cargar borradores del Examen 7')); ?></button>
+                echo s($copy("Load drafts for Exam $examnumber", "Cargar borradores del Examen $examnumber")); ?></button>
         </form>
     <?php endif; ?>
     <form id="foundations-later-copy" method="post" action="<?php echo $laterquestionsurl->out(); ?>">
PATCH

needs_patch=true
if patch -d "$temp/moodle" -p1 --batch --forward --dry-run < "$temp/button.patch" > "$temp/patch.log" 2>&1; then
    patch -d "$temp/moodle" -p1 --batch --forward < "$temp/button.patch" > "$temp/patch.log" 2>&1
elif patch -d "$temp/moodle" -p1 --batch --reverse --dry-run < "$temp/button.patch" > "$temp/patch.log" 2>&1; then
    needs_patch=false
else
    die 'Este instalador requiere la versión del banco con los reemplazos del Examen 7. No se cambió ningún archivo.'
fi

for name in "${plugin_files[@]}"; do
    php -l "$temp/moodle/blocks/myprogress/$name" > /dev/null
done

batch_path="$data_dir/foundations-exam-8-prepared-batch.json"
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

printf '%s\n' 'Botón instalado. Abre Moodle y pulsa «Cargar borradores del Examen 8».' \
 'https://www.acupuncturetests.com/blocks/myprogress/admin-foundations-question-bank.php?lang=es&exam=8&panel=laterquestions#foundations-later-questions'
