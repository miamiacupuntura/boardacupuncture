#!/usr/bin/env python3
"""Publish the bilingual chart Audio Review to the active static Study Guide."""

import argparse
import hashlib
import json
import os
import re
import shutil
import tempfile
from concurrent.futures import ThreadPoolExecutor
from pathlib import Path
from urllib.request import Request, urlopen

CHART_DIGEST = 'baeb8fc04b83186a9cf609d7af7349939853097bb8f46e699c56482f619e7c9f'
PAGE_BASENAME = 'herb-comparison-bank'
PAGES = [f'{PAGE_BASENAME}.html', f'{PAGE_BASENAME}-es.html']
CODE = [f'{PAGE_BASENAME}.css', f'{PAGE_BASENAME}.js']


def read_figures(comparisons):
    charts = json.loads((comparisons / f'{PAGE_BASENAME}-data.json').read_text())['charts']
    relevant = [
        [chart['figure'], chart['title'], [
            [bar['herb'], bar['value'], bar['temperature']] for bar in chart['bars']
        ]] for chart in charts
    ]
    payload = json.dumps(relevant, ensure_ascii=False, separators=(',', ':')).encode()
    if hashlib.sha256(payload).hexdigest() != CHART_DIGEST:
        raise ValueError('Los datos activos de los gráficos difieren de los datos usados para grabar el audio.')
    figures = [chart['figure'] for chart in charts]
    if len(set(figures)) != 117 or any(not re.fullmatch(r'\d+[.]\d+', figure) for figure in figures):
        raise ValueError('No se identificaron las 117 figuras de la guía.')
    return figures


def fetch(url):
    try:
        with urlopen(Request(url, headers={'Cache-Control': 'no-cache'}), timeout=40) as response:
            return response.read(2 * 1024 * 1024)
    except OSError as error:
        raise OSError(f'No se pudo descargar {url}. {error}') from error


def verify_public(url, comparisons, figures):
    samples = [
        f'audio-reviews/herb-chart-{figure}-{lang}.mp3'
        for figure in ['guide', figures[0], figures[-1]] for lang in ('en', 'es')
    ]
    versions = [f'{CODE[0]}?v=chart-audio', f'{CODE[1]}?v=interpretacion']
    samples = [f'{file}?v=interpretacion' for file in samples]
    for file in [*PAGES, *versions, *samples]:
        installed = comparisons / file.split('?')[0]
        if fetch(f'{url.rstrip("/")}/{file}') != installed.read_bytes():
            raise ValueError(f'La instalación terminó, pero la dirección pública devuelve otra versión de {file}.')


def publish(args):
    release = args.guide.resolve(strict=True)
    comparisons = release / 'comparisons'
    figures = read_figures(comparisons)
    media = [
        f'audio-reviews/herb-chart-{figure}-{lang}.mp3'
        for figure in ['guide', *figures] for lang in ('en', 'es')
    ]
    files = [*media, *CODE, *PAGES]
    backups = args.backups
    print(f'Descargando el reproductor y {len(media)} audios.', flush=True)

    with tempfile.TemporaryDirectory(prefix='.audio-graficos-', dir=comparisons) as temporary:
        stage = Path(temporary)
        (stage / 'audio-reviews').mkdir()

        def download(relative):
            data = fetch(f'{args.source_url.rstrip("/")}/{relative}')
            if not data or (relative.endswith('.mp3') and (len(data) < 4000 or not data.startswith(b'ID3'))):
                raise ValueError(f'La descarga de {relative} está incompleta.')
            dest = stage / relative
            dest.write_bytes(data)
            dest.chmod(0o644)

        with ThreadPoolExecutor(max_workers=8) as executor:
            list(executor.map(download, files))

        if any(b'class="herb-chart-audio-guide"' not in (stage / page).read_bytes() for page in PAGES):
            raise ValueError('No se encontró el repaso general en las dos páginas descargadas.')
        if b'function chartAudio(' not in (stage / CODE[1]).read_bytes():
            raise ValueError('No se encontró el reproductor por figura en el código descargado.')
        if args.guide.resolve(strict=True) != release or read_figures(comparisons) != figures:
            raise ValueError('La versión activa cambió durante la descarga.')
        changed = [
            relative for relative in files
            if not (comparisons / relative).is_file()
            or (stage / relative).read_bytes() != (comparisons / relative).read_bytes()
        ]
        if changed:
            backups.mkdir(parents=True, exist_ok=True)
            backup = Path(tempfile.mkdtemp(prefix='audio-graficos-', dir=backups))
            for relative in changed:
                current = comparisons / relative
                if current.is_file():
                    target = backup / relative
                    target.parent.mkdir(parents=True, exist_ok=True)
                    shutil.copy2(current, target)
            print('Respaldo:', backup, flush=True)
            (comparisons / 'audio-reviews').mkdir(exist_ok=True)
            for relative in changed:
                os.replace(stage / relative, comparisons / relative)
        else:
            print('Los archivos ya estaban instalados.', flush=True)

    verify_public(args.public_url, comparisons, figures)
    print('Publicado y verificado. El repaso general y las 117 figuras tienen audio en ambos idiomas.')


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--source-url', required=True)
    parser.add_argument('--guide', default='/var/www/acupuncturetests-study-guide/current', type=Path)
    parser.add_argument('--backups', default='/var/backups/acupuncturetests', type=Path)
    parser.add_argument('--public-url', default='https://www.acupuncturetests.com/study-guide/comparisons')
    try:
        publish(parser.parse_args())
    except (ValueError, OSError, KeyError, TypeError) as error:
        raise SystemExit(f'No se pudo completar la publicación. {error}') from error
