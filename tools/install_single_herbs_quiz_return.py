#!/usr/bin/env python3
"""Install the return link used by the Single Herbs Quiz and its existing practice alias."""
import argparse
import os
import re
import subprocess
from pathlib import Path
from tempfile import TemporaryDirectory
from urllib.request import urlopen


FILES = {
    'blocks/menu/single-herbs-quiz-return.js': b'data-single-herbs-quiz-return',
    'study-guide/comparisons/single-herb-practice-redirect.js': b'destination.hash = incoming.hash',
    'study-guide/comparisons/single-herb-practice.html': b'single-herb-practice-redirect.js',
    'study-guide/comparisons/single-herb-practice-es.html': b'single-herb-practice-redirect.js',
}
REGISTER = r'''
define('CLI_SCRIPT', true);
require getcwd() . '/config.php';
$tag = '<script defer src="' . (new moodle_url('/blocks/menu/single-herbs-quiz-return.js', ['v' => 2]))->out()
    . '"></script>';
$head = (string)($CFG->additionalhtmlhead ?? '');
$updated = preg_replace('~<script defer src="[^"]*/blocks/menu/single-herbs-quiz-return\.js\?v=1"></script>~', '', $head);
if (!str_contains($updated, $tag)) {
    $updated = rtrim($updated) . PHP_EOL . $tag;
}
if ($updated !== $head && !set_config('additionalhtmlhead', $updated)) {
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
            if path.suffix == '.html' and old is not None and old != content.replace(b'.js?v=2"', b'.js"'):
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
    print('Actualizado. El botón de regreso deja intacto el destino original de cada categoría.')
    report_quiz_routes(args.moodle / 'blocks/menu/herbology-board.php')


def report_quiz_routes(board):
    if not board.is_file():
        print('No se encontró el código de Herbology Board para comprobar los destinos.')
        return
    source = board.read_text(encoding='utf-8', errors='replace')
    interesting = re.compile(r'quizsection|single-herb-practice|Single Herbs Quiz by category|single.?herb.*quiz', re.I)
    print('Rutas configuradas en Herbology Board:')
    matches = [(number, line) for number, line in enumerate(source.splitlines(), 1) if interesting.search(line)]
    for number, line in matches[:30]:
        print(f'{number} · {line.strip()[:300]}')
    if not matches:
        print('La página carga esas rutas desde otro archivo.')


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
