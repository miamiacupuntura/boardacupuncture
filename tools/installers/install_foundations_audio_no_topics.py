"""Remove the category shortcut bar from the Foundations audio catalog."""

import argparse
import os
from pathlib import Path
import shutil
import subprocess
import tempfile


SHORTCUTS = '''            <?php if (!$selected): ?>
                <nav class="foundations-audio__topics" aria-label="<?php echo $spanish ? 'Categorías de audio' : 'Audio categories'; ?>">
                    <?php foreach ($categories as $id => [$label]): ?>
                        <a href="#foundations-audio-<?php echo s($id); ?>"><?php echo s($label); ?></a>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>
'''

SHORTCUT_STYLES = """.foundations-audio__topics{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:1.25rem}
.foundations-audio__topics a{padding:.35rem .65rem;border:1px solid #c9d8e1;border-radius:7px;color:inherit;font-weight:600}
"""


def install(moodle, backups):
    target = (moodle / 'blocks/myprogress/foundations-audio.php').resolve()
    if not target.is_file():
        raise SystemExit(f'No se encontró {target}.')
    original = target.read_bytes()
    newline = '\r\n' if b'\r\n' in original else '\n'
    source = original.decode('utf-8').replace('\r\n', '\n')
    if 'foundations-audio__category' not in source:
        raise SystemExit('No se encontró el catálogo de audio. Los archivos siguen intactos.')
    if 'foundations-audio__topics' not in source:
        print('El catálogo ya está sin la barra de categorías.')
        return
    if source.count(SHORTCUTS) != 1 or source.count(SHORTCUT_STYLES) != 1:
        raise SystemExit('No se reconoció la barra de categorías. Los archivos siguen intactos.')
    updated = source.replace(SHORTCUTS, '', 1).replace(SHORTCUT_STYLES, '', 1)
    with tempfile.TemporaryDirectory(dir=target.parent) as folder:
        draft = Path(folder) / target.name
        draft.write_bytes(updated.replace('\n', newline).encode('utf-8'))
        subprocess.run(['php', '-l', str(draft)], check=True)
        info = target.stat()
        os.chown(draft, info.st_uid, info.st_gid)
        shutil.copymode(target, draft)
        backup = Path(tempfile.mkdtemp(prefix='foundations-audio-no-topics-', dir=backups))
        shutil.copy2(target, backup / target.name)
        os.replace(draft, target)
    print(f'Barra de categorías eliminada. Respaldo en {backup}')


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--moodle', type=Path, default=Path('/var/www/html/moodle'))
    parser.add_argument('--backups', type=Path, default=Path('/var/backups'))
    args = parser.parse_args()
    install(args.moodle, args.backups)
