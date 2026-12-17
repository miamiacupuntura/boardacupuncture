<?php
/** Restore the prepared Exam 7 batch to review without changing other questions. */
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
    $batch = json_decode((string)file_get_contents("$CFG->dataroot/foundations-exam-7-prepared-batch.json"),
        true, 32, JSON_THROW_ON_ERROR);
    if (!is_array($batch) || !array_is_list($batch) || count($batch) !== BLOCK_MYPROGRESS_FOUNDATIONS_REVIEW_BATCH_SIZE) {
        throw new RuntimeException('El lote privado debe contener diez preguntas.');
    }
    $prepared = [];
    foreach ($batch as $item) {
        $draft = block_myprogress_foundations_import_draft($item);
        $prepared[$draft['questionId']] = $draft;
    }
    if (count($prepared) !== count($batch)) {
        throw new RuntimeException('El lote tiene identificadores duplicados.');
    }
    $factory = \core\lock\lock_config::get_lock_factory('block_myprogress_foundations_exam');
    $lock = $factory->get_lock('exam-1', 10);
    if (!$lock) {
        throw new RuntimeException('El banco está ocupado.');
    }
    try {
        if (is_file("$directory/exam-7.json")) {
            throw new RuntimeException('El examen completo ya se publicó. No se cambió nada.');
        }
        $revisions = [];
        $saved = block_myprogress_foundations_read_drafts($directory, $revisions);
        $restore = [];
        foreach ($prepared as $id => $draft) {
            $current = $saved[$id] ?? [];
            if (($current['status'] ?? '') === 'draft' && ($current['reviewExam'] ?? null) === 7) {
                continue;
            }
            if (block_myprogress_foundations_published_exam_number($current) !== 7
                    || ($current['en']['prompt'] ?? '') !== $draft['en']['prompt']
                    || ($current['es']['prompt'] ?? '') !== $draft['es']['prompt']) {
                throw new RuntimeException('No coinciden los diez registros de la tanda con los del Examen 7. No se cambió nada.');
            }
            $restore[$id] = $current;
        }
        if ($restore) {
            umask(0077);
            $backup = "$CFG->dataroot/.exam7-before-review-" . bin2hex(random_bytes(8)) . '.json';
            $json = json_encode($restore, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            if (file_put_contents($backup, $json, LOCK_EX) !== strlen($json)) {
                throw new RuntimeException('No se pudo respaldar la tanda.');
            }
        }
        foreach ($restore as $id => $question) {
            unset($question['examNumber'], $question['published'], $question['publishedBy'], $question['reservedExam']);
            $question['status'] = 'draft';
            $question['reviewExam'] = 7;
            $question['updated'] = time();
            block_myprogress_foundations_write_draft($directory, $id, $question, $revisions[$id]);
        }
        printf("Examen 7 · %d devueltos a revisión · 10 preguntas de la tanda como borradores\n", count($restore));
    } finally {
        $lock->release();
    }
} catch (Throwable $failure) {
    fwrite(STDERR, 'Examen 7 · ' . $failure->getMessage() . PHP_EOL);
    exit(1);
}
