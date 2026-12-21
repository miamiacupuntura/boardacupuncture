#!/usr/bin/env python3
"""Rename the Point Location Lecture group in the English and Spanish catalogs."""
import argparse
import os
import re
import shutil
import subprocess
import tempfile
from pathlib import Path


HEADING = re.compile(
    r'<h2>(?:Técnicas de acupuntura|Acupuncture Techniques)(?: · (?:Capítulo|Chapter) 14)?<\\/h2>'
)
TITLE = r'<h2>Acupuncture Techniques<\/h2>'


def install(moodle, backups):
    target = (moodle / 'blocks/myprogress/point-location-lectures-content.php').resolve()
    if not target.is_file():
        raise SystemExit('No se encontró el contenido de Lecture de Point Location.')
    original = target.read_bytes()
    updated, count = HEADING.subn(lambda _: TITLE, original.decode('utf-8'))
    if count != 2:
        raise SystemExit('No se reconoció la tarjeta en los dos idiomas. No se cambiaron archivos.')
    contents = updated.encode('utf-8')
    if contents == original:
        print('La tarjeta ya se llama Acupuncture Techniques en ambos idiomas.')
        return

    with tempfile.TemporaryDirectory(dir=target.parent) as staging:
        draft = Path(staging) / target.name
        draft.write_bytes(contents)
        info = target.stat()
        os.chown(draft, info.st_uid, info.st_gid)
        shutil.copymode(target, draft)
        subprocess.run(['php', '-l', str(draft)], check=True)
        if target.read_bytes() != original:
            raise SystemExit('Lecture cambió durante la instalación. Ejecuta el instalador nuevamente.')
        backup = Path(tempfile.mkdtemp(prefix='point-location-techniques-title-', dir=backups))
        shutil.copy2(target, backup / target.name)
        os.replace(draft, target)
    print(f'Tarjeta actualizada a Acupuncture Techniques. Respaldo en {backup}')


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--moodle', type=Path, default=Path('/var/www/html/moodle'))
    parser.add_argument('--backups', type=Path, default=Path('/var/backups'))
    args = parser.parse_args()
    install(args.moodle, args.backups)
