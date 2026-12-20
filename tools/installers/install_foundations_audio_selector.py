"""Install the Foundations Audio tab in the shared navigation assets."""

import argparse
from contextlib import ExitStack
import os
from pathlib import Path
import shutil
import subprocess
import tempfile


SCRIPT_EDITS = [
    (
        "        ['secondary', 'summary'], ['zangfutips', 'comparison'], ['comparison', 'comparison'],\n",
        "        ['secondary', 'summary'], ['zangfutips', 'comparison'], ['comparison', 'comparison'],\n"
        "        ['audio', 'audio'],\n",
    ),
    (
        "        ['simulation', 'Simulation Exam', 'Examen de simulación', 'simulation', 'simulation'],\n",
        "        ['simulation', 'Simulation Exam', 'Examen de simulación', 'simulation', 'simulation'],\n"
        "        ...(foundations ? [['audio', 'Audio', 'Audio', 'audio']] : []),\n",
    ),
    (
        (
            "            link.href = (flashcardIndex && id === 'practice') || (classicIndex && id === 'exams') ? source.href : url.href;\n",
            "            const sameAudioPage = id === 'audio' && currentSection === 'audio';\n"
            "            if (id === 'audio') url.searchParams.set('lang', spanish ? 'es' : 'en');\n"
            "            link.href = sameAudioPage || (flashcardIndex && id === 'practice') || (classicIndex && id === 'exams')\n"
            "                ? source.href : url.href;\n",
        ),
        "            if (id === 'audio') {\n"
        "                url.searchParams.set('lang', spanish ? 'es' : 'en');\n"
        "                if (id === currentSection) {\n"
        "                    const audioOrigin = allowedOrigin(source.searchParams.get(key));\n"
        "                    if (audioOrigin) url.searchParams.set(key, localPath(audioOrigin));\n"
        "                }\n"
        "            }\n"
        "            link.href = (flashcardIndex && id === 'practice') || (classicIndex && id === 'exams')\n"
        "                ? source.href : url.href;\n",
    ),
    (
        "    const label = guideHome ? (spanish ? '← Panel principal' : '← Main Dash Board')\n"
        "        : (spanish ? '← Volver a la página anterior' : '← Back to previous page');",
        "    const compactBack = foundations && !guideHome;\n"
        "    const label = guideHome ? (spanish ? '← Panel principal' : '← Main Dash Board')\n"
        "        : compactBack ? (spanish ? '← Atrás' : '← Back')\n"
        "        : (spanish ? '← Volver a la página anterior' : '← Back to previous page');",
    ),
    (
        "    primary.className = 'herbology-quiz-back';",
        "    primary.className = 'herbology-quiz-back';\n"
        "    if (compactBack) primary.classList.add('board-navigation-back-compact');",
    ),
    (
        "        stylesheet.href = new URL('herbology-quiz-origin.css?v=6', assets).href;",
        "        stylesheet.href = new URL(foundations ? 'herbology-quiz-origin.css?v=6-audio-1'\n"
        "            : 'herbology-quiz-origin.css?v=6', assets).href;",
    ),
]
STYLE_EDITS = [
    (
        ".herbology-navigation .herbology-quiz-back {\n    margin: 0;\n}\n",
        ".herbology-navigation .herbology-quiz-back {\n    margin: 0;\n}\n\n"
        "a.herbology-quiz-back.board-navigation-back-compact {\n"
        "    font-size: 14px;\n"
        "    min-height: 36px;\n"
        "    padding: 6px 10px;\n"
        "    white-space: nowrap;\n"
        "}\n",
    ),
]
REGISTER = r"""
define('CLI_SCRIPT', true);
require $argv[1];
$head = (string) get_config('core', 'additionalhtmlhead');
$pattern = <<<'REGEX'
~(<script\b[^>]*\bsrc\s*=\s*["'][^"']*/study-guide/comparisons/herbology-quiz-origin\.js)(?:\?[^"']*)?(?=["'])~i
REGEX;
$updated = preg_replace($pattern, '${1}?v=44-audio-2', $head, -1, $count);
if ($updated === null) {
    throw new RuntimeException('No se pudo leer la etiqueta de navegación.');
}
if ($count === 0) {
    echo "La barra puede requerir una recarga completa del navegador.\n";
} elseif ($updated !== $head && !set_config('additionalhtmlhead', $updated)) {
    throw new RuntimeException('No se pudo actualizar la versión de la barra.');
}
echo "FOUNDATIONS_AUDIO_NAV_READY\n";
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
            backup = Path(tempfile.mkdtemp(prefix='foundations-audio-navigation-', dir=backup_root))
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
            if not messages or messages.pop() != 'FOUNDATIONS_AUDIO_NAV_READY':
                raise RuntimeError(result.stdout.strip() or 'No se pudo actualizar la versión de la barra.')
            if messages:
                print('\n'.join(messages))
        except (OSError, RuntimeError, subprocess.CalledProcessError):
            for target in reversed(replaced):
                shutil.copy2(backup / target.name, target)
            raise
    if changes:
        print(f'Instalado. Audio abre el selector de categorías de Foundations. Respaldo en {backup}')
    else:
        print('La barra de Foundations ya está actualizada.')


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--moodle', type=Path, default=Path('/var/www/html/moodle'))
    parser.add_argument('--guide', type=Path)
    parser.add_argument('--backups', type=Path, default=Path('/var/backups'))
    args = parser.parse_args()
    public_guide = Path('/var/www/acupuncturetests-study-guide/current')
    guide = args.guide or (public_guide if public_guide.is_dir() else args.moodle / 'study-guide')
    install(args.moodle.resolve(), guide.resolve(), args.backups.resolve())
