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
function block_myprogress_foundations_published_cases(string $directory): array {
    $cases = [];
    foreach (glob("$directory/case-*.json") ?: [] as $file) {
        $snapshot = json_decode((string)file_get_contents($file), true);
        $id = substr(basename($file), 5, -5);
        if (isset($snapshot['published'], $snapshot['title']['en'], $snapshot['title']['es'])
                && !empty($snapshot['questions'])) {
            $cases[$id] = $snapshot;
        }
    }
    return $cases;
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
            $history = $lang === 'en'
                ? preg_replace('/\b\d+(?=-year-old\b)/', (string)$fields['age'], $history, 1)
                : preg_replace('/\b\d+(?= años\b)/u', (string)$fields['age'], $history, 1);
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

/** Return the six questions for Clinical Cases Exam 1 and their current approval status. */
function block_myprogress_foundations_clinical_exam_one(array $cases, array $bank, string $directory): array {
    $items = [];
    foreach (BLOCK_MYPROGRESS_FOUNDATIONS_CLINICAL_EXAM_ONE_CASES as $caseid) {
        $case = $cases[$caseid];
        $context = block_myprogress_foundations_clinical_exam_details($directory, $caseid, $case)['context'];
        foreach ($case['questions'] as $id => $seed) {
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
                    'en' => $question['en']['prompt'] ?? $seed['prompt'],
                    'es' => $question['es']['prompt'] ?? $seed['translations']['es']['prompt'],
                ],
                'context' => $context,
                'revision' => $revision,
                'question' => $approved ? array_replace($question, ['caseContext' => $context]) : null,
            ];
        }
    }
    return $items;
}
