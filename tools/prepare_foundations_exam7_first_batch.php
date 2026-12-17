<?php
/** Prepare one batch of up to ten review drafts from the live Exam 7 inventory. */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
define('CLI_SCRIPT', true);

$root = $argv[1] ?? '/var/www/html/moodle';
try {
    require "$root/config.php";
    require_once "$root/blocks/myprogress/foundations-question-drafts.php";
    require_once "$root/blocks/myprogress/foundations-clinical-lib.php";
    if (!defined('BLOCK_MYPROGRESS_FOUNDATIONS_REVIEW_BATCH_SIZE')) {
        throw new RuntimeException('Instala primero la actualización «Preparar preguntas en tandas de 10».');
    }

    $number = 7;
    $directory = "$CFG->dataroot/foundations-question-drafts";
    $receiptid = 'exam-7-first-review-batch';
    $receiptpath = "$directory/$receiptid.json";
    $topics = block_myprogress_foundations_exam_topics();
    $areas = block_myprogress_foundations_outline_areas('en');
    $catalogue = json_decode(require "$root/blocks/myprogress/foundations-exam-candidates.php", true, 32, JSON_THROW_ON_ERROR);
    foreach (block_myprogress_foundations_clinical_catalogue($directory) as $case) {
        array_push($catalogue, ...array_values($case['questions']));
    }
    $candidates = [];
    foreach ($catalogue as $question) {
        $draft = block_myprogress_foundations_import_draft($question);
        $candidates[$draft['questionId']] = $draft;
    }

    $lock = \core\lock\lock_config::get_lock_factory('block_myprogress_foundations_exam')->get_lock('exam-1', 10);
    if (!$lock) {
        throw new RuntimeException('El banco está ocupado. Repite el comando en unos segundos.');
    }
    try {
        if (!in_array($number, block_myprogress_foundations_exam_numbers($directory), true)
                || is_file("$directory/exam-$number.json")) {
            throw new DomainException('El Examen 7 debe existir y seguir en preparación.');
        }

        $revisions = [];
        $saved = block_myprogress_foundations_read_drafts($directory, $revisions);
        [, , $shortlist] = block_myprogress_foundations_later_shortlist($directory, $number, $saved, $candidates, $topics, $areas);
        $eligible = [];
        foreach ($shortlist as $rows) {
            foreach ($rows as $row) {
                $eligible[$row['question']['questionId']] = $row;
            }
        }
        $batchsize = BLOCK_MYPROGRESS_FOUNDATIONS_REVIEW_BATCH_SIZE;
        if (is_file($receiptpath)) {
            $plan = json_decode((string)file_get_contents($receiptpath), true, 32, JSON_THROW_ON_ERROR);
        } else {
            $plan = [];
            foreach (array_slice($eligible, 0, $batchsize, true) as $sourceid => $row) {
                $plan[$sourceid] = $row['exam'] === 0 ? $sourceid : block_myprogress_foundations_later_draft_id($number, $sourceid);
            }
            if ($plan) {
                block_myprogress_foundations_write_draft($directory, $receiptid, $plan, '');
            }
        }

        $added = $already = $skipped = 0;
        foreach (array_slice($plan, 0, $batchsize, true) as $sourceid => $targetid) {
            $existing = $saved[$targetid] ?? [];
            if (block_myprogress_foundations_published_exam_number($existing) === $number
                    || (($existing['status'] ?? '') === 'draft'
                        && ($existing['reservedExam'] ?? $existing['reviewExam'] ?? null) === $number)) {
                $already++;
                continue;
            }
            if (!isset($eligible[$sourceid])) {
                $skipped++;
                continue;
            }
            $row = $eligible[$sourceid];
            $source = $row['question'];
            if ($row['exam'] === 0) {
                $draft = $source;
                unset($draft['reservedExam']);
            } else {
                $draft = $row['content'] + [
                    'questionId' => $targetid, 'status' => 'draft', 'copiedFromExam' => $row['exam'],
                    'copiedFromQuestionId' => $source['copiedFromQuestionId'] ?? $sourceid,
                ] + array_filter([
                    'chapter' => block_myprogress_foundations_question_chapter($source, $candidates),
                    'assessmentMethod' => block_myprogress_foundations_assessment_method($source, $candidates),
                    'outlineArea' => block_myprogress_foundations_outline_area($source, $candidates, $areas),
                    'copiedFromQuizSourceId' => $source['quizSourceId'] ?? $source['copiedFromQuizSourceId'] ?? '',
                    'copiedFromQuizFingerprint' => $source['quizFingerprint'] ?? $source['copiedFromQuizFingerprint'] ?? '',
                ]) + array_intersect_key($source, array_flip(['domain', 'category', 'topic', 'source', 'caseId', 'caseContext']));
            }
            $draft['reviewExam'] = $number;
            $draft['updated'] = time();
            $draft['updatedBy'] = (int)get_admin()->id;
            block_myprogress_foundations_write_draft($directory, $targetid, $draft, $row['exam'] === 0 ? $revisions[$targetid] : '');
            echo "Borrador listo · {$draft['topic']} · $targetid\n";
            $added++;
        }
        printf("Examen 7: %d borradores nuevos, %d ya preparados, %d ya no encajan. Candidatas en la primera tanda: %d.\n",
            $added, $already, $skipped, count($plan));
    } finally {
        $lock->release();
    }
    echo rtrim($CFG->wwwroot, '/') . '/blocks/myprogress/admin-foundations-question-bank.php'
        . '?lang=es&exam=7&statusfilter=examdraft#foundations-saved-drafts' . PHP_EOL;
} catch (Throwable $failure) {
    fwrite(STDERR, "Moodle detuvo la carga: {$failure->getMessage()}\n");
    exit(1);
}
