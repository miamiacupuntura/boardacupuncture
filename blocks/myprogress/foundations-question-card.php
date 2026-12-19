<?php
// This file is part of Moodle - http://moodle.org/.

defined('MOODLE_INTERNAL') || die();

$cardid = $card['questionId'];
$bankactionurl = new moodle_url($pageurl, ['statusfilter' => 'all'] + $listparams);
$cardnumber = $questionpositions[$cardid] + 1;
$cardincollection = $showlist || $showexam;
$cardurl = new moodle_url($pageurl, ['draft' => $cardid] + $quizdraftparams + $listparams);
$canvieworiginal = !empty($card['quizSourceId']) || !empty($card['quizFingerprint'])
    || !empty($card['copiedFromQuizSourceId']) || !empty($card['copiedFromQuizFingerprint'])
    || preg_match('/\AFoundations Quiz · .+ · #\d+\z/u', $card['source'] ?? '');
$showoriginalquestion = !$cardincollection && $canvieworiginal && optional_param('originalquestion', false, PARAM_BOOL);
$cardlanguageurl = $showexam
    ? new moodle_url($activeurl, ['lang' => $spanish ? 'en' : 'es'], $cardid)
    : new moodle_url($cardurl, ['lang' => $spanish ? 'en' : 'es'] + ($showoriginalquestion ? ['originalquestion' => 1] : []),
        $showoriginalquestion ? 'foundations-original-question' : null);
$cardediturl = new moodle_url($cardurl, ['edit' => 1], 'foundations-draft-editor');
$cardstored = isset($savedquestions[$cardid]);
$cardstatus = $showexam || ($showlist ? $cardstored : $stored !== '') ? $card['status'] : 'candidate';
$cardrevision = $cardstatus === 'candidate' ? hash('sha256', serialize($card))
    : ($cardincollection ? ($draftrevisions[$cardid] ?? '') : $revision);
$cardcategory = $card['category'] ?? '';
$cardmethod = block_myprogress_foundations_assessment_method($card, $candidates);
$cardarea = $outlinearea($card);
$cardchapter = block_myprogress_foundations_question_chapter($card, $candidates);
$reservedexam = $card['reservedExam'] ?? null;
$reviewexam = $card['reviewExam'] ?? null;
$publishedin = block_myprogress_foundations_published_exam_number($card);
$cardmockonly = $cardstatus === 'published' && !empty($card['mockOnly']);
$classifiedcard = isset($topics[$cardcategory], $quotas[$card['domain']]) && $cardmethod !== 'unclassified';
$canpublishcard = $examnumber <= BLOCK_MYPROGRESS_FOUNDATIONS_ACTIVE_EXAMS
    && ($reservedexam ?? $examnumber) === $examnumber && $classifiedcard;
$cardheading = 'foundation-question-' . $cardid;
$locale = $card[$lang];
$key = $card['correctLabel'];
$vignette = $card['caseContext'] ?? ($clinicalcases[$card['caseId'] ?? ''] ?? null);
if (!empty($clinicalreview) && isset($allclinicalitems[$cardid])) {
    $vignette = $allclinicalitems[$cardid]['context'];
}
?>
<article class="fom-bank__question" id="<?php echo $cardincollection ? s($cardid) : 'foundations-preview'; ?>"
         aria-labelledby="<?php echo s($cardheading); ?>">
    <div class="fom-bank__question-meta">
        <span class="fom-bank__badge fom-bank__question-number"><?php echo s($showexam
            ? $copy("Question #$cardnumber", "Pregunta n.º $cardnumber")
            : $copy("Bank #$cardnumber", "Banco n.º $cardnumber")); ?></span>
        <span class="fom-bank__badge fom-bank__question-id">ID <?php echo s($cardid); ?></span>
        <strong id="<?php echo s($cardheading); ?>"><?php echo s($card['topic']); ?></strong>
        <?php if (isset($card['copiedFromExam'])): ?>
            <span class="fom-bank__badge"><?php echo s($copy('Copied from Exam ' . $card['copiedFromExam'],
                'Copiada del Examen ' . $card['copiedFromExam'])); ?></span>
        <?php endif; ?>
        <span class="fom-bank__badge"><?php echo s($domains[$card['domain']] ?? $card['domain']); ?></span>
        <?php if (isset($topics[$cardcategory])): ?>
            <span class="fom-bank__badge"><?php echo s($topics[$cardcategory]); ?></span>
        <?php endif; ?>
        <?php if ($reservedexam !== null): ?>
            <a class="fom-bank__badge" href="<?php echo (new moodle_url($pageurl, ['panel' => 'exam', 'exam' => $reservedexam]))->out(); ?>"><?php
                echo s($copy("Reserved for Exam $reservedexam", "Reservada para el Examen $reservedexam")); ?></a>
        <?php elseif ($cardstatus === 'draft' && $reviewexam !== null): ?>
            <a class="fom-bank__badge" href="<?php echo (new moodle_url($pageurl, [
                'exam' => $reviewexam, 'statusfilter' => 'examdraft',
            ], 'foundations-saved-drafts'))->out(); ?>"><?php
                echo s($copy("For review · Exam $reviewexam", "Para revisar · Examen $reviewexam")); ?></a>
        <?php elseif ($reviewbatch && $publishedin !== null): ?>
            <a class="fom-bank__badge" href="<?php echo (new moodle_url($pageurl, ['panel' => 'exam', 'exam' => $publishedin]))->out(); ?>"><?php
                echo s($copy("Exam $publishedin", "Examen $publishedin")); ?></a>
        <?php endif; ?>
        <?php if ($showexam && isset($methods[$cardmethod])): ?>
            <span class="fom-bank__badge"><?php echo s($methods[$cardmethod]); ?></span>
        <?php endif; ?>
        <?php if ($cardarea !== '' && ($showexam || !str_starts_with($cardarea, 'unknown'))): ?>
            <span class="fom-bank__badge"><?php echo s($alloutlineareas[$cardarea]); ?></span>
        <?php endif; ?>
        <?php if ($showexam || $cardchapter !== 'unclassified'): ?>
            <span class="fom-bank__badge"><?php echo s($chapters[$cardchapter]); ?></span>
        <?php endif; ?>
        <span class="fom-bank__badge<?php echo $cardstatus === 'published' ? ' fom-bank__badge--published' : ''; ?>">
            <?php echo s($cardmockonly ? $copy('Published · Mock', 'Publicada · Mock') : $statuses[$cardstatus]); ?>
        </span>
    </div>
    <?php if (!$cardincollection && $action === 'review' && $error !== ''): ?>
        <p class="alert alert-danger" role="alert"><?php echo s($error); ?></p>
    <?php endif; ?>
    <?php if ($namedproject && !is_file("$directory/case-$namedcode.json")): ?>
        <form class="fom-bank__card-actions" method="post" action="<?php echo $bankactionurl->out(); ?>">
            <input type="hidden" name="sesskey" value="<?php echo s(sesskey()); ?>">
            <input type="hidden" name="sourcequestion" value="<?php echo s($cardid); ?>">
            <?php if (in_array($cardid, $namedproject['items'], true)): ?>
                <span class="fom-bank__badge"><?php echo s($copy('In this exam', 'Ya está en el examen')); ?></span>
            <?php else: ?>
                <button type="submit" name="action" value="addnamedquestion"><?php
                    echo s($copy('Add to ', 'Añadir a ') . $namedproject['name']); ?></button>
            <?php endif; ?>
        </form>
    <?php endif; ?>
    <?php if (empty($clinicalreview)): ?>
    <div class="fom-bank__card-actions">
        <form method="post" action="<?php echo $bankactionurl->out(); ?>">
            <input type="hidden" name="sesskey" value="<?php echo s(sesskey()); ?>">
            <input type="hidden" name="sourcequestion" value="<?php echo s($cardid); ?>">
            <button type="submit" name="action" value="convertclinicalcase"<?php echo $aienabled ? '' : ' disabled'; ?>><?php
                echo s($copy('Convert to a clinical case with AI', 'Convertir en caso clínico con IA')); ?></button>
        </form>
        <?php if (!$cardincollection && $quizdraftparams): ?>
            <a href="<?php echo (new moodle_url($pageurl, $quizbrowsestate, 'foundations-quiz-results'))->out(); ?>"><?php
                echo s($copy('← Back to search results', '← Volver a los resultados')); ?></a>
        <?php endif; ?>
        <?php if (!$cardincollection && isset($card['quizSourceId']) && preg_match('/\AFQ-[a-f0-9]{24}\z/', $card['quizSourceId'])): ?>
            <?php
            require_once(__DIR__ . '/foundations-quiz-reserve.php');
            $cardinquizreserve = block_myprogress_foundations_quiz_reserved_item($directory, $card['quizSourceId']) !== null;
            ?>
            <a href="<?php echo (new moodle_url($pageurl, [
                'panel' => 'quizbank', 'quizquery' => $card['quizSourceId'],
            ] + ($cardstatus === 'published' ? ['quizpublished' => 1] : []), 'foundations-quiz-results'))->out(); ?>"><?php
                echo s($copy('Open in Quiz / SCORM', 'Abrir en Quiz / SCORM')); ?></a>
            <?php if ($cardstatus !== 'published'): ?>
                <form method="post" action="<?php echo (new moodle_url($pageurl, [
                    'panel' => 'quizbank', 'quizquery' => $card['quizSourceId'],
                ]))->out(); ?>">
                    <input type="hidden" name="sesskey" value="<?php echo s(sesskey()); ?>">
                    <input type="hidden" name="quizsource" value="<?php echo s($card['quizSourceId']); ?>">
                    <button type="submit" name="action" value="<?php echo $cardinquizreserve ? 'releasequizsource' : 'reservequizsource'; ?>">
                        <?php echo s($cardinquizreserve ? $copy('Remove from reserve', 'Quitar de reserva')
                            : $copy('Send to reserve', 'Enviar a reserva')); ?>
                    </button>
                </form>
            <?php endif; ?>
        <?php endif; ?>
        <?php if ($canvieworiginal && !isset($trashrecords[$cardid])): ?>
            <a href="<?php echo $showoriginalquestion ? (new moodle_url($cardurl, [], 'foundations-preview'))->out()
                : (new moodle_url($cardurl, ['originalquestion' => 1], 'foundations-original-question'))->out(); ?>"><?php
                echo s($showoriginalquestion ? $copy('Hide original question', 'Ocultar pregunta original')
                    : $copy('View original question', 'Ver pregunta original')); ?></a>
        <?php endif; ?>
        <a class="fom-bank__language" href="<?php echo $cardlanguageurl->out(); ?>" lang="<?php echo $spanish ? 'en' : 'es'; ?>">
            <?php echo $spanish ? 'English' : 'Español'; ?></a>
        <?php if ($cardstatus !== 'published'): ?>
            <a href="<?php echo $cardediturl->out(); ?>"><?php echo s($copy('Edit manually', 'Editar manualmente')); ?></a>
            <?php if ($aienabled && $cardstatus === 'draft' && !$cardincollection): ?>
                <form method="post" action="<?php echo (new moodle_url($cardurl, [], 'foundations-preview'))->out(); ?>">
                    <input type="hidden" name="sesskey" value="<?php echo s(sesskey()); ?>">
                    <input type="hidden" name="revision" value="<?php echo s($cardrevision); ?>">
                    <button class="fom-bank__automatic" type="submit" name="action" value="review"><?php
                        echo s($copy('Automatically review', 'Revisar automáticamente')); ?></button>
                </form>
            <?php endif; ?>
            <?php if ($aienabled): ?>
                <a href="<?php echo (new moodle_url($cardurl, ['autoreview' => 1], 'foundations-ai-review'))->out(); ?>"><?php
                    echo s($copy('Review with instructions', 'Revisar con instrucciones')); ?></a>
            <?php endif; ?>
        <?php endif; ?>
        <?php if (!$cardincollection && $cardstatus === 'draft' && $reservedexam === null
                && $reviewexam !== $examnumber && !empty($card['quizSourceId']) && !$exampublished): ?>
            <form method="post" action="<?php echo $cardurl->out(); ?>">
                <input type="hidden" name="sesskey" value="<?php echo s(sesskey()); ?>">
                <input type="hidden" name="revision" value="<?php echo s($cardrevision); ?>">
                <button type="submit" name="action" value="assignquizreview"><?php
                    echo s($copy("Save for review in $examlabel", "Guardar para revisar en el $examlabel")); ?></button>
            </form>
        <?php endif; ?>
        <?php if ($cardstatus === 'draft' && $classifiedcard && empty($card['caseId'])): ?>
            <form method="post" action="<?php echo $cardurl->out(); ?>">
                <input type="hidden" name="sesskey" value="<?php echo s(sesskey()); ?>">
                <input type="hidden" name="revision" value="<?php echo s($cardrevision); ?>">
                <button type="submit" name="action" value="publishmock"><?php
                    echo s($copy('Publish to Mock', 'Publicar en Mock')); ?></button>
            </form>
        <?php elseif ($cardmockonly): ?>
            <a href="<?php echo (new moodle_url($guideurl, ['view' => 'mock']))->out(); ?>"><?php
                echo s($copy('Open Mock', 'Abrir Mock')); ?></a>
        <?php endif; ?>
        <?php if ($cardstatus === 'draft' && $aienabled && $canapplytheory($card)): ?>
            <form method="post" action="<?php echo $cardurl->out(); ?>">
                <input type="hidden" name="sesskey" value="<?php echo s(sesskey()); ?>">
                <input type="hidden" name="revision" value="<?php echo s($cardrevision); ?>">
                <button type="submit" name="action" value="applytheory"><?php
                    echo s($copy('Rewrite as application', 'Convertir en pregunta de aplicación')); ?></button>
            </form>
        <?php endif; ?>
        <?php if ($cardstatus === 'candidate'): ?>
            <form method="post" action="<?php echo $cardurl->out(); ?>">
                <input type="hidden" name="sesskey" value="<?php echo s(sesskey()); ?>">
                <button name="action" value="savecandidate" type="submit"><?php echo s($copy('Save as draft', 'Guardar como borrador')); ?></button>
            </form>
        <?php endif; ?>
        <?php if ($cardstatus !== 'published' && $reservedexam !== null && $reservedexam !== $examnumber): ?>
            <a href="<?php echo (new moodle_url($cardurl, ['exam' => $reservedexam]))->out(); ?>"><?php
                echo s($copy("Review for Exam $reservedexam", "Revisar para el Examen $reservedexam")); ?></a>
        <?php elseif ($cardstatus === 'draft' && !$cardincollection && !$quizdraftparams && $canpublishcard): ?>
            <form method="post" action="<?php echo $cardurl->out(); ?>">
                <input type="hidden" name="sesskey" value="<?php echo s(sesskey()); ?>">
                <input type="hidden" name="revision" value="<?php echo s($cardrevision); ?>">
                <button name="action" value="publishnext" type="submit"><?php
                    echo s($copy('Auto-assign and review next', 'Asignar automáticamente y revisar siguiente')); ?></button>
            </form>
        <?php endif; ?>
        <?php if (($showexam && $cardstored && !$exampublished)
                || ($cardstatus !== 'published' && ($reservedexam ?? $examnumber) === $examnumber)): ?>
            <form method="post" action="<?php echo $cardurl->out(); ?>">
                <input type="hidden" name="sesskey" value="<?php echo s(sesskey()); ?>">
                <input type="hidden" name="revision" value="<?php echo s($cardrevision); ?>">
                <button type="submit" name="action" value="reservetonext"><?php
                    echo s($examnumber >= BLOCK_MYPROGRESS_FOUNDATIONS_ACTIVE_EXAMS
                        ? $copy('Save in draft reserve', 'Guardar en reserva de borradores')
                        : $copy('Reserve for next exam with room', 'Reservar en el siguiente examen con cupo')); ?></button>
            </form>
        <?php endif; ?>
        <?php if (!$cardincollection): ?>
            <?php if ($cardstatus === 'published' && $nextreview !== null): ?>
                <a href="<?php echo (new moodle_url($pageurl, ['draft' => $nextreview] + $listparams))->out(); ?>"><?php
                    echo s($copy('Review next question', 'Revisar siguiente pregunta')); ?></a>
            <?php endif; ?>
            <a href="<?php echo (new moodle_url($cardurl, ['download' => 1]))->out(); ?>"><?php
                echo s($copy('Download JSON', 'Descargar JSON')); ?></a>
        <?php endif; ?>
        <?php if (isset($trashrecords[$cardid])): ?>
            <a href="<?php echo $trashurl->out(); ?>"><?php echo s($copy('In trash', 'En la papelera')); ?></a>
        <?php else: ?>
            <?php $trashcontrol($cardid, $cardstored ? $cardrevision : '', $publishedin !== null
                && is_file("$directory/exam-$publishedin.json")); ?>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    <?php if ($showoriginalquestion): ?>
        <?php
        require_once(__DIR__ . '/foundations-quiz-review.php');
        try {
            $originalitem = block_myprogress_foundations_quiz_original($CFG->dataroot, $card);
        } catch (InvalidArgumentException | RuntimeException | JsonException $failure) {
            $originalitem = null;
        }
        ?>
        <section id="foundations-original-question" class="fom-bank__publication" aria-labelledby="foundations-original-title">
            <h4 id="foundations-original-title"><?php echo s($copy('Original question', 'Pregunta original')); ?></h4>
            <?php if ($originalitem === null): ?>
                <p><?php echo s($copy('This source could not be found in the current Quiz / SCORM bank.',
                    'No se encontró esta fuente en el banco actual de Quiz / SCORM.')); ?></p>
            <?php else: ?>
                <?php $quizoriginalcontent($originalitem); ?>
            <?php endif; ?>
        </section>
    <?php endif; ?>
    <?php if (empty($clinicalreview) && $cardstatus !== 'published' && $classifiedcard): ?>
        <?php
        $cardpublicationexams = $quizdraftparams && in_array($examnumber, $publicationexams, true)
            ? array_unique([$examnumber, ...$publicationexams]) : $publicationexams;
        $targetavailability = $publicationavailability($examnumber, $card['domain'], $cardmethod, $savedquestions, $cardcategory);
        $slotdescription = static function (int $number) use ($card, $cardmethod, $savedquestions, $candidates,
                $methodtargets, $methods, $quotas, $copy): string {
            $domain = $card['domain'];
            [$domaincount, $methodcount] = block_myprogress_foundations_exam_slot_counts(
                block_myprogress_foundations_exam_questions($savedquestions, $number), $domain, $cardmethod, $candidates);
            $labels = [];
            if (isset($methodtargets[$cardmethod]) && $methodcount >= $methodtargets[$cardmethod]) {
                $labels[] = $methods[$cardmethod] . " $methodcount/$methodtargets[$cardmethod]";
            }
            if ($domaincount >= $quotas[$domain]) {
                $label = match ($domain) {
                    'assessment' => $copy('Domain I', 'Dominio I'),
                    'differentiation' => $copy('Domain II', 'Dominio II'),
                    'planning' => $copy('Domain III', 'Dominio III'),
                };
                $labels[] = "$label $domaincount/$quotas[$domain]";
            }
            return implode(' · ', $labels);
        };
        if ($targetavailability === 'full') {
            $blockedslots = $slotdescription($examnumber);
            $inventoryanchor = $card['domain'] === 'assessment' ? 'foundations-assessment-inventory' : 'foundations-domain-inventory';
            $inventoryurl = new moodle_url($pageurl, ['panel' => 'exam'], $inventoryanchor);
            $fitsearch = new moodle_url($pageurl, [
                'panel' => 'quizbank', 'quizavailable' => 1, 'quizlimit' => $quizlimit,
                'quizcoverage' => $quizcoverage ?: 'mixed',
            ], 'foundations-quiz-results');
        }
        ?>
        <?php if ($targetavailability === 'billingfull'): ?>
            <p class="fom-bank__question-note"><?php echo s($copy("$examlabel already meets the 1% Billing and Coding limit.",
                "El $examlabel ya alcanzó el límite del 1 % de facturación y codificación.")); ?></p>
        <?php elseif ($targetavailability === 'full'): ?>
            <p class="fom-bank__question-note">
                <?php echo s($copy("Filled quota in $examlabel · $blockedslots.", "Cupo completo en $examlabel · $blockedslots.")); ?>
                <a href="<?php echo $inventoryurl->out(); ?>"><?php echo s($copy('View exam inventory', 'Ver inventario')); ?></a>
                <a href="<?php echo $fitsearch->out(); ?>"><?php
                    echo s($copy("Find questions for $examlabel", "Buscar preguntas para el $examlabel")); ?></a>
            </p>
        <?php endif; ?>
        <form class="fom-bank__publication" method="post" action="<?php echo $cardurl->out(); ?>">
            <input type="hidden" name="sesskey" value="<?php echo s(sesskey()); ?>">
            <input type="hidden" name="revision" value="<?php echo s($cardrevision); ?>">
            <input type="hidden" name="action" value="publishtarget">
            <strong><?php echo s($copy('Publish this question', 'Publicar esta pregunta')); ?></strong>
            <div class="fom-bank__card-actions">
                <?php foreach ($cardpublicationexams as $number): ?>
                    <?php
                    $availability = $number === $examnumber ? $targetavailability
                        : $publicationavailability($number, $card['domain'], $cardmethod, $savedquestions, $cardcategory);
                    $unavailablelabel = match ($availability) {
                        'released' => $copy('Exam already published', 'Examen ya publicado'),
                        'full' => $slotdescription($number),
                        'billingfull' => $copy('Billing limit (1%)', 'Límite de facturación (1 %)'),
                        'reserve' => $copy('Reserve', 'Reserva'),
                        default => '',
                    };
                    ?>
                    <button name="targetexam" value="<?php echo $number; ?>" type="submit"<?php
                        echo $unavailablelabel !== '' ? ' disabled'
                            : ($quizdraftparams && $number === $examnumber ? ' class="fom-bank__automatic"' : ''); ?>>
                        <?php echo s($copy("Publish to Exam $number", "Publicar en el Examen $number")); ?>
                        <?php if ($unavailablelabel !== ''): ?>
                            <small><?php echo s($unavailablelabel); ?></small>
                        <?php endif; ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </form>
    <?php endif; ?>
    <?php if ($cardstatus === 'draft' && !isset($topics[$cardcategory])): ?>
        <p class="fom-bank__question-note"><?php echo s($copy('Choose an exam topic and save before publishing.',
            'Selecciona un tópico del examen y guarda antes de publicar.')); ?></p>
    <?php endif; ?>
    <?php if ($cardstatus !== 'published' && $cardmethod === 'unclassified'): ?>
        <p class="fom-bank__question-note"><?php echo s($copy('Choose an assessment method before publishing.',
            'Selecciona un método de evaluación antes de publicar.')); ?></p>
    <?php endif; ?>
    <?php if ($vignette): ?>
        <div class="fom-bank__case"><strong><?php echo s($vignette['title'][$lang]); ?></strong><?php
            echo "\n" . s($vignette['history'][$lang]); ?></div>
    <?php endif; ?>
    <p class="fom-bank__stem"><?php echo s($locale['prompt']); ?></p>
    <ul class="fom-bank__answers">
        <?php foreach ($locale['options'] as $letter => $option): ?>
            <li<?php echo $letter === $key ? ' class="fom-bank__correct"' : ''; ?>>
                <strong><?php echo s($letter); ?>.</strong> <?php echo s($option); ?>
            </li>
        <?php endforeach; ?>
    </ul>
    <p class="fom-bank__key"><strong><?php echo s($copy('Correct answer', 'Respuesta correcta')); ?>:</strong> <?php echo s($key); ?></p>
    <section class="fom-bank__feedback" aria-label="<?php echo s($copy('Feedback', 'Feedback')); ?>">
        <h4><?php echo s($copy('Explanation', 'Explicación')); ?></h4>
        <p><strong><?php echo s($copy('Inference step 1', 'Paso de inferencia 1')); ?>:</strong> <?php echo s($locale['inference']); ?></p>
        <?php if (!empty($locale['inference2'])): ?>
            <p><strong><?php echo s($copy('Inference step 2', 'Paso de inferencia 2')); ?>:</strong> <?php
                echo s($locale['inference2']); ?></p>
        <?php endif; ?>
        <?php foreach ($locale['reasons'] as $letter => $reason): ?>
            <?php $verdict = $letter === $key ? $copy('Correct', 'Correcta') : $copy('Incorrect', 'Incorrecta'); ?>
            <p><strong><?php echo s($copy("Option $letter", "Opción $letter")); ?>:</strong> <?php
                echo s($verdict . '. ' . $reason); ?></p>
        <?php endforeach; ?>
    </section>
    <?php if ($cardstatus !== 'published' && ($card['source'] ?? '') !== ''): ?>
        <p class="fom-bank__source"><?php echo s($copy('Source', 'Fuente')); ?>: <?php echo s($card['source']); ?></p>
    <?php endif; ?>
    <?php if ($showexam && $cardstored): ?>
        <details>
            <summary><?php echo s($copy('Edit NCBAHM classification and chapter', 'Editar clasificación NCBAHM y capítulo')); ?></summary>
            <form class="fom-bank__card-actions" method="post" action="<?php echo $cardurl->out(); ?>">
                <input type="hidden" name="sesskey" value="<?php echo s(sesskey()); ?>">
                <input type="hidden" name="revision" value="<?php echo s($cardrevision); ?>">
                <label class="fom-bank__field"><?php echo s($copy('Maciocia chapter', 'Capítulo de Maciocia')); ?>
                    <select name="chapter">
                        <?php foreach (['unclassified' => $chapters['unclassified']] + $chapters as $code => $label): ?>
                            <option value="<?php echo s($code); ?>"<?php echo $code === $cardchapter ? ' selected' : ''; ?>><?php
                                echo s($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <?php if ($cardmethod !== ''): ?>
                    <label class="fom-bank__field"><?php echo s($copy('Assessment method', 'Método de evaluación')); ?>
                        <select name="assessmentmethod">
                            <?php foreach ($methods as $code => $label): ?>
                                <option value="<?php echo s($code); ?>"<?php echo $code === $cardmethod ? ' selected' : ''; ?>><?php
                                    echo s($label); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                <?php endif; ?>
                <?php if ($cardarea !== ''): ?>
                    <label class="fom-bank__field"><?php echo s($copy('NCBAHM outline area', 'Área del temario NCBAHM')); ?>
                        <select name="outlinearea">
                            <?php foreach ($outlineareas[$card['domain']] as $code => $label): ?>
                                <option value="<?php echo s($code); ?>"<?php echo $code === $cardarea ? ' selected' : ''; ?>><?php
                                    echo s($label); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                <?php endif; ?>
                <button type="submit" name="action" value="classifychapter"><?php echo s($copy('Save classification', 'Guardar clasificación')); ?></button>
            </form>
        </details>
    <?php endif; ?>
</article>
