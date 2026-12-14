<?php
// This file is part of Moodle - http://moodle.org/.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
define('CLI_SCRIPT', true);
require(getcwd() . '/config.php');

require_once($CFG->dirroot . '/blocks/myprogress/foundations-quiz-export.php');
try {
    $data = block_myprogress_foundations_quiz_export($CFG->dataroot);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT), PHP_EOL;
} catch (RuntimeException | JsonException $failure) {
    fwrite(STDERR, $failure->getMessage() . PHP_EOL);
    exit(1);
}
$counts = $data['counts'];
fprintf(STDERR, "Exportadas %d preguntas: %d de opción múltiple, %d de emparejamiento y %d de respuesta múltiple.\n",
    $counts['total'], $counts['single_choice'], $counts['matching'], $counts['multiple_response']);
