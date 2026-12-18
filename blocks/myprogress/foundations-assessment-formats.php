<?php
// This file is part of Moodle - http://moodle.org/.

defined('MOODLE_INTERNAL') || die();
require_once(__DIR__ . '/foundations-attempt-history.php');

$simulation = $view === 'simulation';
$examparams = ['area' => 'foundations', 'view' => $view, 'lang' => $language];
$examsurl = new moodle_url($route, $examparams);
$languageurl = new moodle_url($route, array_replace($examparams, ['lang' => $spanish ? 'en' : 'es']));
$libraryurl->set_anchor($examgroup['id']);

$modes = [];
foreach ($examgroup['links'] as [$label, $description, $url]) {
    $mode = $url->get_param('mode');
    if ($mode !== null) {
        $modes[$mode] = [$label, $description, $url];
    }
}
$mode = optional_param('mode', '', PARAM_ALPHA);
$selected = $modes[$mode] ?? null;
$playablemode = in_array($mode, ['linear', 'adaptive'], true);
$detailmode = $selected && !$playablemode;
$title = $detailmode ? $selected[0] : $examgroup['title'];
if ($simulation) {
    $chooser = $spanish ? 'Elige un examen para simular' : 'Choose an exam to simulate';
    $backlabel = $spanish ? '← Todas las simulaciones' : '← All Simulations';
    $emptystatus = $spanish ? 'Aún no hay simulaciones publicadas.' : 'No simulations are published yet.';
} else {
    $chooser = $spanish ? 'Elige un examen' : 'Choose an exam';
    $backlabel = $spanish ? '← Todos los exámenes' : '← All Exams';
    $emptystatus = $selected
        ? ($spanish ? 'Aún no hay exámenes publicados en esta modalidad.' : 'No exams are published for this format yet.')
        : ($spanish ? 'Aún no hay exámenes publicados.' : 'No exams are published yet.');
}
$blueprint = $simulation && $mode === 'blueprint';
$publishedexams = [];
$selectedexam = 0;
$selectedsnapshot = [];
$examplayer = '/blocks/myprogress/foundations-exam-one.php';
$playerparams = ['lang' => $language] + ($simulation ? ['simulation' => 1] : []) + ($mode === 'adaptive' ? ['mode' => 'adaptive'] : []);
if (!$detailmode && is_readable(__DIR__ . '/foundations-question-drafts.php')) {
    require_once(__DIR__ . '/foundations-question-drafts.php');
    $directory = $CFG->dataroot . '/foundations-question-drafts';
    $publishedexams = block_myprogress_foundations_exam_numbers($directory, true);
    $requestedexam = optional_param('exam', 0, PARAM_INT);
    if (in_array($requestedexam, $publishedexams, true)) {
        if ($playablemode) {
            redirect(new moodle_url($examplayer, $playerparams + ['exam' => $requestedexam]));
        }
        $selectedexam = $requestedexam;
    } else {
        $selectedexam = $publishedexams[0] ?? 0;
    }
    if ($selectedexam) {
        $selectedsnapshot = json_decode((string)file_get_contents("$directory/exam-$selectedexam.json"), true) ?? [];
        $languageurl->param('exam', $selectedexam);
        $examparams['exam'] = $selectedexam;
    }
}
$clinicalcases = [];
$clinicalavailable = !$simulation && $mode === 'clinical'
    && is_readable(__DIR__ . '/foundations-clinical-lib.php');
if ($clinicalavailable) {
    require_once(__DIR__ . '/foundations-clinical-lib.php');
    $clinicalcases = block_myprogress_foundations_published_cases($CFG->dataroot . '/foundations-question-drafts');
}
$guidelineurl = new moodle_url("/study-guide/guidelines/foundations{$suffix}.html");
if ($detailmode) {
    $examparams['mode'] = $mode;
    $languageurl->param('mode', $mode);
}

$PAGE->set_url(new moodle_url($route, $examparams));
$PAGE->set_context(context_system::instance());
$PAGE->set_pagelayout('standard');
$PAGE->set_title($title);
$PAGE->set_heading($title);
echo $OUTPUT->header();
?>
<style>
.foundations-exams{max-width:900px;margin:0 auto;padding:24px 0;color:#132e46}
.foundations-exams__nav{display:flex;flex-wrap:wrap;justify-content:space-between;gap:12px;margin-bottom:14px}
.foundations-exams__nav a{padding:6px 12px;border:1px solid #b9ccdd;border-radius:7px;background:#fff;font-weight:600}
.foundations-exams__nav a[hreflang]{margin-inline-start:auto;border-radius:999px;border-color:#f47f2a;color:#93410b}
.foundations-exams__panel{padding:18px;border:1px solid #c5d6e6;border-radius:12px;background:#fff;box-shadow:0 3px 14px #132e460d}
.foundations-exams__panel h2{font-size:1.35rem;margin:0 0 12px}
.foundations-exams__panel p{margin:0}
.foundations-exams__panel .foundations-exams__empty{margin-top:10px;color:#48637a;font-size:.9rem}
.foundations-exams__picker{display:grid;gap:8px;margin:12px 0;padding:0;list-style:none}
.foundations-exams__picker li{display:flex;align-items:center;flex-wrap:wrap;gap:8px}
.foundations-exams__exam-details{min-width:7rem}
.foundations-exams__picker a{border:1px solid #b9ccdd;border-radius:7px;padding:6px 12px;font-weight:700}
.foundations-exams__picker a[aria-current]{background:#087d75;border-color:#087d75;color:#fff}
.foundations-exams__reference{margin-top:12px;padding:10px 12px;border:1px solid #c5d6e6;border-radius:8px}
.foundations-exams__reference summary{cursor:pointer;font-weight:700}
.foundations-exams__table{overflow-x:auto;margin-top:10px}
.foundations-exams__table table{width:100%;border-collapse:collapse}
.foundations-exams__table th,.foundations-exams__table td{padding:6px 9px;border-bottom:1px solid #d9e3eb;text-align:start}
.foundations-exams__history{margin-top:20px}
.foundations-exams__formats{display:grid;gap:10px;margin:0;padding:0;list-style:none}
.foundations-exams__formats li{display:flex;min-width:0}
.foundations-exams__card{display:block;width:100%;padding:12px 14px;border:1px solid #c5d6e6;border-top:3px solid #2463cf;border-radius:8px;background:#f5f8fa;color:inherit}
.foundations-exams--simulation .foundations-exams__card{border-top-color:#df691c}
.foundations-exams__card--adaptive{background:#edf8f5;border-top-color:#087d75}
.foundations-exams__card:hover{background:#eaf2fc;color:#123d77;text-decoration:none}
.foundations-exams__source{display:inline-block;margin-top:8px}
.foundations-exams__card--adaptive:hover{background:#e0f3ed;color:#075d56}
.foundations-exams__card h3{display:flex;justify-content:space-between;gap:10px;font-size:1rem;margin:0 0 6px}
.foundations-exams a:focus-visible{outline:2px solid #185cca;outline-offset:3px}
@media(min-width:700px){.foundations-exams__formats{grid-template-columns:repeat(3,minmax(0,1fr))}}
</style>
<section class="foundations-exams<?php echo $simulation ? ' foundations-exams--simulation' : ''; ?>"
         lang="<?php echo s($language); ?>" aria-labelledby="foundations-exams-title">
    <nav class="foundations-exams__nav" aria-label="<?php echo $spanish ? 'Navegación' : 'Navigation'; ?>">
        <?php if ($detailmode): ?>
            <a href="<?php echo $examsurl->out(); ?>"><?php echo s($backlabel); ?></a>
        <?php endif; ?>
        <a href="<?php echo $libraryurl->out(); ?>"><?php echo $spanish ? '← Guía de estudio' : '← Study Guide'; ?></a>
        <a href="<?php echo $languageurl->out(); ?>" hreflang="<?php echo $spanish ? 'en' : 'es'; ?>"
           lang="<?php echo $spanish ? 'en' : 'es'; ?>"><?php echo $spanish ? 'English' : 'Español'; ?></a>
    </nav>
    <div class="foundations-exams__panel">
        <h2 id="foundations-exams-title"><?php
            echo s($detailmode ? $title : $chooser); ?></h2>
        <?php if ($detailmode): ?>
            <p><?php echo s($selected[1]); ?></p>
            <?php if ($blueprint): ?>
                <a class="foundations-exams__source" href="<?php echo $guidelineurl->out(); ?>"><?php
                    echo $spanish ? 'Consultar los dominios de Foundations' : 'View the Foundations exam domains'; ?></a>
            <?php endif; ?>
        <?php else: ?>
            <?php if ($publishedexams): ?>
                <ul class="foundations-exams__picker" aria-label="<?php echo $spanish ? 'Exámenes publicados' : 'Published exams'; ?>">
                    <?php foreach ($publishedexams as $number): ?>
                        <?php $examlabel = $spanish ? "Examen $number" : "Exam $number"; ?>
                        <li>
                            <a class="foundations-exams__exam-details" href="<?php
                                echo (new moodle_url($examsurl, ['exam' => $number]))->out(); ?>"<?php
                                echo $number === $selectedexam ? ' aria-current="page"' : ''; ?>><?php echo s($examlabel); ?></a>
                            <?php foreach (['linear', 'adaptive'] as $id): ?>
                                <?php
                                if (!isset($modes[$id])) {
                                    continue;
                                }
                                [$label, $description] = $modes[$id];
                                $params = ['lang' => $language, 'exam' => $number]
                                    + ($simulation ? ['simulation' => 1] : [])
                                    + ($id === 'adaptive' ? ['mode' => 'adaptive'] : []);
                                ?>
                                <a href="<?php echo (new moodle_url($examplayer, $params))->out(); ?>"
                                   aria-label="<?php echo s("$examlabel · $label"); ?>"
                                   title="<?php echo s($description); ?>"><?php echo s($label); ?></a>
                            <?php endforeach; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <ul class="foundations-exams__formats">
                <?php foreach ($modes as $id => [$label, $description, $url]): ?>
                    <?php if (in_array($id, ['linear', 'adaptive'], true)) {
                        continue;
                    } ?>
                    <li>
                        <a class="foundations-exams__card<?php echo $id === 'adaptive' ? ' foundations-exams__card--adaptive' : ''; ?>"
                           href="<?php echo $url->out(); ?>">
                            <h3><?php echo s($label); ?> <span aria-hidden="true">›</span></h3>
                            <p><?php echo s($description); ?></p>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <?php if (!$simulation && $mode === 'clinical'): ?>
            <?php if ($clinicalavailable && has_capability('moodle/site:config', context_system::instance())): ?>
                <p class="foundations-exams__empty"><a href="<?php echo (new moodle_url(
                    '/blocks/myprogress/admin-foundations-question-bank.php', ['panel' => 'clinical', 'lang' => $language]
                ))->out(); ?>"><?php echo $spanish ? 'Preparar casos y preguntas' : 'Prepare cases and questions'; ?></a></p>
            <?php endif; ?>
            <?php if (!$clinicalcases): ?>
                <p class="foundations-exams__empty"><?php echo $spanish ? 'Aún no hay casos clínicos publicados.'
                    : 'No clinical cases are published yet.'; ?></p>
            <?php else: ?>
                <ul class="foundations-exams__formats mt-3">
                    <?php foreach ($clinicalcases as $caseid => $case): ?>
                        <li><a class="foundations-exams__card" href="<?php echo (new moodle_url(
                            '/blocks/myprogress/foundations-exam-one.php', ['case' => $caseid, 'lang' => $language]
                        ))->out(); ?>">
                            <h3><?php echo s($case['title'][$language]); ?> <span aria-hidden="true">›</span></h3>
                            <p><?php echo count($case['questions']) . ($spanish ? ' preguntas' : ' questions'); ?></p>
                        </a></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        <?php elseif ($selectedsnapshot): ?>
            <?php require(__DIR__ . '/foundations-exam-profile.php'); ?>
        <?php elseif (!$publishedexams && !$blueprint): ?>
            <p class="foundations-exams__empty"><?php echo s($emptystatus); ?></p>
        <?php endif; ?>
        <?php if (!$detailmode): ?>
            <?php require(__DIR__ . '/foundations-exam-history.php'); ?>
        <?php endif; ?>
    </div>
</section>
<?php
echo $OUTPUT->footer();
