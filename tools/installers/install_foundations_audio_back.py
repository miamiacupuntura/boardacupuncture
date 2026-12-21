"""Return from a Foundations audio player to the full catalog."""

import argparse
from contextlib import ExitStack
import os
from pathlib import Path
import shutil
import subprocess
import tempfile


SCRIPT_EDITS = [('    const origin = guideHome ? (isDashboard(explicit) ? explicit : dashboard)\n'
  '        : explicit || (launchedMoodle && allowedOrigin(localPath(activityLauncher)))\n',
  '    let audioBack = null;\n'
  "    if (isFoundationGuide(page) && pageView === 'audio') {\n"
  "        if (main.querySelector('.foundations-audio__player')) {\n"
  '            audioBack = new URL(source);\n'
  "            audioBack.search = new URLSearchParams({area: 'foundations', view: 'audio', lang: "
  "spanish ? 'es' : 'en'});\n"
  "            audioBack.hash = '';\n"
  '        } else {\n'
  '            const outsideAudio = [explicit, previousPage].find(url =>\n'
  "                url && !(isFoundationGuide(url) && url.searchParams.get('view') === 'audio'));\n"
  "            const libraryBack = new URL('#foundations-audio', guideUrl);\n"
  "            libraryBack.searchParams.set('lang', spanish ? 'es' : 'en');\n"
  '            audioBack = outsideAudio || libraryBack;\n'
  '        }\n'
  '    }\n'
  '    const origin = guideHome ? (isDashboard(explicit) ? explicit : dashboard)\n'
  '        : audioBack || explicit || (launchedMoodle && allowedOrigin(localPath(activityLauncher)))\n'),
 ('    if (!explicit && !guideHome) {', '    if (!explicit && !guideHome && !audioBack) {')]

PHP_EDITS = [('        <a href="<?php echo $libraryurl->out(); ?>"><?php echo $spanish ? \'← Guía de estudio\' : '
  "'← Study Guide'; ?></a>\n"
  '        <a href="<?php echo $languageurl->out(); ?>"',
  '        <a href="<?php echo $languageurl->out(); ?>"'),
 ("$sectionurl = new moodle_url($audiourl, [], 'foundations-audio-' . $section);\n"
  'if ($lesson) {\n'
  "    $audioparams['lesson']",
  "if ($lesson) {\n    $audioparams['lesson']"),
 ('        <?php if ($lesson): ?>\n'
  '            <p><a href="<?php echo $sectionurl->out(); ?>"><?php echo s(\'← \' . $selected[0]); '
  '?></a></p>\n'
  '        <?php endif; ?>\n'
  '        <h2 id="foundations-audio-title">',
  '        <h2 id="foundations-audio-title">')]

REGISTER = r"""
define('CLI_SCRIPT', true);
require $argv[1];
$head = (string) get_config('core', 'additionalhtmlhead');
$pattern = <<<'REGEX'
~(<script\b[^>]*\bsrc\s*=\s*["'][^"']*/study-guide/comparisons/herbology-quiz-origin\.js)(?:\?[^"']*)?(?=["'])~i
REGEX;
$updated = preg_replace($pattern, '${1}?v=46-foundations-audio-back', $head, -1, $count);
if ($updated === null) {
    throw new RuntimeException('No se pudo leer la etiqueta de navegación.');
}
if ($count === 0) {
    $url = htmlspecialchars($CFG->wwwroot . '/study-guide/comparisons/herbology-quiz-origin.js?v=46-foundations-audio-back', ENT_QUOTES);
    $updated = rtrim($head) . PHP_EOL . '<script defer src="' . $url . '"></script>' . PHP_EOL;
}
if ($updated !== $head && !set_config('additionalhtmlhead', $updated)) {
    throw new RuntimeException('No se pudo actualizar la versión de la barra.');
}
echo "FOUNDATIONS_AUDIO_BACK_READY\n";
"""


def update(path, edits):
    original = path.read_bytes()
    newline = '\r\n' if b'\r\n' in original else '\n'
    updated = original.decode('utf-8').replace('\r\n', '\n')
    for old, new in edits:
        if updated.count(old) == 1:
            updated = updated.replace(old, new, 1)
        elif updated.count(old) != 0 or updated.count(new) != 1:
            raise SystemExit(f'{path.name} tiene una versión distinta. Los archivos siguen intactos.')
    return original, updated.replace('\n', newline).encode('utf-8')


def install(moodle, guide, backup_root):
    assets = guide / 'comparisons'
    changes = {}
    for folder, filename, edits in [
        (assets, 'herbology-quiz-origin.js', SCRIPT_EDITS),
        (moodle / 'blocks/myprogress', 'foundations-audio.php', PHP_EDITS),
    ]:
        target = (folder / filename).resolve()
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
            backup = Path(tempfile.mkdtemp(prefix='foundations-audio-back-', dir=backup_root))
            for target, content in changes.items():
                directory = Path(stack.enter_context(tempfile.TemporaryDirectory(dir=target.parent)))
                draft = directory / target.name
                draft.write_bytes(content)
                if draft.suffix == '.php':
                    subprocess.run(['php', '-l', str(draft)], check=True)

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
            if not messages or messages.pop() != 'FOUNDATIONS_AUDIO_BACK_READY':
                raise RuntimeError(result.stdout.strip() or 'No se pudo actualizar la versión de la barra.')
            if messages:
                print('\n'.join(messages))
        except (OSError, RuntimeError, subprocess.CalledProcessError):
            for target in reversed(replaced):
                shutil.copy2(backup / target.name, target)
            raise
    if changes:
        print(f'Instalado. Atrás vuelve al catálogo de Audio Review de Foundations. Respaldo en {backup}')
    else:
        print('El regreso del Audio Review ya está actualizado.')


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--moodle', type=Path, default=Path('/var/www/html/moodle'))
    parser.add_argument('--guide', type=Path)
    parser.add_argument('--backups', type=Path, default=Path('/var/backups'))
    args = parser.parse_args()
    public_guide = Path('/var/www/acupuncturetests-study-guide/current')
    guide = args.guide or (public_guide if public_guide.is_dir() else args.moodle / 'study-guide')
    install(args.moodle.resolve(), guide.resolve(), args.backups.resolve())
