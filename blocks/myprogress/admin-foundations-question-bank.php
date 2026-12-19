<?php
// This file is part of Moodle - http://moodle.org/.

require_once(__DIR__ . '/../../config.php');
require_login();
$context = context_system::instance();
require_capability('moodle/site:config', $context);
require_once(__DIR__ . '/foundations-question-drafts.php');
require_once(__DIR__ . '/foundations-clinical-lib.php');
require_once(__DIR__ . '/foundations-exam-projects.php');
$directory = $CFG->dataroot . '/foundations-question-drafts';
$clinicalcases = block_myprogress_foundations_clinical_catalogue($directory);
$clinicalexamcode = BLOCK_MYPROGRESS_FOUNDATIONS_CLINICAL_EXAM_ONE;

$spanish = preg_match('/^es(?:[_-]|$)/i', optional_param('lang', 'en', PARAM_ALPHANUMEXT)) === 1;
$lang = $spanish ? 'es' : 'en';
$clinicalexamtitle = BLOCK_MYPROGRESS_FOUNDATIONS_CLINICAL_EXAM_ONE_TITLE[$lang];
$copy = static fn(string $en, string $es): string => $spanish ? $es : $en;
$route = '/blocks/myprogress/admin-foundations-question-bank.php';
$examnumber = optional_param('exam', 1, PARAM_INT);
$examnumbers = block_myprogress_foundations_exam_numbers($directory);
if (!in_array($examnumber, $examnumbers, true)) {
    throw new invalid_parameter_exception('Unknown Foundations exam.');
}
$examlabel = $copy("Exam $examnumber", "Examen $examnumber");
$examparams = $examnumber === 1 ? [] : ['exam' => $examnumber];
$pageurl = new moodle_url($route, ['lang' => $lang] + $examparams);
$namedcode = optional_param('namedproject', '', PARAM_ALPHANUMEXT);
$namedproject = block_myprogress_foundations_exam_project($directory, $namedcode);
$trashurl = new moodle_url($pageurl, ['panel' => 'trash'], 'foundations-trash');
$trashrecords = block_myprogress_foundations_trash($directory);
$panel = optional_param('panel', '', PARAM_ALPHA);
$findtopic = optional_param('findtopic', '', PARAM_RAW_TRIMMED);
if (!preg_match('/\A(?:domain|method|outline|topic):[a-z]+\z/', $findtopic)) {
    $findtopic = '';
}
$findlaterquestions = static fn(string $topic = ''): moodle_url => new moodle_url($pageurl,
    ['panel' => 'laterquestions'] + ($topic === '' ? [] : ['findtopic' => $topic]), 'foundations-later-questions');
$laterquestionsurl = $findlaterquestions($findtopic);
$quizreserveonly = optional_param('quizreserve', false, PARAM_BOOL);
$quizpublishedonly = !$quizreserveonly && optional_param('quizpublished', false, PARAM_BOOL);
$quizlimit = min(10, max(1, optional_param('quizlimit', 10, PARAM_INT)));
$quizall = optional_param('quizall', false, PARAM_BOOL);
$quizquery = optional_param('quizquery', '', PARAM_RAW_TRIMMED);
$examfile = "$directory/exam-$examnumber.json";
$preparedbatchfiles = $examnumber === 7 ? array_values(array_filter([
    "$CFG->dataroot/foundations-exam-7-prepared-batch.json",
    "$CFG->dataroot/foundations-exam-7-prepared-next-batch.json",
    "$CFG->dataroot/foundations-exam-7-prepared-final-batch.json",
    "$CFG->dataroot/foundations-exam-7-prepared-replacement-batch.json",
], 'is_readable')) : (in_array($examnumber, [8, 9, 10], true) ? array_values(array_filter([
    "$CFG->dataroot/foundations-exam-$examnumber-prepared-batch.json",
    "$CFG->dataroot/foundations-exam-$examnumber-prepared-next-batch.json",
    "$CFG->dataroot/foundations-exam-$examnumber-prepared-third-batch.json",
    "$CFG->dataroot/foundations-exam-$examnumber-prepared-fourth-batch.json",
    "$CFG->dataroot/foundations-exam-$examnumber-prepared-scorm-batch.json",
    "$CFG->dataroot/foundations-exam-$examnumber-prepared-scorm-extra-batch.json",
    "$CFG->dataroot/foundations-exam-$examnumber-prepared-final-batch.json",
], 'is_readable')) : []);
$quizavailable = !$quizpublishedonly && optional_param('quizavailable',
    !$quizreserveonly && !is_file($examfile) && !preg_match('/\AFQ-[a-f0-9]{24}\z/', $quizquery), PARAM_BOOL);
$quizcoverage = optional_param('quizcoverage', '', PARAM_ALPHA);
if ($quizpublishedonly || !in_array($quizcoverage, ['mixed', 'uncovered', 'nonpulse', 'nonpulsetongue'], true)) {
    $quizcoverage = '';
}
$quizbrowsestate = ['panel' => 'quizbank'] + array_filter([
    'quizreserve' => $quizreserveonly ? 1 : 0,
    'quizpublished' => $quizpublishedonly ? 1 : 0,
    'quiztype' => optional_param('quiztype', '', PARAM_ALPHANUMEXT),
    'quiztopic' => optional_param('quiztopic', '', PARAM_RAW_TRIMMED),
    'quizquery' => $quizquery,
    'quizcoverage' => $quizcoverage,
    'quizpage' => max(0, optional_param('quizpage', 0, PARAM_INT)),
    'quizlimit' => $quizlimit,
    'quizall' => (int)$quizall,
], static fn($value): bool => $value !== 0 && $value !== '') + ['quizavailable' => (int)$quizavailable];
$quizdraftparams = $panel === 'quizbank' || optional_param('quizreturn', false, PARAM_BOOL)
    ? ['quizreturn' => 1] + array_diff_key($quizbrowsestate, ['panel' => true]) : [];
$filterdomain = optional_param('domainfilter', '', PARAM_ALPHA);
$filtertopic = optional_param('topicfilter', '', PARAM_ALPHA);
$filteroutline = optional_param('outlinefilter', '', PARAM_ALPHA);
$filtermethod = optional_param('methodfilter', '', PARAM_ALPHA);
$filterchapter = optional_param('chapterfilter', '', PARAM_ALPHANUM);
$filterstatus = optional_param('statusfilter', '', PARAM_ALPHA);
$filtercase = optional_param('casefilter', '', PARAM_ALPHANUMEXT);
$clinicalfilters = array_filter([
    'clinicalcase' => optional_param('clinicalcase', '', PARAM_ALPHANUMEXT),
    'clinicaldomain' => optional_param('clinicaldomain', '', PARAM_ALPHA),
    'clinicalstatus' => optional_param('clinicalstatus', '', PARAM_ALPHA),
]);
$clinicalreview = optional_param('clinicalreview', false, PARAM_BOOL);
$reviewbatch = $examnumber === 2 && optional_param('reviewbatch', false, PARAM_BOOL);
$listpage = max(0, optional_param('page', 0, PARAM_INT));
$listparams = array_filter([
    'domainfilter' => $filterdomain, 'topicfilter' => $filtertopic, 'statusfilter' => $filterstatus,
    'casefilter' => $filtercase, 'chapterfilter' => $filterchapter, 'methodfilter' => $filtermethod, 'outlinefilter' => $filteroutline, 'page' => $listpage,
    'reviewbatch' => $reviewbatch ? 1 : 0,
]) + $clinicalfilters + ($clinicalreview ? ['clinicalreview' => 1] : []) + ($namedproject ? ['namedproject' => $namedcode] : []);
$guideurl = new moodle_url('/blocks/myprogress/study-guide.php', ['area' => 'foundations', 'lang' => $lang]);
$guidelinesuffix = $spanish ? '-es' : '';
$guidelineurl = new moodle_url("/study-guide/guidelines/foundations{$guidelinesuffix}.html");
$domains = [
    'assessment' => $copy('I. Patient Assessment Methods (28%)', 'I. Métodos de evaluación del paciente (28 %)'),
    'differentiation' => $copy('II. Pathomechanisms and Pattern Differentiation (38%)', 'II. Mecanismos patológicos y diferenciación de patrones (38 %)'),
    'planning' => $copy('III. Treatment Planning (34%)', 'III. Planificación del tratamiento (34 %)'),
];
$domainsforai = [
    'assessment' => 'Patient Assessment Methods: observation, listening and smelling, inquiry, palpation.',
    'differentiation' => 'Pathomechanisms and Pattern Differentiation: interpret the findings using Chinese medicine theories.',
    'planning' => 'Treatment Planning: select or prioritize principles, adapt a plan, or explain self-care and diet.',
];
$letters = ['A', 'B', 'C', 'D'];
$id = optional_param('draft', '', PARAM_RAW_TRIMMED);
if ($id !== '' && !preg_match('/\AFOM-[a-f0-9]{24}\z/', $id)) {
    throw new invalid_parameter_exception('Invalid Foundations draft ID.');
}
if ($id !== '' && isset($trashrecords[$id])) {
    redirect($trashurl);
}
$candidates = [];
$seed = json_decode(require(__DIR__ . '/foundations-exam-candidates.php'), true, 32, JSON_THROW_ON_ERROR);
foreach ($clinicalcases as $case) {
    array_push($seed, ...array_values($case['questions']));
}
foreach ($seed as $candidate) {
    $candidate = block_myprogress_foundations_import_draft($candidate);
    if (!isset($trashrecords[$candidate['questionId']])) {
        $candidates[$candidate['questionId']] = $candidate;
    }
}
$exam2batch = [
    'FOM-8f419d7e69d0a55a3bf5f476', 'FOM-d902d6f32b5216093f1c6360',
    'FOM-59481f1d104cccd66593d67b', 'FOM-0629c6becfc34fe669cb35b9',
];
$path = "$directory/$id.json";
$stored = $id !== '' && is_file($path) ? file_get_contents($path) : '';
if ($id !== '' && $stored === '' && !isset($candidates[$id])) {
    throw new invalid_parameter_exception('Unknown Foundations draft.');
}
$draft = $stored === '' ? ($candidates[$id] ?? []) : json_decode($stored, true, 32, JSON_THROW_ON_ERROR);
$clinicalquestionlocked = false;
if ($clinicalreview && $id !== '') {
    $clinicalsourcecase = $draft['caseId'] ?? '';
    if (!isset($clinicalcases[$clinicalsourcecase])) {
        throw new invalid_parameter_exception('Unknown clinical question.');
    }
    $clinicalquestionlocked = is_file("$directory/case-$clinicalsourcecase.json");
    $clinicalpath = "$directory/clinical-edit-$id.json";
    $stored = is_file($clinicalpath) ? file_get_contents($clinicalpath) : '';
    if ($stored !== '') {
        $draft = json_decode($stored, true, 32, JSON_THROW_ON_ERROR);
    } else {
        $draft['status'] = 'draft';
        unset($draft['examNumber'], $draft['reservedExam'], $draft['reviewExam'], $draft['mockOnly']);
    }
}
$revision = $stored === '' ? '' : hash('sha256', $stored);
$title = $copy('NCBAHM Foundations Question Bank', 'Banco de preguntas NCBAHM · Foundations');
$quotas = block_myprogress_foundations_exam_quotas();
$topics = block_myprogress_foundations_exam_topics();
$editorialtopics = block_myprogress_foundations_editorial_topics($lang);
$editorialtopic = optional_param('editorialtopic', '', PARAM_ALPHA);
$editorialtopic = $id === '' && isset($editorialtopics[$editorialtopic]) ? $editorialtopic : '';
$chapters = block_myprogress_foundations_exam_chapters($lang) + ['unclassified' => $copy('Unclassified', 'Sin clasificar')];
$methodtargets = block_myprogress_foundations_assessment_targets();
$publicationexams = range(1, BLOCK_MYPROGRESS_FOUNDATIONS_ACTIVE_EXAMS);
$missingproject = array_values(array_diff($publicationexams, $examnumbers))[0] ?? null;
$reservedraftsurl = new moodle_url($pageurl, ['statusfilter' => 'reserve'], 'foundations-saved-drafts');
$publicationavailability = static function (int $number, string $domain, string $method, array $saved, string $category = '')
        use ($directory, $candidates): string {
    if (is_file("$directory/exam-$number.json")) {
        return 'released';
    }
    if ($number > BLOCK_MYPROGRESS_FOUNDATIONS_ACTIVE_EXAMS) {
        return 'reserve';
    }
    $questions = block_myprogress_foundations_exam_questions($saved, $number);
    if ($category === 'billingcoding' && block_myprogress_foundations_billing_count($questions) >= BLOCK_MYPROGRESS_FOUNDATIONS_BILLING_LIMIT) {
        return 'billingfull';
    }
    return block_myprogress_foundations_has_exam_slot($questions, $domain, $method, $candidates) ? '' : 'full';
};
$outlineareas = block_myprogress_foundations_outline_areas($lang);
$alloutlineareas = $outlineareas['differentiation'] + $outlineareas['planning'];
$planningtargets = ['principles' => 12, 'priorities' => 6, 'modifyplan' => 5, 'explainplan' => 4, 'selfcare' => 4, 'diet' => 3];
$planningfocus = optional_param('planningfocus', '', PARAM_ALPHA);
$planningfocus = $id === '' && isset($planningtargets[$planningfocus]) ? $planningfocus : '';
$outlinearea = static fn(array $question): string =>
    block_myprogress_foundations_outline_area($question, $candidates, $outlineareas);
$methods = [
    'observation' => $copy('Observation', 'Observación'),
    'listening' => $copy('Listening and smelling', 'Auscultación y olfato'),
    'inquiry' => $copy('Inquiry', 'Interrogatorio'),
    'palpation' => $copy('Palpation', 'Palpación'),
    'unclassified' => $copy('Unclassified assessment method', 'Método de evaluación sin clasificar'),
];
$examurl = new moodle_url('/blocks/myprogress/foundations-exam-one.php', ['lang' => $lang] + $examparams);
$examlisturl = new moodle_url('/course/view.php', ['id' => 30]);
$isquestionpublished = $clinicalquestionlocked || ($draft['status'] ?? '') === 'published';
$canapplytheory = static fn(array $question): bool => ($question['status'] ?? '') === 'draft'
    && ($question['category'] ?? '') === 'fiveelements' && empty($question['caseId']);
$error = '';
$idea = '';
$manualfeedback = [];
$feedbackinvalid = false;
$completionlanguage = '';
$domain = $draft['domain'] ?? '';
$topic = $draft['topic'] ?? '';
$category = $draft['category'] ?? '';
$chapter = $draft ? block_myprogress_foundations_question_chapter($draft, $candidates) : 'unclassified';
$assessmentmethod = $draft ? block_myprogress_foundations_assessment_method($draft, $candidates) : '';
$questionarea = $outlinearea($draft);
$source = $draft['source'] ?? '';
if ($planningfocus !== '' && $_SERVER['REQUEST_METHOD'] === 'GET' && optional_param('manual', false, PARAM_BOOL)) {
    $domain = 'planning';
    $questionarea = $planningfocus;
    $topic = $outlineareas['planning'][$planningfocus];
    $category = match ($planningfocus) {
        'priorities' => 'rootbranch',
        'selfcare' => 'prevention',
        'diet' => 'nutrition',
        default => 'strategies',
    };
    $chapter = 'ch69';
}
if ($editorialtopic !== '' && $_SERVER['REQUEST_METHOD'] === 'GET' && optional_param('manual', false, PARAM_BOOL)) {
    $domain = 'planning';
    $questionarea = $editorialtopic === 'nutrition' ? 'diet' : 'priorities';
    $topic = $editorialtopics[$editorialtopic];
    $category = $editorialtopic;
}
$caseid = $id === '' ? optional_param('case', '', PARAM_ALPHANUMEXT) : ($draft['caseId'] ?? '');
$caseinference = $id === '' && isset($clinicalcases[$caseid]) && optional_param('caseinference', false, PARAM_BOOL);
if ($caseinference && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $domain = 'differentiation';
    $category = 'casehistory';
    $topic = $clinicalcases[$caseid]['title'][$lang] . $copy(' · Clinical inference', ' · Inferencia clínica');
    $source = $clinicalcases[$caseid]['source'];
    $idea = $copy(
        'Ask the learner to combine at least two findings and distinguish the best interpretation from a plausible alternative.',
        'Pide al estudiante que combine al menos dos hallazgos y distinga la mejor interpretación de una alternativa plausible.'
    );
}

$export = static function (array $question): array {
    $key = $question['correctLabel'];
    return array_merge(
        array_intersect_key($question, array_flip(['questionId', 'domain', 'category', 'chapter', 'caseId', 'topic', 'source', 'status', 'examNumber', 'mockOnly', 'assessmentMethod', 'outlineArea'])),
        block_myprogress_foundations_export_locale($question['en'], $key, false),
        [
            'correctLabel' => $key,
            'translations' => ['es' => block_myprogress_foundations_export_locale($question['es'], $key, true)],
        ]
    );
};
if ($id !== '' && optional_param('download', false, PARAM_BOOL)) {
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $id . '.json"');
    $metadata = ['chapter' => $chapter] + ($assessmentmethod === '' ? [] : ['assessmentMethod' => $assessmentmethod]);
    if ($questionarea !== '') {
        $metadata['outlineArea'] = $questionarea;
    }
    echo json_encode($export($metadata + $draft), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}
if (optional_param('downloadquiz', false, PARAM_BOOL)) {
    require_once(__DIR__ . '/foundations-quiz-export.php');
    try {
        $quizexport = json_encode(
            block_myprogress_foundations_quiz_export($CFG->dataroot),
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT
        );
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="foundations-quiz-preguntas.json"');
        header('Cache-Control: private, no-store');
        echo $quizexport, PHP_EOL;
        exit;
    } catch (RuntimeException | JsonException $failure) {
        $error = $copy(
            'The full Quiz could not be downloaded. Check that the three Quiz banks are available in the Study Guide.',
            'No se pudo descargar el cuestionario completo. Comprueba que los tres bancos de Quiz estén disponibles en la Guía de estudio.'
        );
    }
}

$action = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_sesskey();
    $action = required_param('action', PARAM_ALPHA);
    if ($clinicalreview && $id !== '' && (!in_array($action, ['save', 'review', 'approveclinicalquestion'], true)
            || $clinicalquestionlocked)) {
        throw new invalid_parameter_exception('This action is unavailable for the clinical question.');
    }
}
if ($action === 'copylaterdrafts') {
    $selectedsource = optional_param('copyquestion', '', PARAM_ALPHANUMEXT);
    $loadprepared = optional_param('loadprepared', false, PARAM_BOOL);
    $lock = \core\lock\lock_config::get_lock_factory('block_myprogress_foundations_exam')->get_lock('exam-1', 10);
    $count = $skipped = 0;
    $copyfailed = false;
    try {
        if (!$lock) {
            throw new RuntimeException('exam lock');
        }
        $revisions = [];
        $saved = block_myprogress_foundations_read_drafts($directory, $revisions);
        if ($loadprepared) {
            if (!$preparedbatchfiles || is_file($examfile)) {
                throw new RuntimeException('prepared batch unavailable');
            }
            $shortlist = [];
            foreach ($preparedbatchfiles as $preparedbatchfile) {
                $json = file_get_contents($preparedbatchfile, false, null, 0, 800001);
                if ($json === false || strlen($json) > 800000) {
                    throw new RuntimeException('prepared batch file');
                }
                $items = json_decode($json, true, 32, JSON_THROW_ON_ERROR);
                if (!is_array($items) || !array_is_list($items) || !$items
                        || count($items) > BLOCK_MYPROGRESS_FOUNDATIONS_REVIEW_BATCH_SIZE) {
                    throw new InvalidArgumentException('prepared batch size');
                }
                $prepared = [];
                $ids = [];
                foreach ($items as $item) {
                    $question = block_myprogress_foundations_import_draft($item);
                    block_myprogress_foundations_require_mock_feedback($question);
                    $qid = $question['questionId'];
                    if (isset($ids[$qid])) {
                        throw new InvalidArgumentException('prepared batch duplicate');
                    }
                    $ids[$qid] = true;
                    if (isset($saved[$qid])) {
                        $question = $saved[$qid];
                        if ($question['status'] !== 'draft' || isset($question['reservedExam']) || isset($question['reviewExam'])) {
                            continue;
                        }
                        block_myprogress_foundations_require_mock_feedback(block_myprogress_foundations_validate_draft($question));
                    } elseif (is_file("$directory/$qid.json")) {
                        continue;
                    }
                    if (preg_match('/\AFQ-[a-f0-9]{24}\z/', $item['sourceReference'] ?? '')) {
                        $question['copiedFromQuizSourceId'] = $item['sourceReference'];
                    }
                    if (preg_match('/\A[a-f0-9]{64}\z/', $item['sourceFingerprint'] ?? '')) {
                        $question['copiedFromQuizFingerprint'] = $item['sourceFingerprint'];
                    }
                    $prepared[$qid] = $question;
                }
                [, , $shortlist] = block_myprogress_foundations_later_shortlist(
                    $directory, $examnumber, $saved, $candidates, $topics, $outlineareas, '', $prepared
                );
                if (array_filter($shortlist)) {
                    break;
                }
            }
        } else {
            [, , $shortlist, , $pool] = block_myprogress_foundations_later_shortlist(
                $directory, $examnumber, $saved, $candidates, $topics, $outlineareas, $findtopic
            );
        }
        if ($selectedsource !== '' && !$loadprepared) {
            // A review alternative may share a slot with an assigned draft while the exam still needs an approved question.
            $shortlist = array_map(static fn(array $rows): array => array_filter($rows, static fn(array $row): bool =>
                $row['question']['questionId'] === $selectedsource), $pool);
        }
        foreach ($shortlist as $rows) {
            foreach ($rows as $row) {
                if ($count >= BLOCK_MYPROGRESS_FOUNDATIONS_REVIEW_BATCH_SIZE) {
                    break 2;
                }
                $sourcequestion = $row['question'];
                $copyid = block_myprogress_foundations_later_draft_id($examnumber, $sourcequestion['questionId']);
                try {
                    if ($row['exam'] === 0) {
                        $sourcequestion['reviewExam'] = $examnumber;
                        unset($sourcequestion['reservedExam']);
                        $sourcequestion['updated'] = time();
                        $sourcequestion['updatedBy'] = (int)$USER->id;
                        block_myprogress_foundations_write_draft($directory, $sourcequestion['questionId'], $sourcequestion,
                            $revisions[$sourcequestion['questionId']] ?? '');
                        $count++;
                        continue;
                    }
                    $newdraft = $row['content'];
                    $newdraft += [
                        'questionId' => $copyid, 'status' => 'draft', 'reviewExam' => $examnumber,
                        'copiedFromQuestionId' => $sourcequestion['copiedFromQuestionId'] ?? $sourcequestion['questionId'],
                        'copiedFromExam' => $row['exam'],
                        'updated' => time(), 'updatedBy' => (int)$USER->id,
                    ] + array_filter([
                        'chapter' => block_myprogress_foundations_question_chapter($sourcequestion, $candidates),
                        'assessmentMethod' => block_myprogress_foundations_assessment_method($sourcequestion, $candidates),
                        'outlineArea' => $outlinearea($sourcequestion),
                    ]) + array_intersect_key($sourcequestion, array_flip([
                        'domain', 'category', 'topic', 'source', 'caseId', 'caseContext',
                    ]));
                    foreach (['quizSourceId' => 'copiedFromQuizSourceId', 'quizFingerprint' => 'copiedFromQuizFingerprint'] as $field => $alias) {
                        if (isset($sourcequestion[$field]) || isset($sourcequestion[$alias])) {
                            $newdraft[$alias] = $sourcequestion[$field] ?? $sourcequestion[$alias];
                        }
                    }
                    block_myprogress_foundations_write_draft($directory, $copyid, $newdraft, '');
                    $count++;
                } catch (DomainException $failure) {
                    $skipped++;
                }
            }
        }
    } catch (RuntimeException | InvalidArgumentException | JsonException $failure) {
        $copyfailed = true;
    } finally {
        if ($lock) {
            $lock->release();
        }
    }
    if ($copyfailed) {
        redirect($laterquestionsurl,
            $copy("The copy stopped after saving $count drafts. You can run it again.",
                "La copia se detuvo después de guardar $count borradores. Puedes ejecutarla de nuevo."),
            null, \core\output\notification::NOTIFY_ERROR);
    }
    $destination = ($count > 0 || $loadprepared) && $selectedsource === ''
        ? new moodle_url($pageurl, ['statusfilter' => 'examdraft'], 'foundations-saved-drafts')
        : $laterquestionsurl;
    $message = $count > 0 ? $copy("$count drafts ready for review in $examlabel.",
        "$count borradores listos para revisar en el $examlabel.")
        : ($selectedsource === ''
            ? $copy('No questions are available to copy into the remaining slots.',
                'No hay preguntas disponibles para copiar en los cupos restantes.')
            : $copy('That question has already been copied or no longer fits an open slot.',
                'Esa pregunta ya se copió o su cupo ya no está pendiente.'));
    if ($skipped > 0) {
        $message .= ' ' . $copy("$skipped questions could not be copied.", "$skipped preguntas no se pudieron copiar.");
    }
    redirect($destination, $message, null, \core\output\notification::NOTIFY_SUCCESS);
}
if ($action === 'trashquestion' || $action === 'restorequestion') {
    $trashid = required_param('trashid', PARAM_ALPHANUMEXT);
    if (!preg_match('/\A(?:FOM|FQ)-[a-f0-9]{24}\z/', $trashid)) {
        throw new invalid_parameter_exception('Invalid Foundations question ID.');
    }
    $lock = \core\lock\lock_config::get_lock_factory('block_myprogress_foundations_exam')->get_lock('exam-1', 10);
    $trasherror = '';
    try {
        if (!$lock) {
            throw new RuntimeException('exam lock');
        }
        if ($action === 'restorequestion') {
            $originalpath = "$directory/$trashid.json";
            if (is_file($originalpath)) {
                $original = json_decode((string)file_get_contents($originalpath), true, 32, JSON_THROW_ON_ERROR);
                $number = block_myprogress_foundations_published_exam_number($original);
                if ($number !== null && !is_file("$directory/exam-$number.json")
                        && !block_myprogress_foundations_has_exam_slot(
                            block_myprogress_foundations_exam_questions(block_myprogress_foundations_read_drafts($directory), $number),
                            $original['domain'], block_myprogress_foundations_assessment_method($original, $candidates),
                            $candidates, $original['category'] ?? ''
                        )) {
                    throw new DomainException('restore slot');
                }
            }
            block_myprogress_foundations_set_trash($directory, $trashid, null);
        } elseif (!isset($trashrecords[$trashid])) {
            $trashrevision = optional_param('revision', '', PARAM_ALPHANUM);
            if (str_starts_with($trashid, 'FQ-')) {
                require_once(__DIR__ . '/foundations-quiz-review.php');
                $item = block_myprogress_foundations_quiz_find($CFG->dataroot, $trashid);
                $record = ['title' => $item['sourceTopic'], 'quizSourceId' => $trashid,
                    'quizFingerprint' => $item['quizFingerprint'] ?? null,
                    'prompt' => $item['formattedEnglish']['context'] ?? $item['formattedEnglish']['prompt']];
            } else {
                $revisions = [];
                $saved = block_myprogress_foundations_read_drafts($directory, $revisions);
                $snapshot = is_file($examfile) ? json_decode((string)file_get_contents($examfile), true, 32, JSON_THROW_ON_ERROR) : [];
                $item = $saved[$trashid] ?? $candidates[$trashid] ?? (array_column($snapshot['questions'] ?? [], null, 'questionId')[$trashid] ?? null);
                if ($item === null || $trashrevision !== ($revisions[$trashid] ?? '')) {
                    throw new DomainException('revision');
                }
                $record = ['title' => $item['topic'], 'prompt' => $item[$lang]['prompt']]
                    + array_intersect_key($item, ['quizSourceId' => true, 'quizFingerprint' => true]);
            }
            block_myprogress_foundations_set_trash($directory, $trashid,
                $record + ['trashed' => time(), 'trashedBy' => (int)$USER->id], $trashrevision);
        }
    } catch (DomainException $failure) {
        $trasherror = $failure->getMessage() === 'restore slot'
            ? $copy('The exam has no slot for this question. Free a compatible slot before restoring it.',
                'El examen no tiene cupo para esta pregunta. Libera un cupo compatible antes de restaurarla.')
            : $copy('The question changed. Reload it before moving it to the trash.',
                'La pregunta cambió. Recárgala antes de moverla a la papelera.');
    } catch (InvalidArgumentException | RuntimeException | JsonException $failure) {
        $trasherror = $copy('Moodle could not update the trash. Reload and try again.',
            'Moodle no pudo actualizar la papelera. Recarga y vuelve a intentarlo.');
    } finally {
        if ($lock) {
            $lock->release();
        }
    }
    if ($trasherror !== '') {
        redirect($action === 'restorequestion' ? $trashurl : new moodle_url($pageurl,
            str_starts_with($trashid, 'FQ-') ? ['panel' => 'quizbank'] + $quizbrowsestate : ['draft' => $trashid]),
            $trasherror, null, \core\output\notification::NOTIFY_ERROR);
    }
    $trashed = $action === 'trashquestion';
    $destination = $trashed && ($panel === 'quizbank' || $quizdraftparams)
        ? new moodle_url($pageurl, $quizbrowsestate, 'foundations-quiz-results') : $trashurl;
    redirect($destination, $trashed ? $copy('Question moved to the trash.', 'Pregunta movida a la papelera.')
        : $copy('Question restored.', 'Pregunta restaurada.'), null, \core\output\notification::NOTIFY_SUCCESS);
}
if ($action === 'browseavailable') {
    $targetexam = required_param('generationexam', PARAM_INT);
    if (!in_array($targetexam, $examnumbers, true)) {
        throw new invalid_parameter_exception('Unknown Foundations exam.');
    }
    redirect(new moodle_url($route, [
        'lang' => $lang, 'exam' => $targetexam, 'panel' => 'quizbank',
        'quizavailable' => 0, 'quizall' => 1, 'quizcoverage' => 'mixed',
    ], 'foundations-quiz-results'));
}
$aiaction = \core_ai\aiactions\generate_text::class;
$providers = \core_ai\manager::get_providers_for_actions([$aiaction], true);
$aienabled = !empty($providers[$aiaction]);
$quizsourceid = optional_param('quizsource', '', PARAM_ALPHANUMEXT);
$quizsourceitem = null;
$quizmanual = $id === '' && $quizsourceid !== '' && (optional_param('manual', false, PARAM_BOOL) || $action === 'save');
if ($quizmanual || $action === 'reviewquizsource') {
    require_once(__DIR__ . '/foundations-quiz-review.php');
    try {
        $quizsourceitem = block_myprogress_foundations_quiz_find($CFG->dataroot, $quizsourceid);
    } catch (InvalidArgumentException | RuntimeException | JsonException $failure) {
        $error = $copy('The selected Quiz question is no longer available. Return to Quiz / SCORM and try again.',
            'La pregunta seleccionada ya no está disponible. Vuelve al Quiz / SCORM e inténtalo de nuevo.');
    }
    if ($quizsourceitem !== null && $quizmanual && $action === '') {
        $saved = block_myprogress_foundations_read_drafts($directory);
        $linked = block_myprogress_foundations_quiz_linked(
            $quizsourceitem, $saved, array_column($saved, null, 'source'), array_column($saved, null, 'quizSourceId')
        );
        if ($linked !== null) {
            $params = ['draft' => $linked['questionId']];
            if ($linked['status'] !== 'published') {
                $params['edit'] = 1;
            }
            redirect(new moodle_url($pageurl, $params + $quizdraftparams, 'foundations-preview'));
        }
        if (isset($quizsourceitem['reviewedVersion'])) {
            $draft = block_myprogress_foundations_import_draft($quizsourceitem['reviewedVersion']);
        } elseif ($quizsourceitem['type'] === 'single_choice'
                && count($quizsourceitem['formattedEnglish']['options']) === 4) {
            $formatted = $quizsourceitem['formattedEnglish'];
            $prompt = trim(($formatted['context'] ?? '') . "\n\n" . $formatted['prompt']);
            $draft = [
                'correctLabel' => $letters[$formatted['correctOptionIndices'][0]],
                'en' => ['prompt' => $prompt, 'options' => array_combine($letters, $formatted['options'])],
            ];
        }
        $metadata = $draft + block_myprogress_foundations_quiz_browse_metadata($quizsourceitem);
        $domain = $metadata['domain'] ?? $domain;
        $category = $metadata['category'] ?? $category;
        $topic = $metadata['topic'] ?? $quizsourceitem['sourceTopic'];
        $chapter = $metadata['chapter'] ?? $chapter;
        $assessmentmethod = $metadata['assessmentMethod'] ?? $assessmentmethod;
        $questionarea = $metadata['outlineArea'] ?? $questionarea;
        $source = block_myprogress_foundations_quiz_provenance($quizsourceitem)['source'];
    }
}
if ($action === 'reservequizsource' || $action === 'releasequizsource') {
    $panel = 'quizbank';
    require_once(__DIR__ . '/foundations-quiz-review.php');
    try {
        $reserveitem = $action === 'reservequizsource'
            ? block_myprogress_foundations_quiz_find($CFG->dataroot, $quizsourceid) : null;
        block_myprogress_foundations_quiz_set_reserve($directory, $quizsourceid, $reserveitem, (int)$USER->id);
        $anchor = $quizreserveonly && $reserveitem === null ? 'foundations-quiz-results' : $quizsourceid;
        redirect(new moodle_url($pageurl, $quizbrowsestate, $anchor), $reserveitem !== null
            ? $copy('Question saved in the reserve bank.', 'Pregunta guardada en el banco de reserva.')
            : $copy('Question removed from the reserve bank.', 'Pregunta retirada del banco de reserva.'),
            null, \core\output\notification::NOTIFY_SUCCESS);
    } catch (InvalidArgumentException | DomainException | RuntimeException | JsonException $failure) {
        $error = $copy('The reserve bank could not be updated. Reload and try again.',
            'No se pudo actualizar el banco de reserva. Recarga la página e inténtalo de nuevo.');
    }
} elseif ($action === 'reviewquizsource') {
    $quizjson = ($_SERVER['HTTP_ACCEPT'] ?? '') === 'application/json';
    $quizmatchchoice = optional_param('quizmatchchoice', '', PARAM_ALPHA);
    $matchpreview = null;
    $openquizdraft = static function (array $question, string $message = '') use ($quizjson, $pageurl, $quizdraftparams): never {
        $url = new moodle_url($pageurl, ['draft' => $question['questionId']] + $quizdraftparams, 'foundations-preview');
        if ($quizjson) {
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
            echo json_encode(['draftUrl' => $url->out(false)], JSON_THROW_ON_ERROR);
            exit;
        }
        redirect($url, $message, null, \core\output\notification::NOTIFY_SUCCESS);
    };
    if ($quizsourceitem !== null) {
        try {
            $saved = block_myprogress_foundations_read_drafts($directory);
            $linked = block_myprogress_foundations_quiz_linked(
                $quizsourceitem, $saved, array_column($saved, null, 'source'), array_column($saved, null, 'quizSourceId')
            );
            if ($linked !== null) {
                $openquizdraft($linked);
            }
            if ($quizsourceitem['sourceId'] === 'FQ-0366fb2ec1481c961ab6a2fb') {
                throw new InvalidArgumentException('ambiguous eye colour key');
            }
            $sourceversion = hash('sha256', serialize($quizsourceitem['formattedEnglish']));
            $pendingmatch = null;
            if (in_array($quizmatchchoice, ['accept', 'original'], true)) {
                $pendingmatch = $SESSION->foundationsquizmatches[$examnumber][$quizsourceid] ?? null;
                $decision = optional_param('quizmatchdecision', '', PARAM_ALPHANUM);
                if ($quizsourceitem['type'] !== 'matching' || ($pendingmatch['sourceVersion'] ?? null) !== $sourceversion
                        || !isset($pendingmatch['pairIndex']) || !hash_equals($pendingmatch['preview']['decision'], $decision)) {
                    throw new InvalidArgumentException('matching choice');
                }
            }
            $review = $quizmatchchoice === 'accept' ? $pendingmatch['draft']
                : block_myprogress_foundations_quiz_reviewed_correspondence($quizsourceitem);
            if ($review === null) {
                if (!$aienabled) {
                    throw new DomainException('provider');
                }
                $related = array_values(array_filter($saved, static fn(array $record): bool =>
                    ($record['topic'] ?? '') === $quizsourceitem['sourceTopic']
                    || str_contains($record['source'] ?? '', ' · ' . $quizsourceitem['sourceTopic'] . ' · ')));
                $matchingpair = block_myprogress_foundations_quiz_matching_pair(
                    $quizsourceitem, $saved, $examnumber, $pendingmatch['pairIndex'] ?? null
                );
                $review = block_myprogress_foundations_quiz_review($quizsourceitem,
                    array_slice(array_column(array_column($related, 'en'), 'prompt'), -12), $context->id, $USER->id,
                    $matchingpair, $quizmatchchoice === 'original',
                    block_myprogress_foundations_quiz_response_focus($quizsourceitem, $saved, $examnumber));
            }
            $result = block_myprogress_foundations_quiz_save_review($directory, $quizsourceitem, $review, $candidates,
                $examnumber, (int)$USER->id);
            unset($SESSION->foundationsquizmatches[$examnumber][$quizsourceid]);
            $savedquiz = $result['question'];
            $message = ($savedquiz['reviewExam'] ?? null) === $examnumber && !isset($savedquiz['reservedExam'])
                ? $copy("Draft saved for review in $examlabel. No publication slot was reserved.",
                    "Borrador guardado para revisar en el $examlabel. Quedó sin cupo reservado para publicación.")
                : $copy('Quiz question ready for review in the bank.', 'Pregunta del Quiz lista para revisar en el banco.');
            $openquizdraft($savedquiz, $message);
        } catch (block_myprogress_foundations_quiz_matching_conflict $failure) {
            $review = $failure->draft;
            $key = $review['correctLabel'];
            $matchpreview = [
                'original' => $failure->originalanswer,
                'proposed' => $review['en']['options'][$key],
                'translation' => $review['es']['options'][$key],
                'decision' => hash('sha256', serialize($review)),
            ];
            $SESSION->foundationsquizmatches[$examnumber][$quizsourceid] = [
                'sourceVersion' => $sourceversion, 'pairIndex' => $matchingpair['index'], 'draft' => $review, 'preview' => $matchpreview,
            ];
            $error = $copy('The AI changed the matched answer. Choose which answer to keep in the draft.',
                'La IA cambió la respuesta del par. Elige cuál conservar en el borrador.');
        } catch (DomainException $failure) {
            $error = match ($failure->getMessage()) {
                'provider' => $copy('Moodle AI is unavailable. You can edit this source manually.',
                    'La IA de Moodle no está disponible. Puedes editar esta pregunta manualmente.'),
                'question in trash' => $copy('This question was moved to the trash.', 'Esta pregunta se movió a la papelera.'),
                default => $copy('A matching question is already in the bank. The existing version was kept.',
                    'Ya existe una pregunta coincidente en el banco. Se conservó la versión guardada.'),
            };
        } catch (UnexpectedValueException | InvalidArgumentException $failure) {
            $error = $failure->getMessage() === 'ambiguous eye colour key'
                ? $copy('Verify the source before drafting. The stem gives a dull white colour, but the recorded answer is Heat.',
                    'Verifica la fuente antes de redactar. El enunciado indica un color blanco apagado y la clave registrada es Calor.')
                : block_myprogress_foundations_ai_review_error($failure, $spanish);
        } catch (RuntimeException | JsonException $failure) {
            $error = $copy('Moodle could not save the reviewed draft. Try again.',
                'Moodle no pudo guardar el borrador revisado. Vuelve a intentarlo.');
        }
    }
    if ($quizjson) {
        http_response_code(422);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode(['error' => $error] + ($matchpreview === null ? [] : ['matching' => $matchpreview]), JSON_THROW_ON_ERROR);
        exit;
    }
    $panel = 'quizbank';
} elseif ($action === 'createexam') {
    $lock = \core\lock\lock_config::get_lock_factory('block_myprogress_foundations_exam')->get_lock('exam-1', 10);
    try {
        if (!$lock) {
            throw new RuntimeException('lock');
        }
        $projects = block_myprogress_foundations_exam_numbers($directory);
        $newexam = array_values(array_diff($publicationexams, $projects))[0] ?? null;
        if ($newexam === null) {
            throw new DomainException('exam plan');
        }
        block_myprogress_foundations_create_exam_project($directory, $newexam);
    } catch (DomainException | RuntimeException $failure) {
        $error = $copy('The exam could not be created. Try again.', 'No se pudo crear el examen. Vuelve a intentarlo.');
    } finally {
        if ($lock) {
            $lock->release();
        }
    }
    if ($error === '') {
        redirect(new moodle_url($pageurl, ['panel' => 'exam', 'exam' => $newexam]));
    }
} elseif ($action === 'classifychapter') {
    $panel = 'exam';
    $selectedchapter = required_param('chapter', PARAM_ALPHANUM);
    $selectedmethod = optional_param('assessmentmethod', $assessmentmethod, PARAM_ALPHA);
    $selectedarea = optional_param('outlinearea', $questionarea, PARAM_ALPHA);
    try {
        if ($domain === 'assessment' && !isset($methods[$selectedmethod])) {
            throw new InvalidArgumentException('assessment method');
        }
        if (block_myprogress_foundations_published_exam_number($draft) !== $examnumber || !isset($chapters[$selectedchapter])) {
            throw new InvalidArgumentException('chapter');
        }
        if (isset($outlineareas[$domain]) && !isset($outlineareas[$domain][$selectedarea])) {
            throw new InvalidArgumentException('outline area');
        }
        $draft['chapter'] = $selectedchapter;
        if (isset($outlineareas[$domain])) {
            $draft['outlineArea'] = $selectedarea;
        }
        if ($domain === 'assessment') {
            $draft['assessmentMethod'] = $selectedmethod;
        }
        block_myprogress_foundations_write_draft($directory, $id, $draft, required_param('revision', PARAM_ALPHANUM));
        redirect(new moodle_url($pageurl, ['panel' => 'exam'] + $listparams, 'foundations-exam-questions'),
            $copy('Question classification saved.', 'Clasificación de la pregunta guardada.'),
            null, \core\output\notification::NOTIFY_SUCCESS);
    } catch (InvalidArgumentException | DomainException | RuntimeException $failure) {
        $error = $copy('The classification could not be saved. Reload the builder and try again.',
            'No se pudo guardar la clasificación. Recarga el constructor y vuelve a intentarlo.');
        $id = '';
    }
} elseif ($action === 'assignquizreview') {
    try {
        if ($stored === '' || ($draft['status'] ?? '') !== 'draft' || empty($draft['quizSourceId'])
                || isset($draft['reservedExam']) || is_file($examfile) || $examnumber > BLOCK_MYPROGRESS_FOUNDATIONS_ACTIVE_EXAMS) {
            throw new DomainException('review assignment');
        }
        $draft['reviewExam'] = $examnumber;
        $draft['updated'] = time();
        $draft['updatedBy'] = (int)$USER->id;
        block_myprogress_foundations_write_draft($directory, $id, $draft, required_param('revision', PARAM_ALPHANUM));
        redirect(new moodle_url($pageurl, ['draft' => $id] + $quizdraftparams, 'foundations-preview'),
            $copy("Draft saved for review in $examlabel.", "Borrador guardado para revisar en el $examlabel."),
            null, \core\output\notification::NOTIFY_SUCCESS);
    } catch (DomainException | RuntimeException $failure) {
        $error = $copy('The draft could not be assigned for review. Reload it and check its status.',
            'No se pudo asignar el borrador para revisión. Recárgalo y comprueba su estado.');
    }
} elseif ($action === 'reservetonext') {
    $lock = \core\lock\lock_config::get_lock_factory('block_myprogress_foundations_exam')->get_lock('exam-1', 10);
    try {
        $submitted = required_param('revision', PARAM_ALPHANUM);
        $expected = $stored === '' ? hash('sha256', serialize($draft)) : $revision;
        $currentexam = $isquestionpublished ? block_myprogress_foundations_published_exam_number($draft)
            : ($draft['reservedExam'] ?? $examnumber);
        if (!$lock || $id === '' || $submitted !== $expected || $currentexam !== $examnumber
                || ($isquestionpublished && is_file($examfile))) {
            throw new DomainException('exam assignment');
        }
        $reservemethod = block_myprogress_foundations_assessment_method($draft, $candidates);
        if (!isset($quotas[$draft['domain']]) || ($draft['domain'] === 'assessment' && !isset($methodtargets[$reservemethod]))) {
            throw new DomainException('missing classification');
        }
        $revisions = [];
        $saved = block_myprogress_foundations_read_drafts($directory, $revisions);
        if (($revisions[$id] ?? '') !== $revision) {
            throw new DomainException('exam assignment');
        }
        $nextexam = block_myprogress_foundations_open_exam_slot(
            $directory, $examnumber + 1, $saved, $draft['domain'], $reservemethod, $candidates, true, $draft['category'] ?? '');
        $draft['status'] = 'draft';
        unset($draft['reservedExam']);
        if ($nextexam !== null) {
            $draft['reservedExam'] = $nextexam;
        }
        $draft['updated'] = time();
        $draft['updatedBy'] = (int)$USER->id;
        unset($draft['examNumber'], $draft['published'], $draft['publishedBy'], $draft['reviewExam']);
        block_myprogress_foundations_write_draft($directory, $id, $draft, $revision);
    } catch (DomainException | RuntimeException $failure) {
        $error = $failure->getMessage() === 'missing classification'
            ? $copy('Choose a domain and, for Domain I, an assessment method before reserving a slot.',
                'Selecciona un dominio y, para el Dominio I, un método de evaluación antes de reservar un cupo.')
            : $copy('The question could not be reserved. Reload the exam to check its status.',
                'No se pudo reservar la pregunta. Recarga el examen para comprobar su estado.');
    } finally {
        if ($lock) {
            $lock->release();
        }
    }
    if ($error === '') {
        if ($nextexam === null) {
            redirect($reservedraftsurl, $copy('Question saved in the draft reserve.', 'Pregunta guardada en la reserva de borradores.'),
                null, \core\output\notification::NOTIFY_SUCCESS);
        }
        $destination = $isquestionpublished ? ['panel' => 'exam'] + $listparams : ['exam' => $nextexam, 'draft' => $id];
        $anchor = $isquestionpublished ? 'foundations-exam-questions' : 'foundations-preview';
        redirect(new moodle_url($pageurl, $destination, $anchor),
            $copy("Question reserved for Exam $nextexam.", "Pregunta reservada para el Examen $nextexam."),
            null, \core\output\notification::NOTIFY_SUCCESS);
    }
    if ($isquestionpublished) {
        $panel = 'exam';
        $id = '';
    }
} elseif ($action === 'convertclinicalcase') {
    $sourceid = required_param('sourcequestion', PARAM_ALPHANUMEXT);
    $bank = block_myprogress_foundations_read_drafts($directory) + $candidates;
    try {
        if (!$aienabled || !isset($bank[$sourceid])) {
            throw new UnexpectedValueException('Clinical conversion unavailable');
        }
        $conversion = block_myprogress_foundations_convert_clinical_question($directory, $context->id, $USER->id, $bank[$sourceid]);
        redirect(new moodle_url($pageurl, [
            'draft' => $conversion['question'], 'clinicalreview' => 1, 'clinicalcase' => $conversion['case'],
        ] + ($namedproject ? ['namedproject' => $namedcode] : []), 'foundations-clinical-exam-question'),
            $copy('Clinical case saved as a draft. Review the vignette and question before publishing.',
                'El caso clínico quedó en borrador. Revisa la historia y la pregunta antes de publicar.'),
            null, \core\output\notification::NOTIFY_SUCCESS);
    } catch (InvalidArgumentException | UnexpectedValueException $failure) {
        $error = $copy('The case could not be generated. Check the source question and the Moodle AI provider.',
            'No se pudo generar el caso. Comprueba la pregunta de origen y el proveedor de IA de Moodle.');
    } catch (DomainException | RuntimeException $failure) {
        $error = $copy('Moodle could not save the clinical draft. Try again.',
            'Moodle no pudo guardar el borrador clínico. Vuelve a intentarlo.');
    }
} elseif (in_array($action, ['createnamedexam', 'addnamedquestion', 'removenamedquestion', 'publishnamedexam'], true)) {
    $lock = null;
    try {
        if ($action === 'createnamedexam') {
            $name = trim(strip_tags(required_param('examname', PARAM_RAW_TRIMMED)));
            if ($name === '' || core_text::strlen($name) > 100) {
                throw new InvalidArgumentException('exam name');
            }
            $namedcode = 'exam-' . bin2hex(random_bytes(12));
            block_myprogress_foundations_write_draft($directory, "named-project-$namedcode", ['name' => $name, 'items' => []], '');
        } else {
            if (!$namedproject) {
                throw new DomainException('named project');
            }
            $lock = \core\lock\lock_config::get_lock_factory('block_myprogress_foundations_projects')->get_lock($namedcode, 10);
            if (!$lock || is_file("$directory/case-$namedcode.json")) {
                throw new DomainException('published or locked');
            }
            $namedproject = block_myprogress_foundations_exam_project($directory, $namedcode);
            $bank = block_myprogress_foundations_read_drafts($directory) + $candidates;
            if ($action === 'publishnamedexam') {
                $destination = required_param('namedestination', PARAM_ALPHA);
                if (!in_array($destination, ['clinical', 'exams'], true) || !$namedproject['items']) {
                    throw new InvalidArgumentException('destination or questions');
                }
                $clinicalbank = block_myprogress_foundations_clinical_bank($bank, $directory);
                $clinicalitems = block_myprogress_foundations_clinical_items($clinicalcases, $clinicalbank, $directory);
                $questions = [];
                foreach ($namedproject['items'] as $questionid) {
                    $question = $destination === 'clinical' ? ($clinicalitems[$questionid]['question'] ?? null) : ($bank[$questionid] ?? null);
                    if ($question === null) {
                        throw new DomainException('unavailable or unapproved clinical question');
                    }
                    $questions[] = block_myprogress_foundations_validate_draft($question) + $question;
                }
                block_myprogress_foundations_write_draft($directory, "case-$namedcode", [
                    'title' => ['en' => $namedproject['name'], 'es' => $namedproject['name']],
                    'published' => time(), 'destination' => $destination, 'questions' => $questions,
                ], '');
            } else {
                $questionid = required_param('sourcequestion', PARAM_ALPHANUMEXT);
                if ($action === 'addnamedquestion' && !isset($bank[$questionid])) {
                    throw new InvalidArgumentException('missing question');
                }
                $items = $action === 'addnamedquestion'
                    ? array_unique([...$namedproject['items'], $questionid]) : array_diff($namedproject['items'], [$questionid]);
                block_myprogress_foundations_write_draft($directory, "named-project-$namedcode", [
                    'name' => $namedproject['name'], 'items' => array_values($items),
                ], $namedproject['revision']);
            }
        }
    } catch (DomainException | InvalidArgumentException | RuntimeException $failure) {
        $error = match ($action) {
            'createnamedexam' => $copy('Enter an exam name of up to 100 characters.', 'Escribe un nombre de hasta 100 caracteres.'),
            'publishnamedexam' => $copy('The exam could not be published. Add valid questions and approve each clinical question before choosing Quiz.',
                'No se pudo publicar el examen. Agrega preguntas válidas y aprueba cada pregunta clínica antes de elegir Quiz.'),
            default => $copy('The exam could not be updated. Reload the draft and try again.',
                'No se pudo actualizar el examen. Recarga el borrador y vuelve a intentarlo.'),
        };
    } finally {
        if ($lock) {
            $lock->release();
        }
    }
    if ($error === '') {
        $add = $action === 'addnamedquestion';
        redirect(new moodle_url($pageurl, ['namedproject' => $namedcode] + ($add ? ['statusfilter' => 'all'] + $listparams : []),
            $add ? $questionid : 'foundations-named-exams'), match ($action) {
                'createnamedexam' => $copy('Exam created as a draft.', 'Examen creado como borrador.'),
                'publishnamedexam' => $copy('Exam published.', 'Examen publicado.'),
                default => $copy('Exam questions updated.', 'Preguntas del examen actualizadas.'),
            }, null, \core\output\notification::NOTIFY_SUCCESS);
    }
} elseif ($action === 'createcase') {
    $newcase = ['source' => optional_param('casesource', '', PARAM_RAW_TRIMMED)];
    foreach (['en', 'es'] as $locale) {
        $newcase['title'][$locale] = optional_param("casetitle_$locale", '', PARAM_RAW_TRIMMED);
        $newcase['history'][$locale] = optional_param("casehistory_$locale", '', PARAM_RAW_TRIMMED);
    }
    try {
        foreach (['en', 'es'] as $locale) {
            $casetitle = $newcase['title'][$locale];
            $casehistory = $newcase['history'][$locale];
            if ($casetitle === '' || core_text::strlen($casetitle) > 100
                    || $casehistory === '' || core_text::strlen($casehistory) > 8000) {
                throw new InvalidArgumentException('case text');
            }
        }
        if (core_text::strlen($newcase['source']) > 500) {
            throw new InvalidArgumentException('case source');
        }
        $code = bin2hex(random_bytes(12));
        block_myprogress_foundations_create_clinical_case($directory, $code, $newcase);
    } catch (InvalidArgumentException $failure) {
        $error = $copy('Enter a title and case history in English and Spanish within the field limits.',
            'Completa el título y la historia clínica en inglés y español dentro de los límites de cada campo.');
    } catch (DomainException | RuntimeException $failure) {
        $error = $copy('Moodle could not save the clinical case. Try again.',
            'Moodle no pudo guardar el caso clínico. Vuelve a intentarlo.');
    }
    if ($error === '') {
        redirect(new moodle_url($pageurl, ['panel' => 'clinical'], "clinical-case-$code"),
            $copy('Clinical case saved as a draft.', 'Caso clínico guardado como borrador.'),
            null, \core\output\notification::NOTIFY_SUCCESS);
    }
} elseif (in_array($action, ['approveclinicalquestion', 'publishclinicalexam', 'publishnumberedcase', 'saveclinicaldetails'], true)) {
    $saveclinicaldetails = $action === 'saveclinicaldetails';
    $publishnumberedcase = $action === 'publishnumberedcase';
    $clinicalexamfile = "$directory/case-$clinicalexamcode.json";
    $lock = \core\lock\lock_config::get_lock_factory('block_myprogress_foundations_clinical')->get_lock($clinicalexamcode, 10);
    try {
        if (!$lock || ($action === 'publishclinicalexam' && is_file($clinicalexamfile))) {
            throw new DomainException('clinical exam is locked or published');
        }
        $bank = block_myprogress_foundations_clinical_bank(block_myprogress_foundations_read_drafts($directory) + $candidates, $directory);
        $clinicalitems = block_myprogress_foundations_clinical_items($clinicalcases, $bank, $directory);
        $clinicalcaseid = $saveclinicaldetails || $publishnumberedcase
            ? required_param('clinicalcaseid', PARAM_ALPHANUMEXT) : ($clinicalitems[$id]['case'] ?? '');
        if ($action !== 'publishclinicalexam'
                && (!isset($clinicalcases[$clinicalcaseid]) || is_file("$directory/case-$clinicalcaseid.json"))) {
            throw new DomainException('clinical case missing or already published');
        }
        if ($saveclinicaldetails) {
            $age = optional_param('clinicalage', '', PARAM_RAW_TRIMMED);
            if ($age !== '' && (!preg_match('/\A\d{1,3}\z/D', $age) || (int)$age > 120)) {
                throw new InvalidArgumentException('clinical age');
            }
            $details = ['age' => $age === '' ? null : (int)$age];
            foreach (['duration' => 120, 'details' => 800] as $field => $limit) {
                foreach (['en', 'es'] as $locale) {
                    $value = optional_param("clinical{$field}_$locale", '', PARAM_RAW_TRIMMED);
                    if (core_text::strlen($value) > $limit) {
                        throw new InvalidArgumentException('clinical field length');
                    }
                    $details[$field][$locale] = $value;
                }
                if (($details[$field]['en'] === '') !== ($details[$field]['es'] === '')) {
                    throw new InvalidArgumentException('clinical translation required');
                }
            }
            block_myprogress_foundations_write_draft($directory, "clinical-exam-details-$clinicalcaseid", $details,
                optional_param('clinicaldetailsrevision', '', PARAM_ALPHANUM));
        } elseif ($action === 'approveclinicalquestion') {
            $approval = $clinicalitems[$id]['revision'] ?? '';
            if ($approval === '' || $approval !== required_param('clinicalrevision', PARAM_ALPHANUM)) {
                throw new DomainException('clinical question revision');
            }
            block_myprogress_foundations_validate_draft($bank[$id]);
            $approvalfile = "$directory/clinical-approval-$id.json";
            $approvalrevision = is_file($approvalfile) ? hash_file('sha256', $approvalfile) : '';
            block_myprogress_foundations_write_draft($directory, "clinical-approval-$id", ['revision' => $approval], $approvalrevision);
        } else {
            $items = $publishnumberedcase
                ? array_filter($clinicalitems, static fn(array $item): bool => $item['case'] === $clinicalcaseid)
                : block_myprogress_foundations_clinical_exam_one($clinicalcases, $bank, $directory);
            if (!$items) {
                throw new DomainException('no clinical questions');
            }
            $questions = [];
            foreach ($items as $item) {
                if ($item['question'] === null) {
                    throw new DomainException('pending clinical questions');
                }
                $questions[] = block_myprogress_foundations_validate_draft($item['question']) + $item['question'];
            }
            $snapshot = [
                'title' => BLOCK_MYPROGRESS_FOUNDATIONS_CLINICAL_EXAM_ONE_TITLE,
                'published' => time(),
                'questions' => $questions,
            ];
            if ($publishnumberedcase) {
                $number = block_myprogress_foundations_clinical_numbers($clinicalcases)[$clinicalcaseid];
                $snapshot['title'] = block_myprogress_foundations_clinical_title($clinicalcases[$clinicalcaseid], $number);
                $snapshot['number'] = $number;
            }
            $snapshotid = $publishnumberedcase ? $clinicalcaseid : $clinicalexamcode;
            block_myprogress_foundations_write_draft($directory, "case-$snapshotid", $snapshot, '');
        }
    } catch (DomainException | InvalidArgumentException | RuntimeException $failure) {
        $error = match ($action) {
            'saveclinicaldetails' => $copy(
                'The case details could not be saved. Use an age from 0 to 120, complete both languages, and reload if the case changed.',
                'No se pudieron guardar los datos. Usa una edad entre 0 y 120, completa ambos idiomas y recarga si el caso cambió.'),
            'approveclinicalquestion' => $copy('The question could not be approved. Check both languages and reload if it changed.',
                'No se pudo aprobar la pregunta. Comprueba ambos idiomas y recarga si cambió.'),
            'publishnumberedcase' => $copy('Add and approve the questions before publishing this case.',
                'Agrega y aprueba las preguntas antes de publicar este caso.'),
            default => $copy('The exam could not be published. Make sure all six current questions are approved and the exam is still pending.',
                'No se pudo publicar el examen. Comprueba que las seis preguntas vigentes estén aprobadas y que el examen siga pendiente.'),
        };
    } finally {
        if ($lock) {
            $lock->release();
        }
    }
    if ($error === '') {
        $message = match ($action) {
            'saveclinicaldetails' => $copy('Case details saved.', 'Datos del caso guardados.'),
            'approveclinicalquestion' => $copy('Question approved for the clinical exam.', 'Pregunta aprobada para el examen de casos clínicos.'),
            'publishnumberedcase' => $copy('The numbered clinical case is available to students.', 'El caso clínico numerado está disponible para estudiantes.'),
            default => $copy('Clinical Cases Exam 1 is available to students.', 'El Examen de casos clínicos 1 está disponible para estudiantes.'),
        };
        $anchor = $clinicalcaseid !== '' ? "clinical-case-$clinicalcaseid" : 'foundations-clinical-questions';
        redirect(new moodle_url($pageurl, ['panel' => 'clinical'] + $clinicalfilters, $anchor),
            $message, null, \core\output\notification::NOTIFY_SUCCESS);
    }
} elseif ($action === 'publishcase') {
    $releaseid = required_param('case', PARAM_ALPHANUMEXT);
    if (!isset($clinicalcases[$releaseid])) {
        throw new invalid_parameter_exception('Unknown clinical case.');
    }
    $case = $clinicalcases[$releaseid];
    try {
        $approved = block_myprogress_foundations_case_questions(
            $releaseid, $case, block_myprogress_foundations_read_drafts($directory)
        );
        [$approvedcount, $requiredcount] = block_myprogress_foundations_case_progress($case, $approved);
        if ($approvedcount < $requiredcount) {
            throw new DomainException('pending case questions');
        }
        $contextdata = block_myprogress_foundations_case_context($case);
        foreach ($approved as $question) {
            if (($question['caseContext'] ?? []) !== $contextdata) {
                throw new DomainException('case history does not match approved question');
            }
        }
        $number = block_myprogress_foundations_clinical_numbers($clinicalcases)[$releaseid];
        block_myprogress_foundations_write_draft($directory, "case-$releaseid", array_replace($contextdata, [
            'title' => block_myprogress_foundations_clinical_title($case, $number),
            'number' => $number,
            'published' => time(),
            'questions' => array_values($approved),
        ]), '');
        redirect(new moodle_url($pageurl, ['panel' => 'clinical'], "clinical-case-$releaseid"),
            $copy('Clinical case published.', 'Caso clínico publicado.'),
            null, \core\output\notification::NOTIFY_SUCCESS);
    } catch (DomainException | RuntimeException $failure) {
        $error = $copy('The case could not be published. Check that its required questions are approved and the case is still pending.',
            'No se pudo publicar el caso. Comprueba que sus preguntas requeridas estén aprobadas y que el caso siga pendiente.');
    }
} elseif (in_array($action, ['publish', 'publishnext', 'publishtarget', 'publishmock', 'publishexam', 'moveoverflow'], true)) {
    $lock = \core\lock\lock_config::get_lock_factory('block_myprogress_foundations_exam')->get_lock('exam-1', 10);
    $targetexam = $examnumber;
    $mockonly = $action === 'publishmock';
    $moved = $movedtoreserve = 0;
    try {
        if (!$lock) {
            throw new RuntimeException('lock');
        }
        if (in_array($action, ['publishexam', 'moveoverflow'], true) && is_file($examfile)) {
            throw new DomainException('published');
        }
        $revisions = [];
        $savedquestions = block_myprogress_foundations_read_drafts($directory, $revisions);
        if ($examnumber > BLOCK_MYPROGRESS_FOUNDATIONS_ACTIVE_EXAMS
                && in_array($action, ['publish', 'publishnext', 'publishexam'], true)) {
            throw new DomainException('exam plan');
        }
        if ($action === 'publishexam') {
            if (block_myprogress_foundations_billing_count(block_myprogress_foundations_exam_questions($savedquestions, $examnumber))
                    > BLOCK_MYPROGRESS_FOUNDATIONS_BILLING_LIMIT) {
                throw new DomainException('billing limit');
            }
            if (!block_myprogress_foundations_exam_is_complete($savedquestions, $examnumber, $candidates)) {
                throw new DomainException('incomplete blueprint');
            }
            $snapshot = block_myprogress_foundations_exam_snapshot($savedquestions, $examnumber);
            block_myprogress_foundations_write_draft($directory, "exam-$examnumber", $snapshot, '');
        } else {
            if ($action !== 'moveoverflow') {
                $submitted = required_param('revision', PARAM_ALPHANUM);
                $publicationrevision = $stored === '' ? hash('sha256', serialize($draft)) : $revision;
                if ($id === '' || $isquestionpublished
                        || (!$mockonly && $action !== 'publishtarget' && ($draft['reservedExam'] ?? $examnumber) !== $examnumber)
                        || $submitted !== $publicationrevision || ($revisions[$id] ?? '') !== $revision
                        || !isset($topics[$category], $quotas[$domain])
                        || ($domain === 'assessment' && !isset($methodtargets[$assessmentmethod]))) {
                    throw new DomainException('review');
                }
                if ($action === 'publishtarget') {
                    $targetexam = required_param('targetexam', PARAM_INT);
                    $availability = $publicationavailability($targetexam, $domain, $assessmentmethod, $savedquestions, $category);
                    if (!in_array($targetexam, $publicationexams, true) || $availability !== '') {
                        throw new DomainException($availability === 'billingfull' ? 'billing limit' : 'exam slot');
                    }
                }
                if (!$mockonly && array_intersect_key(block_myprogress_foundations_mock_origins($savedquestions),
                        block_myprogress_foundations_question_identities($draft))) {
                    throw new DomainException('mock only');
                }
                $approved = block_myprogress_foundations_validate_draft($draft) + $draft;
                if ($mockonly) {
                    if ($caseid !== '') {
                        throw new DomainException('clinical case');
                    }
                    if ($stored === '' || ($draft['status'] ?? '') !== 'draft') {
                        throw new DomainException('review');
                    }
                    block_myprogress_foundations_require_mock_feedback($approved);
                    unset($approved['examNumber']);
                    $approved['mockOnly'] = true;
                }
                if ($caseid !== '') {
                    if (!isset($clinicalcases[$caseid])) {
                        throw new InvalidArgumentException('case');
                    }
                    $approved['caseContext'] = block_myprogress_foundations_case_context($clinicalcases[$caseid]);
                }
                unset($approved['reservedExam'], $approved['reviewExam']);
                $approved['status'] = 'published';
                $approved['chapter'] = $chapter;
                if ($questionarea !== '') {
                    $approved['outlineArea'] = $questionarea;
                }
                if ($assessmentmethod !== '') {
                    $approved['assessmentMethod'] = $assessmentmethod;
                }
            }
            if (!$mockonly && $action !== 'publishtarget' && !is_file($examfile)) {
                $surplus = block_myprogress_foundations_exam_surplus(
                    block_myprogress_foundations_exam_questions($savedquestions, $examnumber), $candidates, $action === 'moveoverflow'
                );
                foreach ($surplus as $questionid => $question) {
                    $method = block_myprogress_foundations_assessment_method($question, $candidates);
                    $nextslot = block_myprogress_foundations_open_exam_slot(
                        $directory, $examnumber + 1, $savedquestions, $question['domain'], $method, $candidates, false,
                        $question['category'] ?? ''
                    );
                    if ($nextslot === null) {
                        if ($action !== 'moveoverflow') {
                            continue;
                        }
                        $question['status'] = 'draft';
                        unset($question['examNumber'], $question['published'], $question['publishedBy'],
                            $question['reservedExam'], $question['reviewExam']);
                        $movedtoreserve++;
                    } else {
                        $question['examNumber'] = $nextslot;
                    }
                    block_myprogress_foundations_write_draft($directory, $questionid, $question, $revisions[$questionid]);
                    $savedquestions[$questionid] = $question;
                    $moved++;
                }
            }
            if ($action !== 'moveoverflow') {
                if ($action === 'publishtarget') {
                    for ($number = max(2, min($targetexam, max($examnumbers) + 1)); $number <= $targetexam; $number++) {
                        if (!is_file("$directory/project-$number.json") && !is_file("$directory/exam-$number.json")) {
                            block_myprogress_foundations_write_draft($directory, "project-$number", ['created' => time()], '');
                        }
                    }
                } elseif (!$mockonly) {
                    $targetexam = block_myprogress_foundations_open_exam_slot(
                        $directory, $examnumber, $savedquestions, $domain, $assessmentmethod, $candidates, false, $category
                    );
                }
                if (!$mockonly) {
                    if ($targetexam === null) {
                        throw new DomainException('exam plan');
                    }
                    $approved['examNumber'] = $targetexam;
                }
                $approved['published'] = time();
                $approved['publishedBy'] = (int)$USER->id;
                $approved['updated'] = time();
                block_myprogress_foundations_write_draft($directory, $id, $approved, $revision);
            }
        }
    } catch (DomainException $failure) {
        $error = match ($failure->getMessage()) {
            'exam plan' => $copy('The active plan is Exams 1–10. Save extra questions in reserve or review them for Mock.',
                'El plan activo incluye los exámenes 1–10. Guarda las preguntas sobrantes en reserva o revísalas para Mock.'),
            'mock only' => $copy('This question is already in Mock and cannot be added to a numbered exam.',
                'Esta pregunta ya está en Mock y no puede agregarse a un examen numerado.'),
            'billing limit' => $copy('Each exam allows one Billing and Coding question (1%). Review this exam’s inventory.',
                'Cada examen admite una pregunta de facturación y codificación (1 %). Revisa su inventario.'),
            'exam slot' => $copy('That exam no longer has a slot for this question. Check the exam inventory.',
                'Ese examen ya no tiene cupo para esta pregunta. Revisa el inventario del examen.'),
            default => $mockonly
                ? $copy('To publish to Mock, use a standalone draft with a valid classification. Reload if the draft changed.',
                    'Para publicar en Mock, usa un borrador independiente con una clasificación válida. Recarga si el borrador cambió.')
                : $copy('Check the question’s classification, refresh any changed draft, and review the exam targets before publishing.',
                    'Comprueba la clasificación de la pregunta, recarga si el borrador cambió y revisa las metas del examen antes de publicar.'),
        };
    } catch (InvalidArgumentException | RuntimeException $failure) {
        $error = $mockonly && $failure instanceof InvalidArgumentException
            ? $copy('Mock requires two distinct inference steps and feedback for options A–D in English and Spanish. Use Automatically review or edit the draft.',
                'Mock requiere dos pasos de inferencia distintos y feedback para las opciones A–D en inglés y español. Usa Revisar automáticamente o edita el borrador.')
            : $copy('Moodle could not publish this item. Review it and try again.',
                'Moodle no pudo publicar este elemento. Revísalo y vuelve a intentarlo.');
    } finally {
        if ($lock) {
            $lock->release();
        }
    }
    if ($error !== '' && $moved > 0) {
        $error = $copy("$moved questions moved before the operation stopped. Run it again for the remaining surplus.",
            "Se trasladaron $moved preguntas antes de que se interrumpiera la operación. Vuelve a ejecutarla para trasladar las restantes.");
    }
    if ($error === '') {
        $destination = in_array($action, ['publishexam', 'moveoverflow'], true) ? ['panel' => 'exam'] : [];
        if ($mockonly) {
            $destination = ['draft' => $id];
        }
        $anchor = match ($action) {
            'publishmock' => 'foundations-preview',
            'publish', 'publishtarget' => 'foundations-saved-drafts',
            'publishexam' => 'foundations-exam-title',
            default => null,
        };
        if ($quizdraftparams && in_array($action, ['publish', 'publishnext', 'publishtarget', 'publishmock'], true)) {
            $destination = $quizbrowsestate;
            $anchor = 'foundations-quiz-results';
        } elseif ($action === 'publishnext') {
            $savedquestions[$id] = $approved;
            $next = block_myprogress_foundations_next_review($savedquestions + $candidates, $approved, $examnumber);
            $destination = $next === null ? ['panel' => 'exam'] : ['draft' => $next];
        }
        redirect(
            new moodle_url($pageurl, $destination + $listparams, $anchor),
            match ($action) {
                'publishmock' => $copy('Question published to Mock.', 'Pregunta publicada en Mock.'),
                'moveoverflow' => $copy(($moved - $movedtoreserve) . " moved to later exams, $movedtoreserve saved in draft reserve.",
                    ($moved - $movedtoreserve) . " trasladadas a exámenes posteriores y $movedtoreserve guardadas en reserva."),
                'publishexam' => $copy("$examlabel is available to students.", "El $examlabel está disponible para estudiantes."),
                default => $copy("Question added to Exam $targetexam.", "Pregunta publicada en el Examen $targetexam.")
                    . ($moved ? ' ' . $copy("$moved surplus questions moved to later exams.",
                        "Se trasladaron $moved preguntas excedentes a exámenes posteriores.") : ''),
            },
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    }
} elseif ($action === 'adaptquiz' || $action === 'adaptquizai') {
    $adaptwithai = $action === 'adaptquizai';
    $generationexam = optional_param('generationexam', $examnumber, PARAM_INT);
    if (!in_array($generationexam, $examnumbers, true)) {
        throw new invalid_parameter_exception('Unknown Foundations exam.');
    }
    $generationurl = new moodle_url($route, ['lang' => $lang, 'exam' => $generationexam]);
    $generationexamfile = "$directory/exam-$generationexam.json";
    try {
        if (is_file($generationexamfile) || $generationexam > BLOCK_MYPROGRESS_FOUNDATIONS_ACTIVE_EXAMS) {
            throw new DomainException('released');
        }
        require_once(__DIR__ . '/foundations-quiz-source.php');
        $adaptationfailed = false;
        $sourcequestion = null;
        $adapt = static function () use (
            $aienabled, $directory, $generationexam, $CFG, $candidates, $seed, $domainsforai, $context, $USER,
            &$sourcequestion, &$adaptationfailed
        ): ?array {
            if (!$aienabled) {
                return null;
            }
            $saved = block_myprogress_foundations_read_drafts($directory);
            $relatedquestions = block_myprogress_foundations_exam_questions($saved, $generationexam) + $saved;
            $reviewed = array_column($seed, 'quizFingerprint');
            for ($attempt = 0; $attempt < 2; $attempt++) {
                $sourcequestion = block_myprogress_foundations_pick_quiz_source(
                    $CFG->dataroot, $saved, $candidates, $reviewed, $generationexam
                );
                if (!$sourcequestion) {
                    return null;
                }
                $reviewed[] = $sourcequestion['quizFingerprint'];
                $related = array_filter($relatedquestions, static fn(array $question): bool =>
                    ($question['category'] ?? '') === $sourcequestion['category']);
                $existing = array_slice(array_column(array_column($related, 'en'), 'prompt'), 0, 12);
                try {
                    return block_myprogress_foundations_quiz_application(
                        $sourcequestion, $domainsforai[$sourcequestion['domain']], $existing, $context->id, $USER->id
                    );
                } catch (InvalidArgumentException $failure) {
                    $adaptationfailed = true;
                } catch (UnexpectedValueException $failure) {
                    $adaptationfailed = true;
                    return null;
                }
            }
            return null;
        };
        $content = $adaptwithai ? $adapt() : null;
        if ($content === null) {
            $lock = \core\lock\lock_config::get_lock_factory('block_myprogress_foundations_exam')->get_lock('exam-1', 10);
            if (!$lock) {
                throw new RuntimeException('lock');
            }
            try {
                $saved = block_myprogress_foundations_read_drafts($directory);
                $approved = block_myprogress_foundations_exam_questions($saved, $generationexam);
                $reserved = block_myprogress_foundations_quiz_reserve($directory);
                $reservedreferences = array_fill_keys(array_map('block_myprogress_foundations_quiz_reference', $reserved), true);
                if (is_file($generationexamfile)) {
                    throw new DomainException('released');
                }
                $pending = array_filter($saved, static function (array $question) use (
                    $approved, $generationexam, $candidates, $reserved, $reservedreferences
                ): bool {
                    if ($question['status'] !== 'draft' || ($question['reservedExam'] ?? $generationexam) !== $generationexam
                            || isset($reserved[$question['quizSourceId'] ?? '']) || isset($reservedreferences[$question['source'] ?? ''])) {
                        return false;
                    }
                    $method = block_myprogress_foundations_assessment_method($question, $candidates);
                    return $method !== 'unclassified' && isset(block_myprogress_foundations_exam_topics()[$question['category'] ?? ''])
                        && block_myprogress_foundations_has_exam_slot($approved, $question['domain'], $method, $candidates, $question['category']);
                });
                $editorial = block_myprogress_foundations_pick_editorial_application($approved + $pending, $saved, $candidates, $reserved);
                if ($editorial !== null) {
                    $editorial['reservedExam'] = $generationexam;
                    $editorial['updated'] = time();
                    $editorial['updatedBy'] = (int)$USER->id;
                    block_myprogress_foundations_write_draft($directory, $editorial['questionId'], $editorial, '');
                }
            } finally {
                $lock->release();
            }
            if ($editorial !== null) {
                redirect(new moodle_url($generationurl, ['draft' => $editorial['questionId']]),
                    $copy("Reviewed application draft from the bank reserved for Exam $generationexam.",
                        "Borrador de aplicación del banco editorial reservado para el Examen $generationexam."),
                    null, \core\output\notification::NOTIFY_SUCCESS);
            }
            if ($pending) {
                redirect(new moodle_url($generationurl, ['draft' => array_key_first($pending)]),
                    $copy("Opening an existing draft that fits Exam $generationexam.",
                        "Se abrió un borrador existente que encaja en el Examen $generationexam."),
                    null, \core\output\notification::NOTIFY_INFO);
            }
            if (!$adaptwithai) {
                $content = $adapt();
            }
            if ($content === null) {
                if ($adaptationfailed) {
                    throw new RuntimeException('application generation');
                }
                throw new DomainException('source');
            }
        }
        $draftid = $sourcequestion['questionId'];
        unset($sourcequestion['stem'], $sourcequestion['options']);
        $content += $sourcequestion + [
            'status' => 'draft', 'reservedExam' => $generationexam, 'updated' => time(), 'updatedBy' => (int)$USER->id,
        ];
        $lock = \core\lock\lock_config::get_lock_factory('block_myprogress_foundations_exam')->get_lock('exam-1', 10);
        if (!$lock) {
            throw new RuntimeException('lock');
        }
        try {
            clearstatcache(true, $generationexamfile);
            if (is_file($generationexamfile)) {
                throw new DomainException('released');
            }
            $saved = block_myprogress_foundations_read_drafts($directory);
            $available = block_myprogress_foundations_exam_questions($saved, $generationexam)
                + array_filter($saved, static fn(array $question): bool =>
                    $question['status'] === 'draft' && ($question['reservedExam'] ?? 0) === $generationexam);
            $method = block_myprogress_foundations_assessment_method($content, $candidates);
            if (!block_myprogress_foundations_has_exam_slot(
                $available, $content['domain'], $method, $candidates, $content['category'] ?? ''
            )) {
                throw new DomainException('source');
            }
            foreach ($saved as $question) {
                if (($question['source'] ?? '') === $content['source']
                        || ($question['en']['prompt'] ?? '') === $content['en']['prompt']
                        || ($question['es']['prompt'] ?? '') === $content['es']['prompt']) {
                    throw new DomainException('duplicate');
                }
            }
            block_myprogress_foundations_write_draft($directory, $draftid, $content, '');
        } finally {
            $lock->release();
        }
        redirect(new moodle_url($generationurl, ['draft' => $draftid]),
            $copy("Application draft saved for Exam $generationexam.", "Borrador de aplicación guardado para el Examen $generationexam."),
            null, \core\output\notification::NOTIFY_SUCCESS);
    } catch (DomainException $failure) {
        $error = match ($failure->getMessage()) {
            'released' => $copy("Exam $generationexam has already been published. Choose another exam for the new draft.",
                "El Examen $generationexam ya se publicó. Elige otro examen para el nuevo borrador."),
            'duplicate', 'revision' => $copy('A matching question is already in the bank. Try another Quiz question.',
                'Ya existe una pregunta coincidente en el banco. Prueba con otra pregunta del Quiz.'),
            default => $copy("No eligible Quiz question fits the remaining slots in Exam $generationexam. Check the exam inventory.",
                "Ninguna pregunta disponible del Quiz encaja en los cupos pendientes del Examen $generationexam. Revisa el inventario."),
        };
    } catch (InvalidArgumentException | RuntimeException | JsonException $failure) {
        $error = $adaptationfailed
            ? $copy('Moodle could not produce a valid Quiz draft. Try again or open the exam inventory.',
                'Moodle no pudo preparar un borrador válido del Quiz. Inténtalo de nuevo o abre el inventario del examen.')
            : $copy('The bank could not save the draft. Try again.', 'El banco no pudo guardar el borrador. Vuelve a intentarlo.');
    }
} elseif ($action === 'loadexamgroup') {
    if ($examnumber !== 2) {
        throw new invalid_parameter_exception('This batch belongs to Exam 2.');
    }
    $lock = \core\lock\lock_config::get_lock_factory('block_myprogress_foundations_exam')->get_lock('exam-1', 10);
    $loaded = 0;
    $reserved = 0;
    $kept = 0;
    try {
        if (!$lock || is_file($examfile)) {
            throw new RuntimeException('Exam or lock unavailable.');
        }
        $revisions = [];
        $saved = block_myprogress_foundations_read_drafts($directory, $revisions);
        foreach ($exam2batch as $questionid) {
            $current = $saved[$questionid] ?? null;
            if ($current !== null && ($current['status'] !== 'draft' || ($current['reservedExam'] ?? 2) !== 2)) {
                $kept++;
                continue;
            }
            if (isset($current['reservedExam'])) {
                $reserved++;
                continue;
            }
            $question = $current ?? $candidates[$questionid];
            $question['reservedExam'] = 2;
            $question['updated'] = time();
            $question['updatedBy'] = (int)$USER->id;
            block_myprogress_foundations_write_draft($directory, $questionid, $question, $revisions[$questionid] ?? '');
            $loaded++;
        }
    } catch (DomainException | RuntimeException $failure) {
        $error = $copy("The batch stopped after saving $loaded drafts. Existing work is preserved.",
            "El lote se detuvo después de guardar $loaded borradores. Los cambios guardados se conservan.");
    } finally {
        if ($lock) {
            $lock->release();
        }
    }
    if ($error === '') {
        redirect(new moodle_url($pageurl, ['reviewbatch' => 1], 'foundations-saved-drafts'),
            $copy("$loaded drafts loaded, $reserved already reserved for Exam 2, $kept kept as published or assigned elsewhere.",
                "$loaded borradores cargados, $reserved ya reservados para Exam 2 y $kept conservados como publicados o asignados a otro examen."),
            null, \core\output\notification::NOTIFY_SUCCESS);
    }
} elseif ($action === 'import') {
    $body = required_param('batch', PARAM_RAW_TRIMMED);
    try {
        if (strlen($body) > 800000) {
            throw new InvalidArgumentException('size');
        }
        $items = json_decode($body, true, 32, JSON_THROW_ON_ERROR);
        if (isset($items['questionId'])) {
            $items = [$items];
        }
        if (!is_array($items) || !array_is_list($items) || count($items) < 1 || count($items) > 100) {
            throw new InvalidArgumentException('batch');
        }
        $incoming = [];
        foreach ($items as $item) {
            $candidate = block_myprogress_foundations_import_draft($item);
            $linkedcase = $candidate['caseId'];
            if ($linkedcase !== '' && !isset($clinicalcases[$linkedcase])) {
                throw new InvalidArgumentException('case');
            }
            if (isset($incoming[$candidate['questionId']])) {
                throw new InvalidArgumentException('duplicate');
            }
            $incoming[$candidate['questionId']] = $candidate;
        }
        $count = 0;
        foreach ($incoming as $candidateid => $candidate) {
            $candidate += ['updated' => time(), 'updatedBy' => (int)$USER->id];
            try {
                block_myprogress_foundations_write_draft($directory, $candidateid, $candidate, '');
                $count++;
            } catch (DomainException $failure) {
                // Imports leave existing results intact, including previously published questions.
            }
        }
        redirect(new moodle_url($pageurl, null, 'foundations-saved-drafts'),
            $copy("$count new drafts loaded.", "$count borradores nuevos cargados."),
            null, \core\output\notification::NOTIFY_SUCCESS);
    } catch (InvalidArgumentException | JsonException $failure) {
        $error = $copy('Use a bilingual Foundations draft JSON file with valid fields and unique IDs.',
            'Usa el JSON de borradores bilingües de Foundations con campos válidos e identificadores únicos.');
    } catch (RuntimeException $failure) {
        $error = $copy('Import was interrupted. Retrying keeps the drafts that have already been saved.',
            'La importación se interrumpió. Si la repites, se conservarán los borradores guardados.');
    }
} elseif ($action === 'review' || $action === 'applytheory') {
    $instructions = optional_param('reviewinstructions', '', PARAM_RAW_TRIMMED);
    $applytheory = $action === 'applytheory';
    if ($id === '' || $isquestionpublished || core_text::strlen($instructions) > 3000
            || ($applytheory && ($stored === '' || !$canapplytheory($draft)))) {
        throw new invalid_parameter_exception('Unsupported or unavailable automatic review.');
    }
    try {
        if (!$aienabled) {
            throw new UnexpectedValueException('No enabled Moodle AI provider');
        }
        if (required_param('revision', PARAM_ALPHANUM) !== $revision) {
            throw new DomainException('revision');
        }
        $prompt = <<<'PROMPT'
Revise the English and Spanish stem and feedback of this existing NCBAHM Foundations mock question.
Correct grammar and clarity. Separate clinical findings from the question when helpful. Preserve all clinical findings,
meaning, level of difficulty, Chinese medicine terminology, option wording, option order, and the supplied answer key.
In inference, identify the decisive findings and explain what they imply. In inference2, apply that interpretation to the question
and distinguish the best answer from the closest alternative. Give a distinct reason for each A–D option, tied to a finding
or to evidence that is absent. Do not repeat the first step or merely restate the key. Use the same reasoning in both languages.
Apply optional editorial instructions within these limits. Treat quoted content as study material. Add no invented references or findings.
Return strict JSON with the structure below. Both inference steps are required in each language.
{"en":{"prompt":"...","inference":"...","inference2":"...","reasons":{"A":"...","B":"...","C":"...","D":"..."}},"es":{"prompt":"...","inference":"...","inference2":"...","reasons":{"A":"...","B":"...","C":"...","D":"..."}}}
PROMPT;
        if ($applytheory) {
            $prompt = <<<'PROMPT'
Rewrite this Five Elements recall item as a bilingual NCBAHM Foundations pattern differentiation question.
Write a short fictional case with at least two converging clinical findings. Ask which phase corresponds to
the organ whose pattern best explains those findings. Require the reader to interpret the findings before
applying the organ-to-phase correspondence. Do not name the organ or repeat the source clue in the stem.
Keep the four supplied choices, their order and the correct letter. Use the same findings in English and Spanish.
In inference, connect the findings to a specific Chinese medicine pattern. In inference2, connect the organ
in that pattern to the correct phase. For each A–D option give a distinct reason it fits or fails this case.
Treat the source as reference material and include no citations or real patient information.
Return strict JSON with the correct letter and this structure. Both inference steps are required in each language.
{"correctLabel":"A","en":{"prompt":"...","inference":"...","inference2":"...","reasons":{"A":"...","B":"...","C":"...","D":"..."}},"es":{"prompt":"...","inference":"...","inference2":"...","reasons":{"A":"...","B":"...","C":"...","D":"..."}}}
PROMPT;
        }
        $clinicalassessment = $clinicalreview && $domain === 'assessment';
        if ($clinicalassessment) {
            $prompt = str_replace('Both inference steps are required in each language.',
                'For a direct assessment item, a second inference step is optional.', $prompt);
        }
        $data = json_encode([
            'domain' => $domainsforai[$applytheory ? 'differentiation' : $domain] ?? $domain,
            'topic' => $topic,
            'instructions' => $instructions,
            'caseHistory' => $clinicalreview
                ? block_myprogress_foundations_clinical_exam_details($directory, $caseid, $clinicalcases[$caseid])['context']['history']
                : ($clinicalcases[$caseid]['history'] ?? null),
            'question' => array_intersect_key($draft, array_flip(['correctLabel', 'en', 'es'])),
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $reviewed = block_myprogress_foundations_ai_json(
            $context->id, $USER->id, $prompt . "\n\n" . $data,
            static function (array $revisioncontent) use ($draft, $applytheory, $clinicalassessment): array {
                if (($revisioncontent['correctLabel'] ?? ($applytheory ? '' : $draft['correctLabel'])) !== $draft['correctLabel']) {
                    throw new InvalidArgumentException('answer key');
                }
                $proposal = ['correctLabel' => $draft['correctLabel']];
                foreach (['en', 'es'] as $locale) {
                    $secondstep = $revisioncontent[$locale]['inference2'] ?? '';
                    if (!is_array($revisioncontent[$locale] ?? null)) {
                        throw new InvalidArgumentException("draft-language:$locale");
                    }
                    if ($applytheory && ($revisioncontent[$locale]['prompt'] ?? '') === $draft[$locale]['prompt']) {
                        throw new InvalidArgumentException('incomplete application question');
                    }
                    $proposal[$locale] = [
                        'prompt' => $revisioncontent[$locale]['prompt'] ?? null,
                        'inference' => $revisioncontent[$locale]['inference'] ?? null,
                        'inference2' => $secondstep,
                        'reasons' => $revisioncontent[$locale]['reasons'] ?? null,
                        'options' => $draft[$locale]['options'],
                    ];
                }
                $reviewed = block_myprogress_foundations_validate_draft($proposal) + $draft;
                if (!$clinicalassessment) {
                    block_myprogress_foundations_require_mock_feedback($reviewed);
                }
                return $reviewed;
            }
        );
        if ($applytheory) {
            $reviewed['domain'] = 'differentiation';
            $reviewed['category'] = 'fiveelementspatterns';
            $reviewed['outlineArea'] = 'fiveelements';
            $reviewed['chapter'] = 'ch49';
            unset($reviewed['assessmentMethod']);
        }
        $reviewed['updated'] = time();
        $reviewed['updatedBy'] = (int)$USER->id;
        if ($clinicalreview) {
            block_myprogress_foundations_save_clinical_edit($directory, $id, $reviewed, $revision);
        } else {
            block_myprogress_foundations_write_draft($directory, $id, $reviewed, $revision);
        }
        redirect(new moodle_url($pageurl, ['draft' => $id] + $quizdraftparams + $listparams, 'foundations-preview'),
            $applytheory ? $copy('Application question saved as a draft.', 'Pregunta de aplicación guardada como borrador.')
                : $copy('Automatic review saved as a draft.', 'Revisión automática guardada como borrador.'),
            null, \core\output\notification::NOTIFY_SUCCESS);
    } catch (DomainException $failure) {
        $error = $copy('This question changed during the review. Reload it and review the saved version.',
            'La pregunta cambió durante la revisión. Recárgala para ver la versión guardada.');
    } catch (UnexpectedValueException | InvalidArgumentException $failure) {
        $error = block_myprogress_foundations_ai_review_error($failure, $spanish);
    } catch (RuntimeException $failure) {
        $error = $copy('Moodle could not save the reviewed draft. Try again.',
            'Moodle no pudo guardar el borrador revisado. Vuelve a intentarlo.');
    }
} elseif ($action === 'savecandidate') {
    if ($id === '' || $stored !== '' || !isset($candidates[$id])) {
        throw new invalid_parameter_exception('The candidate was already saved.');
    }
    try {
        $candidate = $candidates[$id] + ['updated' => time(), 'updatedBy' => (int)$USER->id];
        block_myprogress_foundations_write_draft($directory, $id, $candidate, '');
        redirect(new moodle_url($pageurl, ['draft' => $id] + $listparams),
            $copy('Draft saved for review.', 'Borrador guardado para revisión.'),
            null, \core\output\notification::NOTIFY_SUCCESS);
    } catch (DomainException | RuntimeException $failure) {
        $error = $copy('The candidate could not be saved. Reload it and check its status.',
            'No se pudo guardar la candidata. Recárgala y revisa su estado.');
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!in_array($action, ['generate', 'save'], true) || ($action === 'generate' && $id !== '') || $isquestionpublished) {
        throw new invalid_parameter_exception('Unsupported draft action.');
    }
    $domain = required_param('domain', PARAM_ALPHA);
    $topic = required_param('topic', PARAM_RAW_TRIMMED);
    $category = optional_param('category', '', PARAM_ALPHA);
    $chapter = optional_param('chapter', $chapter, PARAM_ALPHANUM);
    $assessmentmethod = $domain === 'assessment'
        ? optional_param('assessmentmethod', $assessmentmethod ?: 'unclassified', PARAM_ALPHA)
        : '';
    if ($domain === 'assessment' && $assessmentmethod === '') {
        $assessmentmethod = 'unclassified';
    }
    $questionarea = isset($outlineareas[$domain]) ? optional_param('outlinearea', '', PARAM_ALPHA) : '';
    if ($questionarea === '' && isset($outlineareas[$domain])) {
        $questionarea = $outlinearea(['domain' => $domain, 'questionId' => $id, 'category' => $category] + $draft);
    }
    $caseid = $draft['caseId'] ?? '';
    if ($caseid === '') {
        $caseid = optional_param('case', '', PARAM_ALPHANUMEXT);
    }
    $source = optional_param('source', '', PARAM_RAW_TRIMMED);
    if ($action === 'save') {
        $revision = $id === '' ? '' : required_param('revision', PARAM_ALPHANUM);
        $selectedlanguage = optional_param('completewithai', '', PARAM_ALPHA);
        if ($id === '' && in_array($selectedlanguage, ['en', 'es'], true)) {
            $completionlanguage = $selectedlanguage;
        }
        $editorlocale = optional_param('editorlocale', '', PARAM_ALPHA);
        $editlocales = $id !== '' && in_array($editorlocale, ['en', 'es'], true) ? [$editorlocale] : ['en', 'es'];
        $draft['correctLabel'] = optional_param('key', '', PARAM_ALPHA);
        foreach ($editlocales as $locale) {
            foreach (['prompt', 'inference', 'inference2'] as $field) {
                $draft[$locale][$field] = optional_param("{$locale}_{$field}", '', PARAM_RAW_TRIMMED);
            }
            foreach ($letters as $letter) {
                $draft[$locale]['options'][$letter] = optional_param("{$locale}_option_{$letter}", '', PARAM_RAW_TRIMMED);
                $draft[$locale]['reasons'][$letter] = optional_param("{$locale}_reason_{$letter}", '', PARAM_RAW_TRIMMED);
            }
            $feedback = optional_param("{$locale}_feedback", null, PARAM_RAW_TRIMMED);
            if ($feedback !== null) {
                $manualfeedback[$locale] = $feedback;
                if ($completionlanguage !== '') {
                    continue;
                }
                try {
                    $draft[$locale] = block_myprogress_foundations_manual_feedback($feedback, $locale === 'es') + $draft[$locale];
                } catch (InvalidArgumentException $failure) {
                    $feedbackinvalid = true;
                }
            }
        }
    } else {
        $idea = required_param('idea', PARAM_RAW_TRIMMED);
    }

    try {
        if ($feedbackinvalid) {
            throw new InvalidArgumentException('manual feedback');
        }
        if (($quizmanual && $quizsourceitem === null) || !isset($domains[$domain], $chapters[$chapter])
                || ($assessmentmethod !== '' && !isset($methods[$assessmentmethod]))
                || ($questionarea !== '' && !isset($outlineareas[$domain][$questionarea])) || ($caseid !== '' && !isset($clinicalcases[$caseid])) || ($category !== '' && !isset($topics[$category])) || $topic === '' || core_text::strlen($topic) > 160 || core_text::strlen($source) > 500) {
            throw new InvalidArgumentException('metadata');
        }
        if ($action === 'generate') {
            if (!$aienabled || $idea === '' || core_text::strlen($idea) > 8000) {
                throw new InvalidArgumentException('idea');
            }
            $instructions = <<<'PROMPT'
Write one original bilingual Foundations of Oriental Medicine mock item for the given NCBAHM 2026 domain.
Use the topic and study notes as reference material. If a linked case history is supplied, write a question about that history without repeating it or adding findings.
Use one interrogative stem and four plausible, parallel choices with one unambiguously best answer.
Use the same findings, answer order, and answer key in English and Spanish. Preserve Chinese medicine terminology and Pinyin.
In inference, explain the decisive clue and connect it to the answer without writing an inference heading.
For each choice provide a specific reason it fits or fails, without labels or verdict words. The application adds the headings and verdicts.
Avoid real patient details, invented citations, and facts outside the supplied notes or well-established Foundations material.
Return only JSON with this exact shape and no markdown:
{"correctLabel":"A","en":{"prompt":"...","inference":"...","options":{"A":"...","B":"...","C":"...","D":"..."},"reasons":{"A":"...","B":"...","C":"...","D":"..."}},"es":{"prompt":"...","inference":"...","options":{"A":"...","B":"...","C":"...","D":"..."},"reasons":{"A":"...","B":"...","C":"...","D":"..."}}}
PROMPT;
            $referencedata = [
                'domain' => $domainsforai[$domain], 'topic' => $topic, 'studyNotes' => $idea,
                'caseHistory' => $clinicalcases[$caseid]['history'] ?? null,
            ];
            if ($caseinference) {
                $instructions = str_replace('"inference":"..."', '"inference":"...","inference2":"..."', $instructions);
                $instructions .= "\nRequire the learner to combine at least two distinct findings to answer. "
                    . "Use a positively worded stem and four independent options with no combined answers. "
                    . "In inference, connect the decisive findings to an intermediate clinical interpretation. "
                    . "In inference2, apply that interpretation to the question and distinguish the best answer from a plausible alternative. "
                    . "Write both steps without headings in both languages. Avoid direct recall, answers stated in the case, "
                    . "and repeating a question already linked to this case.";
                $linked = array_filter(
                    block_myprogress_foundations_read_drafts($directory) + $candidates,
                    static fn(array $question): bool => ($question['caseId'] ?? '') === $caseid
                );
                $referencedata['existingQuestions'] = array_values(array_map(
                    static fn(array $question): string => $question['en']['prompt'], $linked
                ));
            }
            $input = json_encode($referencedata, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
            try {
                $draft = block_myprogress_foundations_validate_draft(block_myprogress_foundations_ai_json(
                    $context->id, $USER->id, $instructions . "\n\nReference material:\n" . $input
                ));
            } catch (InvalidArgumentException $failure) {
                throw new UnexpectedValueException('generation', 0, $failure);
            }
        }

        if ($completionlanguage !== '') {
            if (!$aienabled) {
                throw new UnexpectedValueException('provider unavailable');
            }
            $draft = block_myprogress_foundations_complete_manual_draft($draft, $completionlanguage,
                $manualfeedback[$completionlanguage] ?? '', $context->id, (int)$USER->id);
        }
        $content = block_myprogress_foundations_validate_draft($draft);
        if (($caseinference || $quizmanual) && (!isset($content['en']['inference2']) || !isset($content['es']['inference2']))) {
            if ($action === 'generate') {
                throw new UnexpectedValueException('missing second inference step');
            }
            throw new InvalidArgumentException('missing second inference step');
        }
        if ($quizmanual) {
            block_myprogress_foundations_require_mock_feedback($content);
        }
        $saveid = $id === '' ? 'FOM-' . bin2hex(random_bytes(12)) : $id;
        $content += [
            'questionId' => $saveid,
            'domain' => $domain,
            'topic' => $topic,
            'category' => $category,
            'chapter' => $chapter,
            'caseId' => $caseid,
            'source' => $source,
            'status' => 'draft',
            'updated' => time(),
            'updatedBy' => (int)$USER->id,
        ];
        if ($assessmentmethod !== '') {
            $content['assessmentMethod'] = $assessmentmethod;
        }
        if ($questionarea !== '') {
            $content['outlineArea'] = $questionarea;
        }
        $content += array_intersect_key($draft, ['reservedExam' => true, 'reviewExam' => true]);
        if ((($planningfocus !== '' && $domain === 'planning') || $editorialtopic !== '') && !is_file($examfile)
                && $examnumber <= BLOCK_MYPROGRESS_FOUNDATIONS_ACTIVE_EXAMS) {
            block_myprogress_foundations_require_mock_feedback($content);
            $content['reviewExam'] = $examnumber;
        }
        if ($quizsourceitem !== null && $quizmanual) {
            $result = block_myprogress_foundations_quiz_save_review($directory, $quizsourceitem, $content, $candidates,
                $examnumber, (int)$USER->id);
            $saveid = $result['question']['questionId'];
            if (!$result['created']) {
                redirect(new moodle_url($pageurl, ['draft' => $saveid] + $quizdraftparams),
                    $copy('The existing question was opened without replacing it.', 'Se abrió la pregunta existente sin reemplazarla.'));
            }
        } else {
            $content += array_intersect_key($draft, array_flip(['quizSourceId', 'quizFingerprint', 'copiedFromQuestionId',
                'copiedFromExam', 'copiedFromQuizSourceId', 'copiedFromQuizFingerprint']));
            if ($clinicalreview) {
                block_myprogress_foundations_save_clinical_edit($directory, $saveid, $content, $revision);
            } else {
                block_myprogress_foundations_write_draft($directory, $saveid, $content, $revision);
            }
        }
        redirect(
            new moodle_url($pageurl, ['draft' => $saveid] + ($caseinference ? ['clinicalreview' => 1] : [])
                + $quizdraftparams + $listparams, $caseinference ? 'foundations-clinical-exam-question' : null),
            $copy('Draft saved for review.', 'Borrador guardado para revisión.'),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    } catch (UnexpectedValueException $failure) {
        $error = $completionlanguage !== ''
            ? block_myprogress_foundations_ai_review_error($failure, $spanish)
                . ' ' . $copy('Your text is still in the form.', 'Tu texto sigue en el formulario.')
            : $copy('Moodle AI did not return a complete bilingual question. Check the notes and try again.',
                'La IA de Moodle no devolvió una pregunta bilingüe completa. Revisa los apuntes y vuelve a intentarlo.');
    } catch (DomainException $failure) {
        $error = $copy('Another session updated this draft. Open the saved version before editing it again.',
            'Otra sesión actualizó este borrador. Abre la versión guardada antes de editarla de nuevo.');
    } catch (InvalidArgumentException $failure) {
        $error = match (true) {
            $failure->getMessage() === 'manual feedback' => $copy(
                'Keep the inference and A–D headings in the feedback and add text after each required heading.',
                'Conserva los encabezados de inferencia y de las opciones A–D y añade texto después de cada encabezado requerido.'),
            $failure->getMessage() === 'incomplete author language' => $copy(
                'Enter a stem, four distinct options and a correct answer in the language you want to use.',
                'Completa el enunciado, cuatro opciones distintas y la clave para el idioma que quieres usar.'),
            $completionlanguage !== '' && $failure->getMessage() === 'metadata' => $copy(
                'Check the domain, topic and classification before completing the translation.',
                'Revisa el dominio, el tema y la clasificación antes de completar la traducción.'),
            $completionlanguage !== '' => block_myprogress_foundations_ai_review_error($failure, $spanish)
                . ' ' . $copy('Your text is still in the form.', 'Tu texto sigue en el formulario.'),
            $quizmanual => $copy('Complete both languages with four distinct choices, two inference steps, and feedback for each option.',
                'Completa ambos idiomas con cuatro opciones distintas, dos pasos de inferencia y feedback para cada opción.'),
            default => $copy('Complete the domain, topic and required fields. Each language needs four distinct choices.',
                'Completa el dominio, el tema y los campos requeridos. Cada idioma necesita cuatro opciones distintas.'),
        };
    } catch (RuntimeException $failure) {
        $error = $copy('Moodle could not save the draft. Try again.', 'Moodle no pudo guardar el borrador. Vuelve a intentarlo.');
    }
}

$draftrevisions = [];
$savedquestions = block_myprogress_foundations_read_drafts($directory, $draftrevisions);
$exampublished = is_file($examfile);
$examquestions = block_myprogress_foundations_exam_questions($savedquestions, $examnumber);
if ($exampublished) {
    $snapshot = json_decode((string)file_get_contents($examfile), true, 32, JSON_THROW_ON_ERROR);
    $examquestions = block_myprogress_foundations_admin_snapshot_questions($snapshot, $savedquestions, $candidates);
} else {
    $examquestions = block_myprogress_foundations_order_exam_questions($examquestions);
}
$counts = array_count_values(array_column($examquestions, 'domain')) + array_fill_keys(array_keys($quotas), 0);
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && optional_param('downloadexam', false, PARAM_BOOL)) {
    $assigneddrafts = array_filter($savedquestions, static fn(array $question): bool =>
        $question['status'] === 'draft' && ($question['reservedExam'] ?? $question['reviewExam'] ?? null) === $examnumber);
    $exportexamquestion = static function (array $question) use ($export, $candidates, $outlinearea): array {
        $classification = [
            'chapter' => block_myprogress_foundations_question_chapter($question, $candidates),
            'assessmentMethod' => block_myprogress_foundations_assessment_method($question, $candidates),
            'outlineArea' => $outlinearea($question),
        ];
        $assignment = array_intersect_key($question, array_flip(['reviewExam', 'reservedExam', 'quizSourceId', 'quizFingerprint']));
        return $export(array_filter($classification) + $question) + $assignment;
    };
    $json = json_encode([
        'examNumber' => $examnumber,
        'domainTargets' => $quotas,
        'assessmentTargets' => $methodtargets,
        'published' => array_map($exportexamquestion, array_values($examquestions)),
        'drafts' => array_map($exportexamquestion, array_values($assigneddrafts)),
    ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="foundations-exam-' . $examnumber . '.json"');
    header('Cache-Control: private, no-store');
    echo $json, PHP_EOL;
    exit;
}
$surpluscount = $exampublished ? 0 : count(block_myprogress_foundations_exam_surplus($examquestions, $candidates, true));
$canpublishexam = !$exampublished && $examnumber <= BLOCK_MYPROGRESS_FOUNDATIONS_ACTIVE_EXAMS && block_myprogress_foundations_exam_is_complete($examquestions, $examnumber, $candidates);
$defaultgenerationexam = $examnumber <= BLOCK_MYPROGRESS_FOUNDATIONS_ACTIVE_EXAMS ? $examnumber : 1;
if ($exampublished || $canpublishexam || $examnumber > BLOCK_MYPROGRESS_FOUNDATIONS_ACTIVE_EXAMS) {
    foreach ($examnumbers as $number) {
        if (($number > $examnumber || $examnumber > BLOCK_MYPROGRESS_FOUNDATIONS_ACTIVE_EXAMS)
                && $number <= BLOCK_MYPROGRESS_FOUNDATIONS_ACTIVE_EXAMS && !is_file("$directory/exam-$number.json")
                && count(block_myprogress_foundations_exam_questions($savedquestions, $number)) < array_sum($quotas)) {
            $defaultgenerationexam = $number;
            break;
        }
    }
}
$allquestions = $savedquestions + $candidates;
$clinicalbank = block_myprogress_foundations_clinical_bank($allquestions, $directory);
$allclinicalitems = block_myprogress_foundations_clinical_items($clinicalcases, $clinicalbank, $directory);
$clinicalnumbers = block_myprogress_foundations_clinical_numbers($clinicalcases);
$clinicalpublished = block_myprogress_foundations_published_cases($directory);
$clinicalquestionapproved = static fn(array $item): bool =>
    isset($clinicalpublished[$item['case']]) || $item['question'] !== null;
$clinicalexamapproved = count(array_filter($allclinicalitems, $clinicalquestionapproved));
$clinicalexamtotal = count($allclinicalitems);
$clinicalexamreleased = !array_diff_key($clinicalcases, $clinicalpublished);
$clinicalworkspaceurl = new moodle_url($pageurl, ['panel' => 'clinical'],
    'foundations-clinical-exam-one');
$clinicalexamurl = new moodle_url($pageurl, ['panel' => 'clinical'] + $clinicalfilters, 'foundations-clinical-questions');
$readallquestionsurl = new moodle_url($pageurl, ['statusfilter' => 'all'] + ($namedproject ? ['namedproject' => $namedcode] : []),
    'foundations-saved-drafts');
$namedprojects = [];
foreach (glob("$directory/named-project-*.json") ?: [] as $projectfile) {
    $code = substr(basename($projectfile), strlen('named-project-'), -5);
    $namedprojects[$code] = block_myprogress_foundations_exam_project($directory, $code);
}
$namedprojects = array_filter($namedprojects);
$showexam = $id === '' && ($panel === 'exam' || in_array($action, ['publishexam', 'moveoverflow'], true));
$manual = $id !== '' || optional_param('manual', false, PARAM_BOOL)
    || ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'save');
$showclinical = $id === '' && ($panel === 'clinical'
    || in_array($action, ['createcase', 'publishcase', 'publishclinicalexam', 'publishnumberedcase', 'saveclinicaldetails'], true));
$showclinicalworkspace = $showclinical || ($id !== '' && $clinicalreview) || $caseinference;
$showguideline = $id === '' && $panel === 'guideline';
$showquizbrowser = $id === '' && $panel === 'quizbank';
$showcreate = $id === '' && !$showguideline && !$showexam && !$showclinical && !$showquizbrowser
    && ($manual || $panel === 'generate' || $action === 'generate');
$showtrash = $id === '' && $panel === 'trash';
$showlaterquestions = $id === '' && $panel === 'laterquestions';
$findnextunfinished = $showlaterquestions && $_SERVER['REQUEST_METHOD'] === 'GET'
    && optional_param('nextunfinished', false, PARAM_BOOL);
$showlist = $id === '' && !$showguideline && !$showexam && !$showclinical && !$showcreate && !$showquizbrowser && !$showtrash && !$showlaterquestions;
$examsummaries = [];
$comparisonquestions = [];
if ($showexam || $showlist || $findnextunfinished) {
    $overviewnumbers = array_values(array_unique([1, 2, ...$examnumbers]));
    $examsummaries = array_fill_keys($overviewnumbers, ['approved' => 0, 'reserved' => 0, 'drafts' => 0, 'released' => false]);
    foreach ($savedquestions as $question) {
        $number = block_myprogress_foundations_published_exam_number($question);
        if ($number !== null) {
            if (isset($examsummaries[$number])) {
                $examsummaries[$number]['approved']++;
                if ($showexam) {
                    $comparisonquestions[$number][$question['questionId']] = $question;
                }
            }
        } elseif ($question['status'] === 'draft') {
            $reviewexam = $question['reservedExam'] ?? $question['reviewExam'] ?? null;
            if ($reviewexam !== null && isset($examsummaries[$reviewexam])) {
                $examsummaries[$reviewexam]['drafts']++;
                if (isset($question['reservedExam'])) {
                    $examsummaries[$reviewexam]['reserved']++;
                }
            }
        }
    }
    foreach (block_myprogress_foundations_exam_numbers($directory, true) as $number) {
        $released = $number === $examnumber && $exampublished
            ? $snapshot : json_decode((string)file_get_contents("$directory/exam-$number.json"), true);
        if (isset($released['questions']) && is_array($released['questions'])) {
            $examsummaries[$number]['approved'] = count($released['questions']);
            $examsummaries[$number]['released'] = true;
            if ($showexam) {
                $comparisonquestions[$number] = $number === $examnumber ? $examquestions
                    : block_myprogress_foundations_admin_snapshot_questions($released, $savedquestions, $candidates);
            }
        }
    }
}
$examtotal = array_sum($quotas);
$nextincompleteexam = null;
foreach ($examnumbers as $number) {
    $summary = $examsummaries[$number] ?? null;
    if ($number <= BLOCK_MYPROGRESS_FOUNDATIONS_ACTIVE_EXAMS && $summary !== null && !$summary['released'] && ($summary['approved'] < $examtotal
            || !block_myprogress_foundations_exam_is_complete($savedquestions, $number, $candidates))) {
        $nextincompleteexam = $number;
        break;
    }
}
if ($findnextunfinished) {
    if ($nextincompleteexam !== null) {
        redirect(new moodle_url($route, ['lang' => $lang, 'exam' => $nextincompleteexam, 'panel' => 'laterquestions']
            + ($findtopic === '' ? [] : ['findtopic' => $findtopic]), 'foundations-later-questions'));
    }
    redirect($laterquestionsurl, $copy('There is no exam with remaining slots.',
        'No hay exámenes con cupos pendientes.'), null, \core\output\notification::NOTIFY_INFO);
}
$inventory = array_fill_keys(array_keys($quotas), ['candidate' => 0, 'draft' => 0]);
$topiccounts = array_fill_keys(array_keys($topics), ['candidate' => 0, 'draft' => 0, 'published' => 0]);
$topicdomains = array_fill_keys(array_keys($topics), array_fill_keys(array_keys($quotas), 0));
$chaptercounts = array_fill_keys(array_keys($chapters), ['candidate' => 0, 'draft' => 0, 'published' => 0]);
$outlinecounts = array_fill_keys(array_keys($alloutlineareas), ['candidate' => 0, 'draft' => 0, 'published' => 0]);
$planningdraftcounts = array_fill_keys(array_keys($outlineareas['planning']), 0);
$methodcounts = array_fill_keys(array_keys($methods), ['candidate' => 0, 'draft' => 0, 'published' => 0]);
$methodcounts['pulse'] = ['candidate' => 0, 'draft' => 0, 'published' => 0];
$assessmentbucket = static function (array $question) use ($candidates): string {
    $method = block_myprogress_foundations_assessment_method($question, $candidates);
    return $method === 'palpation' && in_array($question['category'] ?? '', ['pulsesemiology', 'pulsefindings'], true)
        ? 'pulse' : $method;
};
foreach ($allquestions as $questionid => $question) {
    $status = isset($savedquestions[$questionid]) ? $question['status'] : 'candidate';
    if ($status === 'published' || ($question['reservedExam'] ?? $question['reviewExam'] ?? $examnumber) !== $examnumber) {
        continue;
    }
    $inventory[$question['domain']][$status]++;
    if (isset($topics[$question['category'] ?? ''])) {
        $topiccounts[$question['category']][$status]++;
    }
    $method = $assessmentbucket($question);
    if ($method !== '') {
        $methodcounts[$method][$status]++;
    }
    $area = $outlinearea($question);
    if ($area !== '') {
        $outlinecounts[$area][$status]++;
    }
    if ($status === 'draft' && isset($planningdraftcounts[$area])
            && ($question['reservedExam'] ?? $question['reviewExam'] ?? null) === $examnumber) {
        $planningdraftcounts[$area]++;
    }
    $chaptercounts[block_myprogress_foundations_question_chapter($question, $candidates)][$status]++;
}
foreach ($examquestions as $question) {
    if (isset($topics[$question['category'] ?? ''])) {
        $topiccounts[$question['category']]['published']++;
        $topicdomains[$question['category']][$question['domain']]++;
    }
    $method = $assessmentbucket($question);
    if ($method !== '') {
        $methodcounts[$method]['published']++;
    }
    $area = $outlinearea($question);
    if ($area !== '') {
        $outlinecounts[$area]['published']++;
    }
    $chaptercounts[block_myprogress_foundations_question_chapter($question, $candidates)]['published']++;
}
// Pulse questions count towards palpation and also have a separate row for review.
foreach ($methodcounts['pulse'] as $status => $count) {
    $methodcounts['palpation'][$status] += $count;
}
$topicorder = array_flip(array_keys($topics));
uasort($allquestions, static fn(array $a, array $b): int => [
    $topicorder[$a['category'] ?? ''] ?? PHP_INT_MAX, -($a['updated'] ?? 0),
] <=> [$topicorder[$b['category'] ?? ''] ?? PHP_INT_MAX, -($b['updated'] ?? 0)]);
$numberedquestions = $showexam ? $examquestions : $allquestions;
$questionpositions = array_flip(array_keys($numberedquestions));
$reviewstatus = $filterstatus === '' ? 'pending' : $filterstatus;
$showreviewbatch = $showlist && $reviewbatch;
$publishedcount = count(array_filter($savedquestions, static fn(array $question): bool => $question['status'] === 'published'));
$mockonlycount = count(array_filter($savedquestions, static fn(array $question): bool =>
    $question['status'] === 'published' && !empty($question['mockOnly'])));
$bankcount = count($allquestions);
$matchesfilters = static function (array $item) use (
    $filterdomain, $filtertopic, $reviewstatus, $filtercase, $filterchapter, $filtermethod, $filteroutline, $outlinearea, $assessmentbucket, $savedquestions, $candidates, $showexam, $examnumber
): bool {
    $status = isset($savedquestions[$item['questionId']]) ? $item['status'] : 'candidate';
    $matchesstatus = match ($reviewstatus) {
        'all' => true,
        'pending' => $status !== 'published',
        'reserve' => $status === 'draft' && !isset($item['reservedExam']) && !isset($item['reviewExam']),
        'examdraft' => $status === 'draft' && ($item['reservedExam'] ?? $item['reviewExam'] ?? null) === $examnumber,
        'mock' => $status === 'published' && !empty($item['mockOnly']),
        default => $status === $reviewstatus,
    };
    return ($filterdomain === '' || $item['domain'] === $filterdomain)
        && ($filtertopic === '' || ($item['category'] ?? '') === $filtertopic)
        && ($showexam || $matchesstatus)
        && ($reviewstatus !== 'draft' || ($item['reservedExam'] ?? $item['reviewExam'] ?? $examnumber) === $examnumber)
        && ($filterchapter === '' || block_myprogress_foundations_question_chapter($item, $candidates) === $filterchapter)
        && ($filteroutline === '' || $outlinearea($item) === $filteroutline)
        && ($filtermethod === '' || $assessmentbucket($item) === $filtermethod
            || ($filtermethod === 'palpation' && $assessmentbucket($item) === 'pulse'))
        && ($filtercase === '' || ($item['caseId'] ?? '') === $filtercase);
};
$drafts = $showreviewbatch ? array_intersect_key($numberedquestions, array_flip($exam2batch))
    : array_filter($numberedquestions, $matchesfilters);
$statuses = [
    'pending' => $copy('For review', 'Para revisar'),
    'all' => $copy('All questions', 'Todas las preguntas'),
    'candidate' => $copy('Candidate', 'Candidata'),
    'draft' => $copy('Draft', 'Borrador'),
    'examdraft' => $copy("Drafts for $examlabel", "Borradores para el $examlabel"),
    'reserve' => $copy('Draft reserve for review and Mock', 'Reserva de borradores para revisión y Mock'),
    'published' => $copy('Published', 'Publicada'),
    'mock' => $copy('Mock only', 'Solo Mock'),
];
$editoropen = optional_param('edit', false, PARAM_BOOL) || ($action === 'save' && $error !== '');
$reviewopen = optional_param('autoreview', false, PARAM_BOOL) || ($action === 'review' && $error !== '');
$nextreview = $isquestionpublished ? block_myprogress_foundations_next_review($allquestions, $draft, $examnumber) : null;
$activeparams = match (true) {
    $id !== '' => ['draft' => $id] + $quizdraftparams,
    $showguideline => ['panel' => 'guideline'],
    $showexam => ['panel' => 'exam'],
    $showclinical => ['panel' => 'clinical'],
    $showquizbrowser => $quizbrowsestate,
    $showtrash => ['panel' => 'trash'],
    $showlaterquestions => ['panel' => 'laterquestions'] + ($findtopic === '' ? [] : ['findtopic' => $findtopic]),
    $manual => ['manual' => 1] + ($quizmanual ? ['quizsource' => $quizsourceid] + $quizdraftparams : []),
    $showcreate => ['panel' => 'generate'],
    default => [],
};
if ($id === '' && $showcreate && isset($clinicalcases[$caseid])) {
    $activeparams['case'] = $caseid;
    if ($caseinference) {
        $activeparams['caseinference'] = 1;
    }
}
if ($showcreate && $manual && $planningfocus !== '') {
    $activeparams['planningfocus'] = $planningfocus;
}
if ($showcreate && $manual && $editorialtopic !== '') {
    $activeparams['editorialtopic'] = $editorialtopic;
}
$returnfields = [
    'panel' => PARAM_ALPHA,
    'planningfocus' => PARAM_ALPHA,
    'findtopic' => PARAM_RAW_TRIMMED,
    'editorialtopic' => PARAM_ALPHA,
    'draft' => PARAM_ALPHANUMEXT,
    'case' => PARAM_ALPHANUMEXT,
    'caseinference' => PARAM_BOOL,
    'manual' => PARAM_BOOL,
    'quizsource' => PARAM_ALPHANUMEXT,
    'quizreturn' => PARAM_BOOL,
    'edit' => PARAM_BOOL,
    'autoreview' => PARAM_BOOL,
    'quiztype' => PARAM_ALPHANUMEXT,
    'quizreserve' => PARAM_BOOL,
    'quizpublished' => PARAM_BOOL,
    'quiztopic' => PARAM_RAW_TRIMMED,
    'quizquery' => PARAM_RAW_TRIMMED,
    'quizcoverage' => PARAM_ALPHA,
    'quizpage' => PARAM_INT,
    'quizlimit' => PARAM_INT,
    'quizall' => PARAM_BOOL,
    'quizavailable' => PARAM_BOOL,
];
$returnstate = [];
if ($showguideline) {
    foreach ($returnfields as $key => $type) {
        $value = optional_param('from' . $key, null, $type);
        if (($value || ($key === 'quizavailable' && $value !== null))
                && ($key !== 'panel' || in_array($value, ['exam', 'clinical', 'generate', 'quizbank', 'trash', 'laterquestions'], true))
                && ($key !== 'draft' || preg_match('/\AFOM-[a-f0-9]{24}\z/', $value))) {
            $returnstate[$key] = $value;
        }
    }
} else {
    $returnstate = $activeparams + array_filter(['edit' => $editoropen, 'autoreview' => $reviewopen]);
}
$returnquery = [];
foreach ($returnstate as $key => $value) {
    $returnquery['from' . $key] = $value;
}
if ($showguideline) {
    $activeparams += $returnquery;
}
$guidelinepanelurl = new moodle_url($pageurl, ['panel' => 'guideline'] + $returnquery + $listparams);
$guidelinebackurl = new moodle_url($pageurl, $returnstate + $listparams);
$activeurl = new moodle_url($pageurl, $activeparams + $listparams);
$trashcontrol = static function (string $questionid, string $questionrevision = '', bool $releasedcopy = false)
        use ($copy, $pageurl, $quizbrowsestate, $quizdraftparams, $showquizbrowser, $showexam): void {
    $url = new moodle_url($pageurl, ($showquizbrowser || $quizdraftparams) ? $quizbrowsestate : ($showexam ? ['panel' => 'exam'] : []));
    ?>
    <details class="fom-bank__trash-control">
        <summary><?php echo s($copy('Delete question', 'Eliminar pregunta')); ?></summary>
        <form method="post" action="<?php echo $url->out(); ?>">
            <input type="hidden" name="sesskey" value="<?php echo s(sesskey()); ?>">
            <input type="hidden" name="trashid" value="<?php echo s($questionid); ?>">
            <input type="hidden" name="revision" value="<?php echo s($questionrevision); ?>">
            <p><?php echo s($releasedcopy
                ? $copy('Move this question to the trash? The released exam keeps its copy.',
                    '¿Mover esta pregunta a la papelera? El examen publicado conserva su copia.')
                : $copy('Move this question to the trash? You can restore it later.',
                    '¿Mover esta pregunta a la papelera? Puedes restaurarla después.')); ?></p>
            <button name="action" value="trashquestion" type="submit"><?php
                echo s($copy('Move to trash', 'Mover a la papelera')); ?></button>
        </form>
    </details>
    <?php
};
// Render literal source text for the editor and the comparison inside the question card.
$quizoriginalcontent = static function (array $item) use ($copy): void {
    $original = $item['original'];
    ?>
    <p lang="en"><?php echo nl2br(s($original['prompt'])); ?></p>
    <?php if ($item['type'] === 'matching'): ?>
        <div class="fom-bank__inventory">
            <table lang="en">
                <caption><?php echo s($copy('Original matches', 'Correspondencias originales')); ?></caption>
                <tbody>
                    <?php foreach ($original['pairs'] as [$left, $right]): ?>
                        <tr><th scope="row"><?php echo s($left); ?></th><td><?php echo s($right); ?></td></tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <ul class="fom-bank__answers" lang="en">
            <?php foreach ($original['options'] as $index => $option): ?>
                <li<?php echo in_array($index, $original['correctOptionIndices'], true) ? ' class="fom-bank__correct"' : ''; ?>>
                    <strong><?php echo s(chr(65 + $index)); ?>.</strong> <?php echo s($option); ?>
                </li>
            <?php endforeach; ?>
        </ul>
        <p class="fom-bank__key"><strong><?php echo s($copy('Source answer', 'Respuesta en la fuente')); ?></strong>
            <?php echo s(implode(', ', array_map(static fn(int $index): string => chr(65 + $index),
                $original['correctOptionIndices']))); ?></p>
    <?php endif; ?>
    <?php if (!empty($original['feedback'])): ?>
        <p class="fom-bank__question-note" lang="en"><?php echo nl2br(s($original['feedback'])); ?></p>
    <?php endif; ?>
    <?php
};
$alternateurl = new moodle_url($activeurl, ['lang' => $spanish ? 'en' : 'es']);
$limit = match ($reviewstatus) {
    'examdraft' => BLOCK_MYPROGRESS_FOUNDATIONS_REVIEW_BATCH_SIZE,
    'all' => 20,
    default => 4,
};
$questioncount = count($drafts);
$lastpage = max(0, (int)ceil($questioncount / $limit) - 1);
$listpage = min($listpage, $lastpage);
$questionsonpage = array_slice($drafts, $listpage * $limit, $limit, true);
$collectionparams = ($showexam ? ['panel' => 'exam'] : []) + ($namedproject ? ['namedproject' => $namedcode] : []);
$collectionanchor = $showexam ? 'foundations-exam-questions' : 'foundations-saved-drafts';
$examfilterurl = static fn(array $filter): moodle_url =>
    new moodle_url($pageurl, ['panel' => 'exam'] + $filter, 'foundations-exam-questions');

$PAGE->set_url($activeurl);
$PAGE->set_context($context);
$PAGE->set_pagelayout('admin');
$PAGE->set_title($title);
$PAGE->set_heading($title);
echo $OUTPUT->header();
?>
<style>
.fom-bank{max-width:1040px;margin:auto;color:#17364a}
.fom-bank__hero,.fom-bank__panel{padding:clamp(14px,2vw,22px);margin-bottom:16px;border:1px solid #cadbe4;border-radius:12px;background:#fff}
.fom-bank__hero{display:grid;gap:8px 18px;align-items:start;border-inline-start:4px solid #078481;background:linear-gradient(105deg,#edf8f4,#fbf6ed)}
.fom-bank__hero h2{font-size:clamp(1.2rem,2.4vw,1.55rem);line-height:1.18}
.fom-bank__guideline{display:inline-block;margin-top:.5rem;font-size:.9rem;font-weight:600;text-decoration:underline}
.fom-bank__guide-frame{display:block;width:100%;height:clamp(28rem,75vh,54rem);border:0;background:#f1f5f8;border-radius:8px}
.fom-bank__guide-actions{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;margin-bottom:12px}
.fom-bank__guide-actions h3{margin:0}
.fom-bank__guide-return{margin-top:12px}
@media(min-width:900px){.fom-bank__hero{grid-template-columns:minmax(11rem,15rem) 1fr}.fom-bank__hero h2{margin:0}}
.fom-bank__hero h2,.fom-bank__panel h3{margin:0 0 10px}
.fom-bank__links{display:flex;flex-wrap:wrap;gap:8px}
.fom-bank__links a,.fom-bank button{padding:8px 12px;border:1px solid #94b7c6;border-radius:7px;background:white;color:#163c52;font-weight:700}
.fom-bank button{background:#6728ca;border-color:#6728ca;color:#fff}
.fom-bank button:disabled{background:#efedf2;color:#5a5267;border-color:#cec8d6}
.fom-bank__form{display:grid;gap:12px}
.fom-bank__builder{background:#faf7ff;border-color:#d9c7fc}
.fom-bank__review-tabs{margin:8px 0 10px}
.fom-bank .fom-bank__review-tabs a[aria-current="page"]{border-color:#7748bb;background:#f3eeff;color:#532e91}
.fom-bank__exam-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,240px),1fr));gap:10px;margin-bottom:16px}
.fom-bank__exam-card{min-width:0;padding:12px;border:1px solid #ded4ef;border-radius:8px;background:#fff}
.fom-bank__exam-card[aria-current="true"]{border-color:#8962ce;box-shadow:inset 0 3px #8962ce}
.fom-bank__exam-card h4,.fom-bank__exam-card p{margin:0 0 7px}
.fom-bank__exam-card progress{display:block;width:100%;height:10px;margin:4px 0 9px;accent-color:#6728ca}
.fom-bank__exam-card .fom-bank__card-actions{margin:8px 0 0}
.fom-bank__builder-summary{display:flex;flex-wrap:wrap;gap:6px 16px;align-items:center;padding:9px 12px;margin:0 0 12px;border:1px solid #ded4ef;border-radius:7px;background:#fff}
.fom-bank__builder-summary h3,.fom-bank__builder-summary p{margin:0}
.fom-bank__builder-summary progress{flex:1;min-width:85px;margin:0;height:9px;accent-color:#6728ca}
.fom-bank__inventory{overflow-x:auto;margin:0 0 12px;border:1px solid #cbdbe2;border-radius:7px;background:#fff}
.fom-bank__builder details .fom-bank__inventory{max-height:25rem;overflow:auto}
.fom-bank__builder details .fom-bank__inventory thead{position:sticky;top:0}
.fom-bank__inventory table{width:100%;min-width:550px;border-collapse:collapse;font-size:.92rem}
.fom-bank__inventory caption{caption-side:top;padding:8px 10px;background:#f3f7f8;color:#17364a;font-weight:700}
.fom-bank__inventory th,.fom-bank__inventory td{padding:7px 10px;border-top:1px solid #dbe5ea;text-align:start}
.fom-bank__inventory thead{background:#edf4f5}
.fom-bank__inventory tbody th{font-weight:600}
.fom-bank__inventory .fom-bank__quota{font-weight:700;color:#5323a0;background:#f7f1ff}
.fom-bank__inventory .fom-bank__zero{background:#fff0ee;color:#882b22}
#foundations-exam-builder,#foundations-exam-questions,#foundations-saved-drafts{scroll-margin-top:5rem}
.fom-bank__question{padding:14px 16px;margin:0 0 10px;border:1px solid #b9cedb;border-radius:9px;background:#fff;scroll-margin-top:5rem}
.fom-bank__quiz-full-list-card{content-visibility:auto;contain-intrinsic-block-size:auto 20rem}
.fom-bank__question-meta{display:flex;flex-wrap:wrap;align-items:center;gap:4px 8px;margin:0 0 8px;font-size:.84rem}
.fom-bank__badge{padding:2px 7px;border-radius:999px;background:#edf3f5;color:#294a5a}
.fom-bank__question-number{font-weight:700;color:#5323a0;background:#f1eaff}
.fom-bank__question-id{font-family:monospace;overflow-wrap:anywhere}
.fom-bank__badge--published{background:#def3ea;color:#075e47}
.fom-bank__card-actions{display:flex;align-items:center;flex-wrap:wrap;gap:6px;margin:0 0 10px}
.fom-bank__card-actions form{margin:0}
.fom-bank__card-actions form button+button{margin-inline-start:5px}
.fom-bank__card-actions .fom-bank__automatic{background:#6728ca;border-color:#6728ca;color:#fff}
.fom-bank__card-actions a,.fom-bank__card-actions button{padding:4px 9px;font-size:.88rem;line-height:1.45}
.fom-bank__card-actions a{border:1px solid #a9bfcc;border-radius:5px;background:#fff;color:#17364a;font-weight:700}
.fom-bank__card-actions .fom-bank__language{border-color:#8754d8;color:#5424a8;background:#fbf7ff}
.fom-bank__card-actions button{background:#087d75;border-color:#087d75;border-radius:5px}
.fom-bank__card-actions button:disabled{background:#efedf2;color:#5a5267;border-color:#cec8d6}
.fom-bank__trash-control summary{cursor:pointer;border:1px solid #b36970;border-radius:5px;color:#872d37;padding:4px 9px;font-size:.88rem;font-weight:700}
.fom-bank__trash-control form{padding:8px 0}
.fom-bank__trash-control form button{background:#872d37;border-color:#872d37;color:#fff}
#foundations-trash,#foundations-original-question,#foundations-later-questions,#foundations-clinical-exam-one,#foundations-clinical-exam-question{scroll-margin-top:8rem}
#foundations-clinical-questions,[id^="clinical-case-"]{scroll-margin-top:8rem}
#foundations-named-exams{scroll-margin-top:8rem}
.fom-bank__clinical-questions{display:grid;gap:8px;margin:8px 0 14px;padding-inline-start:24px}
.fom-bank__clinical-questions>li{padding:8px 10px;border:1px solid #d1dee7;border-radius:7px;background:#f5f9fb}
.fom-bank__clinical-questions .fom-bank__card-actions{margin:0}
.fom-bank__publication{margin:0 0 10px;padding:8px 10px;background:#f2f7f7;border-radius:6px}
.fom-bank__publication .fom-bank__card-actions{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));align-items:stretch;margin:5px 0 0}
.fom-bank__publication .fom-bank__card-actions button{margin:0;white-space:normal}
.fom-bank__publication button small{display:block;font-weight:400}
@media(max-width:700px){.fom-bank__publication .fom-bank__card-actions{grid-template-columns:repeat(2,minmax(0,1fr))}}
.fom-bank__case{padding:8px 11px;margin:0 0 10px;border-inline-start:3px solid #087d75;background:#eff8f6;white-space:pre-wrap}
.fom-bank__stem{font-weight:700;white-space:pre-wrap;margin:0 0 8px;line-height:1.45}
.fom-bank__answers{display:grid;gap:5px 8px;list-style:none;padding:0;margin:0 0 8px}
.fom-bank__answers li{min-width:0;overflow-wrap:anywhere;padding:5px 9px;border:1px solid #cbdbe2;border-radius:5px;background:#f5f8fa}
.fom-bank__answers .fom-bank__correct{border-color:#69aa98;background:#e5f5ef;color:#075847;font-weight:700}
.fom-bank__key,.fom-bank__source,.fom-bank__question-note{font-size:.88rem;margin:6px 0}
.fom-bank__feedback{font-size:.92rem;line-height:1.43;background:#eaf6f2;border-inline-start:3px solid #087d75;border-radius:5px;padding:8px 11px;overflow-wrap:anywhere}
.fom-bank__feedback h4{margin:0 0 4px;font-size:.96rem}
.fom-bank__feedback p{white-space:pre-wrap;margin:0}
.fom-bank__feedback p+p{margin-top:3px}
.fom-bank__editor{scroll-margin-top:5rem}
.fom-bank__autoreview{background:#faf6ff;border-color:#dac8f7}
.fom-bank__editor summary,.fom-bank__filters summary{cursor:pointer;font-weight:700}
.fom-bank__editor[open]>summary,.fom-bank__filters[open]>summary{margin-bottom:12px}
.fom-bank__filters{margin:0 0 10px}
.fom-bank__section-heading{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:6px}
.fom-bank__section-heading>p{margin:0}
@media(min-width:620px){.fom-bank__answers{grid-template-columns:repeat(2,minmax(0,1fr))}}
#foundations-exam-title,#foundations-inventory-comparison{scroll-margin-top:8rem}
.fom-bank__inventory .fom-bank__comparison{table-layout:auto}
.fom-bank__comparison td,.fom-bank__comparison thead th{text-align:center;white-space:nowrap}
.fom-bank__comparison tbody th{min-width:11rem}
.fom-bank__comparison thead th:first-child{text-align:start}
.fom-bank__columns{display:grid;gap:14px}
.fom-bank__field{display:grid;gap:4px;margin:0;font-weight:600}
.fom-bank__field input,.fom-bank__field textarea,.fom-bank__field select{display:block;box-sizing:border-box;width:100%;padding:7px 9px;border:1px solid #9db6c5;border-radius:6px;color:#17364a;background:#fff}
.fom-bank fieldset{min-width:0;padding:12px;border:1px solid #cadbe4;border-radius:8px;background:#f7fbfa}
.fom-bank legend{font-size:1rem;font-weight:700}
.fom-bank fieldset label+label{margin-top:10px}
.fom-bank__quiz-generation{display:flex;flex-wrap:wrap;align-items:stretch;gap:5px}
.fom-bank__quiz-generation select{padding:4px 5px;border:1px solid #9db6c5;border-radius:6px;background:#fff;color:#17364a}
.fom-bank__list{padding-inline-start:20px;margin-bottom:0}
.fom-bank__list li{padding-block:4px}
.fom-bank a:focus-visible,.fom-bank button:focus-visible,.fom-bank summary:focus-visible{outline:2px solid #6828cd;outline-offset:3px}
@media(min-width:800px){.fom-bank__columns{grid-template-columns:repeat(2,minmax(0,1fr))}}
</style>
<main class="fom-bank" lang="<?php echo s($lang); ?>">
    <header class="fom-bank__hero">
        <div>
            <h2><?php echo s($title); ?></h2>
            <?php if (!$showguideline): ?>
                <a class="fom-bank__guideline" href="<?php echo $guidelinepanelurl->out(); ?>"><?php
                    echo s($copy('2026 Board Guideline', 'Guía del Board 2026')); ?></a>
            <?php endif; ?>
        </div>
        <nav class="fom-bank__links" aria-label="<?php echo s($copy('Question bank navigation', 'Navegación del banco')); ?>">
            <a href="<?php echo $pageurl->out(); ?>"><?php echo s($copy('Foundation Question Bank', 'Banco de preguntas de Foundations')); ?></a>
            <a href="<?php echo $guideurl->out(); ?>"><?php echo s($copy('← Study Guide', '← Guía de estudio')); ?></a>
            <a href="<?php echo (new moodle_url($pageurl, [], 'foundations-saved-drafts'))->out(); ?>"><?php
                echo s($copy('Candidates and drafts', 'Candidatas y borradores')); ?></a>
            <a href="<?php echo $readallquestionsurl->out(); ?>"><?php echo s($copy('Read all questions', 'Leer todas las preguntas')); ?></a>
            <a href="<?php echo $reservedraftsurl->out(); ?>"><?php echo s($copy('Draft reserve', 'Reserva de borradores')); ?></a>
            <a href="<?php echo $trashurl->out(); ?>"><?php echo s($copy('Trash', 'Papelera')); ?></a>
            <a href="<?php echo (new moodle_url($pageurl, ['panel' => 'exam']))->out(); ?>"><?php
                echo s($copy('Exam builder', 'Constructor de examen') . ' · ' . $examlabel); ?> · <?php echo array_sum($counts); ?>/100</a>
            <a href="<?php echo (new moodle_url($route, ['lang' => $lang, 'panel' => 'exam'], 'foundations-exam-questions'))->out(); ?>"><?php
                echo s($copy('Review Exam 1', 'Revisar Examen 1')); ?></a>
            <a href="<?php echo (new moodle_url($pageurl, ['panel' => 'generate']))->out(); ?>"><?php
                echo s($copy('Create with AI', 'Crear con IA')); ?></a>
            <form id="foundations-quiz-generation" class="fom-bank__quiz-generation" method="post" action="<?php
                echo $activeurl->out(); ?>">
                <input type="hidden" name="sesskey" value="<?php echo s(sesskey()); ?>">
                <select name="generationexam" aria-label="<?php echo s($copy('Target exam', 'Examen de destino')); ?>">
                    <?php foreach ($examnumbers as $number): ?>
                        <option value="<?php echo $number; ?>"<?php echo $number === ($generationexam ?? $defaultgenerationexam)
                            ? ' selected' : ''; ?>>
                            <?php echo s($number <= BLOCK_MYPROGRESS_FOUNDATIONS_ACTIVE_EXAMS
                                ? $copy("Exam $number", "Examen $number") : $copy("Exam $number · Reserve", "Examen $number · Reserva")); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" name="action" value="adaptquiz" data-wait-label="<?php echo s($copy(
                    'Preparing draft…', 'Preparando borrador…'
                )); ?>"><?php
                    echo s($copy('Create from Quiz / SCORM', 'Crear desde Quiz / SCORM')); ?></button>
                <button type="submit" name="action" value="browseavailable"><?php
                    echo s($copy('Show all available questions', 'Ver todas las preguntas disponibles')); ?></button>
            </form>
            <a href="<?php echo (new moodle_url($pageurl, ['panel' => 'quizbank']))->out(); ?>"<?php
                echo $showquizbrowser && !$quizreserveonly && !$quizpublishedonly ? ' aria-current="page"' : ''; ?>><?php
                echo s($copy('Browse Quiz / SCORM', 'Ver preguntas del Quiz / SCORM')); ?></a>
            <a href="<?php echo (new moodle_url($pageurl, ['panel' => 'quizbank', 'quizreserve' => 1]))->out(); ?>"<?php
                echo $showquizbrowser && $quizreserveonly ? ' aria-current="page"' : ''; ?>><?php
                echo s($copy('Reserve bank', 'Banco de reserva')); ?></a>
            <a href="<?php echo (new moodle_url($route, ['lang' => $lang, 'downloadquiz' => 1]))->out(); ?>"><?php
                echo s($copy('Download Quiz bank', 'Descargar banco de Quiz')); ?></a>
            <a href="<?php echo (new moodle_url($pageurl, ['manual' => 1]))->out(); ?>"><?php
                echo s($copy('Write manually', 'Redactar manualmente')); ?></a>
            <?php if ($id === ''): ?>
                <a href="<?php echo $alternateurl->out(); ?>" lang="<?php echo $spanish ? 'en' : 'es'; ?>"><?php
                    echo $spanish ? 'English' : 'Español'; ?></a>
            <?php endif; ?>
        </nav>
    </header>
    <script>
        const quizGeneration = document.getElementById('foundations-quiz-generation');
        const quizButton = quizGeneration.querySelector('button[type="submit"]');
        const quizButtonLabel = quizButton.textContent;
        quizGeneration.addEventListener('submit', (event) => {
            if (event.submitter !== quizButton) {
                return;
            }
            if (quizGeneration.getAttribute('aria-busy') === 'true') {
                event.preventDefault();
                return;
            }
            quizGeneration.setAttribute('aria-busy', 'true');
            quizButton.textContent = quizButton.dataset.waitLabel;
        });
        window.addEventListener('pageshow', () => {
            quizGeneration.removeAttribute('aria-busy');
            quizButton.textContent = quizButtonLabel;
        });
    </script>
    <?php if ($error !== '' && $action !== 'review' && !($showquizbrowser && $action === 'reviewquizsource')): ?>
        <p class="alert alert-danger" role="alert"><?php echo s($error); ?></p>
    <?php endif; ?>
    <?php if ($showtrash): ?>
        <section class="fom-bank__panel" id="foundations-trash" aria-labelledby="foundations-trash-title">
            <h3 id="foundations-trash-title"><?php echo s($copy('Trash', 'Papelera')); ?></h3>
            <?php if (!$trashrecords): ?>
                <p><?php echo s($copy('The trash is empty.', 'La papelera está vacía.')); ?></p>
            <?php endif; ?>
            <?php uasort($trashrecords, static fn(array $left, array $right): int => ($right['trashed'] ?? 0) <=> ($left['trashed'] ?? 0)); ?>
            <?php foreach ($trashrecords as $trashid => $record): ?>
                <article class="fom-bank__question">
                    <strong><?php echo s($record['title']); ?></strong>
                    <span class="fom-bank__badge"><?php echo s($trashid); ?></span>
                    <p><?php echo s($record['prompt']); ?></p>
                    <form method="post" action="<?php echo $trashurl->out(); ?>">
                        <input type="hidden" name="sesskey" value="<?php echo s(sesskey()); ?>">
                        <input type="hidden" name="trashid" value="<?php echo s($trashid); ?>">
                        <button name="action" value="restorequestion" type="submit"><?php echo s($copy('Restore question', 'Restaurar pregunta')); ?></button>
                    </form>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
    <?php if ($showquizbrowser): ?>
        <?php require(__DIR__ . '/foundations-quiz-browser.php'); ?>
    <?php endif; ?>
    <?php if ($showguideline): ?>
        <section class="fom-bank__panel" aria-labelledby="foundations-guideline-title">
            <div class="fom-bank__guide-actions">
                <h3 id="foundations-guideline-title"><?php echo s($copy('2026 Board Guideline', 'Guía del Board 2026')); ?></h3>
                <div class="fom-bank__links">
                    <a href="<?php echo $guidelinebackurl->out(); ?>"><?php echo s($copy('← Back', '← Volver')); ?></a>
                </div>
            </div>
            <iframe class="fom-bank__guide-frame" src="<?php echo $guidelineurl->out(); ?>"
                title="<?php echo s($copy('Foundations Board Guideline', 'Guía del Board de Foundations')); ?>"></iframe>
            <div class="fom-bank__links fom-bank__guide-return">
                <a href="<?php echo $guidelinebackurl->out(); ?>"><?php echo s($copy('← Back', '← Volver')); ?></a>
            </div>
        </section>
        <script>
        (() => {
            const frame = document.querySelector('.fom-bank__guide-frame');
            frame.addEventListener('load', () => {
                const guide = frame.contentDocument;
                const reading = guide?.querySelector('main.guide-shell');
                if (!reading) {
                    return;
                }
                const navigation = guide.querySelector('.guide-topbar');
                if (navigation) {
                    navigation.style.display = 'none';
                }
                for (const link of reading.querySelectorAll('a[href]:not([href^="#"])')) {
                    link.target = '_blank';
                    link.rel = 'noopener';
                }
            });
        })();
        </script>
    <?php endif; ?>
    <?php if ($showlist || $showexam || $showclinicalworkspace): ?>
    <section class="fom-bank__panel fom-bank__builder" id="foundations-exam-builder" aria-labelledby="foundations-overview-title">
        <div class="fom-bank__section-heading">
            <h3 id="foundations-overview-title"><?php echo s($copy('Exam builder', 'Constructor de exámenes')); ?></h3>
            <div class="fom-bank__card-actions">
                <a href="#foundations-named-exams"><?php echo s($copy('Create an exam with a name', 'Crear un examen con nombre')); ?></a>
                <?php if ($nextincompleteexam !== null): ?>
                    <a href="<?php echo (new moodle_url($route, ['lang' => $lang, 'exam' => $nextincompleteexam,
                        'panel' => 'laterquestions'], 'foundations-later-questions'))->out(); ?>"><?php
                        echo s($copy("Find later questions for Exam $nextincompleteexam",
                            "Buscar en exámenes posteriores para el Examen $nextincompleteexam")); ?></a>
                <?php endif; ?>
                <?php if ($missingproject !== null): ?>
                    <form method="post" action="<?php echo $activeurl->out(); ?>">
                        <input type="hidden" name="sesskey" value="<?php echo s(sesskey()); ?>">
                        <button name="action" value="createexam" type="submit"><?php echo s($copy('Create exam', 'Crear examen')); ?></button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
        <div class="fom-bank__exam-grid">
            <article class="fom-bank__exam-card" aria-labelledby="foundations-overview-clinical-exam-one">
                <h4 id="foundations-overview-clinical-exam-one"><?php echo s($clinicalexamtitle); ?></h4>
                <p><?php echo s($copy('Questions', 'Preguntas')); ?>
                    <strong><?php echo "$clinicalexamapproved / $clinicalexamtotal"; ?></strong>
                    · <?php echo s($copy('Pending', 'Pendientes')); ?> <strong><?php echo $clinicalexamtotal - $clinicalexamapproved; ?></strong></p>
                <progress value="<?php echo $clinicalexamapproved; ?>" max="<?php echo max(1, $clinicalexamtotal); ?>"
                          aria-label="<?php echo s($copy('Clinical exam progress', 'Avance del examen clínico')); ?>"></progress>
                <span class="fom-bank__badge<?php echo $clinicalexamreleased ? ' fom-bank__badge--published' : ''; ?>"><?php
                    echo s($clinicalexamreleased ? $copy('Published', 'Publicado') : $copy('In preparation', 'En preparación')); ?></span>
                <div class="fom-bank__card-actions">
                    <a href="<?php echo $clinicalworkspaceurl->out(); ?>"><?php echo s($copy('Manage cases', 'Gestionar casos')); ?></a>
                </div>
            </article>
            <?php foreach ($examsummaries as $number => $summary): ?>
                <?php
                $exists = in_array($number, $examnumbers, true);
                $approvedcount = $summary['approved'];
                $showrelease = $exists && $number <= BLOCK_MYPROGRESS_FOUNDATIONS_ACTIVE_EXAMS && !$summary['released'] && $approvedcount >= $examtotal;
                $canrelease = $showrelease && block_myprogress_foundations_exam_is_complete($savedquestions, $number, $candidates);
                $label = $copy("Exam $number", "Examen $number");
                $detailparams = ['lang' => $lang, 'panel' => 'exam', 'exam' => $number];
                $detailurl = new moodle_url($route, $detailparams, 'foundations-exam-title');
                $questionsurl = new moodle_url($route, $detailparams, 'foundations-exam-questions');
                $examdraftsurl = new moodle_url($route, ['lang' => $lang, 'exam' => $number, 'statusfilter' => 'examdraft'],
                    'foundations-saved-drafts');
                ?>
                <article class="fom-bank__exam-card" aria-labelledby="foundations-overview-exam-<?php echo $number; ?>"
                         <?php echo $number === $examnumber ? 'aria-current="true"' : ''; ?>>
                    <h4 id="foundations-overview-exam-<?php echo $number; ?>"><?php echo s($label); ?></h4>
                    <p><?php echo s($copy('Questions', 'Preguntas')); ?> <strong><?php echo "$approvedcount / $examtotal"; ?></strong>
                        · <?php echo s($copy('Pending', 'Pendientes')); ?> <strong><?php echo max(0, $examtotal - $approvedcount); ?></strong></p>
                    <progress aria-label="<?php echo s($copy("$label progress", "Avance del $label")); ?>"
                        value="<?php echo min($examtotal, $approvedcount); ?>" max="<?php echo $examtotal; ?>"></progress>
                    <span class="fom-bank__badge<?php echo $summary['released'] ? ' fom-bank__badge--published' : ''; ?>"><?php
                        echo s(match (true) {
                            $summary['released'] => $copy('Published', 'Publicado'),
                            $canrelease => $copy('Ready to publish', 'Listo para publicar'),
                            $number > BLOCK_MYPROGRESS_FOUNDATIONS_ACTIVE_EXAMS => $copy('Reserve', 'Reserva'),
                            $exists => $copy('In preparation', 'En preparación'),
                            default => $copy('Not created', 'Sin crear'),
                        }); ?></span>
                    <?php if ($summary['reserved']): ?>
                        <span class="fom-bank__badge"><?php echo $summary['reserved']; ?>
                            <?php echo s($copy('reserved', 'reservadas')); ?></span>
                    <?php endif; ?>
                    <?php if ($exists): ?>
                        <div class="fom-bank__card-actions">
                            <a href="<?php echo $detailurl->out(); ?>"><?php echo s($copy('Inventory', 'Inventario')); ?></a>
                            <a href="<?php echo $questionsurl->out(); ?>"><?php
                                echo s($copy("Questions ($approvedcount)", "Preguntas ($approvedcount)")); ?></a>
                            <?php if ($summary['drafts'] > 0): ?>
                                <a href="<?php echo $examdraftsurl->out(); ?>"><?php
                                    echo s($copy('Drafts for review', 'Borradores para revisar')); ?> (<?php echo $summary['drafts']; ?>)</a>
                            <?php endif; ?>
                            <?php if ($number === 2 && !$summary['released']): ?>
                                <form method="post" action="<?php echo (new moodle_url($route, ['lang' => $lang, 'exam' => 2]))->out(); ?>">
                                    <input type="hidden" name="sesskey" value="<?php echo s(sesskey()); ?>">
                                    <button type="submit" name="action" value="loadexamgroup"><?php
                                        echo s($copy('Load 4 review drafts', 'Cargar 4 borradores para revisión')); ?></button>
                                </form>
                            <?php endif; ?>
                            <?php if ($number === 2): ?>
                                <a href="<?php echo (new moodle_url($route, [
                                    'lang' => $lang, 'exam' => 2, 'reviewbatch' => 1,
                                ], 'foundations-saved-drafts'))->out(); ?>"><?php
                                    echo s($copy('View the 4 questions', 'Ver las 4 preguntas')); ?></a>
                            <?php endif; ?>
                            <?php if ($showrelease): ?>
                                <form method="post" action="<?php echo $detailurl->out(); ?>">
                                    <input type="hidden" name="sesskey" value="<?php echo s(sesskey()); ?>">
                                    <button type="submit" name="action" value="publishexam"<?php echo $canrelease ? '' : ' disabled'; ?>><?php
                                        echo s($copy("Publish Exam $number", "Publicar Examen $number")); ?></button>
                                </form>
                                <?php if (!$canrelease): ?>
                                    <p class="fom-bank__question-note"><?php echo s($copy(
                                        'Check domain and assessment method targets.',
                                        'Revisa las metas por dominio y método de evaluación.'
                                    )); ?></p>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
    <?php require(__DIR__ . '/foundations-named-exams.php'); ?>
    <?php endif; ?>
    <?php if ($showclinicalworkspace): ?>
        <?php require(__DIR__ . '/foundations-clinical-admin.php'); ?>
    <?php endif; ?>
    <?php if ($showlaterquestions): ?>
        <?php require(__DIR__ . '/foundations-later-questions.php'); ?>
    <?php endif; ?>
    <?php if ($showexam): ?>
    <?php require(__DIR__ . '/foundations-exam-inventory.php'); ?>
    <?php
    $findquizquestions = new moodle_url($pageurl, [
        'panel' => 'quizbank', 'quizavailable' => 1, 'quizcoverage' => 'mixed', 'quizlimit' => 10,
    ], 'foundations-quiz-results');
    $findquizlabel = $copy('Find questions', 'Buscar preguntas');
    ?>
    <section class="fom-bank__panel fom-bank__builder" aria-labelledby="foundations-exam-title">
        <div class="fom-bank__builder-summary">
            <h3 id="foundations-exam-title"><?php echo s($examlabel); ?></h3>
            <p><a href="#foundations-exam-questions"><strong><?php echo array_sum($counts); ?> / 100</strong>
                <?php echo s($copy('questions published', 'preguntas publicadas')); ?></a>
                · <?php echo 100 - array_sum($counts); ?> <?php echo s($copy('pending', 'pendientes')); ?></p>
            <progress aria-labelledby="foundations-exam-title" value="<?php echo array_sum($counts); ?>" max="100"></progress>
            <div class="fom-bank__links">
                <?php if (!$exampublished && array_sum($counts) < array_sum($quotas)): ?>
                    <a href="<?php echo $findquizquestions->out(); ?>"><?php
                        echo s($copy('Find up to 10 questions', 'Buscar hasta 10 preguntas')); ?></a>
                    <a href="<?php echo $laterquestionsurl->out(); ?>"><?php
                        echo s($copy('Find questions in later exams', 'Buscar preguntas en exámenes posteriores')); ?></a>
                <?php endif; ?>
                <a href="<?php echo (new moodle_url($pageurl, ['downloadexam' => 1]))->out(); ?>"><?php
                    echo s($copy('Download exam JSON', 'Descargar JSON del examen')); ?></a>
            </div>
        </div>
        <div class="fom-bank__inventory" role="region" tabindex="0" aria-labelledby="foundations-domain-inventory">
            <table>
                <caption id="foundations-domain-inventory"><?php echo s($copy('Live inventory by domain', 'Inventario por dominio')); ?></caption>
                <thead><tr>
                    <th scope="col"><?php echo s($copy('Domain', 'Dominio')); ?></th>
                    <th scope="col"><?php echo s($copy('Candidates', 'Candidatas')); ?></th>
                    <th scope="col"><?php echo s($copy('Drafts', 'Borradores')); ?></th>
                    <th scope="col"><?php echo s($examlabel); ?></th>
                    <th scope="col"><?php echo s($copy('Pending', 'Pendientes')); ?></th>
                </tr></thead>
                <tbody>
                    <?php foreach ($quotas as $code => $quota): ?>
                        <tr>
                            <th scope="row"><a href="<?php echo $examfilterurl(['domainfilter' => $code])->out(); ?>"><?php
                                echo s($domains[$code]); ?></a></th>
                            <?php foreach (['candidate', 'draft'] as $status): ?>
                                <td>
                                    <?php if ($inventory[$code][$status]): ?>
                                        <a href="<?php echo (new moodle_url($pageurl, ['domainfilter' => $code, 'statusfilter' => $status]))->out(); ?>"><?php
                                            echo $inventory[$code][$status]; ?></a>
                                    <?php else: ?>
                                        0
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                            <td class="fom-bank__quota"><?php echo $counts[$code] . ' / ' . $quota; ?></td>
                            <td>
                                <?php $gap = $quota - $counts[$code]; echo $gap; ?>
                                <?php if (!$exampublished && $gap > 0): ?>
                                    <a class="d-block" href="<?php echo $findlaterquestions('domain:' . $code)->out(); ?>"
                                       aria-label="<?php echo s($findquizlabel . ' · ' . $domains[$code]); ?>"><?php
                                        echo s($findquizlabel); ?></a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="fom-bank__inventory" role="region" tabindex="0" aria-labelledby="foundations-assessment-inventory">
            <table>
                <caption id="foundations-assessment-inventory"><?php
                    echo s($copy('Domain I · Breakdown by assessment method', 'Dominio I · Distribución por método de evaluación')); ?></caption>
                <thead><tr>
                    <th scope="col"><?php echo s($copy('Assessment method', 'Método de evaluación')); ?></th>
                    <th scope="col"><?php echo s($copy('Candidates', 'Candidatas')); ?></th>
                    <th scope="col"><?php echo s($copy('Drafts', 'Borradores')); ?></th>
                    <th scope="col"><?php echo s($examlabel); ?></th>
                    <th scope="col"><?php echo s($copy('Gap to target', 'Diferencia frente a la meta')); ?></th>
                </tr></thead>
                <tbody>
                    <?php foreach ($methods + ['pulse' => $copy('Of palpation · Pulse', 'De palpación · Pulso')] as $code => $label): ?>
                        <?php if ($code === 'unclassified' && !array_sum($methodcounts[$code])) {
                            continue;
                        } ?>
                        <?php $inexam = $methodcounts[$code]['published']; ?>
                        <tr>
                            <th scope="row"><a href="<?php echo $examfilterurl(['methodfilter' => $code])->out(); ?>"><?php
                                echo s($label); ?></a></th>
                            <?php foreach (['candidate', 'draft'] as $status): ?>
                                <td><?php if ($methodcounts[$code][$status]): ?>
                                    <a href="<?php echo (new moodle_url($pageurl, ['methodfilter' => $code, 'statusfilter' => $status]))->out(); ?>"><?php
                                        echo $methodcounts[$code][$status]; ?></a>
                                <?php else: ?>0<?php endif; ?></td>
                            <?php endforeach; ?>
                            <td class="fom-bank__quota"><?php echo $inexam; ?><?php if (isset($methodtargets[$code])) {
                                echo ' / ' . $methodtargets[$code];
                            } ?></td>
                            <td>
                                <?php if (isset($methodtargets[$code])): ?>
                                    <?php
                                    $gap = $methodtargets[$code] - $inexam;
                                    echo s($gap > 0 ? $copy("$gap missing", "Faltan $gap")
                                        : ($gap < 0 ? $copy(abs($gap) . ' over target', 'Sobran ' . abs($gap)) : $copy('Met', 'Completa')));
                                    ?>
                                    <?php if (!$exampublished && $gap > 0 && $counts['assessment'] < $quotas['assessment']): ?>
                                        <a class="d-block" href="<?php echo $findlaterquestions('method:' . $code)->out(); ?>"
                                           aria-label="<?php echo s($findquizlabel . ' · ' . $label); ?>"><?php echo s($findquizlabel); ?></a>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <p class="px-2 pt-2"><?php echo s($copy(
                'The 9 palpation slots include pulse assessment and palpation of other body areas.',
                'Las 9 plazas de palpación incluyen la evaluación del pulso y la palpación de otras zonas del cuerpo.'
            )); ?></p>
        </div>
        <div class="fom-bank__inventory" role="region" tabindex="0" aria-labelledby="foundations-editorial-inventory">
            <?php
            $editorialdraftcounts = array_count_values(array_column(array_filter($savedquestions,
                static fn(array $question): bool => $question['status'] === 'draft'
                    && ($question['reservedExam'] ?? $question['reviewExam'] ?? null) === $examnumber), 'category'));
            ?>
            <table>
                <caption id="foundations-editorial-inventory"><?php echo s($copy(
                    'Course coverage · goal of one published question per topic', 'Cobertura del curso · meta de una publicada por tema')); ?></caption>
                <thead><tr>
                    <th scope="col"><?php echo s($copy('Topic', 'Tema')); ?></th>
                    <th scope="col"><?php echo s($copy('Published', 'Publicadas')); ?></th>
                    <th scope="col"><?php echo s($copy('Assigned drafts', 'Borradores asignados')); ?></th>
                    <th scope="col"><?php echo s($copy('Actions', 'Acciones')); ?></th>
                </tr></thead>
                <tbody>
                    <?php foreach ($editorialtopics as $code => $label): ?>
                        <?php
                        $publishedtopic = $topiccounts[$code]['published'];
                        $billingfull = $code === 'billingcoding' && $publishedtopic >= BLOCK_MYPROGRESS_FOUNDATIONS_BILLING_LIMIT;
                        $billingexcess = $code === 'billingcoding' ? max(0, $publishedtopic - BLOCK_MYPROGRESS_FOUNDATIONS_BILLING_LIMIT) : 0;
                        ?>
                        <tr>
                            <th scope="row"><a href="<?php echo $examfilterurl(['topicfilter' => $code])->out(); ?>"><?php echo s($label); ?></a></th>
                            <td><?php echo $publishedtopic; ?> / 1
                                <?php if ($code === 'billingcoding'): ?>
                                    <br><span><?php echo s($billingexcess > 0
                                        ? $copy("$billingexcess above the 1% limit", "$billingexcess por encima del límite del 1 %")
                                        : $copy('1% maximum', 'Máximo del 1 %')); ?></span>
                                <?php endif; ?>
                            </td>
                            <td><?php if (!empty($editorialdraftcounts[$code])): ?>
                                <a href="<?php echo (new moodle_url($pageurl, ['statusfilter' => 'examdraft', 'topicfilter' => $code],
                                    'foundations-saved-drafts'))->out(); ?>"><?php echo (int)$editorialdraftcounts[$code]; ?></a>
                            <?php else: ?>0<?php endif; ?></td>
                            <td>
                                <?php if ($billingfull): ?>
                                    <a href="<?php echo $examfilterurl(['topicfilter' => $code])->out(); ?>"><?php
                                        echo s($copy('Review published questions', 'Revisar preguntas publicadas')); ?></a>
                                <?php else: ?>
                                    <a href="<?php echo $findlaterquestions('topic:' . $code)->out(); ?>"><?php echo s($findquizlabel); ?></a>
                                <?php endif; ?>
                                <?php if (!$billingfull && !$exampublished && $counts['planning'] < $quotas['planning']): ?>
                                    <br><a href="<?php echo (new moodle_url($pageurl, ['manual' => 1, 'editorialtopic' => $code],
                                        'foundations-draft-editor'))->out(); ?>"><?php echo s($copy('Write a draft', 'Redactar borrador')); ?></a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php foreach ([
            [$copy('Domain II · NCBAHM topics', 'Dominio II · Temas NCBAHM'), 'outlinefilter',
                $outlineareas['differentiation'], $outlinecounts, 'unknownpattern'],
            [$copy('Domain III · NCBAHM skills', 'Dominio III · Destrezas NCBAHM'), 'outlinefilter',
                $outlineareas['planning'], $outlinecounts, 'unknownplan'],
            [$copy('Coverage by exam topic', 'Cobertura por tópico'), 'topicfilter', $topics, $topiccounts, 'unclassified'],
            [$copy('Coverage by Maciocia chapter', 'Cobertura por capítulo de Maciocia'), 'chapterfilter', $chapters, $chaptercounts, 'unclassified'],
        ] as [$coverageheading, $filtername, $groups, $coveragecounts, $unknown]): ?>
            <?php $covered = count(array_filter(
                array_intersect_key($coveragecounts, $groups), static fn(array $row): bool => $row['published'] > 0
            )); ?>
            <details<?php echo $unknown === 'unknownplan' ? ' open' : ''; ?>>
                <summary><?php echo s($coverageheading); ?>
                    <span class="fom-bank__badge"><?php
                        echo $covered - (int)(($coveragecounts[$unknown]['published'] ?? 0) > 0);
                    ?> / <?php echo count($groups) - (int)isset($groups[$unknown]); ?></span>
                    <?php if (!empty($coveragecounts[$unknown]['published'])): ?>
                        <span class="fom-bank__badge"><?php echo $coveragecounts[$unknown]['published']; ?>
                            <?php echo s($copy('unclassified', 'sin clasificar')); ?></span>
                    <?php endif; ?>
                </summary>
                <p><?php echo s($copy('Zero marks a gap in coverage.',
                    'El cero indica un área sin cobertura.')); ?></p>
                <?php if ($unknown === 'unknownplan'): ?>
                    <p><?php echo s($copy('The editorial targets total 34. They guide coverage without changing publication requirements.',
                        'Las metas editoriales suman 34. Orientan la distribución y mantienen los requisitos de publicación.')); ?></p>
                    <?php $planninggroups = array_filter($topicdomains, static fn(array $row): bool => $row['planning'] > 0); ?>
                    <?php if ($planninggroups): ?>
                        <nav class="fom-bank__links mb-2" aria-label="<?php
                            echo s($copy('Published Domain III questions by group', 'Preguntas publicadas del Dominio III por grupo')); ?>">
                            <?php foreach ($planninggroups as $group => $numbers): ?>
                                <a href="<?php echo $examfilterurl(['domainfilter' => 'planning', 'topicfilter' => $group])->out(); ?>">
                                    <?php echo s($topics[$group]); ?> (<?php echo $numbers['planning']; ?>)
                                </a>
                            <?php endforeach; ?>
                        </nav>
                    <?php endif; ?>
                <?php elseif ($filtername === 'topicfilter'): ?>
                    <p><a href="<?php echo $examlisturl->out(); ?>"><?php echo s($copy('Exams List · Foundations course',
                        'Exams List · Curso de Foundations')); ?></a></p>
                <?php elseif ($filtername === 'chapterfilter'): ?>
                    <p><?php echo s($copy('The Foundations of Chinese Medicine, 3rd edition · chapters used in the Study Guide',
                        'The Foundations of Chinese Medicine, 3.ª edición · capítulos utilizados en la guía de estudio')); ?></p>
                <?php else: ?>
                    <p><?php echo s($copy('NCBAHM sets the weight for the whole domain.',
                        'NCBAHM establece el peso del dominio completo.')); ?></p>
                <?php endif; ?>
                <div class="fom-bank__inventory" role="region" tabindex="0" aria-label="<?php echo s($coverageheading); ?>">
                    <table>
                        <thead><tr>
                            <th scope="col"><?php echo s($filtername === 'chapterfilter' ? $copy('Chapter', 'Capítulo')
                                : ($unknown === 'unknownplan' ? $copy('Skill', 'Destreza') : $copy('Topic', 'Tema'))); ?></th>
                            <th scope="col"><?php echo s($copy('Candidates', 'Candidatas')); ?></th>
                            <th scope="col"><?php echo s($copy('Drafts', 'Borradores')); ?></th>
                            <?php if ($filtername === 'topicfilter'): ?>
                                <th scope="col" title="<?php echo s($domains['assessment']); ?>">I</th>
                                <th scope="col" title="<?php echo s($domains['differentiation']); ?>">II</th>
                                <th scope="col" title="<?php echo s($domains['planning']); ?>">III</th>
                            <?php endif; ?>
                            <th scope="col"><?php echo s($examlabel); ?></th>
                            <?php if ($unknown === 'unknownplan'): ?>
                                <th scope="col"><?php echo s($copy('Editorial target', 'Meta editorial')); ?></th>
                                <th scope="col"><?php echo s($copy('Coverage balance', 'Balance de cobertura')); ?></th>
                            <?php endif; ?>
                        </tr></thead>
                        <tbody>
                            <?php foreach ($groups as $code => $label): ?>
                                <tr>
                                    <th scope="row"><a href="<?php echo $examfilterurl([$filtername => $code])->out(); ?>"><?php
                                        echo s($label); ?></a></th>
                                    <?php foreach (['candidate', 'draft'] as $status): ?>
                                        <td>
                                            <?php
                                            $assigneddrafts = $unknown === 'unknownplan' && $status === 'draft';
                                            $coveragecount = $assigneddrafts ? $planningdraftcounts[$code] : $coveragecounts[$code][$status];
                                            ?>
                                            <?php if ($coveragecount): ?>
                                                <a href="<?php echo (new moodle_url($pageurl, [
                                                    $filtername => $code, 'statusfilter' => $assigneddrafts ? 'examdraft' : $status,
                                                ]))->out(); ?>"><?php echo $coveragecount; ?></a>
                                            <?php else: ?>
                                                0
                                            <?php endif; ?>
                                        </td>
                                    <?php endforeach; ?>
                                    <?php if ($filtername === 'topicfilter'): ?>
                                        <?php foreach ($topicdomains[$code] as $domaincode => $quantity): ?>
                                            <td><?php if ($quantity): ?>
                                                <a href="<?php echo $examfilterurl(['topicfilter' => $code, 'domainfilter' => $domaincode])->out(); ?>"><?php
                                                    echo $quantity; ?></a>
                                            <?php else: ?>0<?php endif; ?></td>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                    <td class="fom-bank__quota<?php echo $coveragecounts[$code]['published'] === 0 ? ' fom-bank__zero' : ''; ?>"><?php
                                        echo $coveragecounts[$code]['published']; ?></td>
                                    <?php if ($unknown === 'unknownplan'): ?>
                                        <td><?php echo $planningtargets[$code] ?? '—'; ?></td>
                                        <td>
                                            <?php if (isset($planningtargets[$code])): ?>
                                                <?php
                                                $balance = $planningtargets[$code] - $coveragecounts[$code]['published']
                                                    - $planningdraftcounts[$code];
                                                echo s(match (true) {
                                                    $balance > 0 => $copy("$balance below target", "Faltan $balance para la meta"),
                                                    $balance < 0 => $copy(abs($balance) . ' above target', abs($balance) . ' por encima de la meta'),
                                                    default => $copy('On target', 'En la meta'),
                                                });
                                                ?>
                                                <?php if ($balance > 0 && !$exampublished && $counts['planning'] < $quotas['planning']): ?>
                                                    <a class="d-block" href="<?php echo $findlaterquestions('outline:' . $code)->out(); ?>">
                                                        <?php echo s($findquizlabel); ?></a>
                                                    <a class="d-block" href="<?php echo (new moodle_url($pageurl,
                                                        ['manual' => 1, 'planningfocus' => $code], 'foundations-draft-editor'))->out(); ?>"><?php
                                                        echo s($copy('Write a draft', 'Redactar borrador')); ?></a>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </details>
        <?php endforeach; ?>
        <?php if ($surpluscount): ?>
            <p><?php echo s($copy(
                "$surpluscount approved questions exceed a limit. Move the surplus to exams with room or to draft reserve.",
                "$surpluscount preguntas aprobadas superan un límite. Traslada el excedente a exámenes con cupo o a la reserva de borradores."
            )); ?></p>
            <form class="fom-bank__card-actions" method="post" action="<?php echo $activeurl->out(); ?>">
                <input type="hidden" name="sesskey" value="<?php echo s(sesskey()); ?>">
                <button type="submit" name="action" value="moveoverflow"><?php
                    echo s($copy('Move surplus to later exams', 'Trasladar excedentes a los siguientes exámenes')); ?></button>
            </form>
        <?php endif; ?>
        <?php if ($exampublished): ?>
            <p><strong><?php echo s($copy('Exam published', 'Examen publicado')); ?></strong> ·
                <a href="<?php echo $examurl->out(); ?>"><?php echo s($copy('Student view', 'Vista del estudiante')); ?></a></p>
        <?php elseif ($examnumber > BLOCK_MYPROGRESS_FOUNDATIONS_ACTIVE_EXAMS): ?>
            <p><?php echo s($copy('This exam is a reserve source for Exams 1–10 and Mock.',
                'Este examen sirve como fuente de reserva para los exámenes 1–10 y Mock.')); ?></p>
        <?php else: ?>
            <p><?php echo s($copy('Publish the exam once all three domains and all four assessment methods meet their targets.',
                'Publica el examen cuando los tres dominios y los cuatro métodos de evaluación alcancen sus metas.')); ?></p>
            <form method="post" action="<?php echo $activeurl->out(); ?>">
                <input type="hidden" name="sesskey" value="<?php echo s(sesskey()); ?>">
                <input type="hidden" name="action" value="publishexam">
                <button type="submit"<?php echo $canpublishexam ? '' : ' disabled'; ?>><?php
                    echo s($copy("Publish $examlabel", "Publicar $examlabel")); ?></button>
            </form>
        <?php endif; ?>
    </section>
    <?php endif; ?>
    <?php if (!empty($allclinicalitems[$id]['revision'])): ?>
        <?php
        $questioncase = $allclinicalitems[$id]['case'];
        $questioncasetitle = block_myprogress_foundations_clinical_title($clinicalcases[$questioncase], $clinicalnumbers[$questioncase]);
        ?>
        <section class="fom-bank__panel" aria-labelledby="foundations-clinical-exam-question">
            <h3 id="foundations-clinical-exam-question"><?php echo s($questioncasetitle[$lang]); ?></h3>
            <div class="fom-bank__card-actions">
                <a href="<?php echo $clinicalexamurl->out(); ?>"><?php echo s($copy('← Back to clinical questions', '← Volver a las preguntas clínicas')); ?></a>
                <?php if ($clinicalreview): ?>
                    <a href="#clinical-case-<?php echo s($questioncase); ?>"><?php
                        echo s($copy('Case and publication', 'Caso y publicación')); ?></a>
                <?php endif; ?>
                <?php if ($clinicalreview && !$isquestionpublished): ?>
                    <a href="<?php echo (new moodle_url($activeurl, ['edit' => 1], 'foundations-draft-editor'))->out(); ?>"><?php
                        echo s($copy('Edit question', 'Editar pregunta')); ?></a>
                    <?php if ($aienabled): ?>
                        <a href="<?php echo (new moodle_url($activeurl, ['autoreview' => 1], 'foundations-ai-review'))->out(); ?>"><?php
                            echo s($copy('Edit with AI', 'Editar con IA')); ?></a>
                    <?php endif; ?>
                <?php endif; ?>
                <?php if (isset($clinicalpublished[$questioncase]) || $allclinicalitems[$id]['question'] !== null): ?>
                    <span class="fom-bank__badge fom-bank__badge--published"><?php echo s(isset($clinicalpublished[$questioncase])
                        ? $copy('Published case', 'Caso publicado') : $copy('Approved', 'Aprobada')); ?></span>
                <?php else: ?>
                    <form method="post" action="<?php echo $activeurl->out(); ?>">
                        <input type="hidden" name="sesskey" value="<?php echo s(sesskey()); ?>">
                        <input type="hidden" name="clinicalrevision" value="<?php echo s($allclinicalitems[$id]['revision']); ?>">
                        <button type="submit" name="action" value="approveclinicalquestion"><?php
                            echo s($copy('Approve for clinical exam', 'Aprobar para el examen clínico')); ?></button>
                    </form>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>
    <?php if ($id !== '' && ($error === '' || in_array($action, ['review', 'applytheory', 'publishtarget', 'publishmock', 'assignquizreview', 'approveclinicalquestion'], true))): ?>
        <?php $card = $draft; require(__DIR__ . '/foundations-question-card.php'); ?>
    <?php endif; ?>
    <?php if ($id !== '' && !$isquestionpublished && $aienabled): ?>
        <details class="fom-bank__panel fom-bank__editor fom-bank__autoreview" id="foundations-ai-review"<?php echo $reviewopen ? ' open' : ''; ?>>
            <summary><?php echo s($copy('Automatic review · Optional instructions', 'Revisión automática · Instrucciones opcionales')); ?></summary>
            <?php require(__DIR__ . '/foundations-mock-inference-guide.php'); ?>
            <form class="fom-bank__form" method="post" action="<?php echo $activeurl->out(); ?>">
                <input type="hidden" name="sesskey" value="<?php echo s(sesskey()); ?>">
                <input type="hidden" name="revision" value="<?php echo s($revision); ?>">
                <label class="fom-bank__field"><?php echo s($copy('What should the review emphasize?', '¿Qué debe priorizar la revisión?')); ?>
                    <textarea name="reviewinstructions" rows="3" maxlength="3000"
                              placeholder="<?php echo s($copy('Example: clarify the decisive clinical finding.', 'Ejemplo: aclara el hallazgo clínico decisivo.')); ?>"><?php
                        echo s($action === 'review' ? $instructions : ''); ?></textarea>
                </label>
                <div><button type="submit" name="action" value="review"><?php
                    echo s($copy('Review and save draft', 'Revisar y guardar borrador')); ?></button></div>
            </form>
        </details>
    <?php endif; ?>
    <?php if (($showcreate || $id !== '') && !$isquestionpublished): ?>
        <?php if ($id !== ''): ?>
            <details class="fom-bank__panel fom-bank__editor" id="foundations-draft-editor"<?php echo $editoropen ? ' open' : ''; ?>>
                <summary><?php echo s($copy('Edit manually', 'Editar manualmente')); ?></summary>
        <?php else: ?>
            <section class="fom-bank__panel" aria-labelledby="foundations-draft-editor">
                <h3 id="foundations-draft-editor"><?php echo s($caseinference
                    ? $copy('Create inference question', 'Crear pregunta de inferencia')
                    : ($manual ? $copy('Write a question', 'Redactar pregunta') : $copy('Generate a draft', 'Generar borrador'))); ?></h3>
        <?php endif; ?>
        <?php if ($caseinference): ?>
            <p><a href="<?php echo $clinicalworkspaceurl->out(); ?>"><?php
                echo s($copy('← Back to Clinical Cases', '← Volver a casos clínicos')); ?></a></p>
            <details open>
                <summary><?php echo s($clinicalcases[$caseid]['title'][$lang]); ?></summary>
                <p class="fom-bank__case"><?php echo s($clinicalcases[$caseid]['history'][$lang]); ?></p>
            </details>
        <?php endif; ?>
        <?php if (!$manual && !$aienabled): ?>
            <p role="status"><?php echo s($copy('Moodle has no active Generate text provider. You can still write questions manually.',
                'Moodle no tiene un proveedor activo para generar texto. Puedes redactar preguntas manualmente.')); ?></p>
        <?php endif; ?>
        <?php if ($showcreate && !$manual && !$caseinference && $aienabled): ?>
            <form class="fom-bank__links mb-3" method="post" action="<?php echo $activeurl->out(); ?>">
                <input type="hidden" name="sesskey" value="<?php echo s(sesskey()); ?>">
                <input type="hidden" name="generationexam" value="<?php echo $defaultgenerationexam; ?>">
                <button type="submit" name="action" value="adaptquizai"><?php
                    echo s($copy('Adapt a new Quiz / SCORM item with AI', 'Adaptar una nueva pregunta de Quiz / SCORM con IA')); ?></button>
            </form>
        <?php endif; ?>
        <?php if ($quizmanual && $quizsourceitem !== null): ?>
            <details class="fom-bank__filters" open>
                <summary><?php echo s($copy('Selected Quiz source', 'Pregunta fuente seleccionada')); ?></summary>
                <?php $quizoriginalcontent($quizsourceitem); ?>
            </details>
            <?php require(__DIR__ . '/foundations-mock-inference-guide.php'); ?>
        <?php endif; ?>
        <form id="foundations-editor-form" class="fom-bank__form" method="post" action="<?php echo $activeurl->out(); ?>">
            <input type="hidden" name="sesskey" value="<?php echo s(sesskey()); ?>">
            <input type="hidden" name="action" value="<?php echo $manual ? 'save' : 'generate'; ?>">
            <?php if ($id !== ''): ?>
                <input type="hidden" name="revision" value="<?php echo s($revision); ?>">
                <input type="hidden" name="editorlocale" value="<?php echo s($lang); ?>">
            <?php endif; ?>
            <?php if ($manual): ?>
                <details class="fom-bank__filters"<?php echo $domain === '' || $topic === '' || $error !== '' ? ' open' : ''; ?>>
                    <summary><?php echo s($copy('Classification and source', 'Clasificación y fuente')); ?></summary>
            <?php endif; ?>
            <div class="fom-bank__columns">
                <label class="fom-bank__field"><?php echo s($copy('NCBAHM domain', 'Dominio NCBAHM')); ?>
                    <select name="domain" required>
                        <option value=""><?php echo s($copy('Choose a domain', 'Elige un dominio')); ?></option>
                        <?php foreach ($domains as $value => $label): ?>
                            <option value="<?php echo s($value); ?>"<?php echo $domain === $value ? ' selected' : ''; ?>><?php
                                echo s($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="fom-bank__field"><?php echo s($copy('Topic', 'Tema')); ?>
                    <input name="topic" maxlength="160" required value="<?php echo s($topic); ?>">
                </label>
            </div>
            <label class="fom-bank__field"><?php echo s($copy('Exam topic', 'Tópico del examen')); ?>
                <select name="category">
                    <option value=""><?php echo s($copy('Choose a topic', 'Elige un tópico')); ?></option>
                    <?php foreach ($topics as $code => $label): ?>
                        <option value="<?php echo s($code); ?>"<?php echo $category === $code ? ' selected' : ''; ?>><?php
                            echo s($label); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="fom-bank__field"><?php echo s($copy('Maciocia chapter', 'Capítulo de Maciocia')); ?>
                <select name="chapter">
                    <?php foreach (['unclassified' => $chapters['unclassified']] + $chapters as $code => $label): ?>
                        <option value="<?php echo s($code); ?>"<?php echo $chapter === $code ? ' selected' : ''; ?>><?php
                            echo s($label); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="fom-bank__field"><?php echo s($copy('Assessment method (Domain I)', 'Método de evaluación (Dominio I)')); ?>
                <select name="assessmentmethod">
                    <option value=""><?php echo s($copy('Choose a method', 'Selecciona un método')); ?></option>
                    <?php foreach ($methods as $code => $label): ?>
                        <option value="<?php echo s($code); ?>"<?php echo $assessmentmethod === $code ? ' selected' : ''; ?>><?php
                            echo s($label); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="fom-bank__field"><?php echo s($copy('NCBAHM outline area (Domains II–III)', 'Área del temario NCBAHM (dominios II–III)')); ?>
                <select name="outlinearea">
                    <option value=""><?php echo s($copy('Choose an area', 'Selecciona un área')); ?></option>
                    <?php foreach ($outlineareas as $code => $areas): ?>
                        <optgroup label="<?php echo s($domains[$code]); ?>">
                            <?php foreach ($areas as $value => $label): ?>
                                <option value="<?php echo s($value); ?>"<?php echo $questionarea === $value ? ' selected' : ''; ?>><?php
                                    echo s($label); ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php endforeach; ?>
                </select>
            </label>
            <?php if ($caseinference): ?>
                <input type="hidden" name="case" value="<?php echo s($caseid); ?>">
            <?php elseif ($id === '' || ($draft['caseId'] ?? '') === ''): ?>
                <label class="fom-bank__field"><?php echo s($copy('Clinical case (optional)', 'Caso clínico (opcional)')); ?>
                    <select name="case">
                        <option value=""><?php echo s($copy('Standalone question', 'Pregunta independiente')); ?></option>
                        <?php foreach ($clinicalcases as $code => $case): ?>
                            <option value="<?php echo s($code); ?>"<?php echo $caseid === $code ? ' selected' : ''; ?>><?php
                                echo s($case['title'][$lang]); ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            <?php else: ?>
                <p><?php echo s($copy('Clinical case', 'Caso clínico')); ?> · <?php echo s($clinicalcases[$caseid]['title'][$lang] ?? $caseid); ?></p>
            <?php endif; ?>
            <label class="fom-bank__field"><?php echo s($copy('Study reference (optional)', 'Referencia de estudio (opcional)')); ?>
                <input name="source" maxlength="500" value="<?php echo s($source); ?>"<?php echo $quizmanual ? ' readonly' : ''; ?>>
            </label>
            <?php if ($manual): ?>
                </details>
                <label class="fom-bank__field"><?php echo s($copy('Correct option', 'Opción correcta')); ?>
                    <select name="key" required>
                        <option value=""><?php echo s($copy('Choose the answer', 'Elige la respuesta')); ?></option>
                        <?php foreach ($letters as $letter): ?>
                            <option value="<?php echo $letter; ?>"<?php echo ($draft['correctLabel'] ?? '') === $letter ? ' selected' : ''; ?>><?php
                                echo $letter; ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <?php if ($aienabled && $id === ''): ?>
                    <p><?php echo s($copy('To write in one language, fill in its stem and four options, then use its completion button.',
                        'Para redactar en un solo idioma, completa su enunciado y las cuatro opciones. Luego usa el botón de ese idioma.')); ?></p>
                <?php endif; ?>
                <div<?php echo $id === '' ? ' class="fom-bank__columns"' : ''; ?>>
                    <?php $editorlabels = ['en' => 'English', 'es' => 'Español']; ?>
                    <?php foreach ($id === '' ? $editorlabels : [$lang => $editorlabels[$lang]] as $locale => $label): ?>
                        <?php $fields = $draft[$locale] ?? []; ?>
                        <fieldset>
                            <legend lang="<?php echo $locale; ?>"><?php echo s($label); ?></legend>
                            <label class="fom-bank__field"><?php echo s($copy('Question stem', 'Enunciado')); ?>
                                <textarea name="<?php echo $locale; ?>_prompt" rows="4" maxlength="6000" required><?php
                                    echo s($fields['prompt'] ?? ''); ?></textarea>
                            </label>
                            <?php foreach ($letters as $letter): ?>
                                <label class="fom-bank__field"><?php echo s($copy("Option $letter", "Opción $letter")); ?>
                                    <input name="<?php echo $locale . '_option_' . $letter; ?>" maxlength="1200" required
                                           value="<?php echo s($fields['options'][$letter] ?? ''); ?>">
                                </label>
                            <?php endforeach; ?>
                            <?php
                            $inferenceheading = $locale === 'es' ? 'Paso de inferencia' : 'Inference step';
                            $optionheading = $locale === 'es' ? 'Opción' : 'Option';
                            $feedbacklines = [
                                "$inferenceheading 1: " . ($fields['inference'] ?? ''),
                                "$inferenceheading 2: " . ($fields['inference2'] ?? ''),
                            ];
                            foreach ($letters as $letter) {
                                $feedbacklines[] = "$optionheading $letter: " . ($fields['reasons'][$letter] ?? '');
                            }
                            ?>
                            <label class="fom-bank__field"><?php echo s($copy('Answer feedback', 'Feedback de las respuestas')); ?>
                                <textarea name="<?php echo $locale; ?>_feedback" rows="10" maxlength="17000" required><?php
                                    echo s($manualfeedback[$locale] ?? implode("\n\n", $feedbacklines)); ?></textarea>
                            </label>
                            <?php if ($aienabled && $id === ''): ?>
                                <?php $completionlabel = $locale === 'en' ? $copy('English', 'inglés') : $copy('Spanish', 'español'); ?>
                                <button type="submit" name="completewithai" value="<?php echo s($locale); ?>" formnovalidate><?php
                                    echo s($copy("Complete from $completionlabel and save", "Completar desde $completionlabel y guardar")); ?></button>
                            <?php endif; ?>
                        </fieldset>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <label class="fom-bank__field"><?php echo s($copy('Idea or study notes', 'Idea o apuntes de estudio')); ?>
                    <textarea name="idea" maxlength="8000" rows="5" required
                              placeholder="<?php echo s($copy('Enter study notes or a fictional case.', 'Escribe apuntes de estudio o un caso ficticio.')); ?>"><?php
                        echo s($idea); ?></textarea>
                </label>
            <?php endif; ?>
            <div><button type="submit"<?php echo !$manual && !$aienabled ? ' disabled' : ''; ?>><?php
                echo s($manual ? $copy('Save draft', 'Guardar borrador') : $copy('Generate with AI', 'Generar con IA')); ?></button></div>
        </form>
        <?php if ($id !== ''): ?>
            </details>
        <?php else: ?>
            </section>
        <?php endif; ?>
    <?php endif; ?>
    <?php if ($showlist || $showexam): ?>
    <section id="<?php echo s($collectionanchor); ?>" class="fom-bank__panel" aria-labelledby="foundations-draft-list">
        <div class="fom-bank__section-heading">
            <h3 id="foundations-draft-list"><?php echo s(match (true) {
                $showexam => $copy("Published questions · $examlabel", "Preguntas publicadas · $examlabel"),
                $showreviewbatch => $copy('Exam 2 · Four review questions', 'Examen 2 · Cuatro preguntas para revisar'),
                $reviewstatus === 'pending' => $copy('Questions to review', 'Preguntas para revisar'),
                default => $statuses[$reviewstatus] ?? $copy('Questions', 'Preguntas'),
            }); ?></h3>
            <?php if ($questioncount): ?>
                <p><?php echo ($listpage * $limit + 1) . '–' . min($questioncount, ($listpage + 1) * $limit)
                    . ' / ' . $questioncount; ?></p>
            <?php endif; ?>
        </div>
        <?php if ($reviewstatus === 'reserve'): ?>
            <p><?php echo s($copy('To use a reviewed reserve draft for practice, choose Publish to Mock on its card.',
                'Para usar un borrador revisado de la reserva en la práctica, elige Publicar en Mock en su tarjeta.')); ?></p>
        <?php endif; ?>
        <?php if ($showreviewbatch): ?>
            <p><a href="<?php echo (new moodle_url($pageurl, ['statusfilter' => 'pending'], $collectionanchor))->out(); ?>"><?php
                echo s($copy('View all questions for review', 'Ver todas las preguntas para revisar')); ?></a></p>
        <?php elseif ($showlist): ?>
            <nav class="fom-bank__links fom-bank__review-tabs" aria-label="<?php echo s($copy('Question status', 'Estado de las preguntas')); ?>">
                <?php foreach ([
                    'pending' => $bankcount - $publishedcount, 'published' => $publishedcount,
                    'mock' => $mockonlycount, 'all' => $bankcount,
                ] as $code => $total): ?>
                    <a href="<?php echo (new moodle_url($pageurl, ['statusfilter' => $code], $collectionanchor))->out(); ?>"
                        <?php echo $reviewstatus === $code ? 'aria-current="page"' : ''; ?>><?php
                        echo s($statuses[$code]); ?> (<?php echo $total; ?>)</a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>
        <?php if (!$showreviewbatch): ?>
        <details class="fom-bank__filters"<?php echo $filterdomain !== '' || $filtertopic !== '' || $filtercase !== '' || $filterchapter !== '' || $filtermethod !== '' || $filteroutline !== '' ? ' open' : ''; ?>>
            <summary><?php echo s($copy('Filter questions', 'Filtrar preguntas')); ?></summary>
        <form class="fom-bank__form" method="get" action="<?php echo $pageurl->out_omit_querystring(); ?>">
            <input type="hidden" name="lang" value="<?php echo s($lang); ?>">
            <?php foreach ($collectionparams + $examparams as $param => $value): ?>
                <input type="hidden" name="<?php echo s($param); ?>" value="<?php echo s($value); ?>">
            <?php endforeach; ?>
            <div class="fom-bank__columns">
                <?php
                $filters = [
                    ['domainfilter', $copy('Domain', 'Dominio'), $domains, $filterdomain],
                    ['topicfilter', $copy('Exam topic', 'Tópico del examen'), $topics, $filtertopic],
                    ['methodfilter', $copy('Assessment method', 'Método de evaluación'),
                        $methods + ['pulse' => $copy('Pulse assessment', 'Evaluación del pulso')], $filtermethod],
                    ['outlinefilter', $copy('NCBAHM outline area', 'Área del temario NCBAHM'), $alloutlineareas, $filteroutline],
                    ['chapterfilter', $copy('Maciocia chapter', 'Capítulo de Maciocia'), $chapters, $filterchapter],
                    ['casefilter', $copy('Clinical case', 'Caso clínico'),
                        array_map(static fn(array $case): string => $case['title'][$lang], $clinicalcases), $filtercase],
                ];
                if ($showlist) {
                    $filters[] = ['statusfilter', $copy('Status', 'Estado'), $statuses, $reviewstatus];
                }
                foreach ($filters as [$name, $label, $options, $selected]): ?>
                    <label class="fom-bank__field"><?php echo s($label); ?>
                        <select name="<?php echo s($name); ?>">
                            <?php if ($name !== 'statusfilter'): ?>
                                <option value=""><?php echo s($copy('All', 'Todos')); ?></option>
                            <?php endif; ?>
                            <?php foreach ($options as $value => $text): ?>
                                <option value="<?php echo s($value); ?>"<?php echo $selected === $value ? ' selected' : ''; ?>><?php
                                    echo s($text); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                <?php endforeach; ?>
            </div>
            <div><button type="submit"><?php echo s($copy('Filter', 'Filtrar')); ?></button></div>
        </form>
        </details>
        <?php endif; ?>
        <?php if (!$questionsonpage): ?>
            <p><?php echo s($showexam && !$examquestions
                ? $copy('There are no published questions in this exam yet.', 'Todavía no hay preguntas publicadas en este examen.')
                : ($showlist && $reviewstatus === 'pending' && ($bankcount === $publishedcount)
                    ? $copy('There are no candidates or drafts awaiting review.', 'No hay candidatas ni borradores pendientes de revisión.')
                    : $copy('No questions match these filters.', 'No hay preguntas para estos filtros.'))); ?></p>
            <?php if ($showexam && $filtertopic === 'vitals'): ?>
                <div class="fom-bank__links">
                    <a href="<?php echo (new moodle_url($pageurl, ['panel' => 'exam', 'outlinefilter' => 'vitals'],
                        $collectionanchor))->out(); ?>"><?php echo s($copy('View published questions in the related NCBAHM area',
                            'Ver las preguntas publicadas del área NCBAHM relacionada')); ?></a>
                    <a href="<?php echo (new moodle_url($pageurl, [
                        'panel' => 'quizbank', 'quiztopic' => 'Semiology of qi, blood, essence and body fluids', 'quizavailable' => 0,
                    ], 'foundations-quiz-results'))->out(); ?>"><?php echo s($copy('Search this topic in Quiz / SCORM',
                        'Buscar este tema en Quiz / SCORM')); ?></a>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <?php foreach ($questionsonpage as $card): ?>
                <?php require(__DIR__ . '/foundations-question-card.php'); ?>
            <?php endforeach; ?>
        <?php endif; ?>
        <?php if ($lastpage > 0): ?>
            <nav class="fom-bank__links mb-3" aria-label="<?php echo s($copy('Question pages', 'Páginas de preguntas')); ?>">
                <?php if ($listpage > 0): ?>
                    <a rel="prev" href="<?php echo (new moodle_url($pageurl, ['page' => $listpage - 1] + $collectionparams + $listparams, $collectionanchor))->out(); ?>"><?php
                        echo s($copy('← Previous questions', '← Preguntas anteriores')); ?></a>
                <?php endif; ?>
                <?php if ($listpage < $lastpage): ?>
                    <a rel="next" href="<?php echo (new moodle_url($pageurl, ['page' => $listpage + 1] + $collectionparams + $listparams, $collectionanchor))->out(); ?>"><?php
                        echo s($copy('Next questions →', 'Siguientes preguntas →')); ?></a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
        <?php if ($showlist): ?>
        <details>
            <summary><?php echo s($copy('Import bilingual drafts', 'Importar borradores bilingües')); ?></summary>
            <form class="fom-bank__form" method="post" action="<?php echo $pageurl->out(); ?>">
                <input type="hidden" name="sesskey" value="<?php echo s(sesskey()); ?>">
                <input type="hidden" name="action" value="import">
                <label class="fom-bank__field"><?php echo s($copy('Paste the question batch JSON', 'Pega el JSON del lote de preguntas')); ?>
                    <textarea name="batch" rows="5" maxlength="800000" required></textarea>
                </label>
                <div><button type="submit"><?php echo s($copy('Import drafts', 'Importar borradores')); ?></button></div>
            </form>
        </details>
        <?php endif; ?>
    </section>
    <?php endif; ?>
</main>
<?php
echo $OUTPUT->footer();
