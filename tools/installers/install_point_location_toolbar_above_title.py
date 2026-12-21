#!/usr/bin/env python3
"""Move the fixed Moodle Point Location navigation above the lecture title."""
import argparse
import os
from pathlib import Path
import shutil
import subprocess
import tempfile


ORIGINAL = """    barSize.disconnect();
    barSize.observe(frame.querySelector('.toolbar'));"""
UPDATED = """    const navigation = frame.querySelector('.toolbar');
    navigation.after(title);
    barSize.disconnect();
    barSize.observe(navigation);"""


def install(moodle, backups):
    target = (moodle / 'blocks/myprogress/point-location-lectures-content.php').resolve()
    if not target.is_file():
        raise SystemExit('No se encontró el contenido de Lecture de Point Location.')
    original = target.read_bytes()
    newline = '\r\n' if b'\r\n' in original else '\n'
    old = ORIGINAL.replace('\n', newline).encode('utf-8')
    new = UPDATED.replace('\n', newline).encode('utf-8')
    if original.count(new) == 1 and old not in original:
        print('La barra de Point Location ya está arriba del título.')
        return
    if original.count(old) != 1 or new in original:
        raise SystemExit('No se reconoció la versión de Lecture de Point Location. No se cambiaron archivos.')
    with tempfile.TemporaryDirectory(dir=target.parent) as staging:
        draft = Path(staging) / target.name
        draft.write_bytes(original.replace(old, new, 1))
        info = target.stat()
        os.chown(draft, info.st_uid, info.st_gid)
        shutil.copymode(target, draft)
        subprocess.run(['php', '-l', str(draft)], check=True)
        if target.read_bytes() != original:
            raise SystemExit('Lecture cambió durante la instalación. Ejecuta el instalador nuevamente.')
        backup = Path(tempfile.mkdtemp(prefix='point-location-toolbar-', dir=backups))
        shutil.copy2(target, backup / target.name)
        os.replace(draft, target)
    print(f'Barra de Point Location movida arriba del título. Respaldo en {backup}')


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--moodle', type=Path, default=Path('/var/www/html/moodle'))
    parser.add_argument('--backups', type=Path, default=Path('/var/backups'))
    args = parser.parse_args()
    install(args.moodle, args.backups)
