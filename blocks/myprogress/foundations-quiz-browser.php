<?php
// This file is part of Moodle - http://moodle.org/.

defined('MOODLE_INTERNAL') || die();
require_once(__DIR__ . '/foundations-quiz-review.php');

$quizviewstate = $quizreserveonly ? ['quizreserve' => 1] : ($quizpublishedonly ? ['quizpublished' => 1] : []);
$quizviewurl = new moodle_url($pageurl, ['panel' => 'quizbank'] + $quizviewstate);
$quiztype = $activeparams['quiztype'] ?? '';
$quiztopic = $activeparams['quiztopic'] ?? '';
$quizquery = $activeparams['quizquery'] ?? '';
$quizcoverageoptions = [
    '' => $copy('All groups', 'Todos los grupos'),
    'mixed' => $copy('Mix groups, least covered first', 'Variar grupos, empezando por los menos cubiertos'),
    'uncovered' => $copy('Only groups without questions', 'Solo grupos sin preguntas'),
    'nonpulse' => $copy('Exclude pulse questions', 'Sin preguntas de pulso'),
    'nonpulsetongue' => $copy('Exclude pulse and tongue questions', 'Sin preguntas de pulso ni lengua'),
];
$quizinventorytopics = [
    $copy('NCBAHM domains', 'Dominios NCBAHM') => array_combine(
        array_map(static fn(string $domain): string => 'domain:' . $domain, array_keys($domains)),
        array_values($domains)
    ),
    $copy('Domain I · Assessment methods', 'Dominio I · Métodos de evaluación') => [
        'method:observation' => $methods['observation'],
        'method:listening' => $copy('Auscultation', 'Auscultación'),
        'method:inquiry' => $methods['inquiry'],
        'method:palpation' => $methods['palpation'],
        'method:bodypalpation' => $copy('Body palpation', 'Palpación corporal'),
        'method:pulse' => $copy('Of palpation · Pulse', 'De palpación · Pulso'),
    ],
];
foreach ($outlineareas as $domain => $areas) {
    $areas = array_diff_key($areas, array_flip(['unknownpattern', 'unknownplan']));
    $quizinventorytopics[$domains[$domain]] = array_combine(
        array_map(static fn(string $code): string => 'outline:' . $code, array_keys($areas)), $areas);
}
$quizinventorytopics[$copy('Course coverage goals', 'Metas de cobertura del curso')] = array_combine(
    array_map(static fn(string $code): string => 'topic:' . $code, array_keys($editorialtopics)), $editorialtopics);
$quiztypes = [
    'single_choice' => $copy('Multiple choice', 'Opción múltiple'),
    'matching' => $copy('Matching', 'Emparejamiento'),
    'multiple_response' => $copy('Multiple response', 'Respuesta múltiple'),
];
$quizreserveitems = block_myprogress_foundations_quiz_reserve($directory);
try {
    $quizitems = $quizreserveonly ? array_values($quizreserveitems) : block_myprogress_foundations_quiz_export($CFG->dataroot)['questions'];
} catch (RuntimeException | JsonException $failure) {
    $quizitems = null;
}
?>
<section id="foundations-quiz-browser" class="fom-bank__panel" aria-labelledby="foundations-quiz-browser-title">
    <div class="fom-bank__section-heading">
        <h3 id="foundations-quiz-browser-title"><?php echo s(match (true) {
            $quizreserveonly => $copy('Reserve bank', 'Banco de reserva'),
            $quizpublishedonly => $copy('Published Quiz / SCORM questions', 'Preguntas publicadas de Quiz / SCORM'),
            default => $copy('Quiz / SCORM source bank', 'Banco fuente de Quiz / SCORM'),
        }); ?></h3>
        <div class="fom-bank__links">
            <?php if ($quizviewstate): ?>
                <a href="<?php echo (new moodle_url($pageurl, ['panel' => 'quizbank']))->out(); ?>"><?php
                    echo s($copy('← Quiz / SCORM source bank', '← Banco fuente de Quiz / SCORM')); ?></a>
            <?php endif; ?>
            <?php if (!$quizpublishedonly): ?>
                <a href="<?php echo (new moodle_url($pageurl, ['panel' => 'quizbank', 'quizpublished' => 1]))->out(); ?>"><?php
                    echo s($copy('Published Quiz questions', 'Preguntas publicadas del Quiz')); ?></a>
            <?php endif; ?>
            <a href="<?php echo (new moodle_url($pageurl, ['panel' => 'exam']))->out(); ?>"><?php
                echo s($copy("← $examlabel inventory", "← Inventario del $examlabel")); ?></a>
        </div>
    </div>
    <?php if ($quizitems === null): ?>
        <p class="alert alert-danger" role="alert"><?php echo s($copy(
            'The Quiz bank could not be read. Check that all three Quiz formats are available in the Study Guide.',
            'No se pudo leer el banco de Quiz. Comprueba que las tres modalidades estén disponibles en la Guía de estudio.'
        )); ?></p>
    <?php else: ?>
        <?php
        $quizsavedbyorigin = array_column($savedquestions, null, 'source');
        $quizmockorigins = block_myprogress_foundations_mock_origins($savedquestions);
        $quizsavedbysourceid = array_column($savedquestions, null, 'quizSourceId');
        $quizsavedbyfingerprint = array_column($savedquestions, null, 'quizFingerprint');
        $trashedorigins = block_myprogress_foundations_trashed_quiz_origins($trashrecords);
        $trashedfingerprints = array_fill_keys(array_filter(array_column($trashrecords, 'quizFingerprint')), true);
        foreach ($quizitems as $position => $question) {
            if (isset($trashedorigins[$question['sourceId']]) || isset($trashedfingerprints[$question['quizFingerprint'] ?? ''])) {
                unset($quizitems[$position]);
                continue;
            }
            $linked = block_myprogress_foundations_quiz_linked(
                $question, $savedquestions, $quizsavedbyorigin, $quizsavedbysourceid, $quizmockorigins
            )
                ?? $quizsavedbyfingerprint[$question['quizFingerprint'] ?? ''] ?? null;
            $published = ($linked['status'] ?? '') === 'published';
            if ((!$quizpublishedonly && !empty($linked['mockOnly']))
                    || (!$quizreserveonly && $published !== $quizpublishedonly) || ($quizavailable && $published)) {
                unset($quizitems[$position]);
            } else {
                $quizitems[$position]['linkedQuestion'] = $linked;
            }
        }
        $quiztopics = array_unique(array_column($quizitems, 'sourceTopic'));
        natcasesort($quiztopics);
        $quiztotal = count($quizitems);
        $quizcounts = array_count_values(array_column($quizitems, 'type'));
        $quizneedle = core_text::strtolower($quizquery);
        [$quiztopicgroup, $quiztopicvalue] = array_pad(explode(':', $quiztopic, 2), 2, '');
        $quizclassifiedfilter = in_array($quiztopicgroup, ['domain', 'method', 'outline', 'topic'], true);
        $quizrankbyslot = $quizcoverage === 'mixed' && !$quizreserveonly
            && ($quizavailable || $quizall) && $quiztopic === '';
        $quizgaps = [];
        if (!$quizpublishedonly && !$exampublished) {
            if ($counts['assessment'] < $quotas['assessment']) {
                foreach ($methodtargets as $method => $target) {
                    $gap = $target - $methodcounts[$method]['published'];
                    if ($gap > 0) {
                        $quizgaps[$method] = $gap;
                    }
                }
            }
            foreach (['differentiation', 'planning'] as $domain) {
                if ($counts[$domain] < $quotas[$domain]) {
                    $quizgaps[$domain] = $quotas[$domain] - $counts[$domain];
                }
            }
        }
        $quizassessmentsearch = $quizavailable && $quiztopic === 'domain:assessment';
        $quizmethods = [];
        $quizslots = [];
        $quizeditorialmatches = [];
        $quizgroups = [];
        $quizcoveragecounts = [];
        $quizgrouplabels = [
            'palpation' => $copy('Body palpation', 'Palpación corporal'),
            'observation' => $copy('Other observation', 'Otras formas de observación'),
            'tongue' => $copy('Tongue observation', 'Observación de la lengua'),
        ]
            + array_diff_key($methods, ['unclassified' => true])
            + ['pulse' => $copy('Pulse', 'Pulso')] + array_diff_key($alloutlineareas, array_flip(['unknownpattern', 'unknownplan']));
        $quizgroup = static function (array $question) use ($assessmentbucket, $outlinearea, $quizgrouplabels): string {
            $group = ($question['domain'] ?? '') === 'assessment' ? $assessmentbucket($question) : $outlinearea($question);
            if ($group === 'observation' && in_array($question['category'] ?? '', ['tonguefindings', 'pulsetongue'], true)) {
                return 'tongue';
            }
            return isset($quizgrouplabels[$group]) ? $group : '';
        };
        $quizexcludedgroups = match ($quizcoverage) {
            'nonpulse' => ['pulse'],
            'nonpulsetongue' => ['pulse', 'tongue'],
            default => [],
        };
        if ($quizcoverage !== '') {
            $quizcoveredquestions = $examquestions + array_filter($savedquestions, static fn(array $question): bool =>
                $question['status'] === 'draft' && ($question['reservedExam'] ?? $question['reviewExam'] ?? null) === $examnumber);
            $quizcoveragecounts = array_count_values(array_map($quizgroup, $quizcoveredquestions));
        }
        $quizopenmatches = [];
        foreach ($quizitems as $position => $question) {
            $classification = $question['linkedQuestion'] ?? $question['reviewedVersion']
                ?? block_myprogress_foundations_quiz_browse_metadata($question);
            $domain = $classification['domain'] ?? '';
            $method = $domain === 'assessment' ? $assessmentbucket($classification) : '';
            $slot = $domain === 'assessment' ? ($method === 'pulse' ? 'palpation' : $method) : $domain;
            $quizitems[$position]['browserClassification'] = $classification;
            $quizitems[$position]['browserMethod'] = $method;
            $quizitems[$position]['browserSlot'] = $slot;
            $questiontext = ($question['original']['prompt'] ?? '') . ' ' . ($question['formattedEnglish']['context'] ?? '');
            $olfactory = preg_match('/\b(?:odou?rs?|smells?|smelling|scents?|olfaction|olfato|olfacción|olores?)\b/iu', $questiontext);
            $auditory = preg_match('/\b(?:listen(?:ing)?|sounds?|voices?|cough(?:t|ing)?|noises?|belch(?:ing)?|hiccups?|sigh(?:ing)?'
                . '|borborygmi|pitch|voz|tos|hipo|ruidos?|sonidos?)\b/iu', $questiontext);
            $auscultation = $method === 'listening' && (!$olfactory || $auditory);
            $quizitems[$position]['browserAuscultation'] = $auscultation;

            $billingfull = ($classification['category'] ?? '') === 'billingcoding'
                && $topiccounts['billingcoding']['published'] >= BLOCK_MYPROGRESS_FOUNDATIONS_BILLING_LIMIT;
            if (isset($quizgaps[$slot]) && !$billingfull && ($slot !== 'listening' || $auscultation)) {
                $quizopenmatches[$slot] = ($quizopenmatches[$slot] ?? 0) + 1;
            }
        }
        $quizmatches = array_filter($quizitems, static function (array $question, int $position) use (
            $quiztopic, $quiztopicgroup, $quiztopicvalue, $quizneedle, $quizavailable, $quizgaps,
            $quizcoverage, $quizgroup, $quizcoveragecounts, $quizexcludedgroups, $quizclassifiedfilter, $outlinearea,
            $quizrankbyslot, $editorialtopics, $topiccounts, &$quizslots, &$quizeditorialmatches, &$quizmethods, &$quizgroups
        ): bool {
            if ($quizavailable || $quizcoverage !== '' || $quizclassifiedfilter) {
                $classification = $question['browserClassification'];
                $domain = $classification['domain'] ?? '';
                if ($quiztopicgroup === 'domain' && $domain !== $quiztopicvalue) {
                    return false;
                }
                if ($quiztopicgroup === 'outline' && $outlinearea($classification) !== $quiztopicvalue) {
                    return false;
                }
                if ($quiztopicgroup === 'topic' && ($classification['category'] ?? '') !== $quiztopicvalue) {
                    return false;
                }
                $method = $question['browserMethod'];
                if ($quiztopicgroup === 'method') {
                    $matchesmethod = match ($quiztopicvalue) {
                        'listening' => $question['browserAuscultation'],
                        'palpation' => in_array($method, ['palpation', 'pulse'], true),
                        'bodypalpation' => $method === 'palpation',
                        default => $method === $quiztopicvalue,
                    };
                    if (!$matchesmethod) {
                        return false;
                    }
                }
                $slot = $question['browserSlot'];
                if ($quizavailable && (!isset($quizgaps[$slot])
                        || (($classification['category'] ?? '') === 'billingcoding'
                            && $topiccounts['billingcoding']['published'] >= BLOCK_MYPROGRESS_FOUNDATIONS_BILLING_LIMIT))) {
                    return false;
                }
                if ($quizrankbyslot && isset($quizgaps[$slot])) {
                    $quizslots[$position] = $slot;
                    $category = $classification['category'] ?? '';
                    $quizeditorialmatches[$position] = isset($editorialtopics[$category]) && empty($topiccounts[$category]['published']);
                }
                if ($quizcoverage !== '') {
                    $group = $quizgroup($classification);
                    if (in_array($group, $quizexcludedgroups, true)
                            || ($quizcoverage === 'uncovered' && ($group === '' || !empty($quizcoveragecounts[$group])))) {
                        return false;
                    }
                    $quizgroups[$position] = $group;
                }
                $quizmethods[$position] = $method;
            }
            if (!$quizclassifiedfilter && $quiztopic !== '' && $question['sourceTopic'] !== $quiztopic) {
                return false;
            }
            if ($quizneedle === '') {
                return true;
            }
            $content = $question['formattedEnglish'];
            $reviewed = $question['reviewedVersion'] ?? [];
            $search = [
                $question['sourceId'], $question['sourceTopic'], $content['topic'], $content['prompt'], $content['context'] ?? '',
                $reviewed['prompt'] ?? '', $reviewed['translations']['es']['prompt'] ?? '',
            ];
            foreach ($content['pairs'] ?? [] as [$left, $right]) {
                array_push($search, $left, $right);
            }
            array_push($search, ...($content['options'] ?? []));
            array_push($search, ...array_column($reviewed['options'] ?? [], 'text'));
            array_push($search, ...array_column($reviewed['translations']['es']['options'] ?? [], 'text'));
            return str_contains(core_text::strtolower(implode(' ', $search)), $quizneedle);
        }, ARRAY_FILTER_USE_BOTH);
        $quizfitcounts = array_count_values(array_column($quizmatches, 'type'));
        if ($quiztype !== '') {
            $quizmatches = array_filter($quizmatches, static fn(array $question): bool => $question['type'] === $quiztype);
        }
        if ($quizassessmentsearch) {
            $quizmatches = block_myprogress_foundations_order_quiz_assessment(
                $quizmatches, $quizmethods, array_intersect_key($quizgaps, $methodtargets)
            );
        }
        if ($quizcoverage !== '') {
            // Give each group one place in each round, ahead of sources without a reliable group.
            $quizrank = [];
            $quizrounds = [];
            foreach (array_keys($quizmatches) as $order => $position) {
                $group = $quizgroups[$position];
                $slot = $quizslots[$position] ?? '';
                $round = $quizrounds[$slot][$group] ?? 0;
                $covered = $quizcoveragecounts[$group] ?? 0;
                $quizrank[$position] = [
                    $group === '', $round, empty($quizeditorialmatches[$position]),
                    $slot === 'planning' && $covered >= ($planningtargets[$group] ?? PHP_INT_MAX),
                    $covered, in_array($group, ['pulse', 'tongue'], true), $order,
                ];
                $quizrounds[$slot][$group] = $round + 1;
            }
            uksort($quizmatches, static fn(int $left, int $right): int => $quizrank[$left] <=> $quizrank[$right]);
        }
        if ($quizrankbyslot) {
            // Show one candidate per open slot group, then give larger gaps more places in the list.
            $quizslotmatches = [];
            $quizslotrank = [];
            foreach (array_keys($quizmatches) as $order => $position) {
                $slot = $quizslots[$position] ?? '';
                if ($slot === '') {
                    $quizslotrank[$position] = [2, 0, $order];
                    continue;
                }
                $index = $quizslotmatches[$slot] ?? 0;
                $quizslotrank[$position] = [(int)($index > 0), ($index + 0.5) / $quizgaps[$slot], $order];
                $quizslotmatches[$slot] = $index + 1;
            }
            uksort($quizmatches, static fn(int $left, int $right): int => $quizslotrank[$left] <=> $quizslotrank[$right]);
        }
        $quizmatchedcount = count($quizmatches);
        $quizpagesize = $quizall ? 25 : $quizlimit;
        $quizlastpage = max(0, (int)ceil($quizmatchedcount / $quizpagesize) - 1);
        $quizpage = min($activeparams['quizpage'] ?? 0, $quizlastpage);
        $quizoffset = $quizpage * $quizpagesize;
        $quizrows = array_slice($quizmatches, $quizoffset, $quizpagesize, true);
        $quizfilters = array_filter(
            ['quiztype' => $quiztype, 'quiztopic' => $quiztopic, 'quizquery' => $quizquery, 'quizcoverage' => $quizcoverage],
            static fn(string $value): bool => $value !== ''
        );
        $quizpagination = static fn(int $number): moodle_url =>
            new moodle_url($quizviewurl, ['quizpage' => $number, 'quizlimit' => $quizlimit, 'quizavailable' => (int)$quizavailable]
                + ($quizall ? ['quizall' => 1] : []) + $quizfilters, 'foundations-quiz-results');
        ?>
        <ul class="fom-bank__question-meta list-unstyled">
            <li class="fom-bank__badge"><?php echo s(match (true) {
                $quizreserveonly => $copy("In reserve · $quiztotal", "En reserva · $quiztotal"),
                $quizpublishedonly => $copy("Published · $quiztotal", "Publicadas · $quiztotal"),
                default => $copy("Unpublished source questions · $quiztotal", "Preguntas fuente sin publicar · $quiztotal"),
            }); ?></li>
            <?php foreach ($quiztypes as $type => $label): ?>
                <li class="fom-bank__badge"><?php echo s($label); ?> · <?php echo (int)($quizcounts[$type] ?? 0); ?></li>
            <?php endforeach; ?>
        </ul>
        <?php if (!$aienabled && !$quizpublishedonly): ?>
            <p role="status"><?php echo s($copy('With Moodle AI disabled, automatic review is available for sources with prepared drafts.',
                'Con la IA de Moodle desactivada, la revisión automática está disponible para fuentes con borradores preparados.')); ?></p>
        <?php endif; ?>
        <?php require(__DIR__ . '/foundations-mock-inference-guide.php'); ?>
        <form method="get" class="fom-bank__form mb-3"
              action="<?php echo $pageurl->out_omit_querystring(); ?>#foundations-quiz-results">
            <input type="hidden" name="panel" value="quizbank">
            <?php if ($quizreserveonly): ?><input type="hidden" name="quizreserve" value="1"><?php endif; ?>
            <?php if ($quizpublishedonly): ?><input type="hidden" name="quizpublished" value="1"><?php endif; ?>
            <input type="hidden" name="lang" value="<?php echo s($lang); ?>">
            <?php if ($quizpublishedonly): ?>
                <input type="hidden" name="exam" value="<?php echo $examnumber; ?>">
            <?php endif; ?>
            <label class="fom-bank__field"><?php echo s($copy('Search questions and answers', 'Buscar en preguntas y respuestas')); ?>
                <input type="search" name="quizquery" value="<?php echo s($quizquery); ?>">
            </label>
            <div class="fom-bank__columns">
                <label class="fom-bank__field"><?php echo s($copy('Format', 'Formato')); ?>
                    <select name="quiztype">
                        <option value=""><?php echo s($copy('All formats', 'Todos los formatos')); ?></option>
                        <?php foreach ($quiztypes as $type => $label): ?>
                            <option value="<?php echo s($type); ?>"<?php echo $quiztype === $type ? ' selected' : ''; ?>>
                                <?php echo s($label); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="fom-bank__field"><?php echo s($copy('Quiz topic', 'Tema del Quiz')); ?>
                    <select name="quiztopic">
                        <option value=""><?php echo s($copy('All topics', 'Todos los temas')); ?></option>
                        <?php foreach ($quizinventorytopics as $label => $filters): ?>
                            <optgroup label="<?php echo s($label); ?>">
                                <?php foreach ($filters as $value => $text): ?>
                                    <option value="<?php echo s($value); ?>"<?php echo $quiztopic === $value ? ' selected' : ''; ?>>
                                        <?php echo s($text); ?>
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endforeach; ?>
                        <optgroup label="<?php echo s($copy('Original Quiz topics', 'Temas originales del Quiz')); ?>">
                            <?php foreach ($quiztopics as $topic): ?>
                                <option value="<?php echo s($topic); ?>"<?php echo $quiztopic === $topic ? ' selected' : ''; ?>>
                                    <?php echo s($topic); ?>
                                </option>
                            <?php endforeach; ?>
                        </optgroup>
                    </select>
                </label>
            </div>
            <?php if (!$quizpublishedonly): ?>
                <label class="fom-bank__field"><?php echo s($copy('Coverage in the selected exam', 'Cobertura del examen seleccionado')); ?>
                    <select name="quizcoverage">
                        <?php foreach ($quizcoverageoptions as $value => $label): ?>
                            <option value="<?php echo s($value); ?>"<?php echo $quizcoverage === $value ? ' selected' : ''; ?>>
                                <?php echo s($label); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small><?php echo s($copy('Counts published questions and drafts assigned to this exam.',
                        'Cuenta las preguntas publicadas y los borradores asignados a este examen.')); ?></small>
                </label>
            <?php endif; ?>
            <div class="fom-bank__links align-items-end">
                <?php if (!$quizpublishedonly): ?>
                    <div class="fom-bank__field">
                        <label class="mb-0" for="foundations-quiz-target-exam"><?php
                            echo s($copy('Target exam', 'Examen de destino')); ?></label>
                        <select id="foundations-quiz-target-exam" name="exam">
                            <?php foreach ($examnumbers as $number): ?>
                                <?php
                                $label = $copy("Exam $number", "Examen $number");
                                if (is_file("$directory/exam-$number.json")) {
                                    $label .= $copy(' · Published', ' · Publicado');
                                }
                                ?>
                                <option value="<?php echo $number; ?>"<?php echo $examnumber === $number ? ' selected' : ''; ?>>
                                    <?php echo s($label); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
                <label class="fom-bank__field"><?php echo s($copy('Questions per page', 'Preguntas por página')); ?>
                    <select name="quizlimit">
                        <?php for ($limitoption = 1; $limitoption <= 10; $limitoption++): ?>
                            <option value="<?php echo $limitoption; ?>"<?php echo $quizlimit === $limitoption ? ' selected' : ''; ?>>
                                <?php echo $limitoption; ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </label>
                <label>
                    <input type="checkbox" name="quizall" value="1"<?php echo $quizall ? ' checked' : ''; ?>>
                    <?php echo s($copy('Load all results as you scroll', 'Cargar todos los resultados al desplazarte')); ?>
                </label>
                <button type="submit"><?php echo s($copy('Search', 'Buscar')); ?></button>
                <?php if ($quizfilters): ?>
                    <?php $quizclearurl = new moodle_url($quizviewurl,
                        ['quizlimit' => $quizlimit, 'quizavailable' => (int)$quizavailable]
                            + ($quizall ? ['quizall' => 1] : []), 'foundations-quiz-results'); ?>
                    <a href="<?php echo $quizclearurl->out(); ?>"><?php echo s($copy('Clear filters', 'Quitar filtros')); ?></a>
                <?php endif; ?>
            </div>
            <?php if (!$quizpublishedonly): ?>
                <input type="hidden" name="quizavailable" value="0">
                <label>
                    <input type="checkbox" name="quizavailable" value="1"<?php echo $quizavailable ? ' checked' : ''; ?>>
                    <?php echo s($copy('Only questions for open slots in the selected exam',
                        'Solo preguntas para cupos disponibles del examen seleccionado')); ?>
                </label>
            <?php endif; ?>
        </form>
        <h4 id="foundations-quiz-results" class="fom-bank__question" data-first="<?php echo $quizoffset + 1; ?>"
            data-last="<?php echo $quizoffset + count($quizrows); ?>" data-total="<?php echo $quizmatchedcount; ?>"><?php
            if ($quizmatchedcount === 0) {
                echo s($quizreserveonly && !$quizreserveitems
                    ? $copy('No Quiz questions have been sent to reserve yet.', 'Aún no hay preguntas del Quiz en reserva.')
                    : $copy('No questions match these filters.', 'Ninguna pregunta coincide con estos filtros.'));
            } else {
                $quizfirst = $quizoffset + 1;
                $quizlast = $quizoffset + count($quizrows);
                echo s($copy(
                    "Questions {$quizfirst}–{$quizlast} of $quizmatchedcount",
                    "Preguntas {$quizfirst}–{$quizlast} de $quizmatchedcount"
                ));
            }
        ?></h4>
        <?php if ($quizgaps): ?>
            <nav class="fom-bank__links mb-3" aria-label="<?php
                echo s($copy('Open slots and candidates by group', 'Cupos y candidatas por grupo')); ?>">
                <?php foreach ($quizgaps as $slot => $gap): ?>
                    <?php
                    $matches = $quizopenmatches[$slot] ?? 0;
                    $slottopic = isset($methodtargets[$slot]) ? "method:$slot" : "domain:$slot";
                    $sloturl = new moodle_url($quizviewurl, [
                        'quiztopic' => $slottopic, 'quizlimit' => $quizlimit, 'quizavailable' => 1, 'quizcoverage' => 'mixed',
                    ], 'foundations-quiz-results');
                    ?>
                    <a href="<?php echo $sloturl->out(); ?>"<?php
                        echo $quizquery === '' && $quiztopic === $slottopic ? ' aria-current="page"' : ''; ?>><?php
                        echo s(($slot === 'listening' ? $copy('Auscultation', 'Auscultación') : ($methods[$slot] ?? $domains[$slot])) . $copy(
                            " · $gap open · $matches candidates", " · $gap cupos · $matches candidatas")); ?></a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>
        <?php if (!$quizmatchedcount && !$quizviewstate && ($quizavailable || $quizclassifiedfilter)): ?>
            <p><a href="<?php echo $findlaterquestions($quizclassifiedfilter ? $quiztopic : '')->out(); ?>"><?php
                echo s($copy('Find questions in later exams', 'Buscar preguntas en exámenes posteriores')); ?></a></p>
        <?php endif; ?>
        <?php if (!$quizmatchedcount && $quizavailable && $quiztotal): ?>
            <div class="fom-bank__links mb-3">
                <a href="<?php echo (new moodle_url($quizviewurl, ['quizavailable' => 0, 'quizall' => 1],
                    'foundations-quiz-results'))->out(); ?>"><?php echo s($copy(
                        "View all $quiztotal available questions", "Ver las $quiztotal preguntas disponibles")); ?></a>
            </div>
        <?php endif; ?>
        <?php if ($quizavailable): ?>
            <nav class="fom-bank__links mb-3" aria-label="<?php
                echo s($copy('Available questions by format', 'Preguntas disponibles por formato')); ?>">
                <?php foreach ($quiztypes as $type => $label): ?>
                    <?php $fiturl = new moodle_url($quizviewurl, ['quiztype' => $type, 'quizlimit' => $quizlimit, 'quizavailable' => 1]
                        + ($quizall ? ['quizall' => 1] : []) + $quizfilters, 'foundations-quiz-results'); ?>
                    <a href="<?php echo $fiturl->out(); ?>"<?php echo $quiztype === $type ? ' aria-current="page"' : ''; ?>>
                        <?php echo s($label); ?> (<?php echo (int)($quizfitcounts[$type] ?? 0); ?>)
                    </a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>
        <?php if ($action === 'reviewquizsource' && $error !== ''): ?>
            <p class="alert alert-danger" role="alert"><?php echo s($error); ?></p>
        <?php endif; ?>
        <div id="foundations-quiz-cards">
        <?php foreach ($quizrows as $position => $quizitem): ?>
            <?php
            $quizformatted = $quizitem['formattedEnglish'];
            $quizreviewed = $quizitem['reviewedVersion'] ?? null;
            $inquizreserve = isset($quizreserveitems[$quizitem['sourceId']]);
            $quizsaved = $quizitem['linkedQuestion'];
            $quizpublished = ($quizsaved['status'] ?? '') === 'published';
            ?>
            <article class="fom-bank__question<?php echo $quizall ? ' fom-bank__quiz-full-list-card' : ''; ?>"
                     id="<?php echo s($quizitem['sourceId']); ?>">
                <div class="fom-bank__question-meta">
                    <span class="fom-bank__badge fom-bank__question-number">#<?php echo $position + 1; ?></span>
                    <span class="fom-bank__badge"><?php echo s($quiztypes[$quizitem['type']]); ?></span>
                    <span class="fom-bank__badge"><?php echo s($quizitem['sourceTopic']); ?></span>
                    <?php if (!empty($quizgroups[$position])): ?>
                        <?php
                        $group = $quizgroups[$position];
                        $label = $quizgrouplabels[$group];
                        $covered = $quizcoveragecounts[$group] ?? 0;
                        ?>
                        <span class="fom-bank__badge"><?php echo s($copy("$label · $covered in exam coverage",
                            "$label · $covered en la cobertura del examen")); ?></span>
                    <?php elseif (isset($quizmethods[$position]) && ($quizmethods[$position] === 'pulse' || isset($methods[$quizmethods[$position]]))): ?>
                        <?php $quizmethodlabel = $quizmethods[$position] === 'pulse'
                            ? $copy('Pulse · Palpation', 'Pulso · Palpación') : $methods[$quizmethods[$position]]; ?>
                        <span class="fom-bank__badge"><?php echo s($quizsaved === null
                            ? $copy("Suggested · $quizmethodlabel", "Sugerido · $quizmethodlabel") : $quizmethodlabel); ?></span>
                    <?php endif; ?>
                    <?php if (!$quizavailable && isset($quizslots[$position])): ?>
                        <span class="fom-bank__badge"><?php echo s($copy('Suggested for an open slot', 'Sugerida para un cupo pendiente')); ?></span>
                    <?php endif; ?>
                    <span class="fom-bank__badge fom-bank__question-id"><?php echo s($quizitem['sourceId']); ?></span>
                    <?php if ($inquizreserve): ?>
                        <span class="fom-bank__badge"><?php echo s($copy('In reserve', 'En reserva')); ?></span>
                    <?php endif; ?>
                    <?php if ($quizsaved !== null): ?>
                        <?php
                        $quizassignedexam = $quizpublished ? block_myprogress_foundations_published_exam_number($quizsaved)
                            : ($quizsaved['reservedExam'] ?? null);
                        $quizsavedlabel = $quizpublished ? $copy('Published', 'Publicada') : $copy('Draft', 'Borrador');
                        if ($quizassignedexam !== null) {
                            $quizsavedlabel .= $copy(" · Exam $quizassignedexam", " · Examen $quizassignedexam");
                        } elseif ($quizpublished && !empty($quizsaved['mockOnly'])) {
                            $quizsavedlabel .= ' · Mock';
                        }
                        ?>
                        <a class="fom-bank__badge<?php echo $quizpublished ? ' fom-bank__badge--published' : ''; ?>" href="<?php
                            echo (new moodle_url($pageurl, ['draft' => $quizsaved['questionId']] + $quizdraftparams))->out(); ?>"><?php
                                echo s($quizsavedlabel); ?></a>
                    <?php endif; ?>
                </div>
                <div class="fom-bank__card-actions">
                    <?php if (!$quizpublished || $inquizreserve): ?>
                        <form method="post" action="<?php echo $activeurl->out(); ?>">
                            <input type="hidden" name="sesskey" value="<?php echo s(sesskey()); ?>">
                            <input type="hidden" name="quizsource" value="<?php echo s($quizitem['sourceId']); ?>">
                            <button type="submit" name="action" value="<?php echo $inquizreserve ? 'releasequizsource' : 'reservequizsource'; ?>">
                                <?php echo s($inquizreserve ? $copy('Remove from reserve', 'Quitar de reserva')
                                    : $copy('Send to reserve', 'Enviar a reserva')); ?>
                            </button>
                        </form>
                    <?php endif; ?>
                    <?php if ($quizsaved === null): ?>
                        <?php
                        $pendingmatch = $SESSION->foundationsquizmatches[$examnumber][$quizitem['sourceId']] ?? null;
                        $pendingpreview = isset($pendingmatch['pairIndex']) && $pendingmatch['sourceVersion']
                            === hash('sha256', serialize($quizformatted)) ? $pendingmatch['preview'] : null;
                        $canreviewquiz = $aienabled || block_myprogress_foundations_quiz_reviewed_correspondence($quizitem) !== null;
                        ?>
                        <?php if ($canreviewquiz || $pendingpreview !== null): ?>
                            <form method="post" class="fom-bank__quiz-review-form"
                                  action="<?php echo (new moodle_url($activeurl, [], 'foundations-quiz-results'))->out(); ?>">
                                <input type="hidden" name="sesskey" value="<?php echo s(sesskey()); ?>">
                                <input type="hidden" name="quizsource" value="<?php echo s($quizitem['sourceId']); ?>">
                                <input type="hidden" name="action" value="reviewquizsource">
                                <?php if ($canreviewquiz): ?>
                                    <button class="fom-bank__automatic" type="submit" data-wait-label="<?php echo s($copy(
                                        'Preparing bilingual feedback…', 'Preparando feedback bilingüe…'
                                    )); ?>"><?php echo s($quizitem['type'] === 'multiple_response'
                                        ? $copy('Convert to single choice', 'Convertir a opción múltiple')
                                        : $copy('Automatically review', 'Revisar automáticamente')); ?></button>
                                <?php endif; ?>
                                <span class="fom-bank__question-note" data-quiz-review-status role="status" hidden></span>
                                <?php if ($quizitem['type'] === 'matching'): ?>
                                    <div data-quiz-matching-choice<?php echo $pendingpreview === null ? ' hidden' : ''; ?>>
                                        <input type="hidden" name="quizmatchdecision" value="<?php echo s($pendingpreview['decision'] ?? ''); ?>">
                                        <p class="fom-bank__question-note">
                                            <strong><?php echo s($copy('Original answer', 'Respuesta original')); ?></strong>
                                            <span lang="en" data-quiz-match-original><?php echo s($pendingpreview['original'] ?? ''); ?></span>
                                        </p>
                                        <p class="fom-bank__question-note">
                                            <strong><?php echo s($copy('AI answer', 'Respuesta de la IA')); ?></strong>
                                            <span lang="en" data-quiz-match-proposed><?php echo s($pendingpreview['proposed'] ?? ''); ?></span>
                                            <span lang="es" data-quiz-match-translation><?php echo s($pendingpreview['translation'] ?? ''); ?></span>
                                        </p>
                                        <div class="fom-bank__links">
                                            <?php if ($aienabled): ?>
                                                <button type="submit" name="quizmatchchoice" value="original" data-wait-label="<?php
                                                    echo s($copy('Preparing original answer…', 'Preparando la respuesta original…')); ?>"><?php
                                                    echo s($copy('Use original answer', 'Usar respuesta original')); ?></button>
                                            <?php endif; ?>
                                            <button type="submit" name="quizmatchchoice" value="accept" data-wait-label="<?php
                                                echo s($copy('Saving draft…', 'Guardando borrador…')); ?>"><?php
                                                echo s($copy('Accept AI answer', 'Aceptar respuesta de la IA')); ?></button>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </form>
                        <?php endif; ?>
                        <a href="<?php echo (new moodle_url($pageurl, [
                            'manual' => 1, 'quizsource' => $quizitem['sourceId'],
                        ] + $quizdraftparams, 'foundations-draft-editor'))->out(); ?>"><?php
                            echo s($copy('Edit manually', 'Editar manualmente')); ?></a>
                    <?php else: ?>
                        <?php $quizdrafturl = new moodle_url($pageurl, ['draft' => $quizsaved['questionId']] + $quizdraftparams); ?>
                        <a href="<?php echo $quizdrafturl->out(); ?>"><?php echo s($quizpublished
                            ? $copy('View published question', 'Ver pregunta publicada')
                            : $copy('Open draft and exam options', 'Abrir borrador y opciones de examen')); ?></a>
                        <?php if (!$quizpublished): ?>
                            <a href="<?php echo (new moodle_url($quizdrafturl, ['edit' => 1], 'foundations-draft-editor'))->out(); ?>">
                                <?php echo s($copy('Edit manually', 'Editar manualmente')); ?></a>
                            <?php if ($aienabled): ?>
                                <a class="fom-bank__automatic" href="<?php echo (new moodle_url($quizdrafturl,
                                    ['autoreview' => 1], 'foundations-ai-review'))->out(); ?>"><?php
                                    echo s($copy('Review with instructions', 'Revisar con instrucciones')); ?></a>
                            <?php endif; ?>
                        <?php endif; ?>
                    <?php endif; ?>
                    <?php $trashcontrol($quizitem['sourceId']); ?>
                </div>
                <?php if (!empty($quizformatted['context'])): ?>
                    <p class="fom-bank__case" lang="en"><?php echo s($quizformatted['context']); ?></p>
                <?php endif; ?>
                <p class="fom-bank__stem" lang="en"><?php echo s($quizformatted['prompt']); ?></p>
                <?php if ($quizitem['type'] === 'matching'): ?>
                    <div class="fom-bank__inventory">
                        <table lang="en">
                            <caption lang="<?php echo s($lang); ?>"><?php echo s($copy('Correct matches', 'Correspondencias correctas')); ?></caption>
                            <tbody>
                                <?php foreach ($quizformatted['pairs'] as [$item, $match]): ?>
                                    <tr><th scope="row"><?php echo s($item); ?></th><td><?php echo s($match); ?></td></tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <ul class="fom-bank__answers" lang="en">
                        <?php foreach ($quizformatted['options'] as $index => $option): ?>
                            <li<?php echo in_array($index, $quizformatted['correctOptionIndices'], true) ? ' class="fom-bank__correct"' : ''; ?>>
                                <strong><?php echo s(chr(65 + $index)); ?>.</strong> <?php echo s($option); ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <p class="fom-bank__key"><strong><?php echo s($copy('Answer', 'Respuesta')); ?>:</strong> <?php
                        echo s(implode(', ', array_map(static fn(int $index): string => chr(65 + $index),
                            $quizformatted['correctOptionIndices']))); ?></p>
                <?php endif; ?>
                <?php if (!empty($quizformatted['feedback'])): ?>
                    <div class="fom-bank__feedback" lang="en"><p><?php echo s($quizformatted['feedback']); ?></p></div>
                <?php endif; ?>
                <?php if ($quizreviewed !== null): ?>
                    <details class="fom-bank__filters">
                        <summary><?php echo s($copy('Reviewed bilingual version', 'Versión bilingüe revisada')); ?></summary>
                        <?php foreach (['en' => $quizreviewed, 'es' => $quizreviewed['translations']['es']] as $locale => $version): ?>
                            <div lang="<?php echo s($locale); ?>" class="mb-2">
                                <p class="fom-bank__stem"><?php echo s($version['prompt']); ?></p>
                                <ul class="fom-bank__answers">
                                    <?php foreach ($version['options'] as $option): ?>
                                        <li<?php echo $option['label'] === $quizreviewed['correctLabel'] ? ' class="fom-bank__correct"' : ''; ?>>
                                            <strong><?php echo s($option['label']); ?>.</strong> <?php echo s($option['text']); ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                                <div class="fom-bank__feedback"><p><?php echo s($version['explanation']); ?></p></div>
                            </div>
                        <?php endforeach; ?>
                    </details>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
        </div>
        <?php if ($quizlastpage > 0): ?>
            <nav class="fom-bank__links" aria-label="<?php echo s($copy('Quiz pages', 'Páginas del Quiz')); ?>">
                <?php if ($quizpage > 0): ?>
                    <a rel="prev" href="<?php echo $quizpagination($quizpage - 1)->out(); ?>"><?php
                        echo s($copy('← Previous questions', '← Preguntas anteriores')); ?></a>
                <?php endif; ?>
                <?php if ($quizpage < $quizlastpage): ?>
                    <a rel="next"<?php echo $quizall ? ' data-quiz-load-more' : ''; ?>
                       href="<?php echo $quizpagination($quizpage + 1)->out(); ?>"><?php
                        echo s($quizall ? $copy('Load more questions', 'Cargar más preguntas')
                            : $copy('Next questions →', 'Preguntas siguientes →')); ?></a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>
<script>
    const initializeQuizReviews = root => root.querySelectorAll('.fom-bank__quiz-review-form').forEach(form => {
        const buttons = [...form.querySelectorAll('button[type="submit"]')];
        const status = form.querySelector('[data-quiz-review-status]');
        const matching = form.querySelector('[data-quiz-matching-choice]');
        const labels = buttons.map(button => button.textContent);
        const noResult = <?php echo json_encode($copy('Moodle did not return a review result.',
            'Moodle no devolvió un resultado de la revisión.'), JSON_HEX_TAG | JSON_THROW_ON_ERROR); ?>;
        const connectionError = <?php echo json_encode($copy('Could not reach Moodle to review this question.',
            'No se pudo conectar con Moodle para revisar esta pregunta.'), JSON_HEX_TAG | JSON_THROW_ON_ERROR); ?>;
        const reset = () => {
            buttons.forEach((button, index) => {
                button.disabled = false;
                button.textContent = labels[index];
            });
        };

        form.addEventListener('submit', async event => {
            event.preventDefault();
            const button = event.submitter || buttons[0];
            if (button.disabled) {
                return;
            }
            const fields = new URLSearchParams(new FormData(form, button));
            buttons.forEach(control => control.disabled = true);
            button.textContent = button.dataset.waitLabel;
            status.hidden = true;

            try {
                const response = await fetch(form.getAttribute('action'), {
                    method: 'POST',
                    headers: {Accept: 'application/json'},
                    body: fields,
                });
                const type = response.headers.get('Content-Type') || '';
                const result = type.includes('application/json') ? await response.json() : {};
                if (response.ok && typeof result.draftUrl === 'string' && result.draftUrl) {
                    window.location.assign(result.draftUrl);
                    return;
                }
                status.textContent = result.error || `${noResult} (HTTP ${response.status})`;
                status.hidden = false;
                if (matching && result.matching) {
                    matching.querySelector('[data-quiz-match-original]').textContent = result.matching.original;
                    matching.querySelector('[data-quiz-match-proposed]').textContent = result.matching.proposed;
                    matching.querySelector('[data-quiz-match-translation]').textContent = result.matching.translation;
                    form.elements.quizmatchdecision.value = result.matching.decision;
                    matching.hidden = false;
                }
                reset();
            } catch (error) {
                status.textContent = connectionError;
                status.hidden = false;
                reset();
            }
        });
        window.addEventListener('pageshow', reset);
    });
    initializeQuizReviews(document);

    const cardList = document.getElementById('foundations-quiz-cards');
    const resultCount = document.getElementById('foundations-quiz-results');
    const loadMore = document.querySelector('[data-quiz-load-more]');
    if (cardList && resultCount && loadMore) {
        const loadingLabel = <?php echo json_encode($copy('Loading questions…', 'Cargando preguntas…'),
            JSON_HEX_TAG | JSON_THROW_ON_ERROR); ?>;
        const defaultLabel = loadMore.textContent.trim();
        const loadedIds = new Set(Array.from(cardList.children, card => card.id));
        let loading = false;
        let failed = false;
        const appendQuestions = async () => {
            if (loading || failed) {
                return;
            }
            loading = true;
            observer?.unobserve(loadMore);
            loadMore.textContent = loadingLabel;
            loadMore.setAttribute('aria-busy', 'true');
            try {
                const response = await fetch(loadMore.href);
                if (!response.ok) {
                    throw new Error();
                }
                const page = new DOMParser().parseFromString(await response.text(), 'text/html');
                const batch = page.getElementById('foundations-quiz-cards');
                const range = page.getElementById('foundations-quiz-results');
                if (!batch || !range) {
                    throw new Error();
                }
                const fragment = document.createDocumentFragment();
                Array.from(batch.children).forEach(card => {
                    if (!loadedIds.has(card.id)) {
                        loadedIds.add(card.id);
                        fragment.append(card);
                    }
                });
                initializeQuizReviews(fragment);
                cardList.append(fragment);
                resultCount.textContent = <?php echo json_encode($copy('Questions', 'Preguntas'), JSON_HEX_TAG | JSON_THROW_ON_ERROR); ?>
                    + ` ${resultCount.dataset.first}–${range.dataset.last} `
                    + <?php echo json_encode($copy('of', 'de'), JSON_HEX_TAG | JSON_THROW_ON_ERROR); ?> + ` ${range.dataset.total}`;
                const next = page.querySelector('[data-quiz-load-more]');
                if (next) {
                    loadMore.href = next.getAttribute('href');
                    observer?.observe(loadMore);
                } else {
                    loadMore.remove();
                }
            } catch (error) {
                // Leave the link available for standard navigation if an incremental request fails.
                failed = true;
            } finally {
                loading = false;
                loadMore.textContent = defaultLabel;
                loadMore.removeAttribute('aria-busy');
            }
        };
        const observer = 'IntersectionObserver' in window ? new IntersectionObserver(entries => {
            if (entries.some(entry => entry.isIntersecting)) {
                appendQuestions();
            }
        }, {rootMargin: '400px'}) : null;
        loadMore.addEventListener('click', event => {
            if (!failed && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey) {
                event.preventDefault();
                appendQuestions();
            }
        });
        observer?.observe(loadMore);
    }
</script>
