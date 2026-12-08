#!/usr/bin/env python3
"""Display the learner's saved Exams and Simulation results on My Study Score."""

import argparse
import hashlib
import os
import re
import shutil
import subprocess
import tempfile
from pathlib import Path

FRAGMENT = 'study-score-simulation-results.php'
PREVIOUS_FRAGMENT = 'a144a88a15b707ed03f141f95a037093e88bbd87b6f361a3a999484d161e3faa'
FOOTER = re.compile(r"(?m)^(?P<indent>[ \t]*)(?:<\?php[ \t]+)?(?P<call>echo[ \t]+\$OUTPUT->footer\(\)[ \t]*;)")
INCLUDE = "require(__DIR__ . '/study-score-simulation-results.php');"
PANEL = r"""<?php
defined('MOODLE_INTERNAL') || die();

(static function (bool $es): void {
    global $DB, $USER;

    // Match the existing learning report's account and course access rules.
    if (!isloggedin() || isguestuser()) {
        return;
    }
    $context = context_course::instance(116, IGNORE_MISSING);
    if (!$context || (!is_enrolled($context, $USER->id, '', true)
            && !has_capability('moodle/course:view', $context, $USER->id))) {
        return;
    }

    $text = static function (string $spanish, string $english) use ($es): string {
        return $es ? $spanish : $english;
    };
    $simulation = new moodle_url('/blocks/menu/herbology-board.php', [
        'track' => 'simulation', 'lang' => $es ? 'es' : 'en',
    ]);
    $simulation->set_anchor('herb-board-simulation-history');
    $modes = [
        'linear' => $text('Lineal', 'Linear'),
        'adaptive' => $text('Adaptativo', 'Adaptive'),
        'officialadaptive' => $text('Blueprint NCBAHM', 'NCBAHM Blueprint'),
    ];
    $domains = [
        'formula_differentiation' => $text('Selección de fórmulas', 'Formula selection'),
        'single_herb' => $text('Hierbas individuales', 'Individual herbs'),
        'dui_yao' => 'Dui Yao',
        'safety_dispensing' => $text('Seguridad y dispensación', 'Safety and dispensing'),
        'formula_composition' => $text('Composición de fórmulas', 'Formula composition'),
        'scope_aliases' => $text('Nombres y sustituciones', 'Names and substitutions'),
    ];

    $exams = [];
    $examsUnavailable = false;
    try {
        if ($DB->get_manager()->table_exists(new xmldb_table('block_menu_exam_attempts'))) {
            $filters = 'userid = :userid AND ' . $DB->sql_like('examtype', ':quiz', true, true, true)
                . ' AND ' . $DB->sql_like('examtype', ':simulation', true, true, true);
            $exams = $DB->get_records_select('block_menu_exam_attempts', $filters, [
                'userid' => $USER->id, 'quiz' => 'bq%', 'simulation' => 'simulation%',
            ], 'timecompleted DESC, id DESC', 'id, examtype, score, total, duration, timecompleted');
        }
    } catch (dml_exception $error) {
        $examsUnavailable = true;
    }
    $examHistory = new moodle_url('/blocks/myprogress/my-evaluations.php', ['lang' => $es ? 'es' : 'en']);
    $dateFormat = get_string('strftimedatetimeshort', 'langconfig');

    $reports = [];
    $loadFailed = false;
    $library = __DIR__ . '/herbology-learning-report-lib.php';
    if (is_readable($library)) {
        require_once($library);
        try {
            foreach (block_menu_hlr_history() as $report) {
                if (($report['track'] ?? '') !== 'simulation' || empty($report['overall']['total'])) {
                    continue;
                }
                $reports[] = $report;
                if (count($reports) === 10) {
                    break;
                }
            }
        } catch (Exception $error) {
            $loadFailed = true;
        }
    } else {
        $loadFailed = true;
    }
    ?>
    <section class="card mt-4 mb-4" aria-labelledby="study-score-exam-results">
        <div class="card-body">
            <h2 class="h4" id="study-score-exam-results"><?php echo $text('Resultados de exámenes', 'Exam Results'); ?></h2>
            <?php if ($examsUnavailable): ?>
                <p><?php echo $text('El historial de exámenes no está disponible en este momento.', 'Exam history is currently unavailable.'); ?></p>
            <?php elseif (!$exams): ?>
                <p><?php echo $text('Cuando registres un intento de Exámenes, aparecerá aquí.',
                    'Your Exams attempts will appear here when they are recorded.'); ?></p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead><tr>
                            <th scope="col"><?php echo $text('Examen', 'Exam'); ?></th>
                            <th scope="col"><?php echo $text('Modalidad', 'Mode'); ?></th>
                            <th scope="col"><?php echo $text('Resultado', 'Result'); ?></th>
                            <th scope="col"><?php echo $text('Estado', 'Status'); ?></th>
                            <th scope="col"><?php echo $text('Duración', 'Duration'); ?></th>
                            <th scope="col"><?php echo $text('Fecha', 'Date'); ?></th>
                        </tr></thead>
                        <tbody>
                            <?php foreach ($exams as $attempt):
                                $examtype = (string)$attempt->examtype;
                                $percentage = (int)$attempt->total > 0
                                    ? round(((float)$attempt->score / (float)$attempt->total) * 100, 1) : 0.0;
                                $incomplete = str_ends_with($examtype, 'incomplete');
                                $official = str_ends_with($examtype, 'officialadaptive');
                                if ($incomplete) {
                                    $status = $text('Incompleto', 'Incomplete');
                                } else if ($official) {
                                    $status = $text('Resultado de práctica', 'Practice result');
                                } else {
                                    $status = $percentage >= 70 ? $text('Aprobado', 'Passed') : $text('No aprobado', 'Not passed');
                                }
                                $base = preg_replace('/[_-]?incomplete$/', '', $examtype);
                                $mode = '—';
                                if (preg_match('/[_-]?(officialadaptive|adaptive|linear)(?=[_-]?\d*$)/', $base, $match, PREG_OFFSET_CAPTURE)) {
                                    $mode = $modes[$match[1][0]];
                                    $base = substr_replace($base, '', $match[0][1], strlen($match[0][0]));
                                }
                                if (stripos($base, 'clinical') !== false) {
                                    $label = $text('Examen de casos clínicos', 'Clinical Cases Exam');
                                } else if (preg_match('/(\d+)$/', $base, $match)) {
                                    $label = $text('Examen', 'Exam') . ' ' . (int)$match[1];
                                } else {
                                    $label = ucwords(str_replace(['_', '-'], ' ', $base));
                                }
                                $duration = max(0, (int)$attempt->duration);
                                $minutes = intdiv($duration, 60);
                                $seconds = $duration % 60;
                                ?>
                                <tr>
                                    <th scope="row"><?php echo s($label); ?></th>
                                    <td><?php echo s($mode); ?></td>
                                    <td><?php echo s($percentage . '%'); ?></td>
                                    <td><?php echo $status; ?></td>
                                    <td><?php echo $minutes > 0 ? $minutes . ' min ' . $seconds . ' s' : $seconds . ' s'; ?></td>
                                    <td><?php echo (int)$attempt->timecompleted > 0 ? s(userdate((int)$attempt->timecompleted, $dateFormat)) : '—'; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
            <a class="btn btn-outline-secondary" href="<?php echo $examHistory->out(); ?>"><?php echo $text('Mis evaluaciones', 'My Evaluations'); ?></a>
        </div>
    </section>
    <section class="card mt-4 mb-4" aria-labelledby="study-score-simulation-results">
        <div class="card-body">
            <h2 class="h4" id="study-score-simulation-results"><?php echo $text('Resultados de simulación', 'Simulation Results'); ?></h2>
            <?php if ($loadFailed): ?>
                <p><?php echo $text('El historial detallado no está disponible en este momento.', 'Detailed history is currently unavailable.'); ?></p>
            <?php elseif (!$reports): ?>
                <p><?php echo $text('Tus resultados aparecerán aquí al completar una simulación con informe detallado.',
                    'Your results will appear here when you complete a simulation with a detailed report.'); ?></p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <caption><?php echo $text('Informes detallados recientes', 'Recent detailed reports'); ?></caption>
                        <thead><tr>
                            <th scope="col"><?php echo $text('Fecha', 'Date'); ?></th>
                            <th scope="col"><?php echo $text('Examen', 'Exam'); ?></th>
                            <th scope="col"><?php echo $text('Modalidad', 'Mode'); ?></th>
                            <th scope="col"><?php echo $text('Aciertos', 'Correct'); ?></th>
                            <th scope="col"><?php echo $text('Errores', 'Incorrect'); ?></th>
                            <th scope="col"><?php echo $text('Sin responder', 'Unanswered'); ?></th>
                        </tr></thead>
                        <tbody>
                            <?php foreach ($reports as $report):
                                $totals = $report['overall'];
                                ?>
                                <tr>
                                    <td><?php echo s(userdate((int)$report['completed'], get_string('strftimedatetimeshort', 'langconfig'))); ?></td>
                                    <td><?php echo (int)$report['number']; ?></td>
                                    <td><?php echo s($modes[$report['mode']] ?? $text('Otra modalidad', 'Other mode')); ?></td>
                                    <td><?php echo (int)$totals['correct']; ?>/<?php echo (int)$totals['total']; ?></td>
                                    <td><?php echo (int)$totals['wrong']; ?></td>
                                    <td><?php echo (int)$totals['unanswered']; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php if (!empty($reports[0]['domains'])): ?>
                    <details class="mb-3">
                        <summary><?php echo $text('Ver resultados por dominio del último intento', 'See results by domain for your latest attempt'); ?></summary>
                        <div class="table-responsive">
                            <table class="table table-sm mt-2">
                                <thead><tr>
                                    <th scope="col"><?php echo $text('Dominio', 'Domain'); ?></th>
                                    <th scope="col"><?php echo $text('Aciertos', 'Correct'); ?></th>
                                    <th scope="col"><?php echo $text('Errores', 'Incorrect'); ?></th>
                                    <th scope="col"><?php echo $text('Sin responder', 'Unanswered'); ?></th>
                                </tr></thead>
                                <tbody>
                                    <?php foreach ($reports[0]['domains'] as $domain => $totals): ?>
                                        <tr>
                                            <th scope="row"><?php echo s($domains[$domain] ?? $domain); ?></th>
                                            <td><?php echo (int)$totals['correct']; ?>/<?php echo (int)$totals['total']; ?></td>
                                            <td><?php echo (int)$totals['wrong']; ?></td>
                                            <td><?php echo (int)$totals['unanswered']; ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </details>
                <?php endif; ?>
            <?php endif; ?>
            <a class="btn btn-outline-secondary" href="<?php echo $simulation->out(); ?>"><?php echo $text('Abrir Simulación', 'Open Simulation'); ?></a>
        </div>
    </section>
    <?php
})((bool)($ises ?? $spanish ?? (strpos(strtolower(optional_param('lang', current_language(), PARAM_ALPHAEXT)), 'es') === 0)));
"""


def add_panel(original):
    source = original.decode('utf-8')
    if INCLUDE in source:
        return original
    matches = list(FOOTER.finditer(source))
    if len(matches) != 1:
        raise ValueError('No se encontró un cierre único en My Study Score.')
    anchor = matches[0]
    newline = '\r\n' if '\r\n' in source else '\n'
    start = anchor.start('call')
    return (source[:start] + INCLUDE + newline + anchor['indent'] + source[start:]).encode('utf-8')


def install(page, backups):
    original = page.read_bytes()
    updated = add_panel(original)
    panel = page.parent / FRAGMENT
    contents = PANEL.encode('utf-8')
    existing = panel.read_bytes() if panel.is_file() else None
    if existing is not None and existing != contents and hashlib.sha256(existing).hexdigest() != PREVIOUS_FRAGMENT:
        raise ValueError(f'Ya existe otra versión de {FRAGMENT}.')
    if updated == original and existing == contents:
        print('YA INSTALADO. My Study Score muestra los resultados de exámenes y simulación.')
        return

    with tempfile.TemporaryDirectory(prefix='.study-score-simulation-', dir=page.parent) as temp:
        stage = Path(temp)
        for name, data in ((page.name, updated), (panel.name, contents)):
            draft = stage / name
            draft.write_bytes(data)
            subprocess.run(['php', '-l', str(draft)], check=True)
        owner = page.stat()
        os.chown(stage / page.name, owner.st_uid, owner.st_gid)
        shutil.copymode(page, stage / page.name)
        (stage / panel.name).chmod(0o644)
        backups.mkdir(parents=True, exist_ok=True)
        backup = Path(tempfile.mkdtemp(prefix='study-score-simulation-', dir=backups))
        shutil.copy2(page, backup / page.name)
        if existing is not None and existing != contents:
            shutil.copy2(panel, backup / panel.name)
            panel_owner = panel.stat()
            os.chown(stage / panel.name, panel_owner.st_uid, panel_owner.st_gid)
            shutil.copymode(panel, stage / panel.name)
        if page.read_bytes() != original or (panel.read_bytes() if panel.is_file() else None) != existing:
            raise ValueError('La página cambió mientras se preparaba la actualización.')
        if existing is None:
            os.link(stage / panel.name, panel)
        elif existing != contents:
            os.replace(stage / panel.name, panel)
        if updated != original:
            os.replace(stage / page.name, page)
    print('INSTALADO. My Study Score muestra tus resultados de exámenes y simulación.')
    print('Respaldo:', backup)


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--page', type=Path, default=Path('/var/www/html/moodle/blocks/myprogress/study-score.php'))
    parser.add_argument('--backups', type=Path, default=Path('/var/backups/acupuncturetests'))
    args = parser.parse_args()
    try:
        install(args.page.resolve(strict=True), args.backups)
    except (OSError, ValueError, subprocess.CalledProcessError) as error:
        raise SystemExit(f'SIN CAMBIOS EN MY STUDY SCORE. {error}')
