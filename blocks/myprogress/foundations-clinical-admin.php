<?php
// This file is part of Moodle - http://moodle.org/.

defined('MOODLE_INTERNAL') || die();

$studentcasesurl = new moodle_url('/blocks/myprogress/study-guide.php', [
    'area' => 'foundations', 'view' => 'exams', 'mode' => 'clinical', 'lang' => $lang,
]);
?>
<section class="fom-bank__panel fom-bank__builder" aria-labelledby="foundations-clinical-admin">
    <div class="fom-bank__section-heading">
        <h3 id="foundations-clinical-admin"><?php echo s($clinicalview === 'cases'
            ? $copy('Individual clinical cases', 'Casos clínicos individuales') : $copy('Clinical Cases', 'Casos clínicos')); ?></h3>
        <div class="fom-bank__card-actions">
            <?php if ($clinicalview === 'cases'): ?>
                <a href="<?php echo $allclinicalurl->out(); ?>"><?php echo s($copy('All clinical questions', 'Todas las preguntas clínicas')); ?></a>
            <?php else: ?>
                <a href="<?php echo $clinicalindividualurl->out(); ?>"><?php echo s($copy('Individual cases', 'Casos individuales')); ?></a>
            <?php endif; ?>
            <a href="<?php echo $studentcasesurl->out(); ?>"><?php echo s($copy('Student view', 'Vista del estudiante')); ?></a>
        </div>
    </div>
    <?php if ($clinicalview !== 'cases'): ?>
    <section class="fom-bank__question mb-3" id="foundations-clinical-exam-one" aria-labelledby="foundations-clinical-exam-one-title">
        <h4 id="foundations-clinical-exam-one-title"><?php echo s($clinicalexamtitle); ?></h4>
        <p><strong><?php echo "$clinicalexamapproved / $clinicalexamtotal"; ?></strong>
            <?php echo s($copy('questions approved', 'preguntas aprobadas')); ?></p>
        <nav class="fom-bank__card-actions" aria-label="<?php echo s($copy('Clinical exam sections', 'Secciones del examen clínico')); ?>">
            <a href="<?php echo $clinicalinventoryurl->out(); ?>"<?php echo $clinicalview === 'inventory' ? ' aria-current="page"' : ''; ?>>
                <?php echo s($copy('Inventory', 'Inventario')); ?></a>
            <a href="<?php echo $allclinicalurl->out(); ?>"<?php echo $clinicalview === 'questions' && !$clinicalfilters ? ' aria-current="page"' : ''; ?>>
                <?php echo s($copy('All questions', 'Todas las preguntas')); ?> (<?php echo count($allclinicalitems); ?>)</a>
        </nav>
        <?php if ($clinicalview === 'inventory'): ?>
            <p><?php echo s($copy(
                'Changing the case history sends the affected questions back for review.',
                'Cambiar la historia clínica devuelve las preguntas del caso a revisión.'
            )); ?></p>
            <?php foreach ($clinicalnumbers as $clinicalcasecode => $casenumber): ?>
                <?php
                $clinicalcase = $clinicalcases[$clinicalcasecode];
                $profile = block_myprogress_foundations_clinical_exam_details($directory, $clinicalcasecode, $clinicalcase);
                $casetitles = block_myprogress_foundations_clinical_title($clinicalcase, $casenumber);
                $caseitems = array_filter($allclinicalitems, static fn(array $item): bool => $item['case'] === $clinicalcasecode);
                $publishedcase = $clinicalpublished[$clinicalcasecode] ?? null;
                $casecount = $publishedcase ? count($publishedcase['questions']) : count($caseitems);
                $caseapproved = $publishedcase ? $casecount : count(array_filter(array_column($caseitems, 'question')));
                $casequestionsurl = new moodle_url($pageurl, [
                    'panel' => 'clinical', 'clinicalview' => 'questions', 'clinicalcase' => $clinicalcasecode,
                ], 'foundations-clinical-exam-one');
                ?>
                <section class="fom-bank__exam-card mb-3" aria-labelledby="clinical-inventory-<?php echo s($clinicalcasecode); ?>">
                    <div class="fom-bank__section-heading">
                        <h5 id="clinical-inventory-<?php echo s($clinicalcasecode); ?>"><?php echo s($casetitles[$lang]); ?></h5>
                        <a href="<?php echo $casequestionsurl->out(); ?>"><?php echo s($copy('Case questions', 'Preguntas del caso')); ?>
                            (<?php echo $casecount; ?>)</a>
                    </div>
                    <p><?php echo s($copy('Approved questions', 'Preguntas aprobadas')); ?>
                        <strong><?php echo "$caseapproved / $casecount"; ?></strong></p>
                    <details class="mb-2">
                        <summary><?php echo s($copy('Preview case history', 'Ver historia clínica')); ?></summary>
                        <div class="fom-bank__columns">
                            <?php foreach (['en' => 'English', 'es' => 'Español'] as $locale => $label): ?>
                                <div lang="<?php echo $locale; ?>">
                                    <strong><?php echo s($label); ?></strong>
                                    <p class="fom-bank__case"><?php echo s($profile['context']['history'][$locale]); ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </details>
                    <?php if (!$publishedcase): ?>
                        <form method="post" action="<?php echo $clinicalinventoryurl->out(); ?>">
                            <input type="hidden" name="sesskey" value="<?php echo s(sesskey()); ?>">
                            <input type="hidden" name="clinicalcaseid" value="<?php echo s($clinicalcasecode); ?>">
                            <input type="hidden" name="clinicaldetailsrevision" value="<?php echo s($profile['revision']); ?>">
                            <label class="fom-bank__field">
                                <?php echo s($copy('Patient age (years)', 'Edad del paciente (años)')); ?>
                                <input type="number" name="clinicalage" min="0" max="120" step="1"
                                       value="<?php echo s((string)$profile['fields']['age']); ?>">
                            </label>
                            <div class="fom-bank__columns mt-2">
                                <?php foreach (['en' => 'English', 'es' => 'Español'] as $locale => $label): ?>
                                    <div lang="<?php echo $locale; ?>">
                                        <h6><?php echo s($label); ?></h6>
                                        <label class="fom-bank__field">
                                            <?php echo $locale === 'en' ? 'Symptom duration' : 'Tiempo de evolución'; ?>
                                            <input name="clinicalduration_<?php echo $locale; ?>" maxlength="120"
                                                   value="<?php echo s($profile['fields']['duration'][$locale]); ?>">
                                        </label>
                                        <label class="fom-bank__field mt-2">
                                            <?php echo $locale === 'en' ? 'Additional findings' : 'Datos adicionales'; ?>
                                            <textarea name="clinicaldetails_<?php echo $locale; ?>" rows="3" maxlength="800"
                                                      placeholder="<?php echo $locale === 'en' ? 'Onset, symptom changes, tongue or pulse findings'
                                                        : 'Inicio, cambios de los síntomas, hallazgos de lengua o pulso'; ?>"><?php
                                                echo s($profile['fields']['details'][$locale]); ?></textarea>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="fom-bank__card-actions mt-2">
                                <button type="submit" name="action" value="saveclinicaldetails"><?php
                                    echo s($copy('Save case details', 'Guardar datos del caso')); ?></button>
                            </div>
                        </form>
                        <div class="fom-bank__card-actions">
                            <a href="<?php echo (new moodle_url($pageurl, [
                                'case' => $clinicalcasecode, 'caseinference' => 1,
                            ] + ($aienabled ? ['panel' => 'generate'] : ['manual' => 1]), 'foundations-draft-editor'))->out(); ?>"><?php
                                echo s($copy('Add question', 'Agregar pregunta')); ?></a>
                            <form method="post" action="<?php echo $clinicalinventoryurl->out(); ?>">
                                <input type="hidden" name="sesskey" value="<?php echo s(sesskey()); ?>">
                                <input type="hidden" name="clinicalcaseid" value="<?php echo s($clinicalcasecode); ?>">
                                <button type="submit" name="action" value="publishnumberedcase"<?php
                                    echo $casecount === 0 || $caseapproved < $casecount ? ' disabled' : ''; ?>><?php
                                    echo s($copy("Publish Clinical Case $casenumber", "Publicar Caso clínico $casenumber")); ?></button>
                            </form>
                        </div>
                    <?php else: ?>
                        <div class="fom-bank__card-actions">
                            <a href="<?php echo (new moodle_url('/blocks/myprogress/foundations-exam-one.php', [
                                'case' => $clinicalcasecode, 'lang' => $lang,
                            ]))->out(); ?>"><?php echo s($copy('Open published case', 'Abrir caso publicado')); ?></a>
                        </div>
                    <?php endif; ?>
                </section>
            <?php endforeach; ?>
            <p><a href="<?php echo $clinicalindividualurl->out(); ?>"><?php echo s($copy('Create a clinical case', 'Crear un caso clínico')); ?></a></p>
        <?php else: ?>
            <?php if (!$aienabled): ?>
                <p><?php echo s($copy('AI editing requires a text generation provider enabled in Moodle.',
                    'Para editar con IA, Moodle necesita un proveedor de generación de texto activo.')); ?></p>
            <?php endif; ?>
            <?php
            $casetitles = [];
            foreach ($clinicalnumbers as $caseid => $number) {
                $casetitles[$caseid] = block_myprogress_foundations_clinical_title($clinicalcases[$caseid], $number)[$lang];
            }
            $questiondomains = [
                'assessment' => $copy('Assessment', 'Evaluación'),
                'differentiation' => $copy('Pattern differentiation', 'Diferenciación de patrones'),
                'planning' => $copy('Treatment planning', 'Planificación del tratamiento'),
            ];
            $questionstatuses = ['approved' => $copy('Approved', 'Aprobada'), 'pending' => $copy('Pending', 'Pendiente')];
            $filterdefs = [
                'clinicalcase' => [$copy('Case', 'Caso'), $casetitles],
                'clinicaldomain' => [$copy('Domain', 'Dominio'), $questiondomains],
                'clinicalstatus' => [$copy('Status', 'Estado'), $questionstatuses],
            ];
            $questionstatus = static fn(array $item): string =>
                isset($clinicalpublished[$item['case']]) || $item['question'] !== null ? 'approved' : 'pending';
            $filtered = array_filter($allclinicalitems, static function (array $item) use ($clinicalfilters, $questionstatus): bool {
                foreach (['clinicalcase' => $item['case'], 'clinicaldomain' => $item['domain'],
                    'clinicalstatus' => $questionstatus($item)] as $filter => $value) {
                    if (isset($clinicalfilters[$filter]) && $clinicalfilters[$filter] !== $value) {
                        return false;
                    }
                }
                return true;
            });
            ?>
            <form class="fom-bank__card-actions" method="get" action="<?php echo $pageurl->out_omit_querystring(); ?>#foundations-clinical-exam-one">
                <input type="hidden" name="lang" value="<?php echo s($lang); ?>">
                <input type="hidden" name="panel" value="clinical">
                <input type="hidden" name="clinicalview" value="questions">
                <?php foreach ($filterdefs as $filter => [$label, $options]): ?>
                    <label class="fom-bank__field">
                        <?php echo s($label); ?>
                        <select name="<?php echo s($filter); ?>">
                            <option value=""><?php echo s($copy('All', 'Todos')); ?></option>
                            <?php foreach ($options as $value => $text): ?>
                                <option value="<?php echo s($value); ?>"<?php
                                    echo ($clinicalfilters[$filter] ?? '') === $value ? ' selected' : ''; ?>><?php echo s($text); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                <?php endforeach; ?>
                <button type="submit"><?php echo s($copy('Filter', 'Filtrar')); ?></button>
                <?php if ($clinicalfilters): ?>
                    <a href="<?php echo (new moodle_url($pageurl, [
                        'panel' => 'clinical', 'clinicalview' => 'questions',
                    ], 'foundations-clinical-exam-one'))->out(); ?>"><?php echo s($copy('Clear filters', 'Limpiar filtros')); ?></a>
                <?php endif; ?>
            </form>
            <p><?php echo s($copy('Questions shown', 'Preguntas mostradas')); ?> <strong><?php
                echo count($filtered) . ' / ' . count($allclinicalitems); ?></strong></p>
            <?php if (!$filtered): ?>
                <p><?php echo s($copy('No questions match these filters.', 'No hay preguntas con esos filtros.')); ?></p>
            <?php endif; ?>
            <?php if ($filtered): ?>
                <ol class="fom-bank__clinical-questions">
                    <?php foreach ($filtered as $questionid => $item): ?>
                        <li>
                            <strong><?php echo s($item['prompts'][$lang]); ?></strong>
                            <p><?php echo s($casetitles[$item['case']] . ' · ' . $questiondomains[$item['domain']]); ?>
                                · <span class="fom-bank__badge"><?php echo s($questionstatuses[$questionstatus($item)]); ?></span></p>
                            <?php if ($item['revision'] !== ''): ?>
                                <?php $questionparams = ['draft' => $questionid, 'clinicalreview' => 1] + $clinicalfilters; ?>
                                <div class="fom-bank__card-actions">
                                    <a href="<?php echo (new moodle_url($pageurl, $questionparams, 'foundations-clinical-exam-question'))->out(); ?>"><?php
                                        echo s($copy('Review', 'Revisar')); ?></a>
                                    <?php if (!isset($clinicalpublished[$item['case']])): ?>
                                        <a href="<?php echo (new moodle_url($pageurl, $questionparams + ['edit' => 1], 'foundations-draft-editor'))->out(); ?>"><?php
                                            echo s($copy('Edit question', 'Editar pregunta')); ?></a>
                                        <?php if ($aienabled): ?>
                                            <a href="<?php echo (new moodle_url($pageurl, $questionparams + ['autoreview' => 1],
                                                'foundations-ai-review'))->out(); ?>"><?php echo s($copy('Edit with AI', 'Editar con IA')); ?></a>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        <?php endif; ?>
        <?php if ($clinicalexamreleased): ?>
            <div class="fom-bank__card-actions">
                <span class="fom-bank__badge fom-bank__badge--published"><?php echo s($copy('Published', 'Publicado')); ?></span>
                <a href="<?php echo (new moodle_url('/blocks/myprogress/foundations-exam-one.php', [
                    'case' => $clinicalexamcode, 'lang' => $lang,
                ]))->out(); ?>"><?php echo s($copy('Open combined exam', 'Abrir examen combinado')); ?></a>
            </div>
        <?php endif; ?>
    </section>
    <?php else: ?>
    <?php $publishedcases = block_myprogress_foundations_published_cases($directory); ?>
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
            $reviewurl = new moodle_url($allclinicalurl, ['clinicalcase' => $code], 'foundations-clinical-exam-one');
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
                        <a href="<?php echo (new moodle_url($clinicalinventoryurl, [], "clinical-inventory-$code"))->out(); ?>"><?php
                            echo s($copy('Case inventory and publication', 'Inventario y publicación del caso')); ?></a>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</section>
