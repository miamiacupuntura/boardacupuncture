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
require_once($moodledir . '/blocks/myprogress/foundations-quiz-review.php');

$examnumber = 3;
$directory = $CFG->dataroot . '/foundations-question-drafts';
$sourceid = 'FQ-42a5ccd6fad0adc402958510';

try {
    if (!in_array($examnumber, block_myprogress_foundations_exam_numbers($directory), true)
            || is_file("$directory/exam-$examnumber.json")) {
        throw new DomainException('Exam is unavailable');
    }
    $item = block_myprogress_foundations_quiz_find($CFG->dataroot, $sourceid);
    $sourceoptions = [
        'A' => 'Good state of the original Qi of the Kidney',
        'B' => 'A smooth flow of Lung and Heart Qi',
        'C' => 'Constraint of Lung and Heart Qi',
        'D' => 'Constriction of the Corporeal Soul',
    ];
    if ($item['type'] !== 'single_choice' || $item['sourceTopic'] !== 'Semiology'
            || $item['sourceNumber'] !== 10 || $item['formattedEnglish']['options'] !== array_values($sourceoptions)
            || $item['formattedEnglish']['correctOptionIndices'] !== [1]) {
        throw new DomainException('Unexpected source question');
    }

    $draft = block_myprogress_foundations_validate_draft([
        'correctLabel' => 'B',
        'en' => [
            'prompt' => 'During abdominal palpation, the area just below the xiphoid process feels softer than the surrounding abdomen. '
                . 'Which interpretation best matches this finding in traditional Chinese medicine?',
            'options' => $sourceoptions,
            'inference' => 'The examiner is comparing the texture just below the xiphoid process with the surrounding abdomen. '
                . 'The distinguishing finding is relative softness at that specific site.',
            'inference2' => 'In the traditional palpation correspondence for this site, relative softness supports a smooth flow '
                . 'of Lung and Heart Qi.',
            'reasons' => [
                'A' => 'This interpretation concerns Kidney original Qi. The finding in the question is specifically below the xiphoid process.',
                'B' => 'Relative softness below the xiphoid process is the traditional finding paired with a smooth flow of Lung and Heart Qi.',
                'C' => 'A hard, knotted feel at this site would support constraint. Here the region feels relatively soft.',
                'D' => 'The finding is the relative softness of this region. It supplies no hard or knotted texture to support this choice.',
            ],
        ],
        'es' => [
            'prompt' => 'Durante la palpación abdominal, la zona justo por debajo de la apófisis xifoides se siente más blanda '
                . 'que el abdomen circundante. Según la medicina china tradicional, ¿qué interpretación corresponde mejor a este hallazgo?',
            'options' => [
                'A' => 'Buen estado del Qi original del Riñón',
                'B' => 'Libre circulación del Qi de Pulmón y Corazón',
                'C' => 'Estancamiento del Qi de Pulmón y Corazón',
                'D' => 'Constricción del alma corpórea (Po)',
            ],
            'inference' => 'El examinador compara la consistencia de la zona situada justo bajo la apófisis xifoides con la del abdomen '
                . 'circundante. El hallazgo distintivo es que esa zona se siente relativamente blanda.',
            'inference2' => 'En la correspondencia tradicional de la palpación para esa zona, la blandura relativa orienta '
                . 'a la libre circulación del Qi de Pulmón y Corazón.',
            'reasons' => [
                'A' => 'Esta interpretación se refiere al Qi original del Riñón. El hallazgo descrito se localiza justo bajo la apófisis xifoides.',
                'B' => 'La blandura relativa bajo la apófisis xifoides se asocia tradicionalmente con la libre circulación del Qi de Pulmón y Corazón.',
                'C' => 'Una consistencia dura y nodular en esa zona apoyaría el estancamiento. En el caso, la zona se siente relativamente blanda.',
                'D' => 'El hallazgo es la blandura relativa de la zona. El caso no describe dureza ni una consistencia nodular que respalde esta opción.',
            ],
        ],
    ]) + [
        'domain' => 'assessment',
        'category' => 'diagnostics',
        'assessmentMethod' => 'palpation',
        'chapter' => 'ch25',
        'topic' => 'Semiology',
    ];
    block_myprogress_foundations_require_mock_feedback($draft);

    $candidates = array_column(json_decode(require($moodledir . '/blocks/myprogress/foundations-exam-candidates.php'),
        true, 32, JSON_THROW_ON_ERROR), null, 'questionId');
    $result = block_myprogress_foundations_quiz_save_review($directory, $item, $draft, $candidates, $examnumber, (int)$USER->id);
    $saved = $result['question'];
    echo $result['created'] ? "Borrador guardado para revisar en Exam 3.\n" : "Ya existe una versión para esta fuente. Se conservó.\n";
    echo $CFG->wwwroot . '/blocks/myprogress/admin-foundations-question-bank.php?lang=en&exam=3&draft='
        . rawurlencode($saved['questionId']) . PHP_EOL;
} catch (DomainException | RuntimeException | InvalidArgumentException | JsonException $failure) {
    fwrite(STDERR, "No se pudo guardar el borrador de Semiología n.º 10. Comprueba el estado del Exam 3 y de la pregunta fuente.\n");
    exit(1);
}
