<?php
// This file is part of Moodle - http://moodle.org/.

defined('MOODLE_INTERNAL') || die();

[$gaps, $draftsbygap, $shortlist, $remaining, $pool] = block_myprogress_foundations_later_shortlist(
    $directory, $examnumber, $savedquestions, $candidates, $topics, $outlineareas
);
$copycount = array_sum(array_map('count', $shortlist));
$renderlaterrows = static function (array $rows) use ($savedquestions, $route, $lang, $copy): void {
    ?>
    <ul class="fom-bank__list">
        <?php foreach ($rows as $row): ?>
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
                <div class="fom-bank__card-actions">
                    <button type="submit" form="foundations-later-copy" name="copyquestion" value="<?php echo s($qid); ?>"><?php
                        echo s($copy('Copy as draft', 'Copiar como borrador')); ?></button>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
    <?php
};
?>
<section class="fom-bank__panel" id="foundations-later-questions" aria-labelledby="foundations-later-questions-title">
    <div class="fom-bank__section-heading">
        <h3 id="foundations-later-questions-title"><?php echo s($copy("Questions in later exams for $examlabel",
            "Preguntas de exámenes posteriores para el $examlabel")); ?></h3>
        <div class="fom-bank__links">
            <a href="<?php echo (new moodle_url($pageurl, ['panel' => 'exam'], 'foundations-exam-title'))->out(); ?>"><?php
                echo s($copy('Back to inventory', 'Volver al inventario')); ?></a>
            <a href="<?php echo (new moodle_url($pageurl, ['statusfilter' => 'examdraft'], 'foundations-saved-drafts'))->out(); ?>"><?php
                echo s($copy('Review drafts', 'Revisar borradores')); ?></a>
        </div>
    </div>
    <form id="foundations-later-copy" method="post" action="<?php echo $laterquestionsurl->out(); ?>">
        <input type="hidden" name="sesskey" value="<?php echo s(sesskey()); ?>">
        <input type="hidden" name="action" value="copylaterdrafts">
        <?php if ($copycount > 0): ?>
            <button type="submit"><?php
                echo s($copy("Copy $copycount questions as drafts", "Copiar $copycount preguntas como borradores")); ?></button>
        <?php endif; ?>
    </form>
    <?php if (!$gaps): ?>
        <p><?php echo s($copy('This exam has no open classified slots.', 'Este examen no tiene cupos de clasificación pendientes.')); ?></p>
    <?php endif; ?>
    <?php foreach ($gaps as $group => $gap): ?>
        <h4><?php echo s($methods[$group] ?? $domains[$group]); ?></h4>
        <?php
        $suggestions = $shortlist[$group];
        $listed = count($suggestions);
        $assigned = $draftsbygap[$group] ?? 0;
        $suggestedids = array_column(array_column($suggestions, 'question'), 'questionId');
        $alternatives = array_filter($pool[$group] ?? [], static fn(array $row): bool =>
            !in_array($row['question']['questionId'], $suggestedids, true));
        ?>
        <p><?php echo s($copy("Open slots: $gap · Assigned drafts: $assigned · Suggestions: $listed",
            "Cupos pendientes: $gap · Borradores asignados: $assigned · Sugerencias: $listed")); ?></p>
        <?php if (!$remaining[$group]): ?>
            <p><?php echo s($copy('The assigned drafts cover this group. You can still copy alternatives for review.',
                'Los borradores asignados cubren este grupo. Puedes copiar alternativas para revisarlas.')); ?></p>
        <?php endif; ?>
        <?php if ($listed): ?>
            <?php $renderlaterrows($suggestions); ?>
        <?php endif; ?>
        <?php if ($alternatives): ?>
            <details class="fom-bank__filters"<?php echo $listed === 0 ? ' open' : ''; ?>>
                <summary><?php echo s($copy('Other eligible questions', 'Otras preguntas compatibles')); ?>
                    (<?php echo count($alternatives); ?>)</summary>
                <?php $renderlaterrows($alternatives); ?>
            </details>
        <?php elseif (!$listed): ?>
            <p><?php echo s($copy('No eligible questions found for this group.', 'No se encontraron preguntas compatibles para este grupo.')); ?></p>
        <?php endif; ?>
    <?php endforeach; ?>
</section>
