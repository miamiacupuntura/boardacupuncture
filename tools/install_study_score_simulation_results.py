#!/usr/bin/env python3
"""Display the learner's saved Simulation results on My Study Score."""

import argparse
import os
import re
import shutil
import subprocess
import tempfile
from pathlib import Path

FRAGMENT = 'study-score-simulation-results.php'
FOOTER = re.compile(r"(?m)^(?P<indent>[ \t]*)(?:<\?php[ \t]+)?(?P<call>echo[ \t]+\$OUTPUT->footer\(\)[ \t]*;)")
INCLUDE = "require(__DIR__ . '/study-score-simulation-results.php');"
PANEL = r"""<?php
defined('MOODLE_INTERNAL') || die();

(static function (bool $es): void {
    global $USER;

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
    if existing is not None and existing != contents:
        raise ValueError(f'Ya existe otra versión de {FRAGMENT}.')
    if updated == original and existing is not None:
        print('YA INSTALADO. My Study Score muestra los resultados de simulación.')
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
        backup = Path(tempfile.mkdtemp(prefix='study-score-simulation-', dir=backups)) / page.name
        shutil.copy2(page, backup)
        if page.read_bytes() != original or (panel.read_bytes() if panel.is_file() else None) != existing:
            raise ValueError('La página cambió mientras se preparaba la actualización.')
        if existing is None:
            os.link(stage / panel.name, panel)
        if updated != original:
            os.replace(stage / page.name, page)
    print('INSTALADO. My Study Score muestra tus resultados de simulación.')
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
