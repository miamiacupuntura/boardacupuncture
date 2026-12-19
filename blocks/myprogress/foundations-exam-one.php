<?php
// This file is part of Moodle - http://moodle.org/.

require_once(__DIR__ . '/../../config.php');
require_login();
require_once(__DIR__ . '/foundations-question-drafts.php');
require_once(__DIR__ . '/foundations-attempt-history.php');

$spanish = preg_match('/^es(?:[_-]|$)/i', optional_param('lang', current_language(), PARAM_ALPHANUMEXT)) === 1;
$copy = static fn(string $en, string $es): string => $spanish ? $es : $en;
$lang = $spanish ? 'es' : 'en';
$mockid = optional_param('mock', '', PARAM_ALPHANUM);
if ($mockid !== '' && !preg_match('/\A[a-f0-9]{24}\z/', $mockid)) {
    throw new invalid_parameter_exception('Invalid Mock attempt.');
}
$mock = $mockid !== '';
$caseid = optional_param('case', '', PARAM_ALPHANUMEXT);
if ($caseid !== '' && !preg_match('/\A[a-z0-9-]{1,60}\z/', $caseid)) {
    throw new invalid_parameter_exception('Invalid clinical case.');
}
$clinical = !$mock && $caseid !== '';
$namedcode = optional_param('named', '', PARAM_ALPHANUMEXT);
if ($namedcode !== '' && !preg_match('/\Aexam-[a-f0-9]{24}\z/', $namedcode)) {
    throw new invalid_parameter_exception('Invalid named exam.');
}
$named = !$mock && !$clinical && $namedcode !== '';
$adaptive = !$mock && !$clinical && !$named && optional_param('mode', '', PARAM_ALPHA) === 'adaptive';
$simulation = !$mock && !$clinical && !$named && optional_param('simulation', false, PARAM_BOOL);
$modekey = $simulation ? ($adaptive ? 'adaptive-simulation' : 'linear-simulation') : 'adaptive-exam';
$examnumber = max(1, optional_param('exam', 1, PARAM_INT));
$examparams = $examnumber === 1 ? [] : ['exam' => $examnumber];
$formatparams = ($adaptive ? ['mode' => 'adaptive'] : []) + ($simulation ? ['simulation' => 1] : []);
$url = new moodle_url('/blocks/myprogress/foundations-exam-one.php', ['lang' => $lang] + match (true) {
    $mock => ['mock' => $mockid],
    $clinical => ['case' => $caseid],
    $named => ['named' => $namedcode],
    default => $examparams + $formatparams,
});
$backurl = new moodle_url('/blocks/myprogress/study-guide.php', $mock ? [
    'area' => 'foundations', 'view' => 'mock', 'lang' => $lang,
] : ['area' => 'foundations', 'view' => $clinical ? 'quiz' : ($simulation ? 'simulation' : 'exams'), 'lang' => $lang]
    + ($clinical || $named ? [] : ['exam' => $examnumber]), $clinical ? 'foundations-clinical-cases' : ($named ? 'foundations-named-classics' : null));
if ($mock) {
    $snapshot = $SESSION->foundations_mock_runs[$mockid] ?? [];
} else {
    $filename = $clinical || $named ? 'case-' . ($clinical ? $caseid : $namedcode) . '.json' : "exam-$examnumber.json";
    $path = $CFG->dataroot . '/foundations-question-drafts/' . $filename;
    $snapshot = is_file($path) ? json_decode((string)file_get_contents($path), true) : [];
    if (($clinical || $named) && (!isset($snapshot['published'])
            || ($snapshot['destination'] ?? 'clinical') !== ($named ? 'exams' : 'clinical'))) {
        $snapshot = [];
    }
}
$questions = $snapshot['questions'] ?? [];
$total = count($questions);
$title = match (true) {
    $mock => $copy('Foundations Mock Exam', 'Examen de práctica de Foundations'),
    $clinical => $snapshot['title'][$lang] ?? $copy('Clinical Cases exam', 'Examen de casos clínicos'),
    $named => $snapshot['title'][$lang] ?? $copy('Foundations exam', 'Examen de Foundations'),
    $simulation && $adaptive => $copy("Exam $examnumber · Adaptive simulation", "Examen $examnumber · Simulación adaptativa"),
    $simulation => $copy("Exam $examnumber · Linear simulation", "Examen $examnumber · Simulación lineal"),
    $adaptive => $copy("Exam $examnumber · Adaptive exam", "Examen $examnumber · Examen adaptativo"),
    default => $copy("Foundations Exam $examnumber", "Examen $examnumber de Foundations"),
};
$attempt = match (true) {
    $mock => $snapshot['attempt'] ?? null,
    $clinical => $SESSION->foundations_clinical_attempts[$caseid] ?? null,
    $named => $SESSION->foundations_named_attempts[$namedcode] ?? null,
    $simulation || $adaptive => $SESSION->foundations_format_attempts[$modekey][$examnumber] ?? null,
    $examnumber === 1 => $SESSION->foundations_exam_one ?? null,
    default => $SESSION->foundations_exam_attempts[$examnumber] ?? null,
};
$initialattempt = ['index' => 0, 'answers' => []] + ($adaptive ? ['order' => [0]] : []);
$attempt ??= $initialattempt;
$questionindex = $adaptive ? ($attempt['order'][$attempt['index']] ?? -1) : $attempt['index'];
$submitted = $_SERVER['REQUEST_METHOD'] === 'POST' && $total > 0;
$progressed = false;

if ($submitted) {
    require_sesskey();
    $action = required_param('action', PARAM_ALPHA);
    $index = required_param('index', PARAM_INT);
    if ($action === 'restart' && $attempt['index'] >= $total) {
        $attempt = $initialattempt;
    } elseif ($index === $attempt['index'] && isset($questions[$questionindex])) {
        $advance = false;
        if ($action === 'answer' && !isset($attempt['answers'][$index])) {
            $answer = required_param('answer', PARAM_ALPHA);
            if (!in_array($answer, ['A', 'B', 'C', 'D'], true)) {
                throw new invalid_parameter_exception('Invalid answer choice.');
            }
            $attempt['answers'][$index] = $answer;
            $advance = $simulation;
            $progressed = true;
        } elseif ($action === 'next' && isset($attempt['answers'][$index])) {
            $advance = true;
        }
        if ($advance) {
            $attempt['index']++;
            $progressed = true;
            if ($adaptive && $attempt['index'] < $total) {
                $correct = $questions[$questionindex]['correctLabel'] === $attempt['answers'][$index];
                $attempt['order'][] = block_myprogress_foundations_adaptive_next($questions, $attempt['order'], $correct);
            }
        }
    }
}
if ($total > 0 && !$mock && !isset($attempt['historykey']) && ($attempt['index'] < $total || $progressed)) {
    $attempt['historykey'] = bin2hex(random_bytes(12));
    $attempt['started'] = time();
}
if (!$mock && $progressed) {
    $now = time();
    block_myprogress_foundations_record_history((int)$USER->id, [
        'attemptkey' => $attempt['historykey'],
        'track' => $simulation ? 'simulation' : 'exams',
        'mode' => $clinical ? 'clinical' : ($named ? 'named' : ($adaptive ? 'adaptive' : 'linear')),
        'examnumber' => $clinical || $named ? 0 : $examnumber,
        'casecode' => $clinical ? $caseid : ($named ? $namedcode : null),
        'score' => block_myprogress_foundations_attempt_score($attempt, $questions),
        'answered' => count($attempt['answers']),
        'total' => $total,
        'timestarted' => $attempt['started'],
        'lastactivity' => $now,
        'timecompleted' => $attempt['index'] >= $total ? $now : 0,
    ]);
}
if ($total > 0 && (!$mock || $submitted)) {
    if ($mock) {
        $SESSION->foundations_mock_runs[$mockid]['attempt'] = $attempt;
    } elseif ($clinical) {
        $SESSION->foundations_clinical_attempts[$caseid] = $attempt;
    } elseif ($named) {
        $SESSION->foundations_named_attempts[$namedcode] = $attempt;
    } elseif ($simulation || $adaptive) {
        $SESSION->foundations_format_attempts[$modekey][$examnumber] = $attempt;
    } elseif ($examnumber === 1) {
        $SESSION->foundations_exam_one = $attempt;
    } else {
        $SESSION->foundations_exam_attempts[$examnumber] = $attempt;
    }
    if ($submitted) {
        redirect($url);
    }
}
$index = $attempt['index'];
$question = $questions[$questionindex] ?? null;
$answer = $attempt['answers'][$index] ?? null;
$history = ($clinical ? ($snapshot['history'][$lang] ?? null) : null) ?? ($question['caseContext']['history'][$lang] ?? '');

$PAGE->set_url($url);
$PAGE->set_context(context_system::instance());
$PAGE->set_pagelayout('standard');
$PAGE->set_title($title);
$PAGE->set_heading($title);
echo $OUTPUT->header();
?>
<main class="container py-4" lang="<?php echo s($lang); ?>" style="max-width:820px">
    <nav class="d-flex justify-content-between mb-3">
        <a href="<?php echo $backurl->out(); ?>"><?php echo s($mock
            ? $copy('← Back to Mock categories', '← Volver a las categorías de práctica')
            : ($clinical ? $copy('← Back to Clinical Cases', '← Volver a casos clínicos')
            : ($simulation ? $copy('← Back to Simulations', '← Volver a Simulaciones') : $copy('← Back to Exams', '← Volver a Exámenes')))); ?></a>
        <a href="<?php echo (new moodle_url($url, ['lang' => $spanish ? 'en' : 'es']))->out(); ?>"><?php
            echo $spanish ? 'English' : 'Español'; ?></a>
    </nav>
    <?php if (!$total): ?>
        <p><?php echo s(match (true) {
            $mock => $copy('This practice session is no longer available. Choose a category to start another.',
                'Esta sesión de práctica ya no está disponible. Elige una categoría para iniciar otra.'),
            $clinical => $copy('This clinical case has not been published yet.', 'Este caso clínico aún no se ha publicado.'),
            $named => $copy('This exam has not been published yet.', 'Este examen aún no se ha publicado.'),
            default => $copy("Exam $examnumber has not been published yet.", "El Examen $examnumber aún no se ha publicado."),
        }); ?></p>
    <?php else: ?>
        <section class="card card-body">
            <form method="post" action="<?php echo $url->out(); ?>">
                <input type="hidden" name="sesskey" value="<?php echo s(sesskey()); ?>">
                <input type="hidden" name="index" value="<?php echo $index; ?>">
                <?php if (!$question): ?>
                    <?php $score = block_myprogress_foundations_attempt_score($attempt, $questions); ?>
                    <h2><?php echo s($copy('Exam complete', 'Examen terminado')); ?></h2>
                    <p><?php echo s($copy('Score', 'Puntuación')); ?> · <?php echo "$score / $total"; ?></p>
                    <button class="btn btn-primary" type="submit" name="action" value="restart"><?php
                        echo s($copy('Start a new attempt', 'Iniciar un nuevo intento')); ?></button>
                <?php else: ?>
                    <h2><?php echo s($copy('Question', 'Pregunta')); ?> <?php echo ($index + 1) . " / $total"; ?></h2>
                    <?php if ($history !== ''): ?>
                        <section class="alert alert-info mb-3" aria-labelledby="foundations-case-history">
                            <h3 class="h5" id="foundations-case-history"><?php echo s($copy('Case history', 'Historia clínica')); ?></h3>
                            <p class="mb-0"><?php echo nl2br(s($history)); ?></p>
                        </section>
                    <?php endif; ?>
                    <fieldset>
                        <legend class="h5"><?php echo nl2br(s($question[$lang]['prompt'])); ?></legend>
                        <?php foreach ($question[$lang]['options'] as $letter => $option): ?>
                            <label class="d-block mb-2">
                                <input type="radio" name="answer" value="<?php echo s($letter); ?>" required
                                    <?php echo $answer !== null ? ' disabled' : ''; ?><?php echo $answer === $letter ? ' checked' : ''; ?>>
                                <?php echo s($letter . '. ' . $option); ?>
                            </label>
                        <?php endforeach; ?>
                    </fieldset>
                    <?php if (!$simulation && $answer !== null): ?>
                        <div class="alert alert-info">
                            <p><strong><?php echo s($answer === $question['correctLabel'] ? $copy('Correct', 'Correcta')
                                : $copy('Incorrect', 'Incorrecta')); ?> · <?php echo s($copy('Answer', 'Respuesta')); ?>
                                <?php echo s($question['correctLabel']); ?></strong></p>
                            <?php echo nl2br(s(block_myprogress_foundations_export_locale(
                                $question[$lang], $question['correctLabel'], $spanish
                            )['explanation'])); ?>
                        </div>
                    <?php endif; ?>
                    <button class="btn btn-primary" type="submit" name="action" value="<?php echo $answer === null ? 'answer' : 'next'; ?>">
                        <?php echo s($simulation ? ($index + 1 === $total ? $copy('Finish simulation', 'Finalizar simulación')
                            : $copy('Save and continue', 'Guardar y continuar'))
                            : ($answer === null ? $copy('Check answer', 'Comprobar respuesta') : $copy('Continue', 'Continuar'))); ?>
                    </button>
                <?php endif; ?>
            </form>
            <?php if ($simulation && $index >= $total): ?>
                <details class="mt-3">
                    <summary><?php echo s($copy('Review answers and feedback', 'Revisar respuestas y explicaciones')); ?></summary>
                    <?php foreach ($attempt['answers'] as $number => $choice): ?>
                        <?php
                        $reviewed = $questions[$adaptive ? $attempt['order'][$number] : $number];
                        $correct = $reviewed['correctLabel'];
                        $feedback = block_myprogress_foundations_export_locale($reviewed[$lang], $correct, $spanish);
                        ?>
                        <details class="mt-2">
                            <summary><?php echo s($copy('Question', 'Pregunta') . ' ' . ($number + 1) . ' · '
                                . ($choice === $correct ? $copy('Correct', 'Correcta') : $copy('Incorrect', 'Incorrecta'))); ?></summary>
                            <?php if (!empty($reviewed['caseContext']['history'][$lang])): ?>
                                <p><?php echo nl2br(s($reviewed['caseContext']['history'][$lang])); ?></p>
                            <?php endif; ?>
                            <p><?php echo nl2br(s($feedback['prompt'])); ?></p>
                            <p><?php echo s($copy('Your answer', 'Tu respuesta') . ' · ' . $choice . '. ' . $reviewed[$lang]['options'][$choice]); ?></p>
                            <p><?php echo s($copy('Correct answer', 'Respuesta correcta') . ' · ' . $correct . '. ' . $reviewed[$lang]['options'][$correct]); ?></p>
                            <p><?php echo nl2br(s($feedback['explanation'])); ?></p>
                        </details>
                    <?php endforeach; ?>
                </details>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</main>
<?php
echo $OUTPUT->footer();
