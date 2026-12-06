"""Add the published Audio Review recordings to the corresponding Moodle study pages."""

import os
import re
import shutil
import subprocess
import tempfile
from pathlib import Path

PAGES = {
    'blocks/menu/herbology-board.php': 'formula-modifications',
    'blocks/myprogress/common-herbal-combinations.php': 'herbal-combination',
    'blocks/myprogress/formula-chief-herbs-map.php': 'chief-herbs-formula-map',
    'blocks/myprogress/formula-composition.php': 'formula-composition',
    'blocks/myprogress/formula-ingredient-hierarchy.php': 'formula-ingredient-hierarchy',
    'blocks/myprogress/formula-list.php': 'formula-list',
    'blocks/myprogress/formula-tongue-pulse.php': 'formula-tongue-and-pulse',
    'blocks/myprogress/formulas-study-guide.php': 'formulas-categories',
    'blocks/myprogress/herb-formula-category-map.php': 'bensky-category-crosswalk',
    'blocks/myprogress/herbs-category-comparison.php': 'herb-category-comparison',
    'blocks/myprogress/safety-library.php': 'safety-library',
    'blocks/myprogress/single-herbs-dui-yao-reference.php': 'herbal-combination',
    'blocks/myprogress/single-herbs-list.php': 'single-herbs-list',
    'blocks/myprogress/single-herbs-study-guide.php': 'single-herbs',
}
HEADER = re.compile(r'\becho\s+\$OUTPUT->header\(\)\s*;')
MARKER = '// Study Guide Audio Review player.'


def edit(source, topic, track):
    track_attribute = f' data-review-track="{track}"' if track else ''
    script = (
        f'<script defer src="/study-guide/comparisons/study-guide-audio-review.js?v=1"'
        f' data-study-guide-review="{topic}"{track_attribute}></script>'
    )
    if MARKER in source:
        return source if script in source else None
    headers = list(HEADER.finditer(source))
    if len(headers) == 1:
        point = headers[0].end()
    elif len(headers) > 1:
        footers = list(re.finditer(r'\becho\s+\$OUTPUT->footer\(\)\s*;', source))
        if not footers or footers[-1].start() < headers[-1].end():
            return None
        point = footers[-1].start()
    else:
        return None
    return source[:point] + f"\n{MARKER}\necho '{script}';\n" + source[point:]


def install(root, backups):
    changes = {}
    for relative_path, topic in PAGES.items():
        file = root / relative_path
        if not file.is_file():
            print('RUTA AUSENTE:', relative_path)
            continue
        original = file.read_text()
        track = 'formula_modifications' if topic == 'formula-modifications' else ''
        updated = edit(original, topic, track)
        if updated is None:
            print('REVISAR ESTRUCTURA:', relative_path)
        elif original != updated:
            changes[file] = (original, updated)

    if not changes:
        print('Sin archivos por cambiar.')
        return

    backups.mkdir(parents=True, exist_ok=True)
    backup = Path(tempfile.mkdtemp(prefix='reproductores-guia-estudio-', dir=backups))
    with tempfile.TemporaryDirectory(prefix='.reproductores-guia-estudio-', dir=root / 'blocks') as directory:
        staged = {}
        for file, (_, updated) in changes.items():
            relative = file.relative_to(root)
            draft = Path(directory) / relative
            draft.parent.mkdir(parents=True, exist_ok=True)
            draft.write_text(updated)
            subprocess.run(['php', '-l', str(draft)], check=True)
            shutil.copystat(file, draft)
            owner = file.stat()
            os.chown(draft, owner.st_uid, owner.st_gid)
            staged[file] = draft

        if any(file.read_text() != previous for file, (previous, _) in changes.items()):
            raise SystemExit('SIN CAMBIOS. Una ficha cambió durante la comprobación.')
        for file in staged:
            saved = backup / file.relative_to(root)
            saved.parent.mkdir(parents=True, exist_ok=True)
            shutil.copy2(file, saved)
        installed = []
        try:
            for file, draft in staged.items():
                os.replace(draft, file)
                installed.append(file)
        except OSError:
            for file in reversed(installed):
                shutil.copy2(backup / file.relative_to(root), file)
            raise

    for file in installed:
        print('INSTALADO:', file.relative_to(root))
    print('Respaldo:', backup)


if __name__ == '__main__':
    install(
        Path(os.environ.get('FAMILIAS_MOODLE_ROOT', '/var/www/html/moodle')),
        Path(os.environ.get('FAMILIAS_MOODLE_BACKUPS', '/var/backups/acupuncturetests')),
    )
