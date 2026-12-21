"""Move the Foundations SCORM history link into Classic Quiz by Categories."""

import argparse
from contextlib import ExitStack
from pathlib import Path
import os
import re
import shutil
import subprocess
import tempfile


EDITS = {'blocks/menu/dashboard-study-actions.php': [("        if (!empty($courses['exams'])) {\n"
                                              "            $urls['history'] = new "
                                              "moodle_url('/blocks/menu/foundations-exam-history.php');\n"
                                              '        }\n',
                                              "        unset($labels['history']);\n")],
 'blocks/menu/live-dashboard-study-actions.js': [('    const herbology = guides.find(guide => guideArea(guide) '
                                                  "=== 'herbology');",
                                                  '    const foundationsGuide = guides.find(guide => '
                                                  "guideArea(guide) === 'foundations');\n"
                                                  '    if (foundationsGuide) {\n'
                                                  '        const historyStack = findStack(foundationsGuide, '
                                                  "['guide', 'history']);\n"
                                                  '        if (historyStack) {\n'
                                                  '            controls(historyStack.container).filter(node => '
                                                  "identify(node) === 'history').forEach(node => node.remove());\n"
                                                  '        }\n'
                                                  '    }\n'
                                                  '    const herbology = guides.find(guide => guideArea(guide) '
                                                  "=== 'herbology');"),
                                                 ('        for (const key of keys) {\n',
                                                  '        for (const key of keys) {\n'
                                                  '            if (!configurations[area][key]) continue;\n')],
 'blocks/menu/live-dashboard-study-actions.php': [],
 'blocks/myprogress/foundations-quiz.php': [('$courseactivitycount = 0;\n',
                                             '$courseactivitycount = 0;\n$coursehasscorm = false;\n'),
                                            ('        $courseactivitycount += count($activities);',
                                             '        $courseactivitycount += count($activities);\n'
                                             "        $coursehasscorm = $coursehasscorm || in_array('scorm', "
                                             'array_column($activities, 2), true);'),
                                            ('.foundations-quiz__category-intro a{',
                                             '.foundations-quiz__category-actions{display:flex;flex-wrap:wrap;gap:8px}\n'
                                             '.foundations-quiz__category-intro a{'),
                                            ('                <a href="<?php echo $moodlecourseurl->out(); '
                                             '?>"><?php\n'
                                             "                    echo $spanish ? 'Ver todas las categorías' : "
                                             "'Browse All Categories'; ?></a>",
                                             '                <div class="foundations-quiz__category-actions">\n'
                                             '                    <a href="<?php echo $moodlecourseurl->out(); '
                                             '?>"><?php\n'
                                             "                        echo $spanish ? 'Ver todas las categorías' "
                                             ": 'Browse All Categories'; ?></a>\n"
                                             '                    <?php if ($coursehasscorm): ?>\n'
                                             '                        <a href="<?php echo (new '
                                             "moodle_url('/blocks/menu/foundations-exam-history.php',\n"
                                             "                            ['lang' => $language]))->out(); "
                                             '?>"><?php\n'
                                             "                            echo $spanish ? 'Historial de "
                                             "cuestionarios clásicos' : 'Classic Quiz History'; ?></a>\n"
                                             '                    <?php endif; ?>\n'
                                             '                </div>')],
 'blocks/menu/foundations-exam-history.php': [("$title = $spanish ? 'Historial de exámenes de Foundations' : "
                                               "'Foundations Exam History';",
                                               "$title = $spanish ? 'Historial de cuestionarios clásicos de "
                                               "Foundations' : 'Foundations Classic Quiz History';\n"
                                               "$quizurl = new moodle_url('/blocks/myprogress/study-guide.php', "
                                               '[\n'
                                               "    'area' => 'foundations',\n"
                                               "    'view' => 'quiz',\n"
                                               "    'lang' => $spanish ? 'es' : 'en',\n"
                                               "], 'foundations-moodle-exams');"),
                                              ('    <a href="<?php echo (new moodle_url(\'/my/\'))->out(); ?>">← '
                                               "<?php echo $spanish ? 'Panel principal' : 'Dashboard'; ?></a>",
                                               '    <a href="<?php echo $quizurl->out(); ?>">← <?php echo '
                                               "$spanish ? 'Cuestionarios clásicos' : 'Classic Quiz'; ?></a>")]}

def install(root, backups):
    changes = {}
    for name, replacements in EDITS.items():
        target = (root / name).resolve()
        original = target.read_bytes()
        newline = '\r\n' if b'\r\n' in original else '\n'
        updated = original.decode('utf-8').replace('\r\n', '\n')
        for old, new in replacements:
            if updated.count(new) == 1:
                continue
            if updated.count(old) != 1:
                raise SystemExit(f'No se pudo reconocer el formato de {name}. No se cambiaron archivos.')
            updated = updated.replace(old, new, 1)
        if name == 'blocks/menu/live-dashboard-study-actions.php':
            updated, count = re.subn(r"(live-dashboard-study-actions\.js', \['v' => )\d+", r"\g<1>30", updated)
            if count != 1:
                raise SystemExit('No se pudo actualizar la versión de los botones del dashboard.')
        updated = updated.replace('\n', newline).encode('utf-8')
        if updated != original:
            changes[target] = updated
    if not changes:
        print('El historial ya está en Quiz de Foundations.')
        return

    with ExitStack() as stack:
        drafts = {}
        for target, content in changes.items():
            folder = Path(stack.enter_context(tempfile.TemporaryDirectory(dir=target.parent)))
            draft = folder / target.name
            draft.write_bytes(content)
            info = target.stat()
            os.chown(draft, info.st_uid, info.st_gid)
            shutil.copymode(target, draft)
            if draft.suffix == '.php':
                subprocess.run(['php', '-l', str(draft)], check=True)
            drafts[target] = draft
        backup = Path(tempfile.mkdtemp(prefix='foundations-quiz-history-', dir=backups))
        for target in drafts:
            shutil.copy2(target, backup / target.name)
        replaced = []
        try:
            for target, draft in drafts.items():
                os.replace(draft, target)
                replaced.append(target)
        except OSError:
            for target in reversed(replaced):
                shutil.copy2(backup / target.name, target)
            raise
    print(f'Historial trasladado a Quiz de Foundations. Respaldo en {backup}')


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--moodle', type=Path, default=Path('/var/www/html/moodle'))
    parser.add_argument('--backups', type=Path, default=Path('/var/backups'))
    args = parser.parse_args()
    install(args.moodle.resolve(), args.backups.resolve())
