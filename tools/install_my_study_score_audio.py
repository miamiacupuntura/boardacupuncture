#!/usr/bin/env python3
"""Add a bilingual audio button to Moodle's My Study Score page."""

import argparse
import hashlib
import os
import re
import shutil
import subprocess
import tempfile
from pathlib import Path
from urllib.request import urlopen

MEDIA = 'my-study-score-domains'
DIGESTS = {'en': '48787700b9ff3efb3eaffd1cc0f4eb45e58c84ffe2e92ea874cdaa09a1a38c27', 'es': '5ebfb3ebf144fe9c8ea3b4654f49697a1f752d6dee3c89061ff68919876be108'}
HEADER = re.compile(r'(?m)^(?P<indent>[ \t]*)echo[ \t]+\$OUTPUT->header\(\)[ \t]*;')
PLAYER = r"""
?>
<div class="my-study-score-audio mb-3" data-study-score-audio>
    <?php
    $scoreAudioLang = optional_param('lang', current_language(), PARAM_ALPHAEXT);
    $scoreAudioSpanish = $ises ?? $spanish ?? (strpos(strtolower($scoreAudioLang), 'es') === 0);
    $scoreAudioUrl = new moodle_url('/blocks/myprogress/my-study-score-domains-' . ($scoreAudioSpanish ? 'es' : 'en') . '.mp3');
    ?>
    <button type="button" class="btn btn-outline-secondary"
        data-start="<?php echo $scoreAudioSpanish ? 'Escuchar repaso' : 'Listen to review'; ?>"
        data-pause="<?php echo $scoreAudioSpanish ? 'Pausar audio' : 'Pause audio'; ?>"
        data-resume="<?php echo $scoreAudioSpanish ? 'Continuar audio' : 'Resume audio'; ?>">
        <?php echo $scoreAudioSpanish ? 'Escuchar repaso' : 'Listen to review'; ?>
    </button>
    <audio src="<?php echo $scoreAudioUrl->out(); ?>" preload="none" hidden></audio>
    <span role="status" aria-live="polite" class="d-block"
        data-error="<?php echo $scoreAudioSpanish ? 'No se pudo reproducir el audio.' : 'The audio could not be played.'; ?>"></span>
</div>
<script>
(() => {
    const player = document.currentScript.previousElementSibling;
    const audio = player.querySelector('audio');
    const button = player.querySelector('button');
    const status = player.querySelector('[role="status"]');
    const update = () => {
        button.textContent = !audio.paused ? button.dataset.pause
            : (audio.ended || audio.currentTime === 0 ? button.dataset.start : button.dataset.resume);
    };
    for (const event of ['playing', 'pause', 'ended']) {
        audio.addEventListener(event, update);
    }
    button.addEventListener('click', async () => {
        status.textContent = '';
        if (!audio.paused) {
            audio.pause();
            return;
        }
        try {
            await audio.play();
        } catch (error) {
            if (error.name !== 'AbortError') {
                status.textContent = status.dataset.error;
            }
        }
        update();
    });
})();
</script>
<?php
"""


def add_player(original):
    source = original.decode('utf-8')
    block = PLAYER.replace('\n', '\r\n') if b'\r\n' in original else PLAYER
    if block in source:
        return original
    for previous_media in ('my-study-score-metrics', 'my-study-score'):
        previous = block.replace(f'/myprogress/{MEDIA}-', f'/myprogress/{previous_media}-')
        if previous in source:
            return source.replace(previous, block, 1).encode('utf-8')
    if 'data-study-score-audio' in source:
        raise ValueError('No se identificó la versión instalada del botón de audio.')
    matches = list(HEADER.finditer(source))
    if len(matches) != 1:
        raise ValueError('No se identificó el encabezado de My Study Score.')
    point = matches[0].end()
    return (source[:point] + block + source[point:]).encode('utf-8')


def load_audio(name, digest, args):
    if args.audio_dir is not None:
        data = (args.audio_dir / name).read_bytes()
    else:
        with urlopen(args.audio_url.rstrip('/') + '/' + name, timeout=30) as response:
            data = response.read(2 * 1024 * 1024)
    if hashlib.sha256(data).hexdigest() != digest:
        raise ValueError(f'La grabación {name} no coincide con la versión esperada.')
    return data


def install(args):
    plugin = args.root / 'blocks' / 'myprogress'
    page = plugin / 'study-score.php'
    original = page.read_bytes()
    updated = add_player(original)
    audio = {}
    for language, digest in DIGESTS.items():
        dest = plugin / f'{MEDIA}-{language}.mp3'
        if not dest.exists():
            audio[dest] = load_audio(dest.name, digest, args)
        elif hashlib.sha256(dest.read_bytes()).hexdigest() != digest:
            raise ValueError(f'Ya existe una grabación diferente en {dest.name}.')
    if original == updated and not audio:
        print('YA INSTALADO. My Study Score tiene el botón de audio.')
        return

    with tempfile.TemporaryDirectory(prefix='.audio-study-score-', dir=plugin) as directory:
        stage = Path(directory)
        draft = stage / page.name
        draft.write_bytes(updated)
        subprocess.run(['php', '-l', str(draft)], check=True)
        metadata = page.stat()
        os.chown(draft, metadata.st_uid, metadata.st_gid)
        shutil.copymode(page, draft)
        for path, data in audio.items():
            asset = stage / path.name
            asset.write_bytes(data)
            asset.chmod(0o644)
        args.backups.mkdir(parents=True, exist_ok=True)
        backup = Path(tempfile.mkdtemp(prefix='audio-study-score-', dir=args.backups)) / page.name
        shutil.copy2(page, backup)
        if page.read_bytes() != original:
            raise ValueError('My Study Score cambió durante la preparación.')
        for path in audio:
            os.link(stage / path.name, path)
        if updated != original:
            os.replace(draft, page)
    print('INSTALADO. El botón Escuchar repaso está en My Study Score.')
    print('Respaldo:', backup)


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--root', type=Path, default=Path('/var/www/html/moodle'))
    parser.add_argument('--backups', type=Path, default=Path('/var/backups/acupuncturetests'))
    source = parser.add_mutually_exclusive_group(required=True)
    source.add_argument('--audio-dir', type=Path)
    source.add_argument('--audio-url')
    try:
        install(parser.parse_args())
    except (OSError, ValueError, subprocess.CalledProcessError) as error:
        raise SystemExit(f'No se pudo completar la instalación. {error}')
