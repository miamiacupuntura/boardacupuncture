<?php
// This file is part of Moodle - http://moodle.org/.

defined('MOODLE_INTERNAL') || die();

$publishedcases = block_myprogress_foundations_published_cases($directory);
$studentcasesurl = new moodle_url('/blocks/myprogress/study-guide.php', [
    'area' => 'foundations', 'view' => 'exams', 'mode' => 'clinical', 'lang' => $lang,
]);
?>
<section class="fom-bank__panel fom-bank__builder" aria-labelledby="foundations-clinical-admin">
    <div class="fom-bank__section-heading">
        <h3 id="foundations-clinical-admin"><?php echo s($copy('Clinical Cases exam', 'Examen de casos clínicos')); ?></h3>
        <a href="<?php echo $studentcasesurl->out(); ?>"><?php echo s($copy('Student view', 'Vista del estudiante')); ?></a>
    </div>
    <section class="fom-bank__question mb-3" id="foundations-clinical-exam-one" aria-labelledby="foundations-clinical-exam-one-title">
        <h4 id="foundations-clinical-exam-one-title"><?php echo s($clinicalexamtitle); ?></h4>
        <p><strong><?php echo "$clinicalexamapproved / $clinicalexamtotal"; ?></strong>
            <?php echo s($copy('questions approved', 'preguntas aprobadas')); ?></p>
        <div class="fom-bank__columns">
            <?php foreach (BLOCK_MYPROGRESS_FOUNDATIONS_CLINICAL_EXAM_ONE_CASES as $clinicalcasecode): ?>
                <div>
                    <h5><?php echo s($clinicalcases[$clinicalcasecode]['title'][$lang]); ?></h5>
                    <ul>
                        <?php foreach ($clinicalexamitems as $questionid => $item): ?>
                            <?php if ($item['case'] !== $clinicalcasecode) {
                                continue;
                            } ?>
                            <li>
                                <?php if ($item['revision'] !== ''): ?>
                                    <a href="<?php echo (new moodle_url($pageurl, [
                                        'draft' => $questionid,
                                    ], 'foundations-clinical-exam-question'))->out(); ?>"><?php
                                        echo s($item['topic']); ?></a>
                                <?php else: ?>
                                    <?php echo s($item['topic']); ?>
                                <?php endif; ?>
                                · <?php echo s($clinicalexamreleased || $item['question'] !== null
                                    ? $copy('Approved', 'Aprobada') : $copy('Pending', 'Pendiente')); ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="fom-bank__card-actions">
            <?php if ($clinicalexamreleased): ?>
                <span class="fom-bank__badge fom-bank__badge--published"><?php echo s($copy('Published', 'Publicado')); ?></span>
                <a href="<?php echo (new moodle_url('/blocks/myprogress/foundations-exam-one.php', [
                    'case' => $clinicalexamcode, 'lang' => $lang,
                ]))->out(); ?>"><?php echo s($copy('Open clinical exam', 'Abrir examen clínico')); ?></a>
            <?php else: ?>
                <form method="post" action="<?php echo $activeurl->out(); ?>">
                    <input type="hidden" name="sesskey" value="<?php echo s(sesskey()); ?>">
                    <button type="submit" name="action" value="publishclinicalexam"<?php
                        echo $clinicalexamapproved < $clinicalexamtotal ? ' disabled' : ''; ?>><?php
                        echo s($copy('Publish Clinical Cases Exam 1', 'Publicar Examen de casos clínicos 1')); ?></button>
                </form>
            <?php endif; ?>
        </div>
    </section>
    <p><?php echo s($copy(
        'Review and approve the required questions, then publish the complete case when it is ready for students.',
        'Revisa y aprueba las preguntas requeridas. Después publica el caso completo cuando esté listo para los estudiantes.'
    )); ?></p>
    <details class="fom-bank__question mb-3"<?php echo $action === 'createcase' && $error !== '' ? ' open' : ''; ?>>
        <summary><strong><?php echo s($copy('Create clinical case', 'Crear caso clínico')); ?></strong></summary>
        <form method="post" action="<?php echo $activeurl->out(); ?>" class="mt-3">
            <input type="hidden" name="sesskey" value="<?php echo s(sesskey()); ?>">
            <div class="fom-bank__columns">
                <?php foreach (['en' => 'English', 'es' => 'Español'] as $locale => $label): ?>
                    <div lang="<?php echo $locale; ?>">
                        <h4><?php echo s($label); ?></h4>
                        <label class="fom-bank__field">
                            <?php echo s($locale === 'en' ? 'Case title' : 'Título del caso'); ?>
                            <input name="casetitle_<?php echo $locale; ?>" maxlength="100" required
                                   value="<?php echo s($newcase['title'][$locale] ?? ''); ?>">
                        </label>
                        <label class="fom-bank__field mt-2">
                            <?php echo s($locale === 'en' ? 'Case history' : 'Historia clínica'); ?>
                            <textarea name="casehistory_<?php echo $locale; ?>" rows="5" maxlength="8000"
                                      required><?php echo s($newcase['history'][$locale] ?? ''); ?></textarea>
                        </label>
                    </div>
                <?php endforeach; ?>
            </div>
            <label class="fom-bank__field mt-2">
                <?php echo s($copy('Source (optional)', 'Fuente (opcional)')); ?>
                <input name="casesource" maxlength="500" value="<?php echo s($newcase['source'] ?? ''); ?>">
            </label>
            <div class="fom-bank__links mt-3">
                <button type="submit" name="action" value="createcase"><?php
                    echo s($copy('Save case as draft', 'Guardar caso como borrador')); ?></button>
            </div>
        </form>
    </details>
    <div class="fom-bank__columns">
        <?php foreach ($clinicalcases as $code => $case): ?>
            <?php
            $approved = block_myprogress_foundations_case_questions($code, $case, $savedquestions);
            [$approvedcount, $requiredcount] = block_myprogress_foundations_case_progress($case, $approved);
            $released = isset($publishedcases[$code]);
            $ready = $approvedcount === $requiredcount;
            $reviewurl = new moodle_url($pageurl, ['casefilter' => $code]);
            $inferenceurl = new moodle_url($pageurl, [
                'case' => $code, 'caseinference' => 1,
            ] + ($aienabled ? ['panel' => 'generate'] : ['manual' => 1]), 'foundations-draft-editor');
            ?>
            <article class="fom-bank__question" id="clinical-case-<?php echo s($code); ?>">
                <h4><?php echo s($case['title'][$lang]); ?></h4>
                <p><strong><?php echo $approvedcount . ' / ' . $requiredcount; ?></strong>
                    <?php echo s($copy('required questions approved', 'preguntas requeridas aprobadas')); ?></p>
                <details>
                    <summary><?php echo s($copy('Case history', 'Historia clínica')); ?></summary>
                    <p class="fom-bank__case"><?php echo s($case['history'][$lang]); ?></p>
                    <?php if ($case['source'] !== ''): ?>
                        <small><?php echo s($case['source']); ?></small>
                    <?php endif; ?>
                </details>
                <div class="fom-bank__links mt-3">
                    <a href="<?php echo $reviewurl->out(); ?>"><?php echo s($copy('Review questions', 'Revisar preguntas')); ?></a>
                    <a href="<?php echo $inferenceurl->out(); ?>"><?php
                        echo s($copy('Create inference question', 'Crear pregunta de inferencia')); ?></a>
                    <?php if ($released): ?>
                        <span class="fom-bank__badge fom-bank__badge--published"><?php echo s($copy('Published', 'Publicado')); ?></span>
                    <?php else: ?>
                        <form method="post" action="<?php echo $activeurl->out(); ?>">
                            <input type="hidden" name="sesskey" value="<?php echo s(sesskey()); ?>">
                            <input type="hidden" name="case" value="<?php echo s($code); ?>">
                            <button type="submit" name="action" value="publishcase"<?php echo $ready ? '' : ' disabled'; ?>><?php
                                echo s($copy('Publish clinical case', 'Publicar caso clínico')); ?></button>
                        </form>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>
