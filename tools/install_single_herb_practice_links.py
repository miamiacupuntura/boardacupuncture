#!/usr/bin/env python3
"""Restore the two library links for Single Herbs Practice in the active Study Guide."""
import argparse
import os
from pathlib import Path
from tempfile import TemporaryDirectory
from urllib.request import urlopen


FILES = {
    'single-herb-practice-redirect.js': b"location.replace(destination)",
    'single-herb-practice.html': b"track=herbs&amp;from=library&amp;lang=en",
    'single-herb-practice-es.html': b"track=herbs&amp;from=library&amp;lang=es",
}


def install(guide, source_url):
    release = guide.resolve(strict=True)
    target = release / 'comparisons'
    installed = []
    with TemporaryDirectory(prefix='.single-herb-practice-', dir=target) as directory:
        stage = Path(directory)
        for name, marker in FILES.items():
            with urlopen(f'{source_url.rstrip("/")}/study-guide/comparisons/{name}', timeout=30) as response:
                content = response.read()
            if marker not in content:
                raise ValueError(f'No se reconoció el archivo descargado {name}.')
            pending = stage / name
            pending.write_bytes(content)
            pending.chmod(0o644)
            existing = target / name
            if existing.exists() and existing.read_bytes() != content:
                raise ValueError(f'{name} ya existe con contenido distinto. Se conservó la copia del servidor.')
        try:
            for name in FILES:
                if guide.resolve(strict=True) != release:
                    raise ValueError('La versión activa de la guía cambió durante la instalación.')
                destination = target / name
                if not destination.exists():
                    os.link(stage / name, destination)
                    installed.append(destination)
        except (OSError, ValueError):
            for destination in reversed(installed):
                destination.unlink()
            raise
    print('Enlaces de práctica de hierbas individuales disponibles en inglés y español.')


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--source-url', required=True)
    parser.add_argument('--guide', type=Path, default=Path('/var/www/acupuncturetests-study-guide/current'))
    args = parser.parse_args()
    try:
        install(args.guide, args.source_url)
    except (OSError, ValueError) as error:
        raise SystemExit(f'No se pudo restaurar el enlace de práctica. {error}') from error
