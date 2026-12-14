<?php
// This file is part of Moodle - http://moodle.org/.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
define('CLI_SCRIPT', true);
require(getcwd() . '/config.php');

$source = $CFG->dirroot . '/blocks/myprogress';
$uploaded = $CFG->dataroot . '/foundations-quiz/question-bank.json';
require "$source/foundations-quiz-editorial.php";
require "$source/foundations-quiz-source.php";

$flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR;
$catalogue = json_decode(require "$source/foundations-exam-candidates.php", true, 512, JSON_THROW_ON_ERROR);
$byfingerprint = array_column($catalogue, null, 'quizFingerprint');
$banktypes = [
    'single_choice' => ['quiz', 'block_myprogress_format_foundations_question'],
    'matching' => ['matching', 'block_myprogress_format_foundations_matching'],
    'multiple_response' => ['multiple-response', 'block_myprogress_format_foundations_multiple_response'],
];
$withfeedback = 0;
$counts = [];
$items = [];
foreach ($banktypes as $type => [$filename, $edit]) {
    $path = "$source/foundations-$filename-bank.php";
    $uploadedquiz = $type === 'single_choice' && is_readable($uploaded);
    if (!$uploadedquiz && !is_readable($path)) {
        fwrite(STDERR, "No se encontró el banco de Foundations: $filename.\n");
        exit(1);
    }
    $json = $uploadedquiz ? file_get_contents($uploaded) : require($path);
    $groups = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
    if (!$groups) {
        fwrite(STDERR, "El banco de Foundations está vacío: $filename.\n");
        exit(1);
    }
    $counts[$type] = 0;
    foreach ($groups as $group) {
        foreach ($group['questions'] as $index => $raw) {
            [$originalprompt, $originalanswers, $originalkey] = $raw;
            $edited = $edit($raw);
            [$prompt, $answers, $key, $topic] = $edited;
            $context = $edited[4] ?? '';
            $fingerprint = $type === 'single_choice' ? block_myprogress_foundations_quiz_fingerprint($raw)
                : hash('sha256', json_encode($raw, $flags));
            $id = 'FQ-' . substr(hash('sha256', json_encode([$type, $group['name'], $index + 1, $fingerprint], $flags)), 0, 24);
            $item = [
                'sourceId' => $id,
                'type' => $type,
                'sourceTopic' => $group['name'],
                'sourceNumber' => $index + 1,
                'sourceFingerprint' => $fingerprint,
                'requiresBilingualMockReview' => true,
            ];
            $original = ['prompt' => $originalprompt];
            $formatted = ['prompt' => $prompt !== '' ? $prompt : $originalprompt, 'topic' => $topic ?: $group['name']];
            if ($context !== '') {
                $formatted['context'] = $context;
            }

            if ($type === 'matching') {
                $original['pairs'] = $originalanswers;
                $formatted['pairs'] = $answers;
                if ($originalkey !== '') {
                    $original['feedback'] = $originalkey;
                    $formatted['feedback'] = $key;
                }
            } else {
                $original['options'] = $originalanswers;
                $original['correctOptionIndices'] = is_array($originalkey) ? $originalkey : [$originalkey];
                $formatted['options'] = $answers;
                $formatted['correctOptionIndices'] = is_array($key) ? $key : [$key];
            }

            if ($type === 'single_choice') {
                $item['classificationHint'] = block_myprogress_foundations_quiz_source_metadata($group['name'], $originalprompt)
                    ?: null;
                $item['quizFingerprint'] = $fingerprint;
                if (isset($byfingerprint[$fingerprint])) {
                    $item['reviewedVersion'] = $byfingerprint[$fingerprint];
                    $item['requiresBilingualMockReview'] = false;
                    $withfeedback++;
                }
            }
            $item['original'] = $original;
            $item['formattedEnglish'] = $formatted;
            $items[] = $item;
            $counts[$type]++;
        }
    }
}
$data = [
    'schemaVersion' => 1,
    'bank' => 'Foundations Quiz',
    'answerIndexBase' => 0,
    'counts' => $counts + ['total' => count($items), 'withBilingualMockFeedback' => $withfeedback],
    'questions' => $items,
];
echo json_encode($data, $flags | JSON_PRETTY_PRINT), PHP_EOL;
fprintf(STDERR, "Exportadas %d preguntas: %d de opción múltiple, %d de emparejamiento y %d de respuesta múltiple.\n",
    count($items), $counts['single_choice'], $counts['matching'], $counts['multiple_response']);
