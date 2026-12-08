#!/usr/bin/env python3
"""Install bilingual audio inside the existing Moodle herbal combination cards."""

import argparse
import hashlib
import json
import os
import re
import shutil
import subprocess
import tempfile
from concurrent.futures import ThreadPoolExecutor
from pathlib import Path
from urllib.request import urlopen

PAGE = 'blocks/myprogress/common-herbal-combinations.php'
DATA_DIGEST = '5c81d409e9f5234c5121163868bb0b79e5a405c3b0b225770c2d76766c27e957'
DATA = re.compile(r"""<<<[ \t]*['"]?JSON['"]?[ \t]*\n(.*?)\n[ \t]*JSON[ \t]*,""", re.S)
ANCHOR = re.compile(r'(?m)^(?P<indent>[ \t]*)<ul class="herb-combos__roles">')
MARKER = 'class="herb-combos__card-audio"'
PLAYER = """<?php
$cardreviewlanguage = optional_param('ui', '', PARAM_ALPHAEXT);
if ($cardreviewlanguage === '') {
    $cardreviewlanguage = optional_param('lang', current_language(), PARAM_ALPHAEXT);
}
$cardreviewspanish = preg_match('/^es(?:[-_]|$)/i', $cardreviewlanguage) === 1;
$cardreviewurl = new moodle_url(sprintf(
    '/study-guide/comparisons/audio-reviews/common-herbal-card-%d-%02d-%s.mp3',
    $groupindex + 1,
    $itemindex + 1,
    $cardreviewspanish ? 'es' : 'en'
));
?>
<audio class="herb-combos__card-audio" controls preload="none"
    style="display:block;width:min(22rem,100%);height:40px;margin:8px 0"
    aria-label="<?php echo s(($cardreviewspanish ? 'Repaso en audio' : 'Audio review') . ' · ' . $item['title']); ?>">
    <source src="<?php echo $cardreviewurl->out(); ?>" type="audio/mpeg">
</audio>
"""


def read_groups(source):
    found = DATA.search(source)
    if not found:
        raise ValueError('No se encontró el bloque JSON de las fichas en Moodle.')
    groups = json.loads(found[1])
    canonical = json.dumps(groups, ensure_ascii=False, separators=(',', ':')).encode()
    if hashlib.sha256(canonical).hexdigest() != DATA_DIGEST:
        raise ValueError('Las fichas de Moodle difieren del contenido usado para grabar estos audios.')
    return groups


def update_page(source):
    if source.count(MARKER) == 1:
        return source
    matches = list(ANCHOR.finditer(source))
    if MARKER in source or len(matches) != 1:
        raise ValueError('No se encontró un lugar único para poner el reproductor dentro de cada ficha.')
    match = matches[0]
    indent = match['indent']
    block = ''.join(indent + line + '\n' for line in PLAYER.splitlines())
    if '\r\n' in source:
        block = block.replace('\n', '\r\n')
    return source[:match.start()] + block + source[match.start():]


def fetch_recordings(groups, url, stage):
    names = [
        f'common-herbal-card-{group_number}-{card_number:02d}-{language}.mp3'
        for group_number, group in enumerate(groups, 1)
        for card_number in range(1, len(group['items']) + 1)
        for language in ('en', 'es')
    ]

    def download(name):
        try:
            with urlopen(f'{url.rstrip("/")}/{name}', timeout=45) as response:
                data = response.read(1024 * 1024)
        except OSError as error:
            raise OSError(f'No se pudo descargar {name}. {error}') from error
        if len(data) < 4000 or not data.startswith(b'ID3'):
            raise ValueError(f'La descarga de {name} no contiene el audio esperado.')
        path = stage / name
        path.write_bytes(data)
        path.chmod(0o644)
        return path

    print(f'Descargando {len(names)} audios de las fichas.', flush=True)
    with ThreadPoolExecutor(max_workers=8) as executor:
        return list(executor.map(download, names))


def install(args):
    page = args.root / PAGE
    original = page.read_bytes()
    source = original.decode('utf-8')
    groups = read_groups(source)
    draft_bytes = update_page(source).encode('utf-8')
    release = args.guide.resolve(strict=True)
    audio_directory = release / 'comparisons' / 'audio-reviews'
    if not audio_directory.is_dir():
        raise ValueError(f'No se encontró el directorio de audio en {release}.')

    with tempfile.TemporaryDirectory(prefix='.audio-combinaciones-', dir=page.parent) as php_dir:
        draft = Path(php_dir) / page.name
        draft.write_bytes(draft_bytes)
        subprocess.run(['php', '-l', str(draft)], check=True)
        owner = page.stat()
        os.chown(draft, owner.st_uid, owner.st_gid)
        shutil.copystat(page, draft)

        with tempfile.TemporaryDirectory(prefix='.audio-combinaciones-', dir=audio_directory) as directory:
            recordings = fetch_recordings(groups, args.audio_url, Path(directory))
            missing_recordings = []
            for recording in recordings:
                destination = audio_directory / recording.name
                if destination.exists():
                    if destination.read_bytes() != recording.read_bytes():
                        raise ValueError(f'Existe una grabación diferente con el nombre {recording.name}.')
                else:
                    missing_recordings.append((recording, destination))

            if args.guide.resolve(strict=True) != release or page.read_bytes() != original:
                raise ValueError('La guía o la página cambió durante la descarga.')
            if draft_bytes != original:
                args.backups.mkdir(parents=True, exist_ok=True)
                backup = Path(tempfile.mkdtemp(prefix='audio-combinaciones-', dir=args.backups))
                shutil.copy2(page, backup / page.name)
                print('Respaldo:', backup, flush=True)
            for recording, destination in missing_recordings:
                os.link(recording, destination)
            if draft_bytes != original:
                os.replace(draft, page)

    print('INSTALADO. Las 70 fichas tienen un repaso propio en inglés y español.')


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--root', type=Path, default=Path('/var/www/html/moodle'))
    parser.add_argument('--guide', type=Path, default=Path('/var/www/acupuncturetests-study-guide/current'))
    parser.add_argument('--backups', type=Path, default=Path('/var/backups/acupuncturetests'))
    parser.add_argument('--audio-url', required=True)
    try:
        install(parser.parse_args())
    except (OSError, ValueError, subprocess.CalledProcessError) as error:
        raise SystemExit(f'No se pudo completar la instalación. {error}') from error
