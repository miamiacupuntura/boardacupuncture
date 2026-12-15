<?php
// This file is part of Moodle - http://moodle.org/.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

define('CLI_SCRIPT', true);

$moodledir = $argv[1] ?? '/var/www/html/moodle';
require($moodledir . '/config.php');
require_once($moodledir . '/blocks/myprogress/foundations-question-drafts.php');

$id = 'FOM-9022f7ea32497776e96c8812';
$sourceid = 'FQ-0ade1954d04837a46047ad8c';
$examnumber = 3;
$directory = $CFG->dataroot . '/foundations-question-drafts';
$path = "$directory/$id.json";

try {
    $original = is_readable($path) ? file_get_contents($path) : false;
    $draft = $original === false ? [] : json_decode($original, true, 32, JSON_THROW_ON_ERROR);
    if (($draft['questionId'] ?? '') !== $id || ($draft['quizSourceId'] ?? '') !== $sourceid
            || ($draft['status'] ?? '') !== 'draft' || ($draft['correctLabel'] ?? '') !== 'B') {
        fwrite(STDERR, "No se encontró el borrador esperado de Semiología con la clave B. El registro se conservó.\n");
        exit(1);
    }
    $currentassignment = $draft['reservedExam'] ?? $draft['reviewExam'] ?? $examnumber;
    if ($currentassignment !== $examnumber) {
        fwrite(STDERR, "El borrador ya está asignado a otro examen. Se conservó su asignación.\n");
        exit(1);
    }

    $revised = block_myprogress_foundations_validate_draft([
        'correctLabel' => 'B',
        'en' => [
            'prompt' => 'A patient presents with abdominal distention. Gentle pressure over the distended area makes the pain worse. '
                . 'Which Eight Principles classification is best supported by these findings?',
            'options' => ['A' => 'Empty pattern', 'B' => 'Full pattern', 'C' => 'Heat pattern', 'D' => 'Cold pattern'],
            'inference' => 'Distention together with pain aggravated by pressure favors accumulation or obstruction.',
            'inference2' => 'On the Empty–Full axis, this combination supports Full. Additional findings would help determine '
                . 'the Cold–Heat classification separately.',
            'reasons' => [
                'A' => 'Pain relieved by gentle pressure would better support Empty. Pressure aggravates the pain in this case.',
                'B' => 'A Full pattern best accounts for both abdominal distention and pain that increases under pressure.',
                'C' => 'Burning pain or other signs of Heat would support a Heat classification. The vignette supplies pressure-related findings.',
                'D' => 'Aggravation from cold or relief with warmth would support Cold. The history gives neither temperature response.',
            ],
        ],
        'es' => [
            'prompt' => 'Un paciente presenta distensión abdominal. La presión suave sobre la zona distendida aumenta el dolor. '
                . 'Según los Ocho Principios, ¿qué clasificación respaldan mejor estos hallazgos?',
            'options' => [
                'A' => 'Patrón de vacío',
                'B' => 'Patrón de plenitud',
                'C' => 'Patrón de calor',
                'D' => 'Patrón de frío',
            ],
            'inference' => 'La distensión junto con el dolor que aumenta con la presión orienta a acumulación u obstrucción.',
            'inference2' => 'En el eje vacío–plenitud, esta combinación apunta a plenitud. Para clasificar el caso en el eje '
                . 'frío–calor hacen falta hallazgos adicionales.',
            'reasons' => [
                'A' => 'El alivio con presión suave apoyaría un patrón de vacío. En este caso, la presión aumenta el dolor.',
                'B' => 'La plenitud explica tanto la distensión abdominal como el aumento del dolor al presionar.',
                'C' => 'El dolor ardiente u otros signos de calor respaldarían esta opción. El caso describe la respuesta a la presión.',
                'D' => 'El empeoramiento con el frío o el alivio con el calor respaldarían esta opción. El caso no aporta esa información.',
            ],
        ],
    ]) + $draft;
    block_myprogress_foundations_require_mock_feedback($revised);
    $revised['domain'] = 'differentiation';
    $revised['category'] = 'eightprinciples';
    $revised['outlineArea'] = 'eightprinciples';
    $revised['chapter'] = 'ch30';
    $revised['reviewExam'] = $examnumber;
    unset($revised['assessmentMethod'], $revised['reservedExam']);

    if ($revised != $draft) {
        $revised['updated'] = time();
        block_myprogress_foundations_write_draft($directory, $id, $revised, hash('sha256', $original));
    }
    echo "Borrador $id listo para revisar en Exam $examnumber.\n";
} catch (DomainException | RuntimeException | InvalidArgumentException | JsonException $failure) {
    fwrite(STDERR, "No se pudo aplicar la revisión del borrador. Recarga su ficha y comprueba su estado.\n");
    exit(1);
}
