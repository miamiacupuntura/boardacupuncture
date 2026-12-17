<?php
/** Report why the prepared Exam 7 batch can or cannot be loaded. */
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
    $path = "$CFG->dataroot/foundations-exam-7-prepared-batch.json";
    if (!is_readable($path)) {
        throw new RuntimeException('Moodle no puede leer el lote privado.');
    }
    if (is_file("$directory/exam-7.json")) {
        throw new RuntimeException('El Examen 7 ya se publicó.');
    }
    $items = json_decode(file_get_contents($path), true, 32, JSON_THROW_ON_ERROR);
    if (!is_array($items) || !array_is_list($items) || count($items) !== 10) {
        throw new RuntimeException('El lote debe contener diez preguntas.');
    }
    $saved = block_myprogress_foundations_read_drafts($directory);
    $trash = block_myprogress_foundations_trash($directory);
    $candidates = [];
    $seed = json_decode(require "$root/blocks/myprogress/foundations-exam-candidates.php", true, 32, JSON_THROW_ON_ERROR);
    foreach (block_myprogress_foundations_clinical_catalogue($directory) as $case) {
        array_push($seed, ...array_values($case['questions']));
    }
    foreach ($seed as $item) {
        $candidate = block_myprogress_foundations_import_draft($item);
        if (!isset($trash[$candidate['questionId']])) {
            $candidates[$candidate['questionId']] = $candidate;
        }
    }
    $prepared = [];
    $results = ['ya en Examen 7' => 0, 'en papelera' => 0, 'en otro examen o en Mock' => 0,
        'registro ilegible' => 0, 'feedback inválido' => 0];
    foreach ($items as $item) {
        $question = block_myprogress_foundations_import_draft($item);
        $id = $question['questionId'];
        if (isset($trash[$id])) {
            $results['en papelera']++;
            continue;
        }
        if (isset($saved[$id])) {
            $question = $saved[$id];
            $target = block_myprogress_foundations_published_exam_number($question)
                ?? $question['reservedExam'] ?? $question['reviewExam'] ?? null;
            if ($target === 7) {
                $results['ya en Examen 7']++;
                continue;
            }
            if (isset($target) || $question['status'] !== 'draft') {
                $results['en otro examen o en Mock']++;
                continue;
            }
        } elseif (is_file("$directory/$id.json")) {
            $results['registro ilegible']++;
            continue;
        }
        try {
            block_myprogress_foundations_require_mock_feedback(block_myprogress_foundations_validate_draft($question));
        } catch (InvalidArgumentException $failure) {
            $results['feedback inválido']++;
            continue;
        }
        if (preg_match('/\AFQ-[a-f0-9]{24}\z/', $item['sourceReference'] ?? '')) {
            $question['copiedFromQuizSourceId'] = $item['sourceReference'];
        }
        $prepared[$id] = $question;
    }
    $topics = block_myprogress_foundations_exam_topics();
    $areas = block_myprogress_foundations_outline_areas('en');
    [$gaps, , $shortlist, , $pool] = block_myprogress_foundations_later_shortlist(
        $directory, 7, $saved, $candidates, $topics, $areas, '', $prepared
    );
    $available = array_sum(array_map('count', $shortlist));
    $results['repetidos o sin cupo para su categoría'] = count($prepared) - $available;
    $details = ["$available listos para cargar"];
    foreach ($results as $state => $count) {
        if ($count > 0) {
            $details[] = "$count $state";
        }
    }
    if ($available > 0 && !is_writable($directory)) {
        $details[] = 'Moodle no puede escribir en el banco de borradores';
    }
    echo 'Diagnóstico Examen 7 · ' . implode(' · ', $details) . PHP_EOL;
} catch (Throwable $failure) {
    fwrite(STDERR, 'Diagnóstico Examen 7 · ' . $failure->getMessage() . PHP_EOL);
    exit(1);
}
