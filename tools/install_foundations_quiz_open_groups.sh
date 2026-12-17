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
plugin_files=(foundations-quiz-browser.php)
mkdir -p "$temp/moodle/blocks/myprogress"
for name in "${plugin_files[@]}"; do
    cp -- "blocks/myprogress/$name" "$temp/moodle/blocks/myprogress/$name"
done
cat > "$temp/reserve-sources.patch" <<'PATCH'
diff --git a/blocks/myprogress/foundations-quiz-browser.php b/blocks/myprogress/foundations-quiz-browser.php
index 1b71f796..28f4e2e2 100644
--- a/blocks/myprogress/foundations-quiz-browser.php
+++ b/blocks/myprogress/foundations-quiz-browser.php
@@ -105,7 +105,7 @@ try {
         $quizrankbyslot = $quizcoverage === 'mixed' && !$quizreserveonly
             && ($quizavailable || $quizall) && $quiztopic === '';
         $quizgaps = [];
-        if (($quizavailable || $quizrankbyslot) && !$exampublished) {
+        if (!$quizpublishedonly && !$exampublished) {
             if ($counts['assessment'] < $quotas['assessment']) {
                 foreach ($methodtargets as $method => $target) {
                     $gap = $target - $methodcounts[$method]['published'];
@@ -150,14 +150,30 @@ try {
                 $question['status'] === 'draft' && ($question['reservedExam'] ?? $question['reviewExam'] ?? null) === $examnumber);
             $quizcoveragecounts = array_count_values(array_map($quizgroup, $quizcoveredquestions));
         }
+        $quizopenmatches = [];
+        foreach ($quizitems as $position => $question) {
+            $classification = $question['linkedQuestion'] ?? $question['reviewedVersion']
+                ?? block_myprogress_foundations_quiz_browse_metadata($question);
+            $domain = $classification['domain'] ?? '';
+            $method = $domain === 'assessment' ? $assessmentbucket($classification) : '';
+            $slot = $domain === 'assessment' ? ($method === 'pulse' ? 'palpation' : $method) : $domain;
+            $quizitems[$position]['browserClassification'] = $classification;
+            $quizitems[$position]['browserMethod'] = $method;
+            $quizitems[$position]['browserSlot'] = $slot;
+
+            $billingfull = ($classification['category'] ?? '') === 'billingcoding'
+                && $topiccounts['billingcoding']['published'] >= BLOCK_MYPROGRESS_FOUNDATIONS_BILLING_LIMIT;
+            if (isset($quizgaps[$slot]) && !$billingfull) {
+                $quizopenmatches[$slot] = ($quizopenmatches[$slot] ?? 0) + 1;
+            }
+        }
         $quizmatches = array_filter($quizitems, static function (array $question, int $position) use (
-            $quiztopic, $quiztopicgroup, $quiztopicvalue, $quizneedle, $assessmentbucket, $quizavailable, $quizgaps,
+            $quiztopic, $quiztopicgroup, $quiztopicvalue, $quizneedle, $quizavailable, $quizgaps,
             $quizcoverage, $quizgroup, $quizcoveragecounts, $quizexcludedgroups, $quizclassifiedfilter, $outlinearea,
             $quizrankbyslot, $editorialtopics, $topiccounts, &$quizslots, &$quizeditorialmatches, &$quizmethods, &$quizgroups
         ): bool {
             if ($quizavailable || $quizcoverage !== '' || $quizclassifiedfilter) {
-                $classification = $question['linkedQuestion'] ?? $question['reviewedVersion']
-                    ?? block_myprogress_foundations_quiz_browse_metadata($question);
+                $classification = $question['browserClassification'];
                 $domain = $classification['domain'] ?? '';
                 if ($quiztopicgroup === 'domain' && $domain !== $quiztopicvalue) {
                     return false;
@@ -168,7 +184,7 @@ try {
                 if ($quiztopicgroup === 'topic' && ($classification['category'] ?? '') !== $quiztopicvalue) {
                     return false;
                 }
-                $method = $domain === 'assessment' ? $assessmentbucket($classification) : '';
+                $method = $question['browserMethod'];
                 if ($quiztopicgroup === 'method') {
                     $matchesmethod = match ($quiztopicvalue) {
                         'palpation' => in_array($method, ['palpation', 'pulse'], true),
@@ -179,7 +195,7 @@ try {
                         return false;
                     }
                 }
-                $slot = $domain === 'assessment' ? ($method === 'pulse' ? 'palpation' : $method) : $domain;
+                $slot = $question['browserSlot'];
                 if ($quizavailable && (!isset($quizgaps[$slot])
                         || (($classification['category'] ?? '') === 'billingcoding'
                             && $topiccounts['billingcoding']['published'] >= BLOCK_MYPROGRESS_FOUNDATIONS_BILLING_LIMIT))) {
@@ -225,10 +241,9 @@ try {
             $quizmatches = array_filter($quizmatches, static fn(array $question): bool => $question['type'] === $quiztype);
         }
         if ($quizassessmentsearch) {
-            $quizgaps = array_intersect_key($quizgaps, $methodtargets);
-            $quizmethodtotals = array_count_values(array_intersect_key($quizmethods, $quizmatches));
-            $quizmethodtotals['palpation'] = ($quizmethodtotals['palpation'] ?? 0) + ($quizmethodtotals['pulse'] ?? 0);
-            $quizmatches = block_myprogress_foundations_order_quiz_assessment($quizmatches, $quizmethods, $quizgaps);
+            $quizmatches = block_myprogress_foundations_order_quiz_assessment(
+                $quizmatches, $quizmethods, array_intersect_key($quizgaps, $methodtargets)
+            );
         }
         if ($quizcoverage !== '') {
             // Give each group one place in each round, ahead of sources without a reliable group.
@@ -416,19 +431,21 @@ try {
                 ));
             }
         ?></h4>
-        <?php if ($quizrankbyslot && $quizgaps): ?>
+        <?php if ($quizgaps): ?>
             <nav class="fom-bank__links mb-3" aria-label="<?php
                 echo s($copy('Open slots and candidates by group', 'Cupos y candidatas por grupo')); ?>">
                 <?php foreach ($quizgaps as $slot => $gap): ?>
                     <?php
-                    $matches = $quizslotmatches[$slot] ?? 0;
+                    $matches = $quizopenmatches[$slot] ?? 0;
+                    $slottopic = isset($methodtargets[$slot]) ? "method:$slot" : "domain:$slot";
                     $sloturl = new moodle_url($quizviewurl, [
-                        'quiztopic' => isset($methodtargets[$slot]) ? "method:$slot" : "domain:$slot",
-                        'quizlimit' => $quizlimit, 'quizavailable' => 1,
-                    ] + $quizfilters, 'foundations-quiz-results');
+                        'quiztopic' => $slottopic, 'quizlimit' => $quizlimit, 'quizavailable' => 1, 'quizcoverage' => 'mixed',
+                    ], 'foundations-quiz-results');
                     ?>
-                    <a href="<?php echo $sloturl->out(); ?>"><?php echo s(($methods[$slot] ?? $domains[$slot]) . $copy(
-                        " · $gap open · $matches candidates", " · $gap cupos · $matches candidatas")); ?></a>
+                    <a href="<?php echo $sloturl->out(); ?>"<?php
+                        echo $quizquery === '' && $quiztopic === $slottopic ? ' aria-current="page"' : ''; ?>><?php
+                        echo s(($methods[$slot] ?? $domains[$slot]) . $copy(
+                            " · $gap open · $matches candidates", " · $gap cupos · $matches candidatas")); ?></a>
                 <?php endforeach; ?>
             </nav>
         <?php endif; ?>
@@ -455,21 +472,6 @@ try {
                 <?php endforeach; ?>
             </nav>
         <?php endif; ?>
-        <?php if ($quizassessmentsearch && $quizgaps): ?>
-            <nav class="fom-bank__links mb-3" aria-label="<?php
-                echo s($copy('Open assessment slots and candidates', 'Cupos y candidatas por método')); ?>">
-                <?php foreach ($quizgaps as $method => $gap): ?>
-                    <?php
-                    $matches = $quizmethodtotals[$method] ?? 0;
-                    $methodurl = new moodle_url($quizviewurl, [
-                        'quiztopic' => 'method:' . $method, 'quizlimit' => $quizlimit, 'quizavailable' => 1,
-                    ] + ($quizall ? ['quizall' => 1] : []) + $quizfilters, 'foundations-quiz-results');
-                    ?>
-                    <a href="<?php echo $methodurl->out(); ?>"><?php echo s($methods[$method] . $copy(
-                        " · $gap open · $matches candidates", " · $gap cupos · $matches candidatas")); ?></a>
-                <?php endforeach; ?>
-            </nav>
-        <?php endif; ?>
         <?php if ($action === 'reviewquizsource' && $error !== ''): ?>
             <p class="alert alert-danger" role="alert"><?php echo s($error); ?></p>
         <?php endif; ?>
PATCH

if patch -d "$temp/moodle" -p1 --batch --forward --dry-run < "$temp/reserve-sources.patch" > "$temp/patch.log" 2>&1; then
    patch -d "$temp/moodle" -p1 --batch --forward < "$temp/reserve-sources.patch" > "$temp/patch.log" 2>&1
elif patch -d "$temp/moodle" -p1 --batch --reverse --dry-run < "$temp/reserve-sources.patch" > "$temp/patch.log" 2>&1; then
    printf '%s\n' 'Los grupos del Quiz / SCORM ya están actualizados.'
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
printf '%s\n' 'Quiz / SCORM actualizado. Abre el banco fuente para ver los cupos agrupados.'
