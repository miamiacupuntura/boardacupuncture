<?php
// This file is part of Moodle - http://moodle.org/.

defined('MOODLE_INTERNAL') || die();

/**
 * Format a SCORM multiple-choice question for the Foundations Quiz.
 *
 * @param array $question Prompt, answer choices, and the correct answer index.
 * @return array Edited prompt and choices, answer index, topic, and case details.
 */
function block_myprogress_format_foundations_question(array $question): array {
    [$source, $options, $key] = $question;
    $prompt = trim(preg_replace('/\s+/u', ' ', $source));
    $topic = '';
    $case = '';

    // Keep the source's classification visible, separate from the clinical question.
    if (preg_match('/^(IDENTIFICATION(?: [A-Z][A-Z0-9\/()-]+)+)[.:]? (.+)$/u', $prompt, $parts)) {
        $topic = str_ireplace(
            ['yin/yang', 'yin-yang', 'yin yang', 'zang fu', 'san jiao', 'tcm', 'orl', 'cought', 'principies'],
            ['Yin and Yang', 'Yin and Yang', 'Yin and Yang', 'Zang Fu', 'San Jiao', 'TCM', 'ORL', 'cough', 'principles'],
            ucfirst(strtolower($parts[1]))
        );
        $prompt = $parts[2];
    }

    // These questions need a specific edit to keep the answer choices distinct.
    if (str_starts_with($prompt, 'Swelling and pain of middle ear.') &&
            isset($options[1]) && $options[$key] === 'Heat in Lesser Yang Channels' && $options[1] === 'Heat in Shao Yang Channels') {
        $prompt = 'Swelling and pain occur in the middle ear. Which channel pattern is associated with these findings?';
        $options[$key] = 'Heat in the Lesser Yang (Shao Yang) channels';
        $options[1] = 'Heat in the Greater Yang (Tai Yang) channels';
    }
    if (preg_match('/^(By week \d+, .+?\.) The fetus is nourished through the [\w ]+ channel\.$/', $prompt, $parts)
            && str_ends_with($options[$key], ' channel')) {
        $case = $parts[1];
        $prompt = 'In traditional Chinese embryology, which channel is associated with nourishing the fetus at this stage?';
    }
    if ($topic === 'Identification of patterns according to the six stages') {
        $topic = 'Six-stage pattern differentiation';
    }

    $exactprompts = [
        'About the pale nails. What is your diagnosis?' => 'Which pattern is most commonly associated with pale nails?',
        'About ridged nails. What is your diagnosis?' => 'Which pattern is associated with ridged nails?',
        'Headache with is aggravated by sexual activity. What is your diagnosis?' =>
            'A headache worsens with sexual activity. Which pattern best explains this finding?',
        'Headache with is aggravated by emotional tension. What is your diagnosis?' =>
            'A headache worsens with emotional tension. Which pattern best explains this finding?',
        'Headache with is aggravated by fatigue, improved by rest. What is your diagnosis?' =>
            'A headache worsens with fatigue and improves with rest. Which pattern best explains these findings?',
        'Dry skin and itchy usually corresponds to:' => 'Which factor is commonly associated with dry, itchy skin?',
        'When the color on left and right side of the tongue are different. What are the patterns?' =>
            'Which pattern is associated with a difference in color between the two sides of the tongue?',
    ];
    $prompt = $exactprompts[$prompt] ?? $prompt;
    $prompt = str_ireplace(
        ['cought', 'indicaticates', 'xyphoid', 'ventricule', 'erisipela', 'when the patient only is sweating',
        'abdomen very tight of palpation', 'blood tinged sputum', 'onset of other symptoms', 'in the end of or just after'],
        ['cough', 'indicates', 'xiphoid', 'ventricle', 'erysipelas', 'when the patient sweats only',
        'abdomen very tight on palpation', 'blood-tinged sputum', 'the onset of other symptoms', 'at the end of or just after'],
        $prompt
    );
    $prompt = preg_replace('/\?\.$/', '?', $prompt);

    // Separate long case details from the question students need to answer.
    $leadins = [
        'What is your diagnosis?' => $topic === 'Six-stage pattern differentiation'
            ? 'Which pattern best explains these findings?' : 'What is the most likely diagnosis?',
        'What is the correspondence?' => 'Which option best matches this description?',
        'What is the pulse in this patient?' => 'Which pulse finding would you expect in this patient?',
        'What is the tongue corresponding with this pattern?' => 'Which tongue finding would you expect with this pattern?',
        'What is your strategies of treatment?' => 'Which treatment strategy best matches these findings?',
        'What is the treatment strategies?' => 'Which treatment strategy best matches these findings?',
        'What is the treatment plan?' => 'Which treatment plan best matches these findings?',
        'What is the quality of the menses in this patient?' => 'Which menstrual characteristics would you expect in this patient?',
    ];
    foreach ($leadins as $original => $replacement) {
        if (!str_ends_with($prompt, ' ' . $original)) {
            continue;
        }
        $case = trim(substr($prompt, 0, -strlen($original)));
        $case = preg_replace('/^Clinical manifestations(?: are)?:\s*/i', '', $case);
        $prompt = $replacement;
        break;
    }
    if (preg_match('/^(.+?)[,.] ([\w -]+ tongue without coating) and ([\w -]+ pulse)\.$/i', $case, $findings)) {
        $symptoms = str_ireplace(['Feeling of heat', ', night sweating'], ['Sensation of heat', ', and night sweats'], $findings[1]);
        $tongue = str_ireplace([' tongue', ' without coating'], ['', ', with no coating'], strtolower($findings[2]));
        $pulse = str_ireplace([' pulse', 'fine-rapid'], ['', 'fine and rapid'], strtolower($findings[3]));
        $case = $symptoms . ".\nTongue: " . $tongue . ".\nPulse: " . $pulse . '.';
    }

    $editedoptions = [];
    $correctoption = $options[$key];
    $correcttext = trim(preg_replace('/[.\s]+$/u', '', $correctoption));
    $correctindex = $key;
    foreach ($options as $index => $answer) {
        $answer = trim(preg_replace('/\s+/u', ' ', $answer));
        if ($index !== $key && strcasecmp(rtrim($answer, '.'), $correcttext) === 0) {
            // A duplicate of the keyed answer cannot serve as a distractor.
            continue;
        }
        if ($index === $key) {
            $correctindex = count($editedoptions);
        }
        $editedoptions[] = $answer;
    }
    if (count($editedoptions) < 2) {
        $editedoptions = $options;
        $correctindex = $key;
    }

    return [$prompt, $editedoptions, $correctindex, $topic, $case];
}
