<?php
// This file is part of Moodle - http://moodle.org/.

defined('MOODLE_INTERNAL') || die();

[$gaps, $draftsbygap, $shortlist, $remaining, $pool, $readydrafts] = block_myprogress_foundations_later_shortlist(
    $directory, $examnumber, $savedquestions, $candidates, $topics, $outlineareas, $findtopic
);
$copycount = min(array_sum(array_map('count', $shortlist)), BLOCK_MYPROGRESS_FOUNDATIONS_REVIEW_BATCH_SIZE);
[$focus, $value] = $findtopic === '' ? ['', ''] : explode(':', $findtopic, 2);
$focuslabel = match ($focus) {
    'domain' => $domains[$value] ?? '',
    'method' => $methods[$value] ?? '',
    'outline' => $alloutlineareas[$value] ?? '',
    'topic' => $editorialtopics[$value] ?? '',
    default => '',
};
$quiznexturl = new moodle_url($pageurl, ['panel' => 'quizbank', 'quizavailable' => $focus === 'topic' ? 0 : 1,
    'quizcoverage' => 'mixed'] + ($findtopic === '' ? [] : ['quiztopic' => $findtopic]), 'foundations-quiz-results');
$manualparams = match (true) {
    $focus === 'outline' && isset($planningtargets[$value]) => ['planningfocus' => $value],
    $focus === 'topic' && isset($editorialtopics[$value]) => ['editorialtopic' => $value],
    default => [],
};

$renderlaterrows = static function (array $rows) use ($savedquestions, $route, $lang, $copy, $examnumber): void {
    ?>
    <ul class="fom-bank__list">
        <?php foreach ($rows as $row): ?>
            <?php
            $question = $row['question'];
            $number = $row['exam'];
            $reserve = $number === 0;
            $qid = $question['questionId'];
            $url = isset($savedquestions[$qid])
                ? new moodle_url($route, ['lang' => $lang, 'exam' => $reserve ? $examnumber : $number, 'draft' => $qid], 'foundations-preview')
                : new moodle_url($route, ['lang' => $lang, 'exam' => $number, 'panel' => 'exam',
                    'topicfilter' => $question['category'] ?? ''], 'foundations-exam-questions');
            ?>
            <li>
                <a href="<?php echo $url->out(); ?>"><?php echo s($question['topic']); ?></a>
                · <?php echo s(match (true) {
                    $reserve => $copy('Draft reserve', 'Reserva de borradores'),
                    $row['released'] => $copy("Exam $number published", "Examen $number publicado"),
                    default => $copy("Exam $number in preparation", "Examen $number en preparación"),
                }); ?>
                <div><?php echo s($question[$lang]['prompt']); ?></div>
                <div class="fom-bank__card-actions">
                    <button type="submit" form="foundations-later-copy" name="copyquestion" value="<?php echo s($qid); ?>"><?php
                        echo s($reserve ? $copy('Assign for review', 'Asignar para revisión')
                            : $copy('Copy as draft', 'Copiar como borrador')); ?></button>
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
            <a href="<?php echo $quiznexturl->out(); ?>"><?php echo s($copy('Search Quiz / SCORM', 'Buscar en Quiz / SCORM')); ?></a>
            <?php if ($manualparams && !$exampublished && $counts['planning'] < $quotas['planning']): ?>
                <a href="<?php echo (new moodle_url($pageurl, ['manual' => 1] + $manualparams, 'foundations-draft-editor'))->out(); ?>">
                    <?php echo s($copy('Write a draft', 'Redactar borrador')); ?></a>
            <?php endif; ?>
            <a href="<?php echo (new moodle_url($pageurl, ['panel' => 'exam'], 'foundations-exam-title'))->out(); ?>"><?php
                echo s($copy('Back to inventory', 'Volver al inventario')); ?></a>
            <a href="<?php echo (new moodle_url($pageurl, ['statusfilter' => 'examdraft'], 'foundations-saved-drafts'))->out(); ?>"><?php
                echo s($copy('Review drafts', 'Revisar borradores')); ?></a>
        </div>
    </div>
    <?php if ($focuslabel !== ''): ?>
        <p><strong><?php echo s($focuslabel); ?></strong> · <a href="<?php echo $findlaterquestions()->out(); ?>"><?php
            echo s($copy('Show all open groups', 'Ver todos los grupos pendientes')); ?></a></p>
    <?php endif; ?>
    <?php if ($preparedbatchfile !== '' && is_readable($preparedbatchfile) && !$exampublished): ?>
        <form method="post" action="<?php echo $findlaterquestions()->out(); ?>">
            <input type="hidden" name="sesskey" value="<?php echo s(sesskey()); ?>">
            <input type="hidden" name="action" value="copylaterdrafts">
            <button type="submit" name="loadprepared" value="1"><?php
                echo s($copy('Load 10 drafts for Exam 7', 'Cargar 10 borradores del Examen 7')); ?></button>
        </form>
    <?php endif; ?>
    <form id="foundations-later-copy" method="post" action="<?php echo $laterquestionsurl->out(); ?>">
        <input type="hidden" name="sesskey" value="<?php echo s(sesskey()); ?>">
        <input type="hidden" name="action" value="copylaterdrafts">
        <?php if ($copycount > 0): ?>
            <button type="submit"><?php
                echo s($copy("Prepare $copycount drafts for review", "Preparar $copycount borradores para revisar")); ?></button>
        <?php endif; ?>
    </form>
    <?php if (!$gaps): ?>
        <p><?php echo s($findtopic === '' ? $copy('This exam has no open classified slots.',
            'Este examen no tiene cupos de clasificación pendientes.') : $copy('The selected group has no open slots in this exam.',
            'El grupo seleccionado no tiene cupos pendientes en este examen.')); ?></p>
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
        <?php if (!empty($readydrafts[$group])): ?>
            <details class="fom-bank__filters" open>
                <summary><?php echo s($copy('Review assigned drafts for this group', 'Revisar borradores asignados para este grupo')); ?></summary>
                <ul class="fom-bank__list">
                    <?php foreach (array_slice($readydrafts[$group], 0, BLOCK_MYPROGRESS_FOUNDATIONS_REVIEW_BATCH_SIZE) as $question): ?>
                        <li><a href="<?php echo (new moodle_url($pageurl, ['draft' => $question['questionId']],
                            'foundations-preview'))->out(); ?>"><?php echo s($question['topic']); ?></a>
                            <div><?php echo s($question[$lang]['prompt']); ?></div></li>
                    <?php endforeach; ?>
                </ul>
                <?php if (count($readydrafts[$group]) > BLOCK_MYPROGRESS_FOUNDATIONS_REVIEW_BATCH_SIZE): ?>
                    <a href="<?php echo (new moodle_url($pageurl, ['statusfilter' => 'examdraft'] + (isset($methodtargets[$group])
                        ? ['methodfilter' => $group] : ['domainfilter' => $group]), 'foundations-saved-drafts'))->out(); ?>"><?php
                        echo s($copy('Open the full review list', 'Abrir la lista completa de revisión')); ?></a>
                <?php endif; ?>
            </details>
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
        <?php elseif (!$listed && $remaining[$group] > 0): ?>
            <?php
            $quizfocus = $findtopic !== '' ? $findtopic : (isset($methodtargets[$group]) ? "method:$group" : "domain:$group");
            $groupquiz = new moodle_url($quiznexturl, ['quiztopic' => $quizfocus], 'foundations-quiz-results');
            ?>
            <p><?php echo s($copy('This group still needs candidates.', 'Este grupo todavía necesita candidatas.')); ?>
                <a href="<?php echo $groupquiz->out(); ?>"><?php echo s($copy('Search this group in Quiz / SCORM',
                    'Buscar este grupo en Quiz / SCORM')); ?></a></p>
        <?php endif; ?>
    <?php endforeach; ?>
</section>
