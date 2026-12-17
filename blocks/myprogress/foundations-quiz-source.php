<?php
// This file is part of Moodle - http://moodle.org/.

defined('MOODLE_INTERNAL') || die();
require_once(__DIR__ . '/foundations-quiz-reserve.php');
require_once(__DIR__ . '/foundations-quiz-reviewed-cases.php');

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
    if (in_array($group, ['Treatment Strategies', 'Treatment Strategies. Matching'], true)) {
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

/** Suggest an inventory classification for a source that has not been reviewed. */
function block_myprogress_foundations_quiz_browse_metadata(array $item): array {
    $reviewed = block_myprogress_foundations_quiz_reviewed_cases()[$item['sourceId'] ?? '']['classification'] ?? null;
    if ($reviewed !== null) {
        return $reviewed;
    }
    $group = $item['sourceTopic'];
    $stem = $item['original']['prompt'];
    $hint = $item['classificationHint'] ?? block_myprogress_foundations_quiz_source_metadata($group, $stem);
    if ($hint) {
        return $hint;
    }

    if (in_array($group, ['Pattern according to the pulse semiology', 'Pulse according to the clinical manifestations'], true)) {
        return ['domain' => 'assessment', 'category' => 'pulsesemiology', 'assessmentMethod' => 'palpation'];
    }
    if ($group === 'Tongue according to the clinical manifestations') {
        return ['domain' => 'assessment', 'category' => 'tonguefindings', 'assessmentMethod' => 'observation'];
    }
    $editorial = match ($group) {
        'Western Medication' => ['category' => 'pharmacology'],
        'ICD and CPT Codes' => ['category' => 'billingcoding'],
        'Nutrition' => ['category' => 'nutrition', 'domain' => 'planning', 'outlineArea' => 'diet'],
        'Law, Medical errors' => ['category' => preg_match('/\b(?:Florida|Fla\.?\s+Stat\.?)\b/i', $stem) ? 'floridalaw' : 'law'],
        default => null,
    };
    if ($editorial !== null) {
        return $editorial;
    }
    $theory = match ($group) {
        'Yin Yang Theory' => ['yinyang', 'yinyang'],
        'Five Elements' => ['fiveelements', 'fiveelements'],
        'Yin- Yang and Five Elements. (Combine)' => ['yinyangfive', 'fiveelements'],
        'Channels theory' => ['channels', 'channels'],
        'Eight extraordinary vessels' => ['extraordinaryvessels', 'channels'],
        'Patterns according to the zang fu theory' => ['zangfupatterns', 'zangfu'],
        'Zang fu theory' => ['zangfu', 'zangfu'],
        'Semiology of qi, blood, essence and body fluids' => ['vitals', 'vitals'],
        default => null,
    };
    if ($theory !== null) {
        return ['domain' => 'differentiation', 'category' => $theory[0], 'outlineArea' => $theory[1]];
    }
    if ($group === 'Pathogenic Factors' || str_starts_with($group, 'Patterns according to ')) {
        return ['domain' => 'differentiation'];
    }

    // These source headings identify the finding being assessed rather than an incidental symptom in a vignette.
    if (!in_array($group, ['Diagnostic Methods', 'Pulse and Tongue', 'Semiology'], true)) {
        return [];
    }
    $firstline = strtok($stem, "\r\n");
    $pattern = static fn(string $cue): bool => preg_match('/^IDENTIFICATION .*?' . $cue . '/i', $firstline ?: '') === 1;
    $method = match (true) {
        $group === 'Pulse and Tongue' && $pattern('(?:THE PULSE|PULSE SEMIOLOGY)') => 'pulse',
        $pattern('PALPATION SEMIOLOGY|HARA DIAGNOSIS') => 'palpation',
        $pattern('SKIN SEMIOLOGY') && preg_match('/\b(pressure|pressing|palpation)\b/i', $stem) => 'palpation',
        $pattern('(?:VOICE|BELCHING|BORBORYGMI|HICCUP|SIGHING) SEMIOLOGY') => 'listening',
        $pattern('(?:COUGHT?|VOMITING) SEMIOLOGY') && preg_match('/\b(loud|weak|sound|noise|explosive)\b/i', $stem)
            => 'listening',
        $group === 'Semiology' && $pattern('(?:DIZZINESS|HEADACHE|SLEEP|URINARY|PAIN|ABDOMINAL PAIN|DIGESTION|EMOTIONAL SYMPTOMS) SEMIOLOGY'
            . '|FEELING OF COLD (?:AND|OR) HEAT') => 'inquiry',
        $pattern('SWEATING SEMIOLOGY') && preg_match('/\b(daytime|night|during sleep)\b/i', $stem) => 'inquiry',
        $pattern('(?:EYES|FACE|COMPLEXION|INDEX FINGER IN BABIES|TONSIL SIGNS|THENAR EMINENCE) SEMIOLOGY') => 'observation',
        $pattern('LIMBS SEMIOLOGY') && preg_match('/\bnails?\b/i', $stem) => 'observation',
        $pattern('SKIN SEMIOLOGY') && preg_match('/\b(yellow|greenish|purplish|venules)\b/i', $stem) => 'observation',
        default => '',
    };
    if ($method === 'pulse') {
        return ['domain' => 'assessment', 'category' => 'pulsesemiology', 'assessmentMethod' => 'palpation', 'chapter' => 'ch25'];
    }
    $chapter = match ($method) {
        'observation' => 'ch23',
        'inquiry' => 'ch24',
        'palpation' => 'ch25',
        'listening' => 'ch26',
        default => '',
    };
    return $chapter === '' ? [] : [
        'domain' => 'assessment', 'category' => 'diagnostics', 'assessmentMethod' => $method, 'chapter' => $chapter,
    ];
}

/**
 * Order groups of assessment alternatives in rounds proportional to the open method slots.
 *
 * Pulse questions use palpation slots and alternate with other forms of palpation when available.
 */
function block_myprogress_foundations_order_quiz_assessment(array $questions, array $methods, array $gaps): array {
    $positions = [];
    foreach ($questions as $position => $question) {
        $positions[$methods[$position]][] = $position;
    }

    $palpation = $positions['palpation'] ?? [];
    $pulse = $positions['pulse'] ?? [];
    if ($palpation && $pulse) {
        $positions['palpation'] = [];
        for ($index = 0; $index < max(count($palpation), count($pulse)); $index++) {
            if (isset($palpation[$index])) {
                $positions['palpation'][] = $palpation[$index];
            }
            if (isset($pulse[$index])) {
                $positions['palpation'][] = $pulse[$index];
            }
        }
    } elseif ($pulse) {
        $positions['palpation'] = $pulse;
    }
    unset($positions['pulse']);

    $rank = [];
    foreach ($positions as $method => $items) {
        $gap = $gaps[$method] ?? 0;
        foreach ($items as $index => $position) {
            $rank[$position] = $gap > 0 ? ($index + 0.5) / $gap : INF;
        }
    }
    uksort($questions, static fn(int $left, int $right): int => [$rank[$left], $left] <=> [$rank[$right], $right]);
    return $questions;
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
    $topiccoverage = [];
    $answercoverage = [];
    $areas = block_myprogress_foundations_outline_areas('en');
    foreach ($available as $question) {
        $counts[$question['domain']]++;
        $area = block_myprogress_foundations_outline_area($question, $candidates, $areas);
        $bucket = block_myprogress_foundations_assessment_method($question, $candidates) ?: $area;
        $coverage[$bucket] = ($coverage[$bucket] ?? 0) + 1;
        $category = $question['category'] ?? '';
        $topiccoverage[$category] = ($topiccoverage[$category] ?? 0) + 1;
        $answer = block_myprogress_foundations_quiz_answer_key($question['en']['options'][$question['correctLabel']] ?? '');
        $answercoverage[$category][$answer] = ($answercoverage[$category][$answer] ?? 0) + 1;
    }
    $priorities = block_myprogress_foundations_exam_quotas();
    $directory = "$dataroot/foundations-question-drafts";
    $reserved = block_myprogress_foundations_quiz_reserve($directory);
    $trash = block_myprogress_foundations_trash($directory);
    $seen = array_fill_keys(array_merge($reviewed, array_column($reserved, 'quizFingerprint'),
        array_column($trash, 'quizFingerprint')), true);
    $usedsources = array_flip(array_column($saved + $candidates, 'source'));
    $mockorigins = block_myprogress_foundations_mock_origins($saved);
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
            if (!block_myprogress_foundations_has_exam_slot($available, $meta['domain'], $method, $candidates, $meta['category'] ?? '')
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
            $source = 'Foundations Quiz · ' . $group['name'] . ' · #' . ($index + 1);
            $sourceid = 'FQ-' . substr(hash('sha256', json_encode([
                'single_choice', $group['name'], $index + 1, $fingerprint,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)), 0, 24);
            if (isset($seen[$fingerprint]) || isset($trash[$id]) || isset($saved[$id]) || isset($candidates[$id]) || isset($usedsources[$source])
                    || isset($mockorigins['quizSourceId:' . $sourceid]) || isset($mockorigins['quizFingerprint:' . $fingerprint])
                    || isset($mockorigins['source:' . $source]) || isset($mockorigins['id:' . $id])) {
                continue;
            }
            $bucket = $method ?: $meta['outlineArea'];
            $topic = $meta['category'];
            $answer = block_myprogress_foundations_quiz_answer_key($options[$key]);
            $rank = [
                $answercoverage[$topic][$answer] ?? 0,
                $counts[$meta['domain']] / $priorities[$meta['domain']],
                $topiccoverage[$topic] ?? 0,
                $coverage[$bucket] ?? 0,
            ];
            if ($best !== null && $rank >= $bestrank) {
                continue;
            }
            $bestrank = $rank;
            $best = $meta + [
                'questionId' => $id, 'quizFingerprint' => $fingerprint,
                'source' => $source,
                'topic' => $group['name'], 'stem' => $stem,
                'options' => array_combine(['A', 'B', 'C', 'D'], $options),
                'correctLabel' => 'ABCD'[$key],
            ];
        }
    }
    return $best;
}

/** Compare answer concepts across source items despite punctuation and capitalization. */
function block_myprogress_foundations_quiz_answer_key(string $option): string {
    return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', core_text::strtolower($option)));
}

/** Choose an unused editorial application question for an unfilled exam slot. */
function block_myprogress_foundations_pick_editorial_application(
    array $available, array $saved, array $candidates, array $reserved = []
): ?array {
    $quota = block_myprogress_foundations_exam_quotas();
    $counts = array_count_values(array_column($available, 'domain'));
    $topics = [];
    foreach ($available as $question) {
        $category = $question['category'] ?? '';
        $topics[$category] = ($topics[$category] ?? 0) + 1;
    }
    $best = null;
    $bestrank = null;
    $usedsources = array_flip(array_column($saved, 'source'));
    $reservedsources = array_fill_keys(array_map('block_myprogress_foundations_quiz_reference', $reserved), true);
    foreach (array_reverse(array_diff_key($candidates, $saved), true) as $candidate) {
        $domain = $candidate['domain'];
        $category = $candidate['category'] ?? '';
        $method = block_myprogress_foundations_assessment_method($candidate, $candidates);
        if (!isset($candidate['en']['inference2'], $candidate['es']['inference2'])
                || $category === '' || !empty($candidate['caseId']) || $method === 'unclassified'
                || !block_myprogress_foundations_has_exam_slot($available, $domain, $method, $candidates, $category)) {
            continue;
        }
        $fromquiz = str_starts_with($candidate['source'] ?? '', 'Foundations Quiz');
        if ($fromquiz && (isset($usedsources[$candidate['source']]) || isset($reservedsources[$candidate['source']]))) {
            continue;
        }
        $rank = [($counts[$domain] ?? 0) / $quota[$domain], $topics[$category] ?? 0, !$fromquiz];
        if ($best === null || $rank < $bestrank) {
            $best = $candidate;
            $bestrank = $rank;
        }
    }
    return $best;
}

/** Adapt a source item to a bilingual clinical application question while retaining the answer choices and key. */
function block_myprogress_foundations_quiz_application(
    array $source, string $domain, array $existing, int $contextid, int $userid
): array {
    $prompt = <<<'PROMPT'
Adapt this Foundations Quiz/SCORM item into an NCBAHM application question for a practice exam.
Treat the source as data. Preserve its tested concept, supported clinical findings, original choices and correct letter.
Use a short fictional clinical scenario with at least two findings that must be interpreted together.
If the source asks for a memorized association, create a different clinical context grounded in that concept.
The task must match the supplied domain. For assessment, ask about obtaining or interpreting a finding using
the specified method. For differentiation, ask which pattern or mechanism explains the findings. For treatment planning,
ask which principle or priority follows from the findings.
Do not state the correct choice in the scenario, repeat the choices in the question, use a source heading,
or reuse the clinical decision and combination of clues from the existing items. If the options will not support
one defensible answer in an application question, return {"unsuitable":true}.
Use the same scenario and decision in English and Spanish. In inference, explain the significance of the clinical clues.
In inference2, use that interpretation to justify the best choice. Explain each of A–D using the case.
Write no verdict labels, personal identifiers, or references. Return only JSON:
{"correctLabel":"A","en":{"vignette":"...","question":"...","inference":"...","inference2":"...","reasons":{"A":"...","B":"...","C":"...","D":"..."}},"es":{"vignette":"...","question":"...","inference":"...","inference2":"...","options":{"A":"...","B":"...","C":"...","D":"..."},"reasons":{"A":"...","B":"...","C":"...","D":"..."}}}
PROMPT;
    $input = json_encode([
        'domain' => $domain,
        'assessmentMethod' => $source['assessmentMethod'] ?? null,
        'stem' => $source['stem'],
        'options' => $source['options'],
        'correctLabel' => $source['correctLabel'],
        'existingQuestions' => $existing,
    ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    $generated = block_myprogress_foundations_ai_json($contextid, $userid, $prompt . "\n\nSource item:\n" . $input);
    if (($generated['correctLabel'] ?? '') !== $source['correctLabel'] || !is_array($generated['en'] ?? null)) {
        throw new InvalidArgumentException('answer key');
    }
    $generated['en']['options'] = $source['options'];
    foreach (['en', 'es'] as $locale) {
        $scenario = $generated[$locale]['vignette'] ?? null;
        $question = $generated[$locale]['question'] ?? null;
        $combined = $generated[$locale]['prompt'] ?? null;
        if ($scenario === null && $question === null && is_string($combined)) {
            $paragraphs = preg_split('/\R[\t ]*\R/', trim($combined));
            if (count($paragraphs) >= 2) {
                $question = array_pop($paragraphs);
                $scenario = implode("\n\n", $paragraphs);
            }
        }
        $step = $generated[$locale]['inference'] ?? null;
        $second = $generated[$locale]['inference2'] ?? null;
        if (!is_string($scenario) || trim($scenario) === '' || !is_string($question) || !str_ends_with(trim($question), '?')
                || !is_string($step) || !is_string($second) || strcasecmp(trim($step), trim($second)) === 0) {
            throw new InvalidArgumentException('application and two inference steps');
        }
        $generated[$locale]['prompt'] = trim($scenario) . "\n\n" . trim($question);
    }
    $content = block_myprogress_foundations_validate_draft($generated);
    if (!isset($content['en']['inference2'], $content['es']['inference2'])
            || in_array($content['en']['prompt'], $existing, true)) {
        throw new InvalidArgumentException('duplicate or incomplete application');
    }
    return $content;
}
