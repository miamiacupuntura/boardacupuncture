<?php
// This file is part of Moodle - http://moodle.org/.

defined('MOODLE_INTERNAL') || die();

/**
 * Validate and activate a Moodle XML multiple-choice bank.
 *
 * @param array $upload The uploaded XML entry from $_FILES.
 * @param string $destination JSON bank path inside Moodle's data directory.
 * @return int Number of questions imported.
 */
function block_myprogress_import_foundations_quiz(array $upload, string $destination): int {
    if ($upload['error'] !== UPLOAD_ERR_OK || $upload['size'] > 10 * 1024 * 1024) {
        throw new InvalidArgumentException('The upload failed or exceeds 10 MB.');
    }

    $source = file_get_contents($upload['tmp_name']);
    if ($source === false || strpos($source, "\0") !== false || stripos($source, '<!DOCTYPE') !== false) {
        throw new InvalidArgumentException('Expected a Moodle XML document without a document type declaration.');
    }
    $xml = @simplexml_load_string($source, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
    if ($xml === false || $xml->getName() !== 'quiz') {
        throw new InvalidArgumentException('Expected Moodle XML.');
    }

    $groups = [];
    $group = '';
    $count = 0;
    foreach ($xml->question as $question) {
        $type = (string) $question['type'];
        if ($type === 'category') {
            $path = explode('/', (string) $question->category->text);
            $group = trim(end($path));
            continue;
        }

        $prompt = trim((string) $question->questiontext->text);
        if ($type !== 'multichoice' || !in_array((string) $question->single, ['true', '1'], true) || $group === '' || $prompt === '') {
            throw new InvalidArgumentException('Expected a categorized single-answer multiple-choice question.');
        }

        $options = [];
        $correct = null;
        foreach ($question->answer as $answer) {
            $text = trim((string) $answer->text);
            $fraction = (string) $answer['fraction'];
            if ($text === '' || !is_numeric($fraction) || !in_array((float) $fraction, [0.0, 100.0], true)) {
                throw new InvalidArgumentException('Expected an answer with a score of 0 or 100.');
            }
            if ((float) $fraction === 100.0) {
                if ($correct !== null) {
                    throw new InvalidArgumentException('A question has more than one correct answer.');
                }
                $correct = count($options);
            }
            $options[] = $text;
        }

        if ($correct === null || count($options) < 2) {
            throw new InvalidArgumentException('A question has no correct answer or fewer than two choices.');
        }
        $groups[$group][] = [$prompt, $options, $correct];
        $count++;
    }

    if (!$count) {
        throw new InvalidArgumentException('The bank has no multiple-choice questions.');
    }
    $bank = [];
    foreach ($groups as $name => $questions) {
        $bank[] = ['name' => (string) $name, 'questions' => $questions];
    }

    $data = json_encode($bank, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    $directory = make_writable_directory(dirname($destination), false);
    $draft = $directory === false ? false : tempnam($directory, 'quiz-');
    if ($draft === false) {
        throw new RuntimeException('Cannot open a temporary bank.');
    }
    try {
        if (file_put_contents($draft, $data) !== strlen($data) || !rename($draft, $destination)) {
            throw new RuntimeException('Cannot save the new bank.');
        }
    } finally {
        if (is_file($draft)) {
            unlink($draft);
        }
    }

    return $count;
}
