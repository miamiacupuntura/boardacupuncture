<?php
// This file is part of Moodle - http://moodle.org/.

/** Classify an Exam 7 draft by the pattern it asks the learner to identify. */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
define('CLI_SCRIPT', true);

$blood = in_array('--blood-deficiency', $argv, true);
$arguments = array_values(array_diff(array_slice($argv, 1), ['--blood-deficiency']));
$moodleroot = $arguments[0] ?? '/var/www/html/moodle';
require($moodleroot . '/config.php');
require_once($moodleroot . '/blocks/myprogress/foundations-question-drafts.php');

[$id, $number, $expectedanswer, $category, $area, $chapter, $label] = $blood ? [
    'FOM-d6ee229948dff9798a5ae576', 96, '/\A(?:xue|blood)[\s\p{Pd}]+deficiency\z/ui',
    'vitalpatterns', 'vitals', 'ch31', 'Patrones de Qi, Sangre y Líquidos Corporales',
] : [
    'FOM-14c9719fddbc0c087db2f681', 94, '/\Aheart[\s\p{Pd}]+fire\z/ui',
    'zangfupatterns', 'zangfu', 'ch32', 'Patrones de Zang Fu · Patrones de Corazón',
];
$examnumber = 7;
$directory = $CFG->dataroot . '/foundations-question-drafts';

try {
    $revisions = [];
    $saved = block_myprogress_foundations_read_drafts($directory, $revisions);
    $draft = $saved[$id] ?? [];
    $answer = $draft['en']['options'][$draft['correctLabel'] ?? ''] ?? '';
    if (($draft['status'] ?? '') !== 'draft'
            || ($draft['reservedExam'] ?? $draft['reviewExam'] ?? null) !== $examnumber
            || !preg_match($expectedanswer, trim($answer))) {
        throw new DomainException("Se esperaba el borrador #$number asignado al Exam 7 con su clave original.");
    }

    $updated = $draft;
    $updated['domain'] = 'differentiation';
    $updated['category'] = $category;
    $updated['outlineArea'] = $area;
    $updated['chapter'] = $chapter;
    unset($updated['assessmentMethod']);
    if ($updated !== $draft) {
        $updated['updated'] = time();
        $updated['updatedBy'] = (int)get_admin()->id;
        block_myprogress_foundations_write_draft($directory, $id, $updated, $revisions[$id]);
        echo "Pregunta #$number clasificada en Dominio II · $label.\n";
    } else {
        echo "La pregunta #$number ya está clasificada en Dominio II.\n";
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
