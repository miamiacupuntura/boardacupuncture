<?php
// This file is part of Moodle - http://moodle.org/.

defined('MOODLE_INTERNAL') || die();

$gaps = [];
if (!$exampublished && $counts['assessment'] < $quotas['assessment']) {
    foreach ($methodtargets as $method => $target) {
        if ($target > $methodcounts[$method]['published']) {
            $gaps[$method] = $target - $methodcounts[$method]['published'];
        }
    }
}
foreach (['differentiation', 'planning'] as $domain) {
    if (!$exampublished && $quotas[$domain] > $counts[$domain]) {
        $gaps[$domain] = $quotas[$domain] - $counts[$domain];
    }
}

$identities = static function (array $question): array {
    $keys = ['id:' . $question['questionId']];
    foreach (['quizSourceId', 'quizFingerprint'] as $field) {
        if (!empty($question[$field])) {
            $keys[] = $field . ':' . $question[$field];
        }
    }
    if (preg_match('/\AFoundations Quiz · .+ · #\d+\z/u', $question['source'] ?? '')) {
        $keys[] = 'source:' . $question['source'];
    }
    foreach (['en', 'es'] as $locale) {
        $text = trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', core_text::strtolower($question[$locale]['prompt'] ?? '')));
        if ($text !== '') {
            $keys[] = "$locale:$text";
        }
    }
    return array_fill_keys($keys, true);
};
$slot = static fn(array $question): string => $question['domain'] === 'assessment'
    ? block_myprogress_foundations_assessment_method($question, $candidates) : $question['domain'];
$seen = [];
$draftsbygap = [];
foreach ($examquestions as $question) {
    $seen += $identities($question);
}
foreach ($savedquestions as $question) {
    if ($question['status'] === 'draft' && ($question['reservedExam'] ?? $question['reviewExam'] ?? null) === $examnumber) {
        $seen += $identities($question);
        $group = $slot($question);
        $draftsbygap[$group] = ($draftsbygap[$group] ?? 0) + 1;
    }
}

$pool = [];
foreach ($comparisonquestions as $number => $questions) {
    if ($number <= $examnumber) {
        continue;
    }
    foreach ($questions as $question) {
        $group = $slot($question);
        if (!isset($gaps[$group]) || isset($trashrecords[$question['questionId']]) || !empty($question['mockOnly'])
                || array_intersect_key($identities($question), $seen)) {
            continue;
        }
        $area = $outlinearea($question);
        $category = $question['category'] ?? '';
        $pool[$group][] = [
            'question' => $question, 'exam' => $number, 'released' => $examsummaries[$number]['released'],
            'rank' => [
                $examsummaries[$number]['released'],
                $assessmentbucket($question) === 'pulse',
                $area === '' || str_starts_with($area, 'unknown'),
                !(isset($editorialtopics[$category]) && empty($topiccounts[$category]['published'])),
                $outlinecounts[$area]['published'] ?? 0,
                $number, $question['questionId'],
            ],
        ];
    }
}
foreach ($pool as &$rows) {
    usort($rows, static fn(array $left, array $right): int => $left['rank'] <=> $right['rank']);
}
unset($rows);

$shortlist = [];
$assessmentroom = $quotas['assessment'] - $counts['assessment'];
foreach ($gaps as $group => $gap) {
    $limit = isset($methodtargets[$group]) ? min($gap, $assessmentroom) : $gap;
    $shortlist[$group] = [];
    foreach ($pool[$group] ?? [] as $row) {
        if (count($shortlist[$group]) >= $limit) {
            break;
        }
        $keys = $identities($row['question']);
        if (!array_intersect_key($keys, $seen)) {
            $shortlist[$group][] = $row;
            $seen += $keys;
        }
    }
    if (isset($methodtargets[$group])) {
        $assessmentroom -= count($shortlist[$group]);
    }
}
?>
<section class="fom-bank__panel" id="foundations-later-questions" aria-labelledby="foundations-later-questions-title">
    <div class="fom-bank__section-heading">
        <h3 id="foundations-later-questions-title"><?php echo s($copy("Questions in later exams for $examlabel",
            "Preguntas de exámenes posteriores para el $examlabel")); ?></h3>
        <a href="<?php echo (new moodle_url($pageurl, ['panel' => 'exam'], 'foundations-exam-title'))->out(); ?>"><?php
            echo s($copy('Back to inventory', 'Volver al inventario')); ?></a>
    </div>
    <?php if (!$gaps): ?>
        <p><?php echo s($copy('This exam has no open classified slots.', 'Este examen no tiene cupos de clasificación pendientes.')); ?></p>
    <?php endif; ?>
    <?php foreach ($gaps as $group => $gap): ?>
        <h4><?php echo s($methods[$group] ?? $domains[$group]); ?></h4>
        <?php $listed = count($shortlist[$group]); $assigned = $draftsbygap[$group] ?? 0; ?>
        <p><?php echo s($copy("Open slots: $gap · Assigned drafts: $assigned · Suggestions: $listed",
            "Cupos pendientes: $gap · Borradores asignados: $assigned · Sugerencias: $listed")); ?></p>
        <?php if (!$listed): ?>
            <p><?php echo s($copy('No eligible questions found for this group.', 'No se encontraron preguntas compatibles para este grupo.')); ?></p>
        <?php else: ?>
            <ul class="fom-bank__list">
                <?php foreach ($shortlist[$group] as $row): ?>
                    <?php
                    $question = $row['question'];
                    $number = $row['exam'];
                    $qid = $question['questionId'];
                    $url = isset($savedquestions[$qid])
                        ? new moodle_url($route, ['lang' => $lang, 'exam' => $number, 'draft' => $qid], 'foundations-preview')
                        : new moodle_url($route, ['lang' => $lang, 'exam' => $number, 'panel' => 'exam',
                            'topicfilter' => $question['category'] ?? ''], 'foundations-exam-questions');
                    ?>
                    <li>
                        <a href="<?php echo $url->out(); ?>"><?php echo s($question['topic']); ?></a>
                        · <?php echo s($row['released'] ? $copy("Exam $number published", "Examen $number publicado")
                            : $copy("Exam $number in preparation", "Examen $number en preparación")); ?>
                        <div><?php echo s($question[$lang]['prompt']); ?></div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    <?php endforeach; ?>
</section>
