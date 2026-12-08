#!/usr/bin/env python3
"""Publish the audio reviews for the Single Herbs Comparisons indexes and reader."""

import argparse
import json
import os
import re
import shutil
import tempfile
from concurrent.futures import ThreadPoolExecutor
from pathlib import Path
from urllib.request import Request, urlopen


PAGES = {'index.html': ('en', 247), 'index-es.html': ('es', 148)}
PLAYER = ('herb-note-audio.css', 'herb-note-audio.js')
READER = ('continuous-reader.js', 'continuous-reader.html')
READER_VERSION = 'herb-prompts-answers-1'
ANSWERS = 'herb-prompt-answers.json'


def reviews(page, html):
    language, expected = PAGES[page]
    chapters = re.findall(rb'data-chapter-url="([a-z0-9-]+)\.html"', html)
    spanish = language == 'es'
    if len(chapters) != expected or len(set(chapters)) != expected:
        raise ValueError(f'{page} debe contener {expected} fichas únicas.')
    if any(chapter.endswith(b'-es') != spanish for chapter in chapters):
        raise ValueError(f'{page} contiene fichas en otro idioma.')
    slugs = [(chapter[:-3] if spanish else chapter).decode('ascii') for chapter in chapters]
    return [f'audio-reviews/herb-note-{slug}-{language}.mp3' for slug in slugs]


def fetch(base, relative):
    url = f'{base.rstrip("/")}/{relative}'
    try:
        with urlopen(Request(url, headers={'Cache-Control': 'no-cache'}), timeout=45) as response:
            return response.read(2 * 1024 * 1024)
    except OSError as error:
        raise OSError(f'No se pudo descargar {url}. {error}') from error


def has_recording(path):
    if not path.is_file() or path.stat().st_size < 4000:
        return False
    with path.open('rb') as recording:
        return recording.read(3) == b'ID3'


def publish(args):
    release = args.guide.resolve(strict=True)
    destination = release / 'comparisons'
    active_pages = {page: (destination / page).read_bytes() for page in PAGES}
    with tempfile.TemporaryDirectory(prefix='.audio-fichas-hierbas-', dir=destination) as temporary:
        stage = Path(temporary)
        (stage / 'audio-reviews').mkdir()
        media = []
        samples = []
        indexes_current = True
        prompt_media = []
        for page in PAGES:
            html = fetch(args.source_url, page)
            if b'data-herb-note-audio' not in html or b'herb-note-audio.js?v=1' not in html:
                raise ValueError(f'No se encontró el reproductor en {page}.')
            records = reviews(page, html)
            if set(records) != set(reviews(page, active_pages[page])):
                raise ValueError(f'Las fichas publicadas en {page} difieren de las de esta versión.')
            media.extend(records)
            samples.extend((records[0], records[len(records) // 2], records[-1]))
            prompts = [relative.replace('herb-note-', 'herb-prompts-', 1) for relative in records]
            prompt_media.extend(prompts)
            samples.extend((prompts[0], prompts[len(prompts) // 2], prompts[-1]))
            (stage / page).write_bytes(html)
            indexes_current = indexes_current and html == active_pages[page]

        if indexes_current:
            media = [relative for relative in media if not has_recording(destination / relative)]
        active_reader = destination / 'continuous-reader.html'
        active_html = active_reader.read_bytes() if active_reader.is_file() else b''
        if b'herb-prompts-audio-1' in active_html or READER_VERSION.encode() in active_html:
            media.extend(relative for relative in prompt_media if not has_recording(destination / relative))
        else:
            media.extend(prompt_media)

        def download(relative):
            data = fetch(args.source_url, relative)
            if not data or (relative.endswith('.mp3') and (len(data) < 4000 or not data.startswith(b'ID3'))):
                raise ValueError(f'La descarga de {relative} está incompleta.')
            (stage / relative).write_bytes(data)

        print(f'Descargando el reproductor, el lector y {len(media)} audios.', flush=True)
        with ThreadPoolExecutor(max_workers=8) as executor:
            list(executor.map(download, [*media, *PLAYER, ANSWERS, *READER]))

        answers = json.loads((stage / ANSWERS).read_bytes())
        expected_keys = {Path(relative).stem[len('herb-prompts-'):] for relative in prompt_media}
        if not isinstance(answers, dict) or answers.keys() != expected_keys:
            raise ValueError('Las respuestas escritas no coinciden con las fichas del lector.')

        script, reader = READER
        if (f'{script}?v={READER_VERSION}'.encode() not in (stage / reader).read_bytes() or
                ANSWERS.encode() not in (stage / script).read_bytes()):
            raise ValueError('El lector descargado no contiene el repaso de cada ficha.')

        if (args.guide.resolve(strict=True) != release or
                any((destination / page).read_bytes() != html for page, html in active_pages.items())):
            raise ValueError('La versión activa cambió durante la descarga.')

        files = [*media, *PLAYER, *PAGES, ANSWERS, *READER]
        changed = [relative for relative in files if not (destination / relative).is_file() or
                   (stage / relative).read_bytes() != (destination / relative).read_bytes()]
        if changed:
            args.backups.mkdir(parents=True, exist_ok=True)
            backup = Path(tempfile.mkdtemp(prefix='audio-fichas-hierbas-', dir=args.backups))
            for relative in changed:
                current = destination / relative
                if current.is_file():
                    saved = backup / relative
                    saved.parent.mkdir(parents=True, exist_ok=True)
                    shutil.copy2(current, saved)
            print(f'Respaldo en {backup}', flush=True)

            (destination / 'audio-reviews').mkdir(exist_ok=True)
            for relative in changed:
                staged = stage / relative
                staged.chmod(0o644)
                os.replace(staged, destination / relative)
        else:
            print('Los archivos ya estaban instalados.', flush=True)

    checks = [*PAGES, *(f'{asset}?v=1' for asset in PLAYER), reader, f'{script}?v={READER_VERSION}',
              f'{ANSWERS}?v=1', *samples]
    for relative in checks:
        if fetch(args.public_url, relative) != (destination / relative.split('?')[0]).read_bytes():
            raise ValueError(f'El servidor devuelve otra versión de {relative}.')
    print('Publicado y verificado. Las respuestas escritas se pueden desplegar debajo del audio.')


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--source-url', required=True)
    parser.add_argument('--guide', type=Path, default='/var/www/acupuncturetests-study-guide/current')
    parser.add_argument('--backups', type=Path, default='/var/backups/acupuncturetests')
    parser.add_argument('--public-url', default='https://www.acupuncturetests.com/study-guide/comparisons')
    try:
        publish(parser.parse_args())
    except (ValueError, OSError) as error:
        raise SystemExit(f'No se pudo completar la publicación. {error}') from error
