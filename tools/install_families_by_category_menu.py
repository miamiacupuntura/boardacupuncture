"""Render the Families by Category tile directly from Moodle's Herbology library."""

import os
import re
import shutil
import subprocess
import tempfile
from pathlib import Path

root = Path(os.environ.get('FAMILIAS_MOODLE_ROOT', '/var/www/html/moodle'))
page = root / 'blocks' / 'myprogress' / 'study-guide.php'
legacy_script = '\n?>\n<script defer src="/study-guide/comparisons/families-by-category-menu.js?v=1"></script>\n<?php\n'
legacy_buffer = re.compile(
    r"^// Menu: Families by Category\.\n"
    r"(?=if \(optional_param\('area').*?^    \}\);\n^\}\n",
    re.MULTILINE | re.DOTALL,
)
if not page.is_file():
    raise SystemExit(f'SIN CAMBIOS. No encontré {page}.')

source = page.read_text()
updated = source.replace(legacy_script, '', 1)
updated = legacy_buffer.sub('', updated, count=1)
if '// Menu: Families by Category.' in updated:
    raise SystemExit('SIN CAMBIOS. No pude aislar el instalador anterior.')

title = 'Families by Category'
description = 'Find formula families and branches across 18 study categories.'
status = '18 CATEGORIES'
path = '/study-guide/comparisons/families-by-category.html'
if f"'path' => '{path}'" not in updated:
    reference = re.compile(
        r"^(?P<indent>[ \t]+)\[\n"
        r"(?P<field_indent>[ \t]+)'title' => 'Formula Families / Variations',\n"
        r"[^\n]*'description' => '[^\n]+',\n"
        r"[^\n]*'path' => '/study-guide/comparisons/families\.html',\n"
        r"[^\n]*'anchor' => '',\n"
        r"[^\n]*'status' => '[^\n]+',\n"
        r"[^\n]*'secondary' => true,\n"
        r"(?P=indent)\],\n",
        re.MULTILINE,
    )
    cards = list(reference.finditer(updated))
    translations = list(re.finditer(
        r"^(?P<indent>[ \t]+)'Formula Families / Variations'\s*=>\s*'Familias y variaciones de fórmulas',\n",
        updated,
        re.MULTILINE,
    ))
    if len(cards) != 1 or len(translations) != 1:
        raise SystemExit('SIN CAMBIOS. No pude identificar la tarjeta de referencia y su traducción en el menú.')

    card = cards[0]
    indent = card['indent']
    field_indent = card['field_indent']
    new_card = (
        f"{indent}[\n"
        f"{field_indent}'title' => '{title}',\n"
        f"{field_indent}'description' => '{description}',\n"
        f"{field_indent}'path' => '{path}',\n"
        f"{field_indent}'anchor' => '',\n"
        f"{field_indent}'status' => '{status}',\n"
        f"{field_indent}'secondary' => true,\n"
        f"{indent}],\n"
    )

    translation = translations[0]
    indent = translation['indent']
    new_translations = (
        f"{indent}'{title}' => 'Familias por categoría',\n"
        f"{indent}'{description}' => 'Encuentra familias de fórmulas y sus ramas en 18 categorías de estudio.',\n"
        f"{indent}'{status}' => '18 CATEGORÍAS',\n"
    )
    for position, addition in sorted(
        [(card.end(), new_card), (translation.end(), new_translations)], reverse=True
    ):
        updated = updated[:position] + addition + updated[position:]

if updated == source:
    print('YA INSTALADO. La tarjeta Familias por categoría está en la lista del menú de Moodle.')
    raise SystemExit(0)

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
print('INSTALADO. Tarjeta Familias por categoría añadida a la lista de Moodle.')
print('Respaldo:', backup)
