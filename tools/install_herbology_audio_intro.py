#!/usr/bin/env python3
"""Add a bilingual introduction to the Herbology Audio Review menu."""

import argparse
import os
import re
import shutil
import subprocess
import tempfile
from pathlib import Path

MARKER = 'id="herbology-audio-intro"'
MENU = re.compile(r'(?m)^([ \t]*)<nav\b[^>]*\bclass="[^"]*\bherbology-audio-grid\b[^"]*"[^>]*>')
BANNER = '''<p id="herbology-audio-intro" lang="<?php echo $spanish ? 'es' : 'en'; ?>"
    style="margin:0 0 1rem;padding:.7rem .85rem;border-inline-start:4px solid #087b72;border-radius:.45rem;background:#eff8f6;color:#17364a;line-height:1.5">
    <?php echo $spanish
        ? 'Elige una sección para escuchar repasos de herbología y abrir los recursos de estudio relacionados. Usa los cuestionarios, exámenes y simulaciones para practicar lo repasado.'
        : 'Choose a section to listen to herbology reviews and open related study resources. Use the quizzes, exams, and simulations to practice what you reviewed.'; ?>
</p>
'''


def update_layout(source):
    if MARKER in source:
        return source
    menus = list(MENU.finditer(source))
    if len(menus) != 1:
        raise ValueError('No se encontró un único menú de Audio Review.')
    menu = menus[0]
    newline = '\r\n' if '\r\n' in source else '\n'
    banner = newline.join(menu[1] + line for line in BANNER.splitlines()) + newline
    return source[:menu.start()] + banner + source[menu.start():]


def install(moodle, backups):
    layout = (moodle / 'blocks/myprogress/herbology-audio-layout.php').resolve(strict=True)
    original = layout.read_bytes()
    updated = update_layout(original.decode('utf-8')).encode('utf-8')
    if updated == original:
        print('El banner de Audio Review ya está instalado.')
        return

    with tempfile.TemporaryDirectory(prefix='.audio-intro-', dir=layout.parent) as staging:
        draft = Path(staging) / layout.name
        draft.write_bytes(updated)
        shutil.copystat(layout, draft)
        owner = layout.stat()
        os.chown(draft, owner.st_uid, owner.st_gid)
        subprocess.run(['php', '-l', str(draft)], check=True)
        if layout.read_bytes() != original:
            raise ValueError('El archivo cambió durante la instalación.')
        backups.mkdir(parents=True, exist_ok=True)
        backup = Path(tempfile.mkdtemp(prefix='herbology-audio-intro-', dir=backups))
        shutil.copy2(layout, backup / layout.name)
        os.replace(draft, layout)
    print('Instalado. El banner aparece encima del menú de Audio Review.')
    print(f'Respaldo en {backup}')


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--moodle', type=Path, default='/var/www/html/moodle')
    parser.add_argument('--backups', type=Path, default='/var/backups/acupuncturetests')
    args = parser.parse_args()
    try:
        install(args.moodle, args.backups)
    except (OSError, ValueError, subprocess.CalledProcessError) as error:
        raise SystemExit(f'No se pudo instalar el banner. {error}') from error
