#!/usr/bin/env python3
"""Publish the bilingual Yin and Yang chapter and add its Moodle catalog card."""

import argparse
import os
import re
import shutil
import subprocess
import tempfile
from contextlib import ExitStack
from pathlib import Path
from urllib.request import urlopen

CATALOG = 'blocks/myprogress/study-guide.php'
CHAPTER_PATH = '/study-guide/foundations/yin-yang.html'
PAGE_FILES = ('yin-yang.html', 'yin-yang-es.html')
FOUNDATIONS = re.compile(
    r"(?ms)^(?P<indent>[ \t]+)'foundations'\s*=>\s*\[(?P<area>.*?)^(?P=indent)\],"
)
CHAPTERS = re.compile(r"(?m)^([ \t]+)'chapters'\s*=>\s*\[")
CARD = re.compile(r"(?ms)^(?P<indent>[ \t]+)\[\n.*?^(?P=indent)\],")


def foundations_area(source):
    areas = list(FOUNDATIONS.finditer(source))
    if len(areas) != 1:
        raise ValueError('No se encontró una única sección de Foundations en el catálogo.')
    return areas[0]


def insert_chapter(source, template):
    area = foundations_area(source)
    section = area['area']
    if CHAPTER_PATH in section:
        return source
    cards = [card for card in CARD.finditer(foundations_area(template)['area']) if CHAPTER_PATH in card[0]]
    chapters = list(CHAPTERS.finditer(section))
    if len(cards) != 1 or len(chapters) != 1:
        raise ValueError('No se identificó la tarjeta o el lugar donde añadirla.')
    card = cards[0]
    chapter = chapters[0]
    lines = [chapter[1] + '    ' + line[len(card['indent']):] for line in card[0].splitlines()]
    newline = '\r\n' if '\r\n' in source else '\n'
    offset = area.start('area') + chapter.end()
    tail = source[offset:]
    if tail.startswith(']'):
        tail = newline + chapter[1] + tail
    return source[:offset] + newline + newline.join(lines) + tail


def download(base, path):
    with urlopen(f'{base.rstrip("/")}/{path}', timeout=40) as response:
        return response.read()


def install(args):
    release = args.guide.resolve(strict=True)
    catalog = (args.moodle / CATALOG).resolve(strict=True)
    original = catalog.read_bytes()
    template = download(args.source_url, CATALOG).decode('utf-8')
    updated = insert_chapter(original.decode('utf-8'), template).encode('utf-8')
    directory = release / 'foundations'
    changes = {}
    for filename, language in zip(PAGE_FILES, ('en', 'es')):
        content = download(args.source_url, f'study-guide/foundations/{filename}')
        if f'<html lang="{language}">'.encode() not in content or b'id="chapter-title"' not in content:
            raise ValueError(f'El archivo descargado no contiene el capítulo esperado: {filename}.')
        target = directory / filename
        if not target.is_file() or target.read_bytes() != content:
            changes[target] = content
    if updated != original:
        changes[catalog] = updated
    if not changes:
        print('El capítulo de Yin y Yang ya está publicado en Foundations.')
        return

    with ExitStack() as stack:
        drafts = {}
        directory.mkdir(exist_ok=True)
        for target, content in changes.items():
            workspace = stack.enter_context(tempfile.TemporaryDirectory(prefix='.foundations-', dir=target.parent))
            draft = Path(workspace) / target.name
            draft.write_bytes(content)
            if target.is_file():
                shutil.copystat(target, draft)
                owner = target.stat()
                os.chown(draft, owner.st_uid, owner.st_gid)
            else:
                draft.chmod(0o644)
            drafts[target] = draft
        subprocess.run(['php', '-l', str(drafts.get(catalog, catalog))], check=True)
        if args.guide.resolve(strict=True) != release or catalog.read_bytes() != original:
            raise ValueError('El catálogo o la publicación activa cambiaron durante la instalación.')

        args.backups.mkdir(parents=True, exist_ok=True)
        backup = Path(tempfile.mkdtemp(prefix='foundations-yin-yang-', dir=args.backups))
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
    print('Publicado. Abre Foundations → Study Guide → Yin and Yang.')
    print(f'Respaldo en {backup}')


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--source-url', required=True)
    parser.add_argument('--moodle', type=Path, default='/var/www/html/moodle')
    parser.add_argument('--guide', type=Path, default='/var/www/acupuncturetests-study-guide/current')
    parser.add_argument('--backups', type=Path, default='/var/backups/acupuncturetests')
    try:
        install(parser.parse_args())
    except (OSError, ValueError, subprocess.CalledProcessError) as error:
        raise SystemExit(f'No se pudo publicar Yin y Yang. {error}') from error
