<?php
// This file is part of Moodle - http://moodle.org/.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
define('CLI_SCRIPT', true);

$numbers = array_map(static fn(string $value): int|false =>
    filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 2]]), array_slice($argv, 1));
if (!$numbers || in_array(false, $numbers, true)) {
    fwrite(STDERR, "Uso: php create_foundations_exam_projects.php 9 10\n");
    exit(1);
}

require_once(__DIR__ . '/../../../config.php');
require_once(__DIR__ . '/../foundations-question-drafts.php');

$directory = $CFG->dataroot . '/foundations-question-drafts';
$lock = \core\lock\lock_config::get_lock_factory('block_myprogress_foundations_exam')->get_lock('exam-1', 10);
if (!$lock) {
    fwrite(STDERR, "Constructor de exámenes ocupado. Vuelve a intentar.\n");
    exit(1);
}
$exitcode = 0;
try {
    foreach (array_unique($numbers) as $number) {
        $created = block_myprogress_foundations_create_exam_project($directory, $number);
        echo $created ? "Exam $number creado vacío, en preparación.\n" : "Exam $number ya existe.\n";
    }
} catch (RuntimeException | DomainException $failure) {
    fwrite(STDERR, "No se pudieron crear todos los proyectos. Vuelve a ejecutar el mismo comando.\n");
    $exitcode = 1;
} finally {
    $lock->release();
}
exit($exitcode);
