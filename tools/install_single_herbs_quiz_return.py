#!/usr/bin/env python3
"""Install the return link used by the Single Herbs Quiz and its existing practice alias."""
import argparse
import os
import subprocess
from pathlib import Path
from tempfile import TemporaryDirectory
from urllib.request import urlopen


FILES = {
    'blocks/menu/single-herbs-quiz-return.js': b'data-single-herbs-quiz-return',
    'study-guide/comparisons/single-herb-practice-redirect.js': b'fromsingleherbsquiz',
    'study-guide/comparisons/single-herb-practice.html': b'single-herb-practice-redirect.js',
    'study-guide/comparisons/single-herb-practice-es.html': b'single-herb-practice-redirect.js',
}
REGISTER = r'''
define('CLI_SCRIPT', true);
require getcwd() . '/config.php';
$tag = '<script defer src="' . (new moodle_url('/blocks/menu/single-herbs-quiz-return.js', ['v' => 1]))->out()
    . '"></script>';
$head = (string)($CFG->additionalhtmlhead ?? '');
if (!str_contains($head, $tag) && !set_config('additionalhtmlhead', rtrim($head) . PHP_EOL . $tag)) {
    throw new RuntimeException('No se pudo activar el enlace de regreso de Single Herbs Quiz.');
}
'''


def install(args):
    guide = args.guide.resolve(strict=True)
    installed = {}
    try:
        for relative, marker in FILES.items():
            with urlopen(f'{args.source_url.rstrip("/")}/{relative}', timeout=30) as response:
                content = response.read()
            if marker not in content:
                raise ValueError(f'Archivo no reconocido: {relative}.')
            prefix = 'study-guide/'
            path = guide / relative[len(prefix):] if relative.startswith(prefix) else args.moodle / relative
            old = path.read_bytes() if path.exists() else None
            if old == content:
                continue
            if path.suffix == '.html' and old is not None:
                # A live custom alias takes precedence over the repository copy.
                continue
            replace(path, content)
            installed[path] = old
        subprocess.run(['php', '-r', REGISTER], cwd=args.moodle, check=True)
    except (OSError, ValueError, subprocess.CalledProcessError):
        for path, old in reversed(installed.items()):
            if old is None:
                path.unlink()
            else:
                replace(path, old)
        raise
    print('Instalado. Las categorías abiertas desde Single Herbs Quiz ya tienen el enlace de regreso.')


def replace(path, content):
    with TemporaryDirectory(prefix='.single-herbs-quiz-', dir=path.parent) as temp:
        draft = Path(temp) / path.name
        draft.write_bytes(content)
        draft.chmod(0o644)
        if path.exists():
            old = path.stat()
            os.chown(draft, old.st_uid, old.st_gid)
            draft.chmod(old.st_mode & 0o777)
        os.replace(draft, path)


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--moodle', type=Path, default=Path('/var/www/html/moodle'))
    parser.add_argument('--guide', type=Path, default=Path('/var/www/acupuncturetests-study-guide/current'))
    parser.add_argument('--source-url', required=True)
    args = parser.parse_args()
    try:
        install(args)
    except (OSError, ValueError, subprocess.CalledProcessError) as error:
        raise SystemExit(f'No se pudo instalar el regreso de Single Herbs Quiz. {error}') from error
