#!/usr/bin/env bash
set -euo pipefail
umask 077

[[ -f config.php && -f blocks/myprogress/foundations-quiz-browser.php ]] || {
    printf '%s\n' 'Abre la terminal en la carpeta de Moodle.' >&2
    exit 1
}
temp=$(mktemp -d)
install_tmp=''
trap 'rm -rf -- "$temp"; if [[ -n "$install_tmp" ]]; then rm -f -- "$install_tmp"; fi' EXIT
plugin_files=(foundations-question-drafts.php foundations-quiz-source.php foundations-quiz-review.php admin-foundations-question-bank.php foundations-quiz-browser.php)
mkdir -p "$temp/moodle/blocks/myprogress"
for name in "${plugin_files[@]}"; do
    cp -- "blocks/myprogress/$name" "$temp/moodle/blocks/myprogress/$name"
done
cat > "$temp/reserve-sources.patch" <<'PATCH'
diff --git a/blocks/myprogress/admin-foundations-question-bank.php b/blocks/myprogress/admin-foundations-question-bank.php
index 89731064..c5445d6c 100644
--- a/blocks/myprogress/admin-foundations-question-bank.php
+++ b/blocks/myprogress/admin-foundations-question-bank.php
@@ -884,6 +884,10 @@ if ($action === 'reservequizsource' || $action === 'releasequizsource') {
                         throw new DomainException($availability === 'billingfull' ? 'billing limit' : 'exam slot');
                     }
                 }
+                if (!$mockonly && array_intersect_key(block_myprogress_foundations_mock_origins($savedquestions),
+                        block_myprogress_foundations_question_identities($draft))) {
+                    throw new DomainException('mock only');
+                }
                 $approved = block_myprogress_foundations_validate_draft($draft) + $draft;
                 if ($mockonly) {
                     if ($caseid !== '') {
@@ -966,6 +970,8 @@ if ($action === 'reservequizsource' || $action === 'releasequizsource') {
         $error = match ($failure->getMessage()) {
             'exam plan' => $copy('The active plan is Exams 1–10. Save extra questions in reserve or review them for Mock.',
                 'El plan activo incluye los exámenes 1–10. Guarda las preguntas sobrantes en reserva o revísalas para Mock.'),
+            'mock only' => $copy('This question is already in Mock and cannot be added to a numbered exam.',
+                'Esta pregunta ya está en Mock y no puede agregarse a un examen numerado.'),
             'billing limit' => $copy('Each exam allows one Billing and Coding question (1%). Review this exam’s inventory.',
                 'Cada examen admite una pregunta de facturación y codificación (1 %). Revisa su inventario.'),
             'exam slot' => $copy('That exam no longer has a slot for this question. Check the exam inventory.',
diff --git a/blocks/myprogress/foundations-question-drafts.php b/blocks/myprogress/foundations-question-drafts.php
index 97ba457d..4bcaf830 100644
--- a/blocks/myprogress/foundations-question-drafts.php
+++ b/blocks/myprogress/foundations-question-drafts.php
@@ -666,6 +666,52 @@ function block_myprogress_foundations_later_draft_id(int $examnumber, string $so
     return 'FOM-' . substr(hash('sha256', "later-exam-draft:$examnumber:$sourceid"), 0, 24);
 }

+/** Identify the same question across its Quiz source, copies and translations. */
+function block_myprogress_foundations_question_identities(array $question): array {
+    $keys = [];
+    foreach (['questionId', 'copiedFromQuestionId'] as $field) {
+        if (!empty($question[$field])) {
+            $keys[] = 'id:' . $question[$field];
+        }
+    }
+    foreach (['quizSourceId', 'quizFingerprint'] as $field) {
+        foreach ([$field, 'copiedFrom' . ucfirst($field)] as $alias) {
+            if (!empty($question[$alias])) {
+                $keys[] = "$field:" . $question[$alias];
+            }
+        }
+    }
+    $source = preg_replace('/\AAdapted from /u', '', $question['source'] ?? '');
+    if (preg_match('/ · (FQ-[a-f0-9]{24})\z/u', $source, $match)) {
+        $keys[] = 'quizSourceId:' . $match[1];
+        $source = substr($source, 0, -strlen($match[0]));
+    }
+    if (preg_match('/\AFoundations Quiz · .+ · #\d+\z/u', $source)) {
+        $keys[] = 'source:' . $source;
+    }
+    foreach (['en', 'es'] as $locale) {
+        $text = trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', core_text::strtolower($question[$locale]['prompt'] ?? '')));
+        if ($text !== '') {
+            $keys[] = "$locale:$text";
+        }
+    }
+    return array_fill_keys($keys, true);
+}
+
+/** Index questions specifically published to Mock, with their source identities. */
+function block_myprogress_foundations_mock_origins(array $saved): array {
+    $origins = [];
+    foreach ($saved as $question) {
+        if (($question['status'] ?? '') !== 'published' || empty($question['mockOnly'])) {
+            continue;
+        }
+        foreach (array_keys(block_myprogress_foundations_question_identities($question)) as $identity) {
+            $origins[$identity] = $question;
+        }
+    }
+    return $origins;
+}
+
 /** Find later questions for slots still uncovered by publications or assigned drafts. */
 function block_myprogress_foundations_later_shortlist(
     string $directory, int $examnumber, array $saved, array $candidates, array $topics, array $outlineareas,
@@ -674,28 +720,6 @@ function block_myprogress_foundations_later_shortlist(
     if ($examnumber > BLOCK_MYPROGRESS_FOUNDATIONS_ACTIVE_EXAMS || is_file("$directory/exam-$examnumber.json")) {
         return [[], [], [], [], [], []];
     }
-    $identities = static function (array $question): array {
-        $keys = ['id:' . $question['questionId']];
-        if (!empty($question['copiedFromQuestionId'])) {
-            $keys[] = 'id:' . $question['copiedFromQuestionId'];
-        }
-        foreach (['quizSourceId' => 'copiedFromQuizSourceId', 'quizFingerprint' => 'copiedFromQuizFingerprint'] as $field => $alias) {
-            $value = $question[$field] ?? $question[$alias] ?? '';
-            if ($value !== '') {
-                $keys[] = "$field:$value";
-            }
-        }
-        if (preg_match('/\AFoundations Quiz · .+ · #\d+\z/u', $question['source'] ?? '')) {
-            $keys[] = 'source:' . $question['source'];
-        }
-        foreach (['en', 'es'] as $locale) {
-            $text = trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', core_text::strtolower($question[$locale]['prompt'] ?? '')));
-            if ($text !== '') {
-                $keys[] = "$locale:$text";
-            }
-        }
-        return array_fill_keys($keys, true);
-    };
     $slot = static fn(array $question): string => $question['domain'] === 'assessment'
         ? block_myprogress_foundations_assessment_method($question, $candidates) : $question['domain'];
     $gaps = [];
@@ -726,12 +750,12 @@ function block_myprogress_foundations_later_shortlist(
     $billingpublished = $topiccounts['billingcoding'] ?? 0;
     $seen = [];
     foreach ($examquestions as $question) {
-        $seen += $identities($question);
+        $seen += block_myprogress_foundations_question_identities($question);
     }
     foreach ($saved as $question) {
         if ($question['status'] === 'draft' && ($question['reservedExam'] ?? $question['reviewExam'] ?? null) === $examnumber) {
             $group = $slot($question);
-            $keys = $identities($question);
+            $keys = block_myprogress_foundations_question_identities($question);
             $draftsbygap[$group] = ($draftsbygap[$group] ?? 0) + 1;
             $billing = ($question['category'] ?? '') === 'billingcoding';
             if (isset($gaps[$group], $topics[$question['category'] ?? ''])
@@ -758,7 +782,7 @@ function block_myprogress_foundations_later_shortlist(
         $number = block_myprogress_foundations_published_exam_number($question);
         $target = $number ?? $question['reservedExam'] ?? $question['reviewExam'] ?? null;
         if (($target !== null && $target <= $activeexamlimit) || !empty($question['mockOnly'])) {
-            $seen += $identities($question);
+            $seen += block_myprogress_foundations_question_identities($question);
         } elseif ($prepared === null && $number !== null && $number > $activeexamlimit) {
             $later[$number][] = $question;
         } elseif ($prepared === null && $question['status'] === 'draft') {
@@ -773,7 +797,7 @@ function block_myprogress_foundations_later_shortlist(
         $questions = block_myprogress_foundations_admin_snapshot_questions($snapshot, $saved, $candidates);
         if ($number <= $activeexamlimit) {
             foreach ($questions as $question) {
-                $seen += $identities($question);
+                $seen += block_myprogress_foundations_question_identities($question);
             }
         } else {
             $later[$number] = $questions;
@@ -809,7 +833,7 @@ function block_myprogress_foundations_later_shortlist(
             $targetid = block_myprogress_foundations_later_draft_id($examnumber, $question['questionId']);
             if (!isset($visiblegaps[$group], $topics[$question['category'] ?? '']) || !empty($question['mockOnly'])
                     || isset($trashrecords[$question['questionId']]) || isset($trashrecords[$targetid]) || isset($saved[$targetid])
-                    || array_intersect_key($identities($question), $seen)) {
+                    || array_intersect_key(block_myprogress_foundations_question_identities($question), $seen)) {
                 continue;
             }
             try {
diff --git a/blocks/myprogress/foundations-quiz-browser.php b/blocks/myprogress/foundations-quiz-browser.php
index 034eab27..596dda46 100644
--- a/blocks/myprogress/foundations-quiz-browser.php
+++ b/blocks/myprogress/foundations-quiz-browser.php
@@ -77,6 +77,7 @@ try {
     <?php else: ?>
         <?php
         $quizsavedbyorigin = array_column($savedquestions, null, 'source');
+        $quizmockorigins = block_myprogress_foundations_mock_origins($savedquestions);
         $quizsavedbysourceid = array_column($savedquestions, null, 'quizSourceId');
         $quizsavedbyfingerprint = array_column($savedquestions, null, 'quizFingerprint');
         $trashedorigins = block_myprogress_foundations_trashed_quiz_origins($trashrecords);
@@ -86,10 +87,13 @@ try {
                 unset($quizitems[$position]);
                 continue;
             }
-            $linked = block_myprogress_foundations_quiz_linked($question, $savedquestions, $quizsavedbyorigin, $quizsavedbysourceid)
+            $linked = block_myprogress_foundations_quiz_linked(
+                $question, $savedquestions, $quizsavedbyorigin, $quizsavedbysourceid, $quizmockorigins
+            )
                 ?? $quizsavedbyfingerprint[$question['quizFingerprint'] ?? ''] ?? null;
             $published = ($linked['status'] ?? '') === 'published';
-            if ((!$quizreserveonly && $published !== $quizpublishedonly) || ($quizavailable && $published)) {
+            if ((!$quizpublishedonly && !empty($linked['mockOnly']))
+                    || (!$quizreserveonly && $published !== $quizpublishedonly) || ($quizavailable && $published)) {
                 unset($quizitems[$position]);
             } else {
                 $quizitems[$position]['linkedQuestion'] = $linked;
diff --git a/blocks/myprogress/foundations-quiz-review.php b/blocks/myprogress/foundations-quiz-review.php
index 4b5de8b3..4d938e08 100644
--- a/blocks/myprogress/foundations-quiz-review.php
+++ b/blocks/myprogress/foundations-quiz-review.php
@@ -68,8 +68,15 @@ function block_myprogress_foundations_quiz_provenance(array $item): array {
 }

 /** Locate a saved draft or approved question even when its editable source label has changed. */
-function block_myprogress_foundations_quiz_linked(array $item, array $saved, array $bysource, array $byquizid): ?array {
+function block_myprogress_foundations_quiz_linked(
+    array $item, array $saved, array $bysource, array $byquizid, ?array $mockorigins = null
+): ?array {
     $origin = block_myprogress_foundations_quiz_provenance($item);
+    $mock = array_intersect_key($mockorigins ?? block_myprogress_foundations_mock_origins($saved),
+        block_myprogress_foundations_question_identities($origin));
+    if ($mock) {
+        return reset($mock);
+    }
     return $byquizid[$origin['quizSourceId']] ?? $saved[$origin['questionId']] ?? $bysource[$origin['source']] ?? null;
 }

diff --git a/blocks/myprogress/foundations-quiz-source.php b/blocks/myprogress/foundations-quiz-source.php
index 7221e1bd..4ebb628f 100644
--- a/blocks/myprogress/foundations-quiz-source.php
+++ b/blocks/myprogress/foundations-quiz-source.php
@@ -206,6 +206,7 @@ function block_myprogress_foundations_pick_quiz_source(
     $seen = array_fill_keys(array_merge($reviewed, array_column($reserved, 'quizFingerprint'),
         array_column($trash, 'quizFingerprint')), true);
     $usedsources = array_flip(array_column($saved + $candidates, 'source'));
+    $mockorigins = block_myprogress_foundations_mock_origins($saved);
     $best = null;
     $bestrank = null;
     foreach ($groups as $group) {
@@ -240,7 +241,12 @@ function block_myprogress_foundations_pick_quiz_source(
             $fingerprint = block_myprogress_foundations_quiz_fingerprint([$stem, $options, $key]);
             $id = 'FOM-' . substr(hash('sha256', "Foundations Quiz:$fingerprint"), 0, 24);
             $source = 'Foundations Quiz · ' . $group['name'] . ' · #' . ($index + 1);
-            if (isset($seen[$fingerprint]) || isset($trash[$id]) || isset($saved[$id]) || isset($candidates[$id]) || isset($usedsources[$source])) {
+            $sourceid = 'FQ-' . substr(hash('sha256', json_encode([
+                'single_choice', $group['name'], $index + 1, $fingerprint,
+            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)), 0, 24);
+            if (isset($seen[$fingerprint]) || isset($trash[$id]) || isset($saved[$id]) || isset($candidates[$id]) || isset($usedsources[$source])
+                    || isset($mockorigins['quizSourceId:' . $sourceid]) || isset($mockorigins['quizFingerprint:' . $fingerprint])
+                    || isset($mockorigins['source:' . $source]) || isset($mockorigins['id:' . $id])) {
                 continue;
             }
             $bucket = $method ?: $meta['outlineArea'];
PATCH

if patch -d "$temp/moodle" -p1 --batch --forward --dry-run < "$temp/reserve-sources.patch" > "$temp/patch.log" 2>&1; then
    patch -d "$temp/moodle" -p1 --batch --forward < "$temp/reserve-sources.patch" > "$temp/patch.log" 2>&1
elif patch -d "$temp/moodle" -p1 --batch --reverse --dry-run < "$temp/reserve-sources.patch" > "$temp/patch.log" 2>&1; then
    printf '%s\n' 'La protección de las preguntas de Mock ya está instalada.'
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
printf '%s\n' 'Actualización instalada. Las preguntas exclusivas de Mock quedan fuera de las candidatas para exámenes.'
