"""Install the Families by Category tile in the Moodle Herbology library."""

import os
import re
import shutil
import subprocess
import tempfile
from pathlib import Path

root = Path(os.environ.get('FAMILIAS_MOODLE_ROOT', '/var/www/html/moodle'))
page = root / 'blocks' / 'myprogress' / 'study-guide.php'
tag = '<script defer src="/study-guide/comparisons/families-by-category-menu.js?v=1"></script>'
if not page.is_file():
    raise SystemExit(f'SIN CAMBIOS. No encontré {page}.')

source = page.read_text()
if tag in source:
    print('YA INSTALADO. El botón Familias por categoría está habilitado.')
    raise SystemExit(0)

matches = list(re.finditer(r'\becho\s+\$OUTPUT->header\(\)\s*;', source))
if len(matches) != 1:
    raise SystemExit('SIN CAMBIOS. La página de Moodle usa otra estructura de encabezado.')
point = matches[0].end()
updated = source[:point] + '\n?>\n' + tag + '\n<?php\n' + source[point:]
with tempfile.TemporaryDirectory(prefix='.familias-por-categoria-', dir=page.parent) as temporary:
    staged = Path(temporary) / page.name
    staged.write_text(updated)
    subprocess.run(['php', '-l', str(staged)], check=True)
    shutil.copystat(page, staged)
    owner = page.stat()
    os.chown(staged, owner.st_uid, owner.st_gid)
    backups = Path(os.environ.get('FAMILIAS_MOODLE_BACKUPS', '/var/backups/acupuncturetests'))
    backups.mkdir(parents=True, exist_ok=True)
    backup = Path(tempfile.mkdtemp(prefix='familias-por-categoria-', dir=backups)) / page.name
    shutil.copy2(page, backup)
    os.replace(staged, page)
print('INSTALADO. Familias por categoría queda junto a Fórmulas por familias.')
print('Respaldo:', backup)
