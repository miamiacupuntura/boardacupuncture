<?php
// This file is part of Moodle - http://moodle.org/.

defined('MOODLE_INTERNAL') || die();

[$gaps, $draftsbygap, $shortlist, $remaining] = block_myprogress_foundations_later_shortlist(
    $directory, $examnumber, $savedquestions, $candidates, $topics, $outlineareas
);
$copycount = array_sum(array_map('count', $shortlist));
?>
<section class="fom-bank__panel" id="foundations-later-questions" aria-labelledby="foundations-later-questions-title">
    <div class="fom-bank__section-heading">
        <h3 id="foundations-later-questions-title"><?php echo s($copy("Questions in later exams for $examlabel",
            "Preguntas de exámenes posteriores para el $examlabel")); ?></h3>
        <a href="<?php echo (new moodle_url($pageurl, ['panel' => 'exam'], 'foundations-exam-title'))->out(); ?>"><?php
            echo s($copy('Back to inventory', 'Volver al inventario')); ?></a>
    </div>
    <?php if ($copycount > 0): ?>
        <form method="post" action="<?php echo $laterquestionsurl->out(); ?>">
            <input type="hidden" name="sesskey" value="<?php echo s(sesskey()); ?>">
            <button type="submit" name="action" value="copylaterdrafts"><?php
                echo s($copy("Copy $copycount questions as drafts", "Copiar $copycount preguntas como borradores")); ?></button>
        </form>
    <?php endif; ?>
    <?php if (!$gaps): ?>
        <p><?php echo s($copy('This exam has no open classified slots.', 'Este examen no tiene cupos de clasificación pendientes.')); ?></p>
    <?php endif; ?>
    <?php foreach ($gaps as $group => $gap): ?>
        <h4><?php echo s($methods[$group] ?? $domains[$group]); ?></h4>
        <?php $listed = count($shortlist[$group]); $assigned = $draftsbygap[$group] ?? 0; ?>
        <p><?php echo s($copy("Open slots: $gap · Assigned drafts: $assigned · Suggestions: $listed",
            "Cupos pendientes: $gap · Borradores asignados: $assigned · Sugerencias: $listed")); ?></p>
        <?php if (!$remaining[$group]): ?>
            <p><?php echo s($copy('There is no room for additional drafts in this group.',
                'Este grupo ya tiene cubiertos los cupos para borradores adicionales.')); ?></p>
        <?php elseif (!$listed): ?>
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
