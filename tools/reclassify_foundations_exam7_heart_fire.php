<?php
// This file is part of Moodle - http://moodle.org/.

/** Classify the existing Heart Fire question by the pattern it asks the learner to identify. */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
define('CLI_SCRIPT', true);

$moodleroot = $argv[1] ?? '/var/www/html/moodle';
require($moodleroot . '/config.php');
require_once($moodleroot . '/blocks/myprogress/foundations-question-drafts.php');

$id = 'FOM-14c9719fddbc0c087db2f681';
$examnumber = 7;
$directory = $CFG->dataroot . '/foundations-question-drafts';

try {
    $revisions = [];
    $saved = block_myprogress_foundations_read_drafts($directory, $revisions);
    $draft = $saved[$id] ?? [];
    $answer = $draft['en']['options'][$draft['correctLabel'] ?? ''] ?? '';
    if (($draft['status'] ?? '') !== 'draft'
            || ($draft['reservedExam'] ?? $draft['reviewExam'] ?? null) !== $examnumber
            || !preg_match('/\Aheart[\s\p{Pd}]+fire\z/ui', trim($answer))) {
        throw new DomainException('Se esperaba el borrador de Fuego de Corazón asignado al Exam 7.');
    }

    $updated = $draft;
    $updated['domain'] = 'differentiation';
    $updated['category'] = 'zangfupatterns';
    $updated['outlineArea'] = 'zangfu';
    $updated['chapter'] = 'ch32';
    unset($updated['assessmentMethod']);
    if ($updated !== $draft) {
        $updated['updated'] = time();
        $updated['updatedBy'] = (int)get_admin()->id;
        block_myprogress_foundations_write_draft($directory, $id, $updated, $revisions[$id]);
        echo "Pregunta #94 clasificada en Dominio II · Patrones de Zang Fu · Patrones de Corazón.\n";
    } else {
        echo "La pregunta #94 ya está clasificada en Dominio II.\n";
    }

    $counts = block_myprogress_foundations_exam_counts($saved, $examnumber);
    $target = block_myprogress_foundations_exam_quotas()['differentiation'];
    echo "Exam 7 · Dominio II: {$counts['differentiation']}/$target preguntas publicadas.\n";
    echo $CFG->wwwroot . '/blocks/myprogress/admin-foundations-question-bank.php'
        . "?lang=es&exam=$examnumber&draft=$id#foundations-preview" . PHP_EOL;
} catch (Exception $failure) {
    fwrite(STDERR, $failure->getMessage() . PHP_EOL);
    exit(1);
}
