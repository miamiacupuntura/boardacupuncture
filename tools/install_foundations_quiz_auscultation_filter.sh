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
index 28f4e2e2..034eab27 100644
--- a/blocks/myprogress/foundations-quiz-browser.php
+++ b/blocks/myprogress/foundations-quiz-browser.php
@@ -23,7 +23,7 @@ $quizinventorytopics = [
     ),
     $copy('Domain I · Assessment methods', 'Dominio I · Métodos de evaluación') => [
         'method:observation' => $methods['observation'],
-        'method:listening' => $methods['listening'],
+        'method:listening' => $copy('Auscultation', 'Auscultación'),
         'method:inquiry' => $methods['inquiry'],
         'method:palpation' => $methods['palpation'],
         'method:bodypalpation' => $copy('Body palpation', 'Palpación corporal'),
@@ -160,10 +160,16 @@ try {
             $quizitems[$position]['browserClassification'] = $classification;
             $quizitems[$position]['browserMethod'] = $method;
             $quizitems[$position]['browserSlot'] = $slot;
+            $questiontext = ($question['original']['prompt'] ?? '') . ' ' . ($question['formattedEnglish']['context'] ?? '');
+            $olfactory = preg_match('/\b(?:odou?rs?|smells?|smelling|scents?|olfaction|olfato|olfacción|olores?)\b/iu', $questiontext);
+            $auditory = preg_match('/\b(?:listen(?:ing)?|sounds?|voices?|cough(?:t|ing)?|noises?|belch(?:ing)?|hiccups?|sigh(?:ing)?'
+                . '|borborygmi|pitch|voz|tos|hipo|ruidos?|sonidos?)\b/iu', $questiontext);
+            $auscultation = $method === 'listening' && (!$olfactory || $auditory);
+            $quizitems[$position]['browserAuscultation'] = $auscultation;

             $billingfull = ($classification['category'] ?? '') === 'billingcoding'
                 && $topiccounts['billingcoding']['published'] >= BLOCK_MYPROGRESS_FOUNDATIONS_BILLING_LIMIT;
-            if (isset($quizgaps[$slot]) && !$billingfull) {
+            if (isset($quizgaps[$slot]) && !$billingfull && ($slot !== 'listening' || $auscultation)) {
                 $quizopenmatches[$slot] = ($quizopenmatches[$slot] ?? 0) + 1;
             }
         }
@@ -187,6 +193,7 @@ try {
                 $method = $question['browserMethod'];
                 if ($quiztopicgroup === 'method') {
                     $matchesmethod = match ($quiztopicvalue) {
+                        'listening' => $question['browserAuscultation'],
                         'palpation' => in_array($method, ['palpation', 'pulse'], true),
                         'bodypalpation' => $method === 'palpation',
                         default => $method === $quiztopicvalue,
@@ -444,7 +451,7 @@ try {
                     ?>
                     <a href="<?php echo $sloturl->out(); ?>"<?php
                         echo $quizquery === '' && $quiztopic === $slottopic ? ' aria-current="page"' : ''; ?>><?php
-                        echo s(($methods[$slot] ?? $domains[$slot]) . $copy(
+                        echo s(($slot === 'listening' ? $copy('Auscultation', 'Auscultación') : ($methods[$slot] ?? $domains[$slot])) . $copy(
                             " · $gap open · $matches candidates", " · $gap cupos · $matches candidatas")); ?></a>
                 <?php endforeach; ?>
             </nav>
PATCH

if patch -d "$temp/moodle" -p1 --batch --forward --dry-run < "$temp/reserve-sources.patch" > "$temp/patch.log" 2>&1; then
    patch -d "$temp/moodle" -p1 --batch --forward < "$temp/reserve-sources.patch" > "$temp/patch.log" 2>&1
elif patch -d "$temp/moodle" -p1 --batch --reverse --dry-run < "$temp/reserve-sources.patch" > "$temp/patch.log" 2>&1; then
    printf '%s\n' 'El filtro de Auscultación ya está actualizado.'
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
printf '%s\n' 'Filtro actualizado. En el Quiz / SCORM elige Auscultación (Auscultation).'
