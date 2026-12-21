"""Install the Point Location Board dashboard and preserve the original catalog as Smart Study Tools."""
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
 'blocks/myprogress/study-guide.php': [("$showconstruction = optional_param('view', '', PARAM_ALPHA) === "
                                        "'construction';",
                                        "$requestedview = optional_param('view', '', PARAM_ALPHA);\n"
                                        "$showconstruction = $requestedview === 'construction';\n"
                                        "$showpointarchive = $areaid === 'pointlocation' && $requestedview "
                                        "=== 'archive';"),
                                       ("in_array(optional_param('view', '', PARAM_ALPHA), ['', 'library'], "
                                        'true)',
                                        "in_array($requestedview, ['', 'library'], true)"),
                                       ('if ($showconstruction) {\n'
                                        "    $pageurl->param('view', 'construction');\n"
                                        '}',
                                        'if ($showconstruction) {\n'
                                        "    $pageurl->param('view', 'construction');\n"
                                        '} elseif ($showpointarchive) {\n'
                                        "    $pageurl->param('view', 'archive');\n"
                                        '}')],
 'blocks/myprogress/subject-study-library.php': [('$courseurl = static fn(int $id): moodle_url => new '
                                                  "moodle_url('/course/view.php', ['id' => $id]);",
                                                  '$courseurl = static fn(int $id): moodle_url => new '
                                                  "moodle_url('/course/view.php', ['id' => $id]);\n"
                                                  "$boardparams = $areaid === 'pointlocation' ? ['track' => "
                                                  "'board', 'lang' => $language] : [];"),
                                                 ("new moodle_url($chapter['path']);",
                                                  "new moodle_url($chapter['path'], $boardparams);"),
                                                 ('            <a href="<?php echo (new '
                                                  "moodle_url('/study-guide/continuing-education.html'))->out(); "
                                                  '?>">\n'
                                                  "                <?php echo s($label('Continuing "
                                                  "Education', 'Educación continua')); ?>\n"
                                                  '            </a>',
                                                  "            <?php if ($areaid !== 'pointlocation'): ?>\n"
                                                  '                <a href="<?php echo (new '
                                                  "moodle_url('/study-guide/continuing-education.html'))->out(); "
                                                  '?>">\n'
                                                  "                    <?php echo s($label('Continuing "
                                                  "Education', 'Educación continua')); ?>\n"
                                                  '                </a>\n'
                                                  '            <?php endif; ?>'),
                                                 ("new moodle_url($pathways . '#pathway-flashcards')",
                                                  'new moodle_url($pathways, $boardparams, '
                                                  "'pathway-flashcards')"),
                                                 ("new moodle_url($pathways . '#board-level-exam')",
                                                  'new moodle_url($pathways, $boardparams, '
                                                  "'board-level-exam')"),
                                                 ("new moodle_url($safety . '#objective-11')",
                                                  "new moodle_url($safety, $boardparams, 'objective-11')"),
                                                 ("new moodle_url($safety . '#flashcards')",
                                                  "new moodle_url($safety, $boardparams, 'flashcards')"),
                                                 ("new moodle_url($safety . '#quick-check')",
                                                  "new moodle_url($safety, $boardparams, 'quick-check')"),
                                                 ('<main class="module-library" lang="<?php echo '
                                                  's($language); ?>" aria-labelledby="module-library-title">',
                                                  '<main class="module-library"<?php if ($areaid === '
                                                  "'pointlocation') { echo ' data-point-location-dashboard'; "
                                                  '} ?>\n'
                                                  '      lang="<?php echo s($language); ?>" '
                                                  'aria-labelledby="module-library-title">'),
                                                 ('@media(min-width:761px){.module-library__grid{grid-template-columns:repeat(3,minmax(0,1fr))}}',
                                                  '@media(min-width:761px){.module-library__grid{grid-template-columns:repeat(3,minmax(0,1fr))}}\n'
                                                  '[data-point-location-dashboard]{max-width:1120px}\n'
                                                  '[data-point-location-dashboard] '
                                                  '.module-library__grid{align-items:start}\n'
                                                  '[data-point-location-dashboard] '
                                                  '.module-library__panel{scroll-margin-top:5rem}\n'
                                                  '[data-point-location-dashboard] '
                                                  '.module-library__panel[data-section="quiz"],\n'
                                                  '[data-point-location-dashboard] '
                                                  '.module-library__panel[data-section="exams"],\n'
                                                  '[data-point-location-dashboard] '
                                                  '.module-library__panel[data-section="simulation"]{border-top-color:#087d75}\n'
                                                  '[data-point-location-dashboard] .module-library__panel '
                                                  'h3{font-weight:700}\n'
                                                  '@media(min-width:761px){\n'
                                                  '    [data-point-location-dashboard] '
                                                  '.module-library__panel[data-section="main"]{grid-row:span '
                                                  '2}\n'
                                                  '}'),
                                                 ("$title = $module['title'] . ' · ' . $label('Study Guide', "
                                                  "'Guía de estudio');",
                                                  "$title = $module['title'] . ' · ' . ($areaid === "
                                                  "'pointlocation'\n"
                                                  "    ? $label('Board Review', 'Repaso del Board') : "
                                                  "$label('Study Guide', 'Guía de estudio'));")]}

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


def install(moodle, guide, backups):
    changes = {}
    for filename, contents in FILES.items():
        target = guide / filename
        data = contents.encode('utf-8')
        if not target.exists() or target.read_bytes() != data:
            changes[target] = (data, guide / 'index.html')

    for name in ['index.html', 'channel-pathways/index.html', 'point-contraindications/index.html']:
        target = (guide / name).resolve()
        source = target.read_bytes()
        tags = (b'<script src="/study-guide/point-location-board-track.js?v=1"></script>\n'
                b'<link rel="stylesheet" href="/study-guide/point-location-board-track.css?v=1">\n')
        if tags in source:
            continue
        if b'</head>' not in source:
            raise SystemExit(f'No se reconoció la estructura de {name}. No se cambiaron archivos.')
        changes[target] = (source.replace(b'</head>', tags + b'</head>', 1), target)

    for name, edits in EDITS.items():
        target = (moodle / name).resolve()
        original = target.read_bytes()
        newline = '\r\n' if b'\r\n' in original else '\n'
        text = original.decode('utf-8').replace('\r\n', '\n')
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
        print('El dashboard de Point Location ya está actualizado.')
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
    print(f'Dashboard de Point Location instalado. Respaldo en {backup}')


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--moodle', type=Path, default=Path('/var/www/html/moodle'))
    parser.add_argument('--guide', type=Path)
    parser.add_argument('--backups', type=Path, default=Path('/var/backups'))
    args = parser.parse_args()
    public = Path('/var/www/acupuncturetests-study-guide/current')
    guide = args.guide or (public if public.is_dir() else args.moodle / 'study-guide')
    install(args.moodle.resolve(), guide.resolve(), args.backups.resolve())
