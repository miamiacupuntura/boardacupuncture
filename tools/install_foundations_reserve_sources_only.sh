#!/usr/bin/env bash
set -euo pipefail
umask 077

[[ -f config.php && -f blocks/myprogress/foundations-later-questions.php ]] || {
    printf '%s\n' 'Abre la terminal en la carpeta de Moodle.' >&2
    exit 1
}
temp=$(mktemp -d)
install_tmp=''
trap 'rm -rf -- "$temp"; if [[ -n "$install_tmp" ]]; then rm -f -- "$install_tmp"; fi' EXIT
plugin_files=(foundations-question-drafts.php foundations-later-questions.php)
mkdir -p "$temp/moodle/blocks/myprogress"
for name in "${plugin_files[@]}"; do
    cp -- "blocks/myprogress/$name" "$temp/moodle/blocks/myprogress/$name"
done
cat > "$temp/reserve-sources.patch" <<'PATCH'
diff --git a/blocks/myprogress/foundations-later-questions.php b/blocks/myprogress/foundations-later-questions.php
index 1e18e6b9..6cbd6676 100644
--- a/blocks/myprogress/foundations-later-questions.php
+++ b/blocks/myprogress/foundations-later-questions.php
@@ -58,8 +58,8 @@ $renderlaterrows = static function (array $rows) use ($savedquestions, $route, $
 ?>
 <section class="fom-bank__panel" id="foundations-later-questions" aria-labelledby="foundations-later-questions-title">
     <div class="fom-bank__section-heading">
-        <h3 id="foundations-later-questions-title"><?php echo s($copy("Questions in later exams for $examlabel",
-            "Preguntas de exámenes posteriores para el $examlabel")); ?></h3>
+        <h3 id="foundations-later-questions-title"><?php echo s($copy("Reserve questions for $examlabel",
+            "Preguntas de reserva para el $examlabel")); ?></h3>
         <div class="fom-bank__links">
             <a href="<?php echo $quiznexturl->out(); ?>"><?php echo s($copy('Search Quiz / SCORM', 'Buscar en Quiz / SCORM')); ?></a>
             <?php if ($manualparams && !$exampublished && $counts['planning'] < $quotas['planning']): ?>
@@ -89,7 +89,7 @@ $renderlaterrows = static function (array $rows) use ($savedquestions, $route, $
         <input type="hidden" name="action" value="copylaterdrafts">
         <?php if ($copycount > 0): ?>
             <button type="submit"><?php
-                echo s($copy("Prepare $copycount drafts for review", "Preparar $copycount borradores para revisar")); ?></button>
+                echo s($copy("Prepare $copycount reserve drafts for review", "Preparar $copycount borradores de reserva")); ?></button>
         <?php endif; ?>
     </form>
     <?php if (!$gaps): ?>
diff --git a/blocks/myprogress/foundations-question-drafts.php b/blocks/myprogress/foundations-question-drafts.php
index baa3b752..97ba457d 100644
--- a/blocks/myprogress/foundations-question-drafts.php
+++ b/blocks/myprogress/foundations-question-drafts.php
@@ -753,33 +753,36 @@ function block_myprogress_foundations_later_shortlist(

     $released = [];
     $later = [];
-    if ($prepared !== null) {
-        $later[0] = $prepared;
-        foreach (block_myprogress_foundations_practice_questions($directory) + $saved as $question) {
-            $target = block_myprogress_foundations_published_exam_number($question)
-                ?? $question['reservedExam'] ?? $question['reviewExam'] ?? null;
-            if (($target !== null && $target <= BLOCK_MYPROGRESS_FOUNDATIONS_ACTIVE_EXAMS) || !empty($question['mockOnly'])) {
-                $seen += $identities($question);
-            }
+    $activeexamlimit = BLOCK_MYPROGRESS_FOUNDATIONS_ACTIVE_EXAMS;
+    foreach ($saved as $question) {
+        $number = block_myprogress_foundations_published_exam_number($question);
+        $target = $number ?? $question['reservedExam'] ?? $question['reviewExam'] ?? null;
+        if (($target !== null && $target <= $activeexamlimit) || !empty($question['mockOnly'])) {
+            $seen += $identities($question);
+        } elseif ($prepared === null && $number !== null && $number > $activeexamlimit) {
+            $later[$number][] = $question;
+        } elseif ($prepared === null && $question['status'] === 'draft') {
+            $later[0][] = $question;
         }
-    } else {
-        foreach ($saved as $question) {
-            $number = block_myprogress_foundations_published_exam_number($question);
-            $target = $question['reservedExam'] ?? $question['reviewExam'] ?? null;
-            if ($number !== null && $number > $examnumber) {
-                $later[$number][] = $question;
-            } elseif ($question['status'] === 'draft' && ($target === null || $target > BLOCK_MYPROGRESS_FOUNDATIONS_ACTIVE_EXAMS)) {
-                $later[0][] = $question;
-            }
+    }
+    foreach (block_myprogress_foundations_exam_numbers($directory, true) as $number) {
+        if ($number > $activeexamlimit && $prepared !== null) {
+            continue;
         }
-        foreach (block_myprogress_foundations_exam_numbers($directory, true) as $number) {
-            if ($number > $examnumber) {
-                $snapshot = json_decode((string)file_get_contents("$directory/exam-$number.json"), true, 32, JSON_THROW_ON_ERROR);
-                $later[$number] = block_myprogress_foundations_admin_snapshot_questions($snapshot, $saved, $candidates);
-                $released[$number] = true;
+        $snapshot = json_decode((string)file_get_contents("$directory/exam-$number.json"), true, 32, JSON_THROW_ON_ERROR);
+        $questions = block_myprogress_foundations_admin_snapshot_questions($snapshot, $saved, $candidates);
+        if ($number <= $activeexamlimit) {
+            foreach ($questions as $question) {
+                $seen += $identities($question);
             }
+        } else {
+            $later[$number] = $questions;
+            $released[$number] = true;
         }
     }
+    if ($prepared !== null) {
+        $later[0] = $prepared;
+    }
     $trashrecords = block_myprogress_foundations_trash($directory);
     $editorialtopics = block_myprogress_foundations_editorial_topics('en');
     $billingplanned = $billingpublished + $billingdrafts;
PATCH

if patch -d "$temp/moodle" -p1 --batch --forward --dry-run < "$temp/reserve-sources.patch" > "$temp/patch.log" 2>&1; then
    patch -d "$temp/moodle" -p1 --batch --forward < "$temp/reserve-sources.patch" > "$temp/patch.log" 2>&1
elif patch -d "$temp/moodle" -p1 --batch --reverse --dry-run < "$temp/reserve-sources.patch" > "$temp/patch.log" 2>&1; then
    printf '%s\n' 'La búsqueda de reserva ya está actualizada.'
    exit 0
else
    printf '%s\n' 'La versión del banco no coincide. No se cambió ningún archivo.' >&2
    exit 1
fi

for name in "${plugin_files[@]}"; do
    php -l "$temp/moodle/blocks/myprogress/$name" > /dev/null
done
for name in "${plugin_files[@]}"; do
    file="blocks/myprogress/$name"
    install_tmp=$(mktemp "blocks/myprogress/.foundations-reserve.XXXXXX")
    cp -p -- "$file" "$install_tmp"
    cat "$temp/moodle/$file" > "$install_tmp"
    mv -f -- "$install_tmp" "$file"
    install_tmp=''
done
printf '%s\n' 'Búsqueda actualizada. Los exámenes usados como fuente empiezan en el 11.'
