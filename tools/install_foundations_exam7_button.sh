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
    if (($batch["examNumber"] ?? null) !== 7 || count($batch["batches"][0] ?? []) !== 10) {
        exit(1);
    }
    echo json_encode($batch["batches"][0], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
' "$temp/batches.json" > "$temp/prepared.json"

plugin_files=(foundations-question-drafts.php admin-foundations-question-bank.php foundations-later-questions.php)
mkdir -p "$temp/moodle/blocks/myprogress"
for name in "${plugin_files[@]}"; do
    cp -- "blocks/myprogress/$name" "$temp/moodle/blocks/myprogress/$name"
done

cat > "$temp/button.patch" <<'PATCH'
diff --git a/blocks/myprogress/admin-foundations-question-bank.php b/blocks/myprogress/admin-foundations-question-bank.php
index eed66dd9..9b59538d 100644
--- a/blocks/myprogress/admin-foundations-question-bank.php
+++ b/blocks/myprogress/admin-foundations-question-bank.php
@@ -38,6 +38,7 @@ $quizlimit = min(10, max(1, optional_param('quizlimit', 10, PARAM_INT)));
 $quizall = optional_param('quizall', false, PARAM_BOOL);
 $quizquery = optional_param('quizquery', '', PARAM_RAW_TRIMMED);
 $examfile = "$directory/exam-$examnumber.json";
+$preparedbatchfile = $examnumber === 7 ? "$CFG->dataroot/foundations-exam-7-prepared-batch.json" : '';
 $quizavailable = !$quizpublishedonly && optional_param('quizavailable',
     !$quizreserveonly && !is_file($examfile) && !preg_match('/\AFQ-[a-f0-9]{24}\z/', $quizquery), PARAM_BOOL);
 $quizcoverage = optional_param('quizcoverage', '', PARAM_ALPHA);
@@ -249,6 +250,7 @@ if ($_SERVER['REQUEST_METHOD'] === 'POST') {
 }
 if ($action === 'copylaterdrafts') {
     $selectedsource = optional_param('copyquestion', '', PARAM_ALPHANUMEXT);
+    $loadprepared = optional_param('loadprepared', false, PARAM_BOOL);
     $lock = \core\lock\lock_config::get_lock_factory('block_myprogress_foundations_exam')->get_lock('exam-1', 10);
     $count = $skipped = 0;
     $copyfailed = false;
@@ -258,10 +260,46 @@ if ($action === 'copylaterdrafts') {
         }
         $revisions = [];
         $saved = block_myprogress_foundations_read_drafts($directory, $revisions);
+        $prepared = null;
+        if ($loadprepared) {
+            if ($preparedbatchfile === '' || !is_readable($preparedbatchfile) || is_file($examfile)) {
+                throw new RuntimeException('prepared batch unavailable');
+            }
+            $json = file_get_contents($preparedbatchfile, false, null, 0, 800001);
+            if ($json === false || strlen($json) > 800000) {
+                throw new RuntimeException('prepared batch file');
+            }
+            $items = json_decode($json, true, 32, JSON_THROW_ON_ERROR);
+            if (!is_array($items) || !array_is_list($items) || count($items) !== BLOCK_MYPROGRESS_FOUNDATIONS_REVIEW_BATCH_SIZE) {
+                throw new InvalidArgumentException('prepared batch size');
+            }
+            $prepared = [];
+            foreach ($items as $item) {
+                $question = block_myprogress_foundations_import_draft($item);
+                block_myprogress_foundations_require_mock_feedback($question);
+                $qid = $question['questionId'];
+                if (isset($prepared[$qid])) {
+                    throw new InvalidArgumentException('prepared batch duplicate');
+                }
+                if (isset($saved[$qid])) {
+                    $question = $saved[$qid];
+                    if ($question['status'] !== 'draft' || isset($question['reservedExam']) || isset($question['reviewExam'])) {
+                        continue;
+                    }
+                    block_myprogress_foundations_require_mock_feedback(block_myprogress_foundations_validate_draft($question));
+                } elseif (is_file("$directory/$qid.json")) {
+                    continue;
+                }
+                if (preg_match('/\AFQ-[a-f0-9]{24}\z/', $item['sourceReference'] ?? '')) {
+                    $question['copiedFromQuizSourceId'] = $item['sourceReference'];
+                }
+                $prepared[$qid] = $question;
+            }
+        }
         [, , $shortlist, , $pool] = block_myprogress_foundations_later_shortlist(
-            $directory, $examnumber, $saved, $candidates, $topics, $outlineareas, $findtopic
+            $directory, $examnumber, $saved, $candidates, $topics, $outlineareas, $loadprepared ? '' : $findtopic, $prepared
         );
-        if ($selectedsource !== '') {
+        if ($selectedsource !== '' && !$loadprepared) {
             // A review alternative may share a slot with an assigned draft while the exam still needs an approved question.
             $shortlist = array_map(static fn(array $rows): array => array_filter($rows, static fn(array $row): bool =>
                 $row['question']['questionId'] === $selectedsource), $pool);
@@ -280,7 +318,7 @@ if ($action === 'copylaterdrafts') {
                         $sourcequestion['updated'] = time();
                         $sourcequestion['updatedBy'] = (int)$USER->id;
                         block_myprogress_foundations_write_draft($directory, $sourcequestion['questionId'], $sourcequestion,
-                            $revisions[$sourcequestion['questionId']]);
+                            $revisions[$sourcequestion['questionId']] ?? '');
                         $count++;
                         continue;
                     }
@@ -309,7 +347,7 @@ if ($action === 'copylaterdrafts') {
                 }
             }
         }
-    } catch (RuntimeException | JsonException $failure) {
+    } catch (RuntimeException | InvalidArgumentException | JsonException $failure) {
         $copyfailed = true;
     } finally {
         if ($lock) {
@@ -322,7 +360,7 @@ if ($action === 'copylaterdrafts') {
                 "La copia se detuvo después de guardar $count borradores. Puedes ejecutarla de nuevo."),
             null, \core\output\notification::NOTIFY_ERROR);
     }
-    $destination = $count > 0 && $selectedsource === ''
+    $destination = ($count > 0 || $loadprepared) && $selectedsource === ''
         ? new moodle_url($pageurl, ['statusfilter' => 'examdraft'], 'foundations-saved-drafts')
         : $laterquestionsurl;
     $message = $count > 0 ? $copy("$count drafts ready for review in $examlabel.",
diff --git a/blocks/myprogress/foundations-later-questions.php b/blocks/myprogress/foundations-later-questions.php
index 7db1c128..3fd4bb75 100644
--- a/blocks/myprogress/foundations-later-questions.php
+++ b/blocks/myprogress/foundations-later-questions.php
@@ -76,6 +76,14 @@ $renderlaterrows = static function (array $rows) use ($savedquestions, $route, $
         <p><strong><?php echo s($focuslabel); ?></strong> · <a href="<?php echo $findlaterquestions()->out(); ?>"><?php
             echo s($copy('Show all open groups', 'Ver todos los grupos pendientes')); ?></a></p>
     <?php endif; ?>
+    <?php if ($preparedbatchfile !== '' && is_readable($preparedbatchfile) && !$exampublished): ?>
+        <form method="post" action="<?php echo $findlaterquestions()->out(); ?>">
+            <input type="hidden" name="sesskey" value="<?php echo s(sesskey()); ?>">
+            <input type="hidden" name="action" value="copylaterdrafts">
+            <button type="submit" name="loadprepared" value="1"><?php
+                echo s($copy('Load 10 drafts for Exam 7', 'Cargar 10 borradores del Examen 7')); ?></button>
+        </form>
+    <?php endif; ?>
     <form id="foundations-later-copy" method="post" action="<?php echo $laterquestionsurl->out(); ?>">
         <input type="hidden" name="sesskey" value="<?php echo s(sesskey()); ?>">
         <input type="hidden" name="action" value="copylaterdrafts">
diff --git a/blocks/myprogress/foundations-question-drafts.php b/blocks/myprogress/foundations-question-drafts.php
index a2f9dea1..baa3b752 100644
--- a/blocks/myprogress/foundations-question-drafts.php
+++ b/blocks/myprogress/foundations-question-drafts.php
@@ -668,7 +668,8 @@ function block_myprogress_foundations_later_draft_id(int $examnumber, string $so

 /** Find later questions for slots still uncovered by publications or assigned drafts. */
 function block_myprogress_foundations_later_shortlist(
-    string $directory, int $examnumber, array $saved, array $candidates, array $topics, array $outlineareas, string $findtopic = ''
+    string $directory, int $examnumber, array $saved, array $candidates, array $topics, array $outlineareas,
+    string $findtopic = '', ?array $prepared = null
 ): array {
     if ($examnumber > BLOCK_MYPROGRESS_FOUNDATIONS_ACTIVE_EXAMS || is_file("$directory/exam-$examnumber.json")) {
         return [[], [], [], [], [], []];
@@ -750,22 +751,33 @@ function block_myprogress_foundations_later_shortlist(
         }
     }

+    $released = [];
     $later = [];
-    foreach ($saved as $question) {
-        $number = block_myprogress_foundations_published_exam_number($question);
-        $target = $question['reservedExam'] ?? $question['reviewExam'] ?? null;
-        if ($number !== null && $number > $examnumber) {
-            $later[$number][] = $question;
-        } elseif ($question['status'] === 'draft' && ($target === null || $target > BLOCK_MYPROGRESS_FOUNDATIONS_ACTIVE_EXAMS)) {
-            $later[0][] = $question;
+    if ($prepared !== null) {
+        $later[0] = $prepared;
+        foreach (block_myprogress_foundations_practice_questions($directory) + $saved as $question) {
+            $target = block_myprogress_foundations_published_exam_number($question)
+                ?? $question['reservedExam'] ?? $question['reviewExam'] ?? null;
+            if (($target !== null && $target <= BLOCK_MYPROGRESS_FOUNDATIONS_ACTIVE_EXAMS) || !empty($question['mockOnly'])) {
+                $seen += $identities($question);
+            }
         }
-    }
-    $released = [];
-    foreach (block_myprogress_foundations_exam_numbers($directory, true) as $number) {
-        if ($number > $examnumber) {
-            $snapshot = json_decode((string)file_get_contents("$directory/exam-$number.json"), true, 32, JSON_THROW_ON_ERROR);
-            $later[$number] = block_myprogress_foundations_admin_snapshot_questions($snapshot, $saved, $candidates);
-            $released[$number] = true;
+    } else {
+        foreach ($saved as $question) {
+            $number = block_myprogress_foundations_published_exam_number($question);
+            $target = $question['reservedExam'] ?? $question['reviewExam'] ?? null;
+            if ($number !== null && $number > $examnumber) {
+                $later[$number][] = $question;
+            } elseif ($question['status'] === 'draft' && ($target === null || $target > BLOCK_MYPROGRESS_FOUNDATIONS_ACTIVE_EXAMS)) {
+                $later[0][] = $question;
+            }
+        }
+        foreach (block_myprogress_foundations_exam_numbers($directory, true) as $number) {
+            if ($number > $examnumber) {
+                $snapshot = json_decode((string)file_get_contents("$directory/exam-$number.json"), true, 32, JSON_THROW_ON_ERROR);
+                $later[$number] = block_myprogress_foundations_admin_snapshot_questions($snapshot, $saved, $candidates);
+                $released[$number] = true;
+            }
         }
     }
     $trashrecords = block_myprogress_foundations_trash($directory);
PATCH

needs_patch=true
if patch -d "$temp/moodle" -p1 --batch --forward --dry-run < "$temp/button.patch" > "$temp/patch.log" 2>&1; then
    patch -d "$temp/moodle" -p1 --batch --forward < "$temp/button.patch" > "$temp/patch.log" 2>&1
elif patch -d "$temp/moodle" -p1 --batch --reverse --dry-run < "$temp/button.patch" > "$temp/patch.log" 2>&1; then
    needs_patch=false
else
    die 'Los archivos de este Moodle tienen otra versión. No se cambió ningún archivo.'
fi

for name in "${plugin_files[@]}"; do
    php -l "$temp/moodle/blocks/myprogress/$name" > /dev/null
done

batch_path="$data_dir/foundations-exam-7-prepared-batch.json"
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

printf '%s\n' 'Botón instalado. Abre Moodle y pulsa «Cargar 10 borradores del Examen 7».' \
 'https://www.acupuncturetests.com/blocks/myprogress/admin-foundations-question-bank.php?lang=es&exam=7&panel=laterquestions#foundations-later-questions'
