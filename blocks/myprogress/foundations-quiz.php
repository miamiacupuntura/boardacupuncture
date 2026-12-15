<?php
// This file is part of Moodle - http://moodle.org/.

defined('MOODLE_INTERNAL') || die();

$matching = $view === 'matching';
$multipleresponse = $view === 'response';
$title = match ($view) {
    'matching' => $spanish ? 'Emparejamiento por tema' : 'Matching by Topic',
    'response' => $spanish ? 'Respuesta múltiple' : 'Multiple Response',
    default => $spanish ? 'Opción múltiple' : 'Multiple Choice',
};
$route = '/blocks/myprogress/study-guide.php';
$params = ['area' => 'foundations', 'view' => $view, 'lang' => $language];
$guideurl = new moodle_url($route, ['area' => 'foundations', 'lang' => $language]);
$languageurl = new moodle_url($route, array_replace($params, ['lang' => $spanish ? 'en' : 'es']));
$pageurl = new moodle_url($route, $params);
$context = context_system::instance();
$bankpath = __DIR__ . match ($view) {
    'matching' => '/foundations-matching-bank.php',
    'response' => '/foundations-multiple-response-bank.php',
    default => '/foundations-quiz-bank.php',
};
$bank = [];
$importerror = '';
$canimport = $view === 'quiz' && has_capability('moodle/site:config', $context);
if ($view === 'quiz') {
    $uploadpath = $CFG->dataroot . '/foundations-quiz/question-bank.json';
    if (isset($_FILES['quizbank'])) {
        require_capability('moodle/site:config', $context);
        require_sesskey();
        require_once(__DIR__ . '/foundations-quiz-import.php');
        try {
            $count = block_myprogress_import_foundations_quiz($_FILES['quizbank'], $uploadpath);
            $message = $spanish ? "Se cargaron $count preguntas." : "$count questions loaded.";
            redirect($pageurl, $message, null, \core\output\notification::NOTIFY_SUCCESS);
        } catch (InvalidArgumentException $error) {
            $importerror = $spanish ? 'No se pudo importar. Revisa el archivo y vuelve a subir el XML de opción múltiple.'
                : 'Import failed. Check the file and upload the multiple-choice Moodle XML again.';
        } catch (RuntimeException $error) {
            $importerror = $spanish ? 'Moodle no pudo guardar el banco de preguntas.' : 'Moodle could not save the question bank.';
        }
    }
    if (is_readable($uploadpath)) {
        $bank = json_decode(file_get_contents($uploadpath), true) ?: [];
    }
}
if (!$bank && is_readable($bankpath)) {
    $bank = json_decode(require($bankpath), true) ?: [];
}
if ($matching) {
    $topicaliases = [
        'Western Medication' => 'Pathogenic Factors',
        'Patterns in Ophthalmology' => 'Patterns. Matching',
        'ICD and CPT Codes' => 'Law, Medical errors',
    ];
    $topicorder = array_flip([
        'Yin Yang Theory',
        'Miscellaneous',
        'Five Elements',
        'Zang fu theory',
        'Zang- Fu, Qi, Blood and Body Fluid.',
        'Semiology of qi, blood, essence and body fluids',
        'Diagnostic Methods',
        'Semiology',
        'Physiology in gynecology',
        'Pulse and Tongue',
        'Tongue according to the clinical manifestations',
        'Pattern according to the pulse semiology',
        'Patterns according to the eight principles',
        'Patterns according to the six stages, four level and san jiao',
        'Patterns according to the zang fu theory',
        'Patterns according to the eight extraordinary channels',
        'Patterns. Matching',
        'Menses quality according to the gynecology patterns',
        'Treatment Strategies. Matching',
        'Law, Medical errors',
        'Pathogenic Factors',
        'Channels theory',
        'Eight extraordinary vessels',
        'Standard terminologies on traditional medicine',
        'Patterns according to the gynecology',
    ]);
    $topics = [];
    foreach ($bank as $group) {
        $name = $topicaliases[$group['name']] ?? $group['name'];
        foreach ($group['questions'] as $question) {
            $taichibreathing = $name === 'Yin Yang Theory'
                && str_starts_with($question[0], 'IDENTIFICATION ACCORDING TO THE TAI CHI PRINCIPLES')
                && str_contains($question[0], 'Tai Chi breathing');
            $topic = $taichibreathing ? 'Miscellaneous' : $name;
            $topics[$topic] ??= ['name' => $topic, 'questions' => []];
            $pairs = $question[1];
            $size = match (count($pairs)) {
                4 => 2,
                5, 6 => 3,
                default => count($pairs),
            };
            foreach (array_chunk($pairs, $size) as $part) {
                $question[1] = $part;
                $topics[$topic]['questions'][] = $question;
            }
        }
    }
    uksort($topics, static fn(string $a, string $b): int =>
        ($topicorder[$a] ?? PHP_INT_MAX) <=> ($topicorder[$b] ?? PHP_INT_MAX));
    $bank = array_values($topics);
}
if ($bank) {
    require_once(__DIR__ . '/foundations-quiz-editorial.php');
    $editor = match ($view) {
        'matching' => 'block_myprogress_format_foundations_matching',
        'response' => 'block_myprogress_format_foundations_multiple_response',
        default => 'block_myprogress_format_foundations_question',
    };
    $mockfeedback = [];
    $candidatepath = __DIR__ . '/foundations-exam-candidates.php';
    if ($view === 'quiz' && is_readable($candidatepath)) {
        foreach (json_decode(require($candidatepath), true) ?? [] as $candidate) {
            if (isset($candidate['quizFingerprint'])) {
                $mockfeedback[$candidate['quizFingerprint']] = [
                    $candidate['prompt'],
                    array_column($candidate['options'], 'text'),
                    $spanish ? $candidate['translations']['es']['explanation'] : $candidate['explanation'],
                ];
            }
        }
    }
    foreach ($bank as $index => $group) {
        $bank[$index]['questions'] = array_map(static function (array $question) use ($editor, $mockfeedback): array {
            $edited = $editor($question);
            if ($mockfeedback && count($edited[1]) === 4 && count($question[1]) === 4 && $edited[2] === $question[2]) {
                // Match the original stem, option order and key before applying the reviewed version.
                $compact = static fn(string $text): string => trim(preg_replace('/\s+/u', ' ', $text));
                $fingerprint = hash('sha256', json_encode([
                    $compact($question[0]), array_map($compact, $question[1]), $question[2],
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
                if (isset($mockfeedback[$fingerprint])) {
                    [$edited[0], $edited[1], $explanation] = $mockfeedback[$fingerprint];
                    $edited[4] = '';
                    $edited[] = $explanation;
                }
            }
            return $edited;
        }, $group['questions']);
    }
}
if ($view === 'quiz' && $bank) {
    require_once(__DIR__ . '/foundations-question-drafts.php');
    $practicegroups = [
        'assessment' => ['I. Patient assessment', 'I. Evaluación del paciente'],
        'differentiation' => ['II. Pattern differentiation', 'II. Diferenciación de patrones'],
        'planning' => ['III. Treatment planning', 'III. Planificación del tratamiento'],
        'observation' => ['Observation', 'Observación'],
        'listening' => ['Listening and smelling', 'Auscultación y olfacción'],
        'inquiry' => ['Inquiry', 'Interrogatorio'],
        'palpation' => ['Palpation', 'Palpación'],
        'rootbranch' => ['Root and branch (Ben Biao)', 'Raíz y manifestación (Ben Biao)'],
        'principles' => ['Treatment principles', 'Principios de tratamiento'],
        'priorities' => ['Treatment priorities', 'Prioridades de tratamiento'],
        'modifyplan' => ['Adjust the treatment plan', 'Ajuste del plan'],
        'explainplan' => ['Patient communication', 'Comunicación con el paciente'],
        'selfcare' => ['Prevention and self-care', 'Prevención y autocuidado'],
        'diet' => ['Nutrition', 'Nutrición'],
    ];
    $practicebank = array_map(static fn(array $names): array => [
        'name' => $names[$spanish ? 1 : 0], 'questions' => [], 'practice' => true,
    ], $practicegroups);
    $candidates = array_column(json_decode(require(__DIR__ . '/foundations-exam-candidates.php'), true) ?? [], null, 'questionId');
    $areas = block_myprogress_foundations_outline_areas($language);
    foreach (block_myprogress_foundations_practice_questions($CFG->dataroot . '/foundations-question-drafts') as $record) {
        $domain = $record['domain'] ?? '';
        $groupids = [$domain];
        if ($domain === 'assessment') {
            $groupids[] = block_myprogress_foundations_assessment_method($record, $candidates);
        } elseif ($domain === 'planning') {
            $groupids[] = block_myprogress_foundations_outline_area($record, $candidates, $areas);
            $groupids[] = match ($record['category'] ?? '') {
                'rootbranch' => 'rootbranch',
                'prevention' => 'selfcare',
                'nutrition' => 'diet',
                default => '',
            };
        }
        $groupids = array_intersect(array_unique($groupids), array_keys($practicebank));
        if (!$groupids) {
            continue;
        }
        try {
            $validated = block_myprogress_foundations_validate_draft($record);
        } catch (InvalidArgumentException $failure) {
            continue;
        }
        $key = $validated['correctLabel'];
        $content = block_myprogress_foundations_export_locale($validated[$language], $key, $spanish);
        $question = [
            $content['prompt'], array_column($content['options'], 'text'), ord($key) - ord('A'), '',
            $record['caseContext']['history'][$language] ?? '', $content['explanation'], $language,
        ];
        foreach ($groupids as $groupid) {
            $practicebank[$groupid]['questions'][] = $question;
        }
    }
    array_push($bank, ...array_values($practicebank));
}

$copy = $spanish ? [
    'available' => '{count} preguntas disponibles',
    'availableOne' => '1 pregunta disponible',
    'progress' => '{answered} de {total} respondidas',
    'result' => '{correct} de {total} correctas · {percent}%',
    'unanswered' => 'Sin responder: {count}',
    'correct' => 'Correcto',
    'incorrect' => 'Respuesta correcta: {answer}',
    'incorrectMultiple' => 'Respuestas correctas:',
    'choose' => 'Selecciona la correspondencia',
    'matches' => '{correct} de {total} parejas correctas',
] : [
    'available' => '{count} questions available',
    'availableOne' => '1 question available',
    'progress' => '{answered} of {total} answered',
    'result' => '{correct} of {total} correct · {percent}%',
    'unanswered' => 'Unanswered: {count}',
    'correct' => 'Correct',
    'incorrect' => 'Correct answer: {answer}',
    'incorrectMultiple' => 'Correct answers:',
    'choose' => 'Select a match',
    'matches' => '{correct} of {total} matches correct',
];

$PAGE->set_url($pageurl);
$PAGE->set_context($context);
$PAGE->set_pagelayout('standard');
$PAGE->set_title($title);
$PAGE->set_heading($title);
echo $OUTPUT->header();
?>
<style>
.foundations-quiz{--ink:#17364a;--muted:#48637a;--teal:#087d75;--line:#c7d9df;--orange:#ad4a11;
    width:min(1040px,calc(100% - 24px));margin:24px auto 48px;color:var(--ink)}
.foundations-quiz [hidden]{display:none!important}
.foundations-quiz__panel{padding:clamp(16px,3vw,28px);margin:0 0 16px;border:1px solid var(--line);
    border-radius:14px;background:#fff;box-shadow:0 3px 12px #193d5310}
.foundations-quiz__header{display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:12px;
    border-top:5px solid var(--teal);background:#f4faf9}
.foundations-quiz__header h2{margin:0;font-size:clamp(1.5rem,4vw,2rem)}
.foundations-quiz__actions,.foundations-quiz__choices{display:flex;flex-wrap:wrap;gap:8px}
.foundations-quiz__actions a,.foundations-quiz button{display:inline-flex;align-items:center;justify-content:center;
    min-height:42px;padding:8px 13px;border:1px solid #b7cbd6;border-radius:8px;background:#fff;color:var(--ink);
    font:inherit;font-weight:700;text-decoration:none}
.foundations-quiz [aria-pressed]{min-width:58px;border-radius:999px}
.foundations-quiz [aria-pressed="true"]{border-color:var(--teal);background:var(--teal);color:#fff}
.foundations-quiz button:disabled{opacity:.42}
.foundations-quiz :is(a,button,select,input):focus-visible{outline:2px solid #1759b1;outline-offset:3px}
.foundations-quiz fieldset{min-width:0;margin:0;padding:0;border:0}
.foundations-quiz fieldset+fieldset{margin-top:18px}
.foundations-quiz legend{margin:0 0 8px;font-size:1rem;font-weight:750}
.foundations-quiz__select{display:grid;max-width:34rem;gap:5px;margin-top:14px}
.foundations-quiz select{width:100%;min-height:44px;padding:8px;border:1px solid #b7cbd6;border-radius:8px;font:inherit}
.foundations-quiz__availability{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;
    gap:12px;margin-top:22px;padding-top:16px;border-top:1px solid var(--line)}
.foundations-quiz__availability p{margin:0;color:var(--muted)}
.foundations-quiz .foundations-quiz__primary{border-color:var(--orange);background:var(--orange);color:white}
.foundations-quiz__questions{display:grid;gap:16px;margin:20px 0}
.foundations-quiz .foundations-quiz__question{padding:16px;border:1px solid var(--line);border-radius:10px;background:#f7fafc}
.foundations-quiz__question h3{font-size:1.1rem;line-height:1.4}
.foundations-quiz__topic{margin:0 0 7px;color:var(--teal);font-size:.9rem;font-weight:750}
.foundations-quiz__case{margin:0 0 10px;line-height:1.55;white-space:pre-line}
.foundations-quiz__option{display:flex;align-items:flex-start;gap:10px;margin:6px 0;padding:8px 10px;border:1px solid var(--line);
    border-radius:8px;background:#fff;font-weight:400;cursor:pointer}
.foundations-quiz__option input{margin-top:.3em;accent-color:var(--teal)}
.foundations-quiz__instruction{margin:0 0 8px;color:var(--muted)}
.foundations-quiz__pair{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.4fr);align-items:center;
    gap:8px 16px;margin:0;padding:12px 0;border-top:1px solid var(--line)}
.foundations-quiz__pair-text{white-space:pre-line;overflow-wrap:anywhere}
.foundations-quiz__pair .foundations-quiz__feedback{grid-column:1 / -1}
@media(max-width:640px){.foundations-quiz__pair{grid-template-columns:minmax(0,1fr)}}
.foundations-quiz__feedback{margin:8px 0 0;font-weight:700;white-space:pre-line}
.foundations-quiz__explanation{margin:10px 0 0;padding:10px 12px;border-inline-start:3px solid #087d75;background:#ecf7f4;white-space:pre-line}
.foundations-quiz__question [data-quiz-check]{margin-top:8px}
.foundations-quiz__feedback[data-result="correct"]{color:#086457}
.foundations-quiz__feedback[data-result="incorrect"]{color:#9d3719}
.foundations-quiz__score{font-size:clamp(1.15rem,3vw,1.6rem);font-weight:800}
.foundations-quiz__import summary{cursor:pointer;font-weight:750}
.foundations-quiz__import form{display:grid;justify-items:start;gap:8px;margin-top:12px}
.foundations-quiz__import input[type=file]{max-width:100%}
</style>
<main class="foundations-quiz" lang="<?php echo s($language); ?>" aria-labelledby="foundations-quiz-title">
    <header class="foundations-quiz__panel foundations-quiz__header">
        <h2 id="foundations-quiz-title"><?php echo s($title); ?></h2>
        <nav class="foundations-quiz__actions" aria-label="<?php echo $spanish ? 'Navegación' : 'Navigation'; ?>">
            <a href="<?php echo $guideurl->out(); ?>"><?php echo $spanish ? '← Guía de estudio' : '← Study Guide'; ?></a>
            <a href="<?php echo $languageurl->out(); ?>" lang="<?php echo $spanish ? 'en' : 'es'; ?>">
                <?php echo $spanish ? 'English' : 'Español'; ?>
            </a>
        </nav>
    </header>

    <?php if ($canimport): ?>
        <details class="foundations-quiz__panel foundations-quiz__import"<?php if (!$bank || $importerror) { echo ' open'; } ?>>
            <summary><?php echo $spanish ? 'Cargar banco de preguntas' : 'Upload Question Bank'; ?></summary>
            <?php if ($importerror): ?>
                <p class="alert alert-danger" role="alert"><?php echo s($importerror); ?></p>
            <?php endif; ?>
            <form method="post" action="<?php echo $pageurl->out(); ?>" enctype="multipart/form-data">
                <input type="hidden" name="sesskey" value="<?php echo s(sesskey()); ?>">
                <label for="foundations-quiz-bank-file"><?php echo $spanish ? 'Archivo Moodle XML' : 'Moodle XML file'; ?></label>
                <input type="file" name="quizbank" id="foundations-quiz-bank-file" accept=".xml,application/xml,text/xml" required>
                <button class="foundations-quiz__primary" type="submit"><?php
                    echo $spanish ? 'Importar preguntas' : 'Import Questions';
                ?></button>
            </form>
        </details>
    <?php endif; ?>

    <?php if (!$bank): ?>
        <p class="foundations-quiz__panel"><?php
            echo $matching ? ($spanish ? 'El banco de comparaciones está pendiente de cargar.' : 'The comparison bank has not been loaded.')
                : ($spanish ? 'El banco del quiz está pendiente de cargar.' : 'The quiz question bank has not been loaded.');
        ?></p>
    <?php else: ?>
        <section class="foundations-quiz__panel" data-quiz-setup aria-label="<?php echo $spanish ? 'Configurar quiz' : 'Set up quiz'; ?>">
            <fieldset>
                <legend><?php echo $spanish ? 'Qué quieres practicar' : 'Practice focus'; ?></legend>
                <div class="foundations-quiz__choices">
                    <button type="button" data-quiz-focus="all" aria-pressed="true"><?php
                        echo $spanish ? 'Banco completo' : 'Full bank';
                    ?></button>
                    <button type="button" data-quiz-focus="group" aria-pressed="false"><?php
                        echo $matching ? ($spanish ? 'Por tema' : 'By topic') : ($spanish ? 'Por grupo' : 'By group');
                    ?></button>
                </div>
                <label class="foundations-quiz__select" data-quiz-group-field hidden>
                    <?php echo $matching ? ($spanish ? 'Tema de Exams List' : 'Exams List topic')
                        : ($spanish ? 'Grupo de Exams List' : 'Exams List group'); ?>
                    <select data-quiz-group>
                        <?php $inpractice = false; ?>
                        <?php foreach ($bank as $index => $group): ?>
                            <?php if (!$inpractice && !empty($group['practice'])): ?>
                                <?php $inpractice = true; ?>
                                <optgroup label="<?php echo s($spanish ? 'Preguntas publicadas · Dominio y destreza' : 'Published questions · Domains and skills'); ?>">
                            <?php endif; ?>
                            <option value="<?php echo (int)$index; ?>"<?php
                                echo !empty($group['practice']) && !$group['questions'] ? ' disabled' : ''; ?>><?php
                                echo s($group['name']) . ' (' . count($group['questions']) . ')';
                            ?></option>
                        <?php endforeach; ?>
                        <?php if ($inpractice): ?></optgroup><?php endif; ?>
                        <?php if ($matching): ?>
                            <option value="all"><?php echo ($spanish ? 'Todos los temas' : 'All topics') . ' ('
                                . array_sum(array_map(static fn(array $group): int => count($group['questions']), $bank)) . ')'; ?></option>
                        <?php endif; ?>
                    </select>
                </label>
            </fieldset>
            <fieldset>
                <legend><?php echo $spanish ? 'Número de preguntas' : 'Number of questions'; ?></legend>
                <div class="foundations-quiz__choices">
                    <?php foreach ($matching ? [5, 10, 15, 20] : [10, 25, 50, 100] as $size): ?>
                        <button type="button" data-quiz-size="<?php echo $size; ?>" aria-pressed="false"><?php echo $size; ?></button>
                    <?php endforeach; ?>
                    <button type="button" data-quiz-size="max" aria-pressed="false" hidden></button>
                </div>
            </fieldset>
            <fieldset>
                <legend><?php echo $spanish ? 'Cuándo ver la corrección' : 'Answer feedback'; ?></legend>
                <div class="foundations-quiz__choices">
                    <button type="button" data-quiz-feedback-mode="end" aria-pressed="true"><?php
                        echo $spanish ? 'Al finalizar' : 'At the end';
                    ?></button>
                    <button type="button" data-quiz-feedback-mode="immediate" aria-pressed="false"><?php
                        echo $spanish ? 'Respuesta inmediata' : 'Immediate feedback';
                    ?></button>
                </div>
            </fieldset>
            <div class="foundations-quiz__availability">
                <p data-quiz-available role="status"></p>
                <button class="foundations-quiz__primary" type="button" data-quiz-start><?php
                    echo $matching ? ($spanish ? 'Iniciar práctica' : 'Start Matching') : ($spanish ? 'Iniciar quiz' : 'Start Quiz');
                ?></button>
            </div>
        </section>

        <form class="foundations-quiz__panel" data-quiz-session hidden>
            <div class="foundations-quiz__actions">
                <button type="button" data-quiz-change><?php echo $spanish ? '← Cambiar filtros' : '← Change filters'; ?></button>
            </div>
            <p data-quiz-progress aria-live="polite"></p>
            <div class="foundations-quiz__questions" data-quiz-questions lang="en"></div>
            <button class="foundations-quiz__primary" type="submit" data-quiz-finish
                data-finish-matching="<?php echo $spanish ? 'Finalizar práctica' : 'Finish Matching'; ?>"><?php
                echo $matching ? ($spanish ? 'Revisar parejas' : 'Check Matches') : ($spanish ? 'Finalizar quiz' : 'Finish Quiz');
            ?></button>
        </form>

        <section class="foundations-quiz__panel" data-quiz-results hidden aria-labelledby="foundations-quiz-results-title">
            <h3 id="foundations-quiz-results-title" tabindex="-1"><?php echo $spanish ? 'Resultado' : 'Result'; ?></h3>
            <p class="foundations-quiz__score" data-quiz-score></p>
            <p data-quiz-unanswered></p>
            <button type="button" data-quiz-repeat><?php echo $spanish ? 'Repetir con estos filtros' : 'Repeat with same filters'; ?></button>
        </section>

        <template data-quiz-card>
            <section class="foundations-quiz__question" tabindex="-1">
                <p class="foundations-quiz__topic" data-question-topic hidden></p>
                <p class="foundations-quiz__case" data-question-case hidden></p>
                <h3></h3>
                <?php if ($multipleresponse): ?>
                    <p class="foundations-quiz__instruction" data-question-instruction><?php
                        echo $spanish ? 'Selecciona todas las opciones correctas.' : 'Select all that apply.';
                    ?></p>
                <?php endif; ?>
                <fieldset></fieldset>
                <button type="button" data-quiz-check hidden disabled><?php
                    echo match ($view) {
                        'matching' => $spanish ? 'Comprobar parejas' : 'Check matches',
                        'response' => $spanish ? 'Comprobar respuestas' : 'Check answers',
                        default => $spanish ? 'Comprobar respuesta' : 'Check answer',
                    };
                ?></button>
                <p class="foundations-quiz__feedback" tabindex="-1" hidden></p>
                <div class="foundations-quiz__explanation" hidden></div>
            </section>
        </template>
        <script type="application/json" id="foundations-quiz-data"><?php
            echo json_encode(['bank' => $bank, 'copy' => $copy, 'matching' => $matching, 'multipleResponse' => $multipleresponse],
                JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE);
        ?></script>
        <script>
        (() => {
            const root = document.querySelector('.foundations-quiz');
            const {bank, copy, matching, multipleResponse} = JSON.parse(root.querySelector('#foundations-quiz-data').textContent);
            const fullBank = bank.filter(group => !group.practice).flatMap(group => group.questions);
            const setup = root.querySelector('[data-quiz-setup]');
            const session = root.querySelector('[data-quiz-session]');
            const results = root.querySelector('[data-quiz-results]');
            const groupField = root.querySelector('[data-quiz-group-field]');
            const groups = root.querySelector('[data-quiz-group]');
            const topics = [...root.querySelectorAll('[data-quiz-focus]')];
            const sizes = [...root.querySelectorAll('[data-quiz-size]')];
            const fixedSizes = sizes.filter(button => button.dataset.quizSize !== 'max').map(button => Number(button.dataset.quizSize));
            const feedbackModes = [...root.querySelectorAll('[data-quiz-feedback-mode]')];
            const start = root.querySelector('[data-quiz-start]');
            const finish = root.querySelector('[data-quiz-finish]');
            const finishLabel = finish.textContent;
            const questionList = root.querySelector('[data-quiz-questions]');
            const template = root.querySelector('[data-quiz-card]');
            const progress = root.querySelector('[data-quiz-progress]');
            let focus = 'all';
            let size = matching ? '5' : '25';
            let feedbackMode = 'end';
            let active = [];

            function selectedBank() {
                const selected = focus === 'all' ? 'all' : groups.value;
                return selected === 'all' ? fullBank : bank[Number(selected)].questions;
            }

            function sessionSize(available) {
                const limit = Math.min(available, fixedSizes.at(-1));
                const requested = size === 'max' ? limit : Math.min(limit, Number(size));
                if (matching && limit >= fixedSizes[0]) {
                    return fixedSizes.filter(quantity => quantity <= requested).at(-1);
                }
                return requested;
            }

            function updateFilters() {
                const available = selectedBank().length;
                const limit = Math.min(available, fixedSizes.at(-1));
                const selected = sessionSize(available);
                groupField.hidden = focus === 'all';
                topics.forEach(button => button.setAttribute('aria-pressed', String(button.dataset.quizFocus === focus)));
                for (const button of sizes) {
                    const dynamic = button.dataset.quizSize === 'max';
                    const value = dynamic ? limit : Number(button.dataset.quizSize);
                    if (dynamic) {
                        button.hidden = matching ? limit >= fixedSizes[0] : fixedSizes.includes(limit);
                        button.textContent = limit;
                    }
                    button.disabled = value > limit || button.hidden;
                    button.setAttribute('aria-pressed', String(!button.disabled && value === selected));
                }
                root.querySelector('[data-quiz-available]').textContent = available === 1
                    ? copy.availableOne : copy.available.replace('{count}', available);
            }

            function isAnswered(card) {
                return matching ? [...card.querySelectorAll('select')].every(select => select.value !== '')
                    : card.querySelector('input:checked') !== null;
            }

            function updateProgress() {
                const answered = [...questionList.children].filter(isAnswered).length;
                progress.textContent = copy.progress.replace('{answered}', answered).replace('{total}', active.length);
            }

            function showAnswerFeedback(card, matches, correction) {
                const feedback = card.querySelector('p.foundations-quiz__feedback');
                feedback.textContent = matches ? copy.correct : correction;
                feedback.dataset.result = matches ? 'correct' : 'incorrect';
                feedback.hidden = false;
                return feedback;
            }

            function gradeExercise(card, [, options, key, , , explanation]) {
                const answered = isAnswered(card);
                card.querySelector('fieldset').disabled = true;
                card.querySelector('[data-quiz-check]').hidden = true;

                if (!matching) {
                    const choices = [...card.querySelectorAll('input:checked')].map(input => Number(input.value));
                    const keys = multipleResponse ? key : [key];
                    const correct = choices.length === keys.length && choices.every(choice => keys.includes(choice));
                    const correction = multipleResponse ? copy.incorrectMultiple + '\n' + keys.map(i => '• ' + options[i]).join('\n')
                        : copy.incorrect.replace('{answer}', options[key]);
                    if (explanation) {
                        const detail = card.querySelector('.foundations-quiz__explanation');
                        detail.textContent = explanation;
                        detail.hidden = false;
                    }
                    return {answered, correct, feedback: showAnswerFeedback(card, correct, correction)};
                }

                let pairsCorrect = 0;
                const picks = card.querySelectorAll('select');
                const rows = card.querySelectorAll('.foundations-quiz__pair .foundations-quiz__feedback');
                for (const [position, [, answer]] of options.entries()) {
                    const matches = picks[position].value === answer;
                    pairsCorrect += Number(matches);
                    rows[position].textContent = matches ? copy.correct : copy.incorrect.replace('{answer}', answer);
                    rows[position].dataset.result = matches ? 'correct' : 'incorrect';
                    rows[position].hidden = false;
                }

                const feedback = card.querySelector('p.foundations-quiz__feedback');
                const summary = copy.matches.replace('{correct}', pairsCorrect).replace('{total}', options.length);
                feedback.textContent = key ? summary + '\n' + key : summary;
                feedback.hidden = false;
                return {answered, correct: pairsCorrect === options.length, feedback};
            }

            function shuffled(items) {
                const result = [...items];
                for (let i = result.length - 1; i > 0; i--) {
                    const j = Math.floor(Math.random() * (i + 1));
                    [result[i], result[j]] = [result[j], result[i]];
                }
                return result;
            }

            function renderPairs(container, pairs) {
                const choices = shuffled(new Set(pairs.map(([, answer]) => answer)));
                for (const [prompt] of pairs) {
                    const row = document.createElement('label');
                    const text = document.createElement('span');
                    const select = document.createElement('select');
                    const feedback = document.createElement('span');
                    row.className = 'foundations-quiz__pair';
                    text.className = 'foundations-quiz__pair-text';
                    text.textContent = prompt;
                    select.append(new Option(copy.choose, ''));
                    for (const answer of choices) {
                        select.append(new Option(answer, answer));
                    }
                    feedback.className = 'foundations-quiz__feedback';
                    feedback.hidden = true;
                    row.append(text, select, feedback);
                    container.append(row);
                }
            }

            function startQuiz() {
                const selected = selectedBank();
                active = shuffled(selected).slice(0, sessionSize(selected.length));

                questionList.replaceChildren();
                for (const [index, [prompt, options, , topic, details, explanation, questionLanguage]] of active.entries()) {
                    const card = template.content.cloneNode(true);
                    const heading = card.querySelector('h3');
                    const optionsGroup = card.querySelector('fieldset');
                    heading.id = 'foundations-quiz-question-' + index;
                    const topicLabel = card.querySelector('[data-question-topic]');
                    const caseDetails = card.querySelector('[data-question-case]');
                    const section = card.querySelector('section');
                    section.setAttribute('aria-labelledby', heading.id);
                    if (questionLanguage) {
                        section.lang = questionLanguage;
                    }
                    section.dataset.quizIndex = index;
                    heading.textContent = topic ? prompt : (index + 1) + '. ' + prompt;
                    if (topic) {
                        topicLabel.textContent = (index + 1) + '. ' + topic;
                        topicLabel.hidden = false;
                    }
                    if (details) {
                        caseDetails.id = heading.id + '-details';
                        caseDetails.textContent = details;
                        caseDetails.hidden = false;
                        optionsGroup.setAttribute('aria-describedby', caseDetails.id);
                    }
                    if (multipleResponse) {
                        const instruction = card.querySelector('[data-question-instruction]');
                        instruction.id = heading.id + '-instruction';
                        optionsGroup.setAttribute('aria-describedby', details ? caseDetails.id + ' ' + instruction.id : instruction.id);
                    }
                    optionsGroup.setAttribute('aria-labelledby', heading.id);
                    section.querySelector('[data-quiz-check]').hidden = feedbackMode !== 'immediate';
                    if (matching) {
                        renderPairs(optionsGroup, options);
                    } else {
                        for (const [position, option] of options.entries()) {
                            const label = document.createElement('label');
                            label.className = 'foundations-quiz__option';
                            const input = document.createElement('input');
                            input.type = multipleResponse ? 'checkbox' : 'radio';
                            input.name = heading.id;
                            input.value = position;
                            label.append(input, explanation ? 'ABCD'[position] + '. ' + option : option);
                            optionsGroup.append(label);
                        }
                    }
                    questionList.append(card);
                }

                setup.hidden = true;
                results.hidden = true;
                session.hidden = false;
                finish.hidden = false;
                finish.textContent = matching && feedbackMode === 'immediate' ? finish.dataset.finishMatching : finishLabel;
                updateProgress();
                questionList.querySelector('section').focus();
            }

            topics.forEach(button => button.addEventListener('click', () => {
                focus = button.dataset.quizFocus;
                updateFilters();
            }));
            sizes.forEach(button => button.addEventListener('click', () => {
                size = button.dataset.quizSize;
                updateFilters();
            }));
            feedbackModes.forEach(button => button.addEventListener('click', () => {
                feedbackMode = button.dataset.quizFeedbackMode;
                for (const choice of feedbackModes) {
                    choice.setAttribute('aria-pressed', String(choice === button));
                }
            }));
            groups.addEventListener('change', updateFilters);
            start.addEventListener('click', startQuiz);
            root.querySelector('[data-quiz-repeat]').addEventListener('click', startQuiz);
            root.querySelector('[data-quiz-change]').addEventListener('click', () => {
                session.hidden = true;
                results.hidden = true;
                setup.hidden = false;
                start.focus();
            });
            questionList.addEventListener('change', event => {
                updateProgress();
                if (feedbackMode === 'immediate') {
                    const card = event.target.closest('[data-quiz-index]');
                    card.querySelector('[data-quiz-check]').disabled = !isAnswered(card);
                }
            });
            questionList.addEventListener('click', event => {
                const check = event.target.closest('[data-quiz-check]');
                if (!check) {
                    return;
                }
                const card = check.closest('[data-quiz-index]');
                gradeExercise(card, active[Number(card.dataset.quizIndex)]).feedback.focus();
            });

            session.addEventListener('submit', event => {
                event.preventDefault();
                if (finish.hidden) {
                    return;
                }
                let score = 0;
                let unanswered = 0;
                for (const [index, card] of [...questionList.children].entries()) {
                    const {answered, correct} = gradeExercise(card, active[index]);
                    score += Number(correct);
                    unanswered += Number(!answered);
                }
                root.querySelector('[data-quiz-score]').textContent = copy.result.replace('{correct}', score)
                    .replace('{total}', active.length).replace('{percent}', Math.round(score / active.length * 100));
                root.querySelector('[data-quiz-unanswered]').textContent = copy.unanswered.replace('{count}', unanswered);
                finish.hidden = true;
                results.hidden = false;
                root.querySelector('#foundations-quiz-results-title').focus();
            });

            updateFilters();
        })();
        </script>
    <?php endif; ?>
</main>
<?php
echo $OUTPUT->footer();
