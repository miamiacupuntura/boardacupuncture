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

$id = 'FOM-ecff686b4eccf634b02f334f';
$sourceid = 'FQ-9005a67908d5371545271955';
$directory = $CFG->dataroot . '/foundations-question-drafts';
$path = "$directory/$id.json";

try {
    $original = is_readable($path) ? file_get_contents($path) : false;
    $draft = $original === false ? [] : json_decode($original, true, 32, JSON_THROW_ON_ERROR);
    if (($draft['questionId'] ?? '') !== $id || ($draft['quizSourceId'] ?? '') !== $sourceid
            || ($draft['status'] ?? '') !== 'draft' || ($draft['correctLabel'] ?? '') !== 'B'
            || ($draft['reservedExam'] ?? $draft['reviewExam'] ?? null) !== 4
            || ($draft['en']['options']['B'] ?? '') !== 'Harmonize the Liver and tonify the Stomach.') {
        throw new DomainException('Unexpected draft');
    }

    $revised = block_myprogress_foundations_validate_draft([
        'correctLabel' => 'B',
        'en' => [
            'prompt' => 'The pulse at the right wrist is weak, and the pulse at the left wrist is wiry. '
                . 'Which treatment principle best fits this combination in traditional Chinese medicine?',
            'options' => $draft['en']['options'],
            'inference' => 'The weak pulse on the right supports a deficiency component. The wiry pulse on the left supports Liver constraint.',
            'inference2' => 'A strategy should address both the constraint and the deficiency. Among the options, harmonizing the Liver '
                . 'and tonifying the Stomach matches the combination in this case.',
            'reasons' => [
                'A' => 'Nourishing Blood and calming the Mind would fit a presentation with findings such as palpitations and a pale tongue. '
                    . 'The case describes a different combination of pulse qualities.',
                'B' => 'Harmonizing the Liver addresses the constraint, and tonifying the Stomach addresses the deficiency in the source pairing.',
                'C' => 'Clearing Liver Fire and directing Lung Qi downward would require findings that support Fire and impaired Lung descent. '
                    . 'Wiry quality by itself does not establish either.',
                'D' => 'This plan centers on clearing and calming. The weak right pulse and wiry left pulse favor the combined Liver–Stomach approach.',
            ],
        ],
        'es' => [
            'prompt' => 'El pulso de la muñeca derecha es débil y el pulso de la muñeca izquierda es en cuerda. '
                . '¿Qué principio de tratamiento encaja mejor con esta combinación según la medicina china tradicional?',
            'options' => $draft['es']['options'],
            'inference' => 'El pulso débil en la derecha apoya un componente de deficiencia. El pulso en cuerda en la izquierda '
                . 'apoya el estancamiento del Hígado.',
            'inference2' => 'El principio debe abordar el estancamiento y la deficiencia. Entre las opciones, armonizar el Hígado '
                . 'y tonificar el Estómago corresponde a la combinación del caso.',
            'reasons' => [
                'A' => 'Nutrir la Sangre y calmar la Mente encajaría con hallazgos como palpitaciones y lengua pálida. '
                    . 'El caso describe otra combinación de cualidades del pulso.',
                'B' => 'Armonizar el Hígado aborda el estancamiento y tonificar el Estómago aborda la deficiencia en el emparejamiento original.',
                'C' => 'Dispersar el Fuego de Hígado y favorecer el descenso del Qi de Pulmón requeriría hallazgos compatibles con ambos problemas. '
                    . 'El pulso en cuerda por sí solo no los establece.',
                'D' => 'El plan se centra en dispersar y calmar. El pulso débil a la derecha y en cuerda a la izquierda '
                    . 'favorece el abordaje combinado de Hígado y Estómago.',
            ],
        ],
    ]) + $draft;
    block_myprogress_foundations_require_mock_feedback($revised);

    if ($revised != $draft) {
        $revised['updated'] = time();
        block_myprogress_foundations_write_draft($directory, $id, $revised, hash('sha256', $original));
    }
    echo "Borrador $id corregido para el Exam 4.\n";
} catch (DomainException | RuntimeException | InvalidArgumentException | JsonException $failure) {
    fwrite(STDERR, "No se pudo aplicar la corrección. Comprueba que la pregunta siga como borrador del Exam 4 con la clave B.\n");
    exit(1);
}
