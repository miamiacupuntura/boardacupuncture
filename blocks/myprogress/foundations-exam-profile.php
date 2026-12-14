<?php
// This file is part of Moodle - http://moodle.org/.

defined('MOODLE_INTERNAL') || die();

$questions = $selectedsnapshot['questions'] ?? [];
$domaintitles = $spanish ? [
    'assessment' => 'I. Métodos de evaluación del paciente',
    'differentiation' => 'II. Mecanismos patológicos y diferenciación de patrones',
    'planning' => 'III. Planificación del tratamiento',
] : [
    'assessment' => 'I. Patient Assessment Methods',
    'differentiation' => 'II. Pathomechanisms and Pattern Differentiation',
    'planning' => 'III. Treatment Planning',
];
$methodtitles = $spanish ? [
    'observation' => 'Observación', 'listening' => 'Auscultación y olfacción', 'inquiry' => 'Interrogatorio', 'palpation' => 'Palpación',
] : [
    'observation' => 'Observation', 'listening' => 'Listening and smelling', 'inquiry' => 'Inquiry', 'palpation' => 'Palpation',
];
$catalogue = array_column(json_decode(require(__DIR__ . '/foundations-exam-candidates.php'), true, 32, JSON_THROW_ON_ERROR),
    null, 'questionId');
$domaincounts = array_count_values(array_column($questions, 'domain'));
$methodcounts = [];
$topiccounts = [];
$chaptercounts = [];
$linked = 0;
$bilingual = 0;
foreach ($questions as $question) {
    if ($method = block_myprogress_foundations_assessment_method($question, $catalogue)) {
        $methodcounts[$method] = ($methodcounts[$method] ?? 0) + 1;
    }
    $topic = $question['category'] ?? '';
    $topiccounts[$topic] = ($topiccounts[$topic] ?? 0) + 1;
    $chapter = block_myprogress_foundations_question_chapter($question, $catalogue);
    $chaptercounts[$chapter] = ($chaptercounts[$chapter] ?? 0) + 1;
    $linked += !empty($question['caseId']) || !empty($question['caseContext']['history']);
    try {
        block_myprogress_foundations_validate_draft($question);
        $bilingual++;
    } catch (InvalidArgumentException $failure) {
        // The audit counts only complete bilingual versions.
    }
}
$uncategorized = $spanish ? 'Sin clasificar' : 'Unclassified';
$sections = [
    [$spanish ? 'Dominios' : 'Domains', $domaintitles, $domaincounts, true],
    [$spanish ? 'Métodos de evaluación' : 'Assessment methods', $methodtitles + ['unclassified' => $uncategorized], $methodcounts, true],
    [$spanish ? 'Tópicos' : 'Topics', block_myprogress_foundations_exam_topics() + ['' => $uncategorized], $topiccounts, false],
    [$spanish ? 'Capítulos de Maciocia' : 'Maciocia chapters',
        block_myprogress_foundations_exam_chapters($language) + ['unclassified' => $uncategorized], $chaptercounts, false],
];
?>
<details class="foundations-exams__reference">
    <summary><?php echo $spanish ? 'Perfil y auditoría del examen' : 'Exam profile and audit'; ?></summary>
    <ul class="mt-2 mb-0">
        <li><?php echo s($spanish ? "Preguntas publicadas · " . count($questions) : "Published questions · " . count($questions)); ?></li>
        <li><?php echo s($spanish ? "Preguntas vinculadas a casos clínicos · $linked" : "Questions linked to clinical cases · $linked"); ?></li>
        <li><?php echo s($spanish ? "Preguntas bilingües completas · $bilingual" : "Complete bilingual questions · $bilingual"); ?></li>
    </ul>
</details>
<details class="foundations-exams__reference">
    <summary><?php echo $spanish ? 'Inventario de contenido del examen' : 'Exam content inventory'; ?></summary>
    <?php foreach ($sections as [$heading, $labels, $counts, $includezero]): ?>
        <?php $rows = $includezero ? $labels : array_intersect_key($labels, $counts); ?>
        <?php if ($rows): ?>
            <div class="foundations-exams__table" tabindex="0" role="region" aria-label="<?php echo s($heading); ?>">
                <table>
                    <thead><tr>
                        <th scope="col"><?php echo s($heading); ?></th>
                        <th scope="col"><?php echo $spanish ? 'Preguntas' : 'Questions'; ?></th>
                    </tr></thead>
                    <tbody>
                        <?php foreach ($rows as $key => $label): ?>
                            <tr><th scope="row"><?php echo s($label); ?></th><td><?php echo $counts[$key] ?? 0; ?></td></tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>
</details>
