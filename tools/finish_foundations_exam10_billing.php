<?php
/** Reserve the known surplus billing item and leave one eligible Exam 10 replacement for review. */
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
    $exam = 10;
    $surplusid = 'FOM-0ba2e6d2957702702dc175a7';
    $keepid = 'FOM-ff5f5179ad8bf72cf3aea039';
    $lock = \core\lock\lock_config::get_lock_factory('block_myprogress_foundations_exam')->get_lock('exam-1', 10);
    if (!$lock) {
        throw new RuntimeException('El banco está ocupado.');
    }

    try {
        if (is_file("$directory/exam-$exam.json")) {
            echo "Examen 10 ya publicado.\n";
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
        if (block_myprogress_foundations_exam_is_complete($saved, $exam, $candidates)) {
            echo "Examen 10 listo para publicar. Actualiza el inventario.\n";
            exit;
        }

        $approved = block_myprogress_foundations_exam_questions($saved, $exam);
        $billing = array_filter($approved, static fn(array $q): bool => ($q['category'] ?? '') === 'billingcoding');
        $move = count($approved) === 100 && count($billing) === 2 && isset($billing[$surplusid], $billing[$keepid]);
        if (!$move && (count($approved) !== 99 || count($billing) > 1)) {
            throw new RuntimeException('El inventario actual no coincide con el excedente esperado. Revisa el inventario del examen.');
        }
        if ($move) {
            $surplus = $billing[$surplusid];
            $surplus['status'] = 'draft';
            $surplus['updated'] = time();
            unset($surplus['examNumber'], $surplus['published'], $surplus['publishedBy'], $surplus['reservedExam'], $surplus['reviewExam']);
            $saved[$surplusid] = $surplus;
        }

        $key = $argv[1] ?? '';
        if (!preg_match('/\A[a-f0-9]{64}\z/', $key)) {
            throw new InvalidArgumentException('Falta la clave del reemplazo.');
        }
        $payload = base64_decode(<<<'PAYLOAD'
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
PAYLOAD, true);
        $json = openssl_decrypt(substr($payload, 28), 'aes-256-gcm', hex2bin($key), OPENSSL_RAW_DATA,
            substr($payload, 0, 12), substr($payload, 12, 16), 'Foundations Exam 10 billing replacement');
        if ($json === false) {
            throw new InvalidArgumentException('La clave del reemplazo no coincide.');
        }
        $question = block_myprogress_foundations_import_draft(json_decode($json, true, 32, JSON_THROW_ON_ERROR));
        $id = $question['questionId'];
        if (isset($saved[$id]) && ($saved[$id]['reviewExam'] ?? null) === $exam && ($saved[$id]['status'] ?? '') === 'draft') {
            $question = $saved[$id];
        }
        $topics = block_myprogress_foundations_exam_topics();
        $areas = block_myprogress_foundations_outline_areas('en');
        $prepared = isset($saved[$id]) ? [] : [$id => $question];
        [, , , , $pool, $assigned] = block_myprogress_foundations_later_shortlist(
            $directory, $exam, $saved, $candidates, $topics, $areas, 'domain:planning', $prepared
        );

        $replacement = null;
        $options = array_merge(array_column($pool['planning'] ?? [], 'question'), $assigned['planning'] ?? []);
        usort($options, static fn(array $left, array $right): int =>
            ($right['questionId'] === $id) <=> ($left['questionId'] === $id));
        foreach ($options as $option) {
            if (($option['category'] ?? '') === 'billingcoding' || !empty($option['mockOnly'])) {
                continue;
            }
            try {
                block_myprogress_foundations_require_mock_feedback(block_myprogress_foundations_validate_draft($option));
            } catch (InvalidArgumentException $invalid) {
                continue;
            }
            $verify = $saved;
            $verify[$option['questionId']] = ['status' => 'published', 'examNumber' => $exam] + $option;
            if (block_myprogress_foundations_exam_is_complete($verify, $exam, $candidates)) {
                $replacement = $option;
                break;
            }
        }
        if ($replacement === null) {
            throw new RuntimeException('No se encontró un reemplazo que complete los cupos sin duplicar preguntas.');
        }

        $id = $replacement['questionId'];
        if (($replacement['reservedExam'] ?? $replacement['reviewExam'] ?? null) !== $exam) {
            $replacement['reviewExam'] = $exam;
            $replacement['updated'] = time();
            block_myprogress_foundations_write_draft($directory, $id, $replacement, $revisions[$id] ?? '');
        }
        if ($move) {
            block_myprogress_foundations_write_draft($directory, $surplusid, $saved[$surplusid], $revisions[$surplusid]);
            echo "Pregunta de facturación 97011 trasladada a reserva.\n";
        }
        echo 'Examen 10: 99 aprobadas. Reemplazo para revisar: ' . $replacement['topic'] . PHP_EOL;
    } finally {
        $lock->release();
    }
} catch (Throwable $failure) {
    file_put_contents('php://stderr', 'Examen 10 · ' . $failure->getMessage() . PHP_EOL);
    exit(1);
}
