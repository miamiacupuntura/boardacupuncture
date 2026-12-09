#!/usr/bin/env python3
"""Set the default Dashboard tab on the installed Moodle block."""

import argparse
import os
import re
import shutil
import subprocess
import tempfile
from pathlib import Path


LEVEL_PARAM = re.compile(
    rb"""\boptional_param\(\s*['"]level['"]\s*,\s*"""
    rb"""(?P<quote>['"])(?P<default>(?:school|board)?)(?P=quote)"""
    rb"""(?=\s*,\s*PARAM_[A-Z_]+\s*\))"""
)
TAB_LABELS = (b'NCCAOM Focused Practice', b'NCBAHM Comprehensive Review')


def install(moodle, backups):
    block = (moodle / 'blocks/menu/block_menu.php').resolve(strict=True)
    original = block.read_bytes()
    if not all(label in original for label in TAB_LABELS):
        raise ValueError('El archivo no contiene las dos pestañas del Dashboard.')

    matches = list(LEVEL_PARAM.finditer(original))
    if len(matches) != 1:
        raise ValueError('No se encontró un único valor predeterminado para level. El archivo sigue intacto.')
    match = matches[0]
    if match['default'] == b'board':
        print('NCBAHM Comprehensive Review ya está configurado como predeterminado.')
        return

    start, end = match.span('default')
    updated = original[:start] + b'board' + original[end:]
    with tempfile.TemporaryDirectory(prefix='.dashboard-default-', dir=block.parent) as work:
        draft = Path(work) / block.name
        draft.write_bytes(updated)
        subprocess.run(['php', '-l', str(draft)], check=True)
        metadata = block.stat()
        os.chown(draft, metadata.st_uid, metadata.st_gid)
        shutil.copymode(block, draft)

        backups.mkdir(parents=True, exist_ok=True)
        backup = Path(tempfile.mkdtemp(prefix='dashboard-default-', dir=backups)) / block.name
        shutil.copy2(block, backup)
        if block.read_bytes() != original or backup.read_bytes() != original:
            raise ValueError('El archivo cambió durante la instalación. Inténtalo de nuevo.')
        os.replace(draft, block)

    print('NCBAHM Comprehensive Review es la pestaña predeterminada del Dashboard.')
    print(f'Respaldo en {backup}')


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--moodle', type=Path, default='/var/www/html/moodle')
    parser.add_argument('--backups', type=Path, default='/var/backups/acupuncturetests')
    args = parser.parse_args()
    try:
        install(args.moodle, args.backups)
    except (OSError, ValueError, subprocess.CalledProcessError) as error:
        raise SystemExit(f'No se pudo cambiar la pestaña predeterminada. {error}') from error
