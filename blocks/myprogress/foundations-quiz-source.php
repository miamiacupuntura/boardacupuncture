<?php
// This file is part of Moodle - http://moodle.org/.

defined('MOODLE_INTERNAL') || die();

/** Match the fingerprint used by the reviewed Quiz catalogue. */
function block_myprogress_foundations_quiz_fingerprint(array $question): string {
    $compact = static fn(string $text): string => trim(preg_replace('/\s+/u', ' ', $text));
    return hash('sha256', json_encode([
        $compact($question[0]), array_map($compact, $question[1]), $question[2],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
}

/** Classify eligible Quiz sources by what their prompts and options test. */
function block_myprogress_foundations_quiz_source_metadata(string $group, string $stem): array {
    if ($group === 'Pulse and Tongue' && preg_match('/PULSE .*?SEMIOLOGY/i', $stem)) {
        return ['domain' => 'assessment', 'category' => 'pulsesemiology', 'assessmentMethod' => 'palpation', 'chapter' => 'ch25'];
    }
    if ($group === 'Tongue according to the clinical manifestations' && str_contains($stem, 'TONGUE ACCORDING TO')) {
        return ['domain' => 'assessment', 'category' => 'tonguefindings', 'assessmentMethod' => 'observation', 'chapter' => 'ch23'];
    }
    if ($group === 'Five Elements' && preg_match('/(?:sound|odor|smell)\b/i', $stem)) {
        return ['domain' => 'assessment', 'category' => 'fiveelements', 'assessmentMethod' => 'listening', 'chapter' => 'ch26'];
    }
    if ($group === 'Treatment Strategies') {
        return ['domain' => 'planning', 'category' => 'strategies', 'outlineArea' => 'principles', 'chapter' => 'ch69'];
    }

    $topic = match ($group) {
        'Patterns according to the yin yang theory' => ['yinyangpatterns', 'yinyang', 'ch28'],
        'Patterns according to the five elements theory' => ['fiveelementspatterns', 'fiveelements', 'ch49'],
        'Patterns according to the eight principles' => ['eightprinciples', 'eightprinciples', 'ch30'],
        'Patterns according to the eight extraordinary channels' => ['extraordinarypatterns', 'channels', 'ch48'],
        'Patterns according to the six stages, four level and san jiao' => match (true) {
            str_contains($stem, 'ACCORDING TO THE SIX STAGES') => ['sixstages', 'sixstages', 'ch44'],
            str_contains($stem, 'ACCORDING TO THE FOUR LEVELS') => ['sixstages', 'fourlevels', 'ch45'],
            str_contains($stem, 'ACCORDING TO THE SAN JIAO') => ['sixstages', 'tripleburner', 'ch46'],
            default => [],
        },
        default => [],
    };
    return $topic ? [
        'domain' => 'differentiation', 'category' => $topic[0], 'outlineArea' => $topic[1], 'chapter' => $topic[2],
    ] : [];
}

/** Pick a source item that fills an available slot and favors unrepresented material. */
function block_myprogress_foundations_pick_quiz_source(
    string $dataroot, array $saved, array $candidates, array $reviewed, int $examnumber
): ?array {
    $uploaded = "$dataroot/foundations-quiz/question-bank.json";
    $bundled = __DIR__ . '/foundations-quiz-bank.php';
    $groups = is_readable($uploaded) ? json_decode((string)file_get_contents($uploaded), true) : [];
    if (!$groups && is_readable($bundled)) {
        $groups = json_decode(require($bundled), true);
    }
    if (!is_array($groups)) {
        return null;
    }
    $available = block_myprogress_foundations_exam_questions($saved, $examnumber);
    foreach ($saved as $id => $question) {
        if ($question['status'] === 'draft' && ($question['reservedExam'] ?? 0) === $examnumber) {
            $available[$id] = $question;
        }
    }
    $counts = array_fill_keys(array_keys(block_myprogress_foundations_exam_quotas()), 0);
    $coverage = [];
    $areas = block_myprogress_foundations_outline_areas('en');
    foreach ($available as $question) {
        $counts[$question['domain']]++;
        $area = block_myprogress_foundations_outline_area($question, $candidates, $areas);
        $bucket = block_myprogress_foundations_assessment_method($question, $candidates) ?: $area;
        $coverage[$bucket] = ($coverage[$bucket] ?? 0) + 1;
    }
    $priorities = block_myprogress_foundations_exam_quotas();
    $seen = array_fill_keys($reviewed, true);
    $best = null;
    $bestrank = null;
    foreach ($groups as $group) {
        if (!is_string($group['name'] ?? null) || !is_array($group['questions'] ?? null)) {
            continue;
        }
        foreach ($group['questions'] as $index => $question) {
            if (!is_array($question)) {
                continue;
            }
            [$stem, $options, $key] = $question + [null, [], null];
            if (!is_string($stem) || !is_int($key) || $key < 0 || $key > 3
                    || !is_array($options) || !array_is_list($options) || count($options) !== 4
                    || count(array_filter($options, 'is_string')) !== 4) {
                continue;
            }
            $meta = block_myprogress_foundations_quiz_source_metadata($group['name'], $stem);
            if (!$meta) {
                continue;
            }
            $method = $meta['assessmentMethod'] ?? '';
            if (!block_myprogress_foundations_has_exam_slot($available, $meta['domain'], $method, $candidates)
                    || preg_match('/\b(?:except|least likely|not correct|incorrect)\b/i', $stem)
                    || preg_grep('/\b(?:all of|none of|both|[A-D] and [A-D])\b/i', $options)) {
                continue;
            }
            $comparison = array_map(static fn(string $option): string =>
                core_text::strtolower(trim(preg_replace('/[.\s]+/u', ' ', $option))), $options);
            if (count(array_unique($comparison)) !== 4 || in_array('', $comparison, true)) {
                continue;
            }
            $fingerprint = block_myprogress_foundations_quiz_fingerprint([$stem, $options, $key]);
            $id = 'FOM-' . substr(hash('sha256', "Foundations Quiz:$fingerprint"), 0, 24);
            if (isset($seen[$fingerprint]) || isset($saved[$id]) || isset($candidates[$id])) {
                continue;
            }
            $bucket = $method ?: $meta['outlineArea'];
            $rank = [$coverage[$bucket] ?? 0, $counts[$meta['domain']] / $priorities[$meta['domain']]];
            if ($best !== null && $rank >= $bestrank) {
                continue;
            }
            $bestrank = $rank;
            $best = $meta + [
                'questionId' => $id, 'quizFingerprint' => $fingerprint,
                'source' => 'Foundations Quiz · ' . $group['name'] . ' · #' . ($index + 1),
                'topic' => $group['name'], 'stem' => $stem,
                'options' => array_combine(['A', 'B', 'C', 'D'], $options),
                'correctLabel' => 'ABCD'[$key],
            ];
        }
    }
    return $best;
}
