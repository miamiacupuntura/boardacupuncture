"""Install the combined Foundations Exam History page."""

PAGE = r'''<?php
// Personal attempt history for the Foundations board.

require_once(__DIR__ . '/../../config.php');

require_login();
$language = optional_param('lang', current_language(), PARAM_ALPHA) === 'es' ? 'es' : 'en';
$spanish = $language === 'es';
$label = static fn(string $en, string $es): string => $spanish ? $es : $en;
$filters = [
    'all' => $label('All', 'Todos'),
    'board' => $label('Board Exams', 'Exámenes de Foundations'),
    'moodle' => $label('Moodle Quizzes', 'Cuestionarios de Moodle'),
    'classic' => $label('Classic Quiz', 'Cuestionarios clásicos'),
    'simulation' => $label('Simulation', 'Simulaciones'),
];
$sortoptions = [
    'date' => $label('Date and time', 'Fecha y hora'),
    'score' => $label('Result', 'Resultado'),
    'duration' => $label('Duration', 'Duración'),
];
$filter = optional_param('filter', 'all', PARAM_ALPHA);
$filter = isset($filters[$filter]) ? $filter : 'all';
$sort = optional_param('sort', 'date', PARAM_ALPHA);
$sort = isset($sortoptions[$sort]) ? $sort : 'date';
$direction = optional_param('direction', 'desc', PARAM_ALPHA) === 'asc' ? 'asc' : 'desc';
$route = '/blocks/menu/foundations-board-history.php';
$params = ['lang' => $language, 'filter' => $filter, 'sort' => $sort, 'direction' => $direction];
$guide = '/blocks/myprogress/study-guide.php';
$title = $label('Foundations Exam History', 'Historial de exámenes de Foundations');
$PAGE->set_url(new moodle_url($route, $params));
$PAGE->set_context(context_system::instance());
$PAGE->set_pagelayout('standard');
$PAGE->set_title($title);
$PAGE->set_heading($title);

$rows = [];
$table = 'block_myprogress_fom_attempt';
if ($DB->get_manager()->table_exists(new xmldb_table($table))) {
    $casetitles = [];
    $clinicalfile = $CFG->dirroot . '/blocks/myprogress/foundations-clinical-lib.php';
    if (is_readable($clinicalfile)) {
        require_once($clinicalfile);
        $drafts = $CFG->dataroot . '/foundations-question-drafts';
        $casetitles = block_myprogress_foundations_published_cases($drafts)
            + block_myprogress_foundations_published_cases($drafts, 'exams');
    }
    $native = $DB->get_records($table, ['userid' => $USER->id], 'timestarted DESC, id DESC');
    foreach ($native as $attempt) {
        if (!in_array($attempt->track, ['exams', 'simulation'], true)) {
            continue;
        }
        $simulation = $attempt->track === 'simulation';
        $number = (int)$attempt->examnumber;
        $subtype = $simulation ? $filters['simulation'] : $label('Classic Exam', 'Examen clásico');
        $name = $number > 0 ? $subtype . ' ' . $number
            : ($casetitles[$attempt->casecode]['title'][$language] ?? $label('Clinical exam', 'Examen clínico'));
        if ($simulation) {
            $name .= $attempt->mode === 'adaptive' ? $label(' · Adaptive', ' · Adaptativa') : $label(' · Linear', ' · Lineal');
        }
        $total = (int)$attempt->total;
        $score = (int)$attempt->score;
        $rows[] = [
            'kinds' => $simulation ? ['board', 'simulation'] : ['board'],
            'type' => $subtype, 'title' => $name, 'date' => (int)$attempt->timestarted,
            'score' => $total > 0 ? 100 * $score / $total : null, 'points' => $total > 0 ? "$score/$total" : '',
            'status' => $attempt->timecompleted ? 'completed' : 'incomplete',
            'duration' => max(0, $attempt->lastactivity - $attempt->timestarted),
            'url' => new moodle_url($guide, ['area' => 'foundations', 'view' => $attempt->track, 'lang' => $language]),
        ];
    }
}

// These are the Foundations Classic Quiz and supplemental Simulation courses.
$activities = ['quiz' => [], 'scorm' => []];
foreach ([30 => 'classic', 43 => 'simulation'] as $courseid => $subtype) {
    $course = $DB->get_record('course', ['id' => $courseid, 'visible' => 1]);
    if (!$course || !can_access_course($course, null, '', true)) {
        continue;
    }
    foreach (get_fast_modinfo($course)->get_cms() as $cm) {
        if (isset($activities[$cm->modname]) && $cm->uservisible && $cm->url) {
            $activities[$cm->modname][$cm->instance] = [
                'title' => trim(html_entity_decode(strip_tags($cm->get_formatted_name()), ENT_QUOTES, 'UTF-8')),
                'url' => new moodle_url($cm->url, ['lang' => $language]), 'subtype' => $subtype,
            ];
        }
    }
}

if ($activities['quiz']) {
    [$insql, $values] = $DB->get_in_or_equal(array_keys($activities['quiz']), SQL_PARAMS_NAMED, 'quiz');
    $records = $DB->get_recordset_sql(
        "SELECT a.id, a.quiz, a.state, a.sumgrades, a.timestart, a.timefinish, a.timemodified, q.sumgrades AS possible
           FROM {quiz_attempts} a
           JOIN {quiz} q ON q.id = a.quiz
          WHERE a.userid = :userid AND a.preview = 0 AND a.quiz $insql",
        ['userid' => $USER->id] + $values
    );
    foreach ($records as $attempt) {
        $activity = $activities['quiz'][$attempt->quiz];
        $completed = $attempt->state === 'finished';
        $rows[] = $activity + [
            'kinds' => ['moodle', $activity['subtype']], 'type' => $filters[$activity['subtype']],
            'date' => (int)$attempt->timestart, 'points' => '',
            'score' => $completed && $attempt->possible > 0 && $attempt->sumgrades !== null
                ? 100 * $attempt->sumgrades / $attempt->possible : null,
            'status' => $completed ? 'completed' : ($attempt->state === 'abandoned' ? 'abandoned' : 'incomplete'),
            'duration' => max(0, ($attempt->timefinish ?: $attempt->timemodified) - $attempt->timestart),
        ];
    }
    $records->close();
}

$scormelements = [
    'x.start.time', 'cmi.core.score.raw', 'cmi.score.raw', 'cmi.score.scaled',
    'cmi.core.score.min', 'cmi.score.min', 'cmi.core.score.max', 'cmi.score.max',
    'cmi.core.lesson_status', 'cmi.success_status', 'cmi.completion_status',
    'cmi.core.total_time', 'cmi.total_time',
];
if ($activities['scorm']) {
    [$insql, $values] = $DB->get_in_or_equal(array_keys($activities['scorm']), SQL_PARAMS_NAMED, 'scorm');
    [$elementsql, $elementvalues] = $DB->get_in_or_equal($scormelements, SQL_PARAMS_NAMED, 'element');
    $records = $DB->get_recordset_sql(
        "SELECT a.id AS attemptid, a.scormid, e.element, v.value, v.timemodified
           FROM {scorm_attempt} a
           JOIN {scorm_scoes_value} v ON v.attemptid = a.id
           JOIN {scorm_element} e ON e.id = v.elementid
          WHERE a.userid = :userid AND a.scormid $insql AND e.element $elementsql
       ORDER BY a.id, v.timemodified, v.id",
        ['userid' => $USER->id] + $values + $elementvalues
    );
    $attempts = [];
    foreach ($records as $track) {
        $attempts[$track->attemptid]['scormid'] = $track->scormid;
        $attempts[$track->attemptid]['date'] = (int)$track->timemodified;
        $attempts[$track->attemptid]['values'][$track->element] = $track->value;
    }
    $records->close();

    foreach ($attempts as $attempt) {
        $activity = $activities['scorm'][$attempt['scormid']];
        $track = $attempt['values'];
        $raw = $track['cmi.score.raw'] ?? $track['cmi.core.score.raw'] ?? null;
        $min = $track['cmi.score.min'] ?? $track['cmi.core.score.min'] ?? 0;
        $max = $track['cmi.score.max'] ?? $track['cmi.core.score.max'] ?? 100;
        $score = null;
        if (is_numeric($track['cmi.score.scaled'] ?? null)) {
            $score = 100 * (float)$track['cmi.score.scaled'];
        } else if (is_numeric($raw) && is_numeric($min) && is_numeric($max) && $max > $min) {
            $score = 100 * ($raw - $min) / ($max - $min);
        }
        $status = $track['cmi.success_status'] ?? $track['cmi.core.lesson_status'] ?? '';
        if (!in_array($status, ['passed', 'failed'], true)) {
            $completion = $track['cmi.completion_status'] ?? $status;
            $status = in_array($completion, ['completed', 'browsed'], true) ? 'completed' : 'incomplete';
        }
        $elapsed = $track['cmi.total_time'] ?? $track['cmi.core.total_time'] ?? '';
        $duration = null;
        if (preg_match('/^([0-9]+):([0-9]{2}):([0-9]{2})(?:\.[0-9]+)?$/', $elapsed, $parts)) {
            $duration = (int)$parts[1] * 3600 + (int)$parts[2] * 60 + (int)$parts[3];
        } else if (preg_match('/^PT(?=\d)(?:(\d+)H)?(?:(\d+)M)?(?:(\d+(?:\.\d+)?)S)?$/', $elapsed, $parts)) {
            $duration = (int)($parts[1] ?? 0) * 3600 + (int)($parts[2] ?? 0) * 60 + (int)($parts[3] ?? 0);
        }
        $started = $track['x.start.time'] ?? '';
        $rows[] = $activity + [
            'kinds' => [$activity['subtype']], 'type' => $filters[$activity['subtype']],
            'date' => preg_match('/^[0-9]+$/D', (string)$started) && (int)$started > 0 ? (int)$started : $attempt['date'],
            'score' => $score, 'points' => '', 'status' => $status, 'duration' => $duration,
        ];
    }
}

if ($filter !== 'all') {
    $rows = array_values(array_filter($rows, static fn(array $row): bool => in_array($filter, $row['kinds'], true)));
}
usort($rows, static function(array $a, array $b) use ($sort, $direction): int {
    if (($a[$sort] === null) !== ($b[$sort] === null)) {
        return $a[$sort] === null ? 1 : -1;
    }
    $comparison = $direction === 'asc' ? $a[$sort] <=> $b[$sort] : $b[$sort] <=> $a[$sort];
    return $comparison ?: $b['date'] <=> $a['date'];
});
$statuses = [
    'completed' => $label('Completed', 'Completado'), 'incomplete' => $label('Incomplete', 'Incompleto'),
    'abandoned' => $label('Abandoned', 'Abandonado'), 'passed' => $label('Passed', 'Aprobado'),
    'failed' => $label('Not passed', 'No aprobado'),
];
$dashboard = new moodle_url('/my/', ['level' => 'board', 'lang' => $language], 'board-level-foundations');
$alternate = new moodle_url($route, array_replace($params, ['lang' => $spanish ? 'en' : 'es']));
echo $OUTPUT->header();
?>
<style>
.foundations-history{max-width:1180px;margin:1.5rem auto;color:#12314a}
.foundations-history__header,.foundations-history__results,.foundations-history__sort{border:1px solid #bbdcd5;border-radius:12px;padding:1.15rem}
.foundations-history__header,.foundations-history__results{border-top:4px solid #087c70}
.foundations-history__header,.foundations-history__summary{display:flex;justify-content:space-between;align-items:baseline;gap:12px;flex-wrap:wrap}
.foundations-history__header h2{font-size:clamp(1.6rem,3vw,2.35rem);margin:0 0 .5rem}
.foundations-history__header p{margin:0;color:#46617a}
.foundations-history__links,.foundations-history__filters,.foundations-history__sort{display:flex;gap:8px;flex-wrap:wrap}
.foundations-history__links a,.foundations-history__filters a,.foundations-history__open{display:inline-block;border:1px solid #93bfb7;border-radius:8px;padding:.55rem .8rem;color:#065e54;font-weight:650}
.foundations-history__filters{margin:1rem 0 .8rem}
.foundations-history__filters a{border-radius:999px}
.foundations-history__filters a[aria-current],.foundations-history__sort button{background:#087c70;color:#fff}
.foundations-history__sort{margin-bottom:1rem;align-items:end;background:#f5faf9}
.foundations-history__sort label{display:grid;gap:4px;margin:0;font-size:.9rem;font-weight:650}
.foundations-history__sort select,.foundations-history__sort button{min-height:42px;border:1px solid #9bbac9;border-radius:8px;padding:.4rem .65rem}
.foundations-history__results{background:#f5faf9}
.foundations-history__summary h3{font-size:1.28rem}
.foundations-history__entry{display:grid;grid-template-columns:1.1fr 1.6fr 1fr 1fr .8fr;gap:.75rem;border:1px solid #bbdcd5;border-radius:10px;margin:.7rem 0 0;padding:.8rem;background:#fff}
.foundations-history__entry dt{color:#066d62;font-size:.78rem;text-transform:uppercase;margin-bottom:.25rem}
.foundations-history__entry dd{margin:0;min-width:0;overflow-wrap:anywhere}
.foundations-history__type{display:block;color:#46617a}
.foundations-history__open{padding:.2rem .55rem;margin-top:.35rem;font-size:.85rem}
.foundations-history__status--failed,.foundations-history__status--abandoned{color:#9a3e09;font-weight:650}
@media(max-width:760px){.foundations-history__entry{grid-template-columns:repeat(2,minmax(0,1fr))}}
</style>
<section class="foundations-history" aria-labelledby="foundations-history-title">
    <header class="foundations-history__header">
        <div>
            <h2 id="foundations-history-title"><?php echo s($title); ?></h2>
            <p><?php echo $label('Your results from Foundations exams and quizzes.', 'Tus resultados de exámenes y cuestionarios de Foundations.'); ?></p>
        </div>
        <div class="foundations-history__links">
            <a href="<?php echo $dashboard->out(); ?>">← <?php echo $label('Dashboard', 'Panel principal'); ?></a>
            <a href="<?php echo $alternate->out(); ?>" hreflang="<?php echo $spanish ? 'en' : 'es'; ?>"><?php echo $label('Español', 'English'); ?></a>
        </div>
    </header>
    <nav class="foundations-history__filters" aria-label="<?php echo $label('Filter attempts', 'Filtrar intentos'); ?>">
        <?php foreach ($filters as $key => $text): ?>
            <a href="<?php echo (new moodle_url($route, array_replace($params, ['filter' => $key])))->out(); ?>"
               <?php if ($filter === $key) { echo 'aria-current="page"'; } ?>><?php echo s($text); ?></a>
        <?php endforeach; ?>
    </nav>
    <form class="foundations-history__sort" method="get" action="<?php echo (new moodle_url($route))->out(); ?>">
        <input type="hidden" name="lang" value="<?php echo s($language); ?>">
        <input type="hidden" name="filter" value="<?php echo s($filter); ?>">
        <label><?php echo $label('Sort by', 'Ordenar por'); ?>
            <select name="sort">
                <?php foreach ($sortoptions as $key => $text): ?>
                    <option value="<?php echo s($key); ?>" <?php if ($sort === $key) { echo 'selected'; } ?>><?php echo s($text); ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label><?php echo $label('Direction', 'Dirección'); ?>
            <select name="direction">
                <option value="desc" <?php if ($direction === 'desc') { echo 'selected'; } ?>><?php echo $label('Descending', 'Descendente'); ?></option>
                <option value="asc" <?php if ($direction === 'asc') { echo 'selected'; } ?>><?php echo $label('Ascending', 'Ascendente'); ?></option>
            </select>
        </label>
        <button type="submit"><?php echo $label('Sort', 'Ordenar'); ?></button>
    </form>
    <section class="foundations-history__results" aria-labelledby="foundations-history-results">
        <header class="foundations-history__summary">
            <h3 id="foundations-history-results"><?php echo s($filters[$filter]); ?></h3>
            <span><?php echo count($rows) . ' ' . (count($rows) === 1 ? $label('attempt', 'intento') : $label('attempts', 'intentos')); ?></span>
        </header>
        <?php if (!$rows): ?>
            <p><?php echo $label('No attempts yet.', 'Todavía no hay intentos.'); ?></p>
        <?php endif; ?>
        <?php foreach ($rows as $row): ?>
            <dl class="foundations-history__entry">
                <div><dt><?php echo s($sortoptions['date']); ?></dt>
                    <dd><?php echo s(userdate($row['date'], get_string('strftimedatetimeshort', 'langconfig'))); ?></dd></div>
                <div><dt><?php echo $label('Exam / Quiz', 'Examen / Cuestionario'); ?></dt>
                    <dd><strong><?php echo s($row['title']); ?></strong><span class="foundations-history__type"><?php echo s($row['type']); ?></span>
                        <a class="foundations-history__open" href="<?php echo $row['url']->out(); ?>"><?php echo $label('Open activity', 'Abrir actividad'); ?> →</a></dd></div>
                <div><dt><?php echo s($sortoptions['score']); ?></dt>
                    <dd><?php echo $row['score'] === null ? '—'
                        : s(($row['points'] !== '' ? $row['points'] . ' · ' : '') . round($row['score'], 1) . '%'); ?></dd></div>
                <div><dt><?php echo $label('Status', 'Estado'); ?></dt>
                    <dd class="foundations-history__status--<?php echo s($row['status']); ?>"><?php echo s($statuses[$row['status']]); ?></dd></div>
                <div><dt><?php echo s($sortoptions['duration']); ?></dt>
                    <dd><?php echo $row['duration'] === null ? '—' : s(format_time($row['duration'])); ?></dd></div>
            </dl>
        <?php endforeach; ?>
    </section>
</section>
<?php
echo $OUTPUT->footer();
'''

from contextlib import ExitStack
from pathlib import Path
import argparse
import os
import shutil
import subprocess
import tempfile


def install(moodle, backups):
    menu = (moodle / 'blocks/menu').resolve()
    dashboard = menu / 'dashboard-study-actions.php'
    target = menu / 'foundations-board-history.php'
    old = "$urls['history'] = new moodle_url('/blocks/menu/foundations-exam-history.php'"
    new = "$urls['history'] = new moodle_url('/blocks/menu/foundations-board-history.php'"
    source = dashboard.read_text(encoding='utf-8')
    if source.count(old) == 1:
        updated = source.replace(old, new, 1)
    elif source.count(new) == 1:
        updated = source
    else:
        raise SystemExit('No se encontró el botón Exam History de Foundations. Primero instala su restauración.')
    payload = PAGE.encode('utf-8')
    changes = {}
    if not target.exists() or target.read_bytes() != payload:
        changes[target] = payload
    if updated != source:
        with dashboard.open(encoding='utf-8', newline='') as handle:
            newline = '\r\n' if '\r\n' in handle.read() else '\n'
        changes[dashboard] = updated.replace('\n', newline).encode('utf-8')
    if not changes:
        print('El historial de Foundations ya está instalado.')
        return
    with ExitStack() as stack:
        drafts = {}
        backup = Path(tempfile.mkdtemp(prefix='foundations-board-history-', dir=backups))
        for path, data in changes.items():
            folder = Path(stack.enter_context(tempfile.TemporaryDirectory(dir=menu)))
            draft = folder / path.name
            draft.write_bytes(data)
            template = path if path.is_file() else dashboard
            os.chown(draft, template.stat().st_uid, template.stat().st_gid)
            shutil.copymode(template, draft)
            subprocess.run(['php', '-l', str(draft)], check=True)
            if path.exists():
                shutil.copy2(path, backup / path.name)
            drafts[path] = draft
        replaced = []
        try:
            for path, draft in drafts.items():
                os.replace(draft, path)
                replaced.append(path)
        except OSError:
            for path in reversed(replaced):
                copy = backup / path.name
                if copy.is_file():
                    shutil.copy2(copy, path)
                else:
                    path.unlink()
            raise
    print(f'Historial de Foundations instalado. Respaldo en {backup}')


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--moodle', type=Path, default=Path('/var/www/html/moodle'))
    parser.add_argument('--backups', type=Path, default=Path('/var/backups'))
    args = parser.parse_args()
    install(args.moodle.resolve(), args.backups.resolve())
