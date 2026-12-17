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
curl -fsSL --retry 2 'https://raw.githubusercontent.com/miamiacupuntura/boardacupuncture/d8323d4f31baed230a380fe47bf3f89420e5b99c/foundations-7-10.enc' -o "$temp/encrypted"
printf '%s  %s\n' '90adf5e11e3a34812c7b4c8950f13d045fc380e88142f362777012e82d292a93' "$temp/encrypted" | sha256sum -c --status
printf '%s\n' "$1" > "$temp/key"
openssl enc -d -aes-256-cbc -pbkdf2 -iter 200000 -pass "file:$temp/key" -in "$temp/encrypted" \
    | tar -xzOf - examen-7-draft-batches-10-10-7.json > "$temp/batches.json"
php -r '
    $batch = json_decode(file_get_contents($argv[1]), true, 32, JSON_THROW_ON_ERROR);
    if (($batch["examNumber"] ?? null) !== 7 || count($batch["batches"][1] ?? []) !== 10) {
        exit(1);
    }
    echo json_encode($batch["batches"][1], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
' "$temp/batches.json" > "$temp/prepared.json"

plugin_files=(admin-foundations-question-bank.php foundations-later-questions.php)
mkdir -p "$temp/moodle/blocks/myprogress"
for name in "${plugin_files[@]}"; do
    cp -- "blocks/myprogress/$name" "$temp/moodle/blocks/myprogress/$name"
done

cat > "$temp/button.patch" <<'PATCH'
diff --git a/blocks/myprogress/admin-foundations-question-bank.php b/blocks/myprogress/admin-foundations-question-bank.php
index 9b59538d..2cebf948 100644
--- a/blocks/myprogress/admin-foundations-question-bank.php
+++ b/blocks/myprogress/admin-foundations-question-bank.php
@@ -38,7 +38,10 @@ $quizlimit = min(10, max(1, optional_param('quizlimit', 10, PARAM_INT)));
 $quizall = optional_param('quizall', false, PARAM_BOOL);
 $quizquery = optional_param('quizquery', '', PARAM_RAW_TRIMMED);
 $examfile = "$directory/exam-$examnumber.json";
-$preparedbatchfile = $examnumber === 7 ? "$CFG->dataroot/foundations-exam-7-prepared-batch.json" : '';
+$preparedbatchfiles = $examnumber === 7 ? array_values(array_filter([
+    "$CFG->dataroot/foundations-exam-7-prepared-batch.json",
+    "$CFG->dataroot/foundations-exam-7-prepared-next-batch.json",
+], 'is_readable')) : [];
 $quizavailable = !$quizpublishedonly && optional_param('quizavailable',
     !$quizreserveonly && !is_file($examfile) && !preg_match('/\AFQ-[a-f0-9]{24}\z/', $quizquery), PARAM_BOOL);
 $quizcoverage = optional_param('quizcoverage', '', PARAM_ALPHA);
@@ -260,45 +263,56 @@ if ($action === 'copylaterdrafts') {
         }
         $revisions = [];
         $saved = block_myprogress_foundations_read_drafts($directory, $revisions);
-        $prepared = null;
         if ($loadprepared) {
-            if ($preparedbatchfile === '' || !is_readable($preparedbatchfile) || is_file($examfile)) {
+            if (!$preparedbatchfiles || is_file($examfile)) {
                 throw new RuntimeException('prepared batch unavailable');
             }
-            $json = file_get_contents($preparedbatchfile, false, null, 0, 800001);
-            if ($json === false || strlen($json) > 800000) {
-                throw new RuntimeException('prepared batch file');
-            }
-            $items = json_decode($json, true, 32, JSON_THROW_ON_ERROR);
-            if (!is_array($items) || !array_is_list($items) || count($items) !== BLOCK_MYPROGRESS_FOUNDATIONS_REVIEW_BATCH_SIZE) {
-                throw new InvalidArgumentException('prepared batch size');
-            }
-            $prepared = [];
-            foreach ($items as $item) {
-                $question = block_myprogress_foundations_import_draft($item);
-                block_myprogress_foundations_require_mock_feedback($question);
-                $qid = $question['questionId'];
-                if (isset($prepared[$qid])) {
-                    throw new InvalidArgumentException('prepared batch duplicate');
+            $shortlist = [];
+            foreach ($preparedbatchfiles as $preparedbatchfile) {
+                $json = file_get_contents($preparedbatchfile, false, null, 0, 800001);
+                if ($json === false || strlen($json) > 800000) {
+                    throw new RuntimeException('prepared batch file');
+                }
+                $items = json_decode($json, true, 32, JSON_THROW_ON_ERROR);
+                if (!is_array($items) || !array_is_list($items) || count($items) !== BLOCK_MYPROGRESS_FOUNDATIONS_REVIEW_BATCH_SIZE) {
+                    throw new InvalidArgumentException('prepared batch size');
                 }
-                if (isset($saved[$qid])) {
-                    $question = $saved[$qid];
-                    if ($question['status'] !== 'draft' || isset($question['reservedExam']) || isset($question['reviewExam'])) {
+                $prepared = [];
+                $ids = [];
+                foreach ($items as $item) {
+                    $question = block_myprogress_foundations_import_draft($item);
+                    block_myprogress_foundations_require_mock_feedback($question);
+                    $qid = $question['questionId'];
+                    if (isset($ids[$qid])) {
+                        throw new InvalidArgumentException('prepared batch duplicate');
+                    }
+                    $ids[$qid] = true;
+                    if (isset($saved[$qid])) {
+                        $question = $saved[$qid];
+                        if ($question['status'] !== 'draft' || isset($question['reservedExam']) || isset($question['reviewExam'])) {
+                            continue;
+                        }
+                        block_myprogress_foundations_require_mock_feedback(block_myprogress_foundations_validate_draft($question));
+                    } elseif (is_file("$directory/$qid.json")) {
                         continue;
                     }
-                    block_myprogress_foundations_require_mock_feedback(block_myprogress_foundations_validate_draft($question));
-                } elseif (is_file("$directory/$qid.json")) {
-                    continue;
+                    if (preg_match('/\AFQ-[a-f0-9]{24}\z/', $item['sourceReference'] ?? '')) {
+                        $question['copiedFromQuizSourceId'] = $item['sourceReference'];
+                    }
+                    $prepared[$qid] = $question;
                 }
-                if (preg_match('/\AFQ-[a-f0-9]{24}\z/', $item['sourceReference'] ?? '')) {
-                    $question['copiedFromQuizSourceId'] = $item['sourceReference'];
+                [, , $shortlist] = block_myprogress_foundations_later_shortlist(
+                    $directory, $examnumber, $saved, $candidates, $topics, $outlineareas, '', $prepared
+                );
+                if (array_filter($shortlist)) {
+                    break;
                 }
-                $prepared[$qid] = $question;
             }
+        } else {
+            [, , $shortlist, , $pool] = block_myprogress_foundations_later_shortlist(
+                $directory, $examnumber, $saved, $candidates, $topics, $outlineareas, $findtopic
+            );
         }
-        [, , $shortlist, , $pool] = block_myprogress_foundations_later_shortlist(
-            $directory, $examnumber, $saved, $candidates, $topics, $outlineareas, $loadprepared ? '' : $findtopic, $prepared
-        );
         if ($selectedsource !== '' && !$loadprepared) {
             // A review alternative may share a slot with an assigned draft while the exam still needs an approved question.
             $shortlist = array_map(static fn(array $rows): array => array_filter($rows, static fn(array $row): bool =>
diff --git a/blocks/myprogress/foundations-later-questions.php b/blocks/myprogress/foundations-later-questions.php
index 3fd4bb75..d120bb65 100644
--- a/blocks/myprogress/foundations-later-questions.php
+++ b/blocks/myprogress/foundations-later-questions.php
@@ -76,7 +76,7 @@ $renderlaterrows = static function (array $rows) use ($savedquestions, $route, $
         <p><strong><?php echo s($focuslabel); ?></strong> · <a href="<?php echo $findlaterquestions()->out(); ?>"><?php
             echo s($copy('Show all open groups', 'Ver todos los grupos pendientes')); ?></a></p>
     <?php endif; ?>
-    <?php if ($preparedbatchfile !== '' && is_readable($preparedbatchfile) && !$exampublished): ?>
+    <?php if ($preparedbatchfiles && !$exampublished): ?>
         <form method="post" action="<?php echo $findlaterquestions()->out(); ?>">
             <input type="hidden" name="sesskey" value="<?php echo s(sesskey()); ?>">
             <input type="hidden" name="action" value="copylaterdrafts">
PATCH

needs_patch=true
if patch -d "$temp/moodle" -p1 --batch --forward --dry-run < "$temp/button.patch" > "$temp/patch.log" 2>&1; then
    patch -d "$temp/moodle" -p1 --batch --forward < "$temp/button.patch" > "$temp/patch.log" 2>&1
elif patch -d "$temp/moodle" -p1 --batch --reverse --dry-run < "$temp/button.patch" > "$temp/patch.log" 2>&1; then
    needs_patch=false
else
    die 'Instala primero la versión inicial del botón. No se cambió ningún archivo.'
fi

for name in "${plugin_files[@]}"; do
    php -l "$temp/moodle/blocks/myprogress/$name" > /dev/null
done

batch_path="$data_dir/foundations-exam-7-prepared-next-batch.json"
if [[ ! -e "$batch_path" ]] || ! cmp -s "$temp/prepared.json" "$batch_path"; then
    install_tmp=$(mktemp "$data_dir/.foundations-exam-7.XXXXXX")
    cat "$temp/prepared.json" > "$install_tmp"
    if (( EUID == 0 )); then chown "$moodle_user" "$install_tmp"; fi
    mv -f -- "$install_tmp" "$batch_path"
    install_tmp=''
fi

if "$needs_patch"; then
    for name in "${plugin_files[@]}"; do
        file="blocks/myprogress/$name"
        install_tmp=$(mktemp "blocks/myprogress/.foundations-exam-7.XXXXXX")
        cp -p -- "$file" "$install_tmp"
        cat "$temp/moodle/$file" > "$install_tmp"
        mv -f -- "$install_tmp" "$file"
        install_tmp=''
    done
fi

MOODLE_WEB_USER="$moodle_user" MOODLE_WEB_UID="$(id -u "$moodle_user")" MOODLE_WEB_GROUPS="$(id -G "$moodle_user")" php <<'PHP'
<?php
/** Make pre-existing records from the second batch available to the review button. */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
define('CLI_SCRIPT', true);

try {
    $root = getcwd();
    require "$root/config.php";
    require_once "$root/blocks/myprogress/foundations-question-drafts.php";

    $directory = "$CFG->dataroot/foundations-question-drafts";
    $batchfile = "$CFG->dataroot/foundations-exam-7-prepared-next-batch.json";
    $worker = getenv('MOODLE_WEB_USER') ?: 'www-data';
    $owner = (int)getenv('MOODLE_WEB_UID');
    $groups = array_map('intval', explode(' ', trim(getenv('MOODLE_WEB_GROUPS'))));
    $items = json_decode(file_get_contents($batchfile), true, 32, JSON_THROW_ON_ERROR);
    if (!is_array($items) || !array_is_list($items) || count($items) !== BLOCK_MYPROGRESS_FOUNDATIONS_REVIEW_BATCH_SIZE) {
        throw new RuntimeException('El lote privado debe contener diez borradores.');
    }
    $ids = [];
    foreach ($items as $item) {
        $draft = block_myprogress_foundations_import_draft($item);
        block_myprogress_foundations_require_mock_feedback($draft);
        $ids[$draft['questionId']] = $draft;
    }
    if (count($ids) !== count($items)) {
        throw new RuntimeException('El lote tiene identificadores duplicados.');
    }

    $factory = \core\lock\lock_config::get_lock_factory('block_myprogress_foundations_exam');
    $examlock = $factory->get_lock('exam-1', 10);
    if (!$examlock) {
        throw new RuntimeException('El banco está ocupado. Puedes repetir el comando.');
    }
    $protected = 0;
    $repaired = 0;
    $quarantined = 0;
    $backupdir = '';
    try {
        if (is_file("$directory/exam-7.json")) {
            throw new RuntimeException('El Examen 7 ya está publicado.');
        }
        $trash = block_myprogress_foundations_trash($directory);
        $factory = \core\lock\lock_config::get_lock_factory('block_myprogress_foundations_drafts');
        foreach ($ids as $id => $prepared) {
            $path = "$directory/$id.json";
            if (!is_file($path)) {
                continue;
            }
            if (isset($trash[$id]) || is_link($path)) {
                $protected++;
                continue;
            }
            $lock = $factory->get_lock($id, 5);
            if (!$lock) {
                throw new RuntimeException("No se pudo bloquear $id.");
            }
            $temp = null;
            try {
                $contents = file_get_contents($path);
                if ($contents === false) {
                    throw new RuntimeException("No se pudo leer $id como administrador.");
                }
                $saved = json_decode($contents, true);
                $replace = $saved === null && json_last_error() !== JSON_ERROR_NONE;
                $normalize = false;
                if (!$replace) {
                    if (!is_array($saved) || ($saved['questionId'] ?? '') !== $id
                            || !in_array($saved['status'] ?? 'draft', ['draft', 'published'], true)
                            || !is_string($saved['topic'] ?? null)
                            || !isset(block_myprogress_foundations_exam_quotas()[$saved['domain'] ?? ''])) {
                        $protected++;
                        continue;
                    }
                    try {
                        block_myprogress_foundations_validate_draft($saved);
                    } catch (InvalidArgumentException $failure) {
                        $protected++;
                        continue;
                    }
                    $readmask = fileowner($path) === $owner ? 0400
                        : (in_array(filegroup($path), $groups, true) ? 0040 : 0004);
                    $visible = (fileperms($path) & $readmask) !== 0;
                    $waspublished = ($saved['status'] ?? '') === 'published';
                    if ($waspublished && ($visible || block_myprogress_foundations_published_exam_number($saved) !== 7
                            || ($saved['en']['prompt'] ?? '') !== $prepared['en']['prompt']
                            || ($saved['es']['prompt'] ?? '') !== $prepared['es']['prompt'])) {
                        $protected++;
                        continue;
                    }
                    if (!$waspublished && (($saved['reservedExam'] ?? $saved['reviewExam'] ?? 7) !== 7)) {
                        $protected++;
                        continue;
                    }
                    $normalize = !isset($saved['updated']) || !isset($saved['status']) || $waspublished;
                    if ($waspublished) {
                        // These exact records were hidden by permissions. Do not make them visible as approved.
                        unset($saved['examNumber'], $saved['published'], $saved['publishedBy'],
                            $saved['reservedExam'], $saved['reviewExam']);
                        $saved['status'] = 'draft';
                    }
                    if ($normalize) {
                        if (!isset($saved['status']) && isset($saved['examNumber'])) {
                            $protected++;
                            continue;
                        }
                        $saved += ['updated' => filemtime($path) ?: time(), 'status' => 'draft'];
                    }
                }

                if ($replace || $normalize) {
                    if ($backupdir === '') {
                        $backupdir = "$CFG->dataroot/.exam7-repair-" . bin2hex(random_bytes(8));
                        if (!mkdir($backupdir, 0700)) {
                            throw new RuntimeException('No se pudo crear el respaldo privado.');
                        }
                    }
                    if (!copy($path, "$backupdir/$id.json") || !chmod("$backupdir/$id.json", 0600)) {
                        throw new RuntimeException("No se pudo respaldar $id.");
                    }
                }
                if ($replace) {
                    // The corrupt bytes remain in the backup. The button can now load the prepared item.
                    if (!unlink($path)) {
                        throw new RuntimeException("No se pudo apartar el archivo dañado $id.");
                    }
                    $quarantined++;
                    continue;
                }
                if ($normalize) {
                    $temp = tempnam($directory, '.exam7-repair-');
                    $json = json_encode($saved, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
                    if ($temp === false || file_put_contents($temp, $json) !== strlen($json)) {
                        throw new RuntimeException("No se pudo preparar el archivo $id.");
                    }
                } elseif (fileowner($path) === $owner && (fileperms($path) & 0777) === 0600) {
                    continue;
                }
                $destination = $temp ?? $path;
                if (!chmod($destination, 0600) || (fileowner($destination) !== $owner && !chown($destination, $worker))) {
                    throw new RuntimeException("No se pudieron corregir los permisos de $id.");
                }
                if ($temp !== null && !rename($temp, $path)) {
                    throw new RuntimeException("No se pudo actualizar $id.");
                }
                $repaired++;
            } finally {
                if ($temp && is_file($temp)) {
                    unlink($temp);
                }
                $lock->release();
            }
        }
    } finally {
        $examlock->release();
    }
    printf("Comprobación de la segunda tanda · %d archivos corregidos · %d dañados respaldados · %d protegidos sin cambios\n",
        $repaired, $quarantined, $protected);

} catch (Throwable $failure) {
    fwrite(STDERR, 'Reparación Examen 7 detenida · ' . $failure->getMessage() . PHP_EOL);
    exit(1);
}
PHP

printf '%s\n' 'Segunda tanda instalada. Abre Moodle y pulsa «Cargar 10 borradores del Examen 7».' \
 'https://www.acupuncturetests.com/blocks/myprogress/admin-foundations-question-bank.php?lang=es&exam=7&panel=laterquestions#foundations-later-questions'
