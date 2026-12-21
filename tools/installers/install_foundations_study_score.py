"""Install Foundations My Study Score and enable detailed scoring."""
import argparse
from contextlib import ExitStack
import os
from pathlib import Path
import re
import shutil
import subprocess
import tempfile


EDITS = {'blocks/myprogress/foundations-exam-one.php': [("require_once(__DIR__ . '/foundations-attempt-history.php');",
                                                 "require_once(__DIR__ . '/foundations-attempt-history.php');\n"
                                                 "require_once(__DIR__ . '/foundations-study-score-lib.php');"),
                                                ('    block_myprogress_foundations_record_history((int)$USER->id, '
                                                 '[',
                                                 "    $finished = $attempt['index'] >= $total;\n"
                                                 '    $details = $finished ? '
                                                 'block_myprogress_foundations_study_details($attempt, '
                                                 '$questions) : [];\n'
                                                 '    $progress = ['),
                                                ("        'timecompleted' => $attempt['index'] >= $total ? $now : "
                                                 '0,\n'
                                                 '    ]);',
                                                 "        'timecompleted' => $finished ? $now : 0,\n"
                                                 '    ];\n'
                                                 '    if ($details) {\n'
                                                 "        $progress['studydetails'] = json_encode($details, "
                                                 'JSON_THROW_ON_ERROR);\n'
                                                 '    }\n'
                                                 '    block_myprogress_foundations_record_history((int)$USER->id, '
                                                 '$progress);')],
 'blocks/myprogress/cli/install_foundations_attempt_history.php': [('        $dbman->create_table($table);\n    }',
                                                                    '        $dbman->create_table($table);\n'
                                                                    '    }\n'
                                                                    '    $details = new '
                                                                    "xmldb_field('studydetails', "
                                                                    'XMLDB_TYPE_TEXT);\n'
                                                                    '    if (!$dbman->field_exists($table, '
                                                                    '$details)) {\n'
                                                                    '        $dbman->add_field($table, '
                                                                    '$details);\n'
                                                                    '    }')],
 'blocks/menu/dashboard-study-actions.php': [("        $urls['tools'] = new moodle_url($guidepath, $guideparams + "
                                              "['view' => 'zangfutips']);",
                                              "        $urls['score'] = new "
                                              "moodle_url('/blocks/myprogress/foundations-study-score.php', "
                                              '$languageparams);\n'
                                              "        $urls['tools'] = new moodle_url($guidepath, $guideparams + "
                                              "['view' => 'zangfutips']);")],
 'blocks/menu/live-dashboard-study-actions.js': [("for (const key of ['practice', 'quiz', 'exams', 'mock', "
                                                  "'simulation', 'audio']) {",
                                                  "for (const key of ['practice', 'quiz', 'exams', 'mock', "
                                                  "'simulation', 'audio', 'score']) {"),
                                                 ("const usesGuide = area === 'foundations' && ['quiz', 'mock', "
                                                  "'exams', 'simulation', 'audio'].includes(key);",
                                                  "const usesGuide = area === 'foundations' && ['quiz', 'mock', "
                                                  "'exams', 'simulation', 'audio', 'score'].includes(key);")],
 'blocks/menu/live-dashboard-study-actions.php': []}

FILES = {
    'blocks/myprogress/foundations-study-score-lib.php': r'''<?php
// Personal study metrics for the Foundations board.

defined('MOODLE_INTERNAL') || die();

/** Record only question identities, their domains and whether the answer was correct. */
function block_myprogress_foundations_study_details(array $attempt, array $questions): array {
    $details = [];
    $domains = block_myprogress_foundations_exam_quotas();
    foreach ($attempt['answers'] as $index => $answer) {
        $question = $questions[$attempt['order'][$index] ?? $index] ?? null;
        $domain = $question['domain'] ?? '';
        if (!isset($domains[$domain], $question['questionId'], $question['correctLabel'])) {
            continue;
        }
        // Prefer an existing Quiz origin or fingerprint so copies and both languages count as the same question.
        $identities = array_keys(block_myprogress_foundations_question_identities($question));
        $key = 'id:' . ($question['copiedFromQuestionId'] ?? $question['questionId']);
        foreach (['quizSourceId:', 'quizFingerprint:'] as $prefix) {
            $origins = array_values(array_filter($identities, static fn(string $id): bool => str_starts_with($id, $prefix)));
            if ($origins) {
                $key = $origins[0];
                break;
            }
        }
        $details[$key] ??= [$domain, $answer === $question['correctLabel']];
    }
    return $details;
}

/** Summarize completed reports in chronological order. */
function block_myprogress_foundations_study_metrics(array $reports): array {
    $blank = ['questions' => 0, 'answers' => 0, 'correct' => 0, 'repeats' => 0, 'repeatcorrect' => 0,
        'repeatedquestions' => 0, 'consistent' => 0];
    $domains = array_fill_keys(array_keys(block_myprogress_foundations_exam_quotas()), $blank);
    $seen = [];
    foreach ($reports as $details) {
        foreach ($details as $id => $result) {
            if (!is_array($result) || count($result) !== 2) {
                continue;
            }
            [$domain, $correct] = array_values($result);
            if (!is_string($domain) || !isset($domains[$domain]) || !is_bool($correct)) {
                continue;
            }
            if (isset($seen[$id])) {
                $domain = $seen[$id]['domain'];
                $domains[$domain]['repeats']++;
                $domains[$domain]['repeatcorrect'] += (int)$correct;
                $seen[$id]['repeated'] = true;
                $seen[$id]['consistent'] = $seen[$id]['consistent'] && $correct;
            } else {
                $domains[$domain]['questions']++;
                $seen[$id] = ['domain' => $domain, 'repeated' => false, 'consistent' => $correct];
            }
            $domains[$domain]['answers']++;
            $domains[$domain]['correct'] += (int)$correct;
        }
    }
    foreach ($seen as $question) {
        if ($question['repeated']) {
            $domains[$question['domain']]['repeatedquestions']++;
            $domains[$question['domain']]['consistent'] += (int)$question['consistent'];
        }
    }
    $all = [];
    foreach ($blank as $stat => $value) {
        $all[$stat] = array_sum(array_column($domains, $stat));
    }
    return [$all, $domains];
}
''',
    'blocks/myprogress/foundations-study-score.php': r'''<?php
// My Study Score for the signed-in Foundations student.

require_once(__DIR__ . '/../../config.php');
require_login();
require_once(__DIR__ . '/foundations-question-drafts.php');
require_once(__DIR__ . '/foundations-study-score-lib.php');

$spanish = preg_match('/^es(?:[_-]|$)/i', optional_param('lang', current_language(), PARAM_ALPHANUMEXT)) === 1;
$language = $spanish ? 'es' : 'en';
$t = static fn(string $en, string $es): string => $spanish ? $es : $en;
$title = $t('My Study Score · Foundations', 'Mi puntuación de estudio · Foundations');
$route = '/blocks/myprogress/foundations-study-score.php';
$PAGE->set_url(new moodle_url($route, ['lang' => $language]));
$PAGE->set_context(context_system::instance());
$PAGE->set_pagelayout('standard');
$PAGE->set_title($title);
$PAGE->set_heading($title);

$domains = [
    'assessment' => $t('Patient Assessment Methods', 'Métodos de evaluación del paciente'),
    'differentiation' => $t('Pathomechanisms and Pattern Differentiation', 'Patomecanismos y diferenciación de patrones'),
    'planning' => $t('Treatment Planning', 'Planificación del tratamiento'),
];
$weights = block_myprogress_foundations_exam_quotas();
$table = 'block_myprogress_fom_attempt';
$dbman = $DB->get_manager();
$attempts = $reports = [];
if ($dbman->table_exists(new xmldb_table($table))) {
    $params = ['userid' => (int)$USER->id, 'exams' => 'exams', 'simulation' => 'simulation'];
    $completed = 'userid = :userid AND timecompleted > 0 AND (track = :exams OR track = :simulation)';
    $attempts = $DB->get_records_select($table, $completed, $params, 'timecompleted DESC, id DESC',
        'id, track, score, total', 0, 50);
    if ($dbman->field_exists(new xmldb_table($table), new xmldb_field('studydetails'))) {
        $saved = $DB->get_records_select($table, $completed . ' AND studydetails IS NOT NULL',
            $params, 'timecompleted DESC, id DESC', 'id, studydetails', 0, 50);
        foreach (array_reverse($saved) as $row) {
            $details = json_decode($row->studydetails, true);
            if (is_array($details) && $details) {
                $reports[] = $details;
            }
        }
    }
}
[$overall, $rows] = block_myprogress_foundations_study_metrics($reports);
$percent = static fn(int $n, int $total): string => $total > 0 ? round(100 * $n / $total, 1) . '%' : '—';
$coverage = count(array_filter($rows, static fn(array $row): bool => $row['questions'] > 0));
$metrics = [
    [$t('Accuracy', 'Precisión'), $percent($overall['correct'], $overall['answers']),
        $t('Correct answers among questions answered.', 'Respuestas correctas entre las preguntas contestadas.')],
    [$t('Coverage', 'Cobertura'), "$coverage/" . count($domains),
        $t('Domains represented in your detailed reports.', 'Dominios presentes en tus informes detallados.')],
    [$t('Retention', 'Retención'), $percent($overall['repeatcorrect'], $overall['repeats']),
        $t('Correct answers on later attempts at the same question.', 'Respuestas correctas al volver a contestar la misma pregunta.')],
    [$t('Consistency', 'Consistencia'), $percent($overall['consistent'], $overall['repeatedquestions']),
        $t('Repeated questions you answered correctly every time.', 'Preguntas repetidas que siempre contestaste correctamente.')],
];
$overallscore = $percent(array_sum(array_column($attempts, 'score')), array_sum(array_column($attempts, 'total')));
$focus = null;
foreach ($rows as $key => $row) {
    if ($row['answers'] && ($focus === null || $row['correct'] / $row['answers'] < $rows[$focus]['correct'] / $rows[$focus]['answers'])) {
        $focus = $key;
    }
}
$dashboard = new moodle_url('/my/', ['level' => 'board', 'lang' => $language], 'board-level-foundations');
$alternate = new moodle_url($route, ['lang' => $spanish ? 'en' : 'es']);
$historypath = is_readable(__DIR__ . '/../menu/foundations-board-history.php')
    ? '/blocks/menu/foundations-board-history.php' : null;
$resource = static fn(string $view, string $anchor = ''): moodle_url =>
    new moodle_url('/blocks/myprogress/study-guide.php', ['area' => 'foundations', 'view' => $view, 'lang' => $language], $anchor);
$focusanchors = ['assessment' => 'foundations-domain-I', 'differentiation' => 'foundations-domain-II', 'planning' => 'foundations-domain-III'];
$recommendation = $focus === null
    ? $t('Complete a Foundations exam or simulation to see which domain to review first.',
        'Completa un examen o una simulación de Foundations para saber qué dominio repasar primero.')
    : $t('Review the domain with your lowest accuracy', 'Repasa el dominio con menor precisión') . ' · ' . $domains[$focus];
echo $OUTPUT->header();
?>
<style>
.foundations-score{max-width:1180px;margin:1.5rem auto;color:#12314a}
.foundations-score__hero,.foundations-score__panel{border-radius:14px;padding:clamp(1rem,3vw,1.6rem);margin:0 0 1rem;background:#fff}
.foundations-score__hero{background:linear-gradient(115deg,#fff6ec,#f4f8fb);border:1px solid #eac7a9;border-top:5px solid #e16922}
.foundations-score__hero h2,.foundations-score__panel h3{font-size:clamp(1.3rem,3vw,2rem);margin:0 0 .55rem;color:#12314a}
.foundations-score__hero p,.foundations-score__description{margin:0 0 .7rem;color:#405d73}
.foundations-score__nav{display:flex;flex-wrap:wrap;gap:.5rem;margin:0 0 1rem}
.foundations-score__nav [hidden]{display:none}
.foundations-score__nav a,.foundations-score__nav button{display:inline-block;border:1px solid #aac5d2;background:white;color:#075e56;border-radius:8px;padding:.55rem .8rem;font-weight:650}
.foundations-score__panel{border:1px solid #dce7eb;box-shadow:0 5px 22px #142b3810}
.foundations-score__cards{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:.75rem;margin:.85rem 0}
.foundations-score__card{border:1px solid #d1dfe6;border-radius:9px;padding:.7rem}
.foundations-score__card h4{font-size:1rem;margin:0}
.foundations-score__card strong{display:block;font-size:1.4rem;margin:.25rem 0}
.foundations-score__card p{margin:0;color:#405d73}
.foundations-score__table{overflow-x:auto}
.foundations-score table{width:100%;border-collapse:collapse}
.foundations-score th,.foundations-score td{text-align:start;border-bottom:1px solid #d1dfe6;padding:.6rem .5rem}
.foundations-score__panel h4{margin:.85rem 0 .45rem}
.foundations-score__overall{font-size:1.45rem;margin:0 0 .5rem;color:#08685f}
@media(max-width:720px){.foundations-score__cards{grid-template-columns:repeat(2,minmax(0,1fr))}}
</style>
<section class="foundations-score" lang="<?php echo s($language); ?>" aria-labelledby="foundations-score-title">
    <nav class="foundations-score__nav" aria-label="<?php echo $t('Foundations navigation', 'Navegación de Foundations'); ?>">
        <a href="<?php echo $dashboard->out(); ?>">← <?php echo $t('Dashboard', 'Panel principal'); ?></a>
        <a href="<?php echo $alternate->out(); ?>" hreflang="<?php echo $spanish ? 'en' : 'es'; ?>"><?php echo $t('Español', 'English'); ?></a>
        <button type="button" id="foundations-score-listen" hidden data-stop="<?php echo $t('Stop audio', 'Detener audio'); ?>"
            data-play="<?php echo $t('Listen to review', 'Escuchar repaso'); ?>"><?php echo $t('Listen to review', 'Escuchar repaso'); ?></button>
    </nav>
    <header class="foundations-score__hero">
        <h2 id="foundations-score-title"><?php echo s($title); ?></h2>
        <p><?php echo $t('Track your exam performance and find the next domain to review.',
            'Revisa tus resultados y elige el siguiente dominio para estudiar.'); ?></p>
    </header>
    <section class="foundations-score__panel" aria-labelledby="foundations-score-domains">
        <h3 id="foundations-score-domains"><?php echo $t('Performance by Domain', 'Rendimiento por dominio'); ?></h3>
        <p class="foundations-score__description"><?php echo $t('Based on up to 50 recent detailed reports from Foundations Exams and Simulation.',
            'Basado en hasta 50 informes detallados recientes de exámenes y simulaciones de Foundations.'); ?></p>
        <div class="foundations-score__cards">
            <?php foreach ($metrics as [$label, $value, $description]): ?>
                <div class="foundations-score__card">
                    <h4><?php echo s($label); ?></h4><strong><?php echo s($value); ?></strong>
                    <p><?php echo s($description); ?></p>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if (!$reports): ?>
            <p><?php echo $t('Complete a new exam or simulation to start collecting detailed results.',
                'Completa un nuevo examen o una simulación para comenzar a reunir resultados detallados.'); ?></p>
        <?php endif; ?>
        <h4 id="foundations-score-table-title"><?php echo $t('Results for each of the three domains', 'Resultados de cada uno de los tres dominios'); ?></h4>
        <div class="foundations-score__table" role="region" tabindex="0" aria-labelledby="foundations-score-table-title">
            <table>
                <thead><tr>
                    <th scope="col"><?php echo $t('Domain', 'Dominio'); ?></th>
                    <th scope="col"><?php echo $t('Blueprint weight', 'Peso en el examen'); ?></th>
                    <th scope="col"><?php echo $t('Unique questions', 'Preguntas únicas'); ?></th>
                    <th scope="col"><?php echo $t('Answered', 'Contestadas'); ?></th>
                    <th scope="col"><?php echo $t('Accuracy', 'Precisión'); ?></th>
                    <th scope="col"><?php echo $t('Retention', 'Retención'); ?></th>
                    <th scope="col"><?php echo $t('Consistency', 'Consistencia'); ?></th>
                </tr></thead>
                <tbody>
                    <?php foreach ($domains as $key => $name): $row = $rows[$key]; ?>
                    <tr>
                        <th scope="row"><?php echo s($name); ?></th>
                        <td><?php echo (int)$weights[$key]; ?>%</td>
                        <td><?php echo $row['questions']; ?></td>
                        <td><?php echo $row['answers']; ?></td>
                        <td><?php echo s($percent($row['correct'], $row['answers'])); ?></td>
                        <td><?php echo s($percent($row['repeatcorrect'], $row['repeats'])); ?></td>
                        <td><?php echo s($percent($row['consistent'], $row['repeatedquestions'])); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
    <section class="foundations-score__panel" aria-labelledby="foundations-score-overall">
        <h3 id="foundations-score-overall"><?php echo $t('Overall Exam Results', 'Resultados generales de exámenes'); ?></h3>
        <p class="foundations-score__overall"><strong><?php echo s($overallscore); ?></strong></p>
        <p><?php echo $t('Overall score from up to 50 completed exams and simulations, including older attempts.',
            'Puntuación general de hasta 50 exámenes y simulaciones completados, incluidos los intentos anteriores.'); ?>
            <?php echo count($attempts) . ' ' . (count($attempts) === 1 ? $t('attempt', 'intento') : $t('attempts', 'intentos')); ?></p>
        <?php if ($historypath): ?>
            <a href="<?php echo (new moodle_url($historypath, ['lang' => $language]))->out(); ?>"><?php echo $t('Exam History', 'Historial de exámenes'); ?></a>
        <?php endif; ?>
    </section>
    <section class="foundations-score__panel" aria-labelledby="foundations-score-next">
        <h3 id="foundations-score-next"><?php echo $t('What to Study Next', 'Qué estudiar ahora'); ?></h3>
        <p id="foundations-score-recommendation"><?php echo s($recommendation); ?></p>
        <div class="foundations-score__nav">
            <a href="<?php echo $resource('mock', $focusanchors[$focus] ?? '')->out(); ?>"><?php echo $t('Domain Exam', 'Examen por dominio'); ?></a>
            <a href="<?php echo $resource('exams')->out(); ?>"><?php echo $t('Classic Exam', 'Examen clásico'); ?></a>
            <a href="<?php echo $resource('simulation')->out(); ?>"><?php echo $t('Simulation', 'Simulación'); ?></a>
        </div>
    </section>
</section>
<script>
(() => {
    if (!('speechSynthesis' in window) || !('SpeechSynthesisUtterance' in window)) return;
    const button = document.getElementById('foundations-score-listen');
    const area = button.closest('.foundations-score');
    let reading = false;
    const finish = () => {
        reading = false;
        button.textContent = button.dataset.play;
    };
    button.hidden = false;
    button.addEventListener('click', () => {
        if (reading) {
            speechSynthesis.cancel();
            finish();
            return;
        }
        const cards = [...area.querySelectorAll('.foundations-score__card')].map(card =>
            card.querySelector('h4').textContent + '. ' + card.querySelector('strong').textContent);
        const text = [...cards, document.getElementById('foundations-score-recommendation').textContent].join('. ');
        const speech = new SpeechSynthesisUtterance(text);
        speech.lang = area.lang === 'es' ? 'es-US' : 'en-US';
        speech.onend = speech.onerror = finish;
        reading = true;
        button.textContent = button.dataset.stop;
        speechSynthesis.speak(speech);
    });
    window.addEventListener('pagehide', () => { if (reading) speechSynthesis.cancel(); });
})();
</script>
<?php
echo $OUTPUT->footer();
''',
}


MIGRATION = 'blocks/myprogress/cli/install_foundations_attempt_history.php'


def patched(name, source, edits):
    for old, new in edits:
        if source.count(new) == 1:
            continue
        if source.count(old) != 1:
            raise SystemExit(f'La versión de {name} es distinta. No se cambiaron archivos.')
        source = source.replace(old, new, 1)
    if name == 'blocks/menu/live-dashboard-study-actions.php':
        pattern = r"(live-dashboard-study-actions\.js', \['v' => )(\d+)"
        source, count = re.subn(pattern, lambda match: match[1] + str(max(32, int(match[2]))), source)
        if count != 1:
            raise SystemExit('No se reconoció la versión del dashboard.')
    return source


def install(moodle, backups):
    contents = {}
    for name, edits in EDITS.items():
        target = moodle / name
        original = target.read_bytes()
        newline = '\r\n' if b'\r\n' in original else '\n'
        updated = patched(name, original.decode('utf-8').replace('\r\n', '\n'), edits)
        contents[target] = updated.replace('\n', newline).encode('utf-8')
    for name, content in FILES.items():
        contents[moodle / name] = content.encode('utf-8')
    migration = moodle / MIGRATION
    changes = {path: data for path, data in contents.items() if not path.exists() or path.read_bytes() != data}

    with ExitStack() as stack:
        drafts = {}
        for path, data in changes.items():
            if path == migration:
                # PHP resolves the Moodle config relative to the script's real directory.
                draft = Path(stack.enter_context(tempfile.NamedTemporaryFile(dir=path.parent, suffix='.php')).name)
            else:
                folder = Path(stack.enter_context(tempfile.TemporaryDirectory(dir=path.parent)))
                draft = folder / path.name
            draft.write_bytes(data)
            template = path if path.is_file() else moodle / 'blocks/myprogress/foundations-exam-one.php'
            os.chown(draft, template.stat().st_uid, template.stat().st_gid)
            shutil.copymode(template, draft)
            if draft.suffix == '.php':
                subprocess.run(['php', '-l', str(draft)], check=True)
            drafts[path] = draft

        subprocess.run(['php', str(drafts.get(migration, migration))], check=True)
        if not changes:
            print('My Study Score de Foundations ya está instalado.')
            return
        backup = Path(tempfile.mkdtemp(prefix='foundations-study-score-', dir=backups))
        replaced = []
        try:
            for path, draft in drafts.items():
                if path.is_file():
                    shutil.copy2(path, backup / path.name)
                if path == migration:
                    # Keep the NamedTemporaryFile path for automatic cleanup.
                    pending = Path(stack.enter_context(tempfile.TemporaryDirectory(dir=path.parent))) / path.name
                    shutil.copy2(draft, pending)
                    info = path.stat()
                    os.chown(pending, info.st_uid, info.st_gid)
                    draft = pending
                os.replace(draft, path)
                replaced.append(path)
        except OSError:
            for path in reversed(replaced):
                original = backup / path.name
                if original.is_file():
                    shutil.copy2(original, path)
                else:
                    path.unlink()
            raise
    print(f'My Study Score de Foundations instalado. Respaldo en {backup}')


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--moodle', type=Path, default=Path('/var/www/html/moodle'))
    parser.add_argument('--backups', type=Path, default=Path('/var/backups'))
    args = parser.parse_args()
    install(args.moodle.resolve(), args.backups.resolve())
