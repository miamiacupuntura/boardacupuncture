#!/usr/bin/env python3
"""Skip the unrelated formula bank when serving Moodle's domains track."""

import argparse
import os
import re
import shutil
import subprocess
import tempfile
from pathlib import Path

FORMULA_LOAD = re.compile(
    rb"(?m)^} else \{(?P<newline>\r?\n)(?P<loader>[ \t]+\$formulabankpath = "
    rb"\$comparisonfile\('formula-practice-data\.json'\);)"
)
DOMAIN_GUARD = b"} else if ($track !== 'domains') {"


def patch(source):
    matches = list(FORMULA_LOAD.finditer(source))
    if len(matches) != 1:
        if not matches and re.search(
            re.escape(DOMAIN_GUARD) + rb"\r?\n[ \t]+\$formulabankpath = "
            rb"\$comparisonfile\('formula-practice-data\.json'\);",
            source,
        ):
            return source
        raise ValueError('No se identificó un único bloque de carga del banco de fórmulas.')
    match = matches[0]
    return (source[:match.start()] + DOMAIN_GUARD
            + match['newline'] + match['loader'] + source[match.end():])


def install(page, backups):
    original = page.read_bytes()
    updated = patch(original)
    if updated == original:
        print('YA INSTALADO. Study by Domain omite el banco de fórmulas.')
        return

    with tempfile.TemporaryDirectory(prefix='.dominios-', dir=page.parent) as temp:
        staged = Path(temp) / page.name
        staged.write_bytes(updated)
        subprocess.run(['php', '-l', str(staged)], check=True)
        owner = page.stat()
        os.chown(staged, owner.st_uid, owner.st_gid)
        os.chmod(staged, owner.st_mode & 0o7777)

        if page.read_bytes() != original:
            raise ValueError('El archivo cambió mientras se comprobaba.')
        backups.mkdir(parents=True, exist_ok=True)
        backup = Path(tempfile.mkdtemp(prefix='dominios-banco-formulas-', dir=backups)) / page.name
        shutil.copy2(page, backup)
        os.replace(staged, page)

    print('INSTALADO. Study by Domain omite el banco de fórmulas.')
    print('Respaldo:', backup)


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--page', type=Path, default=Path('/var/www/html/moodle/blocks/menu/herbology-board.php'))
    parser.add_argument('--backups', type=Path, default=Path('/var/backups/acupuncturetests'))
    args = parser.parse_args()
    try:
        install(args.page.resolve(strict=True), args.backups)
    except (OSError, ValueError, subprocess.CalledProcessError) as error:
        raise SystemExit(f'SIN CAMBIOS. {error}')
