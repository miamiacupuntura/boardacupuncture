"""Install Smart Study Tools for the Foundations dashboard."""
from contextlib import ExitStack
from pathlib import Path
import argparse
import os
import re
import shutil
import subprocess
import tempfile

EDITS = {'blocks/menu/dashboard-study-actions.php': [("        $urls['tools'] = new moodle_url($guidepath, "
                                              "$guideparams + ['view' => 'zangfutips']);",
                                              "        $urls['tools'] = new "
                                              "moodle_url('/blocks/myprogress/foundations-smart-study-tools.php', "
                                              '$languageparams);')],
 'blocks/menu/live-dashboard-study-actions.js': [('        guide.href = destinationFor(guide.href, area, '
                                                  "'guide', card);",
                                                  '        guide.href = destinationFor(guide.href, area, '
                                                  "'guide', card);\n"
                                                  "        if (area === 'foundations' && "
                                                  'configuration.tools?.url) {\n'
                                                  "            const shortcut = findStack(guide, ['guide', "
                                                  "'tools'])?.buttons.tools;\n"
                                                  '            if (shortcut && !availableLink(shortcut)) '
                                                  '{\n'
                                                  '                const link = '
                                                  "document.createElement('a');\n"
                                                  '                link.className = shortcut.className;\n'
                                                  '                '
                                                  "link.classList.remove('board-hub__action--pending');\n"
                                                  '                link.style.cssText = '
                                                  'shortcut.style.cssText;\n'
                                                  '                link.textContent = '
                                                  'configuration.tools.label;\n'
                                                  '                link.href = configuration.tools.url;\n'
                                                  '                shortcut.replaceWith(link);\n'
                                                  '            } else if (shortcut) {\n'
                                                  '                shortcut.href = '
                                                  'configuration.tools.url;\n'
                                                  '            }\n'
                                                  '        }')],
 'blocks/menu/live-dashboard-study-actions.php': []}

PAGE = r'''<?php
// Study tools for the Foundations board.

require_once(__DIR__ . '/../../config.php');
require_login();

$spanish = preg_match('/^es(?:[_-]|$)/i', optional_param('lang', current_language(), PARAM_ALPHANUMEXT)) === 1;
$language = $spanish ? 'es' : 'en';
$t = static fn(string $en, string $es): string => $spanish ? $es : $en;
$route = '/blocks/myprogress/foundations-smart-study-tools.php';
$guide = static fn(string $view, array $params = [], string $anchor = ''): moodle_url =>
    new moodle_url('/blocks/myprogress/study-guide.php', ['area' => 'foundations', 'view' => $view, 'lang' => $language] + $params, $anchor);
$domains = [
    'assessment' => [
        'title' => $t('Patient Assessment Methods', 'Métodos de evaluación del paciente'),
        'steps' => [
            [$t('Review diagnostic methods', 'Repasar los métodos diagnósticos'),
                $t('Review observation, listening, questioning, and palpation.',
                    'Repasa la observación, la auscultación, el interrogatorio y la palpación.'),
                $guide('introduction', ['section' => 'diagnostic-foundations'])],
            [$t('Practice Domain I', 'Practicar el Dominio I'),
                $t('Use the four examination methods to distinguish relevant findings.',
                    'Usa los cuatro métodos de examen para distinguir los hallazgos relevantes.'),
                $guide('mock', [], 'foundations-domain-I')],
        ],
    ],
    'differentiation' => [
        'title' => $t('Pathomechanisms and Pattern Differentiation', 'Patomecanismos y diferenciación de patrones'),
        'steps' => [
            [$t('Review pattern identification', 'Repasar la identificación de patrones'),
                $t('Compare distinguishing findings before choosing a pattern.',
                    'Compara los hallazgos que distinguen los patrones antes de elegir uno.'),
                $guide('secondary', ['section' => 'pattern-identification'])],
            [$t('Practice Domain II', 'Practicar el Dominio II'),
                $t('Connect the findings to a pattern and its underlying mechanism.',
                    'Relaciona los hallazgos con un patrón y su patomecanismo.'),
                $guide('mock', [], 'foundations-domain-II')],
        ],
    ],
    'planning' => [
        'title' => $t('Treatment Planning', 'Planificación del tratamiento'),
        'steps' => [
            [$t('Review treatment principles', 'Repasar los principios de tratamiento'),
                $t('Review how to choose the treatment principle and prioritize the case.',
                    'Repasa cómo elegir el principio de tratamiento y ordenar las prioridades del caso.'),
                $guide('introduction', ['section' => 'treatment-principles'])],
            [$t('Practice Domain III', 'Practicar el Dominio III'),
                $t('Choose a treatment principle and decide how to assess progress.',
                    'Elige un principio de tratamiento y decide cómo evaluar el progreso.'),
                $guide('mock', [], 'foundations-domain-III')],
        ],
    ],
];
$domain = optional_param('domain', 'assessment', PARAM_ALPHA);
$domain = isset($domains[$domain]) ? $domain : 'assessment';
$params = ['lang' => $language, 'domain' => $domain];
$title = $t('Smart Study Tools · Foundations', 'Herramientas de estudio · Foundations');
$dashboard = new moodle_url('/my/', ['level' => 'board', 'lang' => $language], 'board-level-foundations');
$alternate = new moodle_url($route, array_replace($params, ['lang' => $spanish ? 'en' : 'es']));
$tools = [
    [
        $t('Zang Fu Pattern Comparison', 'Comparación de patrones Zang Fu'),
        $t('Compare clinical findings, tongue, and pulse by organ.',
            'Compara los hallazgos clínicos, la lengua y el pulso por órgano.'),
        $guide('comparison', [], 'zang-fu-patterns-tips'),
    ],
    [
        $t('Clinical Cases', 'Casos clínicos'),
        $t('Apply what you reviewed to patient scenarios.', 'Aplica lo que repasaste a casos de pacientes.'),
        $guide('quiz', [], 'foundations-clinical-cases'),
    ],
    [
        $t('Audio Review', 'Repaso en audio'),
        $t('Browse the audio catalog by topic.', 'Explora el catálogo de audios por tema.'),
        $guide('audio'),
    ],
    [
        $t('Exam Blueprint', 'Temario del examen'),
        $t('See the three domains and how much each counts on the exam.',
            'Consulta los tres dominios y el peso de cada uno en el examen.'),
        $guide('simulation', ['mode' => 'blueprint']),
    ],
];
if (is_readable(__DIR__ . '/foundations-study-score.php')) {
    $tools[] = [
        $t('My Study Score', 'Mi puntuación de estudio'),
        $t('See your domain results and what to review next.',
            'Consulta tus resultados por dominio y qué repasar después.'),
        new moodle_url('/blocks/myprogress/foundations-study-score.php', ['lang' => $language]),
    ];
}
if (is_readable(__DIR__ . '/../menu/foundations-board-history.php')) {
    $tools[] = [
        $t('Exam History', 'Historial de exámenes'),
        $t('Find your previous results and reopen activities.',
            'Consulta tus resultados anteriores y vuelve a abrir las actividades.'),
        new moodle_url('/blocks/menu/foundations-board-history.php', ['lang' => $language]),
    ];
}

$PAGE->set_url(new moodle_url($route, $params));
$PAGE->set_context(context_system::instance());
$PAGE->set_pagelayout('standard');
$PAGE->set_title($title);
$PAGE->set_heading($title);
echo $OUTPUT->header();
?>
<style>
.foundations-tools{max-width:1050px;margin:1.5rem auto;color:#12314a}
.foundations-tools__nav,.foundations-tools__choices{display:flex;flex-wrap:wrap;gap:.55rem;margin:0 0 1rem}
.foundations-tools__nav a,.foundations-tools__choices a{border:1px solid #acc9d5;background:#fff;color:#075d54;padding:.5rem .7rem;border-radius:8px;font-weight:650}
.foundations-tools__choices a[aria-current]{background:#0b7165;color:#fff}
.foundations-tools__panel{background:#fff;border:1px solid #c8dedf;border-top:4px solid #087b70;border-radius:12px;padding:clamp(.9rem,3vw,1.4rem);margin-bottom:1rem}
.foundations-tools__panel h2{color:inherit;font-size:clamp(1.3rem,3vw,1.7rem);margin:0 0 .75rem}
.foundations-tools__panel h3{color:inherit;font-size:1.04rem;margin:0 0 .65rem}
.foundations-tools__grid{list-style:none;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.65rem;margin:0;padding:0}
.foundations-tools__grid a{display:flex;align-items:start;justify-content:space-between;gap:.65rem;height:100%;border:1px solid #c8dbe4;border-radius:8px;background:#f4f8fa;color:inherit;padding:.75rem;text-decoration:none}
.foundations-tools__grid a:hover{background:#e8f5f1;border-color:#82b8b0}
.foundations-tools__grid small{display:block;margin-top:.3rem;color:#405d73;line-height:1.45}
.foundations-tools a:focus-visible{outline:2px solid #086e64;outline-offset:2px}
@media(max-width:600px){.foundations-tools__grid{grid-template-columns:minmax(0,1fr)}}
</style>
<section class="foundations-tools" lang="<?php echo s($language); ?>" aria-label="<?php echo s($title); ?>">
    <nav class="foundations-tools__nav" aria-label="<?php echo $t('Navigation', 'Navegación'); ?>">
        <a href="<?php echo $dashboard->out(); ?>">← <?php echo $t('Dashboard', 'Panel principal'); ?></a>
        <a href="<?php echo $alternate->out(); ?>" hreflang="<?php echo $spanish ? 'en' : 'es'; ?>"><?php echo $t('Español', 'English'); ?></a>
    </nav>
    <section class="foundations-tools__panel" id="study-plan" aria-labelledby="foundations-study-plan-title">
        <h2 id="foundations-study-plan-title"><?php echo $t('Study by Domain', 'Estudia por dominio'); ?></h2>
        <nav class="foundations-tools__choices" aria-label="<?php echo $t('Choose a domain', 'Elige un dominio'); ?>">
            <?php foreach ($domains as $key => $item): ?>
                <a href="<?php echo (new moodle_url($route, array_replace($params, ['domain' => $key]), 'study-plan'))->out(); ?>"
                   <?php if ($domain === $key) { echo 'aria-current="page"'; } ?>><?php echo s($item['title']); ?></a>
            <?php endforeach; ?>
        </nav>
        <ul class="foundations-tools__grid">
            <?php foreach ($domains[$domain]['steps'] as [$label, $description, $url]): ?>
                <li><a href="<?php echo $url->out(); ?>">
                    <span><strong><?php echo s($label); ?></strong><small><?php echo s($description); ?></small></span>
                    <span aria-hidden="true">›</span>
                </a></li>
            <?php endforeach; ?>
        </ul>
    </section>
    <section class="foundations-tools__panel" aria-labelledby="foundations-tools-title">
        <h2 id="foundations-tools-title"><?php echo $t('Practice and Progress', 'Práctica y progreso'); ?></h2>
        <ul class="foundations-tools__grid">
            <?php foreach ($tools as [$label, $description, $url]): ?>
                <li><a href="<?php echo $url->out(); ?>">
                    <span><strong><?php echo s($label); ?></strong><small><?php echo s($description); ?></small></span>
                    <span aria-hidden="true">›</span>
                </a></li>
            <?php endforeach; ?>
        </ul>
    </section>
</section>
<?php
echo $OUTPUT->footer();
'''


def install(moodle, backups):
    changes = {}
    for name, replacements in EDITS.items():
        path = moodle / name
        original = path.read_bytes()
        newline = '\r\n' if b'\r\n' in original else '\n'
        updated = original.decode('utf-8').replace('\r\n', '\n')
        for old, new in replacements:
            if updated.count(new) == 1:
                continue
            if updated.count(old) != 1:
                raise SystemExit(f'No se reconoció la versión de {name}. No se cambiaron archivos.')
            updated = updated.replace(old, new, 1)
        if name.endswith('/live-dashboard-study-actions.php'):
            pattern = r"(live-dashboard-study-actions\.js', \['v' => )(\d+)"
            updated, count = re.subn(pattern, lambda match: match[1] + str(max(33, int(match[2]))), updated)
            if count != 1:
                raise SystemExit('No se reconoció la versión del dashboard.')
        updated = updated.replace('\n', newline).encode('utf-8')
        if original != updated:
            changes[path] = updated

    page = moodle / 'blocks/myprogress/foundations-smart-study-tools.php'
    if not page.exists() or page.read_bytes() != PAGE.encode('utf-8'):
        changes = {page: PAGE.encode('utf-8'), **changes}
    if not changes:
        print('Smart Study Tools de Foundations ya está instalado.')
        return
    with ExitStack() as stack:
        drafts = {}
        for path, data in changes.items():
            folder = Path(stack.enter_context(tempfile.TemporaryDirectory(dir=path.parent)))
            draft = folder / path.name
            draft.write_bytes(data)
            source = path if path.is_file() else moodle / 'blocks/myprogress/study-guide.php'
            info = source.stat()
            os.chown(draft, info.st_uid, info.st_gid)
            shutil.copymode(source, draft)
            if draft.suffix == '.php':
                subprocess.run(['php', '-l', str(draft)], check=True)
            drafts[path] = draft
        backup = Path(tempfile.mkdtemp(prefix='foundations-smart-study-tools-', dir=backups))
        completed = []
        try:
            for path, draft in drafts.items():
                if path.exists():
                    shutil.copy2(path, backup / path.name)
                os.replace(draft, path)
                completed.append(path)
        except OSError:
            for path in reversed(completed):
                original = backup / path.name
                if original.is_file():
                    shutil.copy2(original, path)
                else:
                    path.unlink()
            raise
    print(f'Smart Study Tools de Foundations instalado. Respaldo en {backup}')


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--moodle', type=Path, default=Path('/var/www/html/moodle'))
    parser.add_argument('--backups', type=Path, default=Path('/var/backups'))
    args = parser.parse_args()
    install(args.moodle.resolve(), args.backups.resolve())
