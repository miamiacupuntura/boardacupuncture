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

/** Identify the reviewed version of a question together with the vignette it uses. */
function block_myprogress_foundations_clinical_exam_revision(array $question, array $context): string {
    return hash('sha256', serialize([$question, $context]));
}

/** Return the six questions for Clinical Cases Exam 1 and their current approval status. */
function block_myprogress_foundations_clinical_exam_one(array $cases, array $bank, string $directory): array {
    $items = [];
    foreach (BLOCK_MYPROGRESS_FOUNDATIONS_CLINICAL_EXAM_ONE_CASES as $caseid) {
        $case = $cases[$caseid];
        $context = block_myprogress_foundations_case_context($case);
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
                'topic' => $question['topic'] ?? $seed['topic'],
                'revision' => $revision,
                'question' => $approved ? array_replace($question, ['caseContext' => $context]) : null,
            ];
        }
    }
    return $items;
}
