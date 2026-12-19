<?php
// This file is part of Moodle - http://moodle.org/.

defined('MOODLE_INTERNAL') || die();

const BLOCK_MYPROGRESS_FOUNDATIONS_CLINICAL_EXAM_ONE = 'clinical-exam-1';
const BLOCK_MYPROGRESS_FOUNDATIONS_CLINICAL_EXAM_ONE_CASES = ['epigastric-cold', 'night-waking'];
const BLOCK_MYPROGRESS_FOUNDATIONS_CLINICAL_EXAM_ONE_TITLE = [
    'en' => 'Clinical Cases Exam 1',
    'es' => 'Examen de casos clínicos 1',
];

/** Load the editorial case catalogue. Student pages use only published snapshots. */
function block_myprogress_foundations_clinical_catalogue(string $directory): array {
    $cases = json_decode(require(__DIR__ . '/foundations-clinical-cases.php'), true, 32, JSON_THROW_ON_ERROR);
    foreach (glob("$directory/clinical-draft-*.json") ?: [] as $file) {
        $id = substr(basename($file), strlen('clinical-draft-'), -5);
        $case = json_decode((string)file_get_contents($file), true);
        if (isset($case['title']['en'], $case['title']['es'], $case['history']['en'], $case['history']['es'], $case['source'])) {
            $cases[$id] = $case + ['questions' => []];
        }
    }
    return $cases;
}

/** Find published clinical cases in the private question bank directory. */
function block_myprogress_foundations_published_cases(string $directory, string $destination = 'clinical'): array {
    $cases = [];
    foreach (glob("$directory/case-*.json") ?: [] as $file) {
        $snapshot = json_decode((string)file_get_contents($file), true);
        $id = substr(basename($file), 5, -5);
        if (($snapshot['destination'] ?? 'clinical') === $destination
                && isset($snapshot['published'], $snapshot['title']['en'], $snapshot['title']['es'])
                && !empty($snapshot['questions'])) {
            $cases[$id] = $snapshot;
        }
    }
    uasort($cases, static fn(array $a, array $b): int => ($a['number'] ?? PHP_INT_MAX) <=> ($b['number'] ?? PHP_INT_MAX));
    return $cases;
}

/** Create one numbered case with its candidate questions in the same private draft. */
function block_myprogress_foundations_create_clinical_case(string $directory, string $caseid, array $case): void {
    $lock = \core\lock\lock_config::get_lock_factory('block_myprogress_foundations_clinical')->get_lock('case-number', 10);
    if (!$lock) {
        throw new RuntimeException('clinical case number lock');
    }
    try {
        $case['number'] = max(block_myprogress_foundations_clinical_numbers(
            block_myprogress_foundations_clinical_catalogue($directory))) + 1;
        block_myprogress_foundations_write_draft($directory, "clinical-draft-$caseid", $case, '');
    } finally {
        $lock->release();
    }
}

/** Reserve the original two case numbers and assign numbers to earlier custom cases. */
function block_myprogress_foundations_clinical_numbers(array $cases): array {
    $numbers = array_combine(BLOCK_MYPROGRESS_FOUNDATIONS_CLINICAL_EXAM_ONE_CASES, [1, 2]);
    foreach (array_diff_key($cases, $numbers) as $caseid => $case) {
        if (isset($case['number']) && !in_array($case['number'], $numbers, true)) {
            $numbers[$caseid] = $case['number'];
        }
    }
    $number = 3;
    foreach (array_diff_key($cases, $numbers) as $caseid => $case) {
        while (in_array($number, $numbers, true)) {
            $number++;
        }
        $numbers[$caseid] = $number++;
    }
    asort($numbers);
    return $numbers;
}

/** Resolve a case title in the numbered Foundations workflow. */
function block_myprogress_foundations_clinical_title(array $case, int $number): array {
    return [
        'en' => "Clinical Case $number · " . $case['title']['en'],
        'es' => "Caso clínico $number · " . $case['title']['es'],
    ];
}

/** Read separately edited clinical versions without changing the source bank. */
function block_myprogress_foundations_clinical_bank(array $bank, string $directory): array {
    foreach ($bank as $id => $question) {
        if (empty($question['caseId'])) {
            continue;
        }
        $path = "$directory/clinical-edit-$id.json";
        if (is_file($path)) {
            $bank[$id] = json_decode((string)file_get_contents($path), true, 32, JSON_THROW_ON_ERROR);
        }
    }
    return $bank;
}

/** Save a clinical-only revision while preventing changes during case publication. */
function block_myprogress_foundations_save_clinical_edit(string $directory, string $id, array $draft, string $revision): void {
    $lock = \core\lock\lock_config::get_lock_factory('block_myprogress_foundations_clinical')
        ->get_lock(BLOCK_MYPROGRESS_FOUNDATIONS_CLINICAL_EXAM_ONE, 10);
    if (!$lock) {
        throw new RuntimeException('clinical exam lock');
    }
    try {
        if (is_file("$directory/case-" . $draft['caseId'] . '.json')) {
            throw new DomainException('clinical case already published');
        }
        block_myprogress_foundations_write_draft($directory, "clinical-edit-$id", $draft, $revision);
    } finally {
        $lock->release();
    }
}

/** Return the approved questions linked to this case while retaining the catalogue order. */
function block_myprogress_foundations_case_questions(string $id, array $case, array $saved): array {
    $approved = array_filter($saved, static fn(array $question): bool =>
        ($question['caseId'] ?? '') === $id && $question['status'] === 'published'
    );
    return array_replace(array_intersect_key($case['questions'], $approved), $approved);
}

/** Count required and approved questions for a clinical case. */
function block_myprogress_foundations_case_progress(array $case, array $approved): array {
    $required = $case['questions'];
    $target = count($required) ?: 3;
    $count = $required ? count(array_intersect_key($required, $approved)) : count($approved);
    return [min($count, $target), $target];
}

/** Return the bilingual vignette as stored alongside each approved question. */
function block_myprogress_foundations_case_context(array $case): array {
    return ['title' => $case['title'], 'history' => $case['history']];
}

/** Load the few case details that can be edited for the combined exam. */
function block_myprogress_foundations_clinical_exam_details(string $directory, string $caseid, array $case): array {
    preg_match('/\b(\d+)-year-old\b/', $case['history']['en'], $agematch);
    $defaults = [
        'age' => isset($agematch[1]) ? (int)$agematch[1] : null,
        'duration' => $caseid === 'epigastric-cold'
            ? ['en' => 'Several months', 'es' => 'Varios meses'] : ['en' => '', 'es' => ''],
        'details' => ['en' => '', 'es' => ''],
    ];
    $path = "$directory/clinical-exam-details-$caseid.json";
    $raw = is_file($path) ? (string)file_get_contents($path) : '';
    $fields = (json_decode($raw, true) ?? []) + $defaults;
    $context = block_myprogress_foundations_case_context($case);
    foreach (['en', 'es'] as $lang) {
        $history = $context['history'][$lang];
        if ($fields['age'] !== $defaults['age'] && $fields['age'] !== null) {
            $pattern = $lang === 'en' ? '/\b\d+(?=-year-old\b)/' : '/\b\d+(?= años\b)/u';
            $history = preg_replace($pattern, (string)$fields['age'], $history, 1, $replacements);
            if (!$replacements) {
                $history .= "\n\n" . ($lang === 'en' ? 'Patient age (years): ' : 'Edad del paciente (años): ') . $fields['age'];
            }
        }
        if ($fields['duration'][$lang] !== $defaults['duration'][$lang]) {
            if ($caseid === 'epigastric-cold') {
                $history = str_replace($lang === 'en' ? 'several months of ' : 'varios meses de ', '', $history);
            }
            if ($fields['duration'][$lang] !== '') {
                $history .= "\n\n" . ($lang === 'en' ? 'Symptom duration: ' : 'Tiempo de evolución: ') . $fields['duration'][$lang];
            }
        }
        if ($fields['details'][$lang] !== '') {
            $history .= "\n\n" . ($lang === 'en' ? 'Additional findings: ' : 'Datos adicionales: ') . $fields['details'][$lang];
        }
        $context['history'][$lang] = $history;
    }
    return ['fields' => $fields, 'context' => $context, 'revision' => $raw === '' ? '' : hash('sha256', $raw)];
}

/** Identify the reviewed version of a question together with the vignette it uses. */
function block_myprogress_foundations_clinical_exam_revision(array $question, array $context): string {
    return hash('sha256', serialize([$question, $context]));
}

/** Return the questions linked to clinical cases and their current approval status. */
function block_myprogress_foundations_clinical_items(array $cases, array $bank, string $directory): array {
    $items = [];
    $linked = [];
    foreach ($bank as $id => $question) {
        if (isset($cases[$question['caseId'] ?? ''])) {
            $linked[$question['caseId']][$id] = $question;
        }
    }
    foreach ($cases as $caseid => $case) {
        $context = block_myprogress_foundations_clinical_exam_details($directory, $caseid, $case)['context'];
        foreach ($case['questions'] + ($linked[$caseid] ?? []) as $id => $seed) {
            $question = $bank[$id] ?? null;
            $available = $question !== null && ($question['caseId'] ?? '') === $caseid;
            $revision = $available ? block_myprogress_foundations_clinical_exam_revision($question, $context) : '';
            $approvalpath = "$directory/clinical-approval-$id.json";
            $approval = is_file($approvalpath) ? json_decode((string)file_get_contents($approvalpath), true) : [];
            $approved = $available && (($approval['revision'] ?? '') === $revision
                || (($question['status'] ?? '') === 'published' && ($question['caseContext'] ?? []) === $context));
            $items[$id] = [
                'case' => $caseid,
                'domain' => $question['domain'] ?? $seed['domain'],
                'prompts' => [
                    'en' => $question['en']['prompt'] ?? $seed['prompt'] ?? '',
                    'es' => $question['es']['prompt'] ?? $seed['translations']['es']['prompt'] ?? '',
                ],
                'context' => $context,
                'revision' => $revision,
                'question' => $approved ? array_replace($question, ['caseContext' => $context]) : null,
            ];
        }
    }
    return $items;
}

/** Keep the original combined exam limited to its six designated questions. */
function block_myprogress_foundations_clinical_exam_one(array $cases, array $bank, string $directory): array {
    $original = array_intersect_key($cases, array_flip(BLOCK_MYPROGRESS_FOUNDATIONS_CLINICAL_EXAM_ONE_CASES));
    $required = array_merge(...array_column($original, 'questions'));
    return array_intersect_key(block_myprogress_foundations_clinical_items($original, $bank, $directory), $required);
}
