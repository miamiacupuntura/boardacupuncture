"""Restore the dashboard button for Foundations Classic Quiz History."""

import argparse
from contextlib import ExitStack
from pathlib import Path
import os
import re
import shutil
import subprocess
import tempfile


EDITS = {'blocks/menu/dashboard-study-actions.php': [("        unset($labels['history']);\n",
                                              "        if (!empty($courses['exams'])) {\n"
                                              "            $urls['history'] = new "
                                              "moodle_url('/blocks/menu/foundations-exam-history.php', "
                                              '$languageparams);\n'
                                              '        }\n')],
 'blocks/menu/live-dashboard-study-actions.js': [('    const foundationsGuide = guides.find(guide => '
                                                  "guideArea(guide) === 'foundations');\n"
                                                  '    if (foundationsGuide) {\n'
                                                  '        const historyStack = findStack(foundationsGuide, '
                                                  "['guide', 'history']);\n"
                                                  '        if (historyStack) {\n'
                                                  '            controls(historyStack.container).filter(node '
                                                  "=> identify(node) === 'history').forEach(node => "
                                                  'node.remove());\n'
                                                  '        }\n'
                                                  '    }\n'
                                                  '    const herbology = guides.find(guide => '
                                                  "guideArea(guide) === 'herbology');",
                                                  '    const foundationsGuide = guides.find(guide => '
                                                  "guideArea(guide) === 'foundations');\n"
                                                  '    const foundationsHistory = '
                                                  'configurations.foundations?.history;\n'
                                                  '    if (foundationsGuide && foundationsHistory?.url) {\n'
                                                  '        const stack = findStack(foundationsGuide, '
                                                  "['guide', 'simulation']);\n"
                                                  '        if (stack) {\n'
                                                  '            const {history, audio, simulation} = '
                                                  'stack.buttons;\n'
                                                  '            const button = availableLink(history) ? '
                                                  "history : document.createElement('a');\n"
                                                  '            if (button !== history) {\n'
                                                  '                const template = availableLink(audio) ? '
                                                  'audio : foundationsGuide;\n'
                                                  '                button.className = template.className;\n'
                                                  '                '
                                                  "button.classList.remove('study-guide-dashboard-link', "
                                                  "'board-hub__action--audio');\n"
                                                  '                '
                                                  "button.classList.add('board-hub__action--history');\n"
                                                  '                button.style.cssText = '
                                                  'template.style.cssText;\n'
                                                  '                if (history) '
                                                  'history.replaceWith(button);\n'
                                                  '                else if (audio) audio.before(button);\n'
                                                  '                else simulation.after(button);\n'
                                                  '            }\n'
                                                  '            button.href = foundationsHistory.url;\n'
                                                  '            button.textContent = '
                                                  'foundationsHistory.label;\n'
                                                  '        }\n'
                                                  '    }\n'
                                                  '    const herbology = guides.find(guide => '
                                                  "guideArea(guide) === 'herbology');")],
 'blocks/menu/live-dashboard-study-actions.php': []}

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
            updated, count = re.subn(r"(live-dashboard-study-actions\.js', \['v' => )\d+", r"\g<1>31", updated)
            if count != 1:
                raise SystemExit('No se pudo actualizar la versión de los botones del dashboard.')
        updated = updated.replace('\n', newline).encode('utf-8')
        if updated != original:
            changes[target] = updated
    if not changes:
        print('El botón Exam History ya está en el dashboard de Foundations.')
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
        backup = Path(tempfile.mkdtemp(prefix='foundations-dashboard-history-', dir=backups))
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
    print(f'Botón Exam History restaurado en el dashboard de Foundations. Respaldo en {backup}')


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--moodle', type=Path, default=Path('/var/www/html/moodle'))
    parser.add_argument('--backups', type=Path, default=Path('/var/backups'))
    args = parser.parse_args()
    install(args.moodle.resolve(), args.backups.resolve())
