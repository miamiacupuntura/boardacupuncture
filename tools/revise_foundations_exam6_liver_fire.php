<?php
// This file is part of Moodle - http://moodle.org/.

/** Remove the named point from option B of the Exam 6 Liver Fire draft. */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
define('CLI_SCRIPT', true);

$moodleroot = $argv[1] ?? '/var/www/html/moodle';
require($moodleroot . '/config.php');
require_once($moodleroot . '/blocks/myprogress/foundations-question-drafts.php');

$id = 'FOM-eb26da9fb61e92089a6127b0';
$directory = $CFG->dataroot . '/foundations-question-drafts';
$path = "$directory/$id.json";

try {
    if (!is_readable($path)) {
        throw new DomainException('No se encontró el borrador #523.');
    }
    $original = file_get_contents($path);
    if ($original === false) {
        throw new RuntimeException('No se pudo leer el borrador #523.');
    }
    $draft = json_decode($original, true, 32, JSON_THROW_ON_ERROR);
    if (($draft['status'] ?? '') !== 'draft' || ($draft['questionId'] ?? '') !== $id
            || ($draft['reservedExam'] ?? $draft['reviewExam'] ?? null) !== 6
            || ($draft['correctLabel'] ?? '') !== 'A') {
        throw new DomainException('La #523 debe seguir como borrador del Exam 6 con clave A.');
    }

    $point = '(?:ren(?:\s*mai)?|cv|vc|rm)\s*[-–‑]?\s*12\b';
    $clause = '/(?:[,;]\s*|\s+(?:and|y)\s+)(?:reinforc(?:e|ing)|tonif(?:y|ying|icar|icación)'
        . '|reforz(?:ar|amiento)|refuerzo(?:\s+de)?|fortalecer)\s+(?:(?:el|the)\s+)?(?:(?:punto|point)\s+)?'
        . $point . '\s*[.!]?\s*$/ui';
    $updated = $draft;
    foreach (['en', 'es'] as $language) {
        $text = $draft[$language]['options']['B'] ?? '';
        if (preg_match("/\\b$point/ui", $text) !== 1) {
            continue;
        }
        $replacement = preg_replace($clause, '.', $text, 1, $removed);
        if (!$removed) {
            throw new DomainException("La opción B en $language tiene una redacción distinta. Se conservó para revisión.");
        }
        $updated[$language]['options']['B'] = $replacement;
    }

    if ($updated === $draft) {
        echo "La opción B ya está sin Ren-12 en ambos idiomas.\n";
    } else {
        block_myprogress_foundations_require_mock_feedback(block_myprogress_foundations_validate_draft($updated));
        $updated['updated'] = time();
        $updated['updatedBy'] = (int)get_admin()->id;
        block_myprogress_foundations_write_draft($directory, $id, $updated, hash('sha256', $original));
        echo "Borrador #523 actualizado en inglés y español.\n";
    }
    echo $CFG->wwwroot . '/blocks/myprogress/admin-foundations-question-bank.php'
        . '?lang=es&exam=6&draft=' . $id . '#foundations-preview' . PHP_EOL;
} catch (Exception $failure) {
    fwrite(STDERR, $failure->getMessage() . PHP_EOL);
    exit(1);
}
