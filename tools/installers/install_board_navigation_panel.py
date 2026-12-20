"""Unify the navigation panel across the five Moodle boards."""

import argparse
from contextlib import ExitStack
import os
from pathlib import Path
import shutil
import subprocess
import tempfile


SCRIPT_EDITS = [
    (
        "    if (!main) return;",
        "    if (!main || main.querySelector('.herbology-navigation')) return;",
    ),
    (
        "(main|comparison|secondary|practice|quiz|mock|exams|simulation)$",
        "(main|comparison|secondary|practice|quiz|mock|exams|simulation|audio)$",
    ),
    (
        "        if (isHerbReference(url) || isHerbAudio(url)) {",
        "        if (isHerbAudio(url)) return 'audio';\n"
        "        if (isHerbReference(url)) {",
    ),
    (
        "        ...(foundations ? [['audio', 'Audio', 'Audio', 'audio']] : []),",
        "        ['audio', 'Audio', 'Audio', 'audio'],",
    ),
    (
        '                if ((studyModule || id !== currentSection) && moduleSections && !moduleSections.includes(id)) {',
        "                const knownUnavailable = moduleSections && !moduleSections.includes(id);\n"
        "                if ((id === 'audio' && !moduleSections?.includes(id))\n"
        "                    || ((studyModule || id !== currentSection) && knownUnavailable)) {",
    ),
    (
        "            const url = new URL(subdirectory + (studyGuide ? guide : board), page.origin);",
        "            const destination = studyGuide ? guide : id === 'audio'\n"
        "                ? '/blocks/myprogress/herbology-audio-review.php' : board;\n"
        "            const url = new URL(subdirectory + destination, page.origin);",
    ),
    (
        "            } else {\n                url.searchParams.set('track', herbologyTrack);",
        "            } else if (herbologyTrack) {\n                url.searchParams.set('track', herbologyTrack);",
    ),
    (
        "    const compactBack = foundations && !guideHome;\n"
        "    const label = guideHome ? (spanish ? '← Panel principal' : '← Main Dash Board')\n"
        "        : compactBack ? (spanish ? '← Atrás' : '← Back')\n"
        "        : (spanish ? '← Volver a la página anterior' : '← Back to previous page');",
        "    const compactBack = Boolean(currentSection) && !guideHome;\n"
        "    const label = guideHome ? (spanish ? '← Panel principal' : '← Main Dash Board')\n"
        "        : compactBack ? (spanish ? '← Atrás' : '← Back')\n"
        "        : (spanish ? '← Volver a la página anterior' : '← Back to previous page');",
    ),
    (
        "        stylesheet.href = new URL(foundations ? 'herbology-quiz-origin.css?v=6-audio-1'\n"
        "            : 'herbology-quiz-origin.css?v=6', assets).href;",
        "        stylesheet.href = new URL('herbology-quiz-origin.css?v=7-board-nav', assets).href;",
    ),
]
STYLE_EDITS = [
    (
        "    display: flex;\n    flex-wrap: wrap;\n    gap: .35rem;\n    min-width: 0;",
        "    display: flex;\n    flex: 1 1 35rem;\n    flex-wrap: wrap;\n    gap: .35rem;\n    min-width: 0;",
    ),
    (
        ".herbology-navigation__links a[aria-current] {",
        ".herbology-navigation__links a[aria-current],\n"
        ".herbology-navigation__links a[aria-current]:hover {",
    ),
]
REGISTER = r"""
define('CLI_SCRIPT', true);
require $argv[1];
$head = (string) get_config('core', 'additionalhtmlhead');
$pattern = <<<'REGEX'
~(<script\b[^>]*\bsrc\s*=\s*["'][^"']*/study-guide/comparisons/herbology-quiz-origin\.js)(?:\?[^"']*)?(?=["'])~i
REGEX;
$updated = preg_replace($pattern, '${1}?v=45-board-nav-1', $head, -1, $count);
if ($updated === null) {
    throw new RuntimeException('No se pudo leer la etiqueta de navegación.');
}
if ($count === 0) {
    $url = htmlspecialchars($CFG->wwwroot . '/study-guide/comparisons/herbology-quiz-origin.js?v=45-board-nav-1', ENT_QUOTES);
    $updated = rtrim($head) . PHP_EOL . '<script defer src="' . $url . '"></script>' . PHP_EOL;
}
if ($updated !== $head && !set_config('additionalhtmlhead', $updated)) {
    throw new RuntimeException('No se pudo actualizar la versión de la barra.');
}
echo "BOARD_NAV_READY\n";
"""


def update(path, edits):
    original = path.read_bytes()
    newline = '\r\n' if b'\r\n' in original else '\n'
    updated = original.decode('utf-8').replace('\r\n', '\n')
    for old, new in edits:
        if updated.count(new) == 1:
            continue
        alternatives = (old,) if isinstance(old, str) else old
        matches = [candidate for candidate in alternatives if updated.count(candidate) == 1]
        if len(matches) != 1:
            raise SystemExit(f'{path.name} tiene una versión distinta. Los archivos siguen intactos.')
        updated = updated.replace(matches[0], new, 1)
    return original, updated.replace('\n', newline).encode('utf-8')


def install(moodle, guide, backup_root):
    assets = guide / 'comparisons'
    changes = {}
    for filename, edits in [
        ('herbology-quiz-origin.js', SCRIPT_EDITS),
        ('herbology-quiz-origin.css', STYLE_EDITS),
    ]:
        target = (assets / filename).resolve()
        if not target.is_file():
            raise SystemExit(f'No se encontró {target}. Los archivos siguen intactos.')
        original, updated = update(target, edits)
        if original != updated:
            changes[target] = updated

    config = moodle / 'config.php'
    if not config.is_file():
        raise SystemExit(f'No se encontró {config}. Los archivos siguen intactos.')
    with ExitStack() as stack:
        drafts = {}
        if changes:
            backup = Path(tempfile.mkdtemp(prefix='board-navigation-', dir=backup_root))
            for target, content in changes.items():
                directory = Path(stack.enter_context(tempfile.TemporaryDirectory(dir=target.parent)))
                draft = directory / target.name
                draft.write_bytes(content)
                info = target.stat()
                os.chown(draft, info.st_uid, info.st_gid)
                shutil.copymode(target, draft)
                shutil.copy2(target, backup / target.name)
                drafts[target] = draft
        replaced = []
        try:
            for target, draft in drafts.items():
                os.replace(draft, target)
                replaced.append(target)
            result = subprocess.run(
                ['php', '-r', REGISTER, '--', str(config)],
                stdout=subprocess.PIPE,
                text=True,
                check=True,
            )
            messages = result.stdout.splitlines()
            if not messages or messages.pop() != 'BOARD_NAV_READY':
                raise RuntimeError(result.stdout.strip() or 'No se pudo actualizar la versión de la barra.')
            if messages:
                print('\n'.join(messages))
        except (OSError, RuntimeError, subprocess.CalledProcessError):
            for target in reversed(replaced):
                shutil.copy2(backup / target.name, target)
            raise
    if changes:
        print(f'Instalado. Panel de navegación común para los cinco boards. Respaldo en {backup}')
    else:
        print('El panel de navegación ya está actualizado.')


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--moodle', type=Path, default=Path('/var/www/html/moodle'))
    parser.add_argument('--guide', type=Path)
    parser.add_argument('--backups', type=Path, default=Path('/var/backups'))
    args = parser.parse_args()
    public_guide = Path('/var/www/acupuncturetests-study-guide/current')
    guide = args.guide or (public_guide if public_guide.is_dir() else args.moodle / 'study-guide')
    install(args.moodle.resolve(), guide.resolve(), args.backups.resolve())
