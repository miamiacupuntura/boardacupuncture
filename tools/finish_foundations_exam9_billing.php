<?php
/** Reserve the verified duplicate billing question and stage one replacement for review. */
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
    $surplusid = 'FOM-032211a2f438c0c65c78e723';
    $keepid = 'FOM-f1e2b2793d350630425fe96e';
    $factory = \core\lock\lock_config::get_lock_factory('block_myprogress_foundations_exam');
    $lock = $factory->get_lock('exam-1', 10);
    if (!$lock) {
        throw new RuntimeException('El banco está ocupado.');
    }
    try {
        if (is_file("$directory/exam-9.json")) {
            echo "Examen 9 ya publicado.\n";
            exit;
        }
        $revisions = [];
        $saved = block_myprogress_foundations_read_drafts($directory, $revisions);
        $candidates = [];
        $catalogue = json_decode(require "$root/blocks/myprogress/foundations-exam-candidates.php", true, 32, JSON_THROW_ON_ERROR);
        foreach (block_myprogress_foundations_clinical_catalogue($directory) as $case) {
            array_push($catalogue, ...array_values($case['questions']));
        }
        foreach ($catalogue as $item) {
            $draft = block_myprogress_foundations_import_draft($item);
            $candidates[$draft['questionId']] = $draft;
        }
        if (block_myprogress_foundations_exam_is_complete($saved, 9, $candidates)) {
            echo "Examen 9 cumple los cupos y el límite de facturación. Actualiza el inventario para publicarlo.\n";
            exit;
        }
        $current = block_myprogress_foundations_exam_questions($saved, 9);
        $billing = array_filter($current, static fn(array $q): bool => ($q['category'] ?? '') === 'billingcoding');
        $counts = block_myprogress_foundations_exam_counts($saved, 9);
        $methods = array_count_values(array_map(static fn(array $q): string =>
            block_myprogress_foundations_assessment_method($q, $candidates), $current));
        $known = array_intersect_key($methods, block_myprogress_foundations_assessment_targets());
        $summary = sprintf('Evaluación %d/28, diferenciación %d/38, planificación %d/34, facturación %d/1',
            $counts['assessment'], $counts['differentiation'], $counts['planning'], count($billing));
        $moved = count($current) === 100 && count($billing) === 2 && isset($billing[$keepid], $billing[$surplusid]);
        $open = count($current) === 99 && count($billing) <= BLOCK_MYPROGRESS_FOUNDATIONS_BILLING_LIMIT;
        if ((!$moved && !$open)
                || $counts['assessment'] !== 28 || $counts['differentiation'] !== 38
                || $known != block_myprogress_foundations_assessment_targets()) {
            throw new RuntimeException("$summary. La situación no coincide con el excedente conocido.");
        }

        $prospective = $saved;
        if ($moved) {
            $question = $billing[$surplusid];
            $question['status'] = 'draft';
            $question['updated'] = time();
            unset($question['examNumber'], $question['published'], $question['publishedBy'],
                $question['reservedExam'], $question['reviewExam']);
            $prospective[$surplusid] = $question;
        }
        if (count(block_myprogress_foundations_exam_questions($prospective, 9)) !== 99) {
            throw new RuntimeException("$summary. El ajuste esperado debe dejar 99 preguntas aprobadas.");
        }
        $batchfile = "$CFG->dataroot/foundations-exam-9-prepared-final-batch.json";
        if (!is_readable($batchfile)) {
            throw new RuntimeException('No se puede leer la tanda final del Examen 9.');
        }
        $batch = json_decode(file_get_contents($batchfile), true, 32, JSON_THROW_ON_ERROR);
        $prepared = [];
        $replacement = null;
        $alreadyassigned = false;
        foreach ($batch as $item) {
            $candidate = block_myprogress_foundations_import_draft($item);
            $id = $candidate['questionId'];
            if (isset($prospective[$id])) {
                $candidate = $prospective[$id];
            } elseif (is_file("$directory/$id.json")) {
                continue;
            }
            if (preg_match('/\AFQ-[a-f0-9]{24}\z/', $item['sourceReference'] ?? '')) {
                $candidate['copiedFromQuizSourceId'] = $item['sourceReference'];
            }
            if (preg_match('/\A[a-f0-9]{64}\z/', $item['sourceFingerprint'] ?? '')) {
                $candidate['copiedFromQuizFingerprint'] = $item['sourceFingerprint'];
            }
            $target = $candidate['reservedExam'] ?? $candidate['reviewExam'] ?? null;
            if (($candidate['status'] ?? '') !== 'draft' || !empty($candidate['mockOnly']) || ($target !== null && $target !== 9)) {
                continue;
            }
            block_myprogress_foundations_require_mock_feedback(block_myprogress_foundations_validate_draft($candidate));
            if ($target === 9) {
                $replacement = $candidate;
                $alreadyassigned = true;
                break;
            }
            $prepared[$id] = $candidate;
        }
        if ($replacement === null) {
            [, , $shortlist, , , $assigned] = block_myprogress_foundations_later_shortlist(
                $directory, 9, $prospective, $candidates, block_myprogress_foundations_exam_topics(),
                block_myprogress_foundations_outline_areas('en'), 'domain:planning', $prepared
            );
            $replacement = $assigned['planning'][0] ?? $shortlist['planning'][0]['question'] ?? null;
            $alreadyassigned = isset($assigned['planning'][0]);
        }
        if ($replacement === null) {
            throw new RuntimeException('No se encontró un reemplazo disponible en la tanda final. No se cambió el inventario.');
        }
        $replacementid = $replacement['questionId'];
        $verify = $prospective;
        $verify[$replacementid] = ['status' => 'published', 'examNumber' => 9] + $replacement;
        if (!block_myprogress_foundations_exam_is_complete($verify, 9, $candidates)) {
            throw new RuntimeException('El reemplazo no cierra el inventario. No se cambió el examen.');
        }

        if (!$alreadyassigned) {
            $replacement['reviewExam'] = 9;
            $replacement['updated'] = time();
            block_myprogress_foundations_write_draft($directory, $replacementid, $replacement, $revisions[$replacementid] ?? '');
        }
        if ($moved) {
            block_myprogress_foundations_write_draft($directory, $surplusid, $prospective[$surplusid], $revisions[$surplusid]);
        }
        echo ($moved ? '97010 trasladada a reserva. ' : '')
            . 'Examen 9: 99 aprobadas. Reemplazo para revisar: ' . $replacement['topic'] . PHP_EOL;
    } finally {
        $lock->release();
    }
} catch (Throwable $failure) {
    file_put_contents('php://stderr', 'Examen 9 · ' . $failure->getMessage() . PHP_EOL);
    exit(1);
}
