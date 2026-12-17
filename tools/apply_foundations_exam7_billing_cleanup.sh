#!/usr/bin/env bash
set -euo pipefail
umask 077
if (( EUID != 0 )); then
    printf '%s\n' 'Abre la terminal del servidor de Moodle como root.' >&2
    exit 1
fi
moodle_user=${MOODLE_WEB_USER:-www-data}
installer=$(mktemp)
trap 'rm -f -- "$installer"' EXIT
curl -fsSL --retry 2 'https://raw.githubusercontent.com/miamiacupuntura/boardacupuncture/bb8ae0d39c99259ed51c303147d658b20eb88a80/tools/install_foundations_exam7_billing_replacements.sh' -o "$installer"
bash "$installer" "${1-}" > /dev/null
runuser -u "$moodle_user" -- php <<'PHP'
<?php
/** Move the verified billing surplus to reserve and assign the five reviewed replacements as drafts. */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
define('CLI_SCRIPT', true);
try {
    $root = getcwd();
    require "$root/config.php";
    require_once "$root/blocks/myprogress/foundations-question-drafts.php";
    require_once "$root/blocks/myprogress/foundations-clinical-lib.php";

    $directory = "$CFG->dataroot/foundations-question-drafts";
    $batchpath = "$CFG->dataroot/foundations-exam-7-prepared-replacement-batch.json";
    $keep = 'FOM-943efeb9740e5177f1fc3cda';
    $surplus = ['FOM-00b32991b10afc3d23e149c9', 'FOM-022af146d92c8e4d162794f3',
        'FOM-2fc359cbf037dfc63a2b7603', 'FOM-502c4f31d4cfb4bea4db5bb1', 'FOM-c1152e979874745f358653fc'];
    $batch = json_decode((string)file_get_contents($batchpath), true, 32, JSON_THROW_ON_ERROR);
    if (!is_array($batch) || !array_is_list($batch) || count($batch) !== count($surplus)) {
        throw new RuntimeException('No se encontró la tanda privada de cinco reemplazos.');
    }
    $prepared = [];
    foreach ($batch as $raw) {
        $item = block_myprogress_foundations_import_draft($raw);
        block_myprogress_foundations_require_mock_feedback($item);
        if ($item['domain'] !== 'planning' || $item['category'] === 'billingcoding' || isset($prepared[$item['questionId']])) {
            throw new RuntimeException('Los cinco reemplazos deben ser distintos y de planificación.');
        }
        $prepared[$item['questionId']] = $item;
    }

    $candidates = [];
    $catalogue = json_decode(require "$root/blocks/myprogress/foundations-exam-candidates.php", true, 32, JSON_THROW_ON_ERROR);
    foreach (block_myprogress_foundations_clinical_catalogue($directory) as $case) {
        array_push($catalogue, ...array_values($case['questions']));
    }
    foreach ($catalogue as $raw) {
        $item = block_myprogress_foundations_import_draft($raw);
        $candidates[$item['questionId']] = $item;
    }

    $factory = \core\lock\lock_config::get_lock_factory('block_myprogress_foundations_exam');
    $lock = $factory->get_lock('exam-1', 10);
    if (!$lock) {
        throw new RuntimeException('El banco está ocupado. Puedes repetir la operación.');
    }

    $moved = 0;
    $added = 0;
    try {
        if (is_file("$directory/exam-7.json")) {
            throw new RuntimeException('El examen ya fue publicado. Se conservará esa versión.');
        }
        $revisions = [];
        $saved = block_myprogress_foundations_read_drafts($directory, $revisions);
        $current = block_myprogress_foundations_exam_questions($saved, 7);
        $billing = array_filter($current, static fn(array $q): bool => $q['category'] === 'billingcoding');
        if (!isset($billing[$keep]) || array_diff(array_keys($billing), [$keep, ...$surplus])) {
            throw new RuntimeException('La facturación aprobada cambió. Revisa el inventario antes de mover preguntas.');
        }
        $move = [];
        foreach ($surplus as $id) {
            $question = $saved[$id] ?? [];
            if (isset($billing[$id])) {
                unset($question['examNumber'], $question['published'], $question['publishedBy'],
                    $question['reviewExam'], $question['reservedExam']);
                $question['status'] = 'draft';
                $move[$id] = $question;
            } elseif (($question['status'] ?? '') !== 'draft' || ($question['category'] ?? '') !== 'billingcoding'
                    || isset($question['reviewExam']) || isset($question['reservedExam'])) {
                throw new RuntimeException('Una de las cinco preguntas excedentes no está en el Examen 7 ni en reserva.');
            }
        }

        $prospective = array_replace($saved, $move);
        $toassign = [];
        $review = [];
        $approvedElsewhere = block_myprogress_foundations_practice_questions($directory);
        foreach ($prepared as $id => $new) {
            $question = $saved[$id] ?? $new;
            $target = $question['reviewExam'] ?? $question['reservedExam'] ?? null;
            if ($question['status'] !== 'draft' || ($target !== null && $target !== 7)
                    || ($question['en']['prompt'] ?? '') !== $new['en']['prompt']
                    || ($question['es']['prompt'] ?? '') !== $new['es']['prompt']
                    || isset($approvedElsewhere[$id]) || (!isset($saved[$id]) && is_file("$directory/$id.json"))) {
                throw new RuntimeException('Un reemplazo ya se publicó, cambió o está asignado a otro examen.');
            }
            block_myprogress_foundations_require_mock_feedback(block_myprogress_foundations_validate_draft($question));
            $question['reviewExam'] = 7;
            unset($question['reservedExam']);
            $review[$id] = $question;
            if ($target !== 7 || isset($saved[$id]['reservedExam'])) {
                $toassign[$id] = $question;
            }
        }
        [, , $shortlist] = block_myprogress_foundations_later_shortlist(
            $directory, 7, $prospective, $candidates, block_myprogress_foundations_exam_topics(),
            block_myprogress_foundations_outline_areas('en'), '', $toassign
        );
        $eligible = [];
        foreach ($shortlist as $rows) {
            foreach ($rows as $row) {
                $eligible[$row['question']['questionId']] = true;
            }
        }
        if (array_diff_key($toassign, $eligible)) {
            throw new RuntimeException('Algún reemplazo coincide con una pregunta existente o no cabe en su categoría.');
        }
        $completed = $prospective;
        foreach ($review as $id => $question) {
            $question['status'] = 'published';
            $question['examNumber'] = 7;
            $completed[$id] = $question;
        }
        if (!block_myprogress_foundations_exam_is_complete($completed, 7, $candidates)) {
            throw new RuntimeException('El inventario cambió. Esta tanda ya no completa todos los cupos exactos.');
        }

        if ($move) {
            umask(0077);
            $backup = "$CFG->dataroot/.exam7-billing-before-reserve-" . bin2hex(random_bytes(8)) . '.json';
            $json = json_encode(array_intersect_key($saved, $move), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
            if (file_put_contents($backup, $json, LOCK_EX) !== strlen($json)) {
                throw new RuntimeException('No se pudo respaldar la facturación excedente.');
            }
        }
        foreach ($move as $id => $question) {
            $question['updated'] = time();
            block_myprogress_foundations_write_draft($directory, $id, $question, $revisions[$id]);
            $moved++;
        }
        foreach ($toassign as $id => $question) {
            $question['updated'] = time();
            block_myprogress_foundations_write_draft($directory, $id, $question, $revisions[$id] ?? '');
            $added++;
        }
        printf("Examen 7 · %d movidas a reserva · %d borradores nuevos · 95 aprobadas y 5 reemplazos en revisión\n", $moved, $added);
    } finally {
        $lock->release();
    }
} catch (Throwable $failure) {
    fwrite(STDERR, 'Examen 7 · ' . $failure->getMessage() . PHP_EOL);
    exit(1);
}
PHP
