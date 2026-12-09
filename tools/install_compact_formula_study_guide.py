#!/usr/bin/env python3
"""Install the compact audio layout on Moodle's Formula Study Guide page."""

import argparse
import os
import re
import shutil
import subprocess
import tempfile
from contextlib import ExitStack
from pathlib import Path
from urllib.request import urlopen


ASSETS = ('formula-study-guide-compact.js', 'formula-study-guide-compact.css')
TAG = '<script defer src="/study-guide/comparisons/formula-study-guide-compact.js?v=12"></script>'
PREVIOUS_TAGS = [TAG.replace('?v=12', f'?v={version}') for version in range(1, 12)]
MOODLE_TAG = TAG.replace('/study-guide/comparisons/', '/blocks/myprogress/')
AUDIO = re.compile(r'echo[ \t]+[\'\"][^\n]*data-study-guide-review="(?:formulas-categories|single-herbs(?:-list)?)"[^\n]*?</script>[\'\"][ \t]*;')
HEADER = re.compile(r'\becho\s+\$OUTPUT->header\(\)\s*;')


def update_page(source, tag):
    if f"echo '{tag}';" in source:
        return source
    for previous in (*PREVIOUS_TAGS, TAG, MOODLE_TAG):
        if source.count(f"echo '{previous}';") == 1:
            return source.replace(previous, tag, 1)
    if ASSETS[0] in source:
        raise ValueError('La página ya incluye otra versión del diseño compacto.')
    locations = list(AUDIO.finditer(source)) or list(HEADER.finditer(source))
    if len(locations) != 1:
        raise ValueError('No se pudo identificar un punto único para cargar el diseño en la guía.')
    position = locations[0].end()
    return source[:position] + f"\necho '{tag}';\n" + source[position:]


def install(args):
    filename = args.page
    page = args.moodle / 'blocks/myprogress' / filename
    previous = page.read_bytes()
    single_herbs = filename == 'single-herbs-study-guide.php'
    updated = update_page(previous.decode('utf-8'), MOODLE_TAG if single_herbs else TAG).encode('utf-8')
    release = None if single_herbs else args.guide.resolve(strict=True)
    directory = page.parent if single_herbs else release / 'comparisons'
    changes = {}
    for name in ASSETS:
        with urlopen(f'{args.source_url.rstrip("/")}/{name}', timeout=40) as response:
            content = response.read(128 * 1024)
        if b'formula-study-compact-options' not in content:
            raise ValueError(f'El archivo descargado no contiene el diseño esperado: {name}.')
        target = directory / name
        if not target.is_file() or target.read_bytes() != content:
            changes[target] = content
    if previous != updated:
        changes[page] = updated

    with ExitStack() as stack:
        drafts = {}
        for target, content in changes.items():
            parent = stack.enter_context(tempfile.TemporaryDirectory(prefix='.formula-compact-', dir=target.parent))
            draft = Path(parent) / target.name
            draft.write_bytes(content)
            if target.is_file():
                shutil.copystat(target, draft)
                owner = target.stat()
                os.chown(draft, owner.st_uid, owner.st_gid)
            else:
                draft.chmod(0o644)
            drafts[target] = draft
        subprocess.run(['php', '-l', str(drafts.get(page, page))], check=True)
        if not changes:
            print('El diseño compacto ya estaba instalado.')
            return

        if page.read_bytes() != previous or (release is not None and args.guide.resolve(strict=True) != release):
            raise ValueError('La página activa cambió durante la instalación.')
        args.backups.mkdir(parents=True, exist_ok=True)
        backup = Path(tempfile.mkdtemp(prefix='formula-study-guide-compact-', dir=args.backups))
        for target in drafts:
            if target.is_file():
                shutil.copy2(target, backup / target.name)
        installed = []
        try:
            for target, draft in drafts.items():
                os.replace(draft, target)
                installed.append(target)
        except OSError:
            for target in reversed(installed):
                saved = backup / target.name
                if saved.is_file():
                    shutil.copy2(saved, target)
                else:
                    target.unlink()
            raise
    print('Instalado. El título, el audio y los enlaces de la guía comparten una cabecera compacta.')
    if single_herbs:
        print('Archivos de diseño en /blocks/myprogress/ · versión 12.')
    print(f'Respaldo en {backup}')


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--source-url', required=True)
    parser.set_defaults(page='formulas-study-guide.php')
    pages = parser.add_mutually_exclusive_group()
    pages.add_argument('--single-herbs', dest='page', action='store_const', const='single-herbs-study-guide.php',
                       help='Aplicar el diseño a la guía de hierbas individuales.')
    pages.add_argument('--single-herbs-list', dest='page', action='store_const', const='single-herbs-list.php',
                       help='Aplicar el diseño a la lista de hierbas individuales.')
    parser.add_argument('--moodle', type=Path, default='/var/www/html/moodle')
    parser.add_argument('--guide', type=Path, default='/var/www/acupuncturetests-study-guide/current')
    parser.add_argument('--backups', type=Path, default='/var/backups/acupuncturetests')
    try:
        install(parser.parse_args())
    except (ValueError, OSError, subprocess.CalledProcessError) as error:
        raise SystemExit(f'No se pudo instalar el diseño compacto. {error}') from error
