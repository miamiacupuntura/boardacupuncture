#!/usr/bin/env python3
"""Add a bilingual domain review to My Study Score using saved exam reports."""

import argparse
import os
import re
import shutil
import subprocess
import tempfile
from pathlib import Path

FRAGMENT = 'study-score-domain-metrics.php'
INCLUDE = f"require(__DIR__ . '/{FRAGMENT}');"
RESULTS = "require(__DIR__ . '/study-score-simulation-results.php');"
FOOTER = re.compile(r"(?m)^[ \t]*(?:<\?php[ \t]+)?(?P<call>echo[ \t]+\$OUTPUT->footer\(\)[ \t]*;)")
PANEL = r"""<?php
defined('MOODLE_INTERNAL') || die();

(static function (bool $es): void {
    global $USER;
    if (!isloggedin() || isguestuser()) {
        return;
    }
    $context = context_course::instance(116, IGNORE_MISSING);
    if (!$context || (!is_enrolled($context, $USER->id, '', true)
            && !has_capability('moodle/course:view', $context, $USER->id))) {
        return;
    }

    $text = static fn(string $spanish, string $english): string => $es ? $spanish : $english;
    $inventory = new moodle_url('/blocks/menu/herbology-board.php', [
        'track' => 'simulation', 'lang' => $es ? 'es' : 'en',
    ]);
    $domains = [
        'formula_differentiation' => $text('Selección y diferenciación de fórmulas', 'Formula selection and differentiation'),
        'single_herb' => $text('Hierbas individuales', 'Individual herbs'),
        'dui_yao' => $text('Dui Yao y compatibilidad', 'Dui Yao and compatibility'),
        'safety_dispensing' => $text('Seguridad y dispensación', 'Safety and dispensing'),
        'formula_composition' => $text('Composición de fórmulas', 'Formula composition'),
        'scope_aliases' => $text('Nombres y sustituciones', 'Names and substitutions'),
    ];
    $empty = ['seen' => 0, 'answered' => 0, 'unanswered' => 0, 'correct' => 0, 'repeats' => 0, 'repeatcorrect' => 0,
        'repeatedquestions' => 0, 'alwayscorrect' => 0];
    $totals = $empty;
    $bydomain = array_fill_keys(array_keys($domains), $empty);
    $reports = [];
    $failed = false;
    try {
        // Use the same private file area and ownership scope as the learning report page.
        $files = get_file_storage()->get_area_files(context_user::instance($USER->id)->id,
            'block_menu', 'herbology_learning', 0, 'timecreated DESC, id DESC', false);
        foreach ($files as $file) {
            $report = json_decode($file->get_content(), true);
            if (!is_array($report) || ($report['schemaVersion'] ?? 0) !== 1
                    || !in_array($report['track'] ?? '', ['exams', 'simulation'], true)
                    || !is_array($report['items'] ?? null) || !$report['items']) {
                continue;
            }
            $reports[] = $report;
            if (count($reports) === 50) {
                break;
            }
        }
    } catch (Exception $error) {
        $failed = true;
        $reports = [];
    }

    $questions = [];
    foreach (array_reverse($reports) as $report) {
        $inreport = [];
        foreach ($report['items'] as $item) {
            $id = $item['id'] ?? '';
            $domain = $item['domain'] ?? '';
            $state = $item['state'] ?? '';
            if (!is_string($id) || $id === '' || isset($inreport[$id]) || !is_string($domain)
                    || !isset($domains[$domain]) || !isset($item['position'])
                    || !in_array($state, ['correct', 'wrong', 'unanswered'], true)) {
                continue;
            }
            $inreport[$id] = true;
            $stats = &$bydomain[$domain];
            if (!isset($questions[$domain][$id])) {
                $questions[$domain][$id] = [];
                $stats['seen']++;
            }
            if ($state === 'unanswered') {
                $stats['unanswered']++;
                unset($stats);
                continue;
            }
            // Keep revisions and translations with different question text apart for repeats.
            $identity = hash('sha256', serialize([$report['lang'] ?? '', $item['prompt'] ?? '',
                $item['options'] ?? [], $item['correct'] ?? '']));
            if (!isset($questions[$domain][$id][$identity])) {
                $questions[$domain][$id][$identity] = ['answered' => 0, 'correct' => 0];
            }
            $question = &$questions[$domain][$id][$identity];
            $correct = $state === 'correct' ? 1 : 0;
            $stats['answered']++;
            $stats['correct'] += $correct;
            if ($question['answered'] > 0) {
                $stats['repeats']++;
                $stats['repeatcorrect'] += $correct;
            }
            $question['answered']++;
            $question['correct'] += $correct;
            unset($stats, $question);
        }
    }
    foreach ($questions as $domain => $questionids) {
        foreach ($questionids as $versions) {
            foreach ($versions as $question) {
                if ($question['answered'] >= 2) {
                    $bydomain[$domain]['repeatedquestions']++;
                    if ($question['correct'] === $question['answered']) {
                        $bydomain[$domain]['alwayscorrect']++;
                    }
                }
            }
        }
    }
    $covered = 0;
    foreach ($bydomain as $stats) {
        if ($stats['seen'] > 0) {
            $covered++;
        }
        foreach ($totals as $key => $value) {
            $totals[$key] += $stats[$key];
        }
    }

    $percent = static fn(int $number, int $denominator): string =>
        $denominator > 0 ? (string)round(100 * $number / $denominator) . '%' : '—';
    $withCount = static fn(int $number, int $denominator): string =>
        $denominator > 0 ? $percent($number, $denominator) . ' (' . $number . '/' . $denominator . ')' : '—';
    $cards = [
        [$text('Precisión', 'Accuracy'), $percent($totals['correct'], $totals['answered']),
            $text('Aciertos entre las preguntas respondidas.', 'Correct answers among questions answered.')],
        [$text('Cobertura', 'Coverage'), $covered . '/' . count($domains),
            $text('Dominios con preguntas presentadas.', 'Domains with questions presented.')],
        [$text('Retención', 'Retention'), $percent($totals['repeatcorrect'], $totals['repeats']),
            $text('Aciertos al volver a responder la misma pregunta.', 'Correct answers when answering the same question again.')],
        [$text('Consistencia', 'Consistency'), $percent($totals['alwayscorrect'], $totals['repeatedquestions']),
            $text('Preguntas repetidas acertadas en todos sus intentos.', 'Repeated questions answered correctly every time.')],
    ];
    ?>
    <section class="card mt-4 mb-4" aria-labelledby="study-score-domain-metrics">
        <div class="card-body">
            <h2 class="h4" id="study-score-domain-metrics"><?php echo $text('Rendimiento por dominio', 'Performance by Domain'); ?></h2>
            <p><?php echo $text('Datos de hasta 50 informes detallados recientes de Exámenes y Simulación.',
                'Based on up to 50 recent detailed reports from Exams and Simulation.'); ?></p>
            <?php if ($failed): ?>
                <p><?php echo $text('Por ahora no se pudo cargar el historial por dominio.', 'Domain history is currently unavailable.'); ?></p>
            <?php elseif ($covered === 0): ?>
                <p><?php echo $text('Tus métricas aparecerán aquí cuando completes un examen o una simulación con informe detallado.',
                    'Your metrics will appear here after an exam or simulation with a detailed report.'); ?></p>
            <?php else: ?>
                <div class="row">
                    <?php foreach ($cards as [$label, $value, $description]): ?>
                        <div class="col-12 col-sm-6 col-xl-3 mb-3">
                            <div class="border rounded p-3 h-100">
                                <h3 class="h6"><?php echo s($label); ?></h3>
                                <p class="h4"><?php echo s($value); ?></p>
                                <p class="small mb-0"><?php echo s($description); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <caption><?php echo $text('Resultados por cada uno de los seis dominios', 'Results for each of the six domains'); ?></caption>
                        <thead><tr>
                            <th scope="col"><?php echo $text('Dominio', 'Domain'); ?></th>
                            <th scope="col"><?php echo $text('Preguntas distintas vistas', 'Unique questions seen'); ?></th>
                            <th scope="col"><?php echo $text('Respondidas', 'Answered'); ?></th>
                            <th scope="col"><?php echo $text('Sin responder', 'Unanswered'); ?></th>
                            <th scope="col"><?php echo $text('Precisión', 'Accuracy'); ?></th>
                            <th scope="col"><?php echo $text('Retención', 'Retention'); ?></th>
                            <th scope="col"><?php echo $text('Consistencia', 'Consistency'); ?></th>
                        </tr></thead>
                        <tbody>
                            <?php foreach ($bydomain as $domain => $stats): ?>
                                <tr>
                                    <th scope="row"><?php echo s($domains[$domain]); ?></th>
                                    <td><?php echo (int)$stats['seen']; ?></td>
                                    <td><?php echo (int)$stats['answered']; ?></td>
                                    <td><?php echo (int)$stats['unanswered']; ?></td>
                                    <td><?php echo s($withCount($stats['correct'], $stats['answered'])); ?></td>
                                    <td><?php echo s($withCount($stats['repeatcorrect'], $stats['repeats'])); ?></td>
                                    <td><?php echo s($withCount($stats['alwayscorrect'], $stats['repeatedquestions'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <p class="small mb-0"><?php echo $text('Un guion indica que aún faltan respuestas o repeticiones de la misma versión e idioma de una pregunta.',
                    'A dash means more answers or repeat attempts on the same question version and language are needed.'); ?></p>
            <?php endif; ?>
            <p class="mt-3 mb-2"><?php echo $text('Consulta el inventario de simulación para buscar capítulos de fórmulas, categorías de hierbas y parejas Dui Yao en los exámenes publicados.',
                'Use the simulation inventory to find formula chapters, herb categories, and Dui Yao pairs in the published exams.'); ?></p>
            <a class="btn btn-outline-secondary" href="<?php echo $inventory->out(); ?>"><?php echo $text('Ir al inventario en Simulación', 'Find the Inventory in Simulation'); ?></a>
        </div>
    </section>
    <?php
})((bool)($ises ?? $spanish ?? (strpos(strtolower(optional_param('lang', current_language(), PARAM_ALPHAEXT)), 'es') === 0)));
"""


def add_panel(original):
    source = original.decode('utf-8')
    if INCLUDE in source:
        return original
    if source.count(RESULTS) == 1:
        point = source.index(RESULTS)
    else:
        footers = list(FOOTER.finditer(source))
        if len(footers) != 1:
            raise ValueError('No se identificó dónde insertar la vista por dominios.')
        point = footers[0].start('call')
    newline = '\r\n' if '\r\n' in source else '\n'
    return (source[:point] + INCLUDE + newline + source[point:]).encode('utf-8')


def install(page, backups):
    original = page.read_bytes()
    updated = add_panel(original)
    panel = page.parent / FRAGMENT
    contents = PANEL.encode('utf-8')
    existing = panel.read_bytes() if panel.is_file() else None
    if existing is not None and existing != contents:
        raise ValueError(f'Ya existe otra versión de {FRAGMENT}.')
    if updated == original and existing == contents:
        print('YA INSTALADO. My Study Score muestra el rendimiento por dominio.')
        return
    with tempfile.TemporaryDirectory(prefix='.study-score-domains-', dir=page.parent) as temp:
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
        backup = Path(tempfile.mkdtemp(prefix='study-score-domains-', dir=backups)) / page.name
        shutil.copy2(page, backup)
        if page.read_bytes() != original or (panel.read_bytes() if panel.is_file() else None) != existing:
            raise ValueError('La página cambió durante la comprobación.')
        if existing is None:
            os.link(stage / panel.name, panel)
        if updated != original:
            os.replace(stage / page.name, page)
    print('INSTALADO. My Study Score muestra el rendimiento por dominio.')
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
