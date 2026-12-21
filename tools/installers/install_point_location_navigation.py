"""Install the Foundations-style Point Location toolbar and preserve the original catalog."""
import argparse
from contextlib import ExitStack
import os
import re
from pathlib import Path
import shutil
import subprocess
import tempfile


EDITS = {'blocks/menu/dashboard-study-actions.php': [("        $urls['tools'] = new "
                                              "moodle_url('/blocks/myprogress/point-location-reference.php');",
                                              "        $urls['tools'] = new moodle_url($guidepath, "
                                              "$guideparams + ['view' => 'archive']);")],
 'blocks/menu/live-dashboard-study-actions.js': [("if (area === 'foundations' && configuration.tools?.url) {",
                                                  "if (['foundations', 'pointlocation'].includes(area) && "
                                                  'configuration.tools?.url) {')],
 'blocks/menu/live-dashboard-study-actions.php': [],
 'blocks/myprogress/study-guide.php': []}

FILES = {'point-location-board-track.css': 'html[data-point-location-track="board"] :is(\n'
                                   '    #learning-paths,\n'
                                   '    #continuing-education-plan,\n'
                                   '    #continuing-education-alignment,\n'
                                   '    #continuing-education-exam,\n'
                                   '    #continuing-education-mock-exam,\n'
                                   '    #sgv2-formb,\n'
                                   '    #channels-chapter-continuing-education,\n'
                                   '    #channels-continuing-education-plan,\n'
                                   '    #channels-continuing-education-exam,\n'
                                   '    #pc-continuing-reading,\n'
                                   '    #pc-continuing-education-mock,\n'
                                   '    .chapter-ce-status,\n'
                                   '    .continuing-education,\n'
                                   '    .continuing-plan,\n'
                                   '    .ce-certificate-preview,\n'
                                   '    .ce-exam-status,\n'
                                   '    .ce-boundary,\n'
                                   '    .ce-path,\n'
                                   '    .continuing,\n'
                                   '    .continuing-exam\n'
                                   '),\n'
                                   'html[data-point-location-track="board"] a:is(\n'
                                   '    [href^="#continuing-education-"],\n'
                                   '    [href="#learning-paths"],\n'
                                   '    [href="#sgv2-formb"],\n'
                                   '    [href^="#channels-continuing-education-"],\n'
                                   '    [href="#channels-chapter-continuing-education"],\n'
                                   '    [href^="#pc-continuing-"],\n'
                                   '    [href*="continuing-education.html"],\n'
                                   '    [href*="track=continuing-education"]\n'
                                   '),\n'
                                   'html[data-point-location-track="board"] li:has(> a:is(\n'
                                   '    [href^="#continuing-education-"],\n'
                                   '    [href="#learning-paths"],\n'
                                   '    [href="#sgv2-formb"],\n'
                                   '    [href^="#channels-continuing-education-"],\n'
                                   '    [href="#channels-chapter-continuing-education"],\n'
                                   '    [href^="#pc-continuing-"],\n'
                                   '    [href*="continuing-education.html"],\n'
                                   '    [href*="track=continuing-education"]\n'
                                   ')) {\n'
                                   '    display: none !important;\n'
                                   '}\n',
 'point-location-board-track.js': '(() => {\n'
                                  '    const page = new URL(location.href);\n'
                                  "    if (page.searchParams.get('track') !== 'board') return;\n"
                                  "    document.documentElement.dataset.pointLocationTrack = 'board';\n"
                                  '\n'
                                  "    const guideRoot = page.pathname.split('/study-guide/')[0] + "
                                  "'/study-guide/';\n"
                                  '    const chapters = new Set([\n'
                                  "        'index.html', 'channel-pathways/', "
                                  "'channel-pathways/index.html',\n"
                                  "        'point-contraindications/', "
                                  "'point-contraindications/index.html',\n"
                                  '    ].map(path => guideRoot + path));\n'
                                  '\n'
                                  '    const linkToBoard = link => {\n'
                                  "        const href = link.getAttribute('href');\n"
                                  "        if (!href || href.startsWith('#')) return;\n"
                                  '        const target = new URL(href, page);\n'
                                  '        if (target.origin !== page.origin || '
                                  "!chapters.has(target.pathname) || target.searchParams.has('track')) "
                                  'return;\n'
                                  "        target.searchParams.set('track', 'board');\n"
                                  "        if (!target.searchParams.has('lang') && "
                                  "document.documentElement.lang.startsWith('es')) {\n"
                                  "            target.searchParams.set('lang', 'es');\n"
                                  '        }\n'
                                  '        link.href = target.href;\n'
                                  '    };\n'
                                  "    document.addEventListener('DOMContentLoaded', () => {\n"
                                  "        document.querySelectorAll('a[href]').forEach(linkToBoard);\n"
                                  '    }, {once: true});\n'
                                  "    document.addEventListener('click', event => {\n"
                                  "        const link = event.target.closest?.('a[href]');\n"
                                  '        if (link) linkToBoard(link);\n'
                                  '    }, {capture: true});\n'
                                  '})();\n'}

LEGACY_TOOLS = "if (area === 'foundations' && configuration.tools?.url) {"

NEW_TOOLS = "if (['foundations', 'pointlocation'].includes(area) && configuration.tools?.url) {"

POINT_ONLY_BLOCK = "        if (area === 'pointlocation' && configuration.tools?.url) {\n            const shortcut = findStack(guide, ['guide', 'tools'])?.buttons.tools;\n            if (shortcut && !availableLink(shortcut)) {\n                const link = document.createElement('a');\n                link.className = shortcut.className;\n                link.classList.remove('board-hub__action--pending');\n                link.style.cssText = shortcut.style.cssText;\n                link.textContent = configuration.tools.label;\n                link.href = configuration.tools.url;\n                shortcut.replaceWith(link);\n            } else if (shortcut) {\n                shortcut.href = configuration.tools.url;\n            }\n        }"


BOARD_PAGE = r'''<?php
// Point Location Board Review dashboard.

defined('MOODLE_INTERNAL') || die();

$spanish = optional_param('lang', 'en', PARAM_ALPHA) === 'es';
$language = $spanish ? 'es' : 'en';
$suffix = $spanish ? '-es' : '';
$label = static fn(string $english, string $translated): string => $spanish ? $translated : $english;
$route = '/blocks/myprogress/study-guide.php';
$pageurl = new moodle_url($route, ['area' => $areaid, 'view' => 'library', 'lang' => $language]);
$languageurl = clone $pageurl;
$languageurl->param('lang', $spanish ? 'en' : 'es');
$courseurl = static fn(int $id): moodle_url => new moodle_url('/course/view.php', ['id' => $id]);
$boardparams = $areaid === 'pointlocation' ? ['track' => 'board', 'lang' => $language] : [];

$module = [
    'title' => $label('Acupuncture & Point Location', 'Acupuntura y localización de puntos'),
    'exam' => 34,
    'simulation' => 40,
    'notes' => $courseurl(94),
];

$main = [];
foreach ($area['chapters'] as $chapter) {
    $url = new moodle_url($chapter['path'], $boardparams);
    if ($chapter['anchor'] !== '') {
        $url->set_anchor($chapter['anchor']);
    }
    $main[] = [$chapter['title'], $chapter['description'], $url];
}
$secondary = [[
    $label('Exam Key', 'Material de referencia del examen'),
    '',
    $module['notes'],
]];

$pathways = '/study-guide/channel-pathways/index.html';
$safety = '/study-guide/point-contraindications/index.html';
$comparison = [[
    $label('Regional risk comparison', 'Comparación de riesgos por región'),
    '',
    new moodle_url($safety, $boardparams, 'objective-11'),
]];
$secondary[] = [
    $label('Points by Pattern', 'Puntos por patrón'),
    '',
    new moodle_url('/blocks/myprogress/point-location-reference.php', ['lang' => $language]),
];
$secondary[] = [
    $label('Acupuncture & Point Location Board Guideline', 'Guía del Board de acupuntura y localización de puntos'),
    '',
    new moodle_url("/study-guide/guidelines/acupuncture-point-location{$suffix}.html", ['return' => $pageurl->out(false)]),
];
$practice = [
    [$label('Channel Pathway Flashcards', 'Tarjetas de recorridos de canales'), '',
        new moodle_url($pathways, $boardparams, 'pathway-flashcards')],
    [$label('Point Contraindications Flashcards', 'Tarjetas de contraindicaciones de puntos'), '',
        new moodle_url($safety, $boardparams, 'flashcards')],
];
$quiz[] = [
    $label('Point Contraindications Quick Check', 'Evaluación breve de contraindicaciones de puntos'),
    $label('12 review questions', '12 preguntas de repaso'),
    new moodle_url($safety, $boardparams, 'quick-check'),
];
$mock[] = [
    $label('Channel Pathways Board Mock Exams', 'Simulacros de recorridos de canales'),
    '',
    new moodle_url($pathways, $boardparams, 'board-level-exam'),
];

$groups = [
    'main' => [$label('Main Study Guide', 'Guía principal'), $main],
    'comparison' => [$label('Comparison', 'Comparaciones'), $comparison],
    'secondary' => [$label('Secondary Study Guide', 'Guía de estudio complementaria'), $secondary],
    'practice' => [$label('Flash Card', 'Práctica con tarjetas'), $practice],
    'quiz' => [$label('Quiz', 'Cuestionarios'), $quiz],
    'mock' => [$label('Domain Exam', 'Examen por dominio'), $mock],
    'exams' => [$label('Exams', 'Exámenes'), [
        [$label('Open Board Exams', 'Abrir exámenes del Board'), '', $courseurl($module['exam'])],
    ]],
    'simulation' => [$label('Simulation', 'Simulación'), [
        [$label('Open Board Simulation', 'Abrir simulación del Board'), '', $courseurl($module['simulation'])],
    ]],
];

$title = $module['title'] . ' · ' . $label('Board Review', 'Repaso del Board');
$PAGE->set_url($pageurl);
$PAGE->set_context(context_system::instance());
$PAGE->set_pagelayout('standard');
$PAGE->set_title($title);
$PAGE->set_heading($title);

echo $OUTPUT->header();
?>
<style>
.module-library{max-width:1120px;margin:20px auto;padding:clamp(12px,2vw,24px);border:1px solid #b6d7d2;border-radius:14px;background:#f4faf9;color:#17364a;font-family:system-ui,sans-serif}
.module-library__header{display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:18px}
.module-library__header h2{margin:0;font-size:clamp(1.25rem,2vw,1.6rem)}
.module-library__nav{display:flex;flex-wrap:wrap;gap:8px}
.module-library__nav a{padding:9px 13px;border:1px solid #c5d7e2;border-radius:8px;background:#fff;color:inherit;font-weight:700;text-decoration:none}
.module-library__grid{display:grid;grid-template-columns:minmax(0,1fr);gap:12px}
.module-library__panel{min-width:0;padding:15px;border:1px solid #b9d4e2;border-top:4px solid #087d75;border-radius:12px;background:#fff}
.module-library__panel[data-section="quiz"]{border-top-color:#7652a5}
.module-library__panel[data-section="exams"]{border-top-color:#2563eb}
.module-library__panel[data-section="simulation"]{border-top-color:#d75109}
.module-library__panel h3{margin:0 0 10px;font-size:1.05rem}
.module-library__panel h3:last-child{margin-bottom:0}
.module-library__panel ul{display:grid;gap:7px;margin:0;padding:0;list-style:none}
.module-library__resource{display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:center;gap:0 9px;padding:9px 10px;border:1px solid #c5d7e2;border-radius:8px;background:#f5f8fa;color:#17364a;overflow-wrap:anywhere;text-decoration:none}
.module-library__resource small{grid-column:1;color:#48637a;font-size:.88em}
.module-library__resource > span{grid-column:2;grid-row:1 / span 2;font-weight:700}
.module-library a:hover{border-color:#087d75;background:#eaf6f4;color:#075d56;text-decoration:none}
.module-library a:focus-visible{outline:2px solid #185cca;outline-offset:2px}
@media(min-width:761px){.module-library__grid{grid-template-columns:repeat(3,minmax(0,1fr))}}
[data-point-location-dashboard]{max-width:1120px}
[data-point-location-dashboard] .module-library__grid{align-items:start}
[data-point-location-dashboard] .module-library__panel{scroll-margin-top:5rem}
[data-point-location-dashboard] .module-library__panel[data-section="quiz"],
[data-point-location-dashboard] .module-library__panel[data-section="exams"],
[data-point-location-dashboard] .module-library__panel[data-section="simulation"]{border-top-color:#087d75}
[data-point-location-dashboard] .module-library__panel h3{font-weight:700}
@media(min-width:761px){
    [data-point-location-dashboard] .module-library__panel[data-section="main"]{grid-row:span 2}
}
</style>
<main class="module-library" data-point-location-dashboard lang="<?php echo s($language); ?>" aria-labelledby="module-library-title">
    <header class="module-library__header">
        <h2 id="module-library-title"><?php echo s($title); ?></h2>
        <nav class="module-library__nav" aria-label="<?php echo s($label('Navigation', 'Navegación')); ?>">
            <a href="<?php echo $languageurl->out(); ?>" lang="<?php echo $spanish ? 'en' : 'es'; ?>">
                <?php echo $spanish ? 'English' : 'Español'; ?>
            </a>
            <a href="<?php echo (new moodle_url('/my/'))->out(); ?>"><?php echo s($label('Dashboard', 'Panel principal')); ?></a>
        </nav>
    </header>
    <div class="module-library__grid">
        <?php foreach ($groups as $id => [$heading, $links]): ?>
            <?php if (!$links && in_array($id, ['practice', 'quiz', 'mock'], true)) { continue; } ?>
            <section class="module-library__panel" data-section="<?php echo s($id); ?>"
                     aria-labelledby="module-library-<?php echo s($id); ?>">
                <h3 id="module-library-<?php echo s($id); ?>"><?php echo s($heading); ?></h3>
                <?php if ($links): ?>
                    <ul>
                        <?php foreach ($links as [$name, $description, $url]): ?>
                            <li><a class="module-library__resource" href="<?php echo $url->out(); ?>">
                                <strong><?php echo s($name); ?></strong>
                                <?php if ($description !== ''): ?>
                                    <small><?php echo s($description); ?></small>
                                <?php endif; ?>
                                <span aria-hidden="true">›</span>
                            </a></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
    </div>
</main>
<?php
echo $OUTPUT->footer();
'''

POINT_LOCATION_ROUTE = "// Point Location keeps the catalog below for the Smart Study Tools archive.\nif ($areaid === 'pointlocation' && in_array(optional_param('view', '', PARAM_ALPHA), ['', 'library'], true)) {\n    require(__DIR__ . '/point-location-board-dashboard.php');\n    return;\n}"



POINT_NAVIGATION_CSS = '\nhtml.has-point-location-navigation {\n    scroll-padding-top: var(--point-location-navigation-height, 90px);\n}\n.herbology-navigation.point-location-navigation {\n    position: sticky;\n    top: 0;\n    z-index: 30;\n    max-width: 1120px;\n}\n.point-location-navigation .board-navigation-language {\n    position: static;\n    margin: 0;\n    width: auto;\n}\nhtml.has-point-location-navigation:has(.point-location-navigation button.board-navigation-language)\n    :is(#sgv2-introduction, #pc-introduction) .chapter-language-toggle {\n    display: none;\n}\n@media (max-width: 640px) {\n    .point-location-navigation.herbology-navigation {\n        align-items: center;\n        flex-wrap: nowrap;\n        gap: .45rem;\n    }\n    .point-location-navigation .herbology-navigation__links {\n        flex-wrap: nowrap;\n        overflow-x: auto;\n        scrollbar-width: thin;\n        white-space: nowrap;\n    }\n}\n'

POINT_NAVIGATION_EDITS = [
    (r'/\/study-guide\/(?:channel-pathways|point-contraindications)\/(?:index\.html)?$/',
     r'/\/study-guide\/(?:index\.html|(?:channel-pathways|point-contraindications)\/(?:index\.html)?)$/'),
    ("""    const isPointChapter = pointChapter(page);""",
     """    const isPointChapter = pointChapter(page);
    const isChannelsChapter = isPointChapter && /\\/study-guide\\/index\\.html$/.test(page.pathname);"""),
    ("""        if (moduleArea === 'pointlocation' && pointChapter(url)""",
     """        if (moduleArea === 'pointlocation' && url.pathname.endsWith(guide)
                && url.searchParams.get('area') === moduleArea && url.searchParams.get('view') === 'archive') return url;
        if (moduleArea === 'pointlocation' && pointChapter(url)"""),
    ("""        main.prepend(toolbar);""",
     """        if (isChannelsChapter) main.before(toolbar);
        else main.prepend(toolbar);"""),
    ("""        toolbar.classList.add('board-navigation-sticky');""",
     """        toolbar.classList.add('board-navigation-sticky', 'point-location-navigation');
        document.documentElement.classList.add('has-point-location-navigation');
        new ResizeObserver(() => {
            document.documentElement.style.setProperty('--point-location-navigation-height',
                `${toolbar.offsetHeight + 8}px`);
        }).observe(toolbar);
        if (isChannelsChapter) {
            const language = nav.querySelector('.board-navigation-language');
            const chapterToggle = () => {
                const hero = location.hash.startsWith('#pc-') || !main.getClientRects().length
                    ? '#pc-introduction' : '#sgv2-introduction';
                return document.querySelector(`${hero} .chapter-language-toggle`);
            };
            const nativeToggle = chapterToggle();
            if (nativeToggle && language?.matches('a')) {
                const toggle = document.createElement('button');
                toggle.type = 'button';
                toggle.className = 'board-navigation-language';
                toggle.addEventListener('click', () => chapterToggle()?.click());
                language.replaceWith(toggle);
                const updateLanguage = () => {
                    const es = document.documentElement.lang.toLowerCase().startsWith('es');
                    updateChapterLanguage(es);
                    toggle.textContent = es ? 'English' : 'Español';
                    toggle.lang = es ? 'en' : 'es';
                };
                const observer = new MutationObserver(updateLanguage);
                observer.observe(document.documentElement, {attributes: true, attributeFilter: ['lang']});
                document.addEventListener('DOMContentLoaded', () => {
                    if (page.searchParams.get('lang') === 'es' && document.documentElement.lang !== 'es') {
                        chapterToggle()?.click();
                    }
                    updateLanguage();
                }, {once: true});
                queueMicrotask(updateLanguage);
            }
        }"""),
    ("""            primary.textContent = es ? '← Volver a la página anterior' : '← Back to previous page';""",
     """            primary.textContent = es ? '← Atrás' : '← Back';
            const destination = new URL(primary.href);
            if (destination.pathname.endsWith(guide)) {
                destination.searchParams.set('lang', es ? 'es' : 'en');
                primary.href = destination.href;
            }"""),
]


def update_navigation(source):
    for old, new in POINT_NAVIGATION_EDITS:
        if new in source:
            continue
        if old not in source:
            raise SystemExit('No se reconoció la barra compartida de Foundations. No se cambiaron archivos.')
        source = source.replace(old, new, 1)
    return source


def install(moodle, guide, backups):
    changes = {}
    boardpath = moodle / 'blocks/myprogress/point-location-board-dashboard.php'
    boarddata = BOARD_PAGE.encode('utf-8')
    if not boardpath.is_file() or boardpath.read_bytes() != boarddata:
        changes[boardpath] = (boarddata, moodle / 'blocks/myprogress/study-guide.php')
    navigation = (guide / 'comparisons/herbology-quiz-origin.js').resolve()
    oldjs = navigation.read_bytes()
    newline = '\r\n' if b'\r\n' in oldjs else '\n'
    newjs = update_navigation(oldjs.decode('utf-8').replace('\r\n', '\n'))
    newjs = newjs.replace('\n', newline).encode('utf-8')
    if newjs != oldjs:
        changes[navigation] = (newjs, navigation)
    for filename, contents in FILES.items():
        if filename.endswith('.css'):
            contents += POINT_NAVIGATION_CSS
        target = guide / filename
        data = contents.encode('utf-8')
        if not target.exists() or target.read_bytes() != data:
            changes[target] = (data, guide / 'index.html')

    for name in ['index.html', 'channel-pathways/index.html', 'point-contraindications/index.html']:
        target = (guide / name).resolve()
        original = target.read_bytes()
        chapter = original.replace(
            b'/study-guide/point-location-board-track.css?v=1',
            b'/study-guide/point-location-board-track.css?v=2',
        )
        if b'/study-guide/point-location-board-track.css?v=2' not in chapter:
            tags = (b'<script src="/study-guide/point-location-board-track.js?v=1"></script>\n'
                    b'<link rel="stylesheet" href="/study-guide/point-location-board-track.css?v=2">\n')
            chapter = chapter.replace(b'</head>', tags + b'</head>', 1)
        chapter, count = re.subn(
            rb'((?:/study-guide/|\.\./)?comparisons/herbology-quiz-origin\.js)(?:\?[^"\']*)?(?=["\'])',
            rb'\1?v=point-location-navigation-1',
            chapter,
        )
        if not count:
            tag = b'<script defer src="/study-guide/comparisons/herbology-quiz-origin.js?v=point-location-navigation-1"></script>\n'
            chapter = chapter.replace(b'</head>', tag + b'</head>', 1)
        if b'herbology-quiz-origin.js?v=point-location-navigation-1' not in chapter:
            raise SystemExit(f'No se encontró dónde insertar la barra en {name}. No se cambiaron archivos.')
        if chapter != original:
            changes[target] = (chapter, target)

    for name, edits in EDITS.items():
        target = (moodle / name).resolve()
        original = target.read_bytes()
        newline = '\r\n' if b'\r\n' in original else '\n'
        text = original.decode('utf-8').replace('\r\n', '\n')
        if name == 'blocks/myprogress/study-guide.php' and POINT_LOCATION_ROUTE not in text:
            area_lookup = r"(?m)^(\s*\$area\s*=\s*\$areas\[\s*\$areaid\s*\]\s*;)[ \t]*(?=\n)"
            text, count = re.subn(area_lookup, lambda match: match[1] + '\n\n' + POINT_LOCATION_ROUTE, text)
            if count != 1:
                raise SystemExit('No se encontró la selección de Point Location en study-guide.php.')
        if name.endswith('/live-dashboard-study-actions.js') and LEGACY_TOOLS not in text and NEW_TOOLS not in text and POINT_ONLY_BLOCK not in text:
            anchor = "        guide.href = destinationFor(guide.href, area, 'guide', card);"
            if text.count(anchor) != 1:
                raise SystemExit('No se reconoció la navegación del dashboard.')
            text = text.replace(anchor, anchor + "\n" + POINT_ONLY_BLOCK, 1)
        if name.endswith('/live-dashboard-study-actions.js') and POINT_ONLY_BLOCK in text:
            edits = []
        for old, new in edits:
            if text.count(new) == 1:
                continue
            if text.count(old) != 1:
                raise SystemExit(f'No se reconoció la versión de {name}. No se cambiaron archivos.')
            text = text.replace(old, new, 1)
        if name.endswith('/live-dashboard-study-actions.php'):
            pattern = r"(live-dashboard-study-actions\.js', \['v' => )(\d+)"
            text, count = re.subn(pattern, lambda match: match[1] + str(max(34, int(match[2]))), text)
            if count != 1:
                raise SystemExit('No se reconoció la versión del dashboard.')
        content = text.replace('\n', newline).encode('utf-8')
        if original != content:
            changes[target] = (content, target)

    if not changes:
        print('La barra de Point Location ya está actualizada.')
        return
    backup = Path(tempfile.mkdtemp(prefix='point-location-dashboard-', dir=backups))
    with ExitStack() as stack:
        drafts = {}
        snapshots = {}
        for counter, (target, (content, template)) in enumerate(changes.items()):
            if target.exists():
                snapshot = backup / f'{counter}-{target.name}'
                shutil.copy2(target, snapshot)
                snapshots[target] = snapshot
            folder = Path(stack.enter_context(tempfile.TemporaryDirectory(dir=target.parent)))
            draft = folder / target.name
            draft.write_bytes(content)
            info = template.stat()
            os.chown(draft, info.st_uid, info.st_gid)
            shutil.copymode(template, draft)
            if draft.suffix == '.php':
                subprocess.run(['php', '-l', str(draft)], check=True)
            drafts[target] = draft
        changed = []
        try:
            for target, draft in drafts.items():
                os.replace(draft, target)
                changed.append(target)
        except OSError:
            for target in reversed(changed):
                if target in snapshots:
                    shutil.copy2(snapshots[target], target)
                else:
                    target.unlink()
            raise
    print(f'Barra de Point Location instalada. Respaldo en {backup}')


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--moodle', type=Path, default=Path('/var/www/html/moodle'))
    parser.add_argument('--guide', type=Path)
    parser.add_argument('--backups', type=Path, default=Path('/var/backups'))
    args = parser.parse_args()
    public = Path('/var/www/acupuncturetests-study-guide/current')
    guide = args.guide or (public if public.is_dir() else args.moodle / 'study-guide')
    install(args.moodle.resolve(), guide.resolve(), args.backups.resolve())
