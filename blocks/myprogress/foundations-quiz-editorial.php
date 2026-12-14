<?php
// This file is part of Moodle - http://moodle.org/.

defined('MOODLE_INTERNAL') || die();

/**
 * Separate a SCORM heading from its question or instructions.
 *
 * @param string $source Original SCORM text.
 * @return array Topic heading and remaining prompt.
 */
function block_myprogress_split_foundations_topic(string $source): array {
    $prompt = trim(preg_replace('/\s+/u', ' ', $source));
    $prompt = preg_replace('/^(IDENTIFICATION ACCORDING TO THE )Qi TRANSFORMATION\b/', '$1QI TRANSFORMATION', $prompt);
    if (!preg_match('/^(IDENTIFICATION(?: (?:[A-Z][A-Z0-9\/()-]+,?|[0-9]+|&))+)[.:]?(?: (.+))?$/u', $prompt, $parts)) {
        return ['', $prompt];
    }

    $topic = str_ireplace(
        ['yin/yang', 'yin-yang', 'yin yang', 'zang fu', 'san jiao', 'tcm', 'orl', 'cought', 'principies',
            'essencial', 'icd & cpt', 'oftalmology'],
        ['Yin and Yang', 'Yin and Yang', 'Yin and Yang', 'Zang Fu', 'San Jiao', 'TCM', 'ORL', 'cough', 'principles',
            'essential', 'ICD & CPT', 'ophthalmology'],
        ucfirst(strtolower($parts[1]))
    );
    $topic = preg_replace('/\bqi\b/', 'Qi', $topic);
    return [$topic, $parts[2] ?? ''];
}

/**
 * Format a SCORM multiple-choice question for the Foundations Quiz.
 *
 * @param array $question Prompt, answer choices, and the correct answer index.
 * @return array Edited prompt and choices, answer index, topic, and case details.
 */
function block_myprogress_format_foundations_question(array $question): array {
    [$source, $options, $key] = $question;
    [$topic, $prompt] = block_myprogress_split_foundations_topic($source);
    $prompt = $prompt === '' ? $source : $prompt;
    $case = '';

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
    $topic = match ($topic) {
        'Identification of patterns according to the six stages' => 'Six-stage pattern differentiation',
        'Identification of the pulse according to the clinical manifestations' => 'Pulse findings by clinical presentation',
        'Identification of the pulse according to the semiology' => 'Pulse assessment',
        'Identification of the tongue according to the clinical manifestations' => 'Tongue findings by clinical presentation',
        'Identification of the treatment strategies according to the clinical manifestations' => 'Treatment strategies',
        'Identification of treatment strategies according to the gynecology patterns' => 'Gynecology treatment strategies',
        default => ucfirst(preg_replace(
            ['/\AIdentification of (?:the )?(.+?) according to (?:the )?/', '/\AIdentification according to (?:the )?/'],
            ['$1 by ', ''], $topic
        )),
    };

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

/**
 * Separate the topic heading from a multiple-response question.
 *
 * @param array $question Prompt, choices, and correct indices.
 * @return array Prompt, choices, indices, and topic heading.
 */
function block_myprogress_format_foundations_multiple_response(array $question): array {
    [$source, $options, $keys] = $question;
    [$topic, $prompt] = block_myprogress_split_foundations_topic($source);
    return [$prompt, $options, $keys, $topic];
}

/**
 * Format a matching exercise without changing its pair relationships.
 *
 * @param array $question Prompt, pairs, and optional feedback.
 * @return array Edited instruction and pairs, feedback, topic, and context.
 */
function block_myprogress_format_foundations_matching(array $question): array {
    [$source, $pairs, $feedback] = $question;
    [$topic, $context] = block_myprogress_split_foundations_topic($source);

    $context = preg_replace('/^\(TIPS\)\s*/i', '', $context);
    $context = preg_replace('/^(?:About|In relation to|In realation to|What is the correspondence in relation to)\s+(?:the\s+)?/i', '', $context);
    $context = preg_replace('/\s*\bWhat is the correspondence\?\.?$/i', '', $context);
    $context = str_ireplace(
        ['extraordanary', 'clasification', 'dinamics', 'diahrroea', 'unilateal', 'The are three positions', 'in realation to'],
        ['extraordinary', 'classification', 'dynamics', 'diarrhea', 'unilateral', 'There are three positions', 'in relation to'],
        $context
    );
    $context = ucfirst(trim($context));
    $pulse = str_contains($topic, 'pulse combination');
    $vessels = $topic === 'Identification according to the eight extraordinary vessels';
    $vesselstudy = $vessels && str_starts_with($context, 'The Study of Extraordinary Vessels by Li Shi Zhen');
    $instruction = 'Match each item with the corresponding option.';
    if ($pulse) {
        $topic = 'Pulse combinations';
        $instruction = 'Match each pulse combination with its corresponding pattern.';
        if (in_array(rtrim($context, '.'), ['Pulse and patterns', 'Pulse combination'], true)) {
            $context = '';
        }
    } elseif ($vessels) {
        $topic = 'Eight extraordinary vessels';
        if ($vesselstudy) {
            $context = 'According to Li Shi Zhen’s study of the extraordinary vessels.';
            $instruction = 'Match each vessel with its corresponding function.';
        } elseif (rtrim($context, '.') === 'Area supplied') {
            $context = '';
            $instruction = 'Match each vessel with the area it supplies.';
        } elseif (str_starts_with($context, 'The clinical applications of the extraordinary vessels')) {
            $context = '';
            $instruction = 'Match each vessel with its clinical application.';
        }
    } elseif (str_starts_with($topic, 'Identification of treatment strategies') ||
            $topic === 'Identification of the treatment strategies according to the pulse and tongue semiology') {
        $instruction = 'Match each set of findings with its corresponding treatment strategy.';
    }
    if (str_starts_with($context, 'Matching ')) {
        $instruction = 'Match ' . rtrim(substr($context, strlen('Matching ')), ':.') . '.';
        $context = '';
    } elseif (str_starts_with($context, 'Match ')) {
        $instruction = rtrim($context, ':.') . '.';
        $context = '';
    }

    $editedpairs = [];
    foreach ($pairs as [$item, $answer]) {
        $item = trim(preg_replace('/\s+/u', ' ', $item));
        $answer = trim(preg_replace('/\s+/u', ' ', $answer));
        if ($pulse && str_contains($item, '+') && preg_match('/^[a-z]+(?:\s*[+,]\s*[a-z]+)+$/i', $item)) {
            $qualities = preg_split('/\s*[+,]\s*/', strtolower($item));
            $last = array_pop($qualities);
            $item = ucfirst(implode(', ', $qualities) . (count($qualities) > 1 ? ', and ' : ' and ') . $last);
        }
        if (str_starts_with($item, 'Pulse:')) {
            $item = preg_replace('/\s+Tongue:\s*/i', "\nTongue: ", $item);
        }
        if ($vesselstudy) {
            $answer = strtr($answer, [
                'Control back-Yang' => 'Governs Yang at the back',
                'Control front-Yin' => 'Governs Yin at the front',
                'Control left-right of Yang' => 'Governs Yang on the left and right sides',
                'Control left-right of Yin' => 'Governs Yin on the left and right sides',
                'Control the exterior' => 'Governs the exterior',
                'Control the interior' => 'Governs the interior',
            ]);
            $answer = $answer === 'Bind' ? 'Binds' : $answer;
        }
        $editedpairs[] = [str_ireplace('acupunture', 'acupuncture', $item), $answer];
    }
    foreach ([0, 1] as $column) {
        if (count(array_unique(array_column($editedpairs, $column))) < count(array_unique(array_column($pairs, $column)))) {
            $editedpairs = $pairs;
            break;
        }
    }

    return [$instruction, $editedpairs, $feedback, $topic, $context];
}
