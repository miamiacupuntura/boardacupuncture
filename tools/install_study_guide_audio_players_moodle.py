"""Add the published Audio Review recordings to the corresponding Moodle study pages."""

import argparse
import hashlib
import os
import re
import shutil
import subprocess
import tempfile
from pathlib import Path
from urllib.request import urlopen

COMMON_PAGE = 'blocks/myprogress/common-herbal-combinations.php'
COMMON_REVIEW = 'common-herbal-combinations'
COMMON_AUDIO = {
    'en': 'b7d2fb2b14cdfa46ba43b365bf58897b2f022889a50d8c913a4525a54104e4bd',
    'es': '10b7d26e976b23406f85346cbf2f07bc947bf3bdd86df5ea3e984faa6aaf6d85',
}

PAGES = {
    'blocks/menu/herbology-board.php': 'formula-modifications',
    COMMON_PAGE: COMMON_REVIEW,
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
    if topic == COMMON_REVIEW:
        old, new = (f'data-study-guide-review="{key}"' for key in ('herbal-combination', COMMON_REVIEW))
        compatible_player = re.compile(
            r'<script\b[^>]*\bsrc="/study-guide/comparisons/study-guide-audio-review[.]js'
            r'(?:[?][^"]*)?"[^>]*' + re.escape(old) + r'[^>]*></script>'
        )
        matches = list(compatible_player.finditer(source))
        if matches:
            if len(matches) != 1 or new in source:
                return None
            return compatible_player.sub(lambda match: match[0].replace(old, new), source, count=1)
        if new in source:
            return source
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


def install(root, backups, pages=PAGES):
    changes = {}
    for relative_path, topic in pages.items():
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


def install_common_audio(root, backups, guide, audio_url):
    page = root / COMMON_PAGE
    if edit(page.read_text(), COMMON_REVIEW, '') is None:
        raise ValueError(f'No se identificó un único reproductor en {page}.')
    release = guide.resolve(strict=True)
    comparisons = release / 'comparisons'
    audio_directory = comparisons / 'audio-reviews'
    if not (comparisons / 'study-guide-audio-review.js').is_file() or not audio_directory.is_dir():
        raise ValueError(f'No se encontraron los archivos del reproductor en {comparisons}.')

    with tempfile.TemporaryDirectory(prefix='.common-herbal-audio-', dir=audio_directory) as directory:
        staged = {}
        for language, expected in COMMON_AUDIO.items():
            filename = f'{COMMON_REVIEW}-{language}.mp3'
            destination = audio_directory / filename
            if destination.is_file() and hashlib.sha256(destination.read_bytes()).hexdigest() == expected:
                continue
            with urlopen(f'{audio_url.rstrip("/")}/{filename}', timeout=30) as response:
                data = response.read(2 * 1024 * 1024)
            if hashlib.sha256(data).hexdigest() != expected:
                raise ValueError(f'El audio {filename} no coincide con el archivo publicado.')
            if destination.exists():
                raise ValueError(f'Ya existe una grabación diferente en {destination}.')
            asset = Path(directory) / filename
            asset.write_bytes(data)
            asset.chmod(0o644)
            staged[destination] = asset
        if guide.resolve(strict=True) != release:
            raise ValueError('La versión activa de la guía cambió durante la descarga.')
        for destination, asset in staged.items():
            os.link(asset, destination)
        install(root, backups, {COMMON_PAGE: COMMON_REVIEW})
    if (f'data-study-guide-review="{COMMON_REVIEW}"' not in page.read_text()
            or guide.resolve(strict=True) != release):
        raise ValueError('El reproductor de combinaciones necesita verificación.')
    print('INSTALADO. Repaso de combinaciones herbales disponible en inglés y español.')


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--common-combinations-audio-url')
    arguments = parser.parse_args()
    root = Path(os.environ.get('FAMILIAS_MOODLE_ROOT', '/var/www/html/moodle'))
    backups = Path(os.environ.get('FAMILIAS_MOODLE_BACKUPS', '/var/backups/acupuncturetests'))
    if arguments.common_combinations_audio_url:
        guide = Path(os.environ.get('FAMILIAS_STUDY_GUIDE_ROOT', '/var/www/acupuncturetests-study-guide/current'))
        try:
            install_common_audio(root, backups, guide, arguments.common_combinations_audio_url)
        except (OSError, ValueError, subprocess.CalledProcessError) as error:
            raise SystemExit(f'No se pudo completar la instalación. {error}') from error
    else:
        install(root, backups)
